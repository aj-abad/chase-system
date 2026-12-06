<?php

namespace App\Services;

use App\Models\DamageMemo;
use App\Services\Pdf\ItemizedTransactionPdf;

class DamageMemoPdfService
{
    public static function generate(DamageMemo $dm): string
    {
        $dm->loadMissing(['supplier', 'items.item']);
        $rows = $dm->items->map(fn ($line) => [
            $line->item?->code ?? '',
            $line->item_description ?: $line->item?->description,
            number_format((float) $line->qty, 2),
            $line->uom,
            $line->return_type,
            number_format((float) $line->price, 2),
            number_format((float) $line->amount, 2),
        ])->all();

        return ItemizedTransactionPdf::generate('Damage Memo', $dm->id, [
            'Supplier' => $dm->supplier?->name,
            'Date' => $dm->doc_date?->format('m/d/Y'),
            'Location' => $dm->location,
            'Reference' => $dm->ref_no,
            'Remarks' => $dm->remarks,
        ], $rows, [
            ['CODE', 18], ['DESCRIPTION', 64], ['QTY', 18, 'R'], ['UNIT', 12],
            ['RETURN', 22], ['PRICE', 24, 'R'], ['AMOUNT', 28, 'R'],
        ], 'TOTAL QTY: '.number_format((float) $dm->items->sum('qty'), 2).'    NET AMOUNT: '.number_format((float) $dm->dm_amount, 2));
    }
}
