-- 配信サブスクテーブル
CREATE TABLE IF NOT EXISTS streaming_services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    logo_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- チケットテーブル
CREATE TABLE IF NOT EXISTS tickets (
    id SERIAL PRIMARY KEY,
    streaming_service_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    poster_path VARCHAR(255) NOT NULL,
    current_episode INT NOT NULL DEFAULT 0,
    total_episodes INT NOT NULL,
    rating INT DEFAULT NULL,
    review_comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (streaming_service_id) REFERENCES streaming_services(id)
);

-- 初期データ投入（重複投入を防ぐなら必要に応じて調整）
INSERT INTO streaming_services (name, logo_path) VALUES
('Netflix', 'assets/images/netflix.png'),
('Amazonプライム', 'assets/images/prime.png'),
('U-NEXT', 'assets/images/unext.png');