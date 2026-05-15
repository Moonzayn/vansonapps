-- database.sql — Complete database & tables setup
-- Jalankan sekali untuk setup awal

CREATE DATABASE IF NOT EXISTS vansonapps;
USE vansonapps;

-- ===================== USERS =====================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    avatar_color VARCHAR(7) DEFAULT '#6366f1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== TRANSACTIONS =====================
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('inquiry', 'qris') NOT NULL,
    reference VARCHAR(100) DEFAULT NULL,
    bank_code VARCHAR(10) DEFAULT NULL,
    account_number VARCHAR(50) DEFAULT NULL,
    amount DECIMAL(15,2) DEFAULT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    request_data TEXT,
    response_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== API LOGS =====================
CREATE TABLE IF NOT EXISTS api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    endpoint VARCHAR(255) DEFAULT NULL,
    method VARCHAR(10) DEFAULT NULL,
    request_body TEXT,
    response_body TEXT,
    http_code INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== PROJECTS (Project Management) =====================
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id VARCHAR(20) NOT NULL,
    name VARCHAR(255) NOT NULL,
    merchant VARCHAR(255) DEFAULT '',
    balance DECIMAL(15,2) DEFAULT 0.00,
    pending_balance DECIMAL(15,2) DEFAULT 0.00,
    total_balance DECIMAL(15,2) DEFAULT 0.00,
    status VARCHAR(50) DEFAULT 'Active',
    category VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY (project_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== IMPORT HISTORY (for projects) =====================
CREATE TABLE IF NOT EXISTS import_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    total_rows INT DEFAULT 0,
    new_projects INT DEFAULT 0,
    updated_projects INT DEFAULT 0,
    imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== GROSS MONTHLY PROJECTS =====================
CREATE TABLE IF NOT EXISTS gross_monthly_projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id VARCHAR(20) NOT NULL,
    total_ref INT DEFAULT 0,
    total_amount DECIMAL(20,2) DEFAULT 0.00,
    avg_amount DECIMAL(20,2) DEFAULT 0.00,
    peak_daily_amount DECIMAL(20,2) DEFAULT 0.00,
    peak_date DATETIME DEFAULT NULL,
    qris VARCHAR(10) DEFAULT NULL,
    fee_qris DECIMAL(5,2) DEFAULT NULL,
    period_month VARCHAR(7) DEFAULT NULL,
    gross_agent DECIMAL(20,2) DEFAULT 0.00,
    gross_platform DECIMAL(20,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_project_period (project_id, period_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== GROSS MONTHLY IMPORT HISTORY =====================
CREATE TABLE IF NOT EXISTS gross_monthly_import_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) DEFAULT NULL,
    total_rows INT DEFAULT 0,
    imported_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===================== COMPANY ACCOUNTS (Rekening PT) =====================
CREATE TABLE IF NOT EXISTS company_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    company VARCHAR(100) NOT NULL,
    bank_name VARCHAR(100) NOT NULL,
    account_name VARCHAR(200) NOT NULL,
    account_number VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO company_accounts (company, bank_name, account_name, account_number) VALUES
('PT DYT', 'AGI', 'DHANATYARA TEKNOLOGI NUSANTARA', '5310235214'),
('PT SUAS', 'BRI', 'PT SUAS PERSAKAM MANDIRI', '119401000409305'),
('PT SUAS', 'AGI', 'SUAS PERSAKAM MANDIRI', '5310244921'),
('PT NOVUS', 'BUON', 'PT NOVUS TEKNOLOGI GLOBAL', '10130788382');
