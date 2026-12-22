<?php
// delete_ticket.php
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/config/database.php';

// POSTリクエスト以外は受け付けない（URL直打ちなどのGETアクセスを遮断）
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

    // 3. データベースから削除処理（プリペアドステートメント）
    $pdo = get_db_connection();
    $sql = "DELETE FROM tickets WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    // 削除完了後、一覧画面へリダイレクト
    header('Location: index.php');
    exit;

} catch (Exception $e) {
    // エラー時はメッセージを表示して停止
    exit(h($e->getMessage()));
}