<?php

namespace App\Services\Sms;

/**
 * A pull source of inbound SMS. The transport is swappable — a mock SQLite
 * file today, a real Android SMS-forwarder export, GSM modem, or gateway API
 * later — but the contract is stable: hand back messages newer than a cursor,
 * ordered oldest-first, so the ingester can advance the cursor monotonically.
 */
interface SmsSource
{
    /** Stable identifier persisted on each staged row (sms_messages.source). */
    public function name(): string;

    /**
     * Messages with externalId greater than $cursor (null = from the start),
     * ascending by externalId, at most $limit.
     *
     * @return IncomingSms[]
     */
    public function fetchSince(?string $cursor, int $limit = 500): array;
}
