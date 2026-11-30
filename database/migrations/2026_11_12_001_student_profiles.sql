-- ============================================================================
--  KMA — Migration 2026_11_12_001 : Student 360° profile (Step 1)
--  Adds: student_profiles, student_class_history, student_notes, student_documents
--  SAFE: new tables only; `admissions` is not altered. Re-runnable.
--  REQUIRES: 2026_11_07_001_accounting_inventory.sql already applied (uses acc_sequences).
-- ============================================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `student_profiles` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`       INT UNSIGNED NOT NULL,
  `student_code`     VARCHAR(20)  NOT NULL,
  `class_id`         INT UNSIGNED NULL,
  `section`          VARCHAR(10)  NOT NULL DEFAULT '',
  `roll_no`          SMALLINT UNSIGNED NULL,
  `session_year`     SMALLINT UNSIGNED NULL,
  `status`           ENUM('active','inactive','transferred','passed_out','dropped') NOT NULL DEFAULT 'active',
  `joined_on`        DATE         NULL,
  `emergency_name`   VARCHAR(120) NULL,
  `emergency_phone`  VARCHAR(15)  NULL,
  `emergency_relation` VARCHAR(40) NULL,
  `medical_notes`    VARCHAR(500) NULL,
  `updated_by`       INT UNSIGNED NULL,
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sp_student` (`student_id`),
  UNIQUE KEY `uq_sp_code` (`student_code`),
  UNIQUE KEY `uq_sp_roll` (`class_id`,`session_year`,`section`,`roll_no`),
  KEY `idx_sp_status` (`status`),
  CONSTRAINT `fk_sp_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_sp_class`   FOREIGN KEY (`class_id`)   REFERENCES `classes` (`id`)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_class_history` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`   INT UNSIGNED NOT NULL,
  `class_id`     INT UNSIGNED NULL,
  `section`      VARCHAR(10)  NOT NULL DEFAULT '',
  `roll_no`      SMALLINT UNSIGNED NULL,
  `session_year` SMALLINT UNSIGNED NULL,
  `from_date`    DATE NOT NULL,
  `to_date`      DATE NULL,
  `reason`       VARCHAR(150) NULL,
  `changed_by`   INT UNSIGNED NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sch_student` (`student_id`),
  CONSTRAINT `fk_sch_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_sch_class`   FOREIGN KEY (`class_id`)   REFERENCES `classes` (`id`)    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_notes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`  INT UNSIGNED NOT NULL,
  `category`    ENUM('general','academic','behavior','health','achievement','guardian') NOT NULL DEFAULT 'general',
  `note`        TEXT NOT NULL,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sn_student` (`student_id`,`id`),
  CONSTRAINT `fk_sn_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student_documents` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id`  INT UNSIGNED NOT NULL,
  `doc_type`    ENUM('birth_certificate','transfer_certificate','report_card','medical','guardian_id','other') NOT NULL DEFAULT 'other',
  `title`       VARCHAR(150) NOT NULL,
  `file_path`   VARCHAR(255) NOT NULL,
  `file_size`   INT UNSIGNED NOT NULL DEFAULT 0,
  `mime`        VARCHAR(60)  NULL,
  `uploaded_by` INT UNSIGNED NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sd_student` (`student_id`),
  CONSTRAINT `fk_sd_student` FOREIGN KEY (`student_id`) REFERENCES `admissions` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Create a profile for every already-enrolled student that has none.
-- Codes continue from the shared sequence so they never collide.
SET @n := COALESCE((SELECT `last_no` FROM `acc_sequences` WHERE `seq_key`='student' AND `seq_year`=YEAR(NOW())), 0);

INSERT INTO `student_profiles` (`student_id`,`student_code`,`class_id`,`session_year`,`status`,`joined_on`)
SELECT a.id, CONCAT('S-', YEAR(NOW()), '-', LPAD(@n := @n + 1, 4, '0')), a.apply_class_id, YEAR(a.created_at), 'active', DATE(a.created_at)
FROM `admissions` a
WHERE a.status = 'enrolled' AND NOT EXISTS (SELECT 1 FROM `student_profiles` p WHERE p.student_id = a.id)
ORDER BY a.id;

INSERT INTO `acc_sequences` (`seq_key`,`seq_year`,`last_no`) VALUES ('student', YEAR(NOW()), @n)
ON DUPLICATE KEY UPDATE `last_no` = GREATEST(`last_no`, VALUES(`last_no`));

INSERT INTO `student_class_history` (`student_id`,`class_id`,`section`,`roll_no`,`session_year`,`from_date`,`reason`)
SELECT p.student_id, p.class_id, p.section, p.roll_no, p.session_year, COALESCE(p.joined_on, CURDATE()), 'Admitted'
FROM `student_profiles` p
WHERE NOT EXISTS (SELECT 1 FROM `student_class_history` h WHERE h.student_id = p.student_id);

INSERT INTO `acc_settings` (`key_name`,`value`) VALUES ('students_schema','2026_11_12_001')
ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
