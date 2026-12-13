FROM php:8.3-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libcurl4-openssl-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring curl \
    && rm -rf /var/lib/apt/lists/*
COPY docker/smartgrow.conf /etc/apache2/conf-available/smartgrow.conf
RUN a2enconf smartgrow && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'date.timezone=Asia/Makassar\ndisplay_errors=Off\nlog_errors=On\nexpose_php=Off\n' > "$PHP_INI_DIR/conf.d/smartgrow.ini"
WORKDIR /var/www/html
COPY *.php ./
COPY api/ ./api/
COPY assets/ ./assets/
COPY config/ ./config/
COPY includes/ ./includes/
COPY pengunjung/ ./pengunjung/
EXPOSE 80
