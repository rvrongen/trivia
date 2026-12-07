-- Optioneel: handmatige installatie van het databaseschema voor MySQL/MariaDB.
-- De applicatie maakt deze tabellen ook automatisch aan bij de eerste request.

CREATE DATABASE IF NOT EXISTS trivia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE trivia;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  text VARCHAR(400) NOT NULL,
  option1 VARCHAR(160) NOT NULL,
  option2 VARCHAR(160) NOT NULL,
  option3 VARCHAR(160) NOT NULL,
  option4 VARCHAR(160) NOT NULL,
  correct TINYINT NOT NULL,
  explanation VARCHAR(600) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at BIGINT NOT NULL,
  INDEX idx_questions_category (category_id),
  CONSTRAINT fk_questions_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS games (
  id VARCHAR(36) PRIMARY KEY,
  created_at BIGINT NOT NULL,
  payload MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
