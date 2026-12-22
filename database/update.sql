-- Run once, after schema.sql:  mysql -u root -p < database/update.sql
USE lifelink;

ALTER TABLE users
  ADD COLUMN firebase_uid VARCHAR(128) NULL;
ALTER TABLE users
  ADD UNIQUE KEY uq_users_firebase (firebase_uid);

CREATE TABLE IF NOT EXISTS messages (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id     INT UNSIGNED NOT NULL,
  recipient_id  INT UNSIGNED NOT NULL,
  body          VARCHAR(1000) NOT NULL,
  read_at       DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_messages_pair (sender_id, recipient_id, id),
  KEY idx_messages_inbox (recipient_id, read_at),
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rate_limits (
  bucket        CHAR(64) NOT NULL PRIMARY KEY,
  hits          INT UNSIGNED NOT NULL DEFAULT 0,
  window_start  INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_audit (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NOT NULL,
  action      VARCHAR(40)  NOT NULL,
  target_id   INT UNSIGNED NULL,
  ip          VARCHAR(45)  NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_admin (admin_id, created_at)
) ENGINE=InnoDB;

-- Approximate locations (about 1 km), optional
ALTER TABLE donors ADD COLUMN lat DECIMAL(5,2) NULL;
ALTER TABLE donors ADD COLUMN lng DECIMAL(6,2) NULL;
ALTER TABLE blood_requests ADD COLUMN lat DECIMAL(5,2) NULL;
ALTER TABLE blood_requests ADD COLUMN lng DECIMAL(6,2) NULL;
