<?php
/**
 * Copyright © 2016 Magento. All rights reserved.
 * See COPYING.txt for license details.
 */

// Zip install (app/code): the module ships its own dependencies in vendor/.
// Composer install: dependencies come from the shop's autoloader and there is no vendor/ here.
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// Register the module into magento system
\Magento\Framework\Component\ComponentRegistrar::register(
    \Magento\Framework\Component\ComponentRegistrar::MODULE,
    'Indodana_PayLater',
    __DIR__
);
