<?php
// create.php
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/upload.php';

$errors = [];

// 配信サービス一覧を取得（ドロップダウン用）
try {
    $pdo = get_db_connection();
    $stmt = $pdo->query("SELECT id, name FROM streaming_services ORDER BY id ASC");
    $services = $stmt->fetchAll();
} catch (Exception $e) {
    exit('エラーが発生しました: ' . h($e->getMessage()));
}

// フォームが送信された場合の処理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 1. CSRFトークン検証
        $token = $_POST['csrf_token'] ?? '';
        if (!validate_csrf_token($token)) {
            throw new Exception('不正なリクエスト（CSRFエラー）です。');
        }

        // 2. 入力値の取得とバリデーション
        $title = trim($_POST['title'] ?? '');
        $streaming_service_id = filter_input(INPUT_POST, 'streaming_service_id', FILTER_VALIDATE_INT);
        $total_episodes = filter_input(INPUT_POST, 'total_episodes', FILTER_VALIDATE_INT);

        if (empty($title)) {
            $errors[] = 'タイトルを入力してください。';
        }
        if (!$streaming_service_id) {
            $errors[] = '配信サービスを選択してください。';
        }
        if ($total_episodes === false || $total_episodes < 1) {
            $errors[] = '全話数は1以上の数値を入力してください。';
        }

        // 3. 画像ファイルのアップロード処理
        $poster_path = '';
        if (isset($_FILES['poster']) && $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE) {
            $poster_path = upload_poster_image($_FILES['poster']);
        } else {
            $errors[] = 'ポスター画像を選択してください。';
        }

        // エラーがない場合はデータベースへ保存
        if (empty($errors)) {
            $sql = "INSERT INTO tickets (title, streaming_service_id, poster_path, total_episodes) 
                    VALUES (:title, :streaming_service_id, :poster_path, :total_episodes)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':title', $title, PDO::PARAM_STR);
            $stmt->bindValue(':streaming_service_id', $streaming_service_id, PDO::PARAM_INT);
            $stmt->bindValue(':poster_path', $poster_path, PDO::PARAM_STR);
            $stmt->bindValue(':total_episodes', $total_episodes, PDO::PARAM_INT);

            $stmt->execute();

            // 登録成功後、一覧画面へリダイレクト
            header('Location: index.php');
            exit;
        }

    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>新規チケット登録 - CinemaSheet</title>
    <style>
        body { font-family: sans-serif; margin: 20px; background-color: #f4f4f9; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { font-size: 1.5rem; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn { padding: 10px 20px; background: #28a745; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        .btn-back { display: inline-block; margin-bottom: 15px; color: #007bff; text-decoration: none; }
        .error-list { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="container">
    <a href="index.php" class="btn-back">← ダッシュボードに戻る</a>
    <h1>新規チケット登録</h1>

    <!-- エラーメッセージ表示 (XSS対策のエスケープ) -->
    <?php if (!empty($errors)): ?>
        <div class="error-list">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- 画像アップロードのため enctype="multipart/form-data" を指定 -->
    <form action="create.php" method="POST" enctype="multipart/form-data">
        <!-- CSRF対策: トークンを隠しフィールドで送信 -->
        <input type="hidden" name="csrf_token" value="<?= h(generate_csrf_token()) ?>">

        <div class="form-group">
            <label for="title">作品タイトル</label>
            <input type="text" id="title" name="title" value="<?= h($_POST['title'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="streaming_service_id">配信サービス</label>
            <select id="streaming_service_id" name="streaming_service_id" required>
                <option value="">選択してください</option>
                <?php foreach ($services as $service): ?>
                    <option value="<?= h($service['id']) ?>" <?= (($_POST['streaming_service_id'] ?? '') == $service['id']) ? 'selected' : '' ?>>
                        <?= h($service['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="total_episodes">全話数</label>
            <input type="number" id="total_episodes" name="total_episodes" min="1" value="<?= h($_POST['total_episodes'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="poster">ポスター画像 (JPG, PNG, GIF / 2MB以下)</label>
            <input type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/gif" required>
        </div>

        <button type="submit" class="btn">登録する</button>
    </form>
</div>

</body>
</html>