<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Dto;

final class Party
{
    public function __construct(
        public readonly string $name,
        public readonly string $street,
        public readonly string $number,
        public readonly string $neighborhood,
        public readonly string $complement,
        public readonly string $city,
        public readonly string $region,
        public readonly string $postcode,
        public readonly string $phone
    ) {
    }
}
