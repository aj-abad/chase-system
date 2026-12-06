<?php

namespace App\Services;

use App\Models\VanLoading;
use App\Services\Pdf\ItemizedTransactionPdf;

class VanLoadingPdfService
{
    public static function generate(VanLoading $vl): string
    {
        $vl->loadMissing(['salesman', 'lines.item']);
        $rows = $vl->lines->map(fn ($line) => [
            $line->item?->code ?? '',
            $line->item_description ?: $line->item?->description,
            $line->uom,
            number_format((float) $line->qty, 2),
            number_format((float) $line->scanned_qty, 2),
            number_format((float) $line->van_unit_price, 2),
            number_format((float) $line->van_invoice_price, 2),
        ])->all();

        return ItemizedTransactionPdf::generate('Van Loading', $vl->id, [
            'Salesman' => $vl->salesman?->name,
            'Delivery' => $vl->delivery_date?->format('m/d/Y'),
            'Vehicle' => $vl->vehicle,
            'Status' => $vl->status,
            'Remarks' => $vl->remarks,
        ], $rows, [
            ['CODE', 18], ['DESCRIPTION', 64], ['UNIT', 12], ['LOADED', 20, 'R'],
            ['SCANNED', 20, 'R'], ['PRICE', 24, 'R'], ['AMOUNT', 28, 'R'],
        ], 'TOTAL LOADED: '.number_format((float) $vl->lines->sum('qty'), 2).'    AMOUNT: '.number_format((float) $vl->lines->sum('van_invoice_price'), 2));
    }
}
