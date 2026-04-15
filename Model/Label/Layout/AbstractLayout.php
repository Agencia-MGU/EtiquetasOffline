<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label\Layout;

use Mageuni\EtiquetaOffline\Api\BarcodeRendererInterface;
use Mageuni\EtiquetaOffline\Api\LayoutStrategyInterface;
use Mageuni\EtiquetaOffline\Model\Label\Dto\LabelData;
use Mageuni\EtiquetaOffline\Model\Label\Dto\Party;
use TCPDF;

abstract class AbstractLayout implements LayoutStrategyInterface
{
    public function __construct(
        protected readonly BarcodeRendererInterface $barcode
    ) {
    }

    abstract public function getPageOrientation(): string;

    /**
     * @return string|array<int, float>
     */
    abstract public function getPageFormat(): string|array;

    abstract public function getLabelsPerPage(): int;

    /**
     * Returns the slot rectangle for a given slot index inside a page.
     *
     * @return array{x: float, y: float, w: float, h: float}
     */
    abstract protected function getSlotCoordinates(int $slotIndex): array;

    final public function drawLabel(TCPDF $pdf, LabelData $data, int $slotIndex): void
    {
        $coords = $this->getSlotCoordinates($slotIndex);
        $this->drawLabelContent($pdf, $data, $coords['x'], $coords['y'], $coords['w'], $coords['h']);
    }

    /**
     * Desenha o conteudo completo de uma etiqueta dentro do retangulo especificado.
     *
     * Layout vertical (percentuais aproximados da altura disponivel):
     *  - Topo (15%): logo (se houver) + numero do pedido grande
     *  - Destinatario (~32.5% + metade do espaco liberado pelo cap do barcode)
     *  - Barcode (min(20%, 30mm))
     *  - Remetente (~32.5% + metade do espaco liberado)
     */
    protected function drawLabelContent(
        TCPDF $pdf,
        LabelData $data,
        float $originX,
        float $originY,
        float $width,
        float $height
    ): void {
        $pdf->SetLineWidth(0.2);
        $pdf->Rect($originX, $originY, $width, $height);

        $padding = 3.0;
        $innerX = $originX + $padding;
        $innerY = $originY + $padding;
        $innerW = $width - (2 * $padding);
        $innerH = $height - (2 * $padding);

        // Cap explicito no bloco do barcode: maximo de 30mm. O espaco
        // liberado em layouts grandes e redistribuido para destinatario
        // e remetente, que tem mais texto para exibir.
        $topH = $innerH * 0.15;
        $barcodeH = min($innerH * 0.20, 30.0);
        $savings = ($innerH * 0.20) - $barcodeH;
        $recipientH = ($innerH * 0.325) + ($savings / 2);
        $senderH = ($innerH * 0.325) + ($savings / 2);

        $this->drawTop($pdf, $data, $innerX, $innerY, $innerW, $topH);

        $recipientY = $innerY + $topH;
        $this->drawParty(
            $pdf,
            $data->recipient,
            (string) __('DESTINATARIO:'),
            $innerX,
            $recipientY,
            $innerW,
            $recipientH,
            $data->showRecipientPhone
        );

        $barcodeY = $recipientY + $recipientH;
        $this->drawBarcodeBlock($pdf, $data, $innerX, $barcodeY, $innerW, $barcodeH);

        $senderY = $barcodeY + $barcodeH;
        $this->drawParty(
            $pdf,
            $data->sender,
            (string) __('REMETENTE:'),
            $innerX,
            $senderY,
            $innerW,
            $senderH,
            true
        );
    }

    private function drawTop(
        TCPDF $pdf,
        LabelData $data,
        float $x,
        float $y,
        float $w,
        float $h
    ): void {
        $logoWidth = 0.0;
        if ($data->logoAbsolutePath !== null) {
            $logoWidth = min($w * 0.35, 50.0);
            $pdf->Image(
                $data->logoAbsolutePath,
                $x,
                $y,
                $logoWidth,
                $h,
                '',
                '',
                '',
                false,
                300,
                '',
                false,
                false,
                0,
                'LM'
            );
        }

        $orderX = $x + $logoWidth;
        $orderW = $w - $logoWidth;

        $pdf->SetFont('helvetica', 'B', 16);
        $pdf->SetXY($orderX, $y);
        $pdf->Cell(
            $orderW,
            $h,
            (string) __('Pedido #%1', $data->orderIncrementId),
            0,
            0,
            'R',
            false,
            '',
            0,
            false,
            'T',
            'M'
        );
    }

    private function drawParty(
        TCPDF $pdf,
        Party $party,
        string $label,
        float $x,
        float $y,
        float $w,
        float $h,
        bool $showPhone
    ): void {
        $labelH = 4.0;
        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetXY($x, $y);
        $pdf->Cell($w, $labelH, $label, 0, 1, 'L');

        $pdf->SetFont('helvetica', 'B', 10);
        $nameY = $y + $labelH;
        $pdf->SetXY($x, $nameY);
        $pdf->Cell($w, 4.5, $party->name, 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 9);
        $lineY = $nameY + 4.5;
        $lineH = 4.0;

        $addressLine = $this->formatAddressLine($party);
        $pdf->SetXY($x, $lineY);
        $pdf->MultiCell($w, $lineH, $addressLine, 0, 'L', false, 1);

        if ($party->neighborhood !== '') {
            $pdf->SetX($x);
            $pdf->Cell($w, $lineH, (string) __('Bairro: %1', $party->neighborhood), 0, 1, 'L');
        }

        $cityLine = trim($party->city);
        if ($party->region !== '') {
            $cityLine .= ($cityLine !== '' ? '/' : '') . $party->region;
        }
        if ($cityLine !== '') {
            $pdf->SetX($x);
            $pdf->Cell($w, $lineH, $cityLine, 0, 1, 'L');
        }

        if ($party->postcode !== '') {
            $pdf->SetX($x);
            $pdf->Cell($w, $lineH, (string) __('CEP: %1', $party->postcode), 0, 1, 'L');
        }

        if ($showPhone && $party->phone !== '') {
            $pdf->SetX($x);
            $pdf->Cell($w, $lineH, (string) __('Tel: %1', $party->phone), 0, 1, 'L');
        }
    }

    private function drawBarcodeBlock(
        TCPDF $pdf,
        LabelData $data,
        float $x,
        float $y,
        float $w,
        float $h
    ): void {
        // Centraliza o barcode vertical e horizontalmente no bloco, com
        // gap minimo de 5mm acima e abaixo (ou menor se o bloco for muito
        // pequeno em layouts compactos).
        $minGap = 5.0;
        $maxBarH = 15.0;
        $barH = min($maxBarH, max(0.0, $h - (2 * $minGap)));

        $barW = $w * 0.7;
        $barX = $x + (($w - $barW) / 2);
        $barY = $y + (($h - $barH) / 2);

        $this->barcode->drawCode128($pdf, $data->orderIncrementId, $barX, $barY, $barW, $barH);
    }

    private function formatAddressLine(Party $p): string
    {
        $parts = [];
        if ($p->street !== '') {
            $streetPart = $p->street;
            if ($p->number !== '') {
                $streetPart .= ', ' . $p->number;
            }
            $parts[] = $streetPart;
        } elseif ($p->number !== '') {
            $parts[] = $p->number;
        }

        if ($p->complement !== '') {
            $parts[] = $p->complement;
        }

        return implode(' - ', $parts);
    }
}
