set -euo pipefail
cd "$(dirname "$0")/.."
source .env
FILE="${1:?Вкажіть файл копії (.sql.gz)}"
DB="${MYSQL_DATABASE:-photocenter}"
TMP="${DB}_verify"

read -ra MYSQL_CMD <<< "${MYSQL_ROOT_CMD:-docker compose exec -T -e MYSQL_PWD=${MYSQL_ROOT_PASSWORD} primary mysql -uroot}"
q() { "${MYSQL_CMD[@]}" -N -e "$1"; }

q "DROP DATABASE IF EXISTS \`$TMP\`; CREATE DATABASE \`$TMP\` CHARACTER SET utf8mb4"
gunzip -c "$FILE" | "${MYSQL_CMD[@]}" "$TMP"

FAIL=0
printf '%-18s %10s %10s  %s\n' TABLE ORIGINAL RESTORED RESULT
for t in $(q "SELECT table_name FROM information_schema.tables WHERE table_schema='$DB' AND table_type='BASE TABLE' ORDER BY table_name"); do
  a=$(q "SELECT COUNT(*) FROM \`$DB\`.\`$t\`")
  b=$(q "SELECT COUNT(*) FROM \`$TMP\`.\`$t\`")
  if [ "$a" = "$b" ]; then r=OK; else r=MISMATCH; FAIL=1; fi
  printf '%-18s %10s %10s  %s\n' "$t" "$a" "$b" "$r"
done
q "DROP DATABASE \`$TMP\`"
[ "$FAIL" = 0 ] && echo "Копія придатна до відновлення." || { echo "УВАГА: розбіжності!"; exit 1; }