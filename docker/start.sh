#!/bin/bash
set -e

# Render fournit le port dans $PORT
PORT="${PORT:-10000}"
sed -i "s/Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Base de données : migrations + données de démo (le seeder s'arrête si la base contient déjà des écoles)
php artisan migrate --force
php artisan db:seed --force

exec apache2-foreground
