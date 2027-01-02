# 本番用イメージ（開発用は docker/php/Dockerfile）
# ビルドにだけ必要なもの（Composer・Node.js）は最後のイメージに入れない。Xdebugも入れない

# PHP本体と拡張機能（vendorとappで共通）
FROM php:8.3-apache AS base
RUN docker-php-ext-install pdo_mysql

# PHPの依存パッケージ（開発用のDebugbarやPHPUnitは除く）
FROM base AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2.8 /usr/bin/composer /usr/bin/composer
WORKDIR /build
COPY root/composer.json root/composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY root/ ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer dump-autoload --no-dev --no-scripts --optimize

# ログイン・登録画面のCSS/JS
FROM node:20-alpine AS assets
WORKDIR /build
COPY root/package.json root/package-lock.json ./
RUN npm ci
COPY root/vite.config.js root/tailwind.config.js root/postcss.config.js ./
COPY root/resources ./resources
RUN npm run build

FROM base AS app
RUN a2enmod rewrite \
    && sed -i 's!/var/www/html!/var/www/root/public!g' /etc/apache2/sites-available/000-default.conf \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/sharehome.conf \
    && a2enconf sharehome \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/prod/php.ini $PHP_INI_DIR/conf.d/zz-sharehome.ini
COPY docker/prod/entrypoint.sh /usr/local/bin/sharehome-entrypoint
WORKDIR /var/www/root
COPY --from=vendor /build ./
COPY --from=assets /build/public/build ./public/build
RUN chmod +x /usr/local/bin/sharehome-entrypoint \
    && mkdir -p storage/app/public storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache \
    && ln -s /var/www/root/storage/app/public public/storage \
    && php artisan package:discover \
    && chown -R www-data:www-data storage bootstrap/cache
ENTRYPOINT ["sharehome-entrypoint"]
CMD ["apache2-foreground"]
