CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  session_token CHAR(64) NULL,
  default_mantra_name VARCHAR(100) NULL,
  created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mantras (
  id      INT AUTO_INCREMENT PRIMARY KEY,
  name    VARCHAR(100) NOT NULL,
  user_id INT NULL
);
-- Migration for pre-existing tables (MySQL has no ADD COLUMN IF NOT EXISTS); idempotent.
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mantras' AND COLUMN_NAME = 'user_id');
SET @q = IF(@c = 0, 'ALTER TABLE mantras ADD COLUMN user_id INT NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
SET @c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'default_mantra_name');
SET @q = IF(@c = 0, 'ALTER TABLE users ADD COLUMN default_mantra_name VARCHAR(100) NULL', 'SELECT 1');
PREPARE st FROM @q; EXECUTE st; DEALLOCATE PREPARE st;
INSERT INTO mantras (id, name) SELECT 1, 'Default'
  WHERE NOT EXISTS (SELECT 1 FROM mantras WHERE id = 1);

CREATE TABLE IF NOT EXISTS auth_attempts (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  rkey       VARCHAR(64) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rkey_time (rkey, created_at)
);

CREATE TABLE IF NOT EXISTS daily_counts (
  user_id   INT NOT NULL,
  mantra_id INT NOT NULL DEFAULT 1,
  day       DATE NOT NULL,
  count     BIGINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id, mantra_id, day),
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  FOREIGN KEY (mantra_id) REFERENCES mantras(id)
);

-- Tracks which schema.sql version has been applied (see ensure_schema()).
CREATE TABLE IF NOT EXISTS nj_meta (
  k VARCHAR(32) PRIMARY KEY,
  v VARCHAR(64) NOT NULL
);
