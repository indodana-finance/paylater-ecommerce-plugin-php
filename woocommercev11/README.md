# Indodana PayLater plugin for WooCommerce 11 (PHP 8.3+)

| Requirement | Version |
|-------------|---------|
| WordPress   | 7.0+ (what WooCommerce 11.2 requires) |
| WooCommerce | 11.2+ |
| PHP         | 8.3, 8.4, 8.5 |

The plugin needs PHP 8.3+ (indodana-paylater-sdk 3). Shops on older WooCommerce or PHP versions must use
the plugin for their version (WoocommerceV3, V4 or V5) from
https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases

The store currency must be IDR and the store country Indonesia.

## Table of Contents

- [Plugin Installation](#plugin-installation)
- [Local Development](#local-development)
- [Releasing](#releasing)
- [How the Plugin Works](#how-the-plugin-works)

---

## Plugin Installation

1. Download the WoocommerceV11 release asset `woocommerce_v11-<version>.zip` (for example
   `woocommerce_v11-2_0_0.zip`) from https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases.
   The zip contains the `indodana-payment/` plugin folder.
2. In WordPress, go to **Plugins > Add New Plugin > Upload Plugin** and upload the zip, then activate it.
3. Go to **WooCommerce > Settings > Payments > Indodana PayLater** and fill in:
   - Environment (`SANDBOX` for testing), and the API key and secret for that environment from Indodana
   - Store name, URL, email, phone, country code, city, address and postal code
   - Order statuses: pending, success and failed
4. Make sure the shop is served over https: Indodana only accepts https notification and redirect URLs.

The plugin works with both the classic checkout and the Cart & Checkout blocks, and declares
compatibility with High-Performance Order Storage (HPOS).

The plugin writes its logs to `wp-content/uploads/indodana-logs/` (`info.log`, `warning.log`,
`error.log`). The folder is guarded against direct access (`.htaccess` for Apache; on Nginx, deny access
to this folder in the server configuration).

## Local Development

Requirements: PHP 8.3+, Composer, `rsync` and Docker (Docker Desktop on macOS).

The shop runs in Docker (`woocommercev11/dev`): the official WordPress 7.0 image (Apache, PHP 8.3),
MariaDB, WP-CLI and WooCommerce 11.2.0. WordPress files are in `woocommercev11/upload` (git-ignored).

1. Install the shop (first time only, takes a few minutes)

   ```shell
   make woocommercev11-shop-install
   ```

   This installs WordPress and WooCommerce, then builds and activates the plugin and configures it for the
   sandbox: IDR currency, Indonesia as the only country, a test product (IDR 1,500,000), IDR 10,000
   flat-rate shipping and the Indodana PayLater settings.
   The admin password is random and saved in `woocommercev11/dev/.state/dev-admin-password.txt`
   (login: `admin`).

2. Set the Indodana sandbox keys (once; they are stored in the shop)

   ```shell
   make woocommercev11-seed INDODANA_API_KEY=... INDODANA_API_SECRET=...
   ```

3. After changing the plugin, deploy it again

   ```shell
   make woocommercev11-serve
   ```

Other commands:

```shell
make woocommercev11-urls                       # print the shop and admin URLs
make woocommercev11-log-tail                   # follow the plugin's info.log
make woocommercev11-wp CMD="plugin list"       # run any WP-CLI command
make woocommercev11-stop                       # stop the containers (also stops the public tunnel)
```

To start over: `make woocommercev11-stop`, then
`docker compose -f woocommercev11/dev/docker-compose.yml down -v` (deletes the database), and delete
`woocommercev11/upload`.

To install another WooCommerce version, set `WC_VERSION` (and `WP_IMAGE_TAG` if that version needs another
WordPress) before the first `make woocommercev11-shop-install`.

### Public HTTPS URL

Indodana only accepts https URLs for the notification, cancel and back-to-store URLs, and it must be
able to reach the notification URL. So the shop is served through a Cloudflare quick tunnel (the
`tunnel` container, no Cloudflare account needed):

- The URL is a random `https://<words>.trycloudflare.com/`. It is printed by serve, saved in
  `woocommercev11/dev/.state/dev-base-url.txt`, and shown again with `make woocommercev11-urls`.
- Every make target that starts the shop points WordPress at the current tunnel URL. The URL changes
  only when the tunnel container restarts (`make woocommercev11-stop`, Docker restart).
- **Warning:** while the tunnel runs, anyone with the URL can reach the shop AND its admin
  (`/wp-admin`). Use only test data, never reuse real credentials or API keys from production, keep
  the random admin password, and run `make woocommercev11-stop` as soon as you are done. The database is
  published on 127.0.0.1 only, not through the tunnel.

`http://localhost:6211` still reaches the web server directly, but WordPress redirects it to the
tunnel URL.

## Releasing

Releases are built by GitHub Actions (`.github/workflows/release.yml`) when a tag named
`WoocommerceV11-<version>` is pushed. CI (`.github/workflows/ci.yml`, job `woocommercev11-build`) builds
and lints the plugin on PHP 8.3, 8.4 and 8.5 for every push and pull request.

1. Pick the version (semantic versioning) and set it in `Version:` of
   `plugin/wp-content/plugins/indodana-payment/indodana-payment.php`.
2. Check the build locally (optional; CI does the same)

   ```shell
   make woocommercev11-install-dependencies
   WOOCOMMERCEV11_VERSION=2.0.0 make woocommercev11-build
   ```

   The plugin is built in `.build/woocommercev11/plugin/wp-content/plugins/indodana-payment`. The build
   fails if `WOOCOMMERCEV11_VERSION` does not match the plugin version. Then test a checkout in the local
   shop.
3. Merge the change into master and wait for CI to pass.
4. Tag the merge commit on master and push the tag

   ```shell
   git checkout master && git pull
   git tag WoocommerceV11-2.0.0
   git push origin WoocommerceV11-2.0.0
   ```

5. The Release workflow creates a GitHub release for the tag with the asset
   `woocommerce_v11-2_0_0.zip` (`indodana-payment/` at the zip root, ready to upload in WordPress).
   The release has no notes; edit it on GitHub to add the changes and requirements.

## How the Plugin Works

- `indodana-payment.php`: plugin entry point. Registers the gateway, declares HPOS and Cart & Checkout
  blocks compatibility and registers the blocks payment method.
- `indodana-payment-gateway.php`: `WC_Indodana_Gateway`, the payment gateway: admin settings, installment
  options, the checkout request to Indodana and the callbacks below.
- `includes/class-wc-indodana-blocks.php` and `assets/js/indodana-blocks.js`: the payment method for the
  Cart & Checkout blocks.
- `library/Indodana/Payment/autoload.php`: loads the bundled Composer `vendor/` and sets up the log directory.

### Checkout

On the checkout page, we call the Indodana API to fetch the installment options for the cart and show them
as a radio form. When the customer places the order, the selected option is checked against the options we
offer for the cart, the order is sent to Indodana, and the customer is redirected to the Indodana payment
page. If the Indodana call fails, the customer sees the error and stays on the checkout.

### Handling callbacks from Indodana

All callbacks use the `wc-api=WC_Indodana_Gateway` endpoint. Any HTTP method other than GET and POST gets 405.

- **Payment notification** (POST, `approvedNotificationUrl`): checks the request's authorization token, then
  finds the order from `merchantOrderId` (the order id; Indodana orders only). An order still in the pending
  status is paid and moved to the success status. A repeated notification for a paid order answers OK without
  changing it, and an order that is not pending (for example cancelled) is rejected. One JSON response:

  ```
  {
    "status":"OK",
    "message":"OK"
  }
  ```

- **Cancel** (GET, `method=cancel`): fails an unpaid order (pending or on-hold) and redirects to the cancel
  page. Needs the order's `key`, so only the customer's own link works.
- **Back to store** (GET, `method=complete`): redirects to the order received page. Needs the order's `key`.
