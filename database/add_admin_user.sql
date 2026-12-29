USE `portfolio1`;

-- Add the admin account (password: admin123)
-- Generate hash: php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
INSERT IGNORE INTO `users`
    (`username`, `email`, `password_hash`, `referral_code`, `role`, `is_active`)
VALUES (
    'admin',
    'admin@justyourmel.com',
    '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B9bd/C2',
    'ADMIN001',
    'admin',
    1
);
-- Note: hash above = password_hash('admin123', PASSWORD_DEFAULT)
-- You can verify/regenerate:  php -r "echo password_hash('admin123', PASSWORD_DEFAULT);"
