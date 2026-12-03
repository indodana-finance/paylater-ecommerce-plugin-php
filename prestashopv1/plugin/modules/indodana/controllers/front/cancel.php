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
 * cancellationRedirectUrl: Indodana sends the customer's browser here (GET) when they cancel or
 * fail the payment. Marks the order as failed, but only when the request proves it belongs to
 * the order's customer (secure key or logged-in owner) and the order is still awaiting an
 * Indodana payment, so a forged or cross-site request cannot fail someone else's or a paid order.
 */
class IndodanaCancelModuleFrontController extends ModuleFrontController
{
  public function postProcess()
  {
    $namespace = '[PrestashopV1-cancel]';
    $order = new Order((int) Tools::getValue('id_order'));

    if (!Validate::isLoadedObject($order)) {
      IndodanaCommon\IndodanaLogger::warning(sprintf('%s Order not found: %s', $namespace, (int) Tools::getValue('id_order')));
    } elseif (!$this->isOwner($order)) {
      IndodanaCommon\IndodanaLogger::warning(sprintf('%s Order %s: secure key or customer does not match', $namespace, $order->id));
    } elseif (!$this->isCancellable($order)) {
      IndodanaCommon\IndodanaLogger::warning(sprintf(
        '%s Order %s not changed (state: %s)',
        $namespace,
        $order->id,
        $order->getCurrentState()
      ));
    } else {
      $order->setCurrentState((int) Configuration::get('INDODANA_DEFAULT_ORDER_FAILED_STATUS'));
    }

    Tools::redirect('index.php?controller=history');
  }

  private function isOwner(Order $order)
  {
    $key = (string) Tools::getValue('key');
    if ($key !== '' && hash_equals((string) $order->secure_key, $key)) {
      return true;
    }

    $customer = $this->context->customer;

    return $customer
      && $customer->isLogged(true)
      && (int) $customer->id === (int) $order->id_customer;
  }

  private function isCancellable(Order $order)
  {
    return $order->module === $this->module->name
      && !$order->hasBeenPaid()
      && (int) $order->getCurrentState() === (int) Configuration::get('INDODANA_DEFAULT_ORDER_PENDING_STATUS');
  }
}
