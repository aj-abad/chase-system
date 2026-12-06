<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Accounts-payable vendor — sourced from cn-db `acc.vendor`.
 *
 * Separate master from the RMS-sourced `suppliers` table; the vendor ↔ supplier
 * crosswalk is a self-service mapping (`supplier_id`), set via the vendor-link UI.
 */
class Vendor extends Model
{
    protected $guarded = [];

    /** Self-service crosswalk to the RMS supplier (AP-payee → item-supply side). */
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function invoices()
    {
        return $this->hasMany(VendorInvoice::class);
    }

    public function deliveryEntries()
    {
        return $this->hasMany(DeliveryEntry::class);
    }

    public function payees()
    {
        return $this->hasMany(Payee::class);
    }
}
