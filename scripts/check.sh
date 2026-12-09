#!/usr/bin/env sh
set -eu
php vendor/bin/pint --test
php artisan test
