FROM php:8.3-apache-bookworm

RUN apt-get update \
 && apt-get install -y --no-install-recommends libc-client-dev libkrb5-dev \
 && docker-php-ext-configure imap --with-kerberos --with-imap-ssl \
 && docker-php-ext-install imap pdo_mysql \
 && rm -rf /var/lib/apt/lists/* \
 && a2enmod rewrite

# Only public/ is served.
ENV APACHE_DOCUMENT_ROOT=/var/www/app/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/app
COPY . .
RUN chown -R www-data:www-data data
