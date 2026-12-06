<?php

namespace App\Http\Controllers;

use App\Events\EntityChanged;
use App\Models\SmsMessage;
use App\Support\BadOrderReason;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Review queue for AB bad-order SMS. These resolve their salesman/customer/items
 * at ingestion but build no document (status=UNROUTED + parsed lines in
 * sms_bad_order_items); an operator reviews each and marks it resolved/dismissed.
 */
class SmsBadOrderController extends Controller
{
    private const ENDPOINT = 'sms-bad-orders';

    /** Single source of truth for detail eager-loads. */
    private static function relations(): array
    {
        return [
            'salesman:id,name',
            'customer:id,name,code',
            'badOrderItems.item:id,code,description',
            'resolver:id,name',
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $query = SmsMessage::query()
            ->where('status', SmsMessage::STATUS_UNROUTED)
            ->with(self::relations());

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('sender_phone', 'ilike', "%{$search}%")
                    ->orWhere('body', 'ilike', "%{$search}%");
            });
        }

        // resolution: "pending" (NULL) | RESOLVED | DISMISSED, comma-separated.
        if ($request->filled('resolution')) {
            $values = explode(',', $request->input('resolution'));
            $query->where(function ($q) use ($values) {
                if (in_array('pending', $values, true)) {
                    $q->orWhereNull('resolution');
                }
                $named = array_values(array_diff($values, ['pending']));
                if ($named !== []) {
                    $q->orWhereIn('resolution', $named);
                }
            });
        }

        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('reason_code')) {
            $codes = explode(',', $request->input('reason_code'));
            $query->whereHas('badOrderItems', fn ($q) => $q->whereIn('reason_code', $codes));
        }
        if ($request->filled('date_from')) {
            $query->where('received_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('received_at', '<=', $request->input('date_to').' 23:59:59');
        }

        $sortBy = in_array($request->input('sort_by'), ['received_at', 'id'], true)
            ? $request->input('sort_by') : 'received_at';
        $sortDirection = $request->input('sort_direction') === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortBy, $sortDirection)->orderByDesc('id');

        return response()->json($query->paginate($request->input('per_page', 100)));
    }

    public function show(int $id): JsonResponse
    {
        $row = SmsMessage::where('status', SmsMessage::STATUS_UNROUTED)
            ->with(self::relations())
            ->findOrFail($id);

        return response()->json($row);
    }

    /** Counts by review state for the queue summary strip (date filter only). */
    public function summary(Request $request): JsonResponse
    {
        $base = SmsMessage::query()->where('status', SmsMessage::STATUS_UNROUTED);
        if ($request->filled('date_from')) {
            $base->where('received_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $base->where('received_at', '<=', $request->input('date_to').' 23:59:59');
        }

        return response()->json([
            'pending' => (clone $base)->whereNull('resolution')->count(),
            'resolved' => (clone $base)->where('resolution', SmsMessage::RESOLUTION_RESOLVED)->count(),
            'dismissed' => (clone $base)->where('resolution', SmsMessage::RESOLUTION_DISMISSED)->count(),
            'reasons' => BadOrderReason::options(),
        ]);
    }

    public function resolve(int $id, Request $request): JsonResponse
    {
        return $this->setResolution($id, SmsMessage::RESOLUTION_RESOLVED, $request);
    }

    public function dismiss(int $id, Request $request): JsonResponse
    {
        return $this->setResolution($id, SmsMessage::RESOLUTION_DISMISSED, $request);
    }

    public function reopen(int $id, Request $request): JsonResponse
    {
        $row = $this->badOrderOrFail($id);

        $row->forceFill([
            'resolution' => null,
            'resolution_note' => null,
            'resolved_at' => null,
            'resolved_by' => null,
        ])->save();

        EntityChanged::dispatch(self::ENDPOINT, $row->id, 'updated');

        return response()->json($row->fresh()->load(self::relations()));
    }

    private function setResolution(int $id, string $resolution, Request $request): JsonResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:200']]);

        $row = $this->badOrderOrFail($id);

        $row->forceFill([
            'resolution' => $resolution,
            'resolution_note' => $request->input('note'),
            'resolved_at' => now(),
            'resolved_by' => $request->user()?->id,
        ])->save();

        EntityChanged::dispatch(self::ENDPOINT, $row->id, 'updated');

        return response()->json($row->fresh()->load(self::relations()));
    }

    private function badOrderOrFail(int $id): SmsMessage
    {
        return SmsMessage::where('status', SmsMessage::STATUS_UNROUTED)->findOrFail($id);
    }
}
