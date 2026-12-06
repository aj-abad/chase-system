<?php

namespace App\Services\Pdf;

use FPDF;

class DocumentPdf extends FPDF
{
    /** Stamp every page, above the layout's content area. */
    public function Header(): void
    {
        if (! app()->bound('document.print_reprint') || ! app('document.print_reprint')) {
            return;
        }
        $thermal = $this->GetPageWidth() < 100;
        $this->SetFont('GeistMono', 'B', $thermal ? 6 : 9);
        $this->SetXY($this->lMargin, $thermal ? 0.5 : 3);
        $this->Cell(0, $thermal ? 3 : 5, '*** REPRINT ***', 0, 0, 'R');
        $this->SetXY($this->lMargin, $this->tMargin);
    }
}
