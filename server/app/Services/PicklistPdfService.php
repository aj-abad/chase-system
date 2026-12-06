<?php

namespace App\Services;

use App\Models\Picklist;
use App\Models\PicklistScanItem;
use App\Services\Pdf\PdfFactory;
use FPDF;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Generates a 58mm thermal-receipt PDF for picklists ("PICK LIST").
 *
 * Layout mirrors the legacy app: header (picker, route, divider), then one
 * "page" per supplier — items grouped by item.supplier so the picker fetches
 * everything from one principal before moving to the next. Each supplier
 * section is separated by an '=' divider.
 */
class PicklistPdfService
{
    private const PAGE_W = 58;

    private const MARGIN_X = 2;

    private const MARGIN_TOP = 4;

    private const CONTENT_W = self::PAGE_W - (self::MARGIN_X * 2);

    private const FONT = 'GeistMono';

    private const FONT_SIZE = 4;

    private const FONT_STYLE = '';

    private const ROW_H = 2.5;

    private const COL_UOM_W = 7;

    private const COL_QTY_W = 5;

    private const COL_DESC_W = self::CONTENT_W - self::COL_UOM_W - self::COL_QTY_W;

    public static function generate(Picklist $picklist): string
    {
        $picklist->loadMissing([
            'scanItems.item.supplier',
        ]);

        $render = function (FPDF $pdf) use ($picklist): void {
            $pdf->SetFont(self::FONT, self::FONT_STYLE, self::FONT_SIZE);

            self::renderHeader($pdf, $picklist);
            self::renderSupplierGroups($pdf, $picklist);
        };

        $pdf = PdfFactory::makeThermalReceiptDynamic(self::PAGE_W, $render, [
            'margin_x' => self::MARGIN_X,
            'margin_top' => self::MARGIN_TOP,
            'bottom_margin' => 6,
            'font_family' => self::FONT,
        ]);

        $pdf->SetTitle('Picklist #'.self::docNo($picklist));

        return $pdf->Output('S');
    }

    private static function renderHeader(FPDF $pdf, Picklist $picklist): void
    {
        $pdf->SetFont(self::FONT, 'B', self::FONT_SIZE);
        $pdf->Cell(self::CONTENT_W, self::ROW_H + 0.5, 'PICKLIST #'.self::docNo($picklist), 0, 1, 'L');
        $pdf->SetFont(self::FONT, self::FONT_STYLE, self::FONT_SIZE);

        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'Picker: '.self::ascii($picklist->picker ?? ''), 0, 1, 'L');
        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'Route: '.self::ascii((string) ($picklist->route_label ?? '')), 0, 1, 'L');

        // Operator remarks (free text, often a destination/route tag). Header-level
        // note so the picker sees it up top; wrapped, and only when present.
        $remarks = self::ascii(trim((string) ($picklist->remarks ?? '')));
        if ($remarks !== '') {
            foreach (self::wrapLines($pdf, 'Remarks: '.$remarks, self::CONTENT_W) as $line) {
                $pdf->Cell(self::CONTENT_W, self::ROW_H, $line, 0, 1, 'L');
            }
        }

        self::renderDivider($pdf);
    }

    /**
     * Group scan items by supplier and render one block per group. Block order
     * follows the first-appearance of each supplier in scan_items.sort_order.
     */
    private static function renderSupplierGroups(FPDF $pdf, Picklist $picklist): void
    {
        $groups = $picklist->scanItems
            ->sortBy('sort_order')
            ->groupBy(fn (PicklistScanItem $si) => $si->item?->supplier_id ?? 0);

        foreach ($groups as $items) {
            self::renderSupplierBlock($pdf, $picklist, $items);
        }

        self::renderTotals($pdf, $picklist);
        self::renderPrintedBy($pdf);
    }

    /**
     * Footer stamp recording who printed and when. Uses the current authed
     * user + now() so reprints carry an accurate timestamp.
     */
    private static function renderPrintedBy(FPDF $pdf): void
    {
        $code = self::ascii((string) (Auth::user()?->code ?? ''));
        $now = now();
        $line = sprintf(
            'PRINTED BY %s ON %s @ %s',
            $code,
            $now->format('Y-m-d'),
            $now->format('h:i A'),
        );

        $pdf->Ln(self::ROW_H);
        $pdf->Cell(self::CONTENT_W, self::ROW_H, $line, 0, 1, 'L');
    }

    /**
     * Total qty across all scan items, plus per-UOM breakdown. Mirrors the
     * legacy receipt footer.
     */
    private static function renderTotals(FPDF $pdf, Picklist $picklist): void
    {
        $grand = 0.0;
        $byUom = [];

        foreach ($picklist->scanItems as $si) {
            $qty = (float) ($si->ordered_qty ?? 0);
            if ($qty <= 0) {
                continue;
            }
            $uom = strtoupper((string) ($si->uom ?? $si->item?->order_uom ?? ''));
            $grand += $qty;
            $byUom[$uom] = ($byUom[$uom] ?? 0) + $qty;
        }

        $pdf->SetFont(self::FONT, 'B', self::FONT_SIZE);
        $pdf->Cell(self::COL_DESC_W, self::ROW_H, 'TOTAL :', 0, 0, 'L');
        $pdf->Cell(self::COL_UOM_W + self::COL_QTY_W, self::ROW_H, self::num($grand, 0), 0, 1, 'R');
        $pdf->SetFont(self::FONT, self::FONT_STYLE, self::FONT_SIZE);

        foreach ($byUom as $uom => $sum) {
            $pdf->Cell(self::COL_DESC_W, self::ROW_H, '', 0, 0);
            $pdf->Cell(self::COL_UOM_W, self::ROW_H, $uom, 0, 0, 'C');
            $pdf->Cell(self::COL_QTY_W, self::ROW_H, self::num($sum, 0), 0, 1, 'R');
        }
    }

    /**
     * @param  Collection<int, PicklistScanItem>  $items
     */
    private static function renderSupplierBlock(FPDF $pdf, Picklist $picklist, Collection $items): void
    {
        $supplier = $items->first()->item?->supplier;
        $supplierCode = self::ascii((string) ($supplier?->code ?? '?'));
        $supplierName = self::ascii((string) ($supplier?->name ?? 'UNKNOWN'));

        $date = ($picklist->picklist_date ?? now())->format('m/d/Y');

        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'NO  : '.self::docNo($picklist), 0, 1, 'L');
        $pdf->Cell(self::CONTENT_W, self::ROW_H, 'DATE: '.$date, 0, 1, 'L');

        $pdf->Ln(self::ROW_H);
        self::renderSupplierTitle($pdf, $supplierCode, $supplierName);
        $pdf->Ln(self::ROW_H);

        foreach ($items as $si) {
            self::renderItemLine($pdf, $si);
        }

        self::renderDivider($pdf);
    }

    /**
     * Centered, bold supplier title: *** CODE - NAME ***
     */
    private static function renderSupplierTitle(FPDF $pdf, string $code, string $name): void
    {
        $pdf->SetFont(self::FONT, 'B', self::FONT_SIZE);
        $pdf->Cell(self::CONTENT_W, self::ROW_H, "*** $code - $name ***", 0, 1, 'C');
        $pdf->SetFont(self::FONT, self::FONT_STYLE, self::FONT_SIZE);
    }

    private static function renderItemLine(FPDF $pdf, PicklistScanItem $si): void
    {
        $desc = self::ascii($si->item_description ?? $si->item?->description ?? '');
        $uom = strtoupper((string) ($si->uom ?? $si->item?->order_uom ?? ''));
        $conv = self::packConversion($si);
        $uomCol = $uom.($conv > 0 ? $conv : '');
        $qty = self::num($si->ordered_qty, 0);

        $descLines = self::wrapLines($pdf, $desc, self::COL_DESC_W);
        $rowH = max(self::ROW_H, count($descLines) * self::ROW_H);

        $y = $pdf->GetY();
        $x = self::MARGIN_X;

        $pdf->SetXY($x, $y);
        $pdf->MultiCell(self::COL_DESC_W, self::ROW_H, implode("\n", $descLines), 0, 'L');

        $pdf->SetXY($x + self::COL_DESC_W, $y);
        $pdf->Cell(self::COL_UOM_W, $rowH, $uomCol, 0, 0, 'C');
        $pdf->Cell(self::COL_QTY_W, $rowH, $qty, 0, 1, 'R');
    }

    /**
     * Pack size (base pieces per unit) printed next to a CS/WH line's unit —
     * the "10" in "WH10". Returns 0 for PC (the base unit) or when no positive
     * conversion is available, in which case the caller prints no figure.
     *
     * Source order: the line's OWN transacted conversion first (what was
     * actually picked), then the item master's per-tier factor (CS→case,
     * WH→whole) as a fallback. Line-first matters — many items sold by the
     * whole never had their master whole_conversion set (it sits at 0) even
     * though the line carries the true pack, so reading the master alone would
     * print "WH0". This previously always read case_conversion, so WH lines
     * wrongly showed the case pack (e.g. WH120 instead of WH10).
     */
    public static function packConversion(PicklistScanItem $si): int
    {
        $uom = strtoupper((string) ($si->uom ?? $si->item?->order_uom ?? ''));
        if (! in_array($uom, ['CS', 'WH'], true)) {
            return 0;
        }

        $lineConv = (float) ($si->conversion ?? 0);
        if ($lineConv > 0) {
            return (int) $lineConv;
        }

        $masterConv = match ($uom) {
            'CS' => $si->item?->case_conversion,
            'WH' => $si->item?->whole_conversion,
            default => null,
        };

        return (int) (float) ($masterConv ?? 0);
    }

    /**
     * Horizontal divider built from '=' chars sized to fill CONTENT_W. Adds a
     * blank line above and below so the divider visually separates sections.
     */
    private static function renderDivider(FPDF $pdf): void
    {
        $pdf->Ln(self::ROW_H);

        $charW = $pdf->GetStringWidth('-');
        $count = $charW > 0 ? max(1, (int) floor(self::CONTENT_W / $charW)) : 1;
        $pdf->Cell(self::CONTENT_W, self::ROW_H, str_repeat('-', $count), 0, 1, 'L');

        $pdf->Ln(self::ROW_H);
    }

    private static function docNo(Picklist $picklist): string
    {
        return '0000'.(string) ($picklist->id);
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
     * Greedy word-wrap that breaks $text into lines fitting $width mm at the
     * PDF's current font. Words longer than the column are hard-broken.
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

            // Hard-break long words.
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
