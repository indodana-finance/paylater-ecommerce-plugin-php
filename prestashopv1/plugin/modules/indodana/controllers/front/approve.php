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
require_once _PS_MODULE_DIR_ . 'indodana' . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'IndodanaNotificationHandler.php';

/**
 * approvedNotificationUrl: Indodana POSTs the payment notification here (server to server).
 */
class IndodanaApproveModuleFrontController extends ModuleFrontController
{
  public $ajax = true;

  public function postProcess()
  {
    $namespace = '[PrestashopV1-notify]';

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
      header('Allow: POST', true, 405);
      exit;
    }

    $handler = new IndodanaNotificationHandler(new IndodanaTools());
    $response = $handler->handle($namespace);

    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
  }
}
