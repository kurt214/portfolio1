USE portfolio1;

CREATE TABLE IF NOT EXISTS testimonials (
    id          INT PRIMARY KEY AUTO_INCREMENT,
    user_id     INT NOT NULL,
    rating      TINYINT NOT NULL DEFAULT 5,
    content     TEXT NOT NULL,
    is_approved TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_testi_user (user_id),
    INDEX idx_testi_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
