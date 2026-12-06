<?php

namespace App\Services;

use App\Models\Voucher;

/**
 * Expanded Withholding Tax (EWT) — recovered from legacy `ap.exe`
 * (w_voucher_form → cb_compute_ewt). EWT is computed per invoice line on the
 * VAT-inclusive net:
 *
 *     ewt_amount = round( net_amount / 1.12 * 0.01, 2 )   // 1% on the VAT-exclusive base
 *
 * Constants live in config/accounting.php (data-verified, not source-verified —
 * the decompiler corrupts decimal literals). Lines flagged is_manual keep their
 * operator-typed amount; non-EWT, non-manual lines are zeroed. The header
 * `ewt_amount` is the sum of the line amounts (legacy ctotal_ewt_amount).
 */
class VoucherEwtService
{
    /** Per-line EWT on a VAT-inclusive net amount. */
    public static function compute(float $net): float
    {
        $divisor = (float) config('accounting.ewt.vat_divisor');
        $rate = (float) config('accounting.ewt.rate');

        if ($divisor == 0.0) {
            return 0.0;
        }

        return round($net / $divisor * $rate, 2);
    }

    /**
     * Recompute every invoice line's EWT (honouring is_manual) and return the
     * header total. Persists any line whose computed value changed.
     */
    public static function recompute(Voucher $voucher): float
    {
        $total = 0.0;

        foreach ($voucher->vendorInvoices as $invoice) {
            // Manual override: keep the typed value verbatim, just roll it up.
            if ($invoice->is_manual === 'Y') {
                $total += (float) ($invoice->ewt_amount ?? 0);

                continue;
            }

            if ($invoice->is_ewt === 'Y') {
                $ewt = self::compute((float) ($invoice->net_amount ?? 0));
                $total += $ewt;
            } else {
                $ewt = 0.0;
            }

            if ((float) ($invoice->ewt_amount ?? 0) !== $ewt) {
                $invoice->ewt_amount = $ewt;
                $invoice->save();
            }
        }

        return round($total, 2);
    }
}
