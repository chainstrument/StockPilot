FROM php:8.4-fpm-alpine

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions intl opcache pdo_pgsql zip

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Même UID/GID que l'utilisateur de la machine hôte : les fichiers créés dans
# le conteneur (vendor/, var/, migrations…) lui appartiennent.
ARG HOST_UID=1000
ARG HOST_GID=1000
RUN apk add --no-cache shadow \
 && groupmod -o -g "${HOST_GID}" www-data \
 && usermod -o -u "${HOST_UID}" -g www-data www-data \
 && apk del shadow

COPY php.ini /usr/local/etc/php/conf.d/zz-stockpilot.ini

WORKDIR /var/www/backend
USER www-data
