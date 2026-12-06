<?php

namespace App\Services\Sms;

/** Outcome of structural parsing: either a ParsedSms or an error bucket. */
final class SmsParseResult
{
    private function __construct(
        public readonly bool $ok,
        public readonly ?ParsedSms $parsed,
        public readonly ?string $errorCode,   // SmsMessage::STATUS_* on failure
    ) {}

    public static function ok(ParsedSms $parsed): self
    {
        return new self(true, $parsed, null);
    }

    public static function fail(string $errorCode): self
    {
        return new self(false, null, $errorCode);
    }
}
