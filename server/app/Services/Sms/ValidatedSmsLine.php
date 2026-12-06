<?php

namespace App\Services\Sms;

/** An item line resolved to a real item. */
final class ValidatedSmsLine
{
    public function __construct(
        public readonly int $itemId,
        public readonly string $code,
        public readonly int $qty,
        public readonly string $uom,
        public readonly ?int $reason,
    ) {}
}
