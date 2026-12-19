# Лабораторна робота № 6: Безпека веб-застосунків і баз даних

**Дисципліна:** Організація баз даних  
**Команда (гр. КІ-251):** Іванеко Тетяна, Ованенко Нікіта, Семеняко Олександр  

## Опис проєкту

Навчальний стенд для аудиту та захисту веб-застосунку і бази даних у середовищі Docker Compose:
- **`web` (`lab6_web`):** PHP 8.3 + Apache (`pdo_mysql`), локальний порт `127.0.0.1:8081:80`.
- **`db` (`lab6_db`):** MySQL 8.0.46, навчальна база даних `secdemo` (таблиці `users`, `students`, `messages`).

У ході роботи проведено первинний аудит вразливого стенду, впроваджено принцип найменших привілеїв на рівні MySQL (`app_sec`), усунуто 12 вразливостей (T1–T12) та підтверджено результат повторним тестуванням.

## Структура репозиторію

```text
lab6/
├── app/
│   ├── src/db.php                 # Підключення PDO, заголовки безпеки, cookie, CSRF, e()
│   └── public/                    # Сторінки застосунку та uploads/.htaccess
├── db/init/
│   ├── 01_schema.sql              # Схема та початкові дані secdemo
│   └── 02_app_user.sql            # Створення користувача app_sec із мінімальними правами
├── tests/attack_tests.sh          # Автоматичний набір тестів (T1–T12 + 5 функцій)
├── reports/                       # Збережені звіти перевірок («До» та «Після»)
├── Dockerfile                     # Конфігурація PHP/Apache (display_errors=Off, ServerTokens Prod)
├── docker-compose.yml             # Опис сервісів web та db
└── .env.example                   # Шаблон змінних середовища (файл .env у .gitignore)
```

## Запуск стенду

1. Створіть локальний файл `.env` на основі шаблону та за потреби задайте власні паролі:
   ```bash
   cp .env.example .env
   ```
2. Зберіть та запустіть контейнери:
   ```bash
   docker compose up -d --build
   ```
3. Застосунок буде доступний за адресою `http://localhost:8081`.

## Усунені вразливості (T1–T12) та захист БД

| Тест | Вразливість | Файли | Реалізований захист |
| :--- | :--- | :--- | :--- |
| **БД** | Підключення під `root`, паролі у відкритому вигляді | `db/init/02_app_user.sql`, `docker-compose.yml`, `.env` | Окремий користувач `app_sec` (`SELECT`/`INSERT`/`UPDATE` лише на потрібні таблиці `secdemo`), секрети винесено в `.env` |
| **T1** | SQL-ін'єкція при вході | `app/public/login.php` | Підготовлений запит PDO (`WHERE login = ? LIMIT 1`), перевірка пароля через `password_verify` / `hash_equals` |
| **T2** | UNION SQL-ін'єкція у пошуку | `app/public/search.php` | Параметризований запит `LIKE ?` із вимкненою емуляцією (`ATTR_EMULATE_PREPARES => false`) |
| **T3** | Відображений XSS | `app/public/search.php`, `app/src/db.php` | Екранування виводу через `htmlspecialchars(..., ENT_QUOTES \| ENT_SUBSTITUTE, 'UTF-8')` |
| **T4** | Збережений XSS | `app/public/guestbook.php` | Валідація довжини полів та екранування при виводі (`e()`, `nl2br(e(...))`) |
| **T5** | CSRF при переказі | `app/src/db.php`, `app/public/transfer.php` | Генерація токена (`random_bytes(32)`), поле `csrf_field()` та перевірка `hash_equals()` |
| **T6** | IDOR у профілі | `app/public/profile.php` | Перевірка відповідності `$_GET['id']` та `$_SESSION['uid']`, повернення `403 Forbidden` |
| **T7** | Від'ємний переказ / відсутність транзакції | `app/public/transfer.php` | Валідація `amount > 0`, транзакція `beginTransaction()` із блокуванням `SELECT ... FOR UPDATE` |
| **T8** | Завантаження та виконання PHP (RCE) | `app/public/upload.php`, `app/public/uploads/.htaccess` | Перевірка реального MIME-типу (`finfo`), ліміт 2 МБ, випадкове ім'я файлу, `php_flag engine off` у `.htaccess` |
| **T9** | Витік помилок SQL/PHP | `Dockerfile`, `app/src/db.php` | `display_errors=Off`, `log_errors=On`, глобальний `set_exception_handler()` |
| **T10** | Відсутні захисні HTTP-заголовки | `app/src/db.php`, `Dockerfile` | `CSP`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, `expose_php=Off`, `ServerTokens Prod` |
| **T11** | Незахищені cookie сесії | `app/src/db.php` | Параметри `HttpOnly` та `SameSite=Lax` у `session_set_cookie_params()` |
| **T12** | Фіксація сесії | `app/public/login.php` | Виклик `session_regenerate_id(true)` після успішної автентифікації |

## Команди перевірки

```bash
# Автоматичні тести (T1–T12 + функціональні перевірки)
docker compose exec -T web bash -s http://localhost < tests/attack_tests.sh

# Перевірка на SQL-ін'єкції (sqlmap)
sqlmap -u "http://localhost:8081/search.php?q=test" -p q --batch --flush-session --dbms=mysql --level=1 --risk=1

# Пасивне сканування OWASP ZAP Baseline
MSYS_NO_PATHCONV=1 docker run --rm --network lab6_default -v "$(pwd)/reports:/zap/wrk:rw" ghcr.io/zaproxy/zaproxy:stable zap-baseline.py -t http://web -r zap_after.html
```

## Зведені результати («До / Після»)

| Перевірка | До виправлень | Після виправлень |
| :--- | :--- | :--- |
| **`attack_tests.sh`** | 12 із 12 вразливостей; 0 зламаних функцій | **0 із 12 вразливостей**; 0 зламаних функцій |
| **`sqlmap` (`search.php?q=`)** | Підтверджено SQLi, виконано дамп `users` | `GET parameter 'q' does not seem to be injectable` |
| **OWASP ZAP Baseline** | `High: 1`, `Medium: 3`, `Low: 10`, `Info: 4` (`PASS: 53`, `WARN-NEW: 15`) | **`High: 0`**, `Medium: 3`, `Low: 6`, `Info: 4` (`PASS: 58`, `WARN-NEW: 10`) |
| **Права БД (`mysql.user`)** | Доступ під `root`, читання `mysql.user` | Користувач `app_sec`, помилка `1142 SELECT command denied` |
| **Аудит MySQL** | Пароль у `docker-compose.yml` | Пароль у `.env`, `local_infile=OFF`, `secure_file_priv=/var/lib/mysql-files/` |

Усі файли звітів (`before_tests.txt`, `after_tests.txt`, `sqlmap_after.txt`, `db_audit.txt`, `zap_before.html`, `zap_after.html`) збережено в каталозі `reports/`.