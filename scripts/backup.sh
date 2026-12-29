#!/usr/bin/env bash
set -euo pipefail

if [ -f .env ]; then
    set -a
    source <(tr -d '\r' < .env)
    set +a
fi

CONTAINER="${DB_CONTAINER:-photocenter_mysql}"
DB_NAME="${DB_NAME:-photocenter_lab3}"
ROOT_PASS="${MYSQL_ROOT_PASSWORD:-change_me}"
BACKUP_DIR="backups"
TIMESTAMP="$(date +%Y-%m-%d_%H-%M-%S)"
OUT_FILE="${BACKUP_DIR}/${DB_NAME}_${TIMESTAMP}.sql.gz"

mkdir -p "$BACKUP_DIR"

echo "Створення резервної копії БД '${DB_NAME}'..."
docker exec "$CONTAINER" mysqldump \
    -u root -p"${ROOT_PASS}" \
    --single-transaction \
    --routines \
    --triggers \
    --default-character-set=utf8mb4 \
    "$DB_NAME" | gzip > "$OUT_FILE"

find "$BACKUP_DIR" -name "${DB_NAME}_*.sql.gz" -type f -mtime +7 -delete

echo "Готово: ${OUT_FILE} ($(du -h "$OUT_FILE" | cut -f1))"
