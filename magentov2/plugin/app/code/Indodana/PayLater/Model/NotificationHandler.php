<?php

namespace Indodana\PayLater\Model;

use Indodana\PayLater\Helper\Data;
use Indodana\PayLater\Helper\Transaction;
use IndodanaCommon\IndodanaConstant;
use IndodanaCommon\IndodanaHelper;
use IndodanaCommon\IndodanaLogger;
use Magento\Framework\DB\TransactionFactory;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\OrderFactory;

/**
 * Handles Indodana's payment notification (approvedNotificationUrl).
 *
 * Shared by the REST endpoint (Model\Api\Notify, the URL sent at checkout) and the
 * frontend controller (Controller\Index\Notify). Returns the response body instead of
 * printing it, so each entry point sends exactly one response.
 */
class NotificationHandler
{
  public function __construct(
    private readonly Transaction $transaction,
    private readonly Data $helper,
    private readonly OrderFactory $orderFactory,
    private readonly TransactionFactory $dbTransactionFactory
  ) {
  }

  /**
   * @return array{status: string, message: string}
   */
  public function handle(string $namespace): array
  {
    $requestHeaders = IndodanaHelper::getRequestHeaders();
    IndodanaLogger::info(sprintf('%s Request headers: %s', $namespace, json_encode($requestHeaders)));

    // The webhook is server-to-server without CSRF protection, so this check is its only guard
    $authToken = IndodanaHelper::getAuthToken($requestHeaders, $namespace);
    if (!$this->transaction->getIndodanaCommon()->isValidAuthToken($authToken)) {
      return $this->respond('REJECTED', 'Invalid request authorization', $namespace);
    }

    $requestBody = IndodanaHelper::getRequestBody();
    IndodanaLogger::info(sprintf('%s Request body: %s', $namespace, json_encode($requestBody)));

    if (
      !is_array($requestBody)
      || !isset($requestBody['transactionStatus'], $requestBody['merchantOrderId'])
      || !is_scalar($requestBody['transactionStatus'])
      || !is_scalar($requestBody['merchantOrderId'])
    ) {
      return $this->respond('REJECTED', 'Invalid request body', $namespace);
    }

    $transactionStatus = (string) $requestBody['transactionStatus'];
    $merchantOrderId = (string) $requestBody['merchantOrderId'];

    $order = $this->findOrder($merchantOrderId);
    if ($order === null) {
      return $this->respond('REJECTED', "Order not found for merchant order id: {$merchantOrderId}", $namespace);
    }

    if (!in_array($transactionStatus, IndodanaConstant::getSuccessTransactionStatuses(), true)) {
      return $this->respond(
        'REJECTED',
        "Invalid transaction status: {$transactionStatus} for merchant order id: {$merchantOrderId}",
        $namespace
      );
    }

    // Indodana may send the same notification more than once. Invoice the order only once.
    if ($order->hasInvoices()) {
      IndodanaLogger::info(sprintf('%s Order %s is already invoiced, skipping', $namespace, $merchantOrderId));

      return $this->respond('OK', 'OK', $namespace);
    }

    if (!$order->canInvoice()) {
      return $this->respond(
        'REJECTED',
        "Order cannot be invoiced for merchant order id: {$merchantOrderId} (state: {$order->getState()})",
        $namespace
      );
    }

    $this->handleSuccessOrder($order);

    return $this->respond('OK', 'OK', $namespace);
  }

  /**
   * merchantOrderId is the order's increment ID with Transaction::PREVIX_ORDERID in front
   * (see Transaction::checkOut).
   */
  private function findOrder(string $merchantOrderId): ?Order
  {
    $prefix = Transaction::PREVIX_ORDERID;
    $incrementId = ($prefix !== '' && str_starts_with($merchantOrderId, $prefix))
      ? substr($merchantOrderId, strlen($prefix))
      : $merchantOrderId;

    if ($incrementId === '') {
      return null;
    }

    $order = $this->orderFactory->create()->loadByIncrementId($incrementId);

    return $order->getId() ? $order : null;
  }

  private function handleSuccessOrder(Order $order): void
  {
    $invoice = $order->prepareInvoice()
      ->setTransactionId($order->getId())
      ->addComment('Transaction is successfully processed by Indodana')
      ->register()
      ->pay();

    $order->addCommentToStatusHistory(
      'Order on Indodana is successfully completed',
      $this->helper->getDefaultOrderSuccessStatus()
    );

    // Save the invoice and the order (with its new status) in one DB transaction
    $this->dbTransactionFactory->create()
      ->addObject($invoice)
      ->addObject($order)
      ->save();
  }

  private function respond(string $status, string $message, string $namespace): array
  {
    $response = ['status' => $status, 'message' => $message];
    IndodanaLogger::info(sprintf('%s Response: %s', $namespace, json_encode($response)));

    return $response;
  }
}
