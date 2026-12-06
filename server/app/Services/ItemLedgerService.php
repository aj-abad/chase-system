<?php

namespace App\Services;

use App\Models\Item;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The panels of the legacy Item Ledger (ALEDGER, over ITMHIST): the stock-on-hand
 * and ending-balance blocks, the Sales Statistics summary, and the off-take
 * browse. The ledger's movement list itself lives in ItemController@ledger;
 * these are the aggregates that sat around it.
 *
 * Two honest limits, both from the migrated data rather than the port:
 *
 *  - **Ending balance is reconstructed, not stored.** `item_histories` carries a
 *    global begin/end inventory per row but nothing per location, so a balance
 *    as at a date is computed by rolling today's per-location stock backwards
 *    over the movements since. That is exact for any location whose movements
 *    all carry `location_1`, and drifts for rows that do not — which is why the
 *    payload reports how many rows were unlocated rather than hiding it.
 *
 *  - **There is no POS channel in this dataset.** Legacy's Sales Statistics
 *    split POS against SI; movement codes 98/99 have no migrated rows and no
 *    `movement_types` entry, so the split that can actually be made is the one
 *    the data has: invoice (206/207) against truck/van (217/307).
 */
class ItemLedgerService
{
    /** Legacy per-location stock columns on `items`, keyed by the ITMHIST location string. */
    public const LOCATIONS = [
        'STOCKROOM' => 'stock_stockroom',
        'SELLING AREA' => 'stock_selling_area',
        'BAD ORDER' => 'stock_bad_order',
        'BIN' => 'stock_bin',
    ];

    /** Sales / return movement codes per channel (see the class note on POS). */
    private const CHANNELS = [
        'invoice' => ['sales' => ['206'], 'returns' => ['207']],
        'truck' => ['sales' => ['217'], 'returns' => ['307']],
    ];

    /**
     * Stock On Hand — the live per-location figures plus the Total Stocks line
     * legacy showed underneath them and this port had left the reader to add up.
     *
     * @return array<string, float>
     */
    public static function stockOnHand(Item $item): array
    {
        $panel = [];
        foreach (self::LOCATIONS as $label => $column) {
            $panel[$column] = (float) ($item->{$column} ?? 0);
        }
        $panel['total_stocks'] = round(array_sum($panel), 2);

        return $panel;
    }

    /**
     * Ending Balance — the per-location balance as at `$asOf`, reconstructed by
     * unwinding every movement after that date from today's stock. Returns the
     * live figures unchanged when no date is given.
     *
     * @return array{as_of: ?string, balances: array<string, float>, total_stocks: float, unlocated_movements: int}
     */
    public static function endingBalance(Item $item, ?string $asOf = null): array
    {
        $live = self::stockOnHand($item);
        unset($live['total_stocks']);

        if ($asOf === null) {
            return [
                'as_of' => null,
                'balances' => $live,
                'total_stocks' => round(array_sum($live), 2),
                'unlocated_movements' => 0,
            ];
        }

        // Filtered on transaction_date, matching the movement list this panel
        // sits beside — the ledger is a posting-date view. The period reports
        // below use doc_date instead, as the whole report engine does.
        $after = DB::table('item_histories')
            ->where('item_id', $item->id)
            ->whereDate('transaction_date', '>', $asOf)
            ->selectRaw('location_1, '
                ."COALESCE(SUM(CASE WHEN sign = '-' THEN -1 ELSE 1 END * COALESCE(qty, 0) * COALESCE(conversion, 1)), 0) AS delta, "
                .'COUNT(*) AS rows_count')
            ->groupBy('location_1')
            ->get();

        $balances = $live;
        $unlocated = 0;

        foreach ($after as $row) {
            $column = self::LOCATIONS[strtoupper(trim((string) $row->location_1))] ?? null;
            if ($column === null) {
                $unlocated += (int) $row->rows_count;

                continue;
            }
            // Walking backwards: a movement that added stock after the cut-off
            // means there was less of it at the cut-off.
            $balances[$column] = round($balances[$column] - (float) $row->delta, 2);
        }

        return [
            'as_of' => $asOf,
            'balances' => $balances,
            'total_stocks' => round(array_sum($balances), 2),
            'unlocated_movements' => $unlocated,
        ];
    }

    /**
     * Sales Statistics — sales and returns per channel over a period, with the
     * per-day averages legacy printed beside them.
     *
     * Quantities are in pieces (base units); `qty * conversion` is what every
     * other movement reader in this codebase treats as the base quantity.
     *
     * @return array<string, mixed>
     */
    public static function salesStatistics(Item $item, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $codes = [];
        foreach (self::CHANNELS as $channel) {
            $codes = [...$codes, ...$channel['sales'], ...$channel['returns']];
        }

        $rows = DB::table('item_histories as ih')
            ->join('movement_types as mt', 'ih.movement_type_id', '=', 'mt.id')
            ->where('ih.item_id', $item->id)
            ->whereBetween('ih.doc_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('mt.code', $codes)
            ->groupBy('mt.code')
            ->selectRaw('mt.code, '
                .'COALESCE(SUM(COALESCE(ih.qty, 0) * COALESCE(ih.conversion, 1)), 0) AS qty, '
                .'COALESCE(SUM(COALESCE(ih.qty, 0) * COALESCE(ih.conversion, 1) * COALESCE(ih.item_price, 0)), 0) AS amount, '
                .'COUNT(*) AS line_count')
            ->get()
            ->keyBy('code');

        $days = max(1, $from->diffInDays($to) + 1);
        $channels = [];
        $totalQty = 0.0;
        $totalAmount = 0.0;
        $totalReturnQty = 0.0;
        $totalReturnAmount = 0.0;

        foreach (self::CHANNELS as $name => $spec) {
            $sales = self::sumCodes($rows, $spec['sales']);
            $returns = self::sumCodes($rows, $spec['returns']);

            $channels[$name] = [
                'sales_qty' => $sales['qty'],
                'sales_amount' => $sales['amount'],
                'returns_qty' => $returns['qty'],
                'returns_amount' => $returns['amount'],
                'net_qty' => round($sales['qty'] - $returns['qty'], 2),
                'net_amount' => round($sales['amount'] - $returns['amount'], 2),
            ];

            $totalQty += $sales['qty'];
            $totalAmount += $sales['amount'];
            $totalReturnQty += $returns['qty'];
            $totalReturnAmount += $returns['amount'];
        }

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'days' => $days,
            'channels' => $channels,
            'total' => [
                'sales_qty' => round($totalQty, 2),
                'sales_amount' => round($totalAmount, 2),
                'returns_qty' => round($totalReturnQty, 2),
                'returns_amount' => round($totalReturnAmount, 2),
                'net_qty' => round($totalQty - $totalReturnQty, 2),
                'net_amount' => round($totalAmount - $totalReturnAmount, 2),
            ],
            'per_day' => [
                'sales_qty' => round($totalQty / $days, 2),
                'sales_amount' => round($totalAmount / $days, 2),
                'net_qty' => round(($totalQty - $totalReturnQty) / $days, 2),
                'net_amount' => round(($totalAmount - $totalReturnAmount) / $days, 2),
            ],
        ];
    }

    /**
     * Off-Take analysis — net movement bucketed by week, shown in both cases
     * and pieces with each week's share of the period, plus the weekly and
     * daily averages. Off-take nets returns against sales, so a week whose
     * returns beat its sales is legitimately negative.
     *
     * @return array<string, mixed>
     */
    public static function offTake(Item $item, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $codes = [...self::CHANNELS['invoice']['sales'], ...self::CHANNELS['invoice']['returns'],
            ...self::CHANNELS['truck']['sales'], ...self::CHANNELS['truck']['returns']];

        // Off-take reads the sign, not the code: a sale leaves inventory ('-')
        // and counts positive, a return comes back ('+') and counts negative.
        $direction = "CASE WHEN ih.sign = '-' THEN 1 ELSE -1 END";
        $base = 'COALESCE(ih.qty, 0) * COALESCE(ih.conversion, 1)';

        $rows = DB::table('item_histories as ih')
            ->join('movement_types as mt', 'ih.movement_type_id', '=', 'mt.id')
            ->where('ih.item_id', $item->id)
            ->whereBetween('ih.doc_date', [$from->toDateString(), $to->toDateString()])
            ->whereIn('mt.code', $codes)
            ->groupByRaw("date_trunc('week', ih.doc_date)")
            ->selectRaw("date_trunc('week', ih.doc_date) AS week_start, "
                ."COALESCE(SUM({$direction} * {$base}), 0) AS qty, "
                ."COALESCE(SUM({$direction} * {$base} * COALESCE(ih.item_price, 0)), 0) AS amount")
            ->orderByRaw("date_trunc('week', ih.doc_date)")
            ->get();

        $conversion = max(1.0, (float) ($item->case_conversion ?? 1));
        $totalPieces = round((float) $rows->sum('qty'), 2);

        $weeks = $rows->map(fn ($row) => [
            'week_start' => self::dateString($row->week_start),
            'qty_pc' => round((float) $row->qty, 2),
            'qty_cs' => round((float) $row->qty / $conversion, 2),
            'amount' => round((float) $row->amount, 2),
            // Share of the period. Taken against the absolute total so a period
            // that nets to zero does not divide by zero or invert the signs.
            'percent' => abs($totalPieces) < 0.005 ? 0.0 : round((float) $row->qty / abs($totalPieces) * 100, 2),
        ])->values();

        // Averaged over the calendar span, not over the weeks that happened to
        // have movement: a dead week is part of the off-take rate, and dropping
        // it would flatter a slow-moving item.
        $days = max(1, $from->diffInDays($to) + 1);
        $weekCount = max(1, (int) ceil($days / 7));

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'case_conversion' => $conversion,
            'weeks' => $weeks,
            'total' => [
                'qty_pc' => $totalPieces,
                'qty_cs' => round($totalPieces / $conversion, 2),
                'amount' => round((float) $rows->sum('amount'), 2),
            ],
            'average' => [
                'weekly_pc' => round($totalPieces / $weekCount, 2),
                'weekly_cs' => round($totalPieces / $conversion / $weekCount, 2),
                'daily_pc' => round($totalPieces / $days, 2),
                'daily_cs' => round($totalPieces / $conversion / $days, 2),
            ],
        ];
    }

    /**
     * @param  Collection<string, object>  $rows
     * @param  list<string>  $codes
     * @return array{qty: float, amount: float}
     */
    private static function sumCodes($rows, array $codes): array
    {
        $qty = 0.0;
        $amount = 0.0;
        foreach ($codes as $code) {
            $row = $rows->get($code);
            if (! $row) {
                continue;
            }
            $qty += (float) $row->qty;
            $amount += (float) $row->amount;
        }

        return ['qty' => round($qty, 2), 'amount' => round($amount, 2)];
    }

    /** Postgres hands back date_trunc as a timestamp string; keep only the date. */
    private static function dateString($value): string
    {
        return substr((string) $value, 0, 10);
    }
}
