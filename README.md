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

`main` へのpushで Cloudflare Pages が自動ビルド・公開する（Git連携）。

**コミットメッセージにスキップ指示のマーカーを入れないこと。** Cloudflare Pages はこれを見て
ビルドをまるごと飛ばすため、Instagram同期のコミットに付けると投稿がサイトに反映されない
（GitHub Pages では Actions だけskipされ公開は走っていたので、移行時に踏んだ）。

マーカーは件名・本文のどこにあっても効く。**この話題について書くときも、マーカーそのものを
コミットメッセージに綴らないこと**（実際に、マーカーを外す修正のコミットが同じ理由で
スキップされ、修正が本番に届かなかった）。説明が必要なら README に書く。

- ビルドコマンド: `bash scripts/build.sh`
- 出力ディレクトリ: `dist`
- アカウント: jp.lab.diamond@gmail.com / プロジェクト `cattery-lp`

GitHub Pages も同じリポジトリを配信しているが、`/blog`・`/admin`・`/api` は
Functionsが必要なため GitHub Pages 側では動かない（トップページのみ）。

## ブログ（Cloudflare Pages + D1 + R2）

記事はクライアントが管理ダッシュボードから投稿する。制作側の作業は不要。

| URL | 中身 |
|---|---|
| `/blog` | 記事一覧（サーバー側で描画。10件ごとにページ送り） |
| `/blog/<slug>` | 記事詳細（canonical・OGP・JSON-LD付き） |
| `/admin/` | 管理ダッシュボード（ログイン・記事の作成／編集／削除） |
| `/api/public/posts?limit=3` | 公開済み記事。トップページの最新3件がこれを読む |
| `/media/<key>` | R2に置いた記事の写真 |

### 構成

- **D1** `cattery-blog`（`42997357-a838-4246-9f00-f2736773d443`、APAC）— `posts` / `users` / `sessions`
- **R2** `cattery-blog-media` — 記事の写真。キーは `posts/YYYY-MM/<乱数>.webp`
- バインディングは `wrangler.toml` で指定（`DB` と `MEDIA`）。ダッシュボードでの設定は不要
- `functions/` はリポジトリ直下。静的ファイルは `scripts/build.sh` で `dist/` に集める
  （Pagesは「静的ルートの外にある functions/」をFunctionsとして扱うため）
- `functions/_shared/` は先頭が `_` なのでルートにならない

### パスワードの扱い

制作側はクライアントのパスワードを一度も受け取らない。

1. `users` に メールアドレスと `setup_token` を入れる
2. `https://<サイト>/admin/?token=<setup_token>` をクライアントへ渡す
3. クライアントが自分でパスワードを決める。`setup_token` はその場で破棄される

保存するのは PBKDF2-SHA256（15万回）のハッシュのみ。セッションは `sessions` の乱数トークンを
HttpOnly / Secure / SameSite=Lax のCookieで持つ（30日）。

### ローカルでの確認

```
bash scripts/build.sh
npx wrangler d1 execute cattery-blog --local --file schema/001_init.sql
npx wrangler pages dev          # http://127.0.0.1:8788
```

ローカルのD1・R2は `.wrangler/state` に入る（本番には触れない）。
