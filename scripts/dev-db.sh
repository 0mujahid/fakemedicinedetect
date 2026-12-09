#!/usr/bin/env bash
# Local MariaDB for development previews (replaces XAMPP MySQL).
# Credentials and database name come from api/config.local.php so PHP connects unchanged.
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
APP_DIR="$ROOT_DIR/PharmaVerify AI Packaging Verification"
DATA_DIR="$ROOT_DIR/.dev-data/mysql"
RUN_DIR="$ROOT_DIR/.dev-data/run"
SOCKET="$RUN_DIR/mysqld.sock"

config_value() {
  (cd "$APP_DIR" && php -r '$c = require "api/config.local.php"; echo $c[$argv[1]] ?? "";' "$1")
}

DB_PORT="$(config_value port)"
DB_NAME="$(config_value database)"
DB_USER="$(config_value username)"
DB_PASS="$(config_value password)"

mkdir -p "$DATA_DIR" "$RUN_DIR"

fresh=0
if [ ! -d "$DATA_DIR/mysql" ]; then
  mariadb-install-db --datadir="$DATA_DIR" --user="$(id -un)" \
    --auth-root-authentication-method=normal --skip-test-db >/dev/null
  fresh=1
fi

mariadbd --no-defaults --datadir="$DATA_DIR" --socket="$SOCKET" \
  --pid-file="$RUN_DIR/mysqld.pid" --bind-address=127.0.0.1 --port="${DB_PORT:-3306}" \
  --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci &
DB_PID=$!
trap 'kill "$DB_PID" 2>/dev/null || true' INT TERM EXIT

for _ in $(seq 1 60); do
  mariadb-admin --socket="$SOCKET" -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} ping >/dev/null 2>&1 && break
  [ "$fresh" = 1 ] && mariadb-admin --socket="$SOCKET" -uroot ping >/dev/null 2>&1 && break
  sleep 1
done

if [ "$fresh" = 1 ]; then
  mariadb --socket="$SOCKET" -uroot <<SQL
CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1';
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost';
ALTER USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';
ALTER USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';
GRANT ALL PRIVILEGES ON *.* TO '${DB_USER}'@'127.0.0.1' WITH GRANT OPTION;
GRANT ALL PRIVILEGES ON *.* TO '${DB_USER}'@'localhost' WITH GRANT OPTION;
FLUSH PRIVILEGES;
SQL
fi

if ! mariadb --socket="$SOCKET" -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} -e "USE \`${DB_NAME}\`; SELECT 1 FROM users LIMIT 1" >/dev/null 2>&1; then
  mariadb --socket="$SOCKET" -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} < "$APP_DIR/PharmaVerify.sql"
  echo "Imported PharmaVerify.sql into ${DB_NAME}"
fi

echo "MariaDB ready on 127.0.0.1:${DB_PORT:-3306}"
wait "$DB_PID"
