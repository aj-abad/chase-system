<?php

namespace App\Services\Pdf;

class ItemizedTransactionPdf
{
    /** Render a warehouse document with repeated headings and wrapping descriptions. */
    public static function generate(string $title, int $id, array $fields, array $rows, array $columns, string $total): string
    {
        $pdf = PdfFactory::makeA4Portrait(['margin_top' => 12]);
        $pdf->SetTitle($title.' #'.$id);
        $heading = function () use ($pdf, $title, $id, $fields, $columns): void {
            $pdf->SetFont('GeistMono', 'B', 11);
            $pdf->Cell(0, 7, 'CHASE MEGA DISTRIBUTION', 0, 1);
            $pdf->SetFont('GeistMono', 'B', 9);
            $pdf->Cell(0, 6, strtoupper($title).' NO.: '.str_pad((string) $id, 10, '0', STR_PAD_LEFT), 0, 1);
            $pdf->SetFont('GeistMono', '', 8);
            foreach ($fields as $label => $value) {
                $pdf->MultiCell(0, 4.5, PdfFactory::text($label.': '.($value ?? '')), 0);
            }
            $pdf->Ln(4);
            $pdf->SetFont('GeistMono', 'B', 7);
            foreach ($columns as $column) {
                $pdf->Cell($column[1], 6, $column[0], 'TB', 0, $column[2] ?? 'L');
            }
            $pdf->Ln();
        };
        $heading();
        foreach ($rows as $row) {
            $pdf->SetFont('GeistMono', '', 7);
            $height = 5;
            foreach ($row as $index => $value) {
                $height = max($height, 5 * (int) ceil($pdf->GetStringWidth(PdfFactory::text((string) $value)) / ($columns[$index][1] - 3)));
            }
            if ($pdf->GetY() + $height > 267) {
                $pdf->AddPage();
                $heading();
                $pdf->SetFont('GeistMono', '', 7);
            }
            $x = $pdf->GetX();
            $y = $pdf->GetY();
            foreach ($row as $index => $value) {
                $column = $columns[$index];
                $pdf->SetXY($x, $y);
                $pdf->MultiCell($column[1], 5, PdfFactory::text((string) $value), 0, $column[2] ?? 'L');
                $height = max($height, $pdf->GetY() - $y);
                $x += $column[1];
            }
            $pdf->SetXY(12, $y + $height + 1);
        }
        if ($pdf->GetY() > 242) {
            $pdf->AddPage();
            $heading();
        }
        $pdf->Ln(3);
        $pdf->SetFont('GeistMono', 'B', 8);
        $pdf->MultiCell(0, 6, $total, 'T', 'R');
        $pdf->Ln(14);
        $pdf->SetFont('GeistMono', '', 8);
        $pdf->Cell(93, 6, 'Prepared by: __________________');
        $pdf->Cell(93, 6, 'Checked / Received by: __________________', 0, 1);

        return $pdf->Output('S');
    }
}
