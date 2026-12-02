#!/usr/bin/env bash
# 静的ファイルだけを dist/ に集める。functions/ はリポジトリ直下に置いたままにする
# （Pagesは「静的ルートの外にある functions/」をFunctionsとして扱うため）。
# 持ち出すものを並べる方式にしてある。ソースを取りこぼしで公開しないため。
set -euo pipefail
rm -rf dist
mkdir -p dist

shopt -s nullglob
for f in *.html *.webp *.png *.svg *.ico *.txt *.json; do
  [ "$f" = "package.json" ] && continue
  [ "$f" = "package-lock.json" ] && continue
  cp "$f" dist/
done
for d in ig assets admin; do
  [ -d "$d" ] && cp -R "$d" dist/
done

echo "dist/ にまとめました:"
ls -1 dist
