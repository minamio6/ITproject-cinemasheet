import express, { Request, Response } from 'express';
import path from 'path';
import { pool } from './db';

const app = express(); // Expressアプリケーションを作成
const port: number = 3000; // ローカルで使用するポート番号

// ------------------------------
// Expressの基本設定
// ------------------------------
app.use(express.urlencoded({ extended: true })); // フォームから送信されたデータを受け取れるようにする
app.use(express.json());
app.use(express.static(path.join(process.cwd(), 'public'))); // CSSや画像などの静的ファイルを公開する
app.use('/uploads', express.static(path.join(process.cwd(), 'uploads'))); // アップロード画像も配信
app.set('view engine', 'ejs'); // テンプレートエンジンにEJSを設定
app.set('views', path.join(process.cwd(), 'views')); // EJSファイルを保存するフォルダーを指定

// ------------------------------
// ルーティング
// ------------------------------

// 「/」にアクセスされたときの処理（チケット一覧）
app.get('/', async (_req: Request, res: Response): Promise<void> => {
  try {
    const result = await pool.query(`
      SELECT
        t.id,
        t.title,
        t.poster_path,
        t.current_episode,
        t.total_episodes,
        t.rating,
        t.review_comment,
        t.created_at,
        s.name AS service_name
      FROM tickets t
      LEFT JOIN streaming_services s ON t.streaming_service_id = s.id
      ORDER BY t.id DESC
    `);

    res.render('index', { tickets: result.rows });
  } catch (error) {
    console.error('チケット一覧の取得に失敗しました', error);
    res.status(500).send('チケット一覧の取得に失敗しました');
  }
});

app.get('/api/db-check', async (_req, res) => {
  try {
    const result = await pool.query('SELECT 1 AS connection_test');
    res.json({
      status: 'ok',
      database: result.rows[0].connection_test === 1 ? 'connected' : 'error',
    });
  } catch (error) {
    console.error('DB接続確認に失敗しました', error);
    res.status(503).json({ status: 'error', database: 'unavailable' });
  }
});

// ------------------------------
// サーバー起動
// ------------------------------

app.listen(port, (): void => {
  console.log(`Server started: http://localhost:${port}`);
});