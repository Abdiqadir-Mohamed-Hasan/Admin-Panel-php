-- Complete Database Schema for PHP Admin Panel (Form Generator)
-- Safe to import on both fresh and existing `php_admin_panel` databases.

CREATE DATABASE IF NOT EXISTS `php_admin_panel`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `php_admin_panel`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `forms` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL,
  `description` TEXT NULL,
  `status` ENUM('active', 'draft', 'archived') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_forms_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_fields` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` INT UNSIGNED NOT NULL,
  `field_key` VARCHAR(100) NOT NULL,
  `label` VARCHAR(255) NOT NULL,
  `type` ENUM(
    'text', 'textarea', 'number', 'email', 'date',
    'select', 'radio', 'checkbox',
    'file', 'image', 'signature', 'password', 'richtext', 'rating', 'url'
  ) NOT NULL DEFAULT 'text',
  `placeholder` VARCHAR(255) NULL DEFAULT '',
  `options_json` TEXT NULL,
  `is_required` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_form_fields_form_order` (`form_id`, `sort_order`),
  CONSTRAINT `fk_form_fields_form`
    FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ensure all 15 field types are enabled even if `form_fields` already existed
ALTER TABLE `form_fields`
  MODIFY COLUMN `type` ENUM(
    'text', 'textarea', 'number', 'email', 'date',
    'select', 'radio', 'checkbox',
    'file', 'image', 'signature', 'password', 'richtext', 'rating', 'url'
  ) NOT NULL DEFAULT 'text';

CREATE TABLE IF NOT EXISTS `form_submissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `form_id` INT UNSIGNED NOT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_form_submissions_form` (`form_id`, `submitted_at`),
  CONSTRAINT `fk_form_submissions_form`
    FOREIGN KEY (`form_id`) REFERENCES `forms` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `form_submission_values` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `submission_id` INT UNSIGNED NOT NULL,
  `field_id` INT UNSIGNED NULL,
  `field_label` VARCHAR(255) NOT NULL,
  `value` TEXT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_submission_values_submission` (`submission_id`),
  KEY `fk_submission_values_field` (`field_id`),
  CONSTRAINT `fk_submission_values_submission`
    FOREIGN KEY (`submission_id`) REFERENCES `form_submissions` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_submission_values_field`
    FOREIGN KEY (`field_id`) REFERENCES `form_fields` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample seed form (inserted only if not already present)
INSERT INTO `forms` (`title`, `slug`, `description`, `status`)
SELECT 'Student Feedback Form', 'student-feedback-form', 'Collect feedback from students about courses, teachers, and campus facilities.', 'active'
WHERE NOT EXISTS (SELECT 1 FROM `forms` WHERE `slug` = 'student-feedback-form');

SET @sample_form_id = (SELECT `id` FROM `forms` WHERE `slug` = 'student-feedback-form' LIMIT 1);

INSERT INTO `form_fields` (`form_id`, `field_key`, `label`, `type`, `placeholder`, `options_json`, `is_required`, `sort_order`)
SELECT @sample_form_id, 'student_name', 'Student Full Name', 'text', 'Enter your full name', NULL, 1, 1
WHERE @sample_form_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `form_fields` WHERE `form_id` = @sample_form_id);

INSERT INTO `form_fields` (`form_id`, `field_key`, `label`, `type`, `placeholder`, `options_json`, `is_required`, `sort_order`)
SELECT @sample_form_id, 'student_email', 'Email Address', 'email', 'student@example.com', NULL, 1, 2
WHERE @sample_form_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `form_fields` WHERE `form_id` = @sample_form_id AND `field_key` = 'student_email');

INSERT INTO `form_fields` (`form_id`, `field_key`, `label`, `type`, `placeholder`, `options_json`, `is_required`, `sort_order`)
SELECT @sample_form_id, 'satisfaction_rating', 'Overall Satisfaction', 'radio', '', '["Excellent","Good","Average","Needs Improvement"]', 1, 3
WHERE @sample_form_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `form_fields` WHERE `form_id` = @sample_form_id AND `field_key` = 'satisfaction_rating');

INSERT INTO `form_fields` (`form_id`, `field_key`, `label`, `type`, `placeholder`, `options_json`, `is_required`, `sort_order`)
SELECT @sample_form_id, 'comments', 'Additional Comments', 'textarea', 'Share any suggestions or feedback...', NULL, 0, 4
WHERE @sample_form_id IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM `form_fields` WHERE `form_id` = @sample_form_id AND `field_key` = 'comments');
