# Opencart v1
# ----------------------------------
opencartv1_build_dir=.build/opencartv1/upload
opencartv1_dir = ./opencartv1

opencartv1-install-dependencies:
	cd ./opencartv1/ && composer install

opencartv1-build:
	./build-opencartv1

opencartv1-test:
	$(opencartv1_dir)/vendor/bin/

opencartv1-serve: opencartv1-build
	php5.6 -S localhost:6101 -t $(opencartv1_build_dir)

opencartv1-log-tail:
	tail -f ./$(opencartv1_build_dir)/system/library/indodana/log/indodana.log



# Opencart v2
# ----------------------------------

opencartv2_build_dir=.build/opencartv2/upload
opencartv2_dir = ./opencartv2

opencartv2-install-dependencies:
	cd ./opencartv2/ && composer install

opencartv2-build:
	./build-opencartv2

opencartv2-test:
	$(opencartv2_dir)/vendor/bin/

opencartv2-serve: opencartv2-build
	php5.6 -S localhost:6102 -t $(opencartv2_build_dir)

opencartv2-log-tail:
	tail -f ./$(opencartv2_build_dir)/system/library/indodana/log/indodana.log



# Opencart v2.3
# ----------------------------------

opencartv2.3_build_dir=.build/opencartv2.3/upload
opencartv2.3_dir = ./opencartv2.3

opencartv2.3-install-dependencies:
	cd ./opencartv2.3/ && composer install

opencartv2.3-build:
	./build-opencartv2.3

opencartv2.3-test:
	$(opencartv2.3_dir)/vendor/bin/

opencartv2.3-serve: opencartv2.3-build
	php7.2 -S localhost:6123 -t $(opencartv2.3_build_dir)

opencartv2.3-tail-info-log:
	tail -f ./$(opencartv2.3_build_dir)/system/library/indodana/log/info.log

opencartv2.3-tail-warning-log:
	tail -f ./$(opencartv2.3_build_dir)/system/library/indodana/log/warning.log

opencartv2.3-tail-error-log:
	tail -f ./$(opencartv2.3_build_dir)/system/library/indodana/log/error.log



# Woocommerce
# ----------------------------------
woocommerce_build_dir=.build/woocommerce/upload
woocommerce_dir = ./woocommerce

woocommerce-install-dependencies:
	cd ./woocommerce/ && composer install

woocommerce-build:
	./build-woocommerce

woocommerce-test:
	$(woocommerce)/vendor/bin/

woocommerce-serve: woocommerce-build
	php7.2 -S localhost:6201 -t $(woocommerce_build_dir)

woocommerce-log-tail:
	tail -f ./$(woocommerce_build_dir)/wp-content/plugins/indodana-payment/library/Indodana/Payment/log/info.log



# Woocommerce V4
# ----------------------------------
woocommercev4_build_dir=.build/woocommercev4/upload
woocommercev4_dir = ./woocommercev4

woocommercev4-install-dependencies:
	cd ./woocommercev4/ && composer install

woocommercev4-build:
	./build-woocommercev4

woocommercev4-serve: woocommercev4-build
	php7.2 -S localhost:6204 -t $(woocommercev4_build_dir)



# Woocommerce V5
# ----------------------------------
woocommercev5_build_dir=.build/woocommercev5/upload
woocommercev5_dir = ./woocommercev5

woocommercev5-install-dependencies:
	cd ./woocommercev5/ && composer install

woocommercev5-build:
	./build-woocommercev5

woocommercev5-serve: woocommercev5-build
	php7.2 -S localhost:6207 -t $(woocommercev5_build_dir)



# Woocommerce V11
# ----------------------------------
# The local shop runs in Docker (woocommercev11/dev), see "Local Development" in woocommercev11/README.md
woocommercev11_dir = ./woocommercev11
woocommercev11_shop_dir = ./woocommercev11/upload
woocommercev11_state_dir = ./woocommercev11/dev/.state
woocommercev11_compose = HOST_UID=$$(id -u) HOST_GID=$$(id -g) docker compose -f $(woocommercev11_dir)/dev/docker-compose.yml
woocommercev11_wp = $(woocommercev11_compose) run --rm -T wpcli wp

woocommercev11-install-dependencies:
	cd ./woocommercev11/ && composer install

woocommercev11-build:
	./build-woocommercev11

# One-time: install a WordPress + WooCommerce dev shop into woocommercev11/upload, then deploy the plugin into it
woocommercev11-shop-install: woocommercev11-install-dependencies
	$(woocommercev11_dir)/dev/install-wordpress
	$(MAKE) woocommercev11-serve

# Build the plugin and copy it into the local shop
woocommercev11-deploy: woocommercev11-up woocommercev11-build
	mkdir -p $(woocommercev11_shop_dir)/wp-content/plugins/indodana-payment
	rsync -a --delete .build/woocommercev11/plugin/wp-content/plugins/indodana-payment/ $(woocommercev11_shop_dir)/wp-content/plugins/indodana-payment/
	$(woocommercev11_wp) plugin activate indodana-payment

woocommercev11-serve: woocommercev11-up
	$(MAKE) woocommercev11-deploy
	$(MAKE) woocommercev11-seed
	@$(MAKE) -s woocommercev11-urls

# Make sure the shop sells in IDR to Indonesia with a test product, and Indodana PayLater is configured
# for the sandbox. Safe to re-run; woocommercev11-serve runs it every time.
# Pass sandbox keys once to store them: make woocommercev11-seed INDODANA_API_KEY=... INDODANA_API_SECRET=...
woocommercev11-seed: woocommercev11-up
	$(woocommercev11_compose) run --rm -T -e INDODANA_API_KEY="$(INDODANA_API_KEY)" -e INDODANA_API_SECRET="$(INDODANA_API_SECRET)" wpcli wp eval-file /opt/indodana-dev/seed-shop.php

# Start the shop containers and public tunnel if they are not running (no-op when they are),
# and point WordPress at the tunnel's https URL (Indodana only accepts https URLs)
woocommercev11-up: woocommercev11-check-shop
	$(woocommercev11_compose) up -d --wait db
	$(woocommercev11_compose) up -d web tunnel
	$(woocommercev11_dir)/dev/set-base-url

# Print the shop's current public URLs
woocommercev11-urls: woocommercev11-check-shop
	@url=$$(cat $(woocommercev11_state_dir)/dev-base-url.txt); \
	echo ""; \
	echo "Shop (public, via Cloudflare tunnel): $${url}"; \
	echo "Test product: $${url}?product=indodana-test-product"; \
	echo "Admin: $${url}wp-admin (user admin, password in $(woocommercev11_state_dir)/dev-admin-password.txt)"; \
	echo "The tunnel URL changes when the tunnel restarts. Run make woocommercev11-stop when done testing."

woocommercev11-stop:
	$(woocommercev11_compose) stop

# Run any WP-CLI command in the shop, e.g. make woocommercev11-wp CMD="plugin list"
woocommercev11-wp: woocommercev11-up
	$(woocommercev11_wp) $(CMD)

woocommercev11-log-tail:
	tail -F $(woocommercev11_shop_dir)/wp-content/uploads/indodana-logs/info.log

woocommercev11-check-shop:
	@if [ ! -f $(woocommercev11_shop_dir)/wp-config.php ]; then \
		echo "No WooCommerce shop installed in $(woocommercev11_shop_dir). Run: make woocommercev11-shop-install"; \
		exit 1; \
	fi



# Magento 1
# ----------------------------------
magento1_build_dir=.build/magento1/upload
magento1_dir = ./magento1

magento1-install-dependencies:
	cd ./magento1/ && composer install

magento1-build:
	./build-magento1

magento1-test:
	$(magento1_dir)/vendor/bin/

magento1-serve: magento1-build
	php5.6 -S localhost:6301 -t $(magento1_build_dir)

magento1-log-tail:
	tail -f ./$(magento1_build_dir)/lib/Indodana/Payment/log/info.log



# Magento V2
# ----------------------------------
# The local shop runs in Docker (magentov2/dev), see "Local Development" in magentov2/README.md
magentov2_dir = ./magentov2
magentov2_shop_dir = ./magentov2/upload
magentov2_compose = HOST_UID=$$(id -u) HOST_GID=$$(id -g) docker compose -f $(magentov2_dir)/dev/docker-compose.yml
magentov2_bin_magento = $(magentov2_compose) exec -T php php bin/magento

magentov2-install-dependencies:
	cd ./magentov2/ && composer install

magentov2-build:
	./build-magentov2

# One-time: install a Magento dev shop into magentov2/upload, then deploy the plugin into it
magentov2-magento-install: magentov2-install-dependencies
	$(magentov2_dir)/dev/install-magento
	$(MAKE) magentov2-deploy
	$(magentov2_bin_magento) setup:upgrade
	$(MAKE) magentov2-seed
	@$(MAKE) -s magentov2-urls

# Build the plugin and copy it into the local shop
magentov2-deploy: magentov2-up magentov2-build
	mkdir -p $(magentov2_shop_dir)/app/code/Indodana/PayLater
	rsync -a --delete --exclude log/ .build/magentov2/plugin/app/code/Indodana/PayLater/ $(magentov2_shop_dir)/app/code/Indodana/PayLater/
	rm -rf ./magentov2/upload/generated/code/Indodana
	$(magentov2_bin_magento) module:enable Indodana_PayLater
	$(magentov2_bin_magento) cache:flush

magentov2-serve: magentov2-up
	$(MAKE) magentov2-deploy
	$(MAKE) magentov2-seed
	@$(MAKE) -s magentov2-urls
	@echo "If module.xml or db_schema.xml changed, run: make magentov2-magento CMD=setup:upgrade"

# Make sure the shop has an in-stock product, IDR 10,000 flat-rate shipping and Indodana PayLater
# enabled at checkout. Safe to re-run; magentov2-serve runs it every time.
# Pass sandbox keys once to store them: make magentov2-seed INDODANA_API_KEY=... INDODANA_API_SECRET=...
magentov2-seed: magentov2-up
	$(magentov2_compose) exec -T php php /opt/indodana-dev/seed-catalog.php
	$(magentov2_bin_magento) indexer:set-mode realtime
	$(magentov2_bin_magento) indexer:reindex
	$(magentov2_bin_magento) config:set payment/indodanapayment/active 1
	$(magentov2_bin_magento) config:set payment/indodanapayment/environment SANDBOX
	$(magentov2_bin_magento) config:set payment/indodanapayment/default_order_success_status processing
	$(magentov2_bin_magento) config:set payment/indodanapayment/default_order_failed_status canceled
	$(magentov2_bin_magento) config:set carriers/flatrate/price 10000
	@if [ -n "$(INDODANA_API_KEY)" ] && [ -n "$(INDODANA_API_SECRET)" ]; then \
		$(magentov2_bin_magento) config:set payment/indodanapayment/api_key_sandbox "$(INDODANA_API_KEY)" && \
		$(magentov2_bin_magento) config:set payment/indodanapayment/api_secret_sandbox "$(INDODANA_API_SECRET)"; \
	elif ! $(magentov2_bin_magento) config:show payment/indodanapayment/api_key_sandbox >/dev/null 2>&1; then \
		echo "Note: no Indodana sandbox API key set. Pass INDODANA_API_KEY and INDODANA_API_SECRET, or set them in the admin."; \
	fi
	$(magentov2_bin_magento) cache:flush

# Start the shop containers and public tunnel if they are not running (no-op when they are),
# and point Magento at the tunnel's https URL (Indodana only accepts https URLs)
magentov2-up: magentov2-check-shop
	$(magentov2_compose) up -d --wait db opensearch
	$(magentov2_compose) up -d --wait php tunnel
	$(magentov2_dir)/dev/set-base-url

# Print the shop's current public URLs
magentov2-urls: magentov2-check-shop
	@url=$$(cat $(magentov2_shop_dir)/var/dev-base-url.txt); \
	echo ""; \
	echo "Shop (public, via Cloudflare tunnel): $${url}"; \
	echo "Test product: $${url}indodana-test-product.html"; \
	echo "Admin: $${url}admin (login in $(magentov2_shop_dir)/var/dev-admin-password.txt)"; \
	echo "The tunnel URL changes when the tunnel restarts. Run make magentov2-stop when done testing."

# Replace the admin password with a new random one (saved in magentov2/upload/var/dev-admin-password.txt)
magentov2-admin-password: magentov2-up
	$(magentov2_compose) exec -T php php /opt/indodana-dev/admin-password.php $(or $(ADMIN_USER),admin)

magentov2-stop:
	$(magentov2_compose) stop

# Run any bin/magento command in the shop, e.g. make magentov2-magento CMD="setup:upgrade"
magentov2-magento: magentov2-up
	$(magentov2_bin_magento) $(CMD)

magentov2-log-tail:
	tail -F $(magentov2_shop_dir)/var/log/Indodana/info.log

magentov2-check-shop:
	@if [ ! -f $(magentov2_shop_dir)/app/etc/env.php ]; then \
		echo "No Magento 2 shop installed in $(magentov2_shop_dir). Run: make magentov2-magento-install"; \
		exit 1; \
	fi




# Prestashop V1 (PrestaShop 9)
# ----------------------------------
# The local shop runs in Docker (prestashopv1/dev), see "Local Development" in prestashopv1/README.md
prestashopv1_dir = ./prestashopv1
prestashopv1_shop_dir = ./prestashopv1/upload
prestashopv1_state_dir = ./prestashopv1/dev/.state
prestashopv1_compose = docker compose -f $(prestashopv1_dir)/dev/docker-compose.yml
prestashopv1_console = $(prestashopv1_compose) exec -T -u www-data web php bin/console
prestashopv1_config = $(prestashopv1_console) prestashop:config set

prestashopv1-install-dependencies:
	cd ./prestashopv1/ && composer install

prestashopv1-build:
	./build-prestashopv1

# One-time: install a PrestaShop dev shop into prestashopv1/upload, then deploy the module into it
prestashopv1-shop-install: prestashopv1-install-dependencies
	$(prestashopv1_dir)/dev/install-prestashop
	$(MAKE) prestashopv1-serve

# Build the module, copy it into the local shop, and install it (or run its upgrade scripts)
prestashopv1-deploy: prestashopv1-up prestashopv1-build
	mkdir -p $(prestashopv1_shop_dir)/modules/indodana
	rsync -a --delete --exclude 'config_*.xml' .build/prestashopv1/plugin/modules/indodana/ $(prestashopv1_shop_dir)/modules/indodana/
	@if $(prestashopv1_console) prestashop:module:list 2>/dev/null | grep -q ' indodana '; then \
		$(prestashopv1_console) prestashop:module upgrade indodana; \
	else \
		$(prestashopv1_console) prestashop:module install indodana; \
	fi
	$(prestashopv1_console) cache:clear --no-warmup

prestashopv1-serve: prestashopv1-up
	$(MAKE) prestashopv1-deploy
	$(MAKE) prestashopv1-seed
	@$(MAKE) -s prestashopv1-urls

# Make sure the first demo product costs IDR 150,000, a carrier delivers to Indonesia, and Indodana
# PayLater is configured for the sandbox. Safe to re-run; prestashopv1-serve runs it every time.
# Pass sandbox keys once to store them: make prestashopv1-seed INDODANA_API_KEY=... INDODANA_API_SECRET=...
prestashopv1-seed: prestashopv1-up
	$(prestashopv1_compose) exec -T db mariadb -uprestashop -pprestashop prestashop < $(prestashopv1_dir)/dev/seed-shop.sql
	$(prestashopv1_config) INDODANA_ENVIRONMENT --value SANDBOX
	$(prestashopv1_config) INDODANA_STORE_NAME --value "Indodana Dev Shop"
	$(prestashopv1_config) INDODANA_STORE_URL --value "$$(sed 's#^https://##; s#/$$##' $(prestashopv1_state_dir)/dev-base-url.txt)"
	$(prestashopv1_config) INDODANA_STORE_EMAIL --value dev@example.com
	$(prestashopv1_config) INDODANA_STORE_PHONE --value 081234567890
	$(prestashopv1_config) INDODANA_STORE_CITY --value Jakarta
	$(prestashopv1_config) INDODANA_STORE_ADDRESS --value "Jl. Dev No. 1"
	$(prestashopv1_config) INDODANA_STORE_POSTAL_CODE --value 12345
	@if [ -n "$(INDODANA_API_KEY)" ] && [ -n "$(INDODANA_API_SECRET)" ]; then \
		$(prestashopv1_config) INDODANA_API_KEY --value "$(INDODANA_API_KEY)" >/dev/null && \
		$(prestashopv1_config) INDODANA_API_SECRET --value "$(INDODANA_API_SECRET)" >/dev/null && \
		echo "Indodana sandbox API key and secret saved"; \
	fi
	$(prestashopv1_console) cache:clear --no-warmup

# Start the shop containers and public tunnel if they are not running (no-op when they are),
# and point PrestaShop at the tunnel's https URL (Indodana only accepts https URLs)
prestashopv1-up: prestashopv1-check-shop
	$(prestashopv1_compose) up -d --wait db
	$(prestashopv1_compose) up -d web tunnel
	$(prestashopv1_dir)/dev/set-base-url

# Print the shop's current public URLs
prestashopv1-urls: prestashopv1-check-shop
	@url=$$(cat $(prestashopv1_state_dir)/dev-base-url.txt); \
	echo ""; \
	echo "Shop (public, via Cloudflare tunnel): $${url}"; \
	echo "Admin: $${url}admin-dev (admin@example.com, password in $(prestashopv1_state_dir)/dev-admin-password.txt)"; \
	echo "The tunnel URL changes when the tunnel restarts. Run make prestashopv1-stop when done testing."

prestashopv1-stop:
	$(prestashopv1_compose) stop

# Run any PrestaShop console command, e.g. make prestashopv1-console CMD="prestashop:module:list"
prestashopv1-console: prestashopv1-up
	$(prestashopv1_console) $(CMD)

prestashopv1-log-tail:
	tail -F $(prestashopv1_shop_dir)/var/logs/indodana/info.log

prestashopv1-check-shop:
	@if [ ! -f $(prestashopv1_shop_dir)/app/config/parameters.php ]; then \
		echo "No PrestaShop shop installed in $(prestashopv1_shop_dir). Run: make prestashopv1-shop-install"; \
		exit 1; \
	fi
