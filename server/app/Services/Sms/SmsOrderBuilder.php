<?php

namespace App\Services\Sms;

use App\Models\Customer;
use App\Models\Item;
use App\Models\OrderSlip;
use App\Services\OrderSlipFactory;
use App\Services\SalesCalculationService;

/**
 * Turns a validated SMS sales order into an OPEN order slip. Prices and
 * discounts are resolved per the customer's price level via the canonical
 * resolver, then handed to OrderSlipFactory — the same builder the HTTP store
 * path uses — so an SMS-born slip is indistinguishable from a hand-keyed one.
 *
 * Sales (S) only. Bad-order (AB) is staged UNROUTED upstream and never reaches
 * this builder in v1.
 */
class SmsOrderBuilder
{
    public function __construct(private readonly OrderSlipFactory $factory) {}

    public function build(ValidatedSms $sms, string $osDate): OrderSlip
    {
        $customer = Customer::findOrFail($sms->customerId);

        $lineInputs = [];
        foreach ($sms->lines as $line) {
            $item = Item::findOrFail($line->itemId);
            $price = SalesCalculationService::resolveCustomerLinePrice($item, $customer, $line->uom);

            $lineInputs[] = [
                'item_id' => $line->itemId,
                'qty' => $line->qty,
                'uom' => $line->uom,
                'price' => $price['unit_price'],
                'discount_1' => $price['discount_1'],
                'discount_2' => $price['discount_2'],
                'discount_3' => $price['discount_3'],
                'discount_4' => $price['discount_4'],
                'discount_5' => $price['discount_5'],
                'discount_additional' => $price['discount_amount'],
            ];
        }

        return $this->factory->create([
            'customer_id' => $sms->customerId,
            'salesman_id' => $sms->salesmanId,
            'os_date' => $osDate,
            'location' => 'STOCKROOM',
        ], $lineInputs);
    }
}
