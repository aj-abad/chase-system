<?php

namespace App\Services;

use App\Models\ServicingOrder;
use App\Models\ServicingOrderLine;
use App\Services\Pdf\PdfFactory;
use FPDF;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Servicing pick sheet — the legacy TDMS017/TDMS018 "SERVICING PICKLIST",
 * printed on the same 58mm thermal roll as the order-slip picklist.
 *
 * Legacy printed three copies in one run and the warehouse still works that
 * way: the picker carries one, the lead picker checks against the second, and
 * the third is filed. They go out as one continuous roll with a divider
 * between them rather than three print jobs, because a thermal printer feeds
 * and cuts once per job.
 *
 * Unlike {@see PicklistPdfService} there is no per-supplier grouping — a
 * servicing order belongs to exactly one supplier, so the supplier is a header
 * field and the items are one flat list.
 */
class ServicingPicklistPdfService
{
    /** Copy names in the order legacy printed them. */
    public const COPIES = ['PICKER COPY', 'LEAD PICKER COPY', 'ADMIN COPY'];

    private const PAGE_W = 58;

    private const MARGIN_X = 2;

    private const MARGIN_TOP = 4;

    private const CONTENT_W = self::PAGE_W - (self::MARGIN_X * 2);

    private const FONT = 'GeistMono';

    private const FONT_SIZE = 4;

    private const ROW_H = 2.5;

    private const COL_UOM_W = 7;

    private const COL_QTY_W = 5;

    private const COL_DESC_W = self::CONTENT_W - self::COL_UOM_W - self::COL_QTY_W;

    /**
     * @param  bool  $isReprint  stamps the *** REPRINT *** banner on every copy
     * @param  array<int, string>|null  $copies  defaults to all three; pass a subset to
     *                                           reprint a single lost copy
     */
    public static function generate(ServicingOrder $order, bool $isReprint = false, ?array $copies = null): string
    {
        $order->loadMissing(['supplier', 'customer', 'lines.item']);

        // The render closure runs twice (measure, then draw), so everything it
        // reads must be fixed up front — a second now() could cross a minute
        // boundary and change the measured height.
        $printedBy = (string) (Auth::user()?->code ?? '');
        $printedAt = Carbon::now();
        $sheets = $copies ?? self::COPIES;

        $render = function (FPDF $pdf) use ($order, $sheets, $isReprint, $printedBy, $printedAt): void {
            $pdf->SetFont(self::FONT, '', self::FONT_SIZE);

            foreach ($sheets as $index => $copy) {
                if ($index > 0) {
                    self::renderCut($pdf);
                }
                self::renderCopy($pdf, $order, $copy, $isReprint, $printedBy, $printedAt);
            }
        };

        $pdf = PdfFactory::makeThermalReceiptDynamic(self::PAGE_W, $render, [
            'margin_x' => self::MARGIN_X,
            'margin_top' => self::MARGIN_TOP,
            'bottom_margin' => 6,
            'font_family' => self::FONT,
        ]);

        $pdf->SetTitle('Servicing Picklist #'.self::docNo($order));

        return $pdf->Output('S');
    }

    private static function renderCopy(
        FPDF $pdf,
        ServicingOrder $order,
        string $copy,
        bool $isReprint,
        string $printedBy,
        Carbon $printedAt,
    ): void {
        self::renderHeader($pdf, $order, $copy, $isReprint);
        self::renderItems($pdf, $order);
        self::renderTotals($pdf, $order);
        self::renderSignature($pdf, $order);
        self::renderPrintedBy($pdf, $printedBy, $printedAt);
    }

    private static function renderHeader(FPDF $pdf, ServicingOrder $order, string $copy, bool $isReprint): void
    {
        $pdf->SetFont(self::FONT, 'B', self::FONT_SIZE);
        $pdf->Cell(self::CONTENT_W, self::ROW_H + 0.5, 'SERVICING PICKLIST', 0, 1, 'C');
        $pdf->Cell(self::CONTENT_W, self::ROW_H, "*** $copy ***", 0, 1, 'C');

        if ($isReprint) {
            $pdf->Cell(self::CONTENT_W, self::ROW_H, '*** REPRINT ***', 0, 1, 'C');
        }

        $pdf->SetFont(self::FONT, '', self::FONT_SIZE);
        $pdf->Ln(self::ROW_H);

        $supplier = trim(($order->supplier?->code ?? '').' '.($order->supplier?->name ?? $order->supplier_name ?? ''));

        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'NO    : '.self::docNo($order), 0, 1, 'L');
        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'DATE  : '.($order->dm_date ? $order->dm_date->format('m/d/Y') : ''), 0, 1, 'L');
        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'PICKER: '.self::ascii((string) ($order->picker ?? '')), 0, 1, 'L');

        foreach (self::wrapLines($pdf, 'SUPP  : '.self::ascii($supplier), self::CONTENT_W) as $line) {
            $pdf->Cell(self::CONTENT_W, self::ROW_H, $line, 0, 1, 'L');
        }

        $remarks = self::ascii(trim((string) ($order->remarks ?? '')));
        if ($remarks !== '') {
            foreach (self::wrapLines($pdf, 'REMARKS: '.$remarks, self::CONTENT_W) as $line) {
                $pdf->Cell(self::CONTENT_W, self::ROW_H, $line, 0, 1, 'L');
            }
        }

        self::renderDivider($pdf, '-');
    }

    private static function renderItems(FPDF $pdf, ServicingOrder $order): void
    {
        $lines = $order->lines->sortBy('sort_order');

        if ($lines->isEmpty()) {
            $pdf->Cell(self::CONTENT_W, self::ROW_H, 'NO ITEMS', 0, 1, 'C');

            return;
        }

        foreach ($lines as $line) {
            self::renderItemLine($pdf, $line);
        }

        self::renderDivider($pdf, '-');
    }

    private static function renderItemLine(FPDF $pdf, ServicingOrderLine $line): void
    {
        $desc = self::ascii((string) ($line->item_description ?? $line->item?->description ?? ''));
        $uom = strtoupper((string) ($line->uom ?? ''));
        $conv = self::packConversion($line);
        $uomCol = $uom.($conv > 0 ? $conv : '');
        $qty = self::num($line->qty, 0);

        $descLines = self::wrapLines($pdf, $desc, self::COL_DESC_W);
        $rowH = max(self::ROW_H, count($descLines) * self::ROW_H);

        $y = $pdf->GetY();
        $x = self::MARGIN_X;

        $pdf->SetXY($x, $y);
        $pdf->MultiCell(self::COL_DESC_W, self::ROW_H, implode("\n", $descLines), 0, 'L');

        $pdf->SetXY($x + self::COL_DESC_W, $y);
        $pdf->Cell(self::COL_UOM_W, $rowH, $uomCol, 0, 0, 'C');
        $pdf->Cell(self::COL_QTY_W, $rowH, $qty, 0, 1, 'R');

        // Lot/expiry matter on the floor — the picker has to pull the right
        // batch — so unlike the office copy they print inline on the pick sheet.
        $trace = array_filter([
            $line->lot_no ? 'LOT '.$line->lot_no : null,
            $line->expiry ? 'EXP '.$line->expiry->format('m/d/Y') : null,
        ]);

        if ($trace !== []) {
            $pdf->Cell(self::CONTENT_W, self::ROW_H, '  '.self::ascii(implode('  ', $trace)), 0, 1, 'L');
        }
    }

    /** Total qty plus the per-UOM breakdown the checker counts against. */
    private static function renderTotals(FPDF $pdf, ServicingOrder $order): void
    {
        $grand = 0.0;
        $byUom = [];

        foreach ($order->lines as $line) {
            $qty = (float) ($line->qty ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $uom = strtoupper((string) ($line->uom ?? ''));
            $grand += $qty;
            $byUom[$uom] = ($byUom[$uom] ?? 0) + $qty;
        }

        $pdf->SetFont(self::FONT, 'B', self::FONT_SIZE);
        $pdf->Cell(self::COL_DESC_W, self::ROW_H, 'TOTAL :', 0, 0, 'L');
        $pdf->Cell(self::COL_UOM_W + self::COL_QTY_W, self::ROW_H, self::num($grand, 0), 0, 1, 'R');
        $pdf->SetFont(self::FONT, '', self::FONT_SIZE);

        foreach ($byUom as $uom => $sum) {
            $pdf->Cell(self::COL_DESC_W, self::ROW_H, '', 0, 0);
            $pdf->Cell(self::COL_UOM_W, self::ROW_H, $uom, 0, 0, 'C');
            $pdf->Cell(self::COL_QTY_W, self::ROW_H, self::num($sum, 0), 0, 1, 'R');
        }
    }

    /** Picked-by / checked-by lines — the reason three copies exist. */
    private static function renderSignature(FPDF $pdf, ServicingOrder $order): void
    {
        $pdf->Ln(self::ROW_H * 2);
        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'PICKED BY: '.str_repeat('_', 20), 0, 1, 'L');
        $pdf->Ln(self::ROW_H);
        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'CHECKED  : '.str_repeat('_', 20), 0, 1, 'L');
    }

    private static function renderPrintedBy(FPDF $pdf, string $printedBy, Carbon $printedAt): void
    {
        $pdf->Ln(self::ROW_H);
        $pdf->Cell(self::CONTENT_W, self::ROW_H, sprintf(
            'PRINTED BY %s ON %s @ %s',
            self::ascii($printedBy),
            $printedAt->format('Y-m-d'),
            $printedAt->format('h:i A'),
        ), 0, 1, 'L');
    }

    /** Between copies — a heavy rule marking where to tear. */
    private static function renderCut(FPDF $pdf): void
    {
        $pdf->Ln(self::ROW_H * 2);
        self::renderDivider($pdf, '=');
        $pdf->Ln(self::ROW_H);
    }

    private static function renderDivider(FPDF $pdf, string $char): void
    {
        $pdf->Ln(self::ROW_H);

        $charW = $pdf->GetStringWidth($char);
        $count = $charW > 0 ? max(1, (int) floor(self::CONTENT_W / $charW)) : 1;
        $pdf->Cell(self::CONTENT_W, self::ROW_H, str_repeat($char, $count), 0, 1, 'L');

        $pdf->Ln(self::ROW_H);
    }

    /**
     * Pack size printed beside a CS/WH unit — the "12" in "CS12". Reads the
     * line's own transacted conversion first, falling back to the item master,
     * for the same reason {@see PicklistPdfService::packConversion()} does:
     * many whole-sold items never had a master whole_conversion set.
     */
    private static function packConversion(ServicingOrderLine $line): int
    {
        $uom = strtoupper((string) ($line->uom ?? ''));
        if (! in_array($uom, ['CS', 'WH'], true)) {
            return 0;
        }

        $lineConv = (float) ($line->conversion ?? 0);
        if ($lineConv > 0) {
            return (int) $lineConv;
        }

        $masterConv = match ($uom) {
            'CS' => $line->item?->case_conversion,
            'WH' => $line->item?->whole_conversion,
            default => null,
        };

        return (int) (float) ($masterConv ?? 0);
    }

    private static function docNo(ServicingOrder $order): string
    {
        return str_pad((string) ($order->legacy_doc_no ?? $order->id), 10, '0', STR_PAD_LEFT);
    }

    private static function num(float|int|null $value, int $decimals = 2): string
    {
        return number_format((float) ($value ?? 0), $decimals);
    }

    private static function ascii(string $text): string
    {
        return PdfFactory::text($text);
    }

    /**
     * Greedy word-wrap to $width mm at the PDF's current font; long words are
     * hard-broken.
     *
     * @return array<int, string>
     */
    private static function wrapLines(FPDF $pdf, string $text, float $width): array
    {
        if ($text === '') {
            return [''];
        }

        $words = preg_split('/\s+/', $text) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : "$current $word";
            if ($pdf->GetStringWidth($candidate) <= $width) {
                $current = $candidate;

                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
            }

            while ($pdf->GetStringWidth($word) > $width && strlen($word) > 1) {
                $cut = strlen($word);
                while ($cut > 1 && $pdf->GetStringWidth(substr($word, 0, $cut)) > $width) {
                    $cut--;
                }
                $lines[] = substr($word, 0, $cut);
                $word = substr($word, $cut);
            }

            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: [''];
    }
}
