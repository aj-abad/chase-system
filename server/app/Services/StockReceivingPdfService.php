<?php

namespace App\Services;

use App\Models\StockReceiving;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * Stock Receiving document PDF (A4 portrait) — the legacy TRR010 receiving slip,
 * with TRR014's detailed-cost variant behind `$detailed`.
 *
 * The two variants answer different questions. The plain slip is the receiving
 * record: what arrived, in what unit, against which reference. The detailed one
 * is the costing record: it opens the per-line discount cascade so the buyer can
 * see how the gross cost became the net cost they are being charged. They are
 * separate layouts rather than one wide table because the plain slip is what the
 * warehouse signs, and it should not carry supplier pricing.
 */
class StockReceivingPdfService
{
    private const FONT = 'GeistMono';

    private const ROW_H = 5;

    /** The receiving slip — no money. 186mm across. */
    private const COLS_PLAIN = [
        'line' => 12,
        'item' => 26,
        'description' => 82,
        'qty' => 20,
        'uom' => 16,
        'location' => 30,
    ];

    /** The costing variant — gross, the discount cascade, and net. */
    private const COLS_DETAILED = [
        'line' => 10,
        'item' => 22,
        'description' => 46,
        'qty' => 16,
        'uom' => 12,
        'unit_cost' => 20,
        'gross' => 22,
        'discount' => 16,
        'net' => 22,
    ];

    private const FIRST_PAGE_ROWS = 28;

    private const LATER_PAGE_ROWS = 44;

    public static function generate(StockReceiving $rr, bool $detailed = false): string
    {
        $rr->loadMissing(['supplier', 'items.item']);

        $pdf = PdfFactory::makeA4Portrait([
            'margin_x' => 12,
            'margin_top' => 12,
            'auto_page_break' => false,
            'font_family' => self::FONT,
        ]);

        $docNo = self::docNo($rr);
        $pdf->SetTitle(($detailed ? 'Stocks Receiving #' : 'Stock Receiving #').$docNo);

        self::renderHeader($pdf, $rr, $docNo, $detailed);
        self::renderLines($pdf, $rr, $detailed);

        if ($detailed) {
            self::renderTotals($pdf, $rr);
        }

        self::renderSignatures($pdf, $detailed);

        return $pdf->Output('S');
    }

    private static function renderHeader(FPDF $pdf, StockReceiving $rr, string $docNo, bool $detailed): void
    {
        $pdf->SetFont(self::FONT, 'B', 16);
        $pdf->Cell(0, 8, $detailed ? 'STOCKS RECEIVING' : 'STOCK RECEIVING', 0, 1, 'C');
        $pdf->SetFont(self::FONT, '', 9);
        $pdf->Cell(0, 5, 'Chase Distribution Incorporated', 0, 1, 'C');

        // A reprint has to announce itself — two copies of a receiving slip in
        // circulation is how the same delivery gets booked twice.
        if (PdfFactory::isReprint($rr)) {
            $pdf->SetFont(self::FONT, 'B', 11);
            $pdf->Cell(0, 6, '*** REPRINT ***', 0, 1, 'C');
        }

        $pdf->Ln(3);

        $supplier = trim(($rr->supplier?->code ?? '').' '.($rr->supplier?->name ?? $rr->supplier_name ?? ''));
        $refType = self::refTypeLabel($rr->ref_type);

        $pdf->SetFont(self::FONT, '', 10);
        self::field($pdf, 'R.R. No.', $docNo, 'Date', self::date($rr->doc_date));
        self::field($pdf, 'Supplier', $supplier, 'Location', (string) ($rr->location ?? ''));
        self::field($pdf, $refType.' No.', (string) ($rr->ref_no ?? ''), $refType.' Date', self::date($rr->ref_date));
        self::field($pdf, 'P.O. No.', (string) ($rr->po_number ?? ''), 'Status', (string) ($rr->doc_status_name ?? ''));

        $remarks = trim((string) ($rr->remarks ?? ''));
        if ($remarks !== '') {
            $pdf->SetFont(self::FONT, 'B', 10);
            $pdf->Cell(26, 6, 'Remarks', 0, 0, 'L');
            $pdf->SetFont(self::FONT, '', 10);
            $pdf->MultiCell(0, 6, self::ascii($remarks), 0, 'L');
        }

        $pdf->Ln(2);
        self::renderLineHeader($pdf, $detailed);
    }

    private static function renderLineHeader(FPDF $pdf, bool $detailed): void
    {
        $cols = $detailed ? self::COLS_DETAILED : self::COLS_PLAIN;

        $pdf->SetFont(self::FONT, 'B', 8);
        $pdf->Cell($cols['line'], 6, '#', 1, 0, 'R');
        $pdf->Cell($cols['item'], 6, 'Item', 1, 0, 'L');
        $pdf->Cell($cols['description'], 6, 'Description', 1, 0, 'L');
        $pdf->Cell($cols['qty'], 6, 'Qty', 1, 0, 'R');
        $pdf->Cell($cols['uom'], 6, 'UOM', 1, $detailed ? 0 : 0, 'C');

        if (! $detailed) {
            $pdf->Cell($cols['location'], 6, 'Location', 1, 1, 'L');

            return;
        }

        $pdf->Cell($cols['unit_cost'], 6, 'Unit Cost', 1, 0, 'R');
        $pdf->Cell($cols['gross'], 6, 'Gross', 1, 0, 'R');
        $pdf->Cell($cols['discount'], 6, 'Disc', 1, 0, 'R');
        $pdf->Cell($cols['net'], 6, 'Net Cost', 1, 1, 'R');
    }

    private static function renderLines(FPDF $pdf, StockReceiving $rr, bool $detailed): void
    {
        $cols = $detailed ? self::COLS_DETAILED : self::COLS_PLAIN;
        $lines = $rr->items->sortBy('line_number');

        if ($lines->isEmpty()) {
            $pdf->SetFont(self::FONT, '', 8);
            $pdf->Cell(array_sum($cols), self::ROW_H, 'No items on this receiving.', 1, 1, 'C');

            return;
        }

        $pdf->SetFont(self::FONT, '', 8);
        $printed = 0;
        $limit = self::FIRST_PAGE_ROWS;

        foreach ($lines as $line) {
            if ($printed >= $limit) {
                $pdf->AddPage();
                self::renderLineHeader($pdf, $detailed);
                $pdf->SetFont(self::FONT, '', 8);
                $printed = 0;
                $limit = self::LATER_PAGE_ROWS;
            }

            $uom = strtoupper((string) ($line->uom ?? ''));
            $conv = (float) ($line->conversion ?? 0);
            $uomLabel = in_array($uom, ['CS', 'WH'], true) && $conv > 1 ? $uom.(int) $conv : $uom;

            $pdf->Cell($cols['line'], self::ROW_H, (string) $line->line_number, 1, 0, 'R');
            $pdf->Cell($cols['item'], self::ROW_H, self::clip((string) ($line->item?->code ?? ''), 12), 1, 0, 'L');
            $pdf->Cell($cols['description'], self::ROW_H, self::clip((string) ($line->item_description ?? $line->item?->description ?? ''), $detailed ? 28 : 50), 1, 0, 'L');
            $pdf->Cell($cols['qty'], self::ROW_H, self::num($line->qty, 0), 1, 0, 'R');
            $pdf->Cell($cols['uom'], self::ROW_H, self::clip($uomLabel, 7), 1, 0, 'C');

            if (! $detailed) {
                $pdf->Cell($cols['location'], self::ROW_H, self::clip((string) ($line->location ?? ''), 18), 1, 1, 'L');
                $printed++;

                continue;
            }

            $gross = (float) ($line->rr_gross_cost ?? 0);
            $net = (float) ($line->rr_item_cost ?? 0);

            $pdf->Cell($cols['unit_cost'], self::ROW_H, self::num($line->rr_unit_cost), 1, 0, 'R');
            $pdf->Cell($cols['gross'], self::ROW_H, self::num($gross), 1, 0, 'R');
            $pdf->Cell($cols['discount'], self::ROW_H, self::num($gross - $net), 1, 0, 'R');
            $pdf->Cell($cols['net'], self::ROW_H, self::num($net), 1, 1, 'R');

            // The cascade itself, under the line — it is what makes this the
            // costing variant rather than a wider version of the slip.
            $cascade = self::discountCascade($line);
            if ($cascade !== '') {
                $pdf->SetFont(self::FONT, '', 7); // only Regular/Bold GeistMono are bundled; 'I' is an FPDF fatal
                $pdf->Cell($cols['line'], 4, '', 1, 0);
                $pdf->Cell(array_sum($cols) - $cols['line'], 4, '  '.$cascade, 1, 1, 'L');
                $pdf->SetFont(self::FONT, '', 8);
            }

            $printed++;
        }
    }

    /** "10% + 5% + 2% less 25.00", or '' when the line carries no discount. */
    private static function discountCascade($line): string
    {
        $tiers = [];
        foreach (['discount_1', 'discount_2', 'discount_3', 'discount_4', 'discount_5'] as $key) {
            $pct = (float) ($line->{$key} ?? 0);
            if ($pct > 0) {
                $tiers[] = rtrim(rtrim(number_format($pct, 2), '0'), '.').'%';
            }
        }

        $additional = (float) ($line->discount_additional ?? 0);
        $text = implode(' + ', $tiers);

        if ($additional > 0) {
            $text = ($text === '' ? 'less ' : $text.' less ').self::num($additional);
        }

        return $text;
    }

    private static function renderTotals(FPDF $pdf, StockReceiving $rr): void
    {
        $pdf->Ln(3);
        self::summary($pdf, 'Gross cost', $rr->items->sum('rr_gross_cost'));
        self::summary($pdf, 'Less: discounts', $rr->items->sum('rr_gross_cost') - $rr->items->sum('rr_item_cost'));
        self::summary($pdf, 'NET COST', $rr->rr_amount ?? $rr->items->sum('rr_item_cost'), true);
    }

    private static function renderSignatures(FPDF $pdf, bool $detailed): void
    {
        $pdf->Ln(12);
        $pdf->SetFont(self::FONT, '', 9);

        $labels = $detailed
            ? ['Costed by', 'Checked by', 'Approved by']
            : ['Received by', 'Checked by', 'Delivered by'];

        $w = 58;
        foreach ([0, 1, 2] as $i) {
            $pdf->Cell($w, 5, str_repeat('_', 26), 0, $i === 2 ? 1 : 0, 'C');
            if ($i !== 2) {
                $pdf->Cell(6, 5, '', 0, 0);
            }
        }

        $pdf->SetFont(self::FONT, '', 8);
        foreach ($labels as $i => $label) {
            $pdf->Cell($w, 4, $label, 0, $i === 2 ? 1 : 0, 'C');
            if ($i !== 2) {
                $pdf->Cell(6, 4, '', 0, 0);
            }
        }
    }

    /** Legacy stored the reference kind as a small int; 2 is a P.O. */
    private static function refTypeLabel($refType): string
    {
        return (int) $refType === 2 ? 'P.O.' : 'D.R.';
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

    private static function docNo(StockReceiving $rr): string
    {
        return str_pad((string) $rr->id, 10, '0', STR_PAD_LEFT);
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
