<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model;

use Mageuni\EtiquetaOffline\Api\ConfigInterface;
use Mageuni\EtiquetaOffline\Model\Label\Dto\Party;
use Mageuni\EtiquetaOffline\Model\Source\PaperSize;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

class Config implements ConfigInterface
{
    public const XML_PATH_ENABLED              = 'etiqueta_offline/general/enabled';
    public const XML_PATH_PAPER_SIZE           = 'etiqueta_offline/general/paper_size';
    public const XML_PATH_LABELS_PER_PAGE      = 'etiqueta_offline/general/labels_per_page';
    public const XML_PATH_SHOW_RECIPIENT_PHONE = 'etiqueta_offline/general/show_recipient_phone';

    public const XML_PATH_LOGO_IMAGE = 'etiqueta_offline/logo/image';

    public const XML_PATH_SENDER_NAME         = 'etiqueta_offline/sender/name';
    public const XML_PATH_SENDER_STREET       = 'etiqueta_offline/sender/street';
    public const XML_PATH_SENDER_NUMBER       = 'etiqueta_offline/sender/number';
    public const XML_PATH_SENDER_NEIGHBORHOOD = 'etiqueta_offline/sender/neighborhood';
    public const XML_PATH_SENDER_COMPLEMENT   = 'etiqueta_offline/sender/complement';
    public const XML_PATH_SENDER_CITY         = 'etiqueta_offline/sender/city';
    public const XML_PATH_SENDER_REGION       = 'etiqueta_offline/sender/region';
    public const XML_PATH_SENDER_POSTCODE     = 'etiqueta_offline/sender/postcode';
    public const XML_PATH_SENDER_PHONE        = 'etiqueta_offline/sender/phone';

    public const LOGO_MEDIA_SUBPATH = 'mageuni/etiquetaoffline/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Filesystem $filesystem
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    public function getPaperSize(): string
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_PAPER_SIZE);

        if ($value === PaperSize::THERMAL_100X150) {
            return PaperSize::THERMAL_100X150;
        }

        return PaperSize::A4;
    }

    public function getLabelsPerPage(): int
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_LABELS_PER_PAGE);

        return (int) ($value ?? 1);
    }

    public function showRecipientPhone(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_SHOW_RECIPIENT_PHONE);
    }

    public function getLogoAbsolutePath(): ?string
    {
        $rawValue = $this->scopeConfig->getValue(self::XML_PATH_LOGO_IMAGE);

        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        $value = (string) $rawValue;

        // Defense in depth: reject traversal attempts that could bypass
        // Magento's upload sanitizer if the value were ever set outside the
        // admin UI (direct DB edit, migration, etc.).
        if (str_contains($value, '..')) {
            return null;
        }

        // Backend\Image can store the value in three shapes depending on
        // Magento version and scope_info:
        //   1) "logo.png"                             (bare filename)
        //   2) "default/logo.png"                     (scope_info prefix)
        //   3) "mageuni/etiquetaoffline/logo.png"     (already full subdir)
        // All three must resolve to pub/media/mageuni/etiquetaoffline/<...>.
        $relativePath = str_starts_with($value, self::LOGO_MEDIA_SUBPATH)
            ? $value
            : self::LOGO_MEDIA_SUBPATH . ltrim($value, '/');

        $mediaDir = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);

        if (!$mediaDir->isFile($relativePath)) {
            return null;
        }

        return $mediaDir->getAbsolutePath($relativePath);
    }

    public function getSender(): Party
    {
        return new Party(
            name:         $this->readString(self::XML_PATH_SENDER_NAME),
            street:       $this->readString(self::XML_PATH_SENDER_STREET),
            number:       $this->readString(self::XML_PATH_SENDER_NUMBER),
            neighborhood: $this->readString(self::XML_PATH_SENDER_NEIGHBORHOOD),
            complement:   $this->readString(self::XML_PATH_SENDER_COMPLEMENT),
            city:         $this->readString(self::XML_PATH_SENDER_CITY),
            region:       $this->readString(self::XML_PATH_SENDER_REGION),
            postcode:     $this->readString(self::XML_PATH_SENDER_POSTCODE),
            phone:        $this->readString(self::XML_PATH_SENDER_PHONE)
        );
    }

    private function readString(string $path): string
    {
        $value = $this->scopeConfig->getValue($path);

        if ($value === null) {
            return '';
        }

        return (string) $value;
    }
}
