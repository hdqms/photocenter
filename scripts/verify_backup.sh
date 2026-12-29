#!/usr/bin/env bash
set -euo pipefail

if [ -f .env ]; then
    set -a
    source <(tr -d '\r' < .env)
    set +a
fi

CONTAINER="${DB_CONTAINER:-photocenter_mysql}"
ROOT_PASS="${MYSQL_ROOT_PASSWORD:-change_me}"
BACKUP_FILE="${1:-$(ls -t backups/*.sql.gz 2>/dev/null | head -n 1 || true)}"
TEST_DB="photocenter_restore_test"

if [ -z "$BACKUP_FILE" ] || [ ! -f "$BACKUP_FILE" ]; then
    echo "Помилка: файл бекапу не знайдено. Спочатку запустіть bash scripts/backup.sh"
    exit 1
fi

echo "1. Перевірка цілісності архіву: ${BACKUP_FILE}"
gzip -t "$BACKUP_FILE"

echo "2. Тестове відновлення у тимчасову БД '${TEST_DB}'..."
docker exec "$CONTAINER" mysql -u root -p"${ROOT_PASS}" \
    -e "DROP DATABASE IF EXISTS \`${TEST_DB}\`; CREATE DATABASE \`${TEST_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;"

gunzip -c "$BACKUP_FILE" | docker exec -i "$CONTAINER" mysql --default-character-set=utf8mb4 -u root -p"${ROOT_PASS}" "$TEST_DB"

echo "3. Перевірка таблиць і кількості записів:"
docker exec "$CONTAINER" mysql -u root -p"${ROOT_PASS}" "$TEST_DB" -e "
SELECT 'Client' AS tbl, COUNT(*) AS cnt FROM Client
UNION ALL SELECT 'Order', COUNT(*) FROM \`Order\`
UNION ALL SELECT 'UserAccount', COUNT(*) FROM UserAccount
UNION ALL SELECT 'AuditLog', COUNT(*) FROM AuditLog;
"

echo "4. Видалення тимчасової БД '${TEST_DB}'..."
docker exec "$CONTAINER" mysql -u root -p"${ROOT_PASS}" -e "DROP DATABASE \`${TEST_DB}\`;"

echo "OK: бекап успішно перевірено та відновлено."
