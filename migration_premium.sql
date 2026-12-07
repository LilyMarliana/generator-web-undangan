-- INVITIA: fitur Premium (undangan otomatis oleh AI + hosting).
-- Jalankan SEKALI pada database aplikasi, setelah migration_edit_payment_fix.sql.

ALTER TABLE users
  MODIFY plan ENUM('free','pro','premium') NOT NULL DEFAULT 'free';

ALTER TABLE users
  ADD COLUMN premium_credits INT UNSIGNED NOT NULL DEFAULT 0 AFTER subscription_expires_at;

CREATE TABLE IF NOT EXISTS hosted_invitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  prompt_id INT UNSIGNED NOT NULL,
  slug VARCHAR(64) NOT NULL,
  status ENUM('queued','running','done','failed') NOT NULL DEFAULT 'queued',
  s3_key VARCHAR(255) NULL,
  model VARCHAR(64) NULL,
  error VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_slug (slug),
  KEY idx_user (user_id),
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
