<?php

namespace Indodana\PayLater\Model\Api;

use Indodana\PayLater\Model\NotificationHandler;

/**
 * REST route POST /V1/indodanapayment/notify, the approvedNotificationUrl sent at checkout.
 */
class Notify implements \Indodana\PayLater\Api\NotifyInterface
{
  public function __construct(
    private readonly NotificationHandler $notificationHandler
  ) {
  }

  /**
   * Prints the JSON response and ends the request.
   *
   * Magento's Web API would serialize a returned string as a JSON string literal, and
   * Indodana expects a JSON object, so the response is written directly.
   *
   * @return string
   */
  public function Approve()
  {
    $response = $this->notificationHandler->handle(
      '[MagentoV2-Indodana\PayLater\Model\Api\Notify\Approve]'
    );

    header('Content-type: application/json');
    echo json_encode($response);
    exit;
  }
}
