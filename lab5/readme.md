# Лабораторна робота №5 — Адміністрування СКБД «Фотоцентр»

Дисципліна «Організація баз даних»  
НУ «Чернігівська політехніка»  
Група КІ-251

**Виконали:**
- Іванеко Т.О.
- Ованенко Н.Р.
- Семеняко О.Г.

## Мета роботи

Налаштувати базове адміністрування СКБД MySQL 8.0 у Docker-середовищі для бази даних «Фотоцентр» (`photocenter`): розмежування прав доступу та ролей, журналювання запитів, автоматизоване резервне копіювання з перевіркою і ротацією, відновлення на момент часу (PITR) та асинхронну реплікацію `primary -> replica` на основі GTID.

## Структура проєкту

```text
lab5/
├── conf/
│   ├── primary.cnf         # Конфігурація primary (server_id=1, binlog, GTID, slow log)
│   └── replica.cnf         # Конфігурація replica (server_id=2, GTID, relay log)
├── db/
│   └── init/
│       ├── 01_schema.sql   # Структура 12 таблиць БД photocenter
│       └── 02_data.sql     # Початкові тестові дані
├── scripts/
│   ├── backup.sh           # Створення стисненої резервної копії та ротація
│   └── verify_backup.sh    # Перевірка копії шляхом відновлення у тимчасову БД
├── sql/
│   ├── 01_users.sql        # Створення ролей і користувачів із політикою паролів
│   └── 02_replication.sql  # Налаштування та запуск реплікації на replica
├── docker-compose.yml      # Опис сервісів primary та replica (MySQL 8.0)
├── .env.example            # Шаблон змінних середовища
├── .gitignore              # Виключення .env та backups/ із репозиторію
└── README.md
```

Файли `.env` та каталог `backups/` додано до `.gitignore` і не зберігаються в репозиторії.

## Підготовка та запуск стенда

Для запуску потрібні Git, Docker Desktop та Bash (на Windows — Git Bash).

1. Клонування репозиторію:

```bash
git clone https://github.com/hdqms/photocenter.git
cd photocenter/lab5
```

2. Створення файлу `.env` на основі шаблону (за потреби замініть паролі на власні):

```bash
cp .env.example .env
```

На Windows перед запуском скриптів варто прибрати символи `\r` у кінцях рядків:

```bash
sed -i 's/\r$//' .env scripts/*.sh
```

3. Запуск контейнерів та перевірка стану:

```bash
docker compose up -d
docker compose ps
```

Після ініціалізації обидва контейнери (`lab5_primary` та `lab5_replica`) мають перейти у статус `healthy`.

Для зупинки зі збереженням даних:

```bash
docker compose stop
```

Для повного скидання стенда разом із томами:

```bash
docker compose down -v
```

## Порядок виконання кроків

### Крок 1. Перевірка стенда

Перевірка параметрів `primary` (`server_id = 1`, `gtid_mode = ON`, `log_bin = ON`, `slow_query_log = ON`) та `replica` (`server_id = 2`, `gtid_mode = ON`):

```bash
docker compose exec primary sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SHOW VARIABLES WHERE Variable_name IN (\"server_id\",\"gtid_mode\",\"log_bin\",\"slow_query_log\");"'
docker compose exec replica sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SHOW VARIABLES WHERE Variable_name IN (\"server_id\",\"gtid_mode\",\"read_only\");"'
```

### Крок 2. Користувачі, ролі та права доступу

Застосування скрипта з ролями (`app_rw`, `reporting_ro`) та користувачами (`app_user`, `report_user`, `backup_user`, `repl`):

```bash
docker compose exec -T primary sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"' < sql/01_users.sql
```

Перевірка виданих привілеїв, обмежень прав доступу (спроби `DROP`/`DELETE`/`INSERT` від користувачів без відповідних прав) та блокування облікового запису після невдалих спроб входу виконується через `mysql` у контейнері `primary`.

### Крок 3. Журнали

- **Slow query log:** перевіряється запитами `SELECT SLEEP(1);` та аналітичним `JOIN`-запитом із подальшим переглядом журналу повільних запитів і планом виконання `EXPLAIN`.
- **General log:** тимчасово вмикається (`SET GLOBAL general_log = ON;`) для фіксації невдалої спроби автентифікації, після чого вимикається (`SET GLOBAL general_log = OFF;`).
- **Binary log:** стан і події переглядаються командами `SHOW BINARY LOGS;`, `SHOW MASTER STATUS;` та `SHOW BINLOG EVENTS;`.

### Крок 4. Резервне копіювання, перевірка та ротація

Створення резервної копії:

```bash
bash scripts/backup.sh
ls -la backups/
```

Перевірка придатності копії у тимчасовій базі даних:

```bash
bash scripts/verify_backup.sh backups/photocenter_*.sql.gz
```

Перевірка автоматичної ротації старих файлів:

```bash
touch -d '10 days ago' backups/photocenter_old.sql.gz
bash scripts/backup.sh
ls -la backups/
```

### Крок 5. Відновлення на момент часу (PITR)

1. Отримати стартові координати бінлога з архіву резервної копії:

```bash
gunzip -c backups/photocenter_<TIMESTAMP>.sql.gz | grep -m1 "CHANGE MASTER"
```

2. Внести тестові зміни після бекапу (`INSERT` у `Client`, `UPDATE` у `Service`) та змоделювати помилкове видалення (`DELETE FROM Payment;`).
3. Знайти позицію `STOP_POS` (подія `Gtid` перед `Delete_rows` для `photocenter.Payment`) через `SHOW BINLOG EVENTS IN '<BINLOG_FILE>' FROM <START_POS>;`.
4. Перестворити базу `photocenter` і відновити повний бекап:

```bash
docker compose exec primary sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "DROP DATABASE photocenter; CREATE DATABASE photocenter CHARACTER SET utf8mb4;"'
gunzip -c backups/photocenter_<TIMESTAMP>.sql.gz | docker compose exec -T primary sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" photocenter'
```

5. Докатити події бінлога до позиції `STOP_POS` (використовується `mysql:8.0-debian`, оскільки в базовому образі `mysql:8.0` відсутня утиліта `mysqlbinlog`):

```bash
MSYS_NO_PATHCONV=1 docker run --rm -v lab5_primary_data:/var/lib/mysql:ro mysql:8.0-debian mysqlbinlog --skip-gtids --start-position=<START_POS> --stop-position=<STOP_POS> --database=photocenter /var/lib/mysql/<BINLOG_FILE> | docker compose exec -T primary sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'
```

### Крок 6. Реплікація `primary -> replica`

1. Скинути стан `replica` та перенести актуальний дамп `photocenter` із `primary`:

```bash
docker compose exec replica sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "STOP REPLICA; RESET REPLICA ALL; RESET MASTER;"'
docker compose exec -T primary sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers --events --databases photocenter' | docker compose exec -T replica sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"'
```

2. Налаштувати й запустити реплікацію та перевірити її статус:

```bash
docker compose exec -T replica sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD"' < sql/02_replication.sql
docker compose exec replica sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" -e "SHOW REPLICA STATUS\G"' | grep -E "Replica_IO_Running:|Replica_SQL_Running:|Seconds_Behind_Source:|Last_.*Error:"
```

3. Виконати перевірки:
   - додавання запису на `primary` та перевірка його появи на `replica`;
   - увімкнення `read_only` / `super_read_only` на `replica` і перевірка блокування запису (`ERROR 1290`);
   - зупинка реплікації (`STOP REPLICA`), внесення змін на `primary` та автоматична синхронізація після `START REPLICA`.