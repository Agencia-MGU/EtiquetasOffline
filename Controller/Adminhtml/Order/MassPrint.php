<?php
declare(strict_types=1);

namespace Mageuni\EtiquetaOffline\Controller\Adminhtml\Order;

use Mageuni\EtiquetaOffline\Api\PrintLabelOrchestratorInterface;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;
use Psr\Log\LoggerInterface;

class MassPrint extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Mageuni_EtiquetaOffline::print';

    private const MAX_ORDERS_PER_BATCH = 500;

    public function __construct(
        Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly PrintLabelOrchestratorInterface $orchestrator,
        private readonly FileFactory $fileFactory,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $orderIds = array_map('intval', $collection->getAllIds());

            if (count($orderIds) > self::MAX_ORDERS_PER_BATCH) {
                $this->messageManager->addErrorMessage(
                    __(
                        'Selecione no máximo %1 pedidos por vez. Você selecionou %2.',
                        self::MAX_ORDERS_PER_BATCH,
                        count($orderIds)
                    )
                );
                return $resultRedirect->setPath('sales/order/index');
            }

            $this->logger->info('MassPrint iniciado', ['order_count' => count($orderIds)]);

            $result = $this->orchestrator->print($orderIds);
        } catch (\Throwable $e) {
            $this->logger->error(
                'Falha ao gerar etiquetas offline: ' . $e->getMessage(),
                ['exception' => $e]
            );
            $this->messageManager->addErrorMessage(
                __('Não foi possível gerar as etiquetas. Consulte o log para detalhes.')
            );
            return $resultRedirect->setPath('sales/order/index');
        }

        if ($result->generated === 0) {
            $this->messageManager->addErrorMessage(
                __('Nenhuma etiqueta foi gerada. Verifique se os pedidos selecionados possuem endereço de entrega válido.')
            );
            return $resultRedirect->setPath('sales/order/index');
        }

        $skipped = $result->skippedIncrementIds;
        $skippedCount = count($skipped);
        if ($skippedCount > 0) {
            $this->messageManager->addNoticeMessage($this->buildSkippedMessage($skipped));
        }

        $this->messageManager->addSuccessMessage(
            __('%1 etiqueta(s) gerada(s) com sucesso.', $result->generated)
        );

        return $this->fileFactory->create(
            'etiquetas.pdf',
            $result->bytes,
            DirectoryList::VAR_DIR,
            'application/pdf',
            strlen($result->bytes)
        );
    }

    /**
     * @param string[] $skippedIncrementIds
     */
    private function buildSkippedMessage(array $skippedIncrementIds): \Magento\Framework\Phrase
    {
        $total = count($skippedIncrementIds);
        $maxVisible = 10;

        if ($total <= $maxVisible) {
            return __(
                'Os seguintes pedidos foram ignorados por não possuírem endereço de entrega válido: %1.',
                implode(', ', $skippedIncrementIds)
            );
        }

        $visible = array_slice($skippedIncrementIds, 0, $maxVisible);
        $remaining = $total - $maxVisible;

        return __(
            'Os seguintes pedidos foram ignorados por não possuírem endereço de entrega válido: %1... e mais %2 pedido(s).',
            implode(', ', $visible),
            $remaining
        );
    }
}
