<?php
// functions/helpers.php

// セッションが開始されていない場合は開始する
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * XSS対策用エスケープ関数
 */
function h(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * CSRFトークンの生成
 */
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRFトークンの検証
 */
function validate_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    // hash_equals を使用してタイム攻撃を防ぎつつ安全に比較する
    return hash_equals($_SESSION['csrf_token'], $token);
}