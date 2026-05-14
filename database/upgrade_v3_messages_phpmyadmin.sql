ALTER TABLE `classrooms`
  ADD COLUMN `faculty` VARCHAR(100) NOT NULL DEFAULT 'General' AFTER `name`;

UPDATE `classrooms`
SET `faculty` = `specialty`
WHERE `faculty` = 'General' OR `faculty` = '';

CREATE TABLE IF NOT EXISTS `chat_conversations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) DEFAULT NULL,
  `type` ENUM('direct','group','announcement') NOT NULL DEFAULT 'direct',
  `faculty` VARCHAR(100) DEFAULT NULL,
  `classroom_id` INT DEFAULT NULL,
  `created_by_type` ENUM('user','student') NOT NULL,
  `created_by_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`classroom_id`) REFERENCES `classrooms`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_participants` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT NOT NULL,
  `participant_type` ENUM('user','student') NOT NULL,
  `participant_id` INT NOT NULL,
  `last_read_at` DATETIME DEFAULT NULL,
  `joined_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_chat_member` (`conversation_id`, `participant_type`, `participant_id`),
  FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `conversation_id` INT NOT NULL,
  `sender_type` ENUM('user','student') NOT NULL,
  `sender_id` INT NOT NULL,
  `body` TEXT NOT NULL,
  `sent_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`conversation_id`) REFERENCES `chat_conversations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
