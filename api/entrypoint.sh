#!/bin/bash
set -e

touch /var/www/html/database/database.sqlite

php artisan key:generate --force --ansi

php artisan migrate --force

chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

exec php artisan serve --host=0.0.0.0 --port=8000
