セキュア実装手順書（CinemaSheet）サポートレベル：レベル1（初心者向け・穴埋め形式）1. 環境構築・データベース準備まずはデータベースとテーブルを作成します。手順 1-1: SQLファイルの作成と実行sql/schema.sql に以下のコードを記述し、phpMyAdmin等で実行してデータベース（cinemasheet_db）を構築します。  SQL-- データベースの作成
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
2. 共通機能の実装（セキュリティ基盤）手順 2-1: DB接続処理（config/database.php）PDOを使用して安全にデータベースへ接続します。エラー発生時は生のエラーを出さず、汎用メッセージを表示します。  PHP<?php
// config/database.php

define('DB_HOST', 'localhost');
define('DB_NAME', 'cinemasheet_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function get_db_connection() {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    
    try {
        // TODO: PDOインスタンスを生成してください
        // ヒント: $pdo = new PDO($dsn, DB_USER, DB_PASS, [...オプション...]);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // エラー時に例外を投げる[cite: 2]
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false // エミュレーションを無効化（SQLi対策）[cite: 2]
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // 生のエラーメッセージを出力せず、安全なエラー表示をする
        error_log($e->getMessage()); // ログにだけ記録
        exit('データベース接続エラーが発生しました。');
    }
}
手順 2-2: セキュリティヘルパー関数（functions/helpers.php）XSS（クロスサイトスクリプティング）対策とCSRF（クロスサイトリクエストフォージェリ）対策を実装します。  PHP<?php
// functions/helpers.php

// セッションを開始[cite: 2]
if (session_status() === PHP_SESSION_NONE) {
    // HttpOnly属性を有効化してセッションハイジャックを防止[cite: 2]
    ini_set('session.cookie_httponly', 1);
    session_start();
}

/**
 * XSS対策エスケープ関数
 */
function h($str) {
    if ($str === null) return '';
    // TODO: htmlspecialchars を使ってエスケープ処理を完成させてください
    // ヒント: return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    return htmlspecialchars(/* TODO: ここに処理を記述 */);
}

/**
 * CSRFトークン生成関数[cite: 2]
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        // 暗号学的に安全なランダムバイトを生成[cite: 2]
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));[cite: 2]
    }
    return $_SESSION['csrf_token'];
}

/**
 * CSRFトークン検証関数[cite: 2]
 */
function validate_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    // TODO: hash_equals() を使って安全にトークンを比較してください[cite: 2]
    // ヒント: return hash_equals($_SESSION['csrf_token'], $token);
    return /* TODO: ここに比較処理を記述 */;
}
3. ファイルアップロード処理手順 3-1: 画像バリデーション・保存（functions/upload.php）安全にポスター画像をアップロードするための処理です[cite: 2]。PHP<?php
// functions/upload.php

function upload_poster_image($file) {
    // 1. エラーチェック
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('画像のアップロードに失敗しました。');
    }

    // 2. ファイルサイズチェック（2MB上限）[cite: 2]
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('ファイルサイズは2MB以下にしてください。');
    }

    // 3. 画像形式（MIMEタイプ）チェック[cite: 2]
    $image_type = exif_imagetype($file['tmp_name']);[cite: 2]
    $allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
    
    // TODO: in_array() を使い、$image_type が $allowed_types に含まれているかチェックしてください
    if (!in_array(/* TODO: 引数を記述 */)) {
        throw new Exception('許可されていない画像形式です（JPG, PNG, GIFのみ可）。');
    }

    // 4. ランダムファイル名の生成（ファイル名重複・スクリプト実行の防止）
    $extension = image_type_to_extension($image_type);
    $filename = uniqid('poster_', true) . $extension;[cite: 2]
    $upload_path = __DIR__ . '/../uploads/' . $filename;

    // 5. ディレクトリ移動
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        throw new Exception('ファイルの保存に失敗しました。');
    }

    return 'uploads/' . $filename;
}
4. データ操作処理（POST通信）手順 4-1: 新規チケット登録（create.php）フォームからの送信を受け取り、プリペアドステートメントを使って保存します[cite: 1, 2]。PHP<?php
// create.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/functions/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('不正なアクセスです');
}

// CSRF検証[cite: 2]
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    exit('正規の画面から送信してください（CSRF検証エラー）');
}

try {
    // 入力値の取得
    $title = trim($_POST['title'] ?? '');
    $streaming_service_id = (int)($_POST['streaming_service_id'] ?? 0);
    $total_episodes = (int)($_POST['total_episodes'] ?? 0);

    // 画像のアップロード処理
    $poster_path = upload_poster_image($_FILES['poster_image'] ?? null);

    // DB保存
    $pdo = get_db_connection();
    
    // TODO: プリペアドステートメント用SQLを作成（:title, :streaming_service_id, :poster_path, :total_episodes をプレースホルダにする）[cite: 1, 2]
    $sql = "INSERT INTO tickets (title, streaming_service_id, poster_path, total_episodes) 
            VALUES (:title, :streaming_service_id, :poster_path, :total_episodes)";
            
    $stmt = $pdo->prepare($sql);
    
    // TODO: bindValue を使用して値をバインドしてください[cite: 2]
    $stmt->bindValue(':title', $title, PDO::PARAM_STR);
    $stmt->bindValue(':streaming_service_id', $streaming_service_id, PDO::PARAM_INT);
    $stmt->bindValue(':poster_path', $poster_path, PDO::PARAM_STR);
    $stmt->bindValue(':total_episodes', $total_episodes, PDO::PARAM_INT);

    $stmt->execute();

    // PRGパターン：処理完了後にダッシュボードへリダイレクト[cite: 2]
    header('Location: index.php');
    exit();

} catch (Exception $e) {
    exit('エラー: ' . h($e->getMessage()));
}
手順 4-2: 視聴進捗更新（update_progress.php）「+1話」ボタンを押したときにエピソード数を加算します[cite: 1, 2]。PHP<?php
// update_progress.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('不正なアクセスです');
}

// CSRF検証[cite: 2]
if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
    exit('CSRF検証エラー');
}

$ticket_id = (int)($_POST['ticket_id'] ?? 0);

if ($ticket_id > 0) {
    $pdo = get_db_connection();
    
    // 現在の話数を+1するUPDATE文（総話数を超えないように制御）
    $sql = "UPDATE tickets 
            SET current_episode = LEAST(current_episode + 1, total_episodes) 
            WHERE id = :id";
            
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $ticket_id, PDO::PARAM_INT);
    $stmt->execute();
}

// PRGパターン[cite: 2]
header('Location: index.php');
exit();
5. 表示画面の実装手順 5-1: ダッシュボード（index.php）チケットの一覧表示と各入力フォームを出力します[cite: 1, 2]。PHP<?php
// index.php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/functions/helpers.php';

$pdo = get_db_connection();

// チケット一覧とサブスク情報を取得
$sql = "SELECT t.*, s.name AS service_name, s.logo_path 
        FROM tickets t 
        JOIN streaming_services s ON t.streaming_service_id = s.id 
        ORDER BY t.created_at DESC";
$tickets = $pdo->query($sql)->fetchAll();

// サブスク一覧を取得（フォーム用）
$services = $pdo->query("SELECT * FROM streaming_services")->fetchAll();

// CSRFトークンの生成[cite: 2]
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>CinemaSheet - ダッシュボード</title>
</head>
<body>
    <h1>🎬 CinemaSheet</h1>

    <!-- 新規チケット登録フォーム[cite: 1, 2] -->
    <h2>新規チケット登録</h2>
    <form action="create.php" method="POST" enctype="multipart/form-data">
        <!-- CSRFトークンを隠しフィールドで送信[cite: 2] -->
        <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
        
        <div>
            <label>タイトル:</label>
            <input type="text" name="title" required>
        </div>
        <div>
            <label>配信サービス:</label>
            <select name="streaming_service_id" required>
                <?php foreach ($services as $service): ?>
                    <!-- TODO: h() 関数を使って安全にエスケープ出力してください[cite: 1, 2] -->
                    <option value="<?php echo h($service['id']); ?>">
                        <?php echo h($service['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>全話数:</label>
            <input type="number" name="total_episodes" min="1" required>
        </div>
        <div>
            <label>ポスター画像:</label>
            <input type="file" name="poster_image" accept="image/*" required>
        </div>
        <button type="submit">登録する</button>
    </form>

    <hr>

    <!-- チケット一覧表示[cite: 1] -->
    <h2>視聴中チケット一覧</h2>
    <div style="display: flex; gap: 20px; flex-wrap: wrap;">
        <?php foreach ($tickets as $ticket): ?>
            <div style="border: 1px solid #ccc; padding: 15px; width: 200px;">
                <!-- TODO: 表示部分で h() エスケープ漏れがないか確認してください[cite: 1, 2] -->
                <img src="<?php echo h($ticket['poster_path']); ?>" alt="Poster" style="width: 100%;">
                <h3><?php echo h($ticket['title']); ?></h3>
                <p>配信: <?php echo h($ticket['service_name']); ?></p>
                <p>進捗: <?php echo h($ticket['current_episode']); ?> / <?php echo h($ticket['total_episodes']); ?> 話</p>
                
                <!-- +1話カウントアップボタン[cite: 1] -->
                <form action="update_progress.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                    <input type="hidden" name="ticket_id" value="<?php echo h($ticket['id']); ?>">
                    <button type="submit">+1話 視聴</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>