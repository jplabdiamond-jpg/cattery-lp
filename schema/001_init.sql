-- ブログ記事
CREATE TABLE IF NOT EXISTS posts (
  id           INTEGER PRIMARY KEY AUTOINCREMENT,
  slug         TEXT NOT NULL UNIQUE,
  title        TEXT NOT NULL,
  category     TEXT NOT NULL DEFAULT 'お知らせ',
  excerpt      TEXT NOT NULL DEFAULT '',
  body         TEXT NOT NULL DEFAULT '',
  cover        TEXT,                                    -- R2のオブジェクトキー
  status       TEXT NOT NULL DEFAULT 'draft',           -- draft | published
  published_at TEXT,                                    -- ISO8601。公開時に入る
  created_at   TEXT NOT NULL,
  updated_at   TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_posts_published ON posts(status, published_at DESC);

-- 管理ユーザー。パスワードはPBKDF2-SHA256のハッシュのみ保存する
CREATE TABLE IF NOT EXISTS users (
  id            INTEGER PRIMARY KEY AUTOINCREMENT,
  email         TEXT NOT NULL UNIQUE,
  name          TEXT NOT NULL DEFAULT '',
  pass_hash     TEXT,                                   -- 初回設定が済むまでNULL
  setup_token   TEXT,                                   -- 初回パスワード設定用の使い捨てトークン
  setup_expires TEXT,
  created_at    TEXT NOT NULL
);

-- ログインセッション
CREATE TABLE IF NOT EXISTS sessions (
  token      TEXT PRIMARY KEY,
  user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  expires_at TEXT NOT NULL,
  created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_sessions_user ON sessions(user_id);
