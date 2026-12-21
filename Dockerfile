# PHP 8.3 + Apache for Render. pdo_mysql, mbstring and fileinfo are the extensions the app needs.
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libonig-dev \
 && docker-php-ext-install pdo_mysql mbstring \
 && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers
COPY docker/apache-app.conf /etc/apache2/conf-available/app.conf
RUN a2enconf app

COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads /var/www/html/logs \
 && chown -R www-data:www-data /var/www/html/uploads /var/www/html/logs \
 && chmod 755 /var/www/html/uploads /var/www/html/logs

# Render sets $PORT; Apache must listen on it
CMD sh -c "sed -i \"s/Listen 80/Listen \${PORT:-80}/\" /etc/apache2/ports.conf && sed -i \"s/:80/:\${PORT:-80}/\" /etc/apache2/sites-available/000-default.conf && apache2-foreground"
