<?php

namespace App\Support;

/**
 * Bad-order (AB SMS) reason vocabulary — the legacy BOTYPE table, SMSCODE 1-15.
 * Captured verbatim from live legacy `rms.BOTYPE` (2026-06-23). Static, stable,
 * display-only — kept as a code map rather than a seeded lookup to avoid an
 * ETL/CRUD surface for 15 fixed strings.
 */
final class BadOrderReason
{
    /** @var array<int, string> SMSCODE => label */
    public const LABELS = [
        1 => 'No Cash',
        2 => 'Agglomerated',
        3 => 'Breakage',
        4 => 'Burst Pack',
        5 => 'Close',
        6 => 'Dented',
        7 => 'Expired',
        8 => 'Label Quality',
        9 => 'Near Expiry',
        10 => 'No PO',
        11 => 'Overstock',
        12 => 'Payment Issue',
        13 => 'Pest Bite',
        14 => 'Product Quality',
        15 => 'Rusty',
    ];

    public static function label(?int $code): ?string
    {
        return $code === null ? null : (self::LABELS[$code] ?? "Reason {$code}");
    }

    /** @return list<array{code:int, label:string}> for FE dropdowns/filters. */
    public static function options(): array
    {
        return array_map(
            static fn (int $code, string $label) => ['code' => $code, 'label' => $label],
            array_keys(self::LABELS),
            array_values(self::LABELS),
        );
    }
}
