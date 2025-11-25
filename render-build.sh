#!/usr/bin/env bash

# Install dependencies
composer install --no-dev --optimize-autoloader

# Generate application key
php artisan key:generate

# Run migrations (optional)
# php artisan migrate --force

# Cache configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache