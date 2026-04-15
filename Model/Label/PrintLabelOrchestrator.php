<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Model\Label;

use Mageuni\EtiquetaOffline\Api\PdfGeneratorInterface;
use Mageuni\EtiquetaOffline\Api\PrintLabelOrchestratorInterface;
use Mageuni\EtiquetaOffline\Model\Label\Dto\LabelData;
use Mageuni\EtiquetaOffline\Model\Label\Dto\PrintResult;
use Mageuni\EtiquetaOffline\Model\Label\Layout\LayoutResolver;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

class PrintLabelOrchestrator implements PrintLabelOrchestratorInterface
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
        private readonly EligibilityChecker $checker,
        private readonly DataNormalizer $normalizer,
        private readonly PdfGeneratorInterface $pdfGenerator,
        private readonly LayoutResolver $layoutResolver,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param int[] $orderIds
     */
    public function print(array $orderIds): PrintResult
    {
        /** @var LabelData[] $labels */
        $labels = [];
        /** @var string[] $skipped */
        $skipped = [];

        if ($orderIds === []) {
            return new PrintResult('', 0, $skipped);
        }

        $ordersById = $this->loadOrders($orderIds);

        foreach ($orderIds as $orderId) {
            $intId = (int) $orderId;

            if (!isset($ordersById[$intId])) {
                $skipped[] = '#' . (string) $orderId;
                $this->logger->warning(
                    sprintf(
                        '[Mageuni_EtiquetaOffline] Pedido %s ignorado: não encontrado.',
                        (string) $orderId
                    )
                );
                continue;
            }

            $order = $ordersById[$intId];

            if (!$this->checker->isEligible($order)) {
                $incrementId = $this->resolveSkippedId($order, $orderId);
                $skipped[] = $incrementId;
                $this->logger->warning(
                    sprintf(
                        '[Mageuni_EtiquetaOffline] Pedido %s ignorado: endereço de entrega incompleto.',
                        $incrementId
                    )
                );
                continue;
            }

            $labels[] = $this->normalizer->normalize($order);
        }

        if ($labels === []) {
            $this->logger->info(
                sprintf(
                    '[Mageuni_EtiquetaOffline] Nenhuma etiqueta gerada. Ignorados: %d.',
                    count($skipped)
                )
            );
            return new PrintResult('', 0, $skipped);
        }

        $strategy = $this->layoutResolver->resolve();
        $bytes = $this->pdfGenerator->generate($strategy, $labels);

        $this->logger->info(
            sprintf(
                '[Mageuni_EtiquetaOffline] PDF gerado com %d etiqueta(s). Ignorados: %d.',
                count($labels),
                count($skipped)
            )
        );

        return new PrintResult($bytes, count($labels), $skipped);
    }

    /**
     * Loads all selected orders in a single repository call to avoid N+1 queries.
     *
     * @param int[] $orderIds
     * @return array<int, OrderInterface>
     */
    private function loadOrders(array $orderIds): array
    {
        $criteria = $this->searchCriteriaBuilder
            ->addFilter('entity_id', $orderIds, 'in')
            ->create();

        $result = $this->orderRepository->getList($criteria);

        $ordersById = [];
        foreach ($result->getItems() as $order) {
            $ordersById[(int) $order->getEntityId()] = $order;
        }

        return $ordersById;
    }

    private function resolveSkippedId(OrderInterface $order, mixed $orderId): string
    {
        $incrementId = (string) ($order->getIncrementId() ?? '');
        if ($incrementId !== '') {
            return $incrementId;
        }
        return '#' . (string) $orderId;
    }
}
