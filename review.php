<?php
// review.php
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/config/database.php';

$pdo = get_db_connection();
$errors = [];

// GETパラメータからチケットIDを取得
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: index.php');
    exit;
}

// フォーム送信時の更新処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // CSRFトークン検証
        $token = $_POST['csrf_token'] ?? '';
        if (!validate_csrf_token($token)) {
            throw new Exception('不正なリクエスト（CSRFエラー）です。');
        }

        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
        $review_comment = trim($_POST['review_comment'] ?? '');

        // データベースの更新処理 (ticketsテーブルの rating, review_comment を更新)
        $sql = "UPDATE tickets 
                SET rating = :rating, review_comment = :review_comment 
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':rating', $rating !== false ? $rating : null, PDO::PARAM_INT);
        $stmt->bindValue(':review_comment', $review_comment, PDO::PARAM_STR);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        // 更新後、一覧画面へリダイレクト
        header('Location: index.php');
        exit;

    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}

// 初期表示用に該当チケットの情報を取得
$sql = "SELECT * FROM tickets WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$ticket = $stmt->fetch();

if (!$ticket) {
    exit('指定されたチケットが見つかりません。');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>感想の登録・編集 - CinemaSheet</title>
    <style>
        body { font-family: sans-serif; margin: 20px; background-color: #f0f8ff; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { font-size: 1.3rem; margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, textarea { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        textarea { height: 120px; resize: vertical; }
        .btn { padding: 10px 20px; background: #4783fd; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .btn-back { display: inline-block; margin-bottom: 15px; color: #007bff; text-decoration: none; }
        .error-list { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="container">
    <a href="index.php" class="btn-back">← ダッシュボードに戻る</a>
    <h1>「<?= h($ticket['title']) ?>」の感想を編集</h1>

    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="review.php?id=<?= h($ticket['id']) ?>" method="POST">
        <input type="hidden" name="csrf_token" value="<?= h(generate_csrf_token()) ?>">

        <div class="form-group">
            <label for="rating">評価 (5段階)</label>
            <select id="rating" name="rating">
                <option value="">選択しない</option>
                <?php for ($i = 5; $i >= 1; $i--): ?>
                    <option value="<?= $i ?>" <?= ($ticket['rating'] == $i) ? 'selected' : '' ?>>
                        <?= str_repeat('★', $i) ?> (<?= $i ?>)
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="review_comment">感想・レビュー</label>
            <textarea id="review_comment" name="review_comment" placeholder="作品の感想を自由に入力してください"><?= h($ticket['review_comment'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn">保存する</button>
    </form>
</div>

</body>
</html>