<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;

class LabelsPerPage implements OptionSourceInterface
{
    /**
     * @return array<int, array{value: int, label: \Magento\Framework\Phrase}>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => 1, 'label' => __('1 per page')],
            ['value' => 2, 'label' => __('2 per page')],
            ['value' => 4, 'label' => __('4 per page')],
        ];
    }
}
