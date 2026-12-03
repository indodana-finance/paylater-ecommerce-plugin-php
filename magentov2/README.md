# Indodana PayLater payment module for Magento 2.4.7+ (PHP 8.3+)

| Magento | Supported PHP |
|---------|---------------|
| 2.4.7   | 8.3 (8.2 is not supported) |
| 2.4.8   | 8.3, 8.4 |
| 2.4.9   | 8.5 |
| 2.4.10  | 8.5 (based on 2.4.10-alpha, may change before GA) |

Magento 2.4.6 or older, or Magento 2.4.7 on PHP 8.2, must use the previous MagentoV2 release
(MagentoV2-1.0.2) from https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases

Upgrading from MagentoV2-1.0.2 (breaking change, released as 2.0.0):
- Requires Magento 2.4.7+ and PHP 8.3+, and indodana-paylater-sdk ^3.0.
- Controller files are renamed to PSR-4 class names (cancel.php -> Cancel.php, notify.php ->
  Notify.php, paymentoptions.php -> Paymentoptions.php, redirectto.php -> Redirectto.php) and
  the module's autoload.php is removed. Delete the old app/code/Indodana/PayLater folder before
  copying the new one, or the old lowercase files stay behind.
- Sentry error reporting is removed.
- The store URL setting must be a domain name such as shop.example.com, without http:// or
  https://.

Contents
- Magento Installation: set up a Magento shop (skip if you already have one)
- Plugin Installation (zip): copy the module into app/code
- Plugin Installation (Composer): install the module as a Composer package
- Local Development: run a dev shop with the plugin in Docker
- Releasing: publish a new plugin version


# Magento Installation
    1. Set up the database: create a user and a database for Magento
        ```sql
        mysql> CREATE DATABASE magento;
        mysql> CREATE USER 'magento' IDENTIFIED BY 'magento';
        mysql> GRANT ALL PRIVILEGES ON magento.* TO 'magento';
        ```
    2. Download Magento Open Source with Composer (needs Adobe Commerce Marketplace access keys)
        composer create-project --repository-url=https://repo.magento.com/ magento/project-community-edition=2.4.8 <magento_root>
    3. Set file system permissions (see the Adobe guide below)
    4. Install Magento with bin/magento setup:install; step by step guide:
        https://experienceleague.adobe.com/en/docs/commerce-operations/installation-guide/overview


# Magento Structure
    Magento Root -
                 |-app
                 |  |-code
                 |      |-Indodana
                 |          |-PayLater      => plugin code (zip install), including its own vendor/ folder
                 |-vendor
                 |  |-indodana
                 |      |-indodana-paylater-magento2  => plugin code (Composer install)
                 |-var
                    |-log
                        |-Indodana          => info.log, warning.log, error.log

    Use one installation method only. Installing both registers Indodana_PayLater twice and
    Magento stops with "Module 'Indodana_PayLater' ... has been already defined".


# Plugin Installation (zip)
    1. Download the MagentoV2 release asset magento_v2-<version>.zip (for example magento_v2-2_0_0.zip)
        https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases
    2. Extract it. The zip contains a plugin/ folder
    3. Copy plugin/app/ into <magento_root>/app/
        cp -R plugin/app/. <magento_root>/app/
        Check that <magento_root>/app/code/Indodana/PayLater/vendor/autoload.php exists
    4. Set folder access permissions
        cd <magento_root>
        find var generated vendor pub/static pub/media app/etc -type f -exec chmod u+w {} +
        find var generated vendor pub/static pub/media app/etc -type d -exec chmod u+w {} +
        chmod u+x bin/magento
    5. Run the commands below as the Magento file system owner (not root),
       otherwise the generated files end up owned by root
        bin/magento module:enable Indodana_PayLater
        bin/magento setup:upgrade
    6. In production mode only (skip in developer mode)
        bin/magento setup:di:compile
        bin/magento setup:static-content:deploy -f
    7. bin/magento cache:flush
    8. Make sure the web server user (apache/nginx/php-fpm) can write to var/, generated/ and pub/static/,
       for example:
        sudo chown -R <magento_owner>:www-data <magento_root>
    9. Set the store currency to IDR
        Stores > Configuration > General > Currency Setup (base, default display and allowed currency)
    10. Configure the plugin
        Stores > Configuration > Sales > Payment Methods > Indodana Paylater

    To upgrade: delete <magento_root>/app/code/Indodana/PayLater, then repeat steps 1-7 with the
    new release.


# Plugin Installation (Composer)
    Each release also has a Composer package, indodana-paylater-magento2-<version>.zip
    (package name indodana/indodana-paylater-magento2). It is not on Packagist, so install it from
    the downloaded zip through a Composer "artifact" repository. Its only dependency,
    indodana/indodana-paylater-sdk ^3.0, comes from Packagist; the IndodanaCommon code is bundled.

    1. Download indodana-paylater-magento2-<version>.zip from
        https://github.com/indodana-finance/paylater-ecommerce-plugin-php/releases
       and put it in a folder inside the Magento project, for example <magento_root>/packages/
       (commit this folder if the project is in git, so every environment can install it)
    2. Register the folder and install the package (as the Magento file system owner)
        cd <magento_root>
        composer config repositories.indodana artifact ./packages
        composer require indodana/indodana-paylater-magento2:<version>
    3. Enable the module and continue with steps 5-10 of "Plugin Installation (zip)"
        bin/magento module:enable Indodana_PayLater
        bin/magento setup:upgrade

    To upgrade: add the new zip to packages/ and run
        composer require indodana/indodana-paylater-magento2:<new version>
        bin/magento setup:upgrade
    Switching from a zip install: delete app/code/Indodana/PayLater first.


# Local Development
    Requirements: PHP 8.3+, Composer and Docker (Docker Desktop on macOS).
    Magento, MariaDB and OpenSearch run in Docker (magentov2/dev), so the host PHP does not need
    Magento's extensions (intl, etc.); the host PHP and Composer only install the plugin's own
    dependencies. Magento is downloaded from the Mage-OS mirror (https://mirror.mage-os.org), so
    no Adobe Marketplace keys are needed.

    1. Install a local shop (one time, takes several minutes)
        make magentov2-magento-install
       This installs Magento 2.4.8-p5 into magentov2/upload/ (git-ignored) in developer mode,
       with IDR currency, realtime indexers (no cron needed) and admin 2FA turned off, then deploys
       and enables the plugin (zip layout in app/code) and adds a test product (see step 2).
       The admin user gets a random password, saved in magentov2/upload/var/dev-admin-password.txt.
       Run make magentov2-admin-password to replace it with a new random one.
       Options, set as environment variables:
         MAGENTO_VERSION=2.4.7-p8 MARIADB_VERSION=10.6   for Magento 2.4.7
         ADMIN_USER / ADMIN_PASSWORD / ADMIN_EMAIL       admin login
       Re-running is safe: finished steps are skipped.
    2. Start the shop and deploy your latest plugin code
        make magentov2-serve
       This prints the shop's public URL (see "Public HTTPS URL" below); use that URL, not
       localhost, because Magento redirects every request to its base URL.
       Every serve also makes sure the shop is ready for a checkout test (make magentov2-seed):
         - category "Indodana Test" with "Indodana Test Product" (simple product, IDR 500,000,
           1000 in stock): <public URL>/indodana-test-product.html
         - flat-rate shipping of IDR 10,000 per item
         - Indodana PayLater enabled in SANDBOX mode
       Indodana installment options need sandbox API keys. Store them once with
        make magentov2-seed INDODANA_API_KEY=<key> INDODANA_API_SECRET=<secret>
       or in the admin (Stores > Configuration > Sales > Payment Methods > Indodana Paylater).
    3. Test a checkout: open the test product, add it to the cart, check out as a guest, choose
       Indodana PayLater and an installment option, and Place Order. You are redirected to the
       Indodana sandbox payment page. After the payment, Indodana calls the shop's notification
       URL and the order moves out of pending_payment.
    4. After code changes
        make magentov2-deploy    (builds, copies the plugin into the shop, flushes cache)
        make magentov2-magento CMD="setup:upgrade"     (also needed after module.xml/db_schema changes)
    5. Follow the plugin log
        make magentov2-log-tail
    6. Stop the containers (also stops the public tunnel)
        make magentov2-stop

    Other targets
        make magentov2-magento CMD="<bin/magento command>"   run any bin/magento command
        make magentov2-urls                                  print the shop URLs
        make magentov2-build                                 build only, see "Releasing"

    To start over: make magentov2-stop, then
        docker compose -f magentov2/dev/docker-compose.yml down -v   (deletes the database)
    and delete magentov2/upload.

    Public HTTPS URL
    Indodana only accepts https URLs for the notification, cancel and back-to-store URLs, and it
    must be able to reach the notification URL. So the shop is served through a Cloudflare quick
    tunnel (the "tunnel" container, no Cloudflare account needed):
      - The URL is a random https://<words>.trycloudflare.com/. It is printed by serve, saved in
        magentov2/upload/var/dev-base-url.txt, and shown again with make magentov2-urls.
      - Every make target that starts the shop sets Magento's base URL to the current tunnel URL.
        The URL changes only when the tunnel container restarts (make magentov2-stop, Docker
        restart).
      - WARNING: while the tunnel runs, anyone with the URL can reach the shop AND its admin panel
        (/admin, with two-factor authentication disabled). Use only test data, never reuse real
        credentials or API keys from production, keep the random admin password, and run
        make magentov2-stop as soon as you are done. The database is published on 127.0.0.1 only,
        not through the tunnel.
    http://localhost:6302 still reaches the PHP server directly, but Magento redirects it to
    the tunnel URL.


# Releasing
    Releases are built by GitHub Actions (.github/workflows/release.yml) when a tag named
    MagentoV2-<version> is pushed. CI (.github/workflows/ci.yml, job magentov2-build) builds and
    lints the plugin on PHP 8.3, 8.4 and 8.5 for every push and pull request.

    1. Pick the version (semantic versioning). Previous release: MagentoV2-1.0.2. The PHP 8.3 /
       SDK 3 / Magento 2.4.7+ requirement change is breaking, so it is released as 2.0.0.
    2. Check the build locally (optional; CI does the same)
        make magentov2-install-dependencies
        MAGENTOV2_VERSION=2.0.0 make magentov2-build
       Output:
         .build/magentov2/plugin     contents of the zip install asset
         .build/magentov2/composer   contents of the Composer package asset (composer.json at root)
       Then test a checkout in the local shop (see "Local Development").
    3. Merge the change into master and wait for CI to pass.
    4. Tag the merge commit on master and push the tag
        git checkout master && git pull
        git tag MagentoV2-2.0.0
        git push origin MagentoV2-2.0.0
    5. The Release workflow creates a GitHub release for the tag with two assets:
         magento_v2-2_0_0.zip                       zip install
         indodana-paylater-magento2-2.0.0.zip       Composer install
       The release has no notes; edit it on GitHub to add the changes and requirements
       (Magento 2.4.7+, PHP 8.3+).
    If the workflow fails, fix the problem, delete the tag (git push --delete origin MagentoV2-2.0.0
    and git tag -d MagentoV2-2.0.0) and push it again.


# Plugin Structure
    |-code
        |-Indodana
            |-PayLater
                |-Api
                |-Block
                |-Controller
                |-etc
                |-Gateway
                |-Helper
                |-i18n
                |-Model
                |-Observer
                |-view
for detail guidelines can see [magento-module-file-structure](https://developer.adobe.com/commerce/php/development/build/component-file-structure/)



# Plugin workflow 
![alt Plugin workflow](docs/flow.PNG)


    |-Controller\Index
        |-Paymentoptions.php    => to handle get installment options
        |-Redirectto.php        => to handle checkout process to indodana payment
        |-Cancel.php            => to handle cancel process of cart
        |-Notify.php            => to handle notification callback from indodana

    |-Api
        |-NotifyInterface.php   => Api Interface to handle notification result from indodana
    |-Model
        |-Api
            |-Notify.php        => Implemtation of Notify Interface to handle notification result from indodana
    |-view\frontend\web\template\payment
        |-form.html             => html view of installment options



more Information check [payment-gateway-intro](https://developer.adobe.com/commerce/php/development/payments-integrations/payment-gateway/) 
and [payment-gateway-structure](https://developer.adobe.com/commerce/php/development/payments-integrations/payment-gateway/payment-gateway-structure/)

