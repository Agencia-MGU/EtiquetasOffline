<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label;

use Mageuni\EtiquetaOffline\Api\ConfigInterface;
use Mageuni\EtiquetaOffline\Model\Label\Dto\LabelData;
use Mageuni\EtiquetaOffline\Model\Label\Dto\Party;
use Magento\Sales\Api\Data\OrderInterface;

class DataNormalizer
{
    public function __construct(
        private readonly ConfigInterface $config,
        private readonly DataExtractor $extractor
    ) {
    }

    /**
     * Convert a Magento order into a fully populated LabelData DTO.
     */
    public function normalize(OrderInterface $order): LabelData
    {
        $raw = $this->extractor->extractRecipient($order);

        $streetLines = $raw['street_lines'];
        $street = isset($streetLines[0]) ? (string) $streetLines[0] : '';
        $number = isset($streetLines[1]) ? (string) $streetLines[1] : '';
        $complement = isset($streetLines[2]) ? (string) $streetLines[2] : '';
        $neighborhood = isset($streetLines[3]) ? (string) $streetLines[3] : '';

        $recipient = new Party(
            (string) $raw['name'],
            $street,
            $number,
            $neighborhood,
            $complement,
            (string) $raw['city'],
            (string) $raw['region'],
            (string) $raw['postcode'],
            (string) $raw['phone']
        );

        $sender = $this->config->getSender();

        return new LabelData(
            (string) ($order->getIncrementId() ?? ''),
            $recipient,
            $sender,
            $this->config->getLogoAbsolutePath(),
            $this->config->showRecipientPhone()
        );
    }
}
