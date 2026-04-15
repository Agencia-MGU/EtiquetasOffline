<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Api;

use Mageuni\EtiquetaOffline\Model\Label\Dto\PrintResult;

interface PrintLabelOrchestratorInterface
{
    /**
     * @param int[] $orderIds
     */
    public function print(array $orderIds): PrintResult;
}
