<?php

namespace App\Services\Sms;

/** Structurally-valid SMS order, pre-resolution. */
final class ParsedSms
{
    /** @param  ParsedSmsLine[]  $lines */
    public function __construct(
        public readonly string $trxType,       // S | AB
        public readonly string $customerCode,  // raw token, e.g. "C8180"
        public readonly array $lines,
    ) {}

    public function isSales(): bool
    {
        return $this->trxType === 'S';
    }

    public function isBadOrder(): bool
    {
        return $this->trxType === 'AB';
    }
}
