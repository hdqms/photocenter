SET NAMES utf8mb4;
USE photocenter_lab3;

CREATE TABLE IF NOT EXISTS `AuditLog` (
  `log_id` INT NOT NULL AUTO_INCREMENT,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `table_name` VARCHAR(50) NOT NULL,
  `action_type` VARCHAR(10) NOT NULL,
  `record_id` INT NOT NULL,
  `changed_by` VARCHAR(100) NOT NULL,
  `details` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_changed_at` (`changed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

DROP TRIGGER IF EXISTS trg_order_after_insert;
DROP TRIGGER IF EXISTS trg_order_after_update;
DROP TRIGGER IF EXISTS trg_order_after_delete;
DROP TRIGGER IF EXISTS trg_client_after_insert;
DROP TRIGGER IF EXISTS trg_client_after_update;
DROP TRIGGER IF EXISTS trg_client_after_delete;

CREATE TRIGGER trg_order_after_insert
AFTER INSERT ON `Order`
FOR EACH ROW
INSERT INTO `AuditLog` (`table_name`, `action_type`, `record_id`, `changed_by`, `details`)
VALUES ('Order', 'INSERT', NEW.order_id, USER(), CONCAT('Нове замовлення #', NEW.order_id, ': сума ', NEW.total_amount, ' грн, статус «', NEW.status, '»'));

CREATE TRIGGER trg_order_after_update
AFTER UPDATE ON `Order`
FOR EACH ROW
INSERT INTO `AuditLog` (`table_name`, `action_type`, `record_id`, `changed_by`, `details`)
VALUES ('Order', 'UPDATE', NEW.order_id, USER(), CONCAT('Оновлено замовлення #', NEW.order_id, ': сума ', OLD.total_amount, ' -> ', NEW.total_amount, ' грн, статус ', OLD.status, ' -> ', NEW.status));

CREATE TRIGGER trg_order_after_delete
AFTER DELETE ON `Order`
FOR EACH ROW
INSERT INTO `AuditLog` (`table_name`, `action_type`, `record_id`, `changed_by`, `details`)
VALUES ('Order', 'DELETE', OLD.order_id, USER(), CONCAT('Видалено замовлення #', OLD.order_id, ' (сума ', OLD.total_amount, ' грн)'));

CREATE TRIGGER trg_client_after_insert
AFTER INSERT ON `Client`
FOR EACH ROW
INSERT INTO `AuditLog` (`table_name`, `action_type`, `record_id`, `changed_by`, `details`)
VALUES ('Client', 'INSERT', NEW.client_id, USER(), CONCAT('Додано клієнта: ', NEW.full_name, ' (', COALESCE(NEW.phone, 'без телефону'), ')'));

CREATE TRIGGER trg_client_after_update
AFTER UPDATE ON `Client`
FOR EACH ROW
INSERT INTO `AuditLog` (`table_name`, `action_type`, `record_id`, `changed_by`, `details`)
VALUES ('Client', 'UPDATE', NEW.client_id, USER(), CONCAT('Оновлено клієнта #', NEW.client_id, ': ', OLD.full_name, ' -> ', NEW.full_name));

CREATE TRIGGER trg_client_after_delete
AFTER DELETE ON `Client`
FOR EACH ROW
INSERT INTO `AuditLog` (`table_name`, `action_type`, `record_id`, `changed_by`, `details`)
VALUES ('Client', 'DELETE', OLD.client_id, USER(), CONCAT('Видалено клієнта: ', OLD.full_name));
