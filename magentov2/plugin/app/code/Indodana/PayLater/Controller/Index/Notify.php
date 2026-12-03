<?php

namespace Indodana\PayLater\Controller\Index;

use Indodana\PayLater\Model\NotificationHandler;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Frontend route for Indodana's payment notification. Checkout sends the REST route
 * (Model\Api\Notify) as approvedNotificationUrl; both use NotificationHandler.
 */
class Notify extends \Magento\Framework\App\Action\Action implements HttpPostActionInterface, CsrfAwareActionInterface
{
  public function __construct(
    Context $context,
    private readonly JsonFactory $jsonResultFactory,
    private readonly NotificationHandler $notificationHandler
  ) {
    parent::__construct($context);
  }

  // Server-to-server webhook: there is no form key. NotificationHandler checks the auth token.
  public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
  {
    return null;
  }

  public function validateForCsrf(RequestInterface $request): ?bool
  {
    return true;
  }

  public function execute()
  {
    $response = $this->notificationHandler->handle(
      '[MagentoV2-Indodana\PayLater\Controller\Index\Notify\execute]'
    );

    return $this->jsonResultFactory->create()->setData($response);
  }
}
