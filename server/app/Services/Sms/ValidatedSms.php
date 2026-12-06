<?php

namespace App\Services\Sms;

/** A fully-resolved SMS order, ready for the order builder. */
final class ValidatedSms
{
    /** @param  ValidatedSmsLine[]  $lines */
    public function __construct(
        public readonly string $trxType,
        public readonly int $salesmanId,
        public readonly int $customerId,
        public readonly array $lines,
    ) {}

    public function isSales(): bool
    {
        return $this->trxType === 'S';
    }
}
