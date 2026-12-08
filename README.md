# mememaru cattery — LP

猫ブリーダー「mememaru cattery」のトップページ。

- 静的サイト（`index.html` 1枚＋画像のみ、ビルド不要）
- 公開先: https://jplabdiamond-jpg.github.io/cattery-lp/
- 掲載中の電話番号・動物取扱業の登録番号・ブログ記事・お客様の声はダミー値です

## Instagram連携

`instagram.json` を1回読み込み、2つのセクションを描画します。
ファイルが無い／読めない場合はフォールバック表示のままになります（エラーにはなりません）。

| セクション | 使うキー | 内容 |
|---|---|---|
| 日々のもふもふを、そのまま | `posts` | 最新9件。正方形トリム |
| 家族を募集している子猫 | `kittens` | キャプションに「募集」を含む投稿のみ、最大6件。4:5トリム |

### 子猫セクションの更新は Instagram で完結します

金子様が **キャプションに「募集」を含むハッシュタグ**（例: `#ご家族様募集中です`）を付けて投稿すると、
その投稿が15分以内に「家族を募集している子猫」セクションへ新しい順で並びます。
ご成約になったら、Instagram側でキャプションからそのタグを外せばサイトからも消えます。
管理画面にログインする必要はありません。

カードの見出しには**キャプションの先頭（最初の `#` まで）**を40文字まで使います。
例: `パヤパヤな みたらし君✨️😍 #ノルウェージャンフォレストキャット …` → `パヤパヤな みたらし君✨️😍`

判定は「`募集`」の2文字で行っています。`#ご家族様募集中です` でも `#募集中` でも拾えるよう、
タグ名の打ち間違いに強くするための措置です。変更は `instagram.yml` の `IG_KIT_KEYWORD` で行えます。

**注意:** キーワードが「募集」を含まない形に打ち間違えられた投稿は、サイトに出ません
（金子様には投稿できたように見えます）。

### 自動同期の仕組み

`.github/workflows/instagram.yml` が15分ごとに `scripts/fetch_instagram.py` を実行し、
変更があれば `instagram.json` と `ig/` をコミットします（Pagesが自動で再公開）。

- API: **Instagram API with Unified Login**（ホストは `graph.facebook.com`）
- トークン: **システムユーザーアクセストークン（SUAT）**。**無期限**のため更新処理は不要
- Secret: `IG_TOKEN` のみ（Settings → Secrets and variables → Actions）
- `IG_USER_ID` は秘密情報ではないのでワークフローに直書き

SUAT では `/me` がシステムユーザーを指すため、メディアは必ず `/{IG_USER_ID}/media` で読みます。
`/me/media` はエラーを出さずに誤った結果を返すので使わないこと。

APIが返す `media_url` は期限切れになるため、画像はリポジトリに取り込みます。
直リンクでは数日後に表示されなくなります。

#### トークンを再発行する場合

クライアントのアカウントは、こちらのビジネスポートフォリオからは選べません
（1つのInstagramアカウントを所有できるポートフォリオは1つだけのため）。
アカウント所有者ご本人にログインURLを開いて承認していただき、返ってきた認可コードを
`scripts/exchange_token.sh` でトークンに交換します。

- 認可コードの有効期限は**約10分**・1回限り。先にスクリプトを `コード:` の入力待ちにしてから依頼すること
- 承認の受け口は `connect.html`（noindex、サイトからはリンクしていない）

手順の詳細版（クライアント共有用）: https://claude.ai/artifact/8KHj73Ximt72kHRfVoqciw

### 手動でフィードを作る場合

APIを使わず手元の画像から `instagram.json` を作ることもできます（フォールバック用）。

```
python3 scripts/build_instagram.py <画像フォルダ>
```

同じフォルダに `links.txt` を置くと、画像と同じ順番で投稿URLを割り当てます。

```
https://www.instagram.com/p/XXXX/
https://www.instagram.com/reel/YYYY/ | 動画 | 朝のじゃれ合い
```

`| 動画` を付けると再生マークが出ます。その後ろは説明文（alt属性）です。

## デプロイ

本番は **Xserver**（`mememarufamily.jp`）。`main` への push で
`.github/workflows/deploy.yml` が動き、FTPSで配送したあと記事を取り込む。
Macは不要で、どの会話からでも「修正 → push → 1〜2分で本番反映」になる。

| 段階 | 中身 |
|---|---|
| まとめる | `scripts/build-xserver.sh` が `xserver/` を作る（`install.php` と `schema/` は送らない） |
| 配送 | `lftp` のFTPSで `xserver/` を `$XSERVER_FTP_DIR` へミラー。**消す操作はしない**（`uploads/` と `private/config.php` を守るため） |
| 取り込み | `POST /api/sync` が `content/posts/*.md` をMySQLへ入れる |

取り込み用トークンは、配送のたびに `deploy.yml` が Secret `SYNC_TOKEN` の値を
`private/sync_token.txt` として置く。`private/` は `.htaccess` で外から読めないため
サーバー側での手作業は要らない（`private/config.php` の `sync_token` は空のままでよい）。

認証は **`X-Sync-Token` ヘッダー**で送る。XserverはPHPがCGI実行のため
`Authorization` ヘッダーがPHPまで届かない（`.htaccess` で環境変数に写してはいるが、
確実な独自ヘッダーを本線にしている）。

必要なSecret（Settings → Secrets and variables → Actions）:

| 名前 | 中身 |
|---|---|
| `XSERVER_FTP_HOST` / `_USER` / `_PASS` | FTPアカウント |
| `XSERVER_FTP_DIR` | `public_html` にあたるパス |
| `SYNC_TOKEN` | 記事取り込み用。長い乱数（`openssl rand -hex 32`）。サーバー側へは配送時に自動で置かれる |
| `IG_TOKEN` | Instagram（`instagram.yml` が使う） |

`instagram.json` と `ig/` の push では `deploy.yml` は動かない（`instagram.yml` が自分で配送するため、
二重に送らないようにしている）。ファイルを触らず取り込みだけやり直したいときは、
Actions から `deploy.yml` を手動実行して `sync_only` にチェックを入れる。

GitHub Pages も同じリポジトリを配信しているが、`/blog`・`/admin`・`/api` はPHPが必要なため
GitHub Pages 側では動かない（トップページのみ）。Cloudflare Pages はPHPを実行できないので使わない。

## ブログ（PHP + MySQL）

記事の出どころは2つあり、どちらも同じ `posts` テーブルに入る。

| 出どころ | 誰が | 使い方 |
|---|---|---|
| 管理ダッシュボード `/admin/` | 金子様 | ログインして記事を作成・編集・削除 |
| 記事ファイル `content/posts/*.md` | 制作側 | リポジトリに置いて push。`/api/sync` が取り込む |

| URL | 中身 |
|---|---|
| `/blog` | 記事一覧（10件ごとにページ送り） |
| `/blog/<slug>` | 記事詳細（canonical・OGP・JSON-LD付き） |
| `/admin/` | 管理ダッシュボード |
| `/api/public/posts?limit=3` | 公開済み記事。トップページの最新3件がこれを読む |
| `POST /api/sync` | 記事ファイルの取り込み（`X-Sync-Token: <SYNC_TOKEN>`） |
| `GET /api/sync` | 取り込みの状態確認。トークンの出どころ・記事ファイル数を返す（値は返さない） |

### 予約公開

表示側（`/blog`・`/blog/<slug>`・`/api/public/posts`）は
`status='published' AND published_at <= 現在時刻` で絞っている。
**公開日時が未来の記事は、時刻が来た瞬間から自動でサイトに出る。**
PHPがリクエストごとに判定するので、毎日動かす処理（cron等）は要らない。

60記事を1日3本ずつ出したいときは、60本すべてを一度 push すれば終わり。

### 記事ファイルの書き方

ファイル名がそのままURLのslugになる（半角英数・ハイフンのみ）。

```
content/posts/2026-12-08-nfc-kitten-first-week.md
→ https://mememarufamily.jp/blog/2026-12-08-nfc-kitten-first-week
```

記事の末尾には、子猫ブリーダーナビとみんなの子猫ブリーダーへのリンクが
`blog/post.php` のテンプレート側で自動的に入る（本文に書く必要はない。
ダッシュボードから投稿された記事にも入る）。

```markdown
---
title: 子猫をお迎えした最初の1週間、おうちで整えておきたいこと
category: お迎えガイド          # 子猫日記 / お迎えガイド / お知らせ のいずれか
publish: 2026-12-08 10:00       # 日本時間。時刻を省くと朝9時
excerpt: 一覧に出る説明文（省略すると本文の先頭から作る）
cover: uploads/posts/2026-12/kitten.webp   # 任意
---
本文。空行で段落が分かれる。

## 見出し
### 小見出し
- 箇条書き
```

- 取り込みは**冪等**。何度 push しても結果は同じ
- **公開前**はファイルが正。本文を直して push すれば上書きされる
- **公開後**はダッシュボードが正。金子様がタイトルや写真を差し替えた記事を、
  ファイル側が元に戻すことはない。どうしてもファイルを正にしたいときだけ
  フロントマターに `force: true` を書く（Actionsのサマリーに🔒で表示される）
- `force: cover` なら、公開済み記事の**サムネイルだけ**差し替える。
  タイトル・本文・抜粋はダッシュボード側が残る。差し替えたら外しておくこと
  （付けたままだと、金子様が画像を変えても次の配送で戻ってしまう）

### サムネイル（タイトル画像）

`uploads/covers/<ファイル名>-cover.webp`。1200×900で、一覧の4:3サムネイル・
記事ヘッダ・OGPを兼ねる。素材は `photos/`（過去のInstagram写真）。
作り直すときは `scripts/` ではなく手元の生成スクリプトで作って差し替える。

| 置き場所 | 誰のもの | Git |
|---|---|---|
| `uploads/covers/` | 制作側が作るサムネイル | 管理する（配送される） |
| `uploads/posts/` | ダッシュボードからのアップロード | 管理しない（サーバー側だけ） |
- **ファイルに無いslugの記事は触らない**。金子様がダッシュボードから書いた記事は消えない
- `title` / `publish` / 本文が欠けているファイルは取り込まず、Actionsのサマリーに警告が出る
- 記事を取り下げたいときは、ファイルを消すだけでは消えない（ダッシュボードから削除する）
- `content/` と `*.md` は `.htaccess` で外から見えないようにしている

### パスワードの扱い

制作側はクライアントのパスワードを一度も受け取らない。

1. `users` にメールアドレスと `setup_token` を入れる（`install.php` が行う）
2. `https://<サイト>/admin/?token=<setup_token>` をクライアントへ渡す
3. クライアントが自分でパスワードを決める。`setup_token` はその場で破棄される

保存するのは `password_hash()` のハッシュのみ。セッションは `sessions` の乱数トークンを
HttpOnly / Secure / SameSite=Lax のCookieで持つ（30日）。

### 構成

- MySQL（MariaDB 10.11）`xs820407_cattery` — `posts` / `users` / `sessions` / `inquiries`
- テーブル定義は `schema/mysql.sql`。接続情報は `private/config.php`（Gitに入れない）
- 記事の写真は `uploads/posts/YYYY-MM/`。配送では消さない
- `private/` と `uploads/` の実行は `.htaccess` で止めている

### ローカルでの確認

```
cp private/config.sample.php private/config.php   # driver を sqlite、path を private/dev.sqlite に
php -r 'require "private/lib/db.php"; foreach (explode(";", file_get_contents("schema/sqlite.sql")) as $s) if (trim($s)) db()->exec($s);'
php -S 127.0.0.1:8080 -t . private/dev-router.php
curl -X POST -H "Authorization: Bearer <sync_token>" "http://127.0.0.1:8080/api/sync?dry=1"
```

`?dry=1` を付けると、書き込まずに取り込み結果だけ返す。
