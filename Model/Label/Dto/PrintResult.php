<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Dto;

final class PrintResult
{
    /**
     * @param string[] $skippedIncrementIds
     */
    public function __construct(
        public readonly string $bytes,
        public readonly int $generated,
        public readonly array $skippedIncrementIds
    ) {
    }
}
