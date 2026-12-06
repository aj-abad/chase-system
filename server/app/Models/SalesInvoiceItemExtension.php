<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalesInvoiceItemExtension extends Model
{
    protected $guarded = [];

    protected $casts = [
        'si_date' => 'date',
        'expiry' => 'date',
        'qty' => 'decimal:2',
        'conversion' => 'decimal:2',
        'price' => 'decimal:2',
        'amount' => 'decimal:2',
        'gross' => 'decimal:2',
        'vat' => 'decimal:2',
        'disc_1' => 'decimal:2',
        'disc_2' => 'decimal:2',
        'disc_3' => 'decimal:2',
        'disc_4' => 'decimal:2',
        'disc_5' => 'decimal:2',
        'disc_amount' => 'decimal:2',
        'disc_total' => 'decimal:2',
        'net_cost' => 'decimal:2',
        'unit_net_cost' => 'decimal:2',
        'os_qty' => 'decimal:2',
        'os_conversion' => 'decimal:2',
        'ret_qty' => 'decimal:2',
        'ret_conversion' => 'decimal:2',
        'scan_qty' => 'decimal:2',
        'scan_conversion' => 'decimal:2',
        'supplier_cost' => 'decimal:2',
        'taxable' => 'boolean',
        'with_serial' => 'boolean',
        'with_expiry' => 'boolean',
        'process_tag' => 'boolean',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function salesInvoiceItem()
    {
        return $this->belongsTo(SalesInvoiceItem::class);
    }
}
