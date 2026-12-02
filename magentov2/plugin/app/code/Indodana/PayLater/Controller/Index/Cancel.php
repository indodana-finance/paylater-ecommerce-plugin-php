<?php

namespace Indodana\PayLater\Controller\Index;

use Exception;
use IndodanaCommon\IndodanaLogger;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Indodana\PayLater\Helper\Transaction;

class Cancel extends \Magento\Framework\App\Action\Action implements HttpGetActionInterface
{
    protected $_resultFactory;
    protected $_transaction;
    protected $_helper;
    protected $_checkoutSession;
    protected $_orderFactory;
    protected $_orderRepository;

    public function __construct(
        \Magento\Framework\Controller\Result\RedirectFactory $pageFactory,
        \Magento\Framework\App\Action\Context $context,
        \Indodana\PayLater\Helper\Transaction $transaction,
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Indodana\PayLater\Helper\Data $helper,
        \Magento\Sales\Api\OrderRepositoryInterface $orderRepository
    )
    {
        $this->_resultFactory = $pageFactory;
        $this->_transaction = $transaction;
        $this->_checkoutSession = $checkoutSession;
        $this->_orderFactory = $orderFactory;
        $this->_helper = $helper;
        $this->_orderRepository = $orderRepository;
        return parent::__construct($context);
    }

    public function getRealOrderId()
    {
        $lastorderId = $this->_checkoutSession->getLastOrderId();

        return $lastorderId;
    }

    public function getOrder()
    {
        if ($this->_checkoutSession->getLastRealOrderId()) {
            $order = $this->_orderFactory->create()->loadByIncrementId($this->_checkoutSession->getLastRealOrderId());

            return $order;
        }

        return false;
    }

    public function execute()
    {
        $namespace = '[MagentoV2-Indodana\PayLater\Controller\Index\cancel]';

        try {
            $order = $this->getOrder();
            if ($order) {
                $order->addCommentToStatusHistory(
                    'Failed to complete order on Indodana',
                    $this->_helper->getDefaultOrderFailedStatus()
                );
                $this->_orderRepository->save($order);
            }
        } catch (Exception $e) {
            IndodanaLogger::error(
            sprintf(
                '%s Error Msg : %s',
                $namespace,
                $e->getMessage()
            )
            );
        }

        $resultRedirect=$this->_resultFactory->create();
        $resultRedirect->setPath('checkout/cart');

        return $resultRedirect;
     }
}
