<?php

namespace App\Services\Sms;

use Carbon\CarbonImmutable;
use PDO;

/**
 * Reads an Android `sms` content-provider export held in a SQLite file.
 *
 * This is the mock source today and the real-phone reader later: an Android
 * SMS-forwarder app that writes the same `sms(_id, address, body, date,
 * date_sent)` schema needs no code change here — point it at the live file.
 *
 * `date` / `date_sent` are epoch milliseconds (Android convention).
 */
final class SqliteSmsSource implements SmsSource
{
    private PDO $pdo;

    public function __construct(
        string $databasePath,
        private readonly string $sourceName = 'sqlite-mock',
    ) {
        $this->pdo = new PDO('sqlite:'.$databasePath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function name(): string
    {
        return $this->sourceName;
    }

    public function fetchSince(?string $cursor, int $limit = 500): array
    {
        // _id has INTEGER affinity, so the bound string cursor compares
        // numerically. Null cursor → 0 starts from the beginning.
        $stmt = $this->pdo->prepare(
            'SELECT _id, address, body, date, date_sent
             FROM sms
             WHERE _id > :cursor
             ORDER BY _id ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':cursor', $cursor ?? '0', PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[] = new IncomingSms(
                externalId: (string) $row['_id'],
                senderPhone: (string) $row['address'],
                body: (string) $row['body'],
                sentAt: $this->fromMillis($row['date_sent'] ?? null),
                receivedAt: $this->fromMillis($row['date'] ?? null) ?? CarbonImmutable::now(),
            );
        }

        return $out;
    }

    private function fromMillis(int|string|null $millis): ?CarbonImmutable
    {
        if ($millis === null || $millis === '' || (int) $millis <= 0) {
            return null;
        }

        return CarbonImmutable::createFromTimestampMs((int) $millis);
    }
}
