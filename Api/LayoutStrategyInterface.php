<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Api;

use Mageuni\EtiquetaOffline\Model\Label\Dto\LabelData;
use TCPDF;

interface LayoutStrategyInterface
{
    public function getPageOrientation(): string;

    /**
     * Returns the page format accepted by TCPDF: either a preset string
     * (e.g. "A4") or an array with [width, height] in millimeters.
     *
     * @return string|array<int, float>
     */
    public function getPageFormat(): string|array;

    public function getLabelsPerPage(): int;

    public function drawLabel(TCPDF $pdf, LabelData $data, int $slotIndex): void;
}
