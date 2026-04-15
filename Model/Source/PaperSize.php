<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

final class PaperSize implements OptionSourceInterface
{
    public const A4 = 'a4';
    public const THERMAL_100X150 = 'thermal_100x150';

    /**
     * @return array<int, array{value: string, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::A4,              'label' => __('A4 (210 × 297 mm)')],
            ['value' => self::THERMAL_100X150, 'label' => __('Térmico 100 × 150 mm')],
        ];
    }
}
