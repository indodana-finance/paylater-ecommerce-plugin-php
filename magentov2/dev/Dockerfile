# PHP runtime for a local Magento 2 dev shop (see magentov2/README.md, "Local Development")
ARG PHP_VERSION=8.3
FROM php:${PHP_VERSION}-cli

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/

# Extensions required by Magento 2.4.7+, plus Composer
RUN install-php-extensions bcmath ftp gd intl opcache pdo_mysql soap sockets xsl zip @composer \
    && apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

RUN { \
      echo 'memory_limit=4G'; \
      echo 'max_execution_time=1800'; \
      echo 'realpath_cache_size=10M'; \
      echo 'realpath_cache_ttl=7200'; \
      echo 'opcache.memory_consumption=512'; \
      echo 'opcache.max_accelerated_files=60000'; \
    } > "$PHP_INI_DIR/conf.d/magento.ini"

# The container may run as the host user, which has no home directory here
ENV COMPOSER_HOME=/tmp/composer

WORKDIR /var/www/html

# Wait until Magento is installed into the mounted folder, then serve it
CMD ["sh", "-c", "until [ -f pub/index.php ]; do sleep 2; done; exec php -S 0.0.0.0:6302 -t pub phpserver/router.php"]
