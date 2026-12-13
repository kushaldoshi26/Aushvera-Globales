#!/bin/sh
cd "$(dirname "$0")"
echo "Aushvera local server: http://127.0.0.1:8000"
php artisan optimize:clear
php artisan migrate --force
php artisan serve --port=8000
