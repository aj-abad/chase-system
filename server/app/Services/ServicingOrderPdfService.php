<?php

namespace App\Services;

use App\Models\ServicingOrder;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * Supplier-servicing document PDF (A4 portrait) — the legacy TDMS020
 * "SUPPLIER SERVICING" printout.
 *
 * A servicing order is a three-party document: the supplier consigns goods,
 * the customer receives them, and Chase keeps a service charge. The layout
 * follows that shape — parties block, itemised lines carrying both the
 * discount and the service charge per line, then a summary that separates
 * what the supplier is billed from what Chase keeps.
 *
 * Column widths sum to 190mm, the printable width at the 10mm margins used by
 * the other document services.
 */
class ServicingOrderPdfService
{
    private const FONT = 'GeistMono';

    /** Item / Description / Qty / UOM / Price / Amount / Disc / Gross / Svc — 190mm total. */
    private const COLS = [
        'item' => 22,
        'description' => 52,
        'qty' => 14,
        'uom' => 12,
        'price' => 20,
        'amount' => 22,
        'discount' => 16,
        'gross' => 16,
        'service' => 16,
    ];

    private const ROW_H = 5;

    /** Rows that fit below the header block before a page break is needed. */
    private const FIRST_PAGE_ROWS = 30;

    private const LATER_PAGE_ROWS = 44;

    public static function generate(ServicingOrder $order): string
    {
        $order->loadMissing(['supplier', 'customer', 'lines.item']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 10,
            'margin_top' => 10,
            'auto_page_break' => false,
            'font_family' => self::FONT,
        ]);

        $docNo = self::docNo($order);
        $pdf->SetTitle("Supplier Servicing #$docNo");

        self::renderTitle($pdf, $order, $docNo);
        self::renderParties($pdf, $order);
        self::renderLines($pdf, $order);
        self::renderSummary($pdf, $order);
        self::renderSignatures($pdf);

        return $pdf->Output('S');
    }

    private static function renderTitle(FPDF $pdf, ServicingOrder $order, string $docNo): void
    {
        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, 'SUPPLIER SERVICING', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        // A servicing order that is not POSTED is not a claimable document; say
        // so on the face of the paper rather than letting a draft circulate as
        // if it were final.
        $status = (string) ($order->doc_status_name ?? '');
        if ($status !== 'POSTED') {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(0, 6, "*** $status — NOT A FINAL DOCUMENT ***", 0, 1, 'C');
        }

        $pdf->Ln(3);

        $pdf->SetFont(self::FONT, '', 10);
        self::field($pdf, 'S.S. No.', $docNo, 'Date', self::date($order->dm_date));
        self::field($pdf, 'Doc Type', (string) ($order->doc_type ?? ''), 'Ref No.', (string) ($order->ref_no ?? ''));
        self::field($pdf, 'Status', $status, 'Claim', (string) ($order->pay_status_name ?? ''));
    }

    private static function renderParties(FPDF $pdf, ServicingOrder $order): void
    {
        $supplier = trim(($order->supplier?->code ?? '').' '.($order->supplier?->name ?? $order->supplier_name ?? ''));
        $customer = trim(($order->customer?->code ?? '').' '.($order->customer?->name ?? $order->customer_name ?? ''));

        self::field($pdf, 'Supplier', $supplier, 'Location', (string) ($order->location ?? ''));
        self::field($pdf, 'Customer', $customer, 'Picker', (string) ($order->picker ?? ''));

        $remarks = trim((string) ($order->remarks ?? ''));
        if ($remarks !== '') {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(26, 6, 'Remarks', 0, 0, 'L');
            $pdf->SetFont(self::FONT, '', 10);
            $pdf->MultiCell(0, 6, self::ascii($remarks), 0, 'L');
        }

        $pdf->Ln(2);
    }

    private static function renderLines(FPDF $pdf, ServicingOrder $order): void
    {
        self::renderLineHeader($pdf);

        $pdf->SetFont(self::FONT, '', 8);
        $printed = 0;
        $limit = self::FIRST_PAGE_ROWS;

        foreach ($order->lines->sortBy('sort_order') as $line) {
            if ($printed >= $limit) {
                $pdf->AddPage();
                self::renderLineHeader($pdf);
                $pdf->SetFont(self::FONT, '', 8);
                $printed = 0;
                $limit = self::LATER_PAGE_ROWS;
            }

            self::renderLine($pdf, $line);
            $printed++;
        }

        if ($order->lines->isEmpty()) {
            $pdf->Cell(array_sum(self::COLS), self::ROW_H, 'No items on this document.', 1, 1, 'C');
        }
    }

    private static function renderLineHeader(FPDF $pdf): void
    {
        $pdf->SetFont(self::FONT, 'B', 8);
        $pdf->Cell(self::COLS['item'], 6, 'Item', 1, 0, 'L');
        $pdf->Cell(self::COLS['description'], 6, 'Description', 1, 0, 'L');
        $pdf->Cell(self::COLS['qty'], 6, 'Qty', 1, 0, 'R');
        $pdf->Cell(self::COLS['uom'], 6, 'UOM', 1, 0, 'C');
        $pdf->Cell(self::COLS['price'], 6, 'Price', 1, 0, 'R');
        $pdf->Cell(self::COLS['amount'], 6, 'Amount', 1, 0, 'R');
        $pdf->Cell(self::COLS['discount'], 6, 'Disc', 1, 0, 'R');
        $pdf->Cell(self::COLS['gross'], 6, 'Gross', 1, 0, 'R');
        $pdf->Cell(self::COLS['service'], 6, 'Svc', 1, 1, 'R');
    }

    private static function renderLine(FPDF $pdf, $line): void
    {
        // Pack size rides with the unit the way it does on the pick sheet, so a
        // CS line reads "CS12" and the reader can check the count without
        // opening the item master.
        $uom = strtoupper((string) ($line->uom ?? ''));
        $conv = (float) ($line->conversion ?? 0);
        $uomLabel = in_array($uom, ['CS', 'WH'], true) && $conv > 1 ? $uom.(int) $conv : $uom;

        $pdf->Cell(self::COLS['item'], self::ROW_H, self::clip((string) ($line->item?->code ?? ''), 12), 1, 0, 'L');
        $pdf->Cell(self::COLS['description'], self::ROW_H, self::clip((string) ($line->item_description ?? $line->item?->description ?? ''), 32), 1, 0, 'L');
        $pdf->Cell(self::COLS['qty'], self::ROW_H, self::num($line->qty, 0), 1, 0, 'R');
        $pdf->Cell(self::COLS['uom'], self::ROW_H, self::clip($uomLabel, 7), 1, 0, 'C');
        $pdf->Cell(self::COLS['price'], self::ROW_H, self::num($line->price), 1, 0, 'R');
        $pdf->Cell(self::COLS['amount'], self::ROW_H, self::num($line->amount), 1, 0, 'R');
        $pdf->Cell(self::COLS['discount'], self::ROW_H, self::num($line->discount_amount), 1, 0, 'R');
        $pdf->Cell(self::COLS['gross'], self::ROW_H, self::num($line->gross), 1, 0, 'R');
        $pdf->Cell(self::COLS['service'], self::ROW_H, self::num($line->service_amount), 1, 1, 'R');

        // Serial / lot / expiry ride under their line rather than in a column of
        // their own — they are present on a minority of items and would waste
        // 30mm of width on every other row.
        $trace = array_filter([
            $line->serial_no ? 'S/N '.$line->serial_no : null,
            $line->lot_no ? 'LOT '.$line->lot_no : null,
            $line->expiry ? 'EXP '.self::date($line->expiry) : null,
        ]);

        if ($trace !== []) {
            $pdf->SetFont(self::FONT, '', 7); // only Regular/Bold GeistMono are bundled; 'I' is an FPDF fatal
            $pdf->Cell(self::COLS['item'], 4, '', 1, 0);
            $pdf->Cell(array_sum(self::COLS) - self::COLS['item'], 4, '  '.self::ascii(implode('   ', $trace)), 1, 1, 'L');
            $pdf->SetFont(self::FONT, '', 8);
        }
    }

    /**
     * The money story in the order the parties care about: what the goods were
     * worth, what came off, what the supplier is billed, and — kept separate —
     * what Chase retains as the service charge.
     */
    private static function renderSummary(FPDF $pdf, ServicingOrder $order): void
    {
        $service = (float) $order->lines->sum('service_amount');
        $goods = (float) ($order->gross_amount ?? 0);
        $billed = (float) ($order->dm_amount ?? 0);

        $pdf->Ln(3);
        self::summary($pdf, 'Item amount', $order->item_amount);
        self::summary($pdf, 'Less: discounts', $order->discount_amount);
        self::summary($pdf, 'Goods (net of discount)', $goods);
        self::summary($pdf, 'Service charge retained', $service);
        self::summary($pdf, 'VAT (inclusive)', $order->dm_vat);
        self::summary($pdf, 'TOTAL BILLED TO SUPPLIER', $billed, true);
    }

    private static function renderSignatures(FPDF $pdf): void
    {
        $pdf->Ln(10);
        $pdf->SetFont(self::FONT, '', 9);

        $w = 60;
        $pdf->Cell($w, 5, str_repeat('_', 28), 0, 0, 'C');
        $pdf->Cell(10, 5, '', 0, 0);
        $pdf->Cell($w, 5, str_repeat('_', 28), 0, 0, 'C');
        $pdf->Cell(10, 5, '', 0, 0);
        $pdf->Cell($w, 5, str_repeat('_', 28), 0, 1, 'C');

        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($w, 4, 'Prepared by', 0, 0, 'C');
        $pdf->Cell(10, 4, '', 0, 0);
        $pdf->Cell($w, 4, 'Supplier representative', 0, 0, 'C');
        $pdf->Cell(10, 4, '', 0, 0);
        $pdf->Cell($w, 4, 'Received by', 0, 1, 'C');
    }

    private static function field(FPDF $pdf, string $l1, string $v1, string $l2, string $v2): void
    {
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(26, 6, $l1, 0, 0, 'L');
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->Cell(70, 6, self::clip($v1, 42), 0, 0, 'L');
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell(26, 6, $l2, 0, 0, 'L');
        $pdf->SetFont(self::FONT, '', 10);
        $pdf->Cell(0, 6, self::clip($v2, 30), 0, 1, 'L');
    }

    private static function summary(FPDF $pdf, string $label, $value, bool $bold = false): void
    {
        $pdf->SetFont(self::FONT, $bold ? 'B' : '', 10);
        $pdf->Cell(150, 6, $label, 0, 0, 'R');
        $pdf->Cell(40, 6, self::num($value), 0, 1, 'R');
    }

    private static function docNo(ServicingOrder $order): string
    {
        return str_pad((string) ($order->legacy_doc_no ?? $order->id), 10, '0', STR_PAD_LEFT);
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
