<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Layout;

use Mageuni\EtiquetaOffline\Api\BarcodeRendererInterface;
use Mageuni\EtiquetaOffline\Api\ConfigInterface;
use Mageuni\EtiquetaOffline\Model\Source\PaperSize;

final class OnePerPage extends AbstractLayout
{
    public function __construct(
        BarcodeRendererInterface $barcode,
        private readonly ConfigInterface $config
    ) {
        parent::__construct($barcode);
    }

    public function getPageOrientation(): string
    {
        return 'P';
    }

    /**
     * @return string|array<int, float>
     */
    public function getPageFormat(): string|array
    {
        if ($this->config->getPaperSize() === PaperSize::THERMAL_100X150) {
            return [100.0, 150.0];
        }

        return 'A4';
    }

    public function getLabelsPerPage(): int
    {
        return 1;
    }

    /**
     * @return array{x: float, y: float, w: float, h: float}
     */
    protected function getSlotCoordinates(int $slotIndex): array
    {
        if ($this->config->getPaperSize() === PaperSize::THERMAL_100X150) {
            // 100×150mm portrait com margem fisica de 3mm (area util 94×144)
            return ['x' => 3.0, 'y' => 3.0, 'w' => 94.0, 'h' => 144.0];
        }

        // A4 portrait com margem de 10mm
        return ['x' => 10.0, 'y' => 10.0, 'w' => 190.0, 'h' => 277.0];
    }
}
