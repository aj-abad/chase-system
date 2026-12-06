<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Expanded Withholding Tax (EWT) — Accounts Payable
    |--------------------------------------------------------------------------
    |
    | Recovered from legacy `ap.exe` (w_voucher_form → cb_compute_ewt):
    |
    |     ewt_amount = round( net_amount / 1.12 * 0.01, 2 )
    |
    | net_amount is VAT-inclusive (12% PH VAT), so dividing by `vat_divisor`
    | strips the VAT and `rate` withholds 1% on the VAT-exclusive base. Both
    | constants were reconstructed from 13,862 penny-exact production rows — the
    | PB-011B decompiler corrupts every decimal literal to `-0`, so these are
    | data-verified, not source-verified. A 0.5% secondary rate exists for some
    | vendors/ATCs (entered via the manual path in legacy); pending SME sign-off.
    |
    */

    'ewt' => [
        'vat_divisor' => env('AP_EWT_VAT_DIVISOR', 1.12),
        'rate' => env('AP_EWT_RATE', 0.01),
    ],

];
