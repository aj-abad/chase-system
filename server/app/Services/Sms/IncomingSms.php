<?php

namespace App\Services\Sms;

use Carbon\CarbonImmutable;

/**
 * One raw message as it exists on the source (phone/gateway), before any
 * parsing. Mirrors the Android `sms` content-provider row shape.
 */
final class IncomingSms
{
    public function __construct(
        public readonly string $externalId,   // phone sms _id, monotonic
        public readonly string $senderPhone,  // Android `address`
        public readonly string $body,
        public readonly ?CarbonImmutable $sentAt,
        public readonly CarbonImmutable $receivedAt,
    ) {}
}
