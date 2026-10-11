#!/bin/sh
# Arranque del contenedor según su rol: web | horizon | scheduler | reverb | <comando>.
# Solo el rol web migra y siembra; los demás esperan a que web esté sano (docker/compose.yml).
set -e

ROL="${1:-web}"
cd /var/www/html

artisan() {
    su-exec www-data php artisan "$@"
}

esperar_base() {
    intentos=0
    until php -r 'try { new PDO(sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: 5432, getenv("DB_DATABASE")), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }'; do
        intentos=$((intentos + 1))
        [ "$intentos" -ge 60 ] && echo "PostgreSQL no responde en ${DB_HOST}." && exit 1
        echo "Esperando a PostgreSQL (${intentos})..."
        sleep 2
    done
}

hay_usuarios() {
    php -r '$pdo = new PDO(sprintf("pgsql:host=%s;port=%s;dbname=%s", getenv("DB_HOST"), getenv("DB_PORT") ?: 5432, getenv("DB_DATABASE")), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); exit((int) $pdo->query("select count(*) from users")->fetchColumn() > 0 ? 0 : 1);'
}

# Los volúmenes llegan vacíos la primera vez.
mkdir -p storage/app/private storage/app/public storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache

case "$ROL" in
    web)
        esperar_base
        artisan migrate --force
        if [ "${LMS_DEMO_SEED:-false}" = "true" ] && ! hay_usuarios; then
            echo "Base vacía: sembrando los datos de la demo..."
            artisan db:seed --force
        fi
        artisan storage:link --force >/dev/null 2>&1 || true
        artisan optimize
        exec supervisord -c /etc/supervisord.conf
        ;;
    horizon)
        artisan optimize
        exec su-exec www-data php artisan horizon
        ;;
    scheduler)
        artisan optimize
        exec su-exec www-data php artisan schedule:work
        ;;
    reverb)
        artisan optimize
        exec su-exec www-data php artisan reverb:start --host=0.0.0.0 --port=8080
        ;;
    *)
        exec "$@"
        ;;
esac
