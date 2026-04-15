<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label;

use Magento\Sales\Api\Data\OrderInterface;

class DataExtractor
{
    /**
     * Extract a raw recipient payload from the order's shipping address.
     *
     * @return array{
     *     name: string,
     *     street_lines: array<int, string>,
     *     city: string,
     *     region: string,
     *     postcode: string,
     *     phone: string
     * }
     */
    public function extractRecipient(OrderInterface $order): array
    {
        $shipping = $order->getShippingAddress();

        $firstname = (string) ($shipping?->getFirstname() ?? '');
        $lastname = (string) ($shipping?->getLastname() ?? '');
        $name = trim($firstname . ' ' . $lastname);

        $streetLines = [];
        if ($shipping !== null) {
            $rawStreet = $shipping->getStreet();
            if (is_array($rawStreet)) {
                foreach ($rawStreet as $line) {
                    $streetLines[] = (string) $line;
                }
            }
        }

        $regionCode = (string) ($shipping?->getRegionCode() ?? '');
        $region = $regionCode !== '' ? $regionCode : (string) ($shipping?->getRegion() ?? '');

        return [
            'name' => $name,
            'street_lines' => $streetLines,
            'city' => (string) ($shipping?->getCity() ?? ''),
            'region' => $region,
            'postcode' => (string) ($shipping?->getPostcode() ?? ''),
            'phone' => (string) ($shipping?->getTelephone() ?? ''),
        ];
    }
}
