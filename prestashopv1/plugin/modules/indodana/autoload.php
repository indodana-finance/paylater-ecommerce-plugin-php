<?php

require_once __DIR__ . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

if (!defined('INDODANA_PLUGIN_ROOT_DIR')) {
  define('INDODANA_PLUGIN_ROOT_DIR', __DIR__ . DIRECTORY_SEPARATOR);
}

// Required for IndodanaLogger. The logs go to PrestaShop's var/logs, which is not served over
// HTTP, instead of the module folder: they contain request headers and configuration.
if (!defined('INDODANA_LOG_DIR')) {
  $indodanaLogDir = _PS_ROOT_DIR_ . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'logs'
    . DIRECTORY_SEPARATOR . 'indodana' . DIRECTORY_SEPARATOR;

  if (!is_dir($indodanaLogDir)) {
    @mkdir($indodanaLogDir, 0755, true);
  }

  define('INDODANA_LOG_DIR', $indodanaLogDir);
}
