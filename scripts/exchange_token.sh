#!/usr/bin/env bash
# 金子様から受け取った認可コードを、恒久のアクセストークン（SUAT）に交換する。
#
#   APP_SECRET=xxxxx CODE=yyyyy bash scripts/exchange_token.sh
#
# APP_SECRET … Meta for Developers → アプリの設定 → ベーシック → アプリシークレット
# CODE       … 金子様が connect.html からコピーして送ってくださった文字列
#
# 認可コードは約1時間で失効する。失効したら、ログインURLから取り直してもらう。
set -u

APP_ID=1712407600232414
REDIRECT="https://jplabdiamond-jpg.github.io/cattery-lp/connect.html"
API=v23.0

if [ -z "${APP_SECRET:-}" ] || [ -z "${CODE:-}" ]; then
  echo "APP_SECRET と CODE を指定してください。" >&2
  echo "  例) APP_SECRET=xxxxx CODE=yyyyy bash scripts/exchange_token.sh" >&2
  exit 2
fi

pick_token() { python3 -c "import sys,json; d=json.load(sys.stdin); print(d.get('access_token',''))" 2>/dev/null; }

echo "交換しています（1回目: redirect_uri あり）..."
RES=$(curl -sS -G "https://graph.facebook.com/${API}/oauth/access_token" \
        --data-urlencode "client_id=${APP_ID}" \
        --data-urlencode "client_secret=${APP_SECRET}" \
        --data-urlencode "redirect_uri=${REDIRECT}" \
        --data-urlencode "code=${CODE}")
TOKEN=$(printf '%s' "$RES" | pick_token)

# システムユーザートークンの設定では redirect_uri を付けると 400 になることがある。
# その場合は client_id / client_secret / code だけで再試行する。
if [ -z "$TOKEN" ]; then
  echo "1回目は失敗しました。応答: $RES"
  echo "2回目: redirect_uri なしで再試行..."
  RES=$(curl -sS -G "https://graph.facebook.com/${API}/oauth/access_token" \
          --data-urlencode "client_id=${APP_ID}" \
          --data-urlencode "client_secret=${APP_SECRET}" \
          --data-urlencode "code=${CODE}")
  TOKEN=$(printf '%s' "$RES" | pick_token)
fi

if [ -z "$TOKEN" ]; then
  echo "" >&2
  echo "取得できませんでした。応答: $RES" >&2
  echo "コードの失効（約1時間）か、アプリシークレットの誤りが考えられます。" >&2
  exit 1
fi

echo ""
echo "取得できました。下のトークンを GitHub の Secret に IG_TOKEN として登録してください。"
echo "（チャットには貼らないでください）"
echo ""
echo "----------------------------------------"
printf '%s\n' "$TOKEN"
echo "----------------------------------------"
echo ""

echo "このトークンで見えるInstagramアカウントを確認します..."
curl -sS -G "https://graph.facebook.com/${API}/me/assigned_instagram_accounts" \
     --data-urlencode "fields=id,username" \
     --data-urlencode "access_token=${TOKEN}" \
  | python3 -m json.tool 2>/dev/null || echo "（確認用の呼び出しは失敗しましたが、トークン自体は上記のとおりです）"
