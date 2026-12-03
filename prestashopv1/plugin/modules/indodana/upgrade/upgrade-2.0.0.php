<?php

if (!defined('_PS_VERSION_')) {
  exit;
}

/**
 * 2.0.0 supports PrestaShop 9 only. Remove the PrestaShop 1.6 hooks that 1.0.0 registered.
 *
 * @param Indodana $module
 *
 * @return bool
 */
function upgrade_module_2_0_0($module)
{
  foreach (['payment', 'paymentReturn', 'displayPayment', 'displayPaymentReturn'] as $hook) {
    if ($module->isRegisteredInHook($hook)) {
      $module->unregisterHook($hook);
    }
  }

  return $module->isRegisteredInHook('paymentOptions') || $module->registerHook('paymentOptions');
}
