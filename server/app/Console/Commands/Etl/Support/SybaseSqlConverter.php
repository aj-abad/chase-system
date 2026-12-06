<?php

namespace App\Console\Commands\Etl\Support;

use Closure;
use RuntimeException;

/**
 * Streaming converter from Sybase SQL Anywhere dump format
 * (the `go`-terminated dialect produced by dbunload/dbtran)
 * into a Postgres-compatible script.
 *
 * Strategy: read line-by-line, accumulate each statement up to
 * a bare `go` separator, classify it, transform, and write.
 *
 * Anything we can't safely translate (procedures, triggers,
 * functions, permissions, session options) is dropped. The
 * goal is data + schema, not a faithful reproduction of the
 * source database's behavior.
 */
class SybaseSqlConverter
{
    /** @var array<string,string> domain name → underlying postgres type */
    private array $domainMap = [];

    /** @var array<string,bool> schemas already emitted */
    private array $seenSchemas = [];

    /**
     * SA user-variable values, keyed by lowercase name. Postgres has no
     * equivalent, so we inline the most recent assignment wherever the
     * variable is referenced in a later statement.
     *
     * @var array<string,string>
     */
    private array $variables = [];

    private int $kept = 0;

    private int $skipped = 0;

    /** Statements whose first keyword (case-insensitive) means "drop entirely". */
    private const SKIP_PREFIXES = [
        'setuser',
        'set option',
        // SA user-variable assignments (e.g. `SET n4 = '…'`). Postgres
        // would try to interpret them as runtime config parameters.
        'set ',
        'grant',
        'commit work',
        'commit',
        'begin transaction',
        'create variable',
        'drop variable',
        'create function',
        'create procedure',
        'create trigger',
        'create view',
        'create materialized view',
        'create publication',
        'create user message',
        'drop function',
        'drop procedure',
        'drop trigger',
        'install java',
        'remove java',
        'load table',
        'load into table',
        'create remote',
        'create server',
        'create login',
        'create role',
        'create externlogin',
        'create existing',
        'create event',
        'create message',
        'create database',
        'drop database',
        'drop server',
        'drop login',
        'create dbspace',
        'drop dbspace',
        'create synchronization',
        'create publication',
        'drop publication',
        'create subscription',
        'create proxy',
        'checkpoint',
        // SQL Anywhere dbunload "data load" stanzas — these are partial
        // LOAD TABLE fragments emitted between `go` separators that
        // describe ASCII data files we don't ship.
        'format',
        'defaults',
        'order',
        'strip',
    ];

    /**
     * @param  Closure(string,int):void|null  $progress  called with (bytes_read, statements_emitted)
     */
    public function convert(string $inputPath, string $outputPath, ?Closure $progress = null): array
    {
        $in = @fopen($inputPath, 'r');
        if ($in === false) {
            throw new RuntimeException("Cannot open input: {$inputPath}");
        }

        $out = @fopen($outputPath, 'w');
        if ($out === false) {
            fclose($in);
            throw new RuntimeException("Cannot open output: {$outputPath}");
        }

        fwrite($out, "-- Auto-generated from Sybase SQL Anywhere dump.\n");
        fwrite($out, "-- Source: ".basename($inputPath)."\n");
        fwrite($out, "SET client_min_messages = warning;\n");
        fwrite($out, "SET standard_conforming_strings = on;\n");
        fwrite($out, "SET datestyle = 'ISO, YMD';\n");
        // Make every schema this dump might touch visible to unqualified
        // table references. Non-existent schemas are silently ignored.
        fwrite($out, "SET search_path = public, acc, ar, dba, pos, secure, dbo, rs_systabgroup;\n\n");

        $buffer = '';
        $bytes = 0;
        $lineNo = 0;

        while (($line = fgets($in)) !== false) {
            $bytes += strlen($line);
            $lineNo++;

            // Legacy dump is Windows-1252; Postgres target is UTF-8. ASCII
            // bytes pass through unchanged, so always-convert is safe.
            if (preg_match('/[\x80-\xff]/', $line)) {
                $converted = @iconv('Windows-1252', 'UTF-8//IGNORE', $line);
                if ($converted !== false) {
                    $line = $converted;
                }
            }

            // Strip trailing CR (CRLF files).
            $stripped = rtrim($line, "\r\n");

            // A bare `go` line terminates a statement.
            if (preg_match('/^\s*go\s*$/i', $stripped)) {
                $stmt = $this->trimStatement($buffer);
                $buffer = '';
                if ($stmt === '') {
                    continue;
                }
                $this->handleStatement($stmt, $out);
                if ($progress !== null && ($this->kept + $this->skipped) % 5000 === 0) {
                    $progress($bytes, $this->kept);
                }
                continue;
            }

            $buffer .= $line;
        }

        // Final flush — trailing statement without `go`.
        $stmt = $this->trimStatement($buffer);
        if ($stmt !== '') {
            $this->handleStatement($stmt, $out);
        }

        fclose($in);
        fclose($out);

        if ($progress !== null) {
            $progress($bytes, $this->kept);
        }

        return [
            'kept' => $this->kept,
            'skipped' => $this->skipped,
            'schemas' => array_keys($this->seenSchemas),
        ];
    }

    private function trimStatement(string $raw): string
    {
        // Drop pure-comment / whitespace statements.
        $lines = preg_split('/\r?\n/', $raw);
        $kept = [];
        foreach ($lines as $l) {
            $t = trim($l);
            if ($t === '') {
                continue;
            }
            if (str_starts_with($t, '--')) {
                continue;
            }
            $kept[] = $l;
        }

        return trim(implode("\n", $kept));
    }

    private function handleStatement(string $stmt, $out): void
    {
        $lower = strtolower(ltrim($stmt));

        // SA user-variable assignment: capture for later inlining, then drop.
        if (preg_match(
            '/^\s*set\s+([A-Za-z_]\w*)\s*=\s*(.+?)\s*$/is',
            $stmt,
            $vm
        ) && ! str_contains(strtolower($vm[1]), 'option')) {
            $this->variables[strtolower($vm[1])] = trim($vm[2]);
            $this->skipped++;
            return;
        }

        foreach (self::SKIP_PREFIXES as $prefix) {
            if (str_starts_with($lower, $prefix)) {
                $this->skipped++;
                return;
            }
        }

        // CREATE DOMAIN — capture base type for later substitution, drop the DDL.
        if (preg_match('/^\s*create\s+domain\s+(\w+)\s+([a-zA-Z][\w]*(?:\s*\([^)]*\))?)/is', $stmt, $m)) {
            $this->domainMap[strtolower($m[1])] = $m[2];
            $this->skipped++;
            return;
        }

        $converted = $this->convertStatement($stmt);
        if ($converted === null) {
            $this->skipped++;
            return;
        }

        $this->emitSchemasFor($converted, $out);
        fwrite($out, $converted);
        fwrite($out, ";\n");
        $this->kept++;
    }

    private function convertStatement(string $stmt): ?string
    {
        // Normalize whitespace around the leading keyword for matching.
        $head = strtolower(ltrim($stmt));

        if (str_starts_with($head, 'create table')) {
            return $this->convertCreateTable($stmt);
        }
        if (str_starts_with($head, 'alter table')) {
            return $this->convertAlterTable($stmt);
        }
        if (str_starts_with($head, 'create unique index') || str_starts_with($head, 'create index')) {
            return $this->convertIndex($stmt);
        }
        if (str_starts_with($head, 'insert into')) {
            return $this->convertInsert($stmt);
        }
        if (str_starts_with($head, 'comment on')) {
            return $this->convertComment($stmt);
        }

        // Unknown — emit unchanged (covers UPDATE, etc.) but still apply
        // variable inlining and literal fixups.
        return $this->literalFixups($this->inlineVariables($stmt));
    }

    private function convertCreateTable(string $stmt): string
    {
        // Drop the `IDENTIFIED BY ENCRYPTED ...` artefacts impossible here.
        // Split into "CREATE TABLE <ref> ( <body> )" pieces. The body may
        // contain nested parens, so do bracket-aware scan from the first `(`.
        $openPos = strpos($stmt, '(');
        if ($openPos === false) {
            return $this->literalFixups($stmt);
        }
        $closePos = $this->matchingCloseParen($stmt, $openPos);
        if ($closePos === false) {
            return $this->literalFixups($stmt);
        }

        $header = substr($stmt, 0, $openPos);
        $body = substr($stmt, $openPos + 1, $closePos - $openPos - 1);
        $tail = substr($stmt, $closePos + 1);

        $header = $this->normalizeIdentifierCase($header);
        $body = $this->convertTableBody($body);
        $tail = $this->literalFixups($tail);
        // The literalFixups above already stripped `IN <dbspace>` if present.
        return rtrim($header)." (\n".$body."\n)".rtrim($tail);
    }

    private function convertTableBody(string $body): string
    {
        $items = $this->splitTopLevel($body, ',');
        $out = [];
        foreach ($items as $raw) {
            $item = trim($raw);
            if ($item === '') {
                continue;
            }
            $lower = strtolower($item);
            // Table-level constraint?
            if (str_starts_with($lower, 'primary key') ||
                str_starts_with($lower, 'unique') ||
                str_starts_with($lower, 'foreign key') ||
                str_starts_with($lower, 'check') ||
                str_starts_with($lower, 'constraint')) {
                $out[] = '  '.$this->literalFixups($item);
                continue;
            }
            $out[] = '  '.$this->convertColumnDef($item);
        }

        return implode(",\n", $out);
    }

    /**
     * Rewrite SA-specific datatype tokens to Postgres equivalents.
     * Safe to run on any DDL fragment (column defs, ALTER TABLE ADD bodies).
     */
    private function convertTypes(string $s): string
    {
        foreach ($this->domainMap as $name => $type) {
            $s = preg_replace('/\b'.preg_quote($name, '/').'\b/i', $type, $s);
        }

        $s = preg_replace('/(\bbit\b)/i', 'smallint', $s);
        $s = preg_replace('/\btinyint\b/i', 'smallint', $s);
        $s = preg_replace('/\bdatetime\b/i', 'timestamp', $s);
        $s = preg_replace('/\bsmalldatetime\b/i', 'timestamp', $s);
        $s = preg_replace('/\blong\s+varchar\b/i', 'text', $s);
        $s = preg_replace('/\blong\s+binary\b/i', 'bytea', $s);
        $s = preg_replace('/\bvar?binary\b(\s*\([^)]*\))?/i', 'bytea', $s);
        $s = preg_replace('/\bsmallmoney\b/i', 'numeric(10,4)', $s);
        $s = preg_replace('/\bmoney\b/i', 'numeric(15,4)', $s);
        $s = preg_replace('/\bunsigned\s+(?:big\s*)?int\b/i', 'bigint', $s);
        $s = preg_replace('/\bunsigned\s+smallint\b/i', 'integer', $s);
        $s = preg_replace('/\bdouble\b(?!\s+precision)/i', 'double precision', $s);
        $s = preg_replace('/\bimage\b/i', 'bytea', $s);
        $s = preg_replace('/\buniqueidentifier(?:str)?\b/i', 'uuid', $s);

        return $s;
    }

    private function convertColumnDef(string $col): string
    {
        $col = $this->convertTypes($col);

        // DEFAULT autoincrement → GENERATED BY DEFAULT AS IDENTITY
        $col = preg_replace(
            '/\bdefault\s+autoincrement\b/i',
            'GENERATED BY DEFAULT AS IDENTITY',
            $col
        );
        // DEFAULT global autoincrement(...) → same
        $col = preg_replace(
            '/\bdefault\s+global\s+autoincrement\s*\([^)]*\)/i',
            'GENERATED BY DEFAULT AS IDENTITY',
            $col
        );

        // DEFAULT current date / time / timestamp / user / utc timestamp
        $col = preg_replace('/\bdefault\s+current\s+timestamp\b/i', 'DEFAULT CURRENT_TIMESTAMP', $col);
        $col = preg_replace('/\bdefault\s+current\s+date\b/i', 'DEFAULT CURRENT_DATE', $col);
        $col = preg_replace('/\bdefault\s+current\s+time\b/i', 'DEFAULT CURRENT_TIME', $col);
        $col = preg_replace('/\bdefault\s+current\s+user\b/i', 'DEFAULT CURRENT_USER', $col);
        $col = preg_replace('/\bdefault\s+last\s+user\b/i', 'DEFAULT CURRENT_USER', $col);
        $col = preg_replace('/\bdefault\s+utc\s+timestamp\b/i', "DEFAULT (CURRENT_TIMESTAMP AT TIME ZONE 'UTC')", $col);
        $col = preg_replace('/\bdefault\s+timestamp\b/i', 'DEFAULT CURRENT_TIMESTAMP', $col);
        $col = preg_replace('/\bdefault\s+user\b/i', 'DEFAULT CURRENT_USER', $col);

        // CHECK clauses that reference Sybase's @column placeholder. Postgres
        // has no equivalent, so drop the entire (paren-balanced) constraint.
        $col = $this->stripCheckAtColumn($col);

        return $this->literalFixups(trim($col));
    }

    /**
     * Remove `check(@column ...)` clauses with paren balancing so the
     * trailing `)` isn't left dangling when `@column ... in('A','B')`
     * contains nested parens.
     */
    private function stripCheckAtColumn(string $s): string
    {
        $out = '';
        $len = strlen($s);
        $i = 0;
        while ($i < $len) {
            // Detect `check` keyword at this position (case-insensitive, on a
            // word boundary).
            if (($i === 0 || ! ctype_alnum($s[$i - 1]) && $s[$i - 1] !== '_')
                && $i + 5 <= $len
                && strcasecmp(substr($s, $i, 5), 'check') === 0
            ) {
                // Lookahead: optional whitespace then `(`.
                $j = $i + 5;
                while ($j < $len && ctype_space($s[$j])) {
                    $j++;
                }
                if ($j < $len && $s[$j] === '(') {
                    // Find matching close.
                    $close = $this->matchingCloseParen($s, $j);
                    if ($close !== false) {
                        $inner = substr($s, $j + 1, $close - $j - 1);
                        if (stripos($inner, '@column') !== false) {
                            $i = $close + 1;
                            continue;
                        }
                    }
                }
            }
            $out .= $s[$i];
            $i++;
        }

        return $out;
    }

    private function convertAlterTable(string $stmt): string
    {
        // SA: ALTER TABLE t DELETE PRIMARY|FOREIGN|UNIQUE|CHECK …
        // PG can't reproduce these without the constraint name, so drop
        // the whole statement by returning a no-op.
        if (preg_match('/\bdelete\s+(primary\s+key|foreign\s+key|unique|check)\b/i', $stmt)) {
            return 'SELECT 1';
        }

        // SA: ALTER TABLE t ADD PRIMARY KEY (…) — redundant when CREATE
        // TABLE already declared the PK. Skip it.
        if (preg_match('/\badd\s+primary\s+key\s*\(/i', $stmt)) {
            return 'SELECT 1';
        }

        // SA: ALTER TABLE t DELETE col  →  PG: ALTER TABLE t DROP COLUMN col
        // Only after the literal `ALTER TABLE … ` head — never inside the
        // `ON UPDATE/DELETE <action>` part of a FOREIGN KEY clause.
        $stmt = preg_replace(
            '/^(\s*alter\s+table\s+(?:"[^"]+"|[\w]+)(?:\s*\.\s*(?:"[^"]+"|[\w]+))?\s+)delete\s+(?:"([^"]+)"|([A-Za-z_]\w*))\b/is',
            '$1DROP COLUMN "$2$3"',
            $stmt
        );

        // SA: ALTER TABLE t MODIFY col <type|NOT NULL|NULL|DEFAULT …>
        //   → PG: ALTER TABLE t ALTER COLUMN col {TYPE …|SET NOT NULL|DROP NOT NULL|SET DEFAULT …}
        $stmt = preg_replace_callback(
            '/\bmodify\s+(?:"([^"]+)"|([A-Za-z_]\w*))\s+(.+?)(?=$|\s*,)/is',
            function ($m) {
                $col = '"'.($m[1] !== '' ? $m[1] : $m[2]).'"';
                $body = trim($m[3]);
                $low = strtolower($body);
                if ($low === 'not null') {
                    return "ALTER COLUMN {$col} SET NOT NULL";
                }
                if ($low === 'null') {
                    return "ALTER COLUMN {$col} DROP NOT NULL";
                }
                if (preg_match('/^default\s+(.+)$/is', $body, $dm)) {
                    return "ALTER COLUMN {$col} SET DEFAULT ".trim($dm[1]);
                }
                return "ALTER COLUMN {$col} TYPE {$body}";
            },
            $stmt
        );

        // SA emits two flavours:
        //   (a) ADD FOREIGN KEY "name" (cols) REFERENCES …
        //   (b) ADD <name> FOREIGN KEY (cols) REFERENCES …
        // Postgres wants: ADD CONSTRAINT "name" FOREIGN KEY (cols) REFERENCES …
        $stmt = preg_replace(
            '/\badd\s+foreign\s+key\s+("[^"]+"|\w+)\s*\(/i',
            'ADD CONSTRAINT $1 FOREIGN KEY (',
            $stmt
        );
        $stmt = preg_replace(
            '/\badd\s+("[^"]+"|[A-Za-z_]\w*)\s+foreign\s+key\s*\(/i',
            'ADD CONSTRAINT $1 FOREIGN KEY (',
            $stmt
        );
        $stmt = preg_replace(
            '/\badd\s+unique\s+("[^"]+"|\w+)\s*\(/i',
            'ADD CONSTRAINT $1 UNIQUE (',
            $stmt
        );
        $stmt = preg_replace(
            '/\badd\s+("[^"]+"|[A-Za-z_]\w*)\s+unique\s*\(/i',
            'ADD CONSTRAINT $1 UNIQUE (',
            $stmt
        );

        return $this->literalFixups($this->convertTypes($stmt));
    }

    private function convertIndex(string $stmt): string
    {
        // CREATE [UNIQUE] INDEX "name" ON "s"."t" ( "col" ASC, ... )
        // Postgres accepts this directly; just run literal fixups.
        return $this->literalFixups($stmt);
    }

    private function convertInsert(string $stmt): string
    {
        return $this->literalFixups($this->inlineVariables($stmt));
    }

    private function convertComment(string $stmt): string
    {
        return $this->literalFixups($stmt);
    }

    /**
     * Replace bare SA user-variable references with their captured value.
     * Walks the statement, skipping single- and double-quoted regions so
     * we never touch literals or identifiers.
     */
    private function inlineVariables(string $stmt): string
    {
        if ($this->variables === []) {
            return $stmt;
        }
        $out = '';
        $len = strlen($stmt);
        $i = 0;
        while ($i < $len) {
            $ch = $stmt[$i];
            if ($ch === "'") {
                $start = $i;
                $i++;
                while ($i < $len) {
                    $c = $stmt[$i];
                    if ($c === '\\'
                        && $i + 1 < $len
                        && ($stmt[$i + 1] === 'x' || $stmt[$i + 1] === 'X')
                    ) {
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        if ($i + 1 < $len && $stmt[$i + 1] === "'") {
                            $i += 2;
                            continue;
                        }
                        $i++;
                        break;
                    }
                    $i++;
                }
                $out .= substr($stmt, $start, $i - $start);
                continue;
            }
            if ($ch === '"') {
                $start = $i;
                $i++;
                while ($i < $len && $stmt[$i] !== '"') {
                    $i++;
                }
                if ($i < $len) {
                    $i++;
                }
                $out .= substr($stmt, $start, $i - $start);
                continue;
            }
            // Identifier-or-keyword token at this position?
            if (ctype_alpha($ch) || $ch === '_') {
                $j = $i + 1;
                while ($j < $len && (ctype_alnum($stmt[$j]) || $stmt[$j] === '_')) {
                    $j++;
                }
                $word = substr($stmt, $i, $j - $i);
                $key = strtolower($word);
                if (isset($this->variables[$key])) {
                    $out .= $this->variables[$key];
                } else {
                    $out .= $word;
                }
                $i = $j;
                continue;
            }
            $out .= $ch;
            $i++;
        }

        return $out;
    }

    /**
     * Fixups safe to run on any statement:
     *  - trailing comma before final paren  ", )" → " )"
     *  - hex-escape strings  '\xHH...' → E'\xHH...'
     *  - Sybase date literals  'YYYY/mon/DD' → 'YYYY-mon-DD'
     *  - `current user`, `current timestamp` as expressions inside DEFAULT-less spots
     *    handled by column path; here we only touch literals/punctuation.
     */
    private function literalFixups(string $stmt): string
    {
        // Drop `IN <dbspace>` clauses on CREATE INDEX / TABLE.
        $stmt = preg_replace('/\bin\s+(?:"[^"]+"|[A-Za-z_]\w*)\s*$/i', '', $stmt);

        // Drop SQL Anywhere `with hash size N` / `not transactional` clauses.
        $stmt = preg_replace('/\bwith\s+hash\s+size\s+\d+/i', '', $stmt);
        $stmt = preg_replace('/\bnot\s+transactional\b/i', '', $stmt);
        $stmt = preg_replace('/\bnot\s+for\s+replication\b/i', '', $stmt);

        // Walk the string and only touch text outside of single-quoted literals.
        $out = '';
        $len = strlen($stmt);
        $i = 0;
        while ($i < $len) {
            $ch = $stmt[$i];
            if ($ch === "'") {
                // SA-dbunload string rules: `''` doubles `'`. Backslashes
                // are literal, *except* `\xHH` byte escapes — those need
                // the Postgres E'…' prefix so `\xHH` is honoured. A bare
                // trailing `\` (e.g. `'LABOR CHARGE\'`) is just a literal
                // backslash, not an escaped quote.
                $start = $i;
                $i++;
                $hasHex = false;
                while ($i < $len) {
                    $c = $stmt[$i];
                    if ($c === '\\'
                        && $i + 1 < $len
                        && ($stmt[$i + 1] === 'x' || $stmt[$i + 1] === 'X')
                    ) {
                        $hasHex = true;
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        if ($i + 1 < $len && $stmt[$i + 1] === "'") {
                            $i += 2;
                            continue;
                        }
                        $i++;
                        break;
                    }
                    $i++;
                }
                $literal = substr($stmt, $start, $i - $start);
                $literal = $this->convertDateLiteral($literal);
                if ($hasHex) {
                    $out .= 'E'.$literal;
                } else {
                    $out .= $literal;
                }
                continue;
            }
            if ($ch === '"') {
                // Lowercase quoted identifiers so they match CREATE TABLE,
                // which we also lowercase. Sybase is case-insensitive on
                // names; Postgres treats quoted names as case-sensitive.
                $start = $i;
                $i++;
                while ($i < $len) {
                    if ($stmt[$i] === '"') {
                        $i++;
                        if ($i < $len && $stmt[$i] === '"') {
                            $i++;
                            continue;
                        }
                        break;
                    }
                    $i++;
                }
                $out .= strtolower(substr($stmt, $start, $i - $start));
                continue;
            }
            if ($ch === '-' && $i + 1 < $len && $stmt[$i + 1] === '-') {
                // Line comment — keep as is.
                while ($i < $len && $stmt[$i] !== "\n") {
                    $out .= $stmt[$i];
                    $i++;
                }
                continue;
            }
            $out .= $ch;
            $i++;
        }

        // Trailing comma before closing paren (Payables column lists end with `,)`).
        $out = preg_replace('/,(\s*\))/', '$1', $out);

        return $out;
    }

    private function convertDateLiteral(string $lit): string
    {
        // Match 'YYYY/mon/DD [HH:MM[:SS[.ffff]]]' and rewrite slashes to dashes.
        // Postgres parses 'YYYY-mon-DD HH:MM' fine when datestyle = ISO.
        return preg_replace_callback(
            "/^'(\d{4})\/([A-Za-z]{3,9})\/(\d{1,2})((?:\s+\d{1,2}:\d{2}(?::\d{2}(?:\.\d+)?)?)?)'$/",
            fn ($m) => "'{$m[1]}-{$m[2]}-{$m[3]}".rtrim($m[4])."'",
            $lit
        );
    }

    private function normalizeIdentifierCase(string $header): string
    {
        // Postgres folds unquoted identifiers to lowercase but treats quoted
        // ones as-is. The dump quotes schema/table names mixed-case ("DBA",
        // "ar"). Lowercasing in-place keeps later references consistent.
        return preg_replace_callback(
            '/"([A-Za-z_][\w]*)"/u',
            fn ($m) => '"'.strtolower($m[1]).'"',
            $header
        );
    }

    private function emitSchemasFor(string $stmt, $out): void
    {
        // Only inspect the head of the statement — schema references
        // belong to the target table, never to literal data.
        $head = $this->stripStringLiterals(substr($stmt, 0, 512));

        // Match: INSERT INTO|ALTER TABLE|CREATE TABLE|ON|FROM <schema>.<table>
        if (! preg_match_all(
            '/\b(?:into|table|on|from|update|references)\s+(?:"([A-Za-z_]\w*)"|([A-Za-z_]\w*))\s*\.\s*(?:"[\w]+"|\w+)/i',
            $head,
            $m,
            PREG_SET_ORDER
        )) {
            return;
        }

        foreach ($m as $hit) {
            $schema = strtolower($hit[1] !== '' ? $hit[1] : $hit[2]);
            if ($schema === '' || $schema === 'public') {
                continue;
            }
            if (! preg_match('/^[a-z_][\w]*$/', $schema)) {
                continue;
            }
            if (isset($this->seenSchemas[$schema])) {
                continue;
            }
            $this->seenSchemas[$schema] = true;
            fwrite($out, "CREATE SCHEMA IF NOT EXISTS \"{$schema}\";\n");
        }
    }

    /** Replace each '...' literal with an empty '' so regex won't match inside it. */
    private function stripStringLiterals(string $s): string
    {
        $out = '';
        $len = strlen($s);
        $i = 0;
        while ($i < $len) {
            $ch = $s[$i];
            if ($ch === "'") {
                $i++;
                while ($i < $len) {
                    $c = $s[$i];
                    if ($c === '\\'
                        && $i + 1 < $len
                        && ($s[$i + 1] === 'x' || $s[$i + 1] === 'X')
                    ) {
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        if ($i + 1 < $len && $s[$i + 1] === "'") {
                            $i += 2;
                            continue;
                        }
                        $i++;
                        break;
                    }
                    $i++;
                }
                $out .= "''";
                continue;
            }
            $out .= $ch;
            $i++;
        }

        return $out;
    }

    /** Return the offset of the `)` matching the `(` at $openPos, or false. */
    private function matchingCloseParen(string $s, int $openPos): int|false
    {
        $depth = 0;
        $len = strlen($s);
        for ($i = $openPos; $i < $len; $i++) {
            $ch = $s[$i];
            if ($ch === "'") {
                $i++;
                while ($i < $len) {
                    $c = $s[$i];
                    if ($c === '\\'
                        && $i + 1 < $len
                        && ($s[$i + 1] === 'x' || $s[$i + 1] === 'X')
                    ) {
                        $i += 2;
                        continue;
                    }
                    if ($c === "'") {
                        if ($i + 1 < $len && $s[$i + 1] === "'") {
                            $i += 2;
                            continue;
                        }
                        break;
                    }
                    $i++;
                }
                continue;
            }
            if ($ch === '"') {
                $i++;
                while ($i < $len && $s[$i] !== '"') {
                    $i++;
                }
                continue;
            }
            if ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return false;
    }

    /**
     * Split $s on top-level $sep characters (ignoring those inside
     * parens or quoted literals/identifiers).
     *
     * @return string[]
     */
    private function splitTopLevel(string $s, string $sep): array
    {
        $out = [];
        $buf = '';
        $depth = 0;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $ch = $s[$i];
            if ($ch === "'") {
                $buf .= $ch;
                $i++;
                while ($i < $len) {
                    $c = $s[$i];
                    if ($c === '\\'
                        && $i + 1 < $len
                        && ($s[$i + 1] === 'x' || $s[$i + 1] === 'X')
                    ) {
                        $buf .= $c.$s[$i + 1];
                        $i += 2;
                        continue;
                    }
                    $buf .= $c;
                    if ($c === "'") {
                        if ($i + 1 < $len && $s[$i + 1] === "'") {
                            $i++;
                            $buf .= $s[$i];
                        } else {
                            break;
                        }
                    }
                    $i++;
                }
                continue;
            }
            if ($ch === '"') {
                $buf .= $ch;
                $i++;
                while ($i < $len) {
                    $buf .= $s[$i];
                    if ($s[$i] === '"') {
                        break;
                    }
                    $i++;
                }
                continue;
            }
            if ($ch === '-' && $i + 1 < $len && $s[$i + 1] === '-') {
                // Inline `-- comment` — skip to newline (do not emit).
                while ($i < $len && $s[$i] !== "\n") {
                    $i++;
                }
                continue;
            }
            if ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
            }
            if ($ch === $sep && $depth === 0) {
                $out[] = $buf;
                $buf = '';
                continue;
            }
            $buf .= $ch;
        }
        if ($buf !== '') {
            $out[] = $buf;
        }

        return $out;
    }
}
