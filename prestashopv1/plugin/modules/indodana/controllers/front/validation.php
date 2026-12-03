<?php

// ignore vscode's phpcs extension missing namespace error
// phpcs:disable PSR1.Classes.ClassDeclaration.MissingNamespace

/**
 * 2007-2020 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    PrestaShop SA <contact@prestashop.com>
 *  @copyright 2007-2020 PrestaShop SA
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */


require_once _PS_MODULE_DIR_ . 'indodana' . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'IndodanaTools.php';

/**
 * Checkout form target: creates the order (awaiting Indodana payment), creates the Indodana
 * transaction and redirects the customer to the Indodana payment page.
 */
class IndodanaValidationModuleFrontController extends ModuleFrontController
{
  // Installment option IDs from Indodana, e.g. "30_days" or "3_months"
  const PAYMENT_TYPE_PATTERN = '/^[A-Za-z0-9_.-]{1,64}$/';

  public function postProcess()
  {
    $namespace = '[PrestashopV1-validateOrder]';
    $cart = $this->context->cart;

    if (!Validate::isLoadedObject($cart)) {
      return $this->showError($this->module->l('Cart is empty', 'validation'));
    }

    $paymentType = Tools::getValue('indodana_selection');

    if (
      $cart->id_customer == 0
      || $cart->id_address_delivery == 0
      || $cart->id_address_invoice == 0
      || !$this->module->active
      || !is_string($paymentType)
      || preg_match(self::PAYMENT_TYPE_PATTERN, $paymentType) !== 1
    ) {
      Tools::redirect('index.php?controller=order&step=1');
    }

    // Check that this payment option is still available in case the
    // customer changed his address just before the end of the checkout process
    $authorized = false;
    foreach (Module::getPaymentModules() as $module) {
      if ($module['name'] == $this->module->name) {
        $authorized = true;
        break;
      }
    }
    if (!$authorized) {
      return $this->showError($this->module->l('This payment method is not available.', 'validation'));
    }

    $customer = new Customer($cart->id_customer);
    if (!Validate::isLoadedObject($customer)) {
      Tools::redirect('index.php?controller=order&step=1');
    }

    // The phone number is optional in PrestaShop, but Indodana requires it
    $invoiceDetails = new Address((int) $cart->id_address_invoice);
    $deliveryDetails = new Address((int) $cart->id_address_delivery);
    if (
      (empty($invoiceDetails->phone) && empty($invoiceDetails->phone_mobile))
      || (empty($deliveryDetails->phone) && empty($deliveryDetails->phone_mobile))
    ) {
      $this->errors[] = $this->module->l('Phone number is required', 'validation');
      $this->redirectWithNotifications('index.php?controller=order&step=1');
    }

    $indodanaTools = new IndodanaTools();

    IndodanaCommon\IndodanaLogger::info(sprintf(
      '%s Request body: %s',
      $namespace,
      json_encode(array_merge($indodanaTools->getBillingAddress($cart), [
        'paymentMethod' => $this->module->name,
        'paymentSelection' => $paymentType,
        'totalAmount' => $indodanaTools->getTotalAmount($cart),
      ]))
    ));

    // Read the amounts before validateOrder() empties the cart
    $checkoutInput = [
      'totalAmount' => $indodanaTools->getTotalAmount($cart),
      'discountAmount' => $indodanaTools->getTotalDiscountAmount($cart),
      'shippingAmount' => $indodanaTools->getTotalShippingAmount($cart),
      'taxAmount' => $indodanaTools->getTotalTaxAmount($cart),
      'products' => $indodanaTools->getProducts($cart),
      'adminFeeAmount' => $indodanaTools->getAdminFeeAmount($cart),
      'additionalFeeAmount' => $indodanaTools->getAdditionalFeeAmount($cart),
      'insuranceFeeAmount' => $indodanaTools->getInsuranceFeeAmount($cart),
    ];

    $this->module->validateOrder(
      (int) $cart->id,
      (int) Configuration::get('INDODANA_DEFAULT_ORDER_PENDING_STATUS'),
      (float) $cart->getOrderTotal(true, Cart::BOTH),
      $this->module->displayName,
      null,
      [],
      (int) $this->context->currency->id,
      false,
      $customer->secure_key
    );

    $order = new Order((int) $this->module->currentOrder);
    if (!Validate::isLoadedObject($order)) {
      return $this->showError($this->module->l('An error occured. Please contact the merchant to have more informations', 'validation'));
    }

    $approveUrl = $this->context->link->getModuleLink($this->module->name, 'approve', [], true);
    $cancelUrl = $this->context->link->getModuleLink(
      $this->module->name,
      'cancel',
      ['id_order' => $order->id, 'key' => $customer->secure_key],
      true
    );
    $backUrl = $this->context->link->getPageLink('order-confirmation', true, null, [
      'id_cart' => (int) $cart->id,
      'id_module' => (int) $this->module->id,
      'id_order' => (int) $order->id,
      'key' => $customer->secure_key,
    ]);

    try {
      $redirectUrl = $indodanaTools->getIndodanaCommon()->checkout(array_merge($checkoutInput, [
        'merchantOrderId' => $order->id . '-' . $order->reference,
        'customerDetails' => $indodanaTools->getCustomerDetails($order),
        'billingAddress' => $indodanaTools->getBillingAddress($order),
        'shippingAddress' => $indodanaTools->getShippingAddress($order),
        'paymentType' => $paymentType,
        'approvedNotificationUrl' => $approveUrl,
        'cancellationRedirectUrl' => $cancelUrl,
        'backToStoreUrl' => $backUrl,
      ]));
    } catch (Exception $e) {
      IndodanaCommon\IndodanaLogger::error(sprintf('%s Order %s: %s', $namespace, $order->id, $e->getMessage()));
      $order->setCurrentState((int) Configuration::get('INDODANA_DEFAULT_ORDER_FAILED_STATUS'));

      return $this->showError($this->module->l('Failed to create the Indodana transaction. Please try again.', 'validation'));
    }

    Tools::redirect($redirectUrl);
  }

  private function showError($message)
  {
    $this->errors[] = $message;
    $this->context->smarty->assign([
      'moduleName' => $this->module->name,
    ]);

    return $this->setTemplate('module:indodana/views/templates/front/error.tpl');
  }
}
