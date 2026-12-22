-- データベースの作成
CREATE DATABASE IF NOT EXISTS cinemasheet_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE cinemasheet_db;

-- 配信サブスクテーブル
CREATE TABLE IF NOT EXISTS streaming_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    logo_path VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- チケットテーブル[cite: 2]
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    streaming_service_id INT NOT NULL,
    title VARCHAR(100) NOT NULL,
    poster_path VARCHAR(255) NOT NULL,
    current_episode INT NOT NULL DEFAULT 0,
    total_episodes INT NOT NULL,
    rating INT DEFAULT NULL,
    review_comment TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (streaming_service_id) REFERENCES streaming_services(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 初期データ投入[cite: 2]
INSERT INTO streaming_services (name, logo_path) VALUES
('Netflix', 'assets/images/netflix.png'),
('Amazonプライム', 'assets/images/prime.png'),
('U-NEXT', 'assets/images/unext.png');