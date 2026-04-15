<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Layout;

final class TwoPerPage extends AbstractLayout
{
    public function getPageOrientation(): string
    {
        return 'L';
    }

    /**
     * @return string|array<int, float>
     */
    public function getPageFormat(): string|array
    {
        return 'A4';
    }

    public function getLabelsPerPage(): int
    {
        return 2;
    }

    /**
     * @return array{x: float, y: float, w: float, h: float}
     */
    protected function getSlotCoordinates(int $slotIndex): array
    {
        $slots = [
            ['x' => 10.0,  'y' => 10.0, 'w' => 138.0, 'h' => 190.0],
            ['x' => 149.0, 'y' => 10.0, 'w' => 138.0, 'h' => 190.0],
        ];

        return $slots[$slotIndex] ?? $slots[0];
    }
}
