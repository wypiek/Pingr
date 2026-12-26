# FrankenPHP is PHP and the Caddy web server in one program. Caddy fetches and renews the HTTPS certificate itself.
FROM dunglas/frankenphp:1-php8.4

RUN install-php-extensions gd exif \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    # Docker already lets ordinary users open ports 80 and 443, so the program needs no special rights.
    && setcap -r /usr/local/bin/frankenphp

COPY docker/pingr.ini $PHP_INI_DIR/conf.d/zz-pingr.ini
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY . /app

# The code belongs to root, so the site cannot change its own files. Only these folders are writable.
RUN rm -rf /app/data /app/docker /app/tests \
    && mkdir -p /app/data /data/caddy /config/caddy \
    && chown -R www-data:www-data /app/data /data /config \
    && chmod 700 /app/data \
    && ln -s /app/bin/pingr /usr/local/bin/pingr

USER www-data
VOLUME /app/data
HEALTHCHECK --interval=30s --timeout=3s --start-period=15s CMD php -r 'exit(@fsockopen("127.0.0.1", 80) ? 0 : 1);'
