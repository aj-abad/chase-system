<?php

namespace App\Services\Sms;

/** Outcome of master-data resolution: either a ValidatedSms or an error bucket. */
final class SmsValidationResult
{
    private function __construct(
        public readonly bool $ok,
        public readonly ?ValidatedSms $validated,
        public readonly ?string $errorCode,   // SmsMessage::STATUS_* on failure
    ) {}

    public static function ok(ValidatedSms $validated): self
    {
        return new self(true, $validated, null);
    }

    public static function fail(string $errorCode): self
    {
        return new self(false, null, $errorCode);
    }
}
