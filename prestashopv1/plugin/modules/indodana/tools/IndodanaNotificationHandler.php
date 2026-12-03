<?php

// ignore vscode's phpcs extension missing namespace error
// phpcs:disable PSR1.Classes.ClassDeclaration.MissingNamespace

use IndodanaCommon\IndodanaConstant;
use IndodanaCommon\IndodanaHelper;
use IndodanaCommon\IndodanaLogger;

/**
 * Handles Indodana's payment notification (approvedNotificationUrl).
 * Returns the response body; the controller prints it once.
 */
class IndodanaNotificationHandler
{
  private $indodanaTools;

  public function __construct(IndodanaTools $indodanaTools)
  {
    $this->indodanaTools = $indodanaTools;
  }

  /**
   * @return array{status: string, message: string}
   */
  public function handle($namespace)
  {
    $requestHeaders = IndodanaHelper::getRequestHeaders();
    IndodanaLogger::info(sprintf('%s Request headers: %s', $namespace, json_encode($requestHeaders)));

    // Server-to-server request without a CSRF token, so the auth token is its only guard
    $authToken = IndodanaHelper::getAuthToken($requestHeaders, $namespace);
    if (!$this->indodanaTools->getIndodanaCommon()->isValidAuthToken($authToken)) {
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

    $successState = (int) Configuration::get('INDODANA_DEFAULT_ORDER_SUCCESS_STATUS');
    $currentState = (int) $order->getCurrentState();

    // Indodana may send the same notification more than once. Change the state only once.
    if ($currentState === $successState || $order->hasBeenPaid()) {
      IndodanaLogger::info(sprintf('%s Order %s is already paid, skipping', $namespace, $merchantOrderId));

      return $this->respond('OK', 'OK', $namespace);
    }

    if ($currentState !== (int) Configuration::get('INDODANA_DEFAULT_ORDER_PENDING_STATUS')) {
      return $this->respond(
        'REJECTED',
        "Order is not awaiting payment for merchant order id: {$merchantOrderId} (state: {$currentState})",
        $namespace
      );
    }

    $order->setCurrentState($successState);

    return $this->respond('OK', 'OK', $namespace);
  }

  /**
   * merchantOrderId is "<id_order>-<order reference>" (see the validation controller)
   */
  private function findOrder($merchantOrderId)
  {
    if (!preg_match('/^(\d+)-(.+)$/', $merchantOrderId, $matches)) {
      return null;
    }

    $order = new Order((int) $matches[1]);

    if (
      !Validate::isLoadedObject($order)
      || $order->reference !== $matches[2]
      || $order->module !== 'indodana'
    ) {
      return null;
    }

    return $order;
  }

  private function respond($status, $message, $namespace)
  {
    $response = ['status' => $status, 'message' => $message];
    IndodanaLogger::info(sprintf('%s Response: %s', $namespace, json_encode($response)));

    return $response;
  }
}
