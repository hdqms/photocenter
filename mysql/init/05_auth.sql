SET NAMES utf8mb4;
USE photocenter_lab3;

CREATE TABLE IF NOT EXISTS `UserAccount` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role_id` INT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_useraccount_username` (`username`),
  KEY `fk_useraccount_role` (`role_id`),
  CONSTRAINT `fk_useraccount_role` FOREIGN KEY (`role_id`) REFERENCES `Role` (`role_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO `UserAccount` (`username`, `full_name`, `password_hash`, `role_id`) VALUES
('admin', 'Адміністратор системи', '$2y$10$zef5deZFDg2MuJML6ACPyeXYKqR/gJYkzeURvN1DS.BuxnEBuxu7C', 1),
('manager', 'Менеджер замовлень', '$2y$10$ev5isK4eu7HiQ4sb0ZgiR.3OqcvriL0ML.4s1GK4QAutt.eNbIO7y', 2),
('staff', 'Працівник (перегляд)', '$2y$10$IZZLiRQSRy2.R2d5Bji1b.2mYWH8Dpb.X8W40M.4G6OLlTgQqdlEq', 3);
