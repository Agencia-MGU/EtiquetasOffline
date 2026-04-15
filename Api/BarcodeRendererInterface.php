<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Api;

use TCPDF;

interface BarcodeRendererInterface
{
    public function drawCode128(TCPDF $pdf, string $content, float $x, float $y, float $w, float $h): void;
}
