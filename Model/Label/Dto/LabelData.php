<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Dto;

final class LabelData
{
    public function __construct(
        public readonly string $orderIncrementId,
        public readonly Party $recipient,
        public readonly Party $sender,
        public readonly ?string $logoAbsolutePath,
        public readonly bool $showRecipientPhone
    ) {
    }
}
