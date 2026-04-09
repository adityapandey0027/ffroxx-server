#!/bin/bash
set -e

echo "🚀 Starting container..."

cd /var/www/html

echo "📦 Installing dependencies..."
composer install --no-interaction --prefer-dist --optimize-autoloader

# Permissions
chown -R www-data:www-data writable || true
chmod -R 775 writable || true

echo "✅ Setup complete"

exec apache2-foreground