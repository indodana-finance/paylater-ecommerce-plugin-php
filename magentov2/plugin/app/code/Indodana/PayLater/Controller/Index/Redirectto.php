<?php

namespace Indodana\PayLater\Controller\Index;

use Exception;
use Indodana\PayLater\Helper\Data;
use Indodana\PayLater\Helper\Transaction;
use IndodanaCommon\IndodanaLogger;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;

/**
 * Called by the checkout JS after the order is placed. Creates the Indodana checkout
 * for the session's last order and returns the Indodana payment page URL.
 */
class Redirectto extends \Magento\Framework\App\Action\Action implements HttpPostActionInterface
{
    // Installment option IDs from Indodana, e.g. "30_days" or "3_months"
    private const PAYTYPE_PATTERN = '/^[A-Za-z0-9_.-]{1,64}$/';

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonResultFactory,
        private readonly Transaction $transaction,
        private readonly CheckoutSession $checkoutSession,
        private readonly OrderFactory $orderFactory,
        private readonly Data $helper,
        private readonly OrderRepositoryInterface $orderRepository
    ) {
        parent::__construct($context);
    }

    private function getOrder(): ?Order
    {
        $incrementId = $this->checkoutSession->getLastRealOrderId();
        if (!$incrementId) {
            return null;
        }

        $order = $this->orderFactory->create()->loadByIncrementId($incrementId);

        return $order->getId() ? $order : null;
    }

    public function execute()
    {
        $namespace = '[Magentov2 - Indodana\PayLater\Controller\Index\Redirectto\execute]';
        $result = $this->jsonResultFactory->create();

        $paytype = $this->getRequest()->getPost('paytype');
        if (!is_string($paytype) || preg_match(self::PAYTYPE_PATTERN, $paytype) !== 1) {
            IndodanaLogger::warning(sprintf('%s Invalid paytype: %s', $namespace, json_encode($paytype)));

            return $result->setHttpResponseCode(400)->setData([
                'success' => false,
                'message' => 'Silahkan pilih tenor cicilan',
            ]);
        }

        $order = $this->getOrder();
        if ($order === null) {
            IndodanaLogger::warning(sprintf('%s No last order in the checkout session', $namespace));

            return $result->setHttpResponseCode(404)->setData([
                'success' => false,
                'message' => 'Order not found',
            ]);
        }

        IndodanaLogger::info(sprintf('%s Order: %s, paytype: %s', $namespace, $order->getIncrementId(), $paytype));

        try {
            $order->addCommentToStatusHistory(
                'Order has been placed on Indodana',
                $this->helper->getDefaultOrderPendingStatus()
            );
            $this->orderRepository->save($order);

            $redirectUrl = $this->transaction->checkOut($order, $paytype);
        } catch (Exception $e) {
            IndodanaLogger::error(sprintf('%s Error: %s', $namespace, $e->getMessage()));

            return $result->setHttpResponseCode(500)->setData([
                'success' => false,
                'message' => 'Gagal membuat transaksi Indodana. Silakan coba lagi.',
            ]);
        }

        return $result->setData([
            'success' => true,
            'Order' => $redirectUrl,
        ]);
    }
}
