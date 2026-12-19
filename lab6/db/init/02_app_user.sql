CREATE USER IF NOT EXISTS 'app_sec'@'%' IDENTIFIED BY 'AppSec_2026!Str0ng';
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'app_sec'@'%';
GRANT SELECT ON secdemo.students TO 'app_sec'@'%';
GRANT SELECT, INSERT ON secdemo.messages TO 'app_sec'@'%';
GRANT SELECT, UPDATE ON secdemo.users TO 'app_sec'@'%';
FLUSH PRIVILEGES;
