-- Xserver（MariaDB 10.11）用。phpMyAdmin の SQL タブに貼って実行する。
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS posts (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  slug         VARCHAR(100) NOT NULL UNIQUE,
  title        VARCHAR(255) NOT NULL,
  category     VARCHAR(40)  NOT NULL DEFAULT 'お知らせ',
  excerpt      VARCHAR(255) NOT NULL DEFAULT '',
  body         MEDIUMTEXT   NOT NULL,
  cover        VARCHAR(255) NULL,                 -- uploads/posts/YYYY-MM/xxxx.webp
  status       VARCHAR(16)  NOT NULL DEFAULT 'draft',   -- draft | published
  published_at CHAR(20)     NULL,                 -- ISO8601。公開時に入る
  created_at   CHAR(20)     NOT NULL,
  updated_at   CHAR(20)     NOT NULL,
  KEY idx_posts_published (status, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 管理ユーザー。保存するのは password_hash() のハッシュのみ
CREATE TABLE IF NOT EXISTS users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL UNIQUE,
  name          VARCHAR(80)  NOT NULL DEFAULT '',
  pass_hash     VARCHAR(255) NULL,                -- 初回設定が済むまでNULL
  setup_token   VARCHAR(80)  NULL,                -- 初回パスワード設定用の使い捨てトークン
  setup_expires CHAR(20)     NULL,
  created_at    CHAR(20)     NOT NULL,
  KEY idx_users_setup (setup_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
  token      VARCHAR(80) PRIMARY KEY,
  user_id    INT      NOT NULL,
  expires_at CHAR(20) NOT NULL,
  created_at CHAR(20) NOT NULL,
  KEY idx_sessions_user (user_id),
  CONSTRAINT fk_sessions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 問い合わせ。メールが届かなかった場合でも内容が消えないように残す
CREATE TABLE IF NOT EXISTS inquiries (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  message    TEXT         NOT NULL,
  ip         VARCHAR(45)  NOT NULL DEFAULT '',
  created_at CHAR(20)     NOT NULL,
  KEY idx_inquiries_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
