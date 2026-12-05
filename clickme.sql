-- CLICK ME database installation (MySQL 5.7+ / MariaDB 10.3+)
CREATE DATABASE IF NOT EXISTS clickme CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clickme;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  reset_token CHAR(64) NULL,
  reset_expires DATETIME NULL,
  last_bonus_date DATE NULL,
  ip VARCHAR(45) NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS wallets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  currency ENUM('USD','LKR') NOT NULL,
  balance DECIMAL(18,4) NOT NULL DEFAULT 0,
  UNIQUE KEY uw (user_id, currency),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS transactions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  currency ENUM('USD','LKR') NOT NULL,
  type VARCHAR(30) NOT NULL,
  amount DECIMAL(18,4) NOT NULL,
  balance_after DECIMAL(18,4) NOT NULL,
  description VARCHAR(255) NULL,
  reference VARCHAR(60) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (user_id, created_at), KEY (type),
  UNIQUE KEY uref (type, reference),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS rewards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  amount_usd DECIMAL(10,4) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS advertisements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  provider VARCHAR(60) NOT NULL DEFAULT 'custom',
  ad_code MEDIUMTEXT NULL,
  video_url VARCHAR(500) NULL,
  duration INT UNSIGNED NOT NULL DEFAULT 30,
  status ENUM('active','paused') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tasks (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  ad_id INT UNSIGNED NOT NULL,
  reward_id INT UNSIGNED NOT NULL,
  daily_limit INT UNSIGNED NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (ad_id) REFERENCES advertisements(id) ON DELETE CASCADE,
  FOREIGN KEY (reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ad_views (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  task_id INT UNSIGNED NOT NULL,
  token CHAR(64) NOT NULL UNIQUE,
  reward_usd DECIMAL(10,4) NOT NULL,
  status ENUM('pending','completed','expired','rejected') NOT NULL DEFAULT 'pending',
  ip VARCHAR(45) NULL,
  started_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  KEY (user_id, status), KEY (task_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS withdrawals (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  currency ENUM('USD','LKR') NOT NULL,
  amount DECIMAL(18,4) NOT NULL,
  usd_value DECIMAL(18,4) NOT NULL,
  method VARCHAR(40) NOT NULL,
  account_holder VARCHAR(120) NOT NULL,
  bank_name VARCHAR(120) NOT NULL,
  account_number VARCHAR(50) NOT NULL,
  branch VARCHAR(120) NOT NULL,
  status ENUM('pending','processing','approved','rejected','completed') NOT NULL DEFAULT 'pending',
  admin_note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  KEY (user_id), KEY (status),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  name VARCHAR(60) PRIMARY KEY,
  value TEXT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  username VARCHAR(60) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (ip), KEY (username)
) ENGINE=InnoDB;

-- Administrator account (password stored as bcrypt hash only)
INSERT INTO admin_users (username, password_hash) VALUES ('DEXTER_Fx_', '$2y$12$lanqXOEHm4cqK65QFa74F.Du3A0oULvRoHeTIpbB/F6trFepDG8ty')
  ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash);

INSERT INTO settings (name, value) VALUES
 ('site_name','CLICK ME'),
 ('usd_lkr','300'),
 ('conversion_fee_percent','0'),
 ('min_withdrawal_usd','200'),
 ('daily_bonus_usd','0.10'),
 ('max_daily_ads','20'),
 ('registration_open','1'),
 ('ad_test_mode','0'),
 ('ad_secret','16780b82555669a76b77ef4f67463a38e245bc4722496008'),
 ('mail_from','no-reply@example.com')
ON DUPLICATE KEY UPDATE name=name;

INSERT INTO rewards (id,name,amount_usd) VALUES (1,'Standard ad',0.18),(2,'Premium ad',0.28)
 ON DUPLICATE KEY UPDATE name=name;
INSERT INTO advertisements (id,title,provider,duration,status) VALUES
 (1,'Sample Rewarded Ad A','custom',30,'active'),(2,'Sample Rewarded Ad B','custom',45,'active')
 ON DUPLICATE KEY UPDATE title=title;
INSERT INTO tasks (id,title,description,ad_id,reward_id,daily_limit) VALUES
 (1,'Watch a Standard Ad','Watch the full ad to earn /bin/bash.18',1,1,5),
 (2,'Watch a Premium Ad','Watch the full ad to earn /bin/bash.28',2,2,5)
 ON DUPLICATE KEY UPDATE title=title;
