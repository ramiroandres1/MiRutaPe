#!/bin/sh
# Arranque del contenedor: puerto del hosting, clave de la app, base de datos de demo y Apache.
set -e
cd /var/www/html

PORT="${PORT:-80}"
sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Sin APP_KEY configurada se genera una al arrancar (las sesiones se reinician con el contenedor).
if [ -z "$APP_KEY" ]; then
  export APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
fi
# Render genera APP_KEY sin el prefijo "base64:" y Laravel la rechaza (error 500):
# se deriva de ella una clave de 32 bytes, siempre la misma para el mismo valor.
case "$APP_KEY" in
  base64:*) ;;
  *) export APP_KEY="$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY"), true));')" ;;
esac
# Render publica la URL del servicio en RENDER_EXTERNAL_URL.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
  export APP_URL="$RENDER_EXTERNAL_URL"
fi

DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
rm -f "$DB_FILE"
touch "$DB_FILE"
php artisan migrate:fresh --seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
