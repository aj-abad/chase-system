<?php

namespace App\Services\Reports\Builders;

use App\Models\SmsMessage;
use App\Services\Reports\Builders\Concerns\PagesReportRows;
use Illuminate\Support\Facades\DB;

/**
 * SMS activity summary per salesman (legacy TOS015) over received_at: total
 * messages split into sales orders (S), bad-orders (AB), duplicates and errors.
 *
 * Categories key off trx_type (set on cleanly-processed S/AB rows — live + the
 * legacy backfill) so they never overlap the status-based error buckets, whose
 * rows carry no trx_type. Attribution coalesces the pipeline-resolved salesman
 * with a sender-phone registry lookup, so a known sender's duplicates/errors —
 * which short-circuit before salesman resolution — still count against them
 * (mirrors legacy keying its error queue by CPNO). Unknown senders group under
 * "(unregistered)".
 */
class SmsSummaryBuilder implements ReportBuilder
{
    use PagesReportRows;

    public function build(array $definition, array $filters): array
    {
        [$start, $end] = $filters['period'] ?? [null, null];

        $errorStatuses = [
            SmsMessage::STATUS_INVALID_SALESMAN,
            SmsMessage::STATUS_INVALID_CUSTOMER,
            SmsMessage::STATUS_INVALID_ITEM,
            SmsMessage::STATUS_INVALID_TRX,
            SmsMessage::STATUS_UNPARSEABLE,
        ];
        $errorList = "'".implode("','", $errorStatuses)."'";

        // Attribute each message to a salesman by the resolved id, falling back
        // to the active phone registry (phone is unique → no row fan-out).
        $attributed = DB::table('sms_messages as m')
            ->leftJoin('salesman_phones as sp', fn ($j) => $j->on('sp.phone', '=', 'm.sender_phone')->where('sp.is_active', true))
            ->when($start, fn ($q) => $q->where('m.received_at', '>=', $start->toDateTimeString()))
            ->when($end, fn ($q) => $q->where('m.received_at', '<=', $end->toDateTimeString()))
            ->selectRaw('COALESCE(m.salesman_id, sp.salesman_id) as salesman_id, m.trx_type, m.status');

        $query = DB::query()->fromSub($attributed, 't')
            ->leftJoin('salesmen as sm', 'sm.id', '=', 't.salesman_id')
            ->when(
                ($filters['salesman_id'] ?? []) !== [],
                fn ($q) => $q->whereIn('t.salesman_id', (array) $filters['salesman_id']),
            )
            ->groupBy('sm.id', 'sm.name')
            ->selectRaw("COALESCE(sm.name, '(unregistered)') as salesman_name")
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("COUNT(*) FILTER (WHERE t.trx_type = 'S') as sales")
            ->selectRaw("COUNT(*) FILTER (WHERE t.trx_type = 'AB') as bad_orders")
            ->selectRaw("COUNT(*) FILTER (WHERE t.status = '".SmsMessage::STATUS_DUPLICATE."') as duplicates")
            ->selectRaw("COUNT(*) FILTER (WHERE t.status IN ({$errorList})) as errors")
            ->orderByDesc('total')
            ->orderBy('salesman_name');

        return $this->pageRows($query, $definition, $filters, $this->rowCap($filters, $definition['params'] ?? []));
    }
}
