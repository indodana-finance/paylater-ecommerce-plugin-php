<?php

namespace Indodana\PayLater\Controller\Index;

use Exception;
use Indodana\PayLater\Helper\Data;
use Indodana\PayLater\Model\Ui\ConfigProvider;
use IndodanaCommon\IndodanaLogger;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Sales\Api\OrderRepositoryInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;

/**
 * cancellationRedirectUrl: Indodana sends the customer's browser here (GET) when they
 * cancel or fail the payment. Marks the session's last order as failed, but only while it
 * is still an unpaid (not invoiced) Indodana order, so a stray or cross-site request cannot fail a paid order.
 */
class Cancel extends \Magento\Framework\App\Action\Action implements HttpGetActionInterface
{
    public function __construct(
        Context $context,
        private readonly RedirectFactory $redirectFactory,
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

    private function isCancellable(Order $order): bool
    {
        $payment = $order->getPayment();

        // With payment_action "authorize" an unpaid order is already in state "processing",
        // so check for an invoice instead of the state. canInvoice() is false for orders that
        // are canceled, closed, complete or on hold.
        return $payment !== null
            && $payment->getMethod() === ConfigProvider::CODE
            && !$order->hasInvoices()
            && $order->canInvoice();
    }

    public function execute()
    {
        $namespace = '[MagentoV2-Indodana\PayLater\Controller\Index\Cancel\execute]';

        try {
            $order = $this->getOrder();
            if ($order !== null && $this->isCancellable($order)) {
                $order->addCommentToStatusHistory(
                    'Failed to complete order on Indodana',
                    $this->helper->getDefaultOrderFailedStatus()
                );
                $this->orderRepository->save($order);
            } elseif ($order !== null) {
                IndodanaLogger::warning(sprintf(
                    '%s Order %s not changed (state: %s)',
                    $namespace,
                    $order->getIncrementId(),
                    $order->getState()
                ));
            }
        } catch (Exception $e) {
            IndodanaLogger::error(sprintf('%s Error Msg : %s', $namespace, $e->getMessage()));
        }

        return $this->redirectFactory->create()->setPath('checkout/cart');
    }
}
