<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label;

use Mageuni\EtiquetaOffline\Api\LayoutStrategyInterface;
use Mageuni\EtiquetaOffline\Api\PdfGeneratorInterface;
use Mageuni\EtiquetaOffline\Model\Label\Dto\LabelData;
use TCPDF;

class PdfGenerator implements PdfGeneratorInterface
{
    /**
     * @param LayoutStrategyInterface $strategy
     * @param LabelData[] $labels
     * @return string Binary PDF content
     */
    public function generate(LayoutStrategyInterface $strategy, array $labels): string
    {
        if (empty($labels)) {
            return '';
        }

        $pdf = new TCPDF(
            $strategy->getPageOrientation(),
            'mm',
            $strategy->getPageFormat(),
            true,
            'UTF-8',
            false
        );

        $pdf->setCreator('Mageuni_EtiquetaOffline');
        $pdf->setAuthor('Mageuni');
        $pdf->setTitle('Etiquetas');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false);

        $labelsPerPage = $strategy->getLabelsPerPage();

        foreach ($labels as $i => $label) {
            $slotIndex = $i % $labelsPerPage;
            if ($slotIndex === 0) {
                $pdf->AddPage();
            }
            $strategy->drawLabel($pdf, $label, $slotIndex);
        }

        return (string) $pdf->Output('etiquetas.pdf', 'S');
    }
}
