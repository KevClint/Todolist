-- Todo List schema (MySQL/MariaDB)
CREATE DATABASE IF NOT EXISTS `to_do_list`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `to_do_list`;

CREATE TABLE IF NOT EXISTS `lists` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_lists_name` (`name`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `todos` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `list_id` INT UNSIGNED NULL,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `date_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `due_date` DATE NULL,
  `reminder_at` DATETIME NULL,
  `priority` ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
  `important` TINYINT(1) NOT NULL DEFAULT 0,
  `checked` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_todos_list_id` (`list_id`),
  KEY `idx_todos_checked` (`checked`),
  KEY `idx_todos_important` (`important`),
  KEY `idx_todos_due_date` (`due_date`),
  KEY `idx_todos_reminder_at` (`reminder_at`),
  KEY `idx_todos_created` (`date_time`),
  CONSTRAINT `fk_todos_list` FOREIGN KEY (`list_id`) REFERENCES `lists` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `lists` (`name`) VALUES
  ('Work'),
  ('Personal'),
  ('Errands');
