<?php

namespace App\Services;

use App\Models\PickupAuthority;
use App\Models\WarehouseManifest;
use App\Models\WarehouseManifestLineItem;
use App\Services\Pdf\PdfFactory;
use FPDF;
use Illuminate\Support\Collection;

/**
 * The Warehouse Releasing Report — the paper that leaves with the truck.
 *
 * Rebuilt from the legacy print template (TSM040 in the scan module) and a
 * 2025-05-19 printout the SME supplied, reproduced against WRR 128502 in the
 * legacy database. It prints on a 58mm receipt roll, the same printer as the
 * pick list, and carries four things the crew and the office need:
 *
 *   SI SUMMARY    one entry per released document — the customer, the invoice
 *                 number and its amount — then the grand total the gate checks;
 *   SKU SUMMARY   the same goods consolidated per item + UOM, which is what the
 *                 warehouse counted out, and its grand total (the two agree);
 *   UNSERVED SKU  ordered but not picked, so the office knows what is still
 *                 outstanding before the truck is gone;
 *   APUS LIST     pickup authorities to collect from those customers on the
 *                 same trip, each cleared later by a return memo.
 *
 * It closes with the scanned-against-released reconciliation and the two
 * signature lines the receiver and the team leader sign.
 *
 * The layout composes plain fixed-width lines ({@see lines()}) which
 * {@see generate()} then draws — the column arithmetic is the thing worth
 * testing, and FPDF's compressed output cannot be read back.
 */
class WrrPdfService
{
    private const PAGE_W = 58.0;

    private const MARGIN_X = 2.0;

    private const MARGIN_TOP = 4.0;

    private const CONTENT_W = self::PAGE_W - (self::MARGIN_X * 2);

    private const FONT = 'GeistMono';

    /** Body size: GeistMono advances 0.6em, so 48 characters fill the roll. */
    private const FONT_SIZE = 5.0;

    private const ROW_H = 2.4;

    /** Characters per line — the legacy layout's width. */
    public const COLS = 48;

    /** The right-hand money column, in characters. */
    private const AMOUNT_COLS = 12;

    /** Stamped in the corner, as the legacy form carries its own version. */
    private const FORM_VERSION = 'v2.0201125';

    public static function generate(WarehouseManifest $wrr, bool $isReprint = false): string
    {
        $lines = self::lines($wrr, $isReprint);

        $render = function (FPDF $pdf) use ($lines): void {
            foreach ($lines as [$text, $style]) {
                $pdf->SetFont(self::FONT, $style, self::FONT_SIZE);
                $pdf->Cell(self::CONTENT_W, self::ROW_H, PdfFactory::text($text), 0, 1, 'L');
            }
        };

        $pdf = PdfFactory::makeThermalReceiptDynamic(self::PAGE_W, $render, [
            'margin_x' => self::MARGIN_X,
            'margin_top' => self::MARGIN_TOP,
            'bottom_margin' => 8,
            'font_family' => self::FONT,
        ]);

        $pdf->SetTitle('Warehouse Releasing Report #'.self::docNo($wrr->id));

        return $pdf->Output('S');
    }

    /**
     * The report as fixed-width lines, each with its font style.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function lines(WarehouseManifest $wrr, bool $isReprint = false): array
    {
        $wrr->loadMissing([
            'documents' => fn ($q) => $q->orderBy('si_number')->orderBy('id'),
            'lineItems.item:id,code,description,short_description',
            'picklist.scanItems.item:id,code,description,short_description',
            'teamLeader:id,name',
        ]);

        $out = [];
        self::header($out, $wrr, $isReprint);
        $siTotal = self::siSummary($out, $wrr);
        $skuTotal = self::skuSummary($out, $wrr);
        self::unservedSkus($out, $wrr);
        self::apusList($out, self::pickupAuthorities($wrr));
        self::reconciliation($out, $wrr, $siTotal, $skuTotal);
        self::signatures($out, $wrr);

        return $out;
    }

    /** The report as one printable string — the shape to diff against paper. */
    public static function render(WarehouseManifest $wrr, bool $isReprint = false): string
    {
        return implode("\n", array_map(fn ($l) => rtrim($l[0]), self::lines($wrr, $isReprint)));
    }

    // ── sections ──────────────────────────────────────────────────────────

    /** @param  list<array{0: string, 1: string}>  $out */
    private static function header(array &$out, WarehouseManifest $wrr, bool $isReprint): void
    {
        self::put($out, self::right(self::FORM_VERSION));
        self::put($out, self::centre('WAREHOUSE RELEASING REPORT'), 'B');
        if ($isReprint) {
            self::put($out, self::centre('*** REPRINT ***'), 'B');
        }
        self::put($out, '');

        // The date the release was raised — a reprint keeps it, so the paper
        // still names the trip it belongs to.
        self::put($out, 'Date       : '.($wrr->created_at ?? now())->format('m/d/Y'));
        self::put($out, 'Team Leader: '.($wrr->team_lead_name ?: $wrr->teamLeader?->name ?: ''));
        self::put($out, '');
        self::put($out, 'PICKLIST NO.: '.self::docNo($wrr->picklist_no));
        self::put($out, 'W R R   NO. : '.self::docNo($wrr->id));
    }

    /**
     * One entry per released document; returns the grand total.
     *
     * @param  list<array{0: string, 1: string}>  $out
     */
    private static function siSummary(array &$out, WarehouseManifest $wrr): float
    {
        self::put($out, str_repeat('-', self::COLS));
        self::put($out, self::centre('SI SUMMARY'), 'B');
        self::put($out, '');

        $total = 0.0;
        foreach ($wrr->documents as $doc) {
            $amount = (float) ($doc->si_amount ?? 0);
            $total += $amount;

            // The customer on its own line, then its document number and amount
            // beneath — the roll is too narrow to hold both on one.
            self::put($out, (string) ($doc->company ?: $doc->customer?->name ?: $doc->customer_code));
            self::put($out, self::right(self::docNo($doc->si_number ?: $doc->os_number).'  '.self::right(self::money($amount), self::AMOUNT_COLS)));
        }

        self::put($out, '');
        self::put($out, self::pad('SI GRAND TOTAL : ', self::money($total)), 'B');

        return $total;
    }

    /**
     * The picked goods per item + UOM; returns the grand total.
     *
     * @param  list<array{0: string, 1: string}>  $out
     */
    private static function skuSummary(array &$out, WarehouseManifest $wrr): float
    {
        self::put($out, str_repeat('-', self::COLS));
        self::put($out, self::centre('SKU SUMMARY'), 'B');
        self::put($out, '');

        $total = 0.0;
        foreach (self::consolidate($wrr->lineItems) as $sku) {
            $total += $sku['amount'];
            self::put($out, self::row(
                self::qty($sku['qty']).' '.str_pad($sku['uom'], 3).' '.$sku['description'],
                self::money($sku['amount']),
            ));
        }

        self::put($out, '');
        self::put($out, self::pad('SKU GRAND TOTAL:', self::money($total)), 'B');

        return $total;
    }

    /**
     * Ordered but not picked — printed only when something fell short. What is
     * listed stays outstanding on the order slips for a later picklist.
     *
     * @param  list<array{0: string, 1: string}>  $out
     */
    private static function unservedSkus(array &$out, WarehouseManifest $wrr): void
    {
        $short = ($wrr->picklist?->scanItems ?? collect())
            ->filter(fn ($line) => (float) $line->scanned_qty < (float) $line->ordered_qty)
            ->sortBy(fn ($line) => [self::description($line), (string) $line->uom])
            ->values();

        if ($short->isEmpty()) {
            return;
        }

        self::put($out, '');
        self::put($out, self::centre('*** UNSERVED SKU ***'), 'B');

        $total = 0.0;
        foreach ($short as $line) {
            $qty = (float) $line->ordered_qty - (float) $line->scanned_qty;
            $total += $qty;
            self::put($out, self::qty($qty).' '.str_pad((string) $line->uom, 3).' '.self::description($line));
        }

        self::put($out, str_repeat('-', 19));
        self::put($out, 'UNSERVED TOTAL :  '.self::money($total), 'B');
    }

    /**
     * @param  list<array{0: string, 1: string}>  $out
     * @param  Collection<int, PickupAuthority>  $apus
     */
    private static function apusList(array &$out, Collection $apus): void
    {
        if ($apus->isEmpty()) {
            return;
        }

        self::put($out, '');
        self::put($out, self::centre('APUS LIST'), 'B');

        foreach ($apus as $pa) {
            self::put($out, 'APUS'.self::docNo($pa->id).'  '.($pa->company ?: $pa->customer?->name ?: ''));
            self::put($out, self::right(self::money((float) $pa->cm_amount)));
        }
    }

    /**
     * What the warehouse counted against what the documents carry away. They
     * agree whenever the release allocated the whole pick (see WrrService); a
     * variance is the signal that something did not.
     *
     * @param  list<array{0: string, 1: string}>  $out
     */
    private static function reconciliation(array &$out, WarehouseManifest $wrr, float $siTotal, float $skuTotal): void
    {
        $scanned = (float) ($wrr->picklist?->scanItems->sum('scanned_qty') ?? 0);
        $allocated = (float) $wrr->lineItems->sum('qty');
        $variance = round($scanned - $allocated, 2);

        self::put($out, '');
        self::put($out, 'SKU Scanned Qty  : '.self::money($scanned));
        self::put($out, 'SI Allocated Qty : '.self::money($allocated));
        self::put($out, 'VARIANCE         : '.self::money($variance), $variance === 0.0 ? '' : 'B');

        if (round($siTotal, 2) !== round($skuTotal, 2)) {
            self::put($out, 'AMOUNT VARIANCE  : '.self::money($siTotal - $skuTotal), 'B');
        }
    }

    /** @param  list<array{0: string, 1: string}>  $out */
    private static function signatures(array &$out, WarehouseManifest $wrr): void
    {
        self::put($out, '');
        self::put($out, '');
        self::put($out, 'Received by: '.str_repeat('_', self::COLS - 13));
        self::put($out, '             Printed Name & Signature');
        self::put($out, '');
        self::put($out, 'Team Leader: '.str_repeat('_', self::COLS - 13));
        self::put($out, '             '.($wrr->team_lead_name ?: ''));
    }

    // ── data ──────────────────────────────────────────────────────────────

    /**
     * The release's line items as one row per item + UOM, ordered by
     * description then UOM — the shape the warehouse counted them in.
     *
     * @param  Collection<int, WarehouseManifestLineItem>  $lines
     * @return list<array{description: string, uom: string, qty: float, amount: float}>
     */
    private static function consolidate(Collection $lines): array
    {
        $rows = [];
        foreach ($lines as $line) {
            $key = $line->item_id.'-'.$line->uom;
            $rows[$key] ??= ['description' => self::description($line), 'uom' => (string) $line->uom, 'qty' => 0.0, 'amount' => 0.0];
            $rows[$key]['qty'] += (float) $line->qty;
            $rows[$key]['amount'] += (float) $line->amount;
        }

        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => [$a['description'], $a['uom']] <=> [$b['description'], $b['uom']]);

        return $rows;
    }

    /**
     * The pickup authorities the crew collects on this trip: raised for the
     * customers on this release, in the window between the picklist being
     * built and the release going out, and not yet claimed.
     *
     * Legacy has no column tying an authority to a release — it reaches them
     * through the customers being delivered to, over that same window. On WRR
     * 128502 that is exactly the two the printout carried (APUS 94164 MEDRANO
     * and 94165 WELLEX II, both raised on the picklist's own date and both
     * cleared by bad-order memos in the days after).
     *
     * The window is what keeps the list short enough to be a picking aid. The
     * unclaimed check alone is not enough: migrated authorities include a
     * decade of POSTED ones that were never cleared, and every release would
     * print all of them. Ours does track the claim properly — the return memo
     * marks its authority CLAIMED on post — so a collected one drops off
     * within the window too.
     *
     * @return Collection<int, PickupAuthority>
     */
    private static function pickupAuthorities(WarehouseManifest $wrr): Collection
    {
        $codes = $wrr->documents->pluck('customer_code')->filter()->unique();
        if ($codes->isEmpty()) {
            return collect();
        }

        $until = ($wrr->created_at ?? now())->toDateString();
        $from = $wrr->picklist?->picklist_date ?? $until;
        $from = $from instanceof \DateTimeInterface ? $from->format('Y-m-d') : (string) $from;

        return PickupAuthority::query()
            ->with('customer:id,code,name')
            ->whereHas('customer', fn ($q) => $q->whereIn('code', $codes))
            ->whereBetween('cm_date', [$from, $until])
            ->withStatuses(['POSTED', 'PRINTED'])
            ->withPayStatus('UNCLAIMED')
            ->orderBy('id')
            ->get();
    }

    private static function description(object $line): string
    {
        return trim((string) ($line->item_description ?: $line->item?->description ?: $line->item?->code ?: ''));
    }

    // ── the roll ──────────────────────────────────────────────────────────

    /** @param  list<array{0: string, 1: string}>  $out */
    private static function put(array &$out, string $text, string $style = ''): void
    {
        $out[] = [$text, $style];
    }

    /** A label on the left and its figure hard against the right edge. */
    private static function pad(string $label, string $value): string
    {
        return $label.self::right($value, self::COLS - strlen($label));
    }

    /** A description on the left, clipped, and a money column on the right. */
    private static function row(string $text, string $amount): string
    {
        $width = self::COLS - self::AMOUNT_COLS;

        return str_pad(substr($text, 0, $width), $width).self::right($amount, self::AMOUNT_COLS);
    }

    private static function centre(string $text): string
    {
        return str_repeat(' ', max(0, intdiv(self::COLS - strlen($text), 2))).$text;
    }

    private static function right(string $text, ?int $width = null): string
    {
        return str_pad($text, $width ?? self::COLS, ' ', STR_PAD_LEFT);
    }

    private static function docNo(int|string|null $n): string
    {
        return str_pad((string) ($n ?? 0), 10, '0', STR_PAD_LEFT);
    }

    private static function money(float $v): string
    {
        return number_format($v, 2);
    }

    /**
     * Quantities are whole units on the floor, so decimals print only when a
     * line really carries them. Six characters holds the largest pick the data
     * has seen (12,000 pieces of one SKU on a single release).
     */
    private static function qty(float $v): string
    {
        return self::right(fmod($v, 1.0) === 0.0 ? number_format($v) : number_format($v, 2), 6);
    }
}
