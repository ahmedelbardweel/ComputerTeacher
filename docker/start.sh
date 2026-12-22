#!/usr/bin/env sh
set -e

PORT="${PORT:-8080}"

# Bind Apache dynamically to Railway's PORT (idempotent across restarts)
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure required storage directories exist (especially when a Railway Volume is mounted)
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Support Aiven / Cloud MySQL CA certificate pasted via MYSQL_CA_CERT env var
if [ -n "${MYSQL_CA_CERT:-}" ]; then
    printf "%b\n" "$MYSQL_CA_CERT" > /etc/ssl/certs/aiven-ca.pem
    export MYSQL_ATTR_SSL_CA=/etc/ssl/certs/aiven-ca.pem
fi

# Support instant SQLite demo mode if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    mkdir -p database
    touch database/database.sqlite
    chown -R www-data:www-data database
fi

# Wait briefly for MySQL if it is waking up, then run migrations
echo "Running database migrations..."
attempt=0
until php artisan migrate --force --no-interaction; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 10 ]; then
        echo "Warning: database migration failed after 10 attempts; continuing startup."
        break
    fi
    echo "Database not ready yet (attempt $attempt/10). Retrying in 3s..."
    sleep 3
done

# Prepare first-time owner setup code automatically if no users exist yet
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try {
    if (!App\Models\User::exists()) {
        $disk = Illuminate\Support\Facades\Storage::disk("local");
        $envCode = trim((string) getenv("OWNER_SETUP_CODE"));
        if ($envCode !== "" && strlen($envCode) >= 8) {
            $disk->put("owner-code.txt", $envCode);
            echo "Owner setup ready at /setup using OWNER_SETUP_CODE.\n";
        } elseif (!$disk->exists("owner-code.txt")) {
            $code = bin2hex(random_bytes(12));
            $disk->put("owner-code.txt", $code);
            echo "==================================================\n";
            echo "FIRST-TIME OWNER SETUP CODE (/setup): {$code}\n";
            echo "==================================================\n";
        }
    }
} catch (Throwable $e) {
    echo "Skipped owner setup check: " . $e->getMessage() . "\n";
}
'

chown -R www-data:www-data storage bootstrap/cache

# Optimize Laravel caches for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
