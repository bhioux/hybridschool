FROM php:8.3-apache

ENV DEBIAN_FRONTEND=noninteractive

RUN apt-get update \
  && apt-get install -y --no-install-recommends \
    git unzip wget rsync libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    libicu-dev libxml2-dev zlib1g-dev default-mysql-client pkg-config libssl-dev libbz2-dev \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j"$(nproc)" intl pdo pdo_mysql mysqli zip gd mbstring soap xml bcmath opcache \
  && pecl install redis || true \
  && docker-php-ext-enable redis || true \
  && a2enmod rewrite \
  && mkdir -p /usr/local/etc/php/conf.d \
  && { echo "; Custom PHP settings for Moodle"; echo "max_input_vars=5000"; echo "post_max_size=64M"; echo "upload_max_filesize=64M"; } > /usr/local/etc/php/conf.d/moodle.ini \
  && apt-get clean \
  && rm -rf /var/lib/apt/lists/*

COPY setup_moodle.sh /usr/local/bin/setup_moodle.sh
RUN chmod +x /usr/local/bin/setup_moodle.sh

CMD ["/usr/local/bin/setup_moodle.sh"]
