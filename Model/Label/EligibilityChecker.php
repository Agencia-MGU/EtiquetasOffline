<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label;

use Magento\Sales\Api\Data\OrderInterface;

class EligibilityChecker
{
    /**
     * Decide whether an order can produce a usable shipping label.
     *
     * An order is eligible only when a shipping address exists and all of the
     * following fields are non-empty after trimming: name (firstname+lastname),
     * city, region (code or label), postcode and street line 0.
     */
    public function isEligible(OrderInterface $order): bool
    {
        $shipping = $order->getShippingAddress();
        if ($shipping === null) {
            return false;
        }

        $firstname = (string) ($shipping->getFirstname() ?? '');
        $lastname = (string) ($shipping->getLastname() ?? '');
        $name = trim($firstname . ' ' . $lastname);
        if ($name === '') {
            return false;
        }

        $city = trim((string) ($shipping->getCity() ?? ''));
        if ($city === '') {
            return false;
        }

        $regionCode = trim((string) ($shipping->getRegionCode() ?? ''));
        $regionLabel = trim((string) ($shipping->getRegion() ?? ''));
        if ($regionCode === '' && $regionLabel === '') {
            return false;
        }

        $postcode = trim((string) ($shipping->getPostcode() ?? ''));
        if ($postcode === '') {
            return false;
        }

        $street = $shipping->getStreet();
        if (!is_array($street) || !isset($street[0]) || trim((string) $street[0]) === '') {
            return false;
        }

        return true;
    }
}
