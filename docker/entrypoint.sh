#!/bin/sh

set -e

cd /app

if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ ! -f vendor/autoload.php ]; then
    composer install --no-interaction --no-progress --prefer-dist
fi

# Create APP_KEY/JWT_SECRET when missing; skips interactive prompts.
php -r "require 'vendor/autoload.php'; support\\Setup::postCreate(null);"

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    php webman migrate -a
    php vendor/bin/phinx migrate --configuration=config/migration.php
    php webman db:seed SayagiInitSeeder sayagi
fi

exec php start.php start
