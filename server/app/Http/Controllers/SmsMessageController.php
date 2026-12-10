<?php

namespace App\Http\Controllers;

use App\Models\SmsMessage;
use App\Services\Sms\SmsIngestionService;
use App\Services\Sms\SqliteSmsSource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Operator inbox for SMS order ingestion — list staged messages, see why each
 * failed, reprocess after a fix, and run an ingestion pass.
 */
class SmsMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SmsMessage::query()->with([
            'salesman:id,name',
            'customer:id,name',
            'orderSlip:id',
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('sender_phone', 'ilike', "%{$search}%")
                    ->orWhere('body', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->whereIn('status', explode(',', $request->input('status')));
        }
        if ($request->filled('salesman_id')) {
            $query->whereIn('salesman_id', explode(',', $request->input('salesman_id')));
        }
        if ($request->filled('customer_id')) {
            $query->whereIn('customer_id', explode(',', $request->input('customer_id')));
        }
        if ($request->filled('date_from')) {
            $query->where('received_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->where('received_at', '<=', $request->input('date_to').' 23:59:59');
        }

        $sortBy = $request->input('sort_by', 'received_at');
        $sortBy = in_array($sortBy, ['received_at', 'id']) ? $sortBy : 'received_at';
        $sortDirection = $request->input('sort_direction', 'desc');
        $sortDirection = in_array($sortDirection, ['asc', 'desc']) ? $sortDirection : 'desc';

        $query->orderBy($sortBy, $sortDirection)->orderByDesc('id');

        return response()->json($query->paginate($request->input('per_page', 100)));
    }

    public function show(int $id): JsonResponse
    {
        $row = SmsMessage::with(['salesman:id,name', 'customer:id,name', 'orderSlip:id'])
            ->findOrFail($id);

        return response()->json($row);
    }

    /** Counts by status across the current filter, for the inbox summary strip. */
    public function summary(Request $request): JsonResponse
    {
        $base = SmsMessage::query();
        if ($request->filled('date_from')) {
            $base->where('received_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $base->where('received_at', '<=', $request->input('date_to').' 23:59:59');
        }

        $byStatus = (clone $base)
            ->selectRaw('status, count(*) as n')
            ->groupBy('status')
            ->pluck('n', 'status');

        return response()->json([
            'by_status' => $byStatus,
            'total' => (int) $byStatus->sum(),
            'orders_built' => (int) ($byStatus[SmsMessage::STATUS_POSTED] ?? 0),
        ]);
    }

    public function reprocess(int $id, SmsIngestionService $service): JsonResponse
    {
        $row = SmsMessage::findOrFail($id);

        if ($row->source === 'legacy') {
            return response()->json(['message' => 'Historical message imported from the legacy system — read-only.'], 422);
        }

        if ($row->status === SmsMessage::STATUS_POSTED) {
            return response()->json(['message' => 'This message already built an order slip.'], 422);
        }

        $status = $service->reprocess($row);

        return response()->json([
            'status' => $status,
            'message' => $row->fresh()->load(['salesman:id,name', 'customer:id,name', 'orderSlip:id']),
        ]);
    }

    /** Run one ingestion pass over the configured source. */
    public function ingest(SmsIngestionService $service): JsonResponse
    {
        $path = config('sms.source_db');
        if (! is_string($path) || $path === '') {
            return response()->json(['message' => 'Choose a SQLite file in the Chase launcher under SMS source.'], 422);
        }

        if (! is_file($path)) {
            return response()->json(['message' => 'Chase could not find the configured SQLite SMS source.'], 422);
        }

        if (! extension_loaded('pdo_sqlite')) {
            return response()->json(['message' => 'Enable the PHP pdo_sqlite extension to import SMS messages.'], 422);
        }

        $tally = $service->ingest(new SqliteSmsSource($path, config('sms.source_name')));

        return response()->json(['processed' => $tally]);
    }
}
