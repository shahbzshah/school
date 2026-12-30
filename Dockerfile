FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libxml2-dev libcurl4-openssl-dev libicu-dev default-mysql-client \
 && docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip soap curl intl \
 && curl -fsSL https://downloads.ioncube.com/loader_downloads/ioncube_loaders_lin_x86-64.tar.gz -o /tmp/ioncube.tar.gz \
 && tar -xzf /tmp/ioncube.tar.gz -C /tmp \
 && cp /tmp/ioncube/ioncube_loader_lin_8.3.so $(php -r 'echo ini_get("extension_dir");')/ \
 && echo "zend_extension=ioncube_loader_lin_8.3.so" > /usr/local/etc/php/conf.d/00-ioncube.ini \
 && echo "max_execution_time=300" > /usr/local/etc/php/conf.d/app.ini \
 && echo "memory_limit=512M" >> /usr/local/etc/php/conf.d/app.ini \
 && a2enmod rewrite \
 && rm -rf /var/lib/apt/lists/* /tmp/ioncube*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
 && composer install --no-dev --no-scripts --optimize-autoloader --no-interaction --ignore-platform-reqs \
 && chown -R www-data:www-data storage bootstrap/cache public uploads 2>/dev/null || true \
 && chmod -R 775 storage bootstrap/cache
RUN sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html|' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html>\n AllowOverride All\n Require all granted\n</Directory>\n' >> /etc/apache2/apache2.conf
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh
EXPOSE 80
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
