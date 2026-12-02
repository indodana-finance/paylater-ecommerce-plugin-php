<?php

namespace Indodana\PayLater\Controller\Index;

use Exception;
use Indodana\PayLater\Helper\Transaction;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;

class Paymentoptions extends \Magento\Framework\App\Action\Action implements HttpGetActionInterface, HttpPostActionInterface
{
    protected $_resultFactory;
    protected $_transaction;
    protected $_request;
    protected $_checkoutSession;

    public function __construct
    (
        \Magento\Framework\Controller\Result\JsonFactory $jsonResultFactory,
        \Magento\Framework\App\Action\Context $context,
        Transaction $transaction,
        \Magento\Framework\App\Request\Http $request,
        \Magento\Checkout\Model\Session $checkoutSession
    )
    {
        $this->_resultFactory = $jsonResultFactory;
        $this->_transaction = $transaction;
        $this->_request = $request;
        $this->_checkoutSession = $checkoutSession;

        return parent::__construct($context);
    }

    public function execute(){
        $result = $this->_resultFactory->create();
        $quote = $this->_checkoutSession->getQuote();
        $errMsg='Nilai transaksi Anda tidak sesuai dengan ketentuan penggunaan Indodana Paylater';
        $isError = false;
        $Installment=[];
        try{
            $Installment=$this->_transaction->getInstallmentOptions($quote);
        }catch (Exception $e) {
            $isError=true;
            $errMsg= 'Caught exception: '.  $e->getMessage() . "\n";
        }

        $totalOrder = $this->_transaction->getTotalAmount($quote);
        $passMinAmount = $this->_transaction->getMinimumTotalAmount() < $totalOrder;
        $products = $this->_transaction->getProducts($quote);
        $passMaxPrice = $totalOrder <= 25000000;

        return $result->setData(
            [
                'Installment' => $Installment,
                'OrderID' => $quote->getId(),
                'CurCode' => $this->_transaction->getOrderCurrencyCode($quote),
                'PassMinAmount' => $passMinAmount ,
                'PassMaxItemPrice' => $passMaxPrice ,
                'IsError' => $isError,
                'ErrMsg' => $errMsg
            ]
            );
    }
}
