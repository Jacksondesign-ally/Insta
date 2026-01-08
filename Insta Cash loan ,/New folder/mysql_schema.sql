CREATE DATABASE IF NOT EXISTS insta CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE insta;

CREATE TABLE IF NOT EXISTS clients (
  id VARCHAR(16) PRIMARY KEY,
  name VARCHAR(255),
  email VARCHAR(255) UNIQUE,
  phone VARCHAR(50),
  password VARCHAR(255),
  rating INT,
  docs_id TEXT,
  docs_bank TEXT,
  docs_face TEXT,
  session VARCHAR(64)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) UNIQUE,
  password VARCHAR(255),
  session VARCHAR(64)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS loans (
  id VARCHAR(20) PRIMARY KEY,
  client_id VARCHAR(16),
  amount DECIMAL(12,2),
  status VARCHAR(32),
  repayment_date DATE,
  approved_at BIGINT NULL,
  paid TINYINT(1) DEFAULT 0,
  purpose TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_loans_client (client_id),
  INDEX idx_loans_status (status),
  CONSTRAINT fk_loans_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS finance_income (
  id INT AUTO_INCREMENT PRIMARY KEY,
  amount DECIMAL(12,2),
  date DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS finance_expense (
  id INT AUTO_INCREMENT PRIMARY KEY,
  amount DECIMAL(12,2),
  date DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS staff (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255),
  role VARCHAR(255),
  date DATETIME
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
