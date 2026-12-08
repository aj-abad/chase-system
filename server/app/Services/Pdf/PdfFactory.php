<?php

namespace App\Services\Pdf;

use FPDF;
use Illuminate\Database\Eloquent\Model;

/**
 * Shared FPDF bootstrapping helpers for all printable documents.
 */
class PdfFactory
{
    public static function isReprint(Model $document): bool
    {
        return app()->bound('document.is_reprint')
            ? (bool) app('document.is_reprint')
            : $document->lastAuditedAt('printed') !== null;
    }

    private const DEFAULT_MARGIN_X = 12;

    private const DEFAULT_MARGIN_TOP = 10;

    private const DEFAULT_AUTO_PAGE_BREAK_MARGIN = 15;

    private const DEFAULT_FONT_FAMILY = 'GeistMono';

    /**
     * Point FPDF at our bundled GeistMono font directory. FPDF 1.8.2's AddFont()
     * has no $dir argument, so a custom font dir can only be supplied via the
     * FPDF_FONTPATH constant — it must be defined before any FPDF is constructed.
     */
    private static function ensureFontPath(array $options = []): void
    {
        if (! defined('FPDF_FONTPATH')) {
            define('FPDF_FONTPATH', (string) ($options['font_dir'] ?? base_path('storage/fonts').'/'));
        }
    }

    /**
     * Create and configure a portrait A4 FPDF document with shared defaults.
     *
     * Supported options:
     * - margin_x (float)
     * - margin_top (float)
     * - auto_page_break (bool)
     * - auto_page_break_margin (float)
     * - font_family (string)
     * - font_dir (string)
     * - fonts (array<int, array{style:string,file:string}>)
     * - add_page (bool)
     */
    /**
     * Text as the bundled GeistMono can print it. The font is cp1252, so the
     * Latin-1 letters in the data (Ñ in ODOÑO, é) survive; anything outside it
     * — a curly quote, an en dash — becomes its nearest ASCII stand-in rather
     * than the "?" every service used to print for all of them.
     */
    public static function text(string $text): string
    {
        $out = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);

        return $out === false ? (string) mb_convert_encoding($text, 'ASCII', 'UTF-8') : $out;
    }

    public static function makeA4Portrait(array $options = []): FPDF
    {
        self::ensureFontPath($options);
        $pdf = new DocumentPdf('P', 'mm', 'A4');
        self::applyDefaults($pdf, $options);

        return $pdf;
    }

    /**
     * Create and configure a landscape A4 FPDF document with shared defaults.
     * Used by the report export stage (wide tabular output). Same options as
     * makeA4Portrait.
     */
    public static function makeA4Landscape(array $options = []): FPDF
    {
        self::ensureFontPath($options);
        $pdf = new DocumentPdf('L', 'mm', 'A4');
        self::applyDefaults($pdf, $options);

        return $pdf;
    }

    /**
     * Create and configure a portrait thermal-receipt FPDF document.
     *
     * Width is the physical paper width in mm (e.g. 58, 76, 80). Height
     * defaults to 297mm so long content paginates; thermal printers cut
     * at the end of rendered content.
     *
     * Accepts the same options as makeA4Portrait.
     */
    public static function makeThermalReceipt(float $width = 58.0, float $height = 297.0, array $options = []): FPDF
    {
        self::ensureFontPath($options);
        $pdf = new DocumentPdf('P', 'mm', [$width, $height]);
        self::applyDefaults($pdf, $options);

        return $pdf;
    }

    /**
     * Create a thermal-receipt FPDF whose page height fits the rendered content
     * exactly — one continuous "page" with no internal page breaks. Required
     * for physical thermal printers (continuous roll, single feed-and-cut).
     *
     * The $render closure is invoked twice:
     *   1. Against a tall measurement PDF (auto-page-break disabled) to learn
     *      the final cursor Y.
     *   2. Against a real PDF sized to (measured Y + bottom_margin).
     *
     * The closure must be deterministic (same input → same output) since it
     * runs twice. The returned PDF has the final render — call Output() on it.
     *
     * Options: same as makeThermalReceipt, plus:
     *   - bottom_margin (float, default = margin_top) — trailing whitespace
     *     after content.
     *   - measure_height (float, default 10000) — upper bound for pass 1; only
     *     matters if real content somehow exceeds it.
     */
    public static function makeThermalReceiptDynamic(float $width, callable $render, array $options = []): FPDF
    {
        self::ensureFontPath($options);
        $measureHeight = (float) ($options['measure_height'] ?? 10000.0);

        $measureOptions = $options;
        $measureOptions['auto_page_break'] = false;
        $measurePdf = new DocumentPdf('P', 'mm', [$width, $measureHeight]);
        self::applyDefaults($measurePdf, $measureOptions);
        $render($measurePdf);

        $marginTop = (float) ($options['margin_top'] ?? self::DEFAULT_MARGIN_TOP);
        $bottomMargin = (float) ($options['bottom_margin'] ?? $marginTop);
        $finalHeight = $measurePdf->GetY() + $bottomMargin;

        $finalOptions = $options;
        $finalOptions['auto_page_break'] = false;
        $finalPdf = new DocumentPdf('P', 'mm', [$width, $finalHeight]);
        self::applyDefaults($finalPdf, $finalOptions);
        $render($finalPdf);

        return $finalPdf;
    }

    /**
     * Apply shared PDF defaults on an existing FPDF instance.
     */
    public static function applyDefaults(FPDF $pdf, array $options = []): void
    {
        $marginX = (float) ($options['margin_x'] ?? self::DEFAULT_MARGIN_X);
        $marginTop = (float) ($options['margin_top'] ?? self::DEFAULT_MARGIN_TOP);
        $autoPageBreak = (bool) ($options['auto_page_break'] ?? true);
        $autoPageBreakMargin = (float) ($options['auto_page_break_margin'] ?? self::DEFAULT_AUTO_PAGE_BREAK_MARGIN);

        $pdf->SetMargins($marginX, $marginTop, $marginX);
        $pdf->SetAutoPageBreak($autoPageBreak, $autoPageBreakMargin);

        $fontFamily = (string) ($options['font_family'] ?? self::DEFAULT_FONT_FAMILY);
        $fontDir = (string) ($options['font_dir'] ?? base_path('storage/fonts').'/');
        $fonts = $options['fonts'] ?? [
            ['style' => '', 'file' => 'GeistMono-Regular.php'],
            ['style' => 'B', 'file' => 'GeistMono-Bold.php'],
        ];

        foreach ($fonts as $font) {
            $pdf->AddFont($fontFamily, (string) ($font['style'] ?? ''), (string) ($font['file'] ?? ''), $fontDir);
        }

        if ((bool) ($options['add_page'] ?? true)) {
            $pdf->AddPage();
        }
    }
}
