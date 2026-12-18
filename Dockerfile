# =====================================================================
# SmartExpense — Imagem de produção (PHP 8.2 + Apache)
# Servidor aplicacional completo para deploy (Railway/Docker).
# =====================================================================
FROM php:8.2-apache

# Dependências do sistema e extensões PHP necessárias
RUN apt-get update \
 && apt-get install -y --no-install-recommends \
        libonig-dev \
        default-mysql-client \
 && rm -rf /var/lib/apt/lists/* \
 && docker-php-ext-install pdo_mysql mysqli mbstring \
 && a2enmod rewrite headers

# DocumentRoot -> pasta public/ (front controller)
RUN sed -ri \
        -e 's!/var/www/html!/var/www/html/public!g' \
        -e 's/AllowOverride None/AllowOverride All/g' \
        /etc/apache2/sites-available/000-default.conf

# php.ini: uploads de comprovativos, memória e fuso horário
RUN printf 'upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=256M\ndate.timezone=Africa/Luanda\n' \
        > /usr/local/etc/php/conf.d/zz-smartexpense.ini

WORKDIR /var/www/html

# Copiar o projecto
COPY . /var/www/html

# Preparar storage gravável e descartar o .env local (é gerado no arranque)
RUN mkdir -p storage/sessions storage/uploads storage/logs \
 && chown -R www-data:www-data storage \
 && rm -f /var/www/html/.env

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
 && chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
