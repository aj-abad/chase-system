<?php

namespace App\Services;

use App\Models\OrderSlip;
use App\Services\Pdf\PdfFactory;
use FPDF;

/**
 * Generates an A4-format PDF for order slips ("SALES ORDER").
 *
 * Layout mirrors the legacy Clarion RMS "Sales Order" print format:
 * company header, customer block, itemised table with discount columns,
 * totals, and signature lines.
 */
class OrderSlipPdfService
{
    private const PAGE_W = 210;

    private const PAGE_H = 297;

    private const MARGIN_X = 12;

    private const MARGIN_TOP = 10;

    private const CONTENT_W = self::PAGE_W - (self::MARGIN_X * 2);

    private const FONT = 'GeistMono';

    /** Column widths for the line-item table. */
    private const COL_QTY = 14;

    private const COL_UNIT = 14;

    private const COL_DESC = 66;

    private const COL_PRICE = 24;

    private const COL_DISC_RATE = 18;

    private const COL_DISC_AMT = 18;

    private const COL_AMOUNT = 22;

    private const COL_FLAG = 10;

    private const ROW_H = 5;

    public static function generate(OrderSlip $orderSlip): string
    {
        $pdf = self::createDocument();
        $docNo = str_pad((string) ($orderSlip->id), 10, '0', STR_PAD_LEFT);
        $pdf->SetTitle("Sales Order #$docNo");
        self::append($pdf, $orderSlip);

        return $pdf->Output('S');
    }

    /** Create an order-slip PDF with no pages rendered yet. */
    public static function createDocument(): FPDF
    {
        return PdfFactory::makeA4Portrait([
            'margin_x' => self::MARGIN_X,
            'margin_top' => self::MARGIN_TOP,
            'auto_page_break_margin' => 15,
            'font_family' => self::FONT,
            'add_page' => false,
        ]);
    }

    /** Render one slip on a fresh page with the current print or reprint header. */
    public static function append(FPDF $pdf, OrderSlip $orderSlip): void
    {
        $orderSlip->loadMissing(['customer', 'salesman', 'items.item', 'creator']);
        $pdf->AddPage();

        self::renderHeader($pdf, $orderSlip);
        self::renderTableHeader($pdf);
        self::renderLineItems($pdf, $orderSlip);
        self::renderTotals($pdf, $orderSlip);
        self::renderSignatures($pdf);
    }

    /**
     * Company name, document number, customer info, date/terms/due date.
     */
    private static function renderHeader(FPDF $pdf, OrderSlip $orderSlip): void
    {
        $leftW = self::CONTENT_W * 0.55;
        $rightW = self::CONTENT_W * 0.45;

        // Company name + Sales Order No
        $pdf->SetFont(self::FONT, 'B', 10);
        $pdf->Cell($leftW, 5, 'CHASE MEGA DISTRIBUTION', 0, 0);
        $pdf->SetFont(self::FONT, 'B', 10);

        $docNo = str_pad((string) ($orderSlip->id), 10, '0', STR_PAD_LEFT);
        $pdf->Cell($rightW, 5, 'SALES ORDER NO.: '.$docNo, 0, 1, 'R');

        $pdf->Ln(2);

        // Customer info rows
        $customer = $orderSlip->customer;
        $name = $customer
            ? $customer->name
            : ($orderSlip->company ?? '');
        $address = trim(implode(', ', array_filter([
            $customer->address_1 ?? null,
            $customer->address_2 ?? null,
        ])));

        $labelW = 18;
        $valLeftW = $leftW - $labelW;

        $dateLabelW = 22;
        $dateValW = $rightW - $dateLabelW;

        // Sold To / Date
        $pdf->SetFont(self::FONT, 'B', 7);
        $pdf->Cell($labelW, 4, 'Sold To:', 0, 0);
        $pdf->SetFont(self::FONT, 'B', 8);
        $pdf->Cell($valLeftW, 4, self::ascii($name), 0, 0);

        $pdf->SetFont(self::FONT, '', 7);
        $pdf->Cell($dateLabelW, 4, 'Date:', 0, 0, 'R');
        $date = $orderSlip->os_date ? date('m/d/Y', strtotime($orderSlip->os_date)) : '';
        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($dateValW, 4, $date, 0, 1, 'R');

        // Address / Terms
        $pdf->SetFont(self::FONT, 'B', 7);
        $pdf->Cell($labelW, 4, 'Address:', 0, 0);
        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($valLeftW, 4, self::ascii($address), 0, 0);

        $pdf->SetFont(self::FONT, '', 7);
        $pdf->Cell($dateLabelW, 4, 'Terms:', 0, 0, 'R');
        $terms = (int) ($orderSlip->terms ?? 0);
        $termsLabel = $terms > 0 ? $terms.' DAY(S)' : 'CASH';
        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($dateValW, 4, $termsLabel, 0, 1, 'R');

        // Remarks / Due Date
        $pdf->SetFont(self::FONT, 'B', 7);
        $pdf->Cell($labelW, 4, 'Remarks:', 0, 0);
        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($valLeftW, 4, self::ascii($orderSlip->remarks ?? ''), 0, 0);

        $pdf->SetFont(self::FONT, '', 7);
        $pdf->Cell($dateLabelW, 4, 'Due Date:', 0, 0, 'R');
        $dueDate = $orderSlip->due_date ? date('m/d/Y', strtotime($orderSlip->due_date)) : '';
        $pdf->SetFont(self::FONT, '', 8);
        $pdf->Cell($dateValW, 4, $dueDate, 0, 1, 'R');

        $pdf->Ln(2);
    }

    /**
     * Table column headers with borders.
     */
    private static function renderTableHeader(FPDF $pdf): void
    {
        $pdf->SetFont(self::FONT, 'B', 7);

        $y = $pdf->GetY();
        $x = self::MARGIN_X;

        // First row: QTY, UNIT, DESCRIPTION, PRICE span one row; DISCOUNT spans two sub-cols; AMOUNT
        $discW = self::COL_DISC_RATE + self::COL_DISC_AMT;
        $headerH = self::ROW_H;

        // Cells that span 2 rows
        $pdf->SetXY($x, $y);
        $pdf->Cell(self::COL_QTY, $headerH * 2, 'QTY', 1, 0, 'C');
        $pdf->Cell(self::COL_UNIT, $headerH * 2, 'UNIT', 1, 0, 'C');
        $pdf->Cell(self::COL_DESC, $headerH * 2, 'DESCRIPTION', 1, 0, 'C');
        $pdf->Cell(self::COL_PRICE, $headerH * 2, 'PRICE', 1, 0, 'C');

        // DISCOUNT header spanning two sub-columns (top row only)
        $discX = $pdf->GetX();
        $pdf->Cell($discW, $headerH, 'DISCOUNT', 1, 0, 'C');

        // AMOUNT + FLAG merged header (no right border on AMOUNT, FLAG gets left+top+right+bottom)
        $pdf->Cell(self::COL_AMOUNT, $headerH * 2, 'AMOUNT', 'LTB', 0, 'C');
        $pdf->Cell(self::COL_FLAG, $headerH * 2, '', 'TRB', 1, 'C');

        // Second row: sub-headers for DISCOUNT
        $pdf->SetXY($discX, $y + $headerH);
        $pdf->SetFont(self::FONT, '', 6);
        $pdf->Cell(self::COL_DISC_RATE, $headerH, 'RATE', 1, 0, 'C');
        $pdf->Cell(self::COL_DISC_AMT, $headerH, 'AMT', 1, 0, 'C');

        $pdf->SetXY(self::MARGIN_X, $y + ($headerH * 2));
    }

    /**
     * Line items in the table.
     */
    private static function renderLineItems(FPDF $pdf, OrderSlip $orderSlip): void
    {
        $pdf->SetFont(self::FONT, '', 7);

        foreach ($orderSlip->items as $line) {
            // Check if we need a page break (estimate 2 lines for wrapped descriptions)
            if ($pdf->GetY() + (self::ROW_H * 2) > self::PAGE_H - 40) {
                $pdf->AddPage();
                self::renderTableHeader($pdf);
                $pdf->SetFont(self::FONT, '', 7);
            }

            $desc = self::ascii($line->item_description ?? ($line->item->description ?? ''));

            $qty = self::num($line->qty, 0);
            $uom = strtoupper($line->uom ?? 'PC');
            $price = self::num($line->price);
            $amount = self::num($line->gross ?? $line->amount);

            // Discount info
            $discRate = '';
            $discAmt = '';
            $totalDiscPct = self::calcDiscountPercent($line);
            $lineDiscAmt = (float) ($line->discount_amount ?? 0);
            if ($totalDiscPct > 0) {
                $discRate = self::num($totalDiscPct).'%';
            }
            if ($lineDiscAmt > 0) {
                $discAmt = self::num($lineDiscAmt);
            }

            // UOM flag (R = Regular/Piece, C = Case, W = Whole)
            $uomFlag = match ($uom) {
                'CS' => 'C',
                'WH' => 'W',
                default => 'R',
            };

            // Calculate description height for wrapping
            $descLines = self::countLines($pdf, $desc, self::COL_DESC);
            $rowH = max(self::ROW_H, $descLines * self::ROW_H);

            $y = $pdf->GetY();
            $x = self::MARGIN_X;

            // Fixed-height cells aligned to top of row
            $pdf->SetXY($x, $y);
            $pdf->Cell(self::COL_QTY, $rowH, $qty, 0, 0, 'R');
            $pdf->Cell(self::COL_UNIT, $rowH, $uom, 0, 0, 'C');

            // Description with wrapping
            $descX = $pdf->GetX();
            $pdf->MultiCell(self::COL_DESC, self::ROW_H, $desc, 0, 'L');

            // Remaining columns on the same row, vertically centered
            $rightX = $descX + self::COL_DESC;
            $pdf->SetXY($rightX, $y);
            $pdf->Cell(self::COL_PRICE, $rowH, $price, 0, 0, 'R');
            $pdf->Cell(self::COL_DISC_RATE, $rowH, $discRate, 0, 0, 'R');
            $pdf->Cell(self::COL_DISC_AMT, $rowH, $discAmt, 0, 0, 'R');
            $pdf->Cell(self::COL_AMOUNT, $rowH, $amount, 0, 0, 'R');
            $pdf->Cell(self::COL_FLAG, $rowH, $uomFlag, 0, 0, 'C');

            $pdf->SetXY(self::MARGIN_X, $y + $rowH);
        }

        // Bottom border of table body
        $pdf->Line(self::MARGIN_X, $pdf->GetY(), self::MARGIN_X + self::CONTENT_W, $pdf->GetY());
    }

    /**
     * Totals: case/whole/piece counts + total amount.
     */
    private static function renderTotals(FPDF $pdf, OrderSlip $orderSlip): void
    {
        $pdf->Ln(2);

        $unitQty = self::unitTotals($orderSlip);

        // Many legacy-ETL rows have os_amount = 0 despite populated line items
        // (the Clarion source's OSAMT was zero). Fall back to summing line totals.
        $totalAmount = (float) ($orderSlip->os_amount ?? 0);
        if ($totalAmount <= 0) {
            foreach ($orderSlip->items as $line) {
                $totalAmount += (float) ($line->gross ?? $line->amount ?? 0);
            }
        }

        // Width before the AMOUNT column
        $preAmountW = self::COL_QTY + self::COL_UNIT + self::COL_DESC + self::COL_PRICE + self::COL_DISC_RATE + self::COL_DISC_AMT;
        $amountW = self::COL_AMOUNT + self::COL_FLAG;
        $leftW = self::COL_QTY + self::COL_UNIT + 20; // enough for label + value

        // TOTAL CASE(S) / TOTAL AMOUNT
        $pdf->SetFont(self::FONT, 'B', 7);
        $pdf->Cell($leftW, 5, 'TOTAL CASE(S):     '.self::num($unitQty['cs'], 0), 0, 0);
        $pdf->Cell($preAmountW - $leftW, 5, 'TOTAL AMOUNT:', 0, 0, 'R');
        $pdf->Cell(self::COL_AMOUNT, 5, self::num($totalAmount), 0, 0, 'R');
        $pdf->Cell(self::COL_FLAG, 5, '', 0, 1);

        // TOTAL WHOLE(S) — only when the slip has wholesale-pack lines, so
        // piece/case-only slips render exactly as before. A WH pack is not a
        // piece, so it gets its own total rather than inflating TOTAL PIECE(S).
        if ($unitQty['wh'] > 0) {
            $pdf->Cell($leftW, 5, 'TOTAL WHOLE(S):    '.self::num($unitQty['wh'], 0), 0, 1);
        }

        // TOTAL PIECE(S)
        $pdf->Cell($leftW, 5, 'TOTAL PIECE(S):    '.self::num($unitQty['pc'], 0), 0, 1);
    }

    /**
     * Sum line quantities into CS / WH / PC buckets for the footer totals.
     * WH is kept separate from PC — a wholesale pack is not a piece — so the
     * footer shows an accurate TOTAL WHOLE(S) instead of folding wholesale
     * packs into TOTAL PIECE(S). Quantities are raw line counts (not converted
     * to base pieces), matching the legacy per-unit count totals.
     *
     * @return array{cs: float, wh: float, pc: float}
     */
    public static function unitTotals(OrderSlip $orderSlip): array
    {
        $totals = ['cs' => 0.0, 'wh' => 0.0, 'pc' => 0.0];

        foreach ($orderSlip->items as $line) {
            $bucket = match (strtoupper((string) ($line->uom ?? ''))) {
                'CS' => 'cs',
                'WH' => 'wh',
                default => 'pc',
            };
            $totals[$bucket] += (float) ($line->qty ?? 0);
        }

        return $totals;
    }

    /**
     * Signature lines: Delivered By / Received By.
     */
    private static function renderSignatures(FPDF $pdf): void
    {
        $y = $pdf->GetY() + 15;
        if ($y > self::PAGE_H - 30) {
            $pdf->AddPage();
            $y = $pdf->GetY() + 15;
        }

        $halfW = self::CONTENT_W * 0.5;
        $lineW = 55;

        $pdf->SetXY(self::MARGIN_X, $y);
        $pdf->SetFont(self::FONT, 'B', 7);
        $pdf->Cell(22, 4, 'Delivered By:', 0, 0);
        $lineX = $pdf->GetX();
        $pdf->Line($lineX, $y + 4, $lineX + $lineW, $y + 4);

        $pdf->SetX(self::MARGIN_X + $halfW);
        $pdf->Cell(22, 4, 'Received By:', 0, 0);
        $lineX = $pdf->GetX();
        $pdf->Line($lineX, $y + 4, $lineX + $lineW, $y + 4);

        $pdf->Ln(6);
    }

    /**
     * The rate printed beside the discount amount: the whole cascade folded
     * into one percentage, so RATE × PRICE × QTY is the AMT next to it.
     */
    private static function calcDiscountPercent(object $line): float
    {
        return SalesCalculationService::effectiveDiscountPercent(
            (float) ($line->discount_1 ?? 0),
            (float) ($line->discount_2 ?? 0),
            (float) ($line->discount_3 ?? 0),
            (float) ($line->discount_4 ?? 0),
            (float) ($line->discount_5 ?? 0),
        );
    }

    private static function num(float|int|null $value, int $decimals = 2): string
    {
        return number_format((float) ($value ?? 0), $decimals);
    }

    /** Strip non-ASCII characters that FPDF can't render. */
    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }

    /** Count how many lines a string will occupy in a MultiCell of given width. */
    private static function countLines(FPDF $pdf, string $text, float $width): int
    {
        $charW = $pdf->GetStringWidth('W'); // widest char approximation
        $charsPerLine = max(1, (int) floor($width / $charW));
        $len = strlen($text);

        return max(1, (int) ceil($len / $charsPerLine));
    }
}
