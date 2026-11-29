#!/usr/bin/env python3
"""Instagram の最新投稿を取得し、画像をリポジトリに保存して instagram.json を書き出す。

Instagram API with Instagram Login (graph.instagram.com) を使う。
- 対象は Business / Creator アカウントのみ（個人アカウントは API 非対応）
- 自分のアカウントを自分のサイトに出すだけなら App Review は不要
- media_url は期限切れになるため、必ず画像を落として自前で持つ
"""
import json, os, sys, pathlib, urllib.request, urllib.parse, io

TOKEN = os.environ.get("IG_TOKEN", "").strip()
LIMIT = int(os.environ.get("IG_LIMIT", "6"))
OUT_DIR = pathlib.Path(os.environ.get("IG_OUT", "ig"))
JSON_PATH = pathlib.Path("instagram.json")
EDGE = 640          # タイル最大310px×2倍DPRをカバー
QUALITY = 82

def api(path, **params):
    params["access_token"] = TOKEN
    url = f"https://graph.instagram.com/{path}?" + urllib.parse.urlencode(params)
    with urllib.request.urlopen(url, timeout=30) as r:
        return json.loads(r.read())

def main():
    if not TOKEN:
        print("IG_TOKEN が未設定のためスキップします（サイトはフォールバック表示のまま）")
        return 0
    from PIL import Image

    me = api("me", fields="username")
    username = me.get("username", "")
    data = api("me/media",
               fields="id,caption,media_type,media_url,permalink,thumbnail_url,timestamp",
               limit=LIMIT)
    items = data.get("data", [])
    if not items:
        print("投稿が0件でした。既存の instagram.json は変更しません。")
        return 0

    OUT_DIR.mkdir(exist_ok=True)
    posts, keep = [], set()
    for m in items:
        mid = m["id"]
        mtype = m.get("media_type", "IMAGE")
        src = m.get("thumbnail_url") if mtype == "VIDEO" else m.get("media_url")
        if not src:
            continue
        name = f"{mid}.webp"
        dest = OUT_DIR / name
        keep.add(name)
        if not dest.exists():                       # 既存分は再ダウンロードしない
            with urllib.request.urlopen(src, timeout=60) as r:
                im = Image.open(io.BytesIO(r.read())).convert("RGB")
            w, h = im.size                          # 中央で正方形にトリム
            side = min(w, h)
            im = im.crop(((w - side) // 2, (h - side) // 2,
                          (w + side) // 2, (h + side) // 2)).resize((EDGE, EDGE), Image.LANCZOS)
            im.save(dest, "WEBP", quality=QUALITY, method=6)
            print(f"取得: {name}")
        cap = (m.get("caption") or "").strip().replace("\n", " ")
        posts.append({
            "id": mid,
            "permalink": m.get("permalink", f"https://www.instagram.com/{username}/"),
            "image": f"{OUT_DIR.name}/{name}",
            "alt": (cap[:80] or "Instagramの投稿"),
            "type": mtype,
            "timestamp": m.get("timestamp", ""),
        })

    for f in OUT_DIR.glob("*.webp"):                # 一覧から外れた画像は削除
        if f.name not in keep:
            f.unlink(); print(f"削除: {f.name}")

    JSON_PATH.write_text(
        json.dumps({"username": username, "posts": posts}, ensure_ascii=False, indent=1) + "\n",
        encoding="utf-8")
    print(f"{len(posts)} 件を書き出しました（@{username}）")
    return 0

if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        print(f"::error::Instagram取得に失敗: {e}")
        sys.exit(1)
