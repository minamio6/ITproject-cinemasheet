<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_NAME', 'cinemasheet_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function get_db_connection() {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        exit('データベース接続エラーが発生しました。');
    }
}