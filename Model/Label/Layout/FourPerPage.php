<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Layout;

final class FourPerPage extends AbstractLayout
{
    public function getPageOrientation(): string
    {
        return 'P';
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
        return 4;
    }

    /**
     * @return array{x: float, y: float, w: float, h: float}
     */
    protected function getSlotCoordinates(int $slotIndex): array
    {
        $slots = [
            ['x' => 5.0,   'y' => 5.0,   'w' => 95.0, 'h' => 138.0],
            ['x' => 110.0, 'y' => 5.0,   'w' => 95.0, 'h' => 138.0],
            ['x' => 5.0,   'y' => 148.0, 'w' => 95.0, 'h' => 138.0],
            ['x' => 110.0, 'y' => 148.0, 'w' => 95.0, 'h' => 138.0],
        ];

        return $slots[$slotIndex] ?? $slots[0];
    }
}
