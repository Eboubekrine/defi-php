# CHRONOS 2046 — image de DÉVELOPPEMENT LOCAL uniquement.
# La production tourne sur Alwaysdata (PHP natif + PostgreSQL), sans Docker.
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && apt-get purge -y --auto-remove \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite headers deflate

COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/chronos.ini
COPY docker/entrypoint.sh /usr/local/bin/chronos-entrypoint
WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

ENTRYPOINT ["chronos-entrypoint"]
CMD ["apache2-foreground"]
