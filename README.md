# mememaru cattery — LP

猫ブリーダー「mememaru cattery」のトップページ（デザイン確認用サンプル）。

- 静的サイト（`index.html` 1枚＋画像のみ、ビルド不要）
- 掲載中の価格・生年月日・電話番号・登録番号はすべてダミー値です

## Instagramフィード

「日々のもふもふを、そのまま」セクションは `instagram.json` を読んでタイルを描画します。
ファイルが無い／取得できない場合は、従来のプレースホルダー表示のままになります（エラーにはなりません）。

同期は GitHub Actions（`.github/workflows/instagram.yml`）が6時間ごとに実行し、
画像を `ig/` に保存して `instagram.json` を書き出し、変更があればコミットします。

画像をリポジトリに取り込んでいるのは、API が返す `media_url` が**期限切れになる**ためです。
直リンクでは数日後に画像が消えます。

### 有効化に必要な作業

APIを使うには **Business または Creator アカウント**が必要です（個人アカウントは
2024年12月の Basic Display API 終了以降、フィード取得に対応していません）。
なお、自分のアカウントを自分のサイトに出すだけなら **App Review は不要**です。

1. Instagramアプリ → 設定 → アカウントの種類 → プロアカウントに切り替え（無料・いつでも戻せる）
2. [developers.facebook.com](https://developers.facebook.com/) でアプリを作成し、
   **Instagram → API setup with Instagram business login** を追加
3. 対象アカウントで「Generate token」→ 長期トークン（60日）を取得
4. リポジトリの Settings → Secrets and variables → Actions に登録
   - `IG_TOKEN` … 上記の長期トークン（**必須**）
   - `ACTIONS_PAT` … secrets の書き込み権限を持つ PAT（**任意**）
     登録すると実行のたびにトークンを自動延長します。未登録の場合は60日ごとに手動で再発行が必要です。
5. Actions タブから「Instagram フィード同期」を手動実行して動作確認

### 表示枚数・レイアウト

`scripts/fetch_instagram.py` の `IG_LIMIT`（既定6件）で取得数を変更できます。
タイルはグリッドのため、6件なら 6列 / 3列 / 2列 のどの幅でも余りが出ません。
枚数を変える場合は、その数で割り切れる列構成に合わせてください。
