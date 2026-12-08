#!/usr/bin/env bash
# Xserver の public_html にそのまま置ける形に xserver/ へまとめ、zipも作る。
# private/config.php（接続情報）は含めない。サーバー側で用意する。
set -euo pipefail
OUT=xserver
rm -rf "$OUT" "$OUT.zip"
mkdir -p "$OUT"

shopt -s nullglob
for f in *.html *.webp *.png *.svg *.ico *.txt *.json .htaccess; do
  case "$f" in package.json|package-lock.json|_routes.json) continue;; esac
  cp "$f" "$OUT/"
done
for d in ig assets admin api blog; do
  [ -d "$d" ] && cp -R "$d" "$OUT/"
done

# 記事ファイル。/api/sync がここを読んでMySQLへ取り込む（.htaccessで外からは見せない）
if [ -d content ]; then
  mkdir -p "$OUT/content"
  cp -R content/posts "$OUT/content/"
  [ -f content/.htaccess ] && cp content/.htaccess "$OUT/content/"
fi

# 内部ライブラリ。接続情報のひな形だけ入れ、実体は入れない
mkdir -p "$OUT/private"
cp -R private/lib "$OUT/private/"
cp private/config.sample.php private/.htaccess "$OUT/private/"

# 初回セットアップ用。使い終わったらサーバー上から削除する
cp install.php "$OUT/"
mkdir -p "$OUT/schema" && cp schema/mysql.sql "$OUT/schema/"

# 記事の画像の置き場所。空でも作っておく
mkdir -p "$OUT/uploads/posts"
cp uploads/.htaccess "$OUT/uploads/"
: > "$OUT/uploads/posts/.gitkeep"
# ブログのサムネイル（インスタ写真＋タイトル）。リポジトリで管理し、ここから配送する。
# uploads/posts/ はダッシュボードのアップロード先なので触らない
[ -d uploads/covers ] && cp -R uploads/covers "$OUT/uploads/"

( cd "$OUT" && zip -qr "../$OUT.zip" . -x '.DS_Store' )
echo "まとめました: $OUT/ と $OUT.zip"
find "$OUT" -type f | wc -l | xargs echo "  ファイル数:"
du -sh "$OUT.zip" | xargs echo "  zip:"
