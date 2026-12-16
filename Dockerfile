FROM php:8.2-apache

# Install MySQLi extension for PHP
RUN docker-php-ext-install mysqli && docker-php-ext-enable mysqli

# Copy application source into Apache document root
COPY . /var/www/html/

# Remove unnecessary non-web files from document root
RUN rm -f /var/www/html/Dockerfile /var/www/html/render.yaml /var/www/html/README.md

# Ensure Apache serves on Render's runtime $PORT (defaults to 10000)
EXPOSE 10000
CMD sh -c 'sed -i "s/80/${PORT:-10000}/g" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground'
