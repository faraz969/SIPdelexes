-- Resit Management Module tables and default settings.
-- Safe to run once. Skip if php artisan migrate already created these tables.

CREATE TABLE IF NOT EXISTS `resit_settings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pass_mark` DECIMAL(5,2) NOT NULL DEFAULT 50.00,
  `resit_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `resit_mode` VARCHAR(20) NOT NULL DEFAULT 'exam_only',
  `grades_capped` TINYINT(1) NOT NULL DEFAULT 0,
  `cap_grade` VARCHAR(10) NOT NULL DEFAULT 'D',
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `resit_settings` (`pass_mark`, `resit_fee`, `resit_mode`, `grades_capped`, `cap_grade`, `created_at`, `updated_at`)
SELECT 50.00, 0.00, 'exam_only', 0, 'D', NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `resit_settings` LIMIT 1);

CREATE TABLE IF NOT EXISTS `resit_examination_periods` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `academic_year` VARCHAR(50) NOT NULL,
  `semester` VARCHAR(50) NOT NULL,
  `registration_opens_at` DATETIME NULL,
  `registration_closes_at` DATETIME NULL,
  `exam_starts_at` DATETIME NULL,
  `venue_notes` TEXT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `created_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resit_pools` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resit_examination_period_id` BIGINT UNSIGNED NOT NULL,
  `course_id` BIGINT UNSIGNED NOT NULL,
  `original_academic_year` VARCHAR(50) NOT NULL,
  `original_semester` VARCHAR(50) NOT NULL,
  `course_result_sheet_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resit_pools_period_course_sitting_unique` (`resit_examination_period_id`, `course_id`, `original_academic_year`, `original_semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resit_eligibilities` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resit_pool_id` BIGINT UNSIGNED NULL,
  `resit_examination_period_id` BIGINT UNSIGNED NULL,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `course_id` BIGINT UNSIGNED NOT NULL,
  `course_result_record_id` BIGINT UNSIGNED NOT NULL,
  `course_result_sheet_id` BIGINT UNSIGNED NOT NULL,
  `attempt_number` INT UNSIGNED NOT NULL DEFAULT 1,
  `original_class_mark` DECIMAL(8,2) NULL,
  `original_exam_mark` DECIMAL(8,2) NULL,
  `original_final_mark` DECIMAL(8,2) NULL,
  `original_grade` VARCHAR(10) NULL,
  `pass_mark_used` DECIMAL(5,2) NOT NULL,
  `resit_mode` VARCHAR(20) NOT NULL DEFAULT 'exam_only',
  `grades_capped` TINYINT(1) NOT NULL DEFAULT 0,
  `cap_grade` VARCHAR(10) NULL,
  `status` VARCHAR(30) NOT NULL DEFAULT 'eligible',
  `invoice_id` BIGINT UNSIGNED NULL,
  `eligible_at` TIMESTAMP NULL,
  `cancelled_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resit_elig_student_record_attempt_unique` (`student_id`, `course_result_record_id`, `attempt_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resit_registrations` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resit_eligibility_id` BIGINT UNSIGNED NOT NULL,
  `confirmation_number` VARCHAR(255) NOT NULL,
  `registered_at` TIMESTAMP NULL,
  `attendance` VARCHAR(20) NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resit_registrations_eligibility_unique` (`resit_eligibility_id`),
  UNIQUE KEY `resit_registrations_confirmation_unique` (`confirmation_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resit_result_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resit_eligibility_id` BIGINT UNSIGNED NOT NULL,
  `class_mark` DECIMAL(8,2) NULL,
  `exam_mark` DECIMAL(8,2) NULL,
  `final_mark` DECIMAL(8,2) NULL,
  `grade` VARCHAR(10) NULL,
  `grade_point` DECIMAL(4,2) NULL,
  `credit_hours` DECIMAL(8,2) NULL,
  `quality_points` DECIMAL(8,2) NULL,
  `is_capped` TINYINT(1) NOT NULL DEFAULT 0,
  `is_published` TINYINT(1) NOT NULL DEFAULT 0,
  `published_at` TIMESTAMP NULL,
  `entered_by` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resit_result_records_eligibility_unique` (`resit_eligibility_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `resit_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `resit_eligibility_id` BIGINT UNSIGNED NULL,
  `resit_examination_period_id` BIGINT UNSIGNED NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(80) NOT NULL,
  `details` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
