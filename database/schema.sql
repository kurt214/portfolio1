-- Use your database 'portfolio1'
USE portfolio1;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    referral_code VARCHAR(50) UNIQUE,
    full_name VARCHAR(100),
    avatar_url VARCHAR(500),
    role ENUM('client', 'artist', 'admin') DEFAULT 'client',
    discount_balance DECIMAL(10,2) DEFAULT 0.00,
    bio TEXT,
    discord_username VARCHAR(100),
    social_links JSON,
    preferences JSON,
    email_verified BOOLEAN DEFAULT FALSE,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_users_email (email),
    INDEX idx_users_username (username),
    INDEX idx_users_referral_code (referral_code)
);

-- Insert demo user (password: password123)
INSERT IGNORE INTO users (username, email, password_hash, referral_code, role) 
VALUES (
    'demo', 
    'demo@example.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'DEMO123',
    'admin'
);

-- Insert a test artist user (password: password123)
INSERT IGNORE INTO users (username, email, password_hash, referral_code, role) 
VALUES (
    'artist', 
    'artist@example.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'ARTIST456',
    'artist'
);

-- Insert a test client user (password: password123)
INSERT IGNORE INTO users (username, email, password_hash, referral_code, role) 
VALUES (
    'client', 
    'client@example.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    'CLIENT789',
    'client'
);

-- Create portfolios table (for Phase 2)
CREATE TABLE IF NOT EXISTS portfolios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    tags JSON,
    image_url VARCHAR(500) NOT NULL,
    thumbnail_url VARCHAR(500),
    featured BOOLEAN DEFAULT FALSE,
    published BOOLEAN DEFAULT TRUE,
    views INT DEFAULT 0,
    likes INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_portfolios_user_id (user_id),
    INDEX idx_portfolios_category (category),
    INDEX idx_portfolios_featured (featured)
);

-- Create commissions table (for Phase 2)
CREATE TABLE IF NOT EXISTS commissions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    client_id INT NOT NULL,
    artist_id INT NOT NULL,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    service_type VARCHAR(50) NOT NULL,
    package VARCHAR(50),
    title VARCHAR(200),
    description TEXT NOT NULL,
    price_estimate DECIMAL(10,2),
    final_price DECIMAL(10,2),
    status ENUM('pending', 'accepted', 'in_progress', 'revision', 'completed', 'delivered', 'cancelled') DEFAULT 'pending',
    reference_images JSON,
    notes TEXT,
    deadline DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (artist_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_commissions_client_id (client_id),
    INDEX idx_commissions_artist_id (artist_id),
    INDEX idx_commissions_status (status)
);

-- Create referrals table (for Phase 2)
CREATE TABLE IF NOT EXISTS referrals (
    id INT PRIMARY KEY AUTO_INCREMENT,
    referrer_id INT NOT NULL,
    referred_id INT NOT NULL,
    referral_code VARCHAR(50) NOT NULL,
    status ENUM('pending', 'completed') DEFAULT 'pending',
    discount_amount DECIMAL(10,2) DEFAULT 10.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    used_at TIMESTAMP NULL,
    
    FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (referred_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uk_referrals_pair (referrer_id, referred_id),
    INDEX idx_referrals_referrer_id (referrer_id),
    INDEX idx_referrals_referral_code (referral_code)
);