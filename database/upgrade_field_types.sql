-- Run this migration if you already imported database/form_generator.sql earlier
USE `php_admin_panel`;

ALTER TABLE `form_fields`
  MODIFY COLUMN `type` ENUM(
    'text', 'textarea', 'number', 'email', 'date',
    'select', 'radio', 'checkbox',
    'file', 'image', 'signature', 'password', 'richtext', 'rating', 'url'
  ) NOT NULL DEFAULT 'text';
