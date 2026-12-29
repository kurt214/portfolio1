USE portfolio1;

-- Update users table with additional fields if not exists
ALTER TABLE users ADD COLUMN IF NOT EXISTS full_name VARCHAR(100);
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(500);
ALTER TABLE users ADD COLUMN IF NOT EXISTS bio TEXT;
ALTER TABLE users ADD COLUMN IF NOT EXISTS discord_username VARCHAR(100);
ALTER TABLE users ADD COLUMN IF NOT EXISTS social_links JSON;
ALTER TABLE users ADD COLUMN IF NOT EXISTS preferences JSON;
ALTER TABLE users ADD COLUMN IF NOT EXISTS email_verified BOOLEAN DEFAULT FALSE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_login TIMESTAMP NULL;
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active BOOLEAN DEFAULT TRUE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Create activity logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_activity_logs_user_id (user_id),
    INDEX idx_activity_logs_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample commission data for testing
INSERT IGNORE INTO commissions (client_id, artist_id, order_number, service_type, package, title, description, price_estimate, status, created_at) VALUES
(3, 2, 'ORD-2024-001', 'character_art', 'premium', 'Fantasy Warrior Commission', 'A detailed fantasy warrior character with armor and weapon', 150.00, 'completed', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 2, 'ORD-2024-002', 'illustration', 'standard', 'Forest Scene Illustration', 'A beautiful forest scene with magical creatures', 80.00, 'in_progress', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 2, 'ORD-2024-003', 'chibi_art', 'standard', 'Chibi Portrait', 'Cute chibi style portrait of their character', 50.00, 'pending', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- Insert sample referrals
INSERT IGNORE INTO referrals (referrer_id, referred_id, referral_code, status, discount_amount, created_at) VALUES
(3, 4, 'REF-2024-001', 'completed', 10.00, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 5, 'REF-2024-002', 'pending', 10.00, DATE_SUB(NOW(), INTERVAL 5 DAY));