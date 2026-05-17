-- ═══════════════════════════════
-- Центр развития детей — MySQL
-- ═══════════════════════════════

CREATE DATABASE IF NOT EXISTS child_center
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE child_center;

CREATE TABLE IF NOT EXISTS users (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  login       VARCHAR(64)  NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,
  fio         VARCHAR(255) NOT NULL,
  phone       VARCHAR(20)  NOT NULL,
  email       VARCHAR(255) NOT NULL UNIQUE,
  is_admin    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS applications (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  user_id     INT NOT NULL,
  club        VARCHAR(128) NOT NULL,
  child_age   TINYINT      NOT NULL,
  start_date  VARCHAR(10)  NOT NULL,
  payment     ENUM('cash','online') NOT NULL,
  status      ENUM('new','enrolled','attending','completed') NOT NULL DEFAULT 'new',
  paid        TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  app_id      INT NOT NULL,
  stars       TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
  text        TEXT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (app_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (login, password, fio, phone, email, is_admin)
SELECT 'Admin', MD5('ChildCenter'), 'Администратор', '89990000000', 'admin@cdc.ru', 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE login = 'Admin');
