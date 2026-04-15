<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Api;

use Mageuni\EtiquetaOffline\Model\Label\Dto\Party;

interface ConfigInterface
{
    public function isEnabled(): bool;

    public function getPaperSize(): string;

    public function getLabelsPerPage(): int;

    public function showRecipientPhone(): bool;

    public function getLogoAbsolutePath(): ?string;

    public function getSender(): Party;
}
