<?php
// index.php
require_once __DIR__ . '/functions/helpers.php';
require_once __DIR__ . '/config/database.php';

try {
    $pdo = get_db_connection();

    // チケット一覧の取得（t.id を明示して作成日時の降順で取得）
    $sql = "SELECT t.id, t.title, t.poster_path, t.watched_episodes, t.total_episodes, t.rating, t.review_comment, t.created_at, s.name AS service_name 
            FROM tickets t 
            LEFT JOIN streaming_services s ON t.streaming_service_id = s.id 
            ORDER BY t.id DESC";
    $stmt = $pdo->query($sql);
    $tickets = $stmt->fetchAll();

} catch (Exception $e) {
    exit('エラーが発生しました: ' . h($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Yomogi&display=swap">
    <title>CinemaSheet🍿˖✧</title>
    <style>
        body { font-family:'Yomogi', cursive; margin: 20px; background-color: #f0f8ff; }
        h1 { color: #333; }
        .nav { margin-bottom: 20px; }
        .btn { padding: 8px 16px; background: #4783fd; color: #fff; text-decoration: none; border-radius: 4px; }
        .btn-plus { background: #a2d0f3; color: #485b9d; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; }
        .btn-delete { background: #fcaab0; color: #cc4b5a; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 0.85rem; }
        .ticket-list { display: flex; flex-wrap: wrap; gap: 20px; }

        /* === チケット風カード本体 === */
        .card {
            position: relative;
            background-color: #fff;
            width: 520px;
            height: 180px;
            max-width: 100%;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            padding: 15px 15px 15px 55px; /* 左側に凹み・点線用の余白を確保 */
            box-sizing: border-box;
            overflow: hidden;
            color: #454545;

            transition: background 0.8s ease, 
                border-color 0.8s ease, 
                box-shadow 0.8s ease, 
                color 0.8s ease, 
                transform 0.3s ease;
        }

        /* 上下の丸い凹み */
        .card::before, .card::after {
            content: "";
            z-index: 10;
            position: absolute;
            left: 32px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: #f1f1f1; /* 背景色と同化させて凹みを表現 */
        }
        .card::before { top: -8px; }
        .card::after { bottom: -8px; }

        /* 縦の切り取り点線 */
        .ticket-dots {
            z-index: 10;
            position: absolute;
            left: 39px;
            top: 15px;
            bottom: 15px;
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .ticket-dots li {
            width: 2px;
            height: 4px;
            background-color: #f1f1f1;
            border-radius: 1px;
        }

        /* ホバーで広がる背景サークル */
        .hover-bg {
            position: absolute;
            right: -20px;
            bottom: -20px;
            width: 60px;
            height: 60px;
            background-color: #bce8fd; /* マルから広がるやつ */
            border-radius: 50%;
            z-index: 1;
            transition: transform 0.5s ease;
            pointer-events: none;
        }

        .card:hover .hover-bg {
            transform: scale(16.5); /* ホバーで背景全体に広がる */
        }

        /* === 中身のレイアウト領域（z-indexで背景より上に設定） === */
        .card-body-wrapper {
            position: relative;
            z-index: 2;
            display: flex;
            gap: 17px;
            align-items: center;
            width: 100%;
        }

        /* 画像表示 (白黒 ➔ ホバーでカラー化) */
        .card img, .no-image {
            width: 100px;
            height: 120px;
            object-fit: cover;
            border-radius: 4px;
            display: block;
            flex-shrink: 0;
            filter: grayscale(100%);
            transition: filter 0.3s ease;
        }
        .no-image {
            background: #eee;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #888;
            font-size: 0.85rem;
        }

        .card:hover img,
        .card:hover .no-image {
            filter: grayscale(0%);
        }

        /* テキストエリア */
        .card-body {
            flex: 1;
            min-width: 0;
        }

        .card h3 {
            margin: 0 0 10px 0;
            font-size: 1.1rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #454545;
            transition: color 0.3s ease;
        }

        .card p {
            margin: 5px 0;
            color: #666;
            font-size: 0.9rem;
            transition: color 0.3s ease;
        }

        /* ホバー時にテキストの色を反転 */
        .card:hover h3,
        .card:hover p,
        .card:hover p strong,
        .card:hover .progress-box {
            color: #627181;
        }

        /* 進捗ボックス */
        .progress-box {
            margin: 10px 0 0 0;
            width: fit-content;
            min-width: 70px;
            background: rgba(0, 0, 0, 0.05);
            padding: 8px 12px;
            border-radius: 4px;
            text-align: center;
            font-size: 0.85rem;
            color: #7f7f7f;
            transition: background 0.3s ease, color 0.3s ease;
        }

        .card:hover .progress-box {
            background: rgba(255, 255, 255, 0.3);
        }

        /* アクションエリア */
        .actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-end;
            flex-shrink: 0;
        }

        .btn-plus,
        .btn-delete {
            width: 100%;
            text-align: center;
            border: none;
            padding: 4px 8px;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.2s ease; /* ★変化を滑らかに */
        }

        /* ホバー時に少し浮き上がらせる */
        .btn-plus:hover, .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.15);
        }

        /* チケットカード全体をクリック可能に見せる cursor 指定 */
        .card {
            cursor: pointer;
        }

        /* 操作ボタン（＋1話・削除）はカードクリックと干渉しないよう最前面へ */
        .actions {
            position: relative;
            z-index: 5;
        }

        /* モーダル背景（画面全体を暗くする） */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        /* モーダル本体（手前に浮かび上がるカード） */
        .modal-content {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            width: 90%;
            max-width: 450px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            position: relative;
            color: #454545;
        }

        .modal-close {
            position: absolute;
            top: 10px; right: 15px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #aaa;
        }

        .modal-title { font-size: 1.3rem; margin-bottom: 15px; }
        .modal-rating { color: #ff9800; font-size: 1.2rem; margin-bottom: 10px; }
        .modal-review {
            background: #f9f9f9;
            padding: 12px;
            border-radius: 6px;
            min-height: 80px;
            white-space: pre-wrap;
            margin-bottom: 15px;
            font-size: 0.95rem;
        }
        .btn-edit-link {
            display: inline-block;
            padding: 8px 16px;
            background: #4783fd;
            color: #fff;
            text-decoration: none;
            border-radius: 4px;
            font-size: 0.85rem;
        }

/* ==========================================
   完走チケット（夜空・天使の羽・星空テーマ）
   ========================================== */

/* 1. カード本体（夜空グラデーション＋星座SVG） */
.card.completed {
    background-color: #202940;
    border: 1.5px solid rgba(255, 255, 255, 0.4);
    box-shadow: 0 8px 20px rgba(29, 43, 88, 0.3);
    color: #ffffff;
    
    /* 星座SVG + 夜空グラデーション */
    background-image: 
        url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='280' height='140' viewBox='0 0 280 140'%3E%3Cg fill='%23ffffff' fill-opacity='0.4'%3E%3C!-- 周囲の小さな星々 --%3E%3Ccircle cx='10' cy='15' r='1'/%3E%3Ccircle cx='85' cy='10' r='1.2'/%3E%3Ccircle cx='165' cy='15' r='0.8'/%3E%3Ccircle cx='30' cy='80' r='1'/%3E%3Ccircle cx='140' cy='75' r='1.2'/%3E%3Ccircle cx='270' cy='20' r='0.8'/%3E%3C!-- 星座1：カシオペア風 --%3E%3Cpath d='M10 35 L28 25 L45 40 L62 28 L78 42' stroke='%23ffffff' stroke-opacity='0.25' stroke-width='0.8' fill='none'/%3E%3Ccircle cx='10' cy='35' r='1.8'/%3E%3Ccircle cx='28' cy='25' r='1.8'/%3E%3Ccircle cx='45' cy='40' r='2'/%3E%3Ccircle cx='62' cy='28' r='1.8'/%3E%3Ccircle cx='78' cy='42' r='1.8'/%3E%3C!-- 星座2：北斗七星風 (左へ移動) --%3E%3Cpath d='M-5 110 L12 100 L28 108 L45 95 L38 120 M28 108 L38 120' stroke='%23ffffff' stroke-opacity='0.25' stroke-width='0.8' fill='none'/%3E%3Ccircle cx='-5' cy='110' r='1.8'/%3E%3Ccircle cx='12' cy='100' r='1.8'/%3E%3Ccircle cx='28' cy='108' r='1.8'/%3E%3Ccircle cx='45' cy='95' r='2'/%3E%3Ccircle cx='38' cy='120' r='1.8'/%3E%3C!-- 星座3：手描き風リボン座 --%3E%3Cpath d='M165 30 L185 45 L165 60 Z M205 25 L185 45 L205 50 Z M185 45 L170 75 M185 45 L200 70' stroke='%23ffffff' stroke-opacity='0.25' stroke-width='0.8' fill='none'/%3E%3Ccircle cx='165' cy='30' r='1.8'/%3E%3Ccircle cx='165' cy='60' r='1.8'/%3E%3Ccircle cx='205' cy='25' r='1.8'/%3E%3Ccircle cx='205' cy='50' r='1.8'/%3E%3Ccircle cx='185' cy='45' r='2.2'/%3E%3Ccircle cx='170' cy='75' r='1.8'/%3E%3Ccircle cx='200' cy='70' r='1.8'/%3E%3C!-- 星座4：手描き風スター座 --%3E%3Cpath d='M115 85 L122 100 L138 101 L126 111 L130 127 L115 118 L100 127 L104 111 L92 101 L108 100 Z' stroke='%23ffffff' stroke-opacity='0.25' stroke-width='0.8' fill='none'/%3E%3Ccircle cx='115' cy='85' r='1.8'/%3E%3Ccircle cx='138' cy='101' r='1.8'/%3E%3Ccircle cx='130' cy='127' r='1.8'/%3E%3Ccircle cx='100' cy='127' r='1.8'/%3E%3Ccircle cx='92' cy='101' r='1.8'/%3E%3C/g%3E%3C/svg%3E"),
        linear-gradient(135deg, #172137 0%, #2e3f64 50%, #475b83 100%);
    background-size: 280px 140px, cover;
}

/* 2. テキスト色（光るホワイト） */
.card.completed h3 {
    color: #ffffff;
    text-shadow: 0 0 8px rgba(255, 255, 255, 0.5);
}
.card.completed p {
    color: #e0e8ff;
}

/* 3. 進捗ボックス（すりガラス風） */
.card.completed .progress-box {
    background: rgba(255, 255, 255, 0.15);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.3);
    color: #ffffff;
}

/* 4. ポスター画像（白枠＋シャドウ） */
.card.completed img,
.card.completed .no-image {
    border: 2px solid rgba(255, 255, 255, 0.8);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
}

/* 5. 右上の羽の装飾 */
.card.completed .card-body-wrapper::after {
    content: "🪽";
    position: absolute;
    right: -5px;
    top: -10px;
    font-size: 1.2rem;
    opacity: 0.8;
    filter: drop-shadow(0 0 5px #ffffff);
}

/* 6. ホバーサークル（通常時・離す時もずっと「透明白」） */
.card.completed .hover-bg {
    background-color: rgba(255, 255, 255, 0.25);
}

/* 7. ホバー時の広がりと濃さ */
.card.completed:hover .hover-bg {
    background-color: rgba(255, 255, 255, 0.35);
    transform: scale(16.5);
}

/* 8. ホバー時に全体の明るさを少しアップ */
.card.completed:hover {
    filter: brightness(1.15);
}

/* 1. 完走チケット：ホバー時もタイトルや「配信」テキストは白を維持 */
.card.completed:hover h3,
.card.completed:hover p,
.card.completed:hover p strong {
    color: #ffffff !important;
}

/* 2. 「完走！」の文字（明るいミントグリーンに固定） */
.card.completed span,
.card.completed:hover span {
    color: #3dd961 !important;
    font-weight: bold;
}

/* 3. 「削除」ボタン（ピンク背景＋赤文字をホバー時も維持） */
.card.completed .btn-delete,
.card.completed:hover .btn-delete {
    background-color: #fcaab0 !important;
    color: #cc4b5a !important;
}

/* 完走チケット：ホバー時にカード全体の明るさを変えず、削除ボタンの色を一定に保つ */
.card.completed:hover {
    filter: none !important;
}

/* 代わりに夜空背景だけを少し明るくして雰囲気を出す */
.card.completed:hover .hover-bg {
    background-color: rgba(255, 255, 255, 0.23) !important;
}

/* 完走チケット：広がるホバーの丸をボタンより手前の階層に持ち上げる */
.card.completed .hover-bg {
    z-index: 3 !important;
}

/* 完走チケット：文字や画像、削除ボタンの階層を揃えてホバーの丸の下に配置 */
.card.completed .card-body-wrapper,
.card.completed .actions,
.card.completed .btn-delete {
    position: relative !important;
    z-index: 2 !important;
}

    </style>
</head>
<body>

    <h1>CinemaSheet</h1>

    <div class="nav">
        <a href="create.php" class="btn">＋ 新規チケット登録</a>
    </div>

    <h2>▸チケット一覧</br></h2>

    <div class="ticket-list">
        <?php if (empty($tickets)): ?>
            <p>登録されているチケットはありません。</p>
        <?php else: ?>
            <?php foreach ($tickets as $ticket): ?>
    <?php 
        // 完走判定（視聴済み話数が総話数以上かチェック）
        $watched = (int)($ticket['watched_episodes'] ?? $ticket['current_episode'] ?? 0);
        $total = (int)($ticket['total_episodes'] ?? 0);
        $isCompleted = ($watched >= $total && $total > 0);
    ?>
    <div class="card <?= $isCompleted ? 'completed' : '' ?>" onclick="openModal(
                    '<?= h(addslashes($ticket['title'])) ?>',
                    '<?= h($ticket['rating'] ?? 0) ?>',
                    '<?= h(addslashes($ticket['review_comment'] ?? '')) ?>',
                    '<?= h($ticket['id']) ?>'
                )">
                    <ul class="ticket-dots">
                        <li></li><li></li><li></li><li></li><li></li><li></li><li></li>
                    </ul>

                    <div class="hover-bg"></div>

                    <div class="card-body-wrapper">
                        <?php if (!empty($ticket['poster_path'])): ?>
                            <img src="<?= h($ticket['poster_path']) ?>" alt="<?= h($ticket['title']) ?>">
                        <?php else: ?>
                            <div class="no-image">No Image</div>
                        <?php endif; ?>

                        <div class="card-body">
                            <h3><?= h($ticket['title']) ?></h3>
                            <p><strong>配信:</strong> <?= h($ticket['service_name'] ?? '未指定') ?></p>
                            
                            <div class="progress-box">
                                <strong>進捗</strong> <br>
                                <?= h($ticket['watched_episodes'] ?? $ticket['current_episode'] ?? 0) ?> / <?= h($ticket['total_episodes']) ?> 話
                            </div>
                        </div>

                        <!-- ボタンエリア（クリックしてもモーダルが開かないよう止める） -->
                        <div class="actions" onclick="event.stopPropagation();">
                            <?php if (($ticket['watched_episodes'] ?? $ticket['current_episode'] ?? 0) < $ticket['total_episodes']): ?>
                                <form action="update_progress.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= h(generate_csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= h($ticket['id']) ?>">
                                    <button type="submit" class="btn-plus">＋1話</button>
                                </form>
                            <?php else: ?>
                                <span style="color: #2fbf51; font-weight: bold; font-size: 0.85rem;">完走！</span>
                            <?php endif; ?>

                            <form action="delete_ticket.php" method="POST" onsubmit="return confirm('本当に削除しますか？');" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= h(generate_csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= h($ticket['id']) ?>">
                                <button type="submit" class="btn-delete">削除</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- モーダルウィンドウ構造 -->
    <div id="reviewModal" class="modal-overlay" onclick="closeModal(event)">
        <div class="modal-content" onclick="event.stopPropagation();">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h3 id="modalTitle" class="modal-title"></h3>
            <div id="modalRating" class="modal-rating"></div>
            <div id="modalReview" class="modal-review"></div>
            <a id="modalEditBtn" href="#" class="btn-edit-link">感想を編集・入力する</a>
        </div>
    </div>

    <!-- JavaScript制御 -->
    <script>
    function openModal(title, rating, review, id) {
        document.getElementById('modalTitle').innerText = title;
        
        // 星評価の判定
        const ratingNum = parseInt(rating);
        const stars = ratingNum > 0 ? '★'.repeat(ratingNum) : '未評価';
        document.getElementById('modalRating').innerText = stars;
        
        // 感想文のセット
        document.getElementById('modalReview').innerText = review ? review : '感想はまだ登録されていません。';
        
        // 編集ページへのリンク設定
        document.getElementById('modalEditBtn').href = 'review.php?id=' + id;
        
        // モーダルを表示
        document.getElementById('reviewModal').style.display = 'flex';
    }

    function closeModal() {
        document.getElementById('reviewModal').style.display = 'none';
    }
    </script>
</body>
</html>