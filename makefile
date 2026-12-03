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




# Prestashop V1
# ----------------------------------
prestashopv1_build_dir = .build/prestashopv1/upload
prestashopv1_dir = ./prestashopv1

prestashopv1-install-dependencies:
	cd ./prestashopv1/ && composer install

prestashopv1-build:
	./build-prestashopv1

prestashopv1-test:
	$(prestashopv1_dir)/vendor/bin/

prestashopv1-serve: prestashopv1-build
	php5.6 -S localhost:6401 -t $(prestashopv1_build_dir)

prestashopv1-log-tail:
	tail -f ./$(prestashopv1_build_dir)/library/Indodana/Payment/log/info.log
