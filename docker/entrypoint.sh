#!/bin/sh
# Développement local : applique les migrations (avec quelques essais le temps que PostgreSQL démarre).
set -e
i=0
until php /var/www/html/bin/migrate.php; do
  i=$((i + 1))
  [ "$i" -ge 10 ] && echo "Migrations impossibles après 10 essais." >&2 && exit 1
  sleep 2
done
exec "$@"
