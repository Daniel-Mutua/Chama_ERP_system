FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl libcurl4-openssl-dev libonig-dev libxml2-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql curl mbstring xml zip opcache \
    && a2enmod headers rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php-production.ini /usr/local/etc/php/conf.d/zz-chama-production.ini
COPY docker/entrypoint.sh /usr/local/bin/chama-entrypoint

WORKDIR /var/www/chama
COPY --chown=www-data:www-data . /var/www/chama

RUN chmod 755 /usr/local/bin/chama-entrypoint \
    && mkdir -p storage/cache storage/logs storage/sessions storage/backups/database storage/backups/htdocs \
    && chown -R www-data:www-data storage

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/chama-entrypoint"]
CMD ["apache2-foreground"]

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl --fail --silent "http://127.0.0.1:${PORT:-80}/health" || exit 1
