<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Layout;

use Mageuni\EtiquetaOffline\Api\ConfigInterface;
use Mageuni\EtiquetaOffline\Api\LayoutStrategyInterface;
use Mageuni\EtiquetaOffline\Model\Source\PaperSize;

final class LayoutResolver
{
    public function __construct(
        private readonly ConfigInterface $config,
        private readonly OnePerPage $one,
        private readonly TwoPerPage $two,
        private readonly FourPerPage $four
    ) {
    }

    public function resolve(): LayoutStrategyInterface
    {
        // No papel termico 100x150 so faz sentido 1 etiqueta por pagina;
        // o labels_per_page da config fica inativo.
        if ($this->config->getPaperSize() === PaperSize::THERMAL_100X150) {
            return $this->one;
        }

        return match ($this->config->getLabelsPerPage()) {
            1 => $this->one,
            2 => $this->two,
            4 => $this->four,
            default => $this->one,
        };
    }
}
