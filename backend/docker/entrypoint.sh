#!/bin/sh
set -e

cd /var/www/html

if [ -z "$APP_KEY" ]; then
    echo "[logistica-de-maiz] ERROR: APP_KEY is not set. Configure APP_KEY in .env before starting." >&2
    exit 1
fi

if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "[logistica-de-maiz] Waiting for PostgreSQL at ${DB_HOST:-db}:${DB_PORT:-5432}..."
    until php -r '
        try {
            $dsn = sprintf(
                "pgsql:host=%s;port=%s;dbname=%s",
                getenv("DB_HOST") ?: "db",
                getenv("DB_PORT") ?: "5432",
                getenv("DB_DATABASE") ?: ""
            );
            new PDO($dsn, getenv("DB_USERNAME") ?: "", getenv("DB_PASSWORD") ?: "");
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        sleep 2
    done

    echo "[logistica-de-maiz] Running database migrations..."
    php artisan migrate --force --no-interaction

    TENANTS_COUNT=$(php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo App\Models\Tenant::count();
    ' 2>/dev/null || echo "0")

    if [ "$TENANTS_COUNT" = "0" ]; then
        echo "[logistica-de-maiz] Seeding initial tenants, users, and catalog..."
        php artisan db:seed --force --no-interaction
    else
        echo "[logistica-de-maiz] Database already seeded (${TENANTS_COUNT} tenants found)."
    fi
fi

exec "$@"
