<?php
/**
 * Seeds the local dev shop. Run by `make woocommercev11-seed` through `wp eval-file`.
 * Safe to re-run: everything is created only when missing, and settings are set to the same values.
 *
 * Makes the shop sell in IDR to Indonesia, adds a test product, a flat-rate shipping method and
 * Indodana PayLater configured for the sandbox. INDODANA_API_KEY / INDODANA_API_SECRET (environment)
 * are stored when both are set.
 */

// Currency and location
update_option('woocommerce_currency', 'IDR');
update_option('woocommerce_default_country', 'ID:JK');
update_option('woocommerce_allowed_countries', 'specific');
update_option('woocommerce_specific_allowed_countries', ['ID']);
update_option('woocommerce_calc_taxes', 'no');
update_option('woocommerce_price_num_decimals', 0);
update_option('woocommerce_onboarding_profile', ['skipped' => true]);

// Test product in the range Indodana accepts
$product_id = wc_get_product_id_by_sku('indodana-test-product');
if (!$product_id) {
  $product = new WC_Product_Simple();
  $product->set_name('Indodana Test Product');
  $product->set_slug('indodana-test-product');
  $product->set_sku('indodana-test-product');
  $product->set_status('publish');
  $product->set_catalog_visibility('visible');
  $product->set_virtual(false);
  $product->set_manage_stock(false);
  $product->set_stock_status('instock');
  $product->set_regular_price('1500000');
  $product->save();
  echo "Created product {$product->get_id()}\n";
}

// Flat-rate shipping (IDR 10,000) for Indonesia
$zones = WC_Shipping_Zones::get_zones();
$zone = $zones ? new WC_Shipping_Zone(array_values($zones)[0]['id']) : new WC_Shipping_Zone();
if (!$zones) {
  $zone->set_zone_name('Indonesia');
  $zone->add_location('ID', 'country');
  $zone->save();
}
$has_flat_rate = false;
foreach ($zone->get_shipping_methods() as $method) {
  if ($method->id === 'flat_rate') {
    $has_flat_rate = true;
  }
}
if (!$has_flat_rate) {
  $instance_id = $zone->add_shipping_method('flat_rate');
  update_option("woocommerce_flat_rate_{$instance_id}_settings", [
    'title' => 'Flat rate', 'tax_status' => 'none', 'cost' => '10000',
  ]);
}

// Indodana PayLater
$settings = get_option('woocommerce_indodana_settings', []);
$settings = array_merge($settings, [
  'enabled'                      => 'yes',
  'environment'                  => 'SANDBOX',
  'store_name'                   => 'Indodana Dev Shop',
  'store_url'                    => get_option('home'),
  'store_email'                  => 'dev@example.com',
  'store_phone'                  => '081234567890',
  'store_country_code'           => 'IDN',
  'store_city'                   => 'Jakarta',
  'store_address'                => 'Jl. Dev No. 1',
  'store_postal_code'            => '12345',
  'default_order_pending_status' => 'wc-pending',
  'default_order_success_status' => 'wc-processing',
  'default_order_failed_status'  => 'wc-failed',
]);

$api_key = getenv('INDODANA_API_KEY');
$api_secret = getenv('INDODANA_API_SECRET');
if ($api_key && $api_secret) {
  $settings['api_key'] = $api_key;
  $settings['api_secret'] = $api_secret;
  echo "Indodana sandbox API key and secret saved\n";
} elseif (empty($settings['api_key'])) {
  echo "Note: no Indodana sandbox API key set. Pass INDODANA_API_KEY and INDODANA_API_SECRET, or set them in the admin.\n";
}

update_option('woocommerce_indodana_settings', $settings);
