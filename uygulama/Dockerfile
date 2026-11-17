# Uygulama servisi · PHP 8.3 + Apache
# Container içinde 8000 portunu dinler; dış dünyaya frontend (Apache proxy) üzerinden açılır.
FROM php:8.3-apache

# MySQL'e PDO ile bağlanmak için sürücü, Redis için phpredis eklentisi
RUN docker-php-ext-install pdo_mysql \
 && pecl install redis \
 && docker-php-ext-enable redis

# Apache'yi 8000 portunda dinlet, belge kökünü public/ yap ve
# dosya olarak bulunmayan her isteği ön denetleyiciye (index.php) gönder
RUN sed -i 's/^Listen 80$/Listen 8000/' /etc/apache2/ports.conf \
 && sed -i -e 's/<VirtualHost \*:80>/<VirtualHost *:8000>/' \
           -e 's#DocumentRoot /var/www/html#DocumentRoot /var/www/html/public#' \
           /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\n    FallbackResource /index.php\n</Directory>\nServerName uygulama\n' \
      > /etc/apache2/conf-enabled/yemekhane.conf

# Saat dilimi (rezervasyon son saatleri İstanbul saatine göre)
RUN printf 'date.timezone = Europe/Istanbul\nexpose_php = Off\n' > "$PHP_INI_DIR/conf.d/yemekhane.ini"

COPY src/ /var/www/html/

EXPOSE 8000
