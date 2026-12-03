-- 手元での動作確認用。本番は schema/mysql.sql を使う。
CREATE TABLE IF NOT EXISTS posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  slug TEXT NOT NULL UNIQUE, title TEXT NOT NULL,
  category TEXT NOT NULL DEFAULT 'お知らせ', excerpt TEXT NOT NULL DEFAULT '',
  body TEXT NOT NULL, cover TEXT, status TEXT NOT NULL DEFAULT 'draft',
  published_at TEXT, created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE INDEX IF NOT EXISTS idx_posts_published ON posts(status, published_at);
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE,
  name TEXT NOT NULL DEFAULT '', pass_hash TEXT, setup_token TEXT,
  setup_expires TEXT, created_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS sessions (
  token TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  expires_at TEXT NOT NULL, created_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL,
  message TEXT NOT NULL, ip TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL);
