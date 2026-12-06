<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerDiscount;
use App\Models\DiscountTag;
use App\Models\Item;

class SalesCalculationService
{
    /**
     * Resolve the per-customer unit price, conversion, and cascading discounts
     * for an item at a UOM tier. Canonical resolver — used by the line-price
     * endpoint (ItemController@price) and the SMS order builder so they never
     * drift. Order slips reach it via ItemController@price: OrderSlipFactory
     * persists whatever discounts the caller posts and does not resolve its own.
     *
     * discount_source is 'supplier' | 'customer' | 'none' — which TABLE the
     * rates came from. discount_charge is 'INHOUSE' | 'SUPPLIER' | null — who
     * SHOULDERS the discount. They are orthogonal: a CUSTDISC row (source
     * 'supplier') can perfectly well be INHOUSE-funded. Do not conflate them;
     * doing so silently corrupts the supplier claim reports.
     *
     * @return array{price_level:int, unit_price:float, conversion:float, discount_1:float, discount_2:float, discount_3:float, discount_4:float, discount_5:float, discount_amount:float, net_price:float, discount_source:string, discount_charge:?string}
     */
    public static function resolveCustomerLinePrice(Item $item, Customer $customer, string $uom): array
    {
        $priceLevel = $customer->price_matrix ?? 4;
        $tier = ['PC' => 'piece', 'CS' => 'case', 'WH' => 'whole'][$uom] ?? 'piece';
        $unitPrice = (float) ($item->{"{$tier}_price_{$priceLevel}"} ?? 0);

        $convField = ['PC' => null, 'CS' => 'case_conversion', 'WH' => 'whole_conversion'][$uom] ?? null;
        $conversion = $uom === 'PC' ? 1.0 : (float) ($item->{$convField} ?? 1);

        // Precedence: per-supplier override (legacy CUSTDISC) → customer-level → none.
        //
        // There is deliberately no item-level tier. items.DISC1..5 (legacy ITEM.DISC1..5)
        // are the *buying* terms the supplier gives Chase — they mirror the receiving
        // lines, not the sales lines — so they must never reach a customer price. A
        // customer with no CUSTDISC row and discount_enabled=false gets no discount.
        $supplierDiscount = $item->supplier_id
            ? CustomerDiscount::where('customer_id', $customer->id)
                ->where('supplier_id', $item->supplier_id)
                ->first()
            : null;

        // A row tagged as a promo (legacy "Tag/Untag Promo Discount") is a
        // dated agreement: outside its start/end window it does not apply and
        // the customer falls back to the blanket terms. An undated promo runs
        // until it is untagged.
        if ($supplierDiscount && (int) $supplierDiscount->promo_tag === 1) {
            $today = now()->toDateString();
            $starts = $supplierDiscount->start_date?->toDateString();
            $ends = $supplierDiscount->end_date?->toDateString();
            if (($starts !== null && $today < $starts) || ($ends !== null && $today > $ends)) {
                $supplierDiscount = null;
            }
        }

        if ($supplierDiscount && self::isAmountDiscount($supplierDiscount)) {
            // Legacy CUSTDISC "Discount Type: AMOUNT" — a peso figure rather than
            // a rate. It reaches the line as the cascade's `additional` term, i.e.
            // taken off the line after the percentage tiers; no legacy row ever
            // carried one (0 of 3,562 on the loaded data), so this is the
            // screen's parity rather than a rule read off history.
            [$d1, $d2, $d3, $d4, $d5] = [0.0, 0.0, 0.0, 0.0, 0.0];
            $discountAmount = (float) $supplierDiscount->discount_amount;
            $source = 'supplier';
            $charge = DiscountTag::chargeFor(
                DiscountTag::idForCharge($supplierDiscount->funding_source)
                    ?? DiscountTag::idFor($supplierDiscount->discount_tag)
            ) ?? 'INHOUSE';
        } elseif ($supplierDiscount) {
            // Collect the row's non-zero percents (DISC1..5 + DISCA) and fit them into
            // the 5 cascade tiers. The cascade is commutative so order is irrelevant;
            // real CUSTDISC rows never carry more than a couple of non-zero rates.
            $percents = array_values(array_filter([
                (float) $supplierDiscount->discount_1,
                (float) $supplierDiscount->discount_2,
                (float) $supplierDiscount->discount_3,
                (float) $supplierDiscount->discount_4,
                (float) $supplierDiscount->discount_5,
                (float) $supplierDiscount->discount_additional,
            ], fn ($v) => $v > 0));
            [$d1, $d2, $d3, $d4, $d5] = array_pad(array_slice($percents, 0, 5), 5, 0.0);
            $discountAmount = 0.0;
            $source = 'supplier';

            // Who shoulders it (legacy CUSTDISC "Charge to:"). funding_source is
            // the DISCSTR string; discount_tag is the same fact as the raw
            // DISCTAG code, kept as a fallback for rows where only it survived.
            // Legacy's droplist defaulted to INHOUSE when neither was set.
            $charge = DiscountTag::chargeFor(
                DiscountTag::idForCharge($supplierDiscount->funding_source)
                    ?? DiscountTag::idFor($supplierDiscount->discount_tag)
            ) ?? 'INHOUSE';
        } elseif ($customer->discount_enabled) {
            // Blanket per-customer rates, used when no per-supplier row applies.
            $d1 = (float) ($customer->discount_1 ?? 0);
            $d2 = (float) ($customer->discount_2 ?? 0);
            $d3 = (float) ($customer->discount_3 ?? 0);
            $d4 = 0.0;
            $d5 = 0.0;
            $discountAmount = 0.0;
            $source = 'customer';
            // Blanket customer terms are the company's own concession — there is
            // no supplier agreement behind them to bill back.
            $charge = 'INHOUSE';
        } else {
            $d1 = 0.0;
            $d2 = 0.0;
            $d3 = 0.0;
            $d4 = 0.0;
            $d5 = 0.0;
            $discountAmount = 0.0;
            $source = 'none';
            $charge = null;
        }

        return [
            'price_level' => $priceLevel,
            'unit_price' => $unitPrice,
            'conversion' => $conversion,
            'discount_1' => $d1,
            'discount_2' => $d2,
            'discount_3' => $d3,
            'discount_4' => $d4,
            'discount_5' => $d5,
            'discount_amount' => $discountAmount,
            'net_price' => self::applyCascadingDiscount($unitPrice, $d1, $d2, $d3, $d4, $d5, $discountAmount),
            'discount_source' => $source,
            'discount_charge' => $charge,
        ];
    }

    /**
     * Legacy DISCCODE 2 is the AMOUNT type. Eleven migrated rows carry code 2
     * with percentages and no amount — they were typed wrong, not priced in
     * pesos — so the type only takes effect when there is an amount to apply.
     */
    public static function isAmountDiscount(CustomerDiscount $row): bool
    {
        return (int) $row->legacy_disc_code === CustomerDiscount::TYPE_AMOUNT
            && (float) $row->discount_amount > 0;
    }

    /**
     * The single rate a cascade of percentage tiers amounts to, for printing
     * beside the discount amount: 1% then 2% then 0.4% is 3.37%, not 1% and
     * not 3.4%. Printing only the first tier had the SME reading a 1.00% rate
     * next to an amount that was plainly more than 1% of the line.
     *
     * Formula: 100 × (1 − Π(1 − dᵢ/100)) over the non-zero tiers.
     */
    public static function effectiveDiscountPercent(float ...$tiers): float
    {
        $remaining = 1.0;
        foreach ($tiers as $tier) {
            if ($tier > 0) {
                $remaining *= (1 - $tier / 100);
            }
        }

        return round(100 * (1 - $remaining), 2);
    }

    /**
     * Apply 5-tier cascading discount.
     * Cascading is NOT additive (10% + 5% ≠ 15%).
     * Formula: net = amount × (1 - d1/100) × (1 - d2/100) × ... - additional
     */
    public static function applyCascadingDiscount(
        float $amount,
        float $d1,
        float $d2,
        float $d3,
        float $d4,
        float $d5,
        float $additional = 0,
    ): float {
        $net = $amount;

        foreach ([$d1, $d2, $d3, $d4, $d5] as $disc) {
            if ($disc > 0) {
                $net *= (1 - $disc / 100);
            }
        }

        $net -= $additional;

        return round($net, 2);
    }

    /**
     * Calculate a single line item total.
     * Returns [amount, gross, disc_amount, vat].
     *
     * `$additional` is a peso amount PER UNIT (legacy DISCA): on 2,114 of 2,125
     * migrated invoice lines and 9,519 of 9,532 return lines with one, the
     * stored discount is DISCA × QTY. It had been taken off the line once.
     */
    public static function calculateLineTotal(
        float $qty,
        float $price,
        float $d1 = 0,
        float $d2 = 0,
        float $d3 = 0,
        float $d4 = 0,
        float $d5 = 0,
        float $additional = 0,
    ): array {
        $amount = round($qty * $price, 2);
        $gross = self::applyCascadingDiscount($amount, $d1, $d2, $d3, $d4, $d5, round($additional * $qty, 2));
        $discAmount = round($amount - $gross, 2);
        $vat = self::calculateVatInclusive($gross);

        return [
            'amount' => $amount,
            'gross' => $gross,
            'disc_amount' => $discAmount,
            'vat' => $vat,
        ];
    }

    /**
     * Calculate VAT component from a VAT-inclusive amount.
     * Philippine standard: 12%.
     * Formula: vat = amount - (amount / 1.12)
     */
    public static function calculateVatInclusive(float $amount): float
    {
        return round($amount - ($amount / 1.12), 2);
    }

    /** Service-charge modes, legacy TDMS "Item Service Charge Entry". */
    public const SERVICE_NONE = 0;

    public const SERVICE_PERCENTAGE = 1;

    public const SERVICE_AMOUNT = 2;

    /** Flat amount charged per unit rather than per line — the legacy fourth mode. */
    public const SERVICE_AMOUNT_PER_QTY = 3;

    public const SERVICE_CODES = [
        self::SERVICE_NONE,
        self::SERVICE_PERCENTAGE,
        self::SERVICE_AMOUNT,
        self::SERVICE_AMOUNT_PER_QTY,
    ];

    /**
     * The service charge Chase retains on a servicing line.
     *
     * Canonical for every servicing path — the formal create/update, the
     * scan-completion service, and (mirrored) the client's CompletionForm.
     * It lives here rather than in each caller because the four modes were
     * previously reimplemented per call site and mode 3 could not be added
     * without changing all of them.
     *
     * @param  float  $net  the line total after discount (the "gross" column)
     * @param  float  $qty  entered quantity, NOT multiplied by the pack conversion —
     *                      legacy charged per entered unit, so a case counts once
     */
    public static function serviceCharge(int $code, float $net, float $percent, float $flat, float $qty): float
    {
        return match ($code) {
            self::SERVICE_PERCENTAGE => round($net * ($percent / 100), 2),
            self::SERVICE_AMOUNT => round($flat, 2),
            self::SERVICE_AMOUNT_PER_QTY => round($flat * $qty, 2),
            default => 0.0,
        };
    }

    /**
     * Calculate header-level totals from line items.
     * Applies header-level 5-tier cascading discount to the sum of line grosses.
     *
     * @param  array  $lines  Array of line data, each with 'amount' and 'gross' keys
     * @return array [gross_amount, item_amount, discount_amount, final_amount, vat]
     */
    public static function calculateHeaderTotals(
        array $lines,
        float $pdisc1 = 0,
        float $pdisc2 = 0,
        float $pdisc3 = 0,
        float $pdisc4 = 0,
        float $pdisc5 = 0,
        float $additionalDisc = 0,
    ): array {
        $grossAmount = 0;
        $itemAmount = 0;

        foreach ($lines as $line) {
            $grossAmount += $line['amount'];
            $itemAmount += $line['gross'];
        }

        $grossAmount = round($grossAmount, 2);
        $itemAmount = round($itemAmount, 2);

        $finalAmount = self::applyCascadingDiscount(
            $itemAmount, $pdisc1, $pdisc2, $pdisc3, $pdisc4, $pdisc5, $additionalDisc
        );

        $discountAmount = round($itemAmount - $finalAmount, 2);
        $vat = self::calculateVatInclusive($finalAmount);

        return [
            'gross_amount' => $grossAmount,
            'item_amount' => $itemAmount,
            'discount_amount' => $discountAmount,
            'final_amount' => $finalAmount,
            'vat' => $vat,
        ];
    }
}
