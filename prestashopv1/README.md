# Indodana PayLater module for PrestaShop 9 (PHP 8.3+)

| PrestaShop | Supported PHP |
|------------|---------------|
| 9.0        | 8.3, 8.4 |
| 9.1, 9.2   | 8.3, 8.4, 8.5 |

The module needs PHP 8.3+ (indodana-paylater-sdk 3). PrestaShop 8 and older cannot run on PHP 8.3, so
PrestaShop 1.6, 1.7 and 8 shops must use the previous release (PrestashopV1-1.0.0) from
https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases

The shop's default country must be Indonesia and the store currency IDR.

## Table of Contents

- [Upgrading from PrestashopV1-1.0.0](#upgrading-from-prestashopv1-100)
- [Module Installation](#module-installation)
- [Local Development](#local-development)
- [Releasing](#releasing)
- [Concepts](#concepts)
- [How the Module Works](#how-the-module-works)

---

## Upgrading from PrestashopV1-1.0.0

This is a breaking change, released as 2.0.0:

- Requires PrestaShop 9.0+ and PHP 8.3+, and indodana-paylater-sdk ^3.0. Upgrade PrestaShop first.
- PrestaShop 1.6 support (`displayPayment` hook and the `redirect` page) is removed. The upgrade
  script (`upgrade/upgrade-2.0.0.php`) unregisters the old hooks.
- Logs move from `modules/indodana/log/` (reachable over HTTP) to `var/logs/indodana/`. Delete the
  old `modules/indodana/log/` folder if it is still there.
- The cancel URL now carries the customer's secure key. A customer who cancels an order created
  before the upgrade must be logged in for the order to be marked as failed.
- Sentry error reporting is removed.

To upgrade, upload the new zip in the back office (see below). PrestaShop runs the upgrade script.

## Module Installation

1. Download the PrestashopV1 release asset `prestashop_v1-<version>.zip` (for example
   `prestashop_v1-2_0_0.zip`) from https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases.
   The zip contains the `indodana/` module folder.
2. In the back office, go to **Modules > Module Manager > Upload a module** and upload the zip.
   Or extract it into `<prestashop_root>/modules/` and run
   `php bin/console prestashop:module install indodana`.
3. Click **Configure** on Indodana PayLater and fill in:
   - Environment (`SANDBOX` for testing), and the API key and secret for that environment from Indodana
   - Store name, URL, email, phone, city, address and postal code
   - Order statuses: pending (default "Awaiting for Indodana payment", created by the module),
     success (default "Payment accepted") and failed (default "Canceled")
4. Make sure the shop is served over https: Indodana only accepts https notification and redirect URLs.

The module writes its logs to `<prestashop_root>/var/logs/indodana/` (`info.log`, `warning.log`,
`error.log`).

## Local Development

Requirements: PHP 8.3+, Composer and Docker (Docker Desktop on macOS).

The shop runs in Docker (`prestashopv1/dev`): the official PrestaShop 9.2.1 image (Apache, PHP 8.3)
and MariaDB. PrestaShop files are in `prestashopv1/upload` (git-ignored).

1. Install the shop (first time only, takes a few minutes)

   ```shell
   make prestashopv1-shop-install
   ```

   This installs PrestaShop with demo products, Indonesia as the country and IDR as the currency,
   then builds and installs the module and configures it for the sandbox.
   The admin password is random and saved in `prestashopv1/dev/.state/dev-admin-password.txt`
   (login: `admin@example.com`).

2. Set the Indodana sandbox keys (once; they are stored in the shop)

   ```shell
   make prestashopv1-seed INDODANA_API_KEY=... INDODANA_API_SECRET=...
   ```

3. After changing the module, deploy it again (runs the module's upgrade scripts when the version changed)

   ```shell
   make prestashopv1-serve
   ```

Other commands:

```shell
make prestashopv1-urls                         # print the shop and admin URLs
make prestashopv1-log-tail                     # follow the module's info.log
make prestashopv1-console CMD="prestashop:module:list"
make prestashopv1-stop                         # stop the containers (also stops the public tunnel)
```

To start over: `make prestashopv1-stop`, then
`docker compose -f prestashopv1/dev/docker-compose.yml down -v` (deletes the database), and delete
`prestashopv1/upload`.

### Public HTTPS URL

Indodana only accepts https URLs for the notification, cancel and back-to-store URLs, and it must be
able to reach the notification URL. So the shop is served through a Cloudflare quick tunnel (the
`tunnel` container, no Cloudflare account needed):

- The URL is a random `https://<words>.trycloudflare.com/`. It is printed by serve, saved in
  `prestashopv1/dev/.state/dev-base-url.txt`, and shown again with `make prestashopv1-urls`.
- Every make target that starts the shop points PrestaShop at the current tunnel URL. The URL changes
  only when the tunnel container restarts (`make prestashopv1-stop`, Docker restart).
- **Warning:** while the tunnel runs, anyone with the URL can reach the shop AND its back office
  (`/admin-dev`). Use only test data, never reuse real credentials or API keys from production, keep
  the random admin password, and run `make prestashopv1-stop` as soon as you are done. The database is
  published on 127.0.0.1 only, not through the tunnel.

`http://localhost:6401` still reaches the web server directly, but PrestaShop redirects it to the
tunnel URL.

## Releasing

Releases are built by GitHub Actions (`.github/workflows/release.yml`) when a tag named
`PrestashopV1-<version>` is pushed. CI (`.github/workflows/ci.yml`, job `prestashopv1-build`) builds
and lints the module on PHP 8.3, 8.4 and 8.5 for every push and pull request.

1. Pick the version (semantic versioning). Previous release: PrestashopV1-1.0.0. The PHP 8.3 /
   SDK 3 / PrestaShop 9 requirement change is breaking, so it is released as 2.0.0.
2. Set the version in both `plugin/modules/indodana/indodana.php` (`$this->version`) and
   `plugin/modules/indodana/config.xml` (`<version>`). If the release needs a data change, add
   `upgrade/upgrade-<version>.php`.
3. Check the build locally (optional; CI does the same)

   ```shell
   make prestashopv1-install-dependencies
   PRESTASHOPV1_VERSION=2.0.0 make prestashopv1-build
   ```

   The module is built in `.build/prestashopv1/plugin/modules/indodana`. The build fails if
   `PRESTASHOPV1_VERSION` does not match the module version. Then test a checkout in the local shop.
4. Merge the change into master and wait for CI to pass.
5. Tag the merge commit on master and push the tag

   ```shell
   git checkout master && git pull
   git tag PrestashopV1-2.0.0
   git push origin PrestashopV1-2.0.0
   ```

6. The Release workflow creates a GitHub release for the tag with the asset
   `prestashop_v1-2_0_0.zip` (`indodana/` at the zip root, ready to upload in the back office).
   The release has no notes; edit it on GitHub to add the changes and requirements
   (PrestaShop 9.0+, PHP 8.3+).

If the workflow fails, fix the problem, delete the tag (`git push --delete origin PrestashopV1-2.0.0`
and `git tag -d PrestashopV1-2.0.0`) and push it again.

---

## Concepts

A PrestaShop plugin (called a **module** in PrestaShop) consists of a main PHP file with as many
other PHP files as needed, the template (.tpl) files and assets (images, JavaScript, CSS, etc.) to
display the module's interface to the customer (front office) or to the merchant (back office).

For more information, see the [PrestaShop developer documentation](https://devdocs.prestashop-project.org/9/modules/).

### Module Structure

```
📦indodana
 ┣ 📂controllers/front   approve.php (payment notification), cancel.php, validation.php (checkout)
 ┣ 📂tools               IndodanaTools.php (order data for the Indodana API),
 ┃                       IndodanaNotificationHandler.php (payment notification)
 ┣ 📂translations
 ┣ 📂upgrade             upgrade-<version>.php scripts, run by PrestaShop when the module is upgraded
 ┣ 📂vendor              composer dependencies (added by the build)
 ┣ 📂views/templates     admin/ (configuration page), front/ (error page), hook/ (payment form)
 ┣ 📜autoload.php        composer autoload and the constants Indodana's common code needs
 ┣ 📜config.xml          module metadata cache; keep <version> equal to $this->version
 ┣ 📜indodana.php        main module class
 ┗ 📜logo.png
```

The main PHP file must have the same name as the module's folder: `modules/indodana/indodana.php`.

### Hooks

Hooks associate the module's code with PrestaShop events. The module uses one hook:

- `hookPaymentOptions()`: shows Indodana PayLater with its installment options at checkout.

### Template engine: Smarty

PrestaShop uses [Smarty](https://www.smarty.net/) for front office templates. Variables assigned to
Smarty are available in the template, for example:

```php
$this->smarty->assign([
  'moduleName' => 'indodana'
]);
```

is used as `{$moduleName}`. Escape output in templates (`{$value|escape:'htmlall':'UTF-8'}`).

---

## How the Module Works

### Back Office

The configuration page asks for the Indodana API key and secret, sandbox or production mode, store
details and the order statuses to use.

### Front Office

1. At checkout, `hookPaymentOptions()` calls the Indodana API for the installment options of the
   cart and shows them as radio buttons. Indodana PayLater is disabled when the total is below
   IDR 10,000 or above IDR 25,000,000, and hidden when the API call fails.
2. When the customer places the order, the `validation` controller creates the order with the pending
   status, creates the Indodana transaction (merchant order ID `<id_order>-<order reference>`) and
   redirects the customer to the Indodana payment page.
3. After paying, the customer returns to the order confirmation page. If they cancel, Indodana sends
   them to the `cancel` controller, which marks the order as failed (only an unpaid Indodana order of
   that customer) and opens the order history.

### Handling payment notification from Indodana

Indodana POSTs a notification to the `approve` controller once the customer has paid. The module
checks the request's authorization token, finds the order by merchant order ID and, if the order is
still pending, sets the success status (default "Payment accepted"). A repeated notification for a
paid order is answered with OK without changing the order. Response:

```json
{
  "status": "OK",
  "message": "OK"
}
```

Rejected requests get `"status": "REJECTED"` with the reason in `message`.
