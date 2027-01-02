#!/bin/sh
# 起動のたびに、環境変数の値をもとにLaravelの設定をまとめて読み込みを速くする
set -e

su -s /bin/sh www-data -c 'php artisan config:cache && php artisan route:cache && php artisan view:cache'

exec docker-php-entrypoint "$@"
