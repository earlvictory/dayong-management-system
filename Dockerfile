FROM php:8.2-apache
COPY . /var/www/html/
EXPOSE 80


RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install curl opcache \
    && a2enmod headers \
    && rm -rf /var/lib/apt/lists/*

RUN echo "ServerTokens Prod" >> /etc/apache2/apache2.conf \
    && echo "ServerSignature Off" >> /etc/apache2/apache2.conf

COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
