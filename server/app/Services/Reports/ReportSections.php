<?php

namespace App\Services\Reports;

use Generator;

/**
 * Grouped presentation for a report: section headers on the leading
 * dimensions and a subtotal row when a group closes — the "AREA › customers,
 * TOTAL-->" layout of the legacy printouts.
 *
 * A builder declares sections in `meta.sections`, one entry per level, each
 * with the row key it groups on, the columns that make up the header label,
 * whether the group prints a subtotal, the subtotals for the groups on the
 * page (keyed by {@see compositeKey()} — the key values of this level and
 * every level above it, joined by a unit separator), and whether the page's
 * last group closes on this page. Rows arrive already ordered by the section
 * keys, so a change in a key is a group boundary.
 *
 * {@see interleave()} walks a row set and yields the header / row / subtotal
 * sequence a renderer prints; the client table does the same in TypeScript
 * (useReportSections.ts), from the same meta.
 */
class ReportSections
{
    public const SEPARATOR = "\u{1F}";

    /**
     * Resolve the registry's `sections` param — dimension names, or objects
     * with `dimension`, optional `subtotal` (default true) and `label` (the
     * columns composing the header, default the dimension's label column) —
     * into one normalized shape.
     *
     * @param  list<string|array<string, mixed>>  $sections
     * @param  list<string>  $dimensions
     * @return list<array{dimension: string, subtotal: bool, label: list<string>}>
     */
    public static function normalize(array $sections, array $dimensions, string $mode = 'aggregate'): array
    {
        $out = [];
        foreach ($sections as $i => $section) {
            $section = is_string($section) ? ['dimension' => $section] : $section;
            $dim = $section['dimension'] ?? throw new \InvalidArgumentException('A report section needs a dimension.');
            $spec = VendorNetSalesReport::DIMENSIONS[$dim] ?? throw new \InvalidArgumentException("Unknown section dimension: {$dim}");

            if ($mode === 'aggregate' && ($dimensions[$i] ?? null) !== $dim) {
                throw new \InvalidArgumentException("Section '{$dim}' must be dimension #".($i + 1).' of the report.');
            }

            $out[] = [
                'dimension' => $dim,
                'subtotal' => (bool) ($section['subtotal'] ?? true),
                'label' => array_values((array) ($section['label'] ?? [$spec['label']])),
            ];
        }

        return $out;
    }

    /**
     * The group key of a row for the given key aliases: each value as text
     * (null and '' alike as empty), joined by the separator — so a subtotal can
     * be looked up from a row on either side of the wire.
     *
     * @param  list<string>  $keyAliases
     */
    public static function compositeKey(object|array $row, array $keyAliases): string
    {
        $parts = [];
        foreach ($keyAliases as $alias) {
            $v = is_array($row) ? ($row[$alias] ?? null) : ($row->{$alias} ?? null);
            $parts[] = $v === null ? '' : (string) $v;
        }

        return implode(self::SEPARATOR, $parts);
    }

    /**
     * Interleave a complete, ordered row set with its section headers and
     * subtotals. Yields `['kind' => 'header'|'row'|'subtotal', 'level' => int,
     * 'row' => object|array, 'label' => string, 'totals' => array]`.
     *
     * @param  iterable<object|array>  $rows
     * @param  list<array<string, mixed>>  $sections  meta.sections
     * @param  callable(object|array, string): string  $format  formats one label column of a row
     */
    public static function interleave(iterable $rows, array $sections, callable $format): Generator
    {
        $open = [];      // level => composite key of the open group
        $openRow = [];   // level => first row of the open group
        $keyAliases = [];
        foreach ($sections as $level) {
            $keyAliases[] = $level['key'];
        }

        $close = function (int $from) use (&$open, &$openRow, $sections): Generator {
            for ($i = count($sections) - 1; $i >= $from; $i--) {
                if (! isset($open[$i])) {
                    continue;
                }
                if ($sections[$i]['subtotal'] ?? false) {
                    yield [
                        'kind' => 'subtotal',
                        'level' => $i,
                        'row' => $openRow[$i],
                        'label' => self::label($openRow[$i], $sections[$i], fn ($r, $k) => (string) (is_array($r) ? ($r[$k] ?? '') : ($r->{$k} ?? ''))).' TOTAL',
                        'totals' => ($sections[$i]['subtotals'] ?? [])[$open[$i]] ?? [],
                    ];
                }
                unset($open[$i], $openRow[$i]);
            }
        };

        foreach ($rows as $row) {
            $break = null;
            foreach ($sections as $i => $level) {
                $key = self::compositeKey($row, array_slice($keyAliases, 0, $i + 1));
                if (($open[$i] ?? null) !== $key) {
                    $break = $i;
                    break;
                }
            }
            if ($break !== null) {
                yield from $close($break);
                foreach (array_slice(array_keys($sections), $break) as $i) {
                    $open[$i] = self::compositeKey($row, array_slice($keyAliases, 0, $i + 1));
                    $openRow[$i] = $row;
                    yield ['kind' => 'header', 'level' => $i, 'row' => $row, 'label' => self::label($row, $sections[$i], $format)];
                }
            }
            yield ['kind' => 'row', 'level' => count($sections), 'row' => $row];
        }

        yield from $close(0);
    }

    /**
     * The header text of a group: its label columns formatted and joined.
     *
     * @param  callable(object|array, string): string  $format
     */
    public static function label(object|array $row, array $section, callable $format): string
    {
        $parts = [];
        foreach ($section['label_keys'] ?? [$section['label']] as $key) {
            $text = trim($format($row, $key));
            if ($text !== '') {
                $parts[] = $text;
            }
        }

        return $parts === [] ? '(none)' : implode('  ·  ', $parts);
    }
}
