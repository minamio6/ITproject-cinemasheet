[CinemaSheet] セキュリティ強化型詳細設計書
1. 開発基本方針
アーキテクチャ・実装モデル： モジュール分割型 procedural（手続き型）モデル（ビューとPOST処理を分離し、セキュリティ処理・DB接続を共通モジュール化した設計）
データベース名： cinemasheet_db
ドキュメントルート： /cinemasheet/
接続URL： http://localhost:80/cinemasheet/
命名規則：
  テーブル名： スネークケース・複数形（例: tickets, streaming_services）
  カラム名： スネークケース・小文字（例: poster_path, total_episodes）
  変数名： スネークケース（例: $csrf_token, $ticket_id）
  関数名： スネークケースまたは単一小文字（例: h(), upload_poster_image()）

2. データベース設計
① ER図（Mermaid表記）コード スニペットerDiagram
    streaming_services ||--o{ tickets : "1つのサブスクは複数のチケットを持つ"

    streaming_services {
        int id PK
        string name
        string logo_path
        datetime created_at
    }

    tickets {
        int id PK
        int streaming_service_id FK
        string title
        string poster_path
        int current_episode
        int total_episodes
        int rating
        string review_comment
        datetime created_at
        datetime updated_at
    }
【テキスト形式の補足（Mermaidレンダリング障害時の代替）】
streaming_services（1） --- （N）tickets
親テーブル streaming_services の id（PK）を、子テーブル tickets の streaming_service_id（FK）が参照するリレーション構造です。

② テーブル定義書
1. streaming_services（配信サブスクテーブル）
カラム名データ型NULLキー/制約初期値説明idINTNOPRIMARY KEY, AUTO_INCREMENT-サブスクIDnameVARCHAR(50)NO--サブスク名称（例: Netflix, Amazonプライム）logo_pathVARCHAR(255)NO--ロゴ画像ファイルの相対パスcreated_atDATETIMENO-CURRENT_TIMESTAMP登録日時
2. tickets（チケットテーブル）カラム名データ型NULLキー/制約初期値説明idINTNOPRIMARY KEY, AUTO_INCREMENT-チケットIDstreaming_service_idINTNOFOREIGN KEY (streaming_services.id)-紐づく配信サブスクIDtitleVARCHAR(100)NO--作品タイトルposter_pathVARCHAR(255)NO--保存されたポスター画像の相対パスcurrent_episodeINTNO-0現在の視聴話数total_episodesINTNO--全話数（総エピソード数）ratingINTYES-NULL星評価（1〜5の数値）review_commentTEXTYES-NULL感想メモ・レビュー本文created_atDATETIMENO-CURRENT_TIMESTAMP登録日時updated_atDATETIMENO-CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP更新日時
3. 画面遷移図・制御フロー画面遷移図（Mermaid表記）コード スニペットflowchart TD
    A[ダッシュボード index.php] -->|新規登録フォーム POST| B[新規チケット登録処理 create.php]
    A -->|+1話ボタン POST| C[視聴進捗更新処理 update_progress.php]
    A -->|レビュー編集モーダル POST| D[レビュー更新処理 update_review.php]

    B -->|PRGパターン 302リダイレクト| A
    C -->|PRGパターン 302リダイレクト| A
    D -->|PRGパターン 302リダイレクト| A

PRGパターンの適用箇所とCSRFトークンの検証フロー
画面表示（GET / index.php）：
  セッションを開始し、セッション内に csrf_token が存在しない場合は bin2hex(random_bytes(32)) で新規トークンを生成・保存。
  ダッシュボード内のすべての POST フォーム（新規登録、進捗更新、レビュー更新）の <input type="hidden" name="csrf_token" value="..."> にトークンを出力。

データ変更処理（POST / create.php, update_progress.php, update_review.php）：
  送信された $_POST['csrf_token'] と $_SESSION['csrf_token'] を hash_equals() 関数で厳密に比較・検証。
  不一致またはトークン不在の場合は処理を即座に中断し、エラー応答（403 Forbidden 相当）を返す。
  
PRG（Post-Redirect-Get）パターンによる完了通知：
  DB更新・処理完了後、header('Location: index.php') を実行して即座に GET リクエストへリダイレクト。
  ブラウザの「再読み込み」による二重送信・二重登録を物理的に防止する。
  
4. ディレクトリ・ファイル構成（VSCode対応）
Plaintextcinemasheet/
├── config/
│   └── database.php           # PDOによるDB接続処理、エラーモード・文字コード初期化設定
├── functions/
│   ├── helpers.php            # h()（XSS対策エスケープ）、CSRFトークン生成・検証関数
│   └── upload.php             # ポスター画像のバリデーション・ランダムファイル名保存処理
├── uploads/                   # ポスター画像・サブスクロゴの画像保存用ディレクトリ
├── sql/
│   └── schema.sql             # テーブル作成および初期サブスクデータのINSERT文スクリプト
├── index.php                  # メインダッシュボード（チケット一覧表示・登録用/編集用モーダルView）
├── create.php                 # 新規チケット登録処理専用スクリプト（POST・CSRF検証・画像保存）
├── update_progress.php        # 「+1話」進捗カウンター更新処理専用スクリプト（POST・CSRF検証）
└── update_review.php          # 星評価・感想メモ更新処理専用スクリプト（POST・CSRF検証）

5. データ整合性・セキュリティ仕様の設計（★成果まとめ）
脆弱性対策ポリシー
脆弱性種別防御技術・使用関数実装方針詳細SQLインジェクション (SQLi)PDO, プリペアドステートメント, prepare(), bindValue()ユーザからの入力値を含むすべてのSQL文において文字列連結を禁止し、プレースホルダ（:title, :id 等）を用いた静的プレースホルダ処理を全PHPスクリプトで義務付ける。クロスサイトスクリプティング (XSS)htmlspecialchars(), 独自ヘルパー関数 h()View（index.php）でデータベースからの値やユーザ入力を出力する全箇所で h($str) を適用する。ENT_QUOTES および UTF-8 文字コード指定により '' や "" などの特殊文字をHTMLエンティティへ完全変換する。クロスサイトリクエストフォージェリ (CSRF)random_bytes(), hash_equals(), 暗号学的ワンタイムトークンセッションごとのトークン生成に加え、POST処理受信時に hash_equals() を用いたタイム攻撃耐性のある文字列比較を行う。検証失敗時は一切のDB処理を実行させない。不正ファイルアップロードexif_imagetype(), in_array(), uniqid()拡張子の確認だけでなく、MIMEタイプ・ファイルヘッダー情報（画像形式の真正性）を検証する。ファイルサイズを2MB上限に制限し、保存時には元のファイル名を削除して uniqid('poster_', true) によるランダム英数字名で別名保存する。

権限管理とセッション保護設計
セッション安全性の確保：
  アプリケーションのすべてのエントリポイント（index.php および各処理スクリプト）の先頭で session_start() を確実に実行。
  セッションクッキーの設定として HttpOnly 属性を有効化し、JavaScript からのセッションID読み取り（XSS経由のセッションハイジャック）を防止。

エラーハンドリング・情報漏洩防止：
  PDO初期化時に PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION を設定。
  すべてのDB操作を try-catch ブロックで囲み、エラー発生時はログに記録した上で、画面には「システムエラーが発生しました」などの共通セキュリティメッセージのみを表示し、生のパスやSQLエラー情報の外部露呈を完全に防止する。