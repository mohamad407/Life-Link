-- LifeLink Campus: MySQL 8 / MariaDB 10.5+ schema (utf8mb4).
-- Run once: mysql -u root -p < database/schema.sql
-- Creates no sample or demo rows: all data comes from users.

CREATE DATABASE IF NOT EXISTS lifelink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lifelink;

CREATE TABLE IF NOT EXISTS users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(80)  NOT NULL,
    email          VARCHAR(190) NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    role           ENUM('student','admin') NOT NULL DEFAULT 'student',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    failed_logins  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until   DATETIME NULL,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS donors (
    user_id         INT UNSIGNED PRIMARY KEY,
    blood_group     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    city            VARCHAR(60)  NOT NULL,
    phone           VARCHAR(16)  NULL,
    consent_contact TINYINT(1)   NOT NULL DEFAULT 0,
    is_available    TINYINT(1)   NOT NULL DEFAULT 1,
    updated_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_donors_search (is_available, blood_group, city),
    CONSTRAINT fk_donors_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    kind        ENUM('lost','found') NOT NULL,
    title       VARCHAR(120) NOT NULL,
    description TEXT         NULL,
    category    ENUM('electronics','books','id-card','keys','bag','clothing','other') NOT NULL,
    location    VARCHAR(120) NOT NULL,
    image_path  VARCHAR(255) NULL,
    status      ENUM('open','resolved') NOT NULL DEFAULT 'open',
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_items_filter (status, kind, category, created_at),
    CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blood_requests (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    blood_group  ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    city         VARCHAR(60)  NOT NULL,
    hospital     VARCHAR(120) NOT NULL,
    contact      VARCHAR(120) NOT NULL,
    urgency      ENUM('critical','high','normal') NOT NULL DEFAULT 'high',
    status       ENUM('open','accepted','closed') NOT NULL DEFAULT 'open',
    accepted_by  INT UNSIGNED NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_requests_filter (status, blood_group, city),
    CONSTRAINT fk_requests_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_requests_donor FOREIGN KEY (accepted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
