<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * Purchase Order document PDF (A4 portrait) — the legacy TPO009 printout.
 *
 * The "With Cost?" prompt is a real distinction, not a formatting nicety: the
 * copy that goes to the supplier shows what is being ordered, and the internal
 * copy also shows what it costs. {@see generate()} takes `$withCost` and drops
 * the whole money block when it is false, rather than blanking figures and
 * leaving suspicious empty columns.
 *
 * Column widths sum to 186mm, the printable width at the 12mm margins the other
 * document services use.
 */
class PurchaseOrderPdfService
{
    private const FONT = 'GeistMono';

    private const ROW_H = 5;

    /** Layout without costs — the supplier's copy. */
    private const COLS_PLAIN = [
        'line' => 12,
        'item' => 26,
        'description' => 92,
        'qty' => 20,
        'uom' => 16,
        'stocks' => 20,
    ];

    /** Layout with costs — the internal copy. */
    private const COLS_COSTED = [
        'line' => 10,
        'item' => 24,
        'description' => 56,
        'qty' => 18,
        'uom' => 14,
        'stocks' => 18,
        'unit_cost' => 22,
        'amount' => 24,
    ];

    /** Rows that fit below the header block before a page break is needed. */
    private const FIRST_PAGE_ROWS = 28;

    private const LATER_PAGE_ROWS = 44;

    public static function generate(PurchaseOrder $po, bool $withCost = true): string
    {
        $po->loadMissing(['supplier', 'items.item']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'auto_page_break' => false,
            'font_family' => self::FONT,
        ]);

        $docNo = self::docNo($po);
        $pdf->SetTitle("Purchase Order #$docNo");

        self::renderHeader($pdf, $po, $docNo, $withCost);
        self::renderLines($pdf, $po, $withCost);

        if ($withCost) {
            self::renderTotals($pdf, $po);
        }

        self::renderSignatures($pdf);

        return $pdf->Output('S');
    }

    private static function renderHeader(FPDF $pdf, PurchaseOrder $po, string $docNo, bool $withCost): void
    {
        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, 'PURCHASE ORDER', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        // A PO that is not POSTED is not an order anyone should act on.
        $status = (string) ($po->doc_status_name ?? '');
        if (! in_array($status, ['POSTED', 'PRINTED'], true)) {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(0, 6, "*** $status — NOT AN ORDER ***", 0, 1, 'C');
        }

        $pdf->Ln(3);

        $supplier = trim(($po->supplier?->code ?? '').' '.($po->supplier?->name ?? $po->supplier_name ?? ''));

        $pdf->SetFont(self::FONT, '', 10);
        self::field($pdf, 'P.O. No.', $docNo, 'Date', self::date($po->doc_date));
        self::field($pdf, 'Supplier', $supplier, 'Terms', (string) ($po->payment_terms ?? $po->terms ?? ''));
        self::field($pdf, 'Deliver to', trim((string) ($po->branch_description ?? $po->location ?? '')), 'Deliver by', self::date($po->delivery_date));
        self::field($pdf, 'Reference', (string) ($po->ref_no ?? ''), 'Status', $status);

        $remarks = trim((string) ($po->remarks ?? ''));
        if ($remarks !== '') {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(26, 6, 'Remarks', 0, 0, 'L');
            $pdf->SetFont(self::FONT, '', 10);
            $pdf->MultiCell(0, 6, self::ascii($remarks), 0, 'L');
        }

        $pdf->Ln(2);
        self::renderLineHeader($pdf, $withCost);
    }

    private static function renderLineHeader(FPDF $pdf, bool $withCost): void
    {
        $cols = $withCost ? self::COLS_COSTED : self::COLS_PLAIN;

        $pdf->SetFont(self::FONT, 'B', 8);
        $pdf->Cell($cols['line'], 6, '#', 1, 0, 'R');
        $pdf->Cell($cols['item'], 6, 'Item', 1, 0, 'L');
        $pdf->Cell($cols['description'], 6, 'Description', 1, 0, 'L');
        $pdf->Cell($cols['qty'], 6, 'Qty', 1, 0, 'R');
        $pdf->Cell($cols['uom'], 6, 'UOM', 1, 0, 'C');
        // On-hand at the time of ordering — the buyer's justification for the
        // quantity, and the column legacy printed beside it.
        $pdf->Cell($cols['stocks'], 6, 'Stocks', 1, $withCost ? 0 : 1, 'R');

        if ($withCost) {
            $pdf->Cell($cols['unit_cost'], 6, 'Unit Cost', 1, 0, 'R');
            $pdf->Cell($cols['amount'], 6, 'Amount', 1, 1, 'R');
        }
    }

    private static function renderLines(FPDF $pdf, PurchaseOrder $po, bool $withCost): void
    {
        $cols = $withCost ? self::COLS_COSTED : self::COLS_PLAIN;
        $lines = $po->items->sortBy('line_number');

        if ($lines->isEmpty()) {
            $pdf->SetFont(self::FONT, '', 8);
            $pdf->Cell(array_sum($cols), self::ROW_H, 'No items on this order.', 1, 1, 'C');

            return;
        }

        $pdf->SetFont(self::FONT, '', 8);
        $printed = 0;
        $limit = self::FIRST_PAGE_ROWS;

        foreach ($lines as $line) {
            if ($printed >= $limit) {
                $pdf->AddPage();
                self::renderLineHeader($pdf, $withCost);
                $pdf->SetFont(self::FONT, '', 8);
                $printed = 0;
                $limit = self::LATER_PAGE_ROWS;
            }

            $pdf->Cell($cols['line'], self::ROW_H, (string) $line->line_number, 1, 0, 'R');
            $pdf->Cell($cols['item'], self::ROW_H, self::clip((string) ($line->item?->code ?? ''), 14), 1, 0, 'L');
            $pdf->Cell($cols['description'], self::ROW_H, self::clip((string) ($line->item_description ?? $line->item?->description ?? ''), $withCost ? 34 : 56), 1, 0, 'L');
            $pdf->Cell($cols['qty'], self::ROW_H, self::num($line->qty, 0), 1, 0, 'R');
            $pdf->Cell($cols['uom'], self::ROW_H, self::clip(strtoupper((string) ($line->uom ?? '')), 8), 1, 0, 'C');
            $pdf->Cell($cols['stocks'], self::ROW_H, self::num($line->stocks, 0), 1, $withCost ? 0 : 1, 'R');

            if ($withCost) {
                $pdf->Cell($cols['unit_cost'], self::ROW_H, self::num($line->po_unit_cost), 1, 0, 'R');
                $pdf->Cell($cols['amount'], self::ROW_H, self::num($line->po_item_cost), 1, 1, 'R');
            }

            $printed++;
        }
    }

    private static function renderTotals(FPDF $pdf, PurchaseOrder $po): void
    {
        $pdf->Ln(3);
        self::summary($pdf, 'Item amount', $po->item_amount ?? $po->po_amount);
        self::summary($pdf, 'Add-on amount', $po->item_add_amount);
        self::summary($pdf, 'VAT (inclusive)', $po->po_vat);
        self::summary($pdf, 'TOTAL', $po->po_amount, true);
    }

    private static function renderSignatures(FPDF $pdf): void
    {
        $pdf->Ln(12);
        $pdf->SetFont(self::FONT, '', 9);

        $w = 58;
        $pdf->Cell($w, 5, str_repeat('_', 26), 0, 0, 'C');
        $pdf->Cell(6, 5, '', 0, 0);
        $pdf->Cell($w, 5, str_repeat('_', 26), 0, 0, 'C');
        $pdf->Cell(6, 5, '', 0, 0);
        $pdf->Cell($w, 5, str_repeat('_', 26), 0, 1, 'C');

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($w, 4, 'Prepared by', 0, 0, 'C');
        $pdf->Cell(6, 4, '', 0, 0);
        $pdf->Cell($w, 4, 'Approved by', 0, 0, 'C');
        $pdf->Cell(6, 4, '', 0, 0);
        $pdf->Cell($w, 4, 'Supplier acknowledgement', 0, 1, 'C');
    }

    private static function field(FPDF $pdf, string $l1, string $v1, string $l2, string $v2): void
    {
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(26, 6, $l1, 0, 0, 'L');
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->Cell(68, 6, self::clip($v1, 40), 0, 0, 'L');
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(26, 6, $l2, 0, 0, 'L');
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->Cell(0, 6, self::clip($v2, 28), 0, 1, 'L');
    }

    private static function summary(FPDF $pdf, string $label, $value, bool $bold = false): void
    {
        $pdf->SetFont(self::FONT, $bold ? 'B' : '', 10);
        $pdf->Cell(146, 6, $label, 0, 0, 'R');
        $pdf->Cell(40, 6, self::num($value), 0, 1, 'R');
    }

    private static function docNo(PurchaseOrder $po): string
    {
        return str_pad((string) $po->id, 10, '0', STR_PAD_LEFT);
    }

    private static function date($value): string
    {
        return $value ? date('m/d/Y', strtotime((string) $value)) : '';
    }

    private static function num($value, int $decimals = 2): string
    {
        return number_format((float) ($value ?? 0), $decimals);
    }

    private static function clip(string $text, int $max): string
    {
        $text = self::ascii($text);

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1).'.' : $text;
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }
}
