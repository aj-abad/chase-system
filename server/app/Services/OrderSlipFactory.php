<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DocStatus;
use App\Models\Item;
use App\Models\OrderSlip;
use Illuminate\Support\Facades\DB;

/**
 * Assembles an OPEN order slip (header + lines + totals) from already-resolved
 * inputs. Single source of truth for order-slip construction — used by the
 * HTTP store path (OrderSlipController@store) and the SMS order builder, so
 * line shape and header math never diverge between channels.
 *
 * Order slips carry no header discounts (architectural rule).
 */
class OrderSlipFactory
{
    /**
     * @param  array<string,mixed>  $header  customer_id, salesman_id, os_date,
     *                                       location?, terms?, ref_no?, ref_date?,
     *                                       delivery_date?, vehicle?, remarks?
     * @param  array<int,array<string,mixed>>  $lineInputs  each: item_id, qty, uom,
     *                                                      price, discount_1..5?, discount_additional?
     */
    public function create(array $header, array $lineInputs, ?int $createdBy = null): OrderSlip
    {
        $customer = Customer::findOrFail($header['customer_id']);

        $header['company'] = $customer->name;
        $header['customer_group_id'] = $customer->customer_group_id;
        $header['terms'] = $header['terms'] ?? $customer->terms ?? 0;
        $header['due_date'] = isset($header['os_date'])
            ? date('Y-m-d', strtotime($header['os_date'].' + '.(int) $header['terms'].' days'))
            : null;
        $header['doc_status_id'] = DocStatus::idFor('OPEN');
        $header['pay_type'] = ($header['terms'] ?? 0) > 0 ? 'CREDIT' : 'CASH';
        $header['pay_amount'] = 0;
        $header['created_by'] = $createdBy;

        $location = $header['location'] ?? 'STOCKROOM';

        $lineData = [];
        $lineTotals = [];

        foreach ($lineInputs as $index => $input) {
            $item = Item::findOrFail($input['item_id']);
            $uom = $input['uom'];

            $convFieldMap = ['PC' => null, 'CS' => 'case_conversion', 'WH' => 'whole_conversion'];
            $conversion = $uom === 'PC' ? 1 : ($item->{$convFieldMap[$uom]} ?? 1);

            $d1 = (float) ($input['discount_1'] ?? 0);
            $d2 = (float) ($input['discount_2'] ?? 0);
            $d3 = (float) ($input['discount_3'] ?? 0);
            $d4 = (float) ($input['discount_4'] ?? 0);
            $d5 = (float) ($input['discount_5'] ?? 0);
            $dA = (float) ($input['discount_additional'] ?? 0);

            $calc = SalesCalculationService::calculateLineTotal(
                (float) $input['qty'], (float) $input['price'],
                $d1, $d2, $d3, $d4, $d5, $dA,
            );

            $lineTotals[] = $calc;

            $lineData[] = [
                'line_number' => $index + 1,
                'item_id' => $item->id,
                'item_description' => $item->short_description ?? $item->description,
                'price_level' => $customer->price_matrix ?? 4,
                'qty' => $input['qty'],
                'uom' => $uom,
                'conversion' => $conversion,
                'price' => $input['price'],
                'amount' => $calc['amount'],
                'gross' => $calc['gross'],
                'vat' => $calc['vat'],
                'discount_code' => 1,
                'discount_1' => $d1,
                'discount_2' => $d2,
                'discount_3' => $d3,
                'discount_4' => $d4,
                'discount_5' => $d5,
                'discount_additional' => $dA,
                'discount_amount' => $calc['disc_amount'],
                'net_cost' => $item->cost_net ?? 0,
                'unit_net_cost' => $item->cost_net ?? 0,
                'supplier_id' => $item->supplier_id,
                'supplier_cost' => $item->supplier_cost ?? 0,
                'item_type' => $item->type,
                'taxable' => $item->taxable,
                'with_serial' => $item->with_serial,
                'with_expiry' => $item->with_expiry,
                'location' => $location,
            ];
        }

        $headerCalc = SalesCalculationService::calculateHeaderTotals($lineTotals);

        $header['gross_amount'] = $headerCalc['gross_amount'];
        $header['item_amount'] = $headerCalc['item_amount'];
        $header['item_discount_amount'] = array_sum(array_column($lineTotals, 'disc_amount'));
        $header['os_amount'] = $headerCalc['final_amount'];
        $header['os_vat'] = $headerCalc['vat'];
        $header['os_qty'] = array_sum(array_column($lineInputs, 'qty'));
        $header['os_cost'] = array_sum(array_map(
            fn ($line, $input) => ($line['net_cost'] ?? 0) * (float) $input['qty'],
            $lineData,
            $lineInputs,
        ));
        $header['balance'] = $headerCalc['final_amount'];

        return DB::transaction(function () use ($header, $lineData) {
            $orderSlip = OrderSlip::create($header);

            foreach ($lineData as $line) {
                $orderSlip->items()->create($line);
            }

            return $orderSlip;
        });
    }
}
