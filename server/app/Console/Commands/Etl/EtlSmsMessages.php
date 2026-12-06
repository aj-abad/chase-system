<?php

namespace App\Console\Commands\Etl;

use App\Models\OrderSlip;
use App\Models\SmsMessage;
use App\Support\LegacyDate;
use Illuminate\Support\Facades\DB;

/**
 * Migrate the legacy SMS order inbox into sms_messages (source = 'legacy').
 *
 * SMSLIST is the received log — rows import as POSTED (processed historically;
 * the legacy schema kept no message→order link, so order_slip_id stays null).
 * SMSLISTU is the error queue — matched rows are overlaid with their mapped
 * error status; rows whose _ID was reused by a different message (CPNO/date
 * mismatch) are inserted as their own 'u'-prefixed rows.
 *
 * Historical rows are read-only context for the operator inbox: reprocessing
 * is refused for source 'legacy' (SmsMessageController@reprocess), so the
 * NOT PROCESSED → PENDING rows stay frozen as a faithful record.
 *
 * --fresh clears ONLY source='legacy' rows; live ingested messages survive.
 */
class EtlSmsMessages extends EtlCommand
{
    protected $signature = 'etl:sms-messages {--fresh : Clear previously imported legacy rows first}';

    protected $description = 'Migrate SMSLIST + SMSLISTU from legacy SQL Server to sms_messages';

    private const ERRSTAT_MAP = [
        'DUPLICATE' => SmsMessage::STATUS_DUPLICATE,
        'INVALID SMS TRX TYPE' => SmsMessage::STATUS_INVALID_TRX,
        'INVALID SALESMAN' => SmsMessage::STATUS_INVALID_SALESMAN,
        'NOT PROCESSED' => SmsMessage::STATUS_PENDING,
    ];

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $deleted = SmsMessage::where('source', 'legacy')->delete();
            $this->info("Cleared {$deleted} previously imported legacy rows");
            // Parent --fresh would wipe live ingested rows too — disarm it.
            $this->input->setOption('fresh', false);
        }

        return parent::handle();
    }

    protected function legacyTable(): string
    {
        return 'SMSLIST';
    }

    protected function model(): string
    {
        return SmsMessage::class;
    }

    protected function legacyOrderColumn(): string
    {
        return '_ID';
    }

    /**
     * CP1252→UTF-8 like trimOrNull, but preserving internal newlines —
     * the message grammar is line-oriented.
     */
    private function convertBody(mixed $value): string
    {
        $str = (string) $value;
        $str = mb_check_encoding($str, 'UTF-8')
            ? $str
            : mb_convert_encoding($str, 'UTF-8', 'Windows-1252');
        $str = preg_replace('/[\x{0080}-\x{009F}]/u', '', $str) ?? '';

        return rtrim($str);
    }

    protected function transformRow(object $row): array
    {
        $body = $this->convertBody($row->BODY);
        $sender = $this->trimOrNull($row->CPNO) ?? '';
        $receivedAt = LegacyDate::toDateTime($row->DATE_R, $row->TIME_R)
            ?? LegacyDate::toDateTime($row->DATE_S, $row->TIME_S)
            ?? '1970-01-01 00:00:00';

        return [
            'source' => 'legacy',
            'external_id' => (string) $row->_ID,
            'sender_phone' => mb_substr($sender, 0, 20),
            'body' => $body,
            'sent_at' => LegacyDate::toDateTime($row->DATE_S, $row->TIME_S),
            'received_at' => $receivedAt,
            'dedup_hash' => sha1(trim($sender).'|'.strtolower(trim($body))),
            'status' => SmsMessage::STATUS_POSTED,
            'error_reason' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /** Overlay the SMSLISTU error queue onto the imported base rows. */
    protected function afterImport(): void
    {
        $rows = DB::connection($this->legacyConnection)
            ->table('SMSLISTU')
            ->orderBy('_ID')
            ->get();

        $matched = 0;
        $insertedSeparately = 0;

        foreach ($rows as $row) {
            $status = self::ERRSTAT_MAP[trim((string) $row->ERRSTAT)] ?? SmsMessage::STATUS_UNPARSEABLE;
            $sender = trim((string) $row->CPNO);
            $recvDate = LegacyDate::toDate($row->DATE_R)?->toDateString();

            $orderSlipId = ((int) $row->OSDOC) > 0
                ? OrderSlip::where('id', (int) $row->OSDOC)->value('id')
                : null;

            $update = [
                'status' => $status,
                'error_reason' => in_array($status, [SmsMessage::STATUS_POSTED, SmsMessage::STATUS_PENDING], true) ? null : $status,
                'order_slip_id' => $orderSlipId,
                'processed_at' => LegacyDate::toDateTime($row->DATE_R, $row->TIME_R),
            ];

            // Same _ID + same sender + same received day = the same message.
            $base = SmsMessage::query()
                ->where('source', 'legacy')
                ->where('external_id', (string) $row->_ID)
                ->where('sender_phone', $sender)
                ->when($recvDate, fn ($q) => $q->whereDate('received_at', $recvDate))
                ->first();

            if ($base) {
                $base->update($update);
                $matched++;

                continue;
            }

            // _ID was reused by a different message — this error row stands alone.
            $body = $this->convertBody($row->BODY);
            SmsMessage::create($update + [
                'source' => 'legacy',
                'external_id' => 'u'.$row->_ID,
                'sender_phone' => mb_substr($sender, 0, 20),
                'body' => $body,
                'sent_at' => LegacyDate::toDateTime($row->DATE_S, $row->TIME_S),
                'received_at' => LegacyDate::toDateTime($row->DATE_R, $row->TIME_R) ?? '1970-01-01 00:00:00',
                'dedup_hash' => sha1($sender.'|'.strtolower(trim($body))),
            ]);
            $insertedSeparately++;
        }

        $this->info("SMSLISTU overlay: {$matched} matched, {$insertedSeparately} inserted separately");

        $this->backfillReferences();
    }

    /**
     * Legacy kept no message→customer/salesman links, but the customer code
     * sits on line 2 of every well-formed body and the sender phone may be in
     * the salesman_phones registry. Resolve both set-based so the inbox can
     * show who/where for historical rows. Customers resolve in three passes:
     *
     *  1. Numbers an "-X" customer holds. Codes with undefined CP1252 bytes
     *     were migrated as "C20267-X" (legacyCustomerCode) and legacy later
     *     reissued some plain codes to new customers, so the plain-code
     *     customer wins only if it existed by the day the message arrived.
     *  2. The exact code, so "C17" is customer C17 and not its zero-padded
     *     twin "0017".
     *  3. Zero-pad-agnostic on both sides for the rest.
     */
    private function backfillReferences(): void
    {
        $customers = DB::update(<<<'SQL'
            UPDATE sms_messages m
            SET customer_id = pick.customer_id
            FROM (
                SELECT DISTINCT ON (p.id) p.id, c.id AS customer_id
                FROM (
                    SELECT id, received_at,
                           ltrim(regexp_replace(btrim(replace(split_part(body, E'\n', 2), E'\r', '')), '^[Cc]', ''), '0') AS core
                    FROM sms_messages
                    WHERE source = 'legacy'
                      AND customer_id IS NULL
                      AND btrim(replace(split_part(body, E'\n', 2), E'\r', '')) ~ '^[Cc][0-9]+$'
                ) p
                JOIN (
                    SELECT ltrim(regexp_replace(regexp_replace(code, '-X$', ''), '^[Cc]', ''), '0') AS core
                    FROM customers
                    WHERE code LIKE '%-X'
                ) x ON x.core = p.core
                JOIN customers c ON ltrim(regexp_replace(regexp_replace(c.code, '-X$', ''), '^[Cc]', ''), '0') = p.core
                ORDER BY p.id,
                         (c.code NOT LIKE '%-X' AND (c.created_at IS NULL OR c.created_at::date <= p.received_at::date)) DESC,
                         c.code LIKE '%-X' DESC,
                         c.id
            ) pick
            WHERE m.id = pick.id
        SQL);

        $customers += DB::update(<<<'SQL'
            UPDATE sms_messages m
            SET customer_id = c.id
            FROM customers c
            WHERE m.source = 'legacy'
              AND m.customer_id IS NULL
              AND btrim(replace(split_part(m.body, E'\n', 2), E'\r', '')) ~ '^[Cc][0-9]+$'
              AND upper(c.code) = upper(btrim(replace(split_part(m.body, E'\n', 2), E'\r', '')))
        SQL);

        $customers += DB::update(<<<'SQL'
            UPDATE sms_messages m
            SET customer_id = c.id
            FROM (
                SELECT id, ltrim(regexp_replace(btrim(replace(split_part(body, E'\n', 2), E'\r', '')), '^[Cc]', ''), '0') AS core
                FROM sms_messages
                WHERE source = 'legacy'
                  AND customer_id IS NULL
                  AND btrim(replace(split_part(body, E'\n', 2), E'\r', '')) ~ '^[Cc][0-9]+$'
            ) p
            JOIN customers c ON ltrim(regexp_replace(c.code, '^[Cc]', ''), '0') = p.core
            WHERE m.id = p.id
        SQL);

        $salesmen = DB::update(<<<'SQL'
            UPDATE sms_messages m
            SET salesman_id = sp.salesman_id
            FROM salesman_phones sp
            WHERE m.source = 'legacy'
              AND m.salesman_id IS NULL
              AND sp.phone = m.sender_phone
              AND sp.is_active
        SQL);

        // Tag the transaction type (S/AB) from body line 1 on cleanly-processed
        // rows only — leaves error-queue rows null so the S/AB split never
        // double-counts a duplicate/invalid message (TOS015 reporting).
        $trx = DB::update(<<<'SQL'
            UPDATE sms_messages
            SET trx_type = upper(btrim(replace(split_part(body, E'\n', 1), E'\r', '')))
            WHERE source = 'legacy'
              AND status = 'POSTED'
              AND trx_type IS NULL
              AND upper(btrim(replace(split_part(body, E'\n', 1), E'\r', ''))) IN ('S', 'AB')
        SQL);

        $this->info("Backfilled references: {$customers} customers, {$salesmen} salesmen, {$trx} trx types");
    }
}
