<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Api;

use Mageuni\EtiquetaOffline\Model\Label\Dto\LabelData;

interface PdfGeneratorInterface
{
    /**
     * @param LabelData[] $labels
     * @return string Binary PDF content
     */
    public function generate(LayoutStrategyInterface $strategy, array $labels): string;
}
