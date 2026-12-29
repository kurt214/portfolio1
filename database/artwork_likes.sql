USE portfolio1;

-- Per-user artwork likes (so each user can only like once)
CREATE TABLE IF NOT EXISTS artwork_likes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    artwork_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_like (artwork_id, user_id),
    FOREIGN KEY (artwork_id) REFERENCES portfolios(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE
);
