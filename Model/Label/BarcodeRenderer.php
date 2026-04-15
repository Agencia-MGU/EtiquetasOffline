<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label;

use Mageuni\EtiquetaOffline\Api\BarcodeRendererInterface;
use TCPDF;

class BarcodeRenderer implements BarcodeRendererInterface
{
    public function drawCode128(TCPDF $pdf, string $content, float $x, float $y, float $w, float $h): void
    {
        $style = [
            'position' => '',
            'align' => 'C',
            'stretch' => false,
            'fitwidth' => true,
            'cellfitalign' => '',
            'border' => false,
            'hpadding' => 0,
            'vpadding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => false,
            'text' => false,
            'font' => 'helvetica',
            'fontsize' => 8,
            'stretchtext' => 0,
        ];

        $pdf->write1DBarcode($content, 'C128', $x, $y, $w, $h, 0.4, $style, 'N');
    }
}
