<?php

namespace App\Services;

/**
 * One inventory movement's worth of context, handed to {@see ItemHistoryWriter}.
 *
 * `qty` is the document quantity (in `uom`); `conversion` converts it to base
 * (stocking) units. `sign` ('+' or '-') is the direction applied to on-hand —
 * the writer computes the base delta as sign * qty * conversion.
 */
class MovementContext
{
    public function __construct(
        public string $movementTypeCode,        // legacy code, e.g. '206' (resolved via MovementType::idFor)
        public string $sign,                     // '+' or '-'
        public float $qty,                       // document qty (always a magnitude; direction comes from $sign)
        public float $conversion = 1.0,
        public bool $affectsOnHand = true,       // false for location-only moves (begin == end, total unchanged)
        public ?string $uom = null,
        public ?int $docNo = null,
        public string|\DateTimeInterface|null $docDate = null,
        public string|\DateTimeInterface|null $transactionDate = null,  // posting date; defaults to today
        public ?string $description = null,
        public ?string $location1 = null,
        public ?string $location2 = null,
        public float|int|null $itemCost = null,
        public float|int|null $itemPrice = null,
        public ?int $userId = null,
        public ?string $sourceType = null,       // morph class of the source document
        public int|string|null $sourceId = null,
        public int|string|null $sourceLineId = null,
    ) {}
}
