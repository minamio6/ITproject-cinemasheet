<?php
// update_progress.php
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/config/database.php';

// POSTリクエスト以外は受け付けない
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

try {
    // 1. CSRFトークン検証
    $token = $_POST['csrf_token'] ?? '';
    if (!validate_csrf_token($token)) {
        throw new Exception('不正なリクエスト（CSRFエラー）です。');
    }

    // 2. IDの取得と検証
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        throw new Exception('無効なIDです。');
    }

    // 3. 全話数を超えないように進捗を1増やす更新処理（SQLインジェクション対策済み）
    $pdo = get_db_connection();
    $sql = "UPDATE tickets 
            SET watched_episodes = LEAST(watched_episodes + 1, total_episodes) 
            WHERE id = :id";
            
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    // 更新完了後、一覧画面へリダイレクト
    header('Location: index.php');
    exit;

} catch (Exception $e) {
    exit('エラーが発生しました: ' . h($e->getMessage()));
}