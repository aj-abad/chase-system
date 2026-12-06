<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Assigns the business `code` on maintenance/master records so the user never
 * has to invent one.
 *
 * Every series continues the format the legacy RMS data already uses — the
 * shapes were read off the migrated tables, not designed here:
 *
 *   sequence  banks `002`…`043`, branches `005`…`204`, team_leaders `10`…`391`,
 *             suppliers `V1`…`V205`, customers `C1`…`C200107`, items `10`…`9999`,
 *             salesmen `S100VAN`…`S644VAN` (the legacy bulk-assigned series; the
 *             hand-typed territory codes like `ALB-EFC-001` are left alone).
 *   initial   areas `B1`=BACACAY, `C2`=CASIGURAN — first letter of the name plus
 *             a per-letter running number (0 mismatches across all 41 rows).
 *             routes `C1`=CDI-DARAGA follows the same rule.
 *   mirror    customer_types / customer_groups / salesman_groups — legacy only
 *             ever had a `DESC`, and the ETL copies it into both columns.
 *   scoped    the product hierarchy's `legacy_code` and `modules.code_number`
 *             are integers unique within their parent, not globally.
 *
 * Tables whose `code` IS the description (ar_codes, bad_order_types,
 * units_of_measure) have no derivable series and stay user-entered. Tables whose
 * legacy numeric code became the primary key (departments, companies,
 * depository_accounts, rounding_rules — see the `preserve_legacy_keys_as_primary`
 * migration) need no generator at all: the `id` sequence already is the code.
 *
 * Allocation reads MAX() and writes in the same transaction, so callers must
 * hold one; the advisory lock in {@see lock()} serialises concurrent creates on
 * the same table for the rest of it.
 */
class CodeGeneratorService
{
    /** prefix + zero-padded running number + suffix. */
    private const SEQUENCE = 'sequence';

    /** First letter of a source column + a running number within that letter. */
    private const INITIAL = 'initial';

    /** Copy of a source column (legacy kept one description in both). */
    private const MIRROR = 'mirror';

    /** Integer, unique within a parent row rather than globally. */
    private const SCOPED = 'scoped';

    /**
     * table => series definition.
     *
     * `pad` is the minimum width of the numeric part. It never truncates, so a
     * series that outgrows it simply gets wider (banks 043 -> 044, items 9999 ->
     * 10000).
     *
     * `digits` is the maximum width, and does two jobs. It keeps the series
     * inside its column — `discounts.code` and `add_ons.code` are varchar(2), so
     * those can only ever run 01..99 — and it stops a stray value from running
     * away with the numbering: `normalize_branch_references` seeds branches with
     * a 14-digit code it calls "garbage data … keep for FK integrity", and
     * MAX()+1 over that would issue 14-digit codes forever after. Values set
     * well above the live maxima (branches 204, banks 043, customers C200107).
     *
     * @var array<string, array<string, mixed>>
     */
    private const SERIES = [
        'banks' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 3, 'digits' => 5],
        'branches' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 3, 'digits' => 5],
        'team_leaders' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 3, 'digits' => 5],
        'vehicles' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 3, 'digits' => 5],
        'discounts' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 2, 'digits' => 2],
        'add_ons' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 2, 'digits' => 2],
        'items' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'pad' => 4, 'digits' => 6],
        'customers' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'prefix' => 'C', 'pad' => 4, 'digits' => 7],
        'suppliers' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'prefix' => 'V', 'pad' => 2, 'digits' => 5],
        'salesmen' => ['column' => 'code', 'strategy' => self::SEQUENCE, 'prefix' => 'S', 'suffix' => 'VAN', 'pad' => 1, 'digits' => 5],

        'areas' => ['column' => 'code', 'strategy' => self::INITIAL, 'from' => 'name', 'digits' => 3],
        'routes' => ['column' => 'code', 'strategy' => self::INITIAL, 'from' => 'name', 'digits' => 3],

        'customer_types' => ['column' => 'code', 'strategy' => self::MIRROR, 'from' => 'name', 'max' => 25],
        'customer_groups' => ['column' => 'code', 'strategy' => self::MIRROR, 'from' => 'name', 'max' => 25],
        'salesman_groups' => ['column' => 'code', 'strategy' => self::MIRROR, 'from' => 'name', 'max' => 25],

        'classifications' => ['column' => 'legacy_code', 'strategy' => self::SCOPED, 'scope' => 'department_id'],
        'categories' => ['column' => 'legacy_code', 'strategy' => self::SCOPED, 'scope' => 'classification_id'],
        'sub_categories' => ['column' => 'legacy_code', 'strategy' => self::SCOPED, 'scope' => 'category_id'],
        'modules' => ['column' => 'code_number', 'strategy' => self::SCOPED, 'scope' => 'group_number'],
    ];

    public static function handles(string $table): bool
    {
        return isset(self::SERIES[$table]);
    }

    /** The column this table's generator fills, or null when it has none. */
    public static function column(string $table): ?string
    {
        return self::SERIES[$table]['column'] ?? null;
    }

    /**
     * True when the code is a copy of another column and must therefore be
     * rewritten whenever that column is edited (the MIRROR tables).
     */
    public static function followsSource(string $table): bool
    {
        return (self::SERIES[$table]['strategy'] ?? null) === self::MIRROR;
    }

    /** The column a MIRROR/INITIAL series derives from, or null. */
    public static function sourceColumn(string $table): ?string
    {
        return self::SERIES[$table]['from'] ?? null;
    }

    /**
     * The parent column a SCOPED series numbers within, or null. A row moved to
     * another parent has to be re-issued, since its number is only unique there.
     */
    public static function scopeColumn(string $table): ?string
    {
        return self::SERIES[$table]['scope'] ?? null;
    }

    /**
     * Return $attributes with the generated column filled in. A value already
     * present is left alone, so the ETL and seeders keep control of their own
     * codes; only the API leaves the column out.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function fill(string $table, array $attributes): array
    {
        if (! self::handles($table)) {
            return $attributes;
        }

        $column = self::SERIES[$table]['column'];

        if (isset($attributes[$column]) && $attributes[$column] !== '') {
            return $attributes;
        }

        $attributes[$column] = self::generate($table, $attributes);

        return $attributes;
    }

    /**
     * Allocate the next value for a table's series.
     *
     * @param  array<string, mixed>  $attributes  the row being written — supplies
     *                                            the source/scope values the
     *                                            INITIAL, MIRROR and SCOPED
     *                                            strategies read.
     */
    public static function generate(string $table, array $attributes = []): string|int
    {
        if (! self::handles($table)) {
            throw new \RuntimeException("No code series defined for [{$table}].");
        }

        $series = self::SERIES[$table];

        self::lock($table);

        return match ($series['strategy']) {
            self::SEQUENCE => self::nextInSequence($table, $series),
            self::INITIAL => self::nextForInitial($table, $series, $attributes),
            self::MIRROR => self::mirrored($series, $attributes),
            self::SCOPED => self::nextInScope($table, $series, $attributes),
        };
    }

    /**
     * Serialise concurrent allocations for one table until the surrounding
     * transaction ends — MAX()+1 is otherwise open to two writers reading the
     * same maximum.
     */
    private static function lock(string $table): void
    {
        if (DB::transactionLevel() < 1) {
            throw new \LogicException("CodeGeneratorService::generate() for [{$table}] must run inside a DB transaction.");
        }

        DB::statement('SELECT pg_advisory_xact_lock(hashtext(?))', ['code-series:'.$table]);
    }

    /**
     * @param  array<string, mixed>  $series
     */
    private static function nextInSequence(string $table, array $series): string
    {
        $prefix = (string) ($series['prefix'] ?? '');
        $suffix = (string) ($series['suffix'] ?? '');
        $digits = self::digits($series);

        $next = self::maxNumberMatching($table, $series['column'], $prefix, $suffix, $digits) + 1;

        return $prefix.self::number($table, $next, (int) ($series['pad'] ?? 1), $digits).$suffix;
    }

    /**
     * First letter of the source value + the next number already used with that
     * letter (BACACAY, with B1..B6 taken, becomes B7). Falls back to `X` when the
     * name has no letter to take.
     *
     * @param  array<string, mixed>  $series
     * @param  array<string, mixed>  $attributes
     */
    private static function nextForInitial(string $table, array $series, array $attributes): string
    {
        $letters = preg_replace('/[^A-Za-z]/', '', (string) ($attributes[$series['from']] ?? ''));
        $initial = strtoupper(substr($letters === '' ? 'X' : $letters, 0, 1));
        $digits = self::digits($series);

        $next = self::maxNumberMatching($table, $series['column'], $initial, '', $digits) + 1;

        return $initial.self::number($table, $next, 1, $digits);
    }

    /**
     * @param  array<string, mixed>  $series
     * @param  array<string, mixed>  $attributes
     */
    private static function mirrored(array $series, array $attributes): string
    {
        $value = trim((string) ($attributes[$series['from']] ?? ''));

        return isset($series['max']) ? mb_substr($value, 0, (int) $series['max']) : $value;
    }

    /**
     * @param  array<string, mixed>  $series
     * @param  array<string, mixed>  $attributes
     */
    private static function nextInScope(string $table, array $series, array $attributes): int
    {
        $scope = $series['scope'];

        return (int) DB::table($table)
            ->where($scope, $attributes[$scope] ?? null)
            ->max($series['column']) + 1;
    }

    /**
     * Highest number used by codes shaped `prefix<1..$digits digits>suffix`.
     * Anything else is ignored: the hand-typed codes that never belonged to the
     * series (branches `V88`, salesmen `ALB-EFC-001`) and the over-long strays
     * that would otherwise dictate every future code. 0 when there are none yet.
     */
    private static function maxNumberMatching(string $table, string $column, string $prefix, string $suffix, int $digits): int
    {
        $pattern = '^'.self::quote($prefix).'([0-9]{1,'.$digits.'})'.self::quote($suffix).'$';

        return (int) DB::table($table)
            ->selectRaw('max(substring('.self::wrap($column).' from ?)::bigint) as max_number', [$pattern])
            ->whereRaw(self::wrap($column).' ~ ?', [$pattern])
            ->value('max_number');
    }

    /**
     * Zero-pad to the series' minimum width. Refuses to hand back a number wider
     * than the series allows — `discounts.code` is varchar(2), so a silent
     * overflow would be a truncated or rejected insert further down.
     */
    private static function number(string $table, int $value, int $pad, int $digits): string
    {
        if (strlen((string) $value) > $digits) {
            throw new \RuntimeException(
                "Code series for [{$table}] is exhausted at {$digits} digits (next would be {$value})."
            );
        }

        return str_pad((string) $value, $pad, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $series
     */
    private static function digits(array $series): int
    {
        return (int) ($series['digits'] ?? 9);
    }

    /** Escape a literal for a POSIX (Postgres) regex — not PCRE. */
    private static function quote(string $literal): string
    {
        return preg_replace('/[.^$*+?()\[\]{}|\\\\]/', '\\\\$0', $literal);
    }

    private static function wrap(string $column): string
    {
        return '"'.str_replace('"', '', $column).'"';
    }
}
