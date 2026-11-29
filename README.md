# mememaru cattery — LP

猫ブリーダー「mememaru cattery」のトップページ（デザイン確認用サンプル）。

- 静的サイト（`index.html` 1枚＋画像のみ、ビルド不要）
- 掲載中の価格・生年月日・電話番号・登録番号はすべてダミー値です

## Instagramフィード

「日々のもふもふを、そのまま」セクションは `instagram.json` を読んでタイルを描画します。
ファイルが無い／読めない場合は、プレースホルダー表示のままになります（エラーにはなりません）。

### 現在の運用：手動更新

対象アカウント（@mememarufamily）は個人アカウントのため、API経由の自動取得はできません。
Instagram の Basic Display API は2024年12月に終了し、以降フィード取得には
ビジネス／クリエイターアカウントが必要です。

更新手順:

1. 任意のフォルダに載せたい画像を6枚入れる（ファイル名順に並びます）
2. 同じフォルダに `links.txt` を置き、画像と同じ順番で投稿URLを書く（任意）

   ```
   https://www.instagram.com/p/XXXX/
   https://www.instagram.com/reel/YYYY/ | 動画 | 朝のじゃれ合い
   ```

   `| 動画` を付けると再生マークが出ます。その後ろは説明文（alt属性）です。
   行が足りない分はプロフィールへのリンクになります。

3. ビルドしてコミット

   ```
   python3 scripts/build_instagram.py <画像フォルダ>
   git add instagram.json ig && git commit -m "Instagramフィードを更新" && git push
   ```

画像は中央で正方形にトリムし、640pxのWebP（タイル最大310px×2倍DPRをカバー）に変換されます。

**枚数は6枚を推奨します。** タイルは 6列／3列／2列のグリッドなので、6枚ならどの画面幅でも
最終行に余りが出ません。

### 将来、プロアカウントに切り替えた場合

`.github/workflows/instagram.yml` と `scripts/fetch_instagram.py` が自動同期用に入っています。
現在はスケジュール実行を無効化してあります。

1. Instagramアプリ → 設定 → アカウントの種類 → プロアカウントに切り替え（無料・いつでも戻せる）
2. [developers.facebook.com](https://developers.facebook.com/) でアプリを作成し、
   **Instagram → API setup with Instagram business login** を追加
   （自分のアカウントを自分のサイトに出すだけなら App Review は不要です）
3. 長期トークン（60日）を取得し、リポジトリの Settings → Secrets and variables → Actions に登録
   - `IG_TOKEN` … 長期トークン（必須）
   - `ACTIONS_PAT` … secrets書き込み権限を持つPAT（任意）。登録すると実行のたびに自動延長します
4. `instagram.yml` の `schedule:` 行のコメントを外す

APIが返す `media_url` は期限切れになるため、どちらの方式でも画像はリポジトリに取り込みます。
直リンクでは数日後に画像が表示されなくなります。
