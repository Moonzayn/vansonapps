-- setup.sql
CREATE DATABASE IF NOT EXISTS vansonapps;
USE vansonapps;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    avatar_color VARCHAR(7) DEFAULT '#6366f1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('inquiry', 'qris') NOT NULL,
    reference VARCHAR(100),
    bank_code VARCHAR(10),
    account_number VARCHAR(50),
    amount DECIMAL(15,2),
    status VARCHAR(50) DEFAULT 'pending',
    request_data TEXT,
    response_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE api_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    endpoint VARCHAR(255),
    method VARCHAR(10),
    request_body TEXT,
    response_body TEXT,
    http_code INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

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