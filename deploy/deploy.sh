#!/usr/bin/env bash
# 本番サーバーで実行する。初回の公開にも、更新（git pull の後）にも使う
set -euo pipefail
cd "$(dirname "$0")/.."

if [ ! -f .env.production ]; then
  echo ".env.production がありません。.env.production.example をコピーして値を入れてください。" >&2
  exit 1
fi
if ! grep -q '^TUNNEL_TOKEN=.' .env.production; then
  echo ".env.production の TUNNEL_TOKEN が空です。" >&2
  exit 1
fi

# --env-file を指定し、開発用の .env は読み込ませない
compose() { docker compose --env-file .env.production -f docker-compose.prod.yml "$@"; }

compose build --pull web
compose up -d --wait db
# 新しい画面に切り替える前に、DBを新しい形にする
compose run --rm --no-deps web php artisan migrate --force
compose up -d --wait web
compose up -d queue
compose up -d cloudflared
compose ps
