<?php

namespace App\Services\Sms;

use App\Events\EntityChanged;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrates one ingestion pass — the daemon-window replacement.
 *
 *   stage (pull source past cursor → PENDING rows, idempotent)
 *     → for each PENDING, oldest first:
 *        dedup (1h window) → parse → validate → build (S) / stage UNROUTED (AB)
 *
 * Staging and processing are split so a single row can be re-processed later
 * (operator reprocess) without re-pulling the source.
 */
class SmsIngestionService
{
    /** Same sender + body within this window is a DUPLICATE (SME: 1 hour). */
    private const DEDUP_WINDOW_MINUTES = 60;

    public function __construct(
        private readonly SmsOrderParser $parser,
        private readonly SmsOrderValidator $validator,
        private readonly SmsOrderBuilder $builder,
    ) {}

    /**
     * @return array<string,int> status => count for rows processed this pass
     */
    public function ingest(SmsSource $source, int $batchSize = 500): array
    {
        $this->stage($source, $batchSize);

        return $this->processPending($source->name());
    }

    /** Pull new messages past the persisted cursor into PENDING rows. */
    private function stage(SmsSource $source, int $batchSize): void
    {
        $cursor = $this->cursorFor($source->name());

        foreach ($source->fetchSince($cursor, $batchSize) as $msg) {
            // Idempotent on (source, external_id): re-runs never duplicate.
            SmsMessage::query()->firstOrCreate(
                ['source' => $source->name(), 'external_id' => $msg->externalId],
                [
                    'sender_phone' => $msg->senderPhone,
                    'body' => $msg->body,
                    'sent_at' => $msg->sentAt,
                    'received_at' => $msg->receivedAt,
                    'dedup_hash' => $this->dedupHash($msg->senderPhone, $msg->body),
                    'status' => SmsMessage::STATUS_PENDING,
                ],
            );
        }
    }

    /**
     * Re-run a single staged row through the pipeline after an operator fix
     * (e.g. registering the sender's phone). Clears prior resolution but keeps
     * the raw message. POSTED rows are refused — they already built a slip.
     */
    public function reprocess(SmsMessage $row): string
    {
        if ($row->status === SmsMessage::STATUS_POSTED) {
            return SmsMessage::STATUS_POSTED;
        }

        $row->forceFill([
            'status' => SmsMessage::STATUS_PENDING,
            'error_reason' => null,
            'trx_type' => null,
            'salesman_id' => null,
            'customer_id' => null,
            'order_slip_id' => null,
            'processed_at' => null,
            'resolution' => null,
            'resolution_note' => null,
            'resolved_at' => null,
            'resolved_by' => null,
        ])->save();

        // Drop any prior bad-order lines; a re-run rebuilds them (or not, if the
        // message no longer resolves to AB).
        $row->badOrderItems()->delete();

        return $this->processRow($row);
    }

    /** @return array<string,int> */
    private function processPending(string $source): array
    {
        $tally = [];

        SmsMessage::query()
            ->where('source', $source)
            ->where('status', SmsMessage::STATUS_PENDING)
            ->orderBy('id')
            ->each(function (SmsMessage $row) use (&$tally) {
                $status = $this->processRow($row);
                $tally[$status] = ($tally[$status] ?? 0) + 1;
            });

        return $tally;
    }

    private function processRow(SmsMessage $row): string
    {
        if ($this->isDuplicate($row)) {
            return $this->finalize($row, SmsMessage::STATUS_DUPLICATE);
        }

        $parsed = $this->parser->parse($row->body);
        if (! $parsed->ok) {
            return $this->finalize($row, $parsed->errorCode);
        }

        $validation = $this->validator->validate($parsed->parsed, $row->sender_phone);
        if (! $validation->ok) {
            return $this->finalize($row, $validation->errorCode);
        }

        $v = $validation->validated;
        $row->trx_type = $v->trxType;
        $row->salesman_id = $v->salesmanId;
        $row->customer_id = $v->customerId;

        // Sales (S) build a slip; AB bad-orders stage into the review queue.
        if (! $v->isSales()) {
            $this->persistBadOrder($row, $v);
            $status = $this->finalize($row, SmsMessage::STATUS_UNROUTED);
            EntityChanged::dispatch('sms-bad-orders', $row->id, 'created');

            return $status;
        }

        $orderSlip = $this->builder->build($v, $row->received_at->toDateString());
        $row->order_slip_id = $orderSlip->id;
        $status = $this->finalize($row, SmsMessage::STATUS_POSTED);

        EntityChanged::dispatch('order-slips', $orderSlip->id, 'created');

        return $status;
    }

    /** Persist a validated AB message's lines as the review-queue body (idempotent). */
    private function persistBadOrder(SmsMessage $row, ValidatedSms $v): void
    {
        $row->badOrderItems()->delete();

        $n = 0;
        foreach ($v->lines as $line) {
            $row->badOrderItems()->create([
                'line_number' => ++$n,
                'item_id' => $line->itemId,
                'item_code' => $line->code,
                'qty' => $line->qty,
                'uom' => $line->uom,
                'reason_code' => $line->reason,
            ]);
        }
    }

    private function isDuplicate(SmsMessage $row): bool
    {
        $windowStart = $row->received_at->copy()->subMinutes(self::DEDUP_WINDOW_MINUTES);

        return SmsMessage::query()
            ->where('source', $row->source)
            ->where('dedup_hash', $row->dedup_hash)
            ->where('id', '<', $row->id)
            ->where('received_at', '>=', $windowStart)
            ->where('received_at', '<=', $row->received_at)
            ->exists();
    }

    private function finalize(SmsMessage $row, string $status): string
    {
        $row->status = $status;
        $row->error_reason = in_array($status, [SmsMessage::STATUS_POSTED, SmsMessage::STATUS_UNROUTED], true)
            ? null
            : $status;
        $row->processed_at = now();
        $row->save();

        EntityChanged::dispatch('sms-messages', $row->id, 'updated');

        return $status;
    }

    private function dedupHash(string $sender, string $body): string
    {
        return sha1(trim($sender).'|'.strtolower(trim($body)));
    }

    private function cursorFor(string $source): ?string
    {
        $max = SmsMessage::query()
            ->where('source', $source)
            ->max(DB::raw('cast(external_id as bigint)'));

        return $max !== null ? (string) $max : null;
    }
}
