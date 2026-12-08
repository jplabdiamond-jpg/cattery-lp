#!/usr/bin/env python3
"""過去のInstagram投稿の写真を photos/ に貯める（ブログのサムネイル素材）。

ig/ とは役割が違う。
- ig/     : サイトに出す表示用。一覧から外れた画像は毎回削除される（入れ替わる）
- photos/ : 素材の保管庫。一度入れた写真は消さない。ブログの cover はここから作る

media_url は期限切れになるため、落としたものを自前で持つ。切り抜かずに長辺だけ
縮めて入れておき、サムネイルを作るときに必要な比率へ切り出す。
カルーセル投稿は2枚目以降も拾う（1投稿1枚だと60記事ぶんに足りないため）。
"""
import io, json, os, pathlib, sys, urllib.error, urllib.parse, urllib.request

TOKEN    = os.environ.get("IG_TOKEN", "").strip()
IG_USER  = os.environ.get("IG_USER_ID", "17841447659095274").strip()
VERSION  = os.environ.get("IG_API_VERSION", "v23.0").strip()
SCAN     = int(os.environ.get("ARCHIVE_SCAN", "80"))      # さかのぼる投稿数の上限
CHILD_N  = int(os.environ.get("ARCHIVE_CHILDREN", "3"))   # カルーセル1件から拾う枚数
MAX_NEW  = int(os.environ.get("ARCHIVE_MAX_NEW", "60"))   # 1回で増やす枚数の上限
EDGE     = int(os.environ.get("ARCHIVE_EDGE", "1600"))    # 長辺
QUALITY  = 82
OUT_DIR  = pathlib.Path(os.environ.get("ARCHIVE_OUT", "photos"))
INDEX    = OUT_DIR / "index.json"


def api(path, **params):
    params["access_token"] = TOKEN
    url = f"https://graph.facebook.com/{VERSION}/{path}?" + urllib.parse.urlencode(params)
    try:
        with urllib.request.urlopen(url, timeout=30) as r:
            return json.loads(r.read())
    except urllib.error.HTTPError as e:
        raise RuntimeError(f"{e.code} {path} → {e.read().decode('utf-8','replace')[:300]}") from None


def fetch_items():
    """SCAN件に達するまでページをたどる。"""
    items, url = [], None
    data = api(f"{IG_USER}/media",
               fields="id,caption,media_type,media_url,permalink,thumbnail_url,timestamp,"
                      "children{media_url,media_type,thumbnail_url}",
               limit=min(SCAN, 50))
    while True:
        items += data.get("data", [])
        url = (data.get("paging") or {}).get("next")
        if not url or len(items) >= SCAN:
            break
        with urllib.request.urlopen(url, timeout=30) as r:
            data = json.loads(r.read())
    return items[:SCAN]


def sources(m):
    """(連番, 画像URL) を返す。動画はサムネイルを使う。"""
    out = []
    kids = ((m.get("children") or {}).get("data")) or []
    if kids:
        for i, k in enumerate(kids[:CHILD_N]):
            u = k.get("thumbnail_url") if k.get("media_type") == "VIDEO" else k.get("media_url")
            if u:
                out.append((i, u))
    else:
        u = m.get("thumbnail_url") if m.get("media_type") == "VIDEO" else m.get("media_url")
        if u:
            out.append((0, u))
    return out


def main():
    if not TOKEN:
        print("IG_TOKEN が未設定のためスキップします")
        return 0
    from PIL import Image

    OUT_DIR.mkdir(exist_ok=True)
    index = {}
    if INDEX.exists():
        index = {e["file"]: e for e in json.loads(INDEX.read_text(encoding="utf-8"))}

    items = fetch_items()
    print(f"投稿 {len(items)} 件を走査します")

    added = 0
    for m in items:
        for i, url in sources(m):
            name = f"{m['id']}-{i}.webp"
            dest = OUT_DIR / name
            if dest.exists():
                index.setdefault(name, {})                      # 既存は落とし直さない
                index[name].update({
                    "file": name, "id": m["id"], "n": i,
                    "permalink": m.get("permalink", ""),
                    "caption": (m.get("caption") or "").strip(),
                    "timestamp": m.get("timestamp", ""),
                })
                continue
            if added >= MAX_NEW:
                print(f"1回の上限 {MAX_NEW} 枚に達したので、残りは次回に回します")
                break
            try:
                with urllib.request.urlopen(url, timeout=60) as r:
                    raw = r.read()
                im = Image.open(io.BytesIO(raw)).convert("RGB")
            except Exception as e:
                print(f"::warning::{name} を取得できませんでした: {e}")
                continue
            w, h = im.size
            if max(w, h) > EDGE:
                s = EDGE / max(w, h)
                im = im.resize((int(w * s + .5), int(h * s + .5)), Image.LANCZOS)
            im.save(dest, "WEBP", quality=QUALITY, method=6)
            added += 1
            index[name] = {
                "file": name, "id": m["id"], "n": i,
                "permalink": m.get("permalink", ""),
                "caption": (m.get("caption") or "").strip(),
                "timestamp": m.get("timestamp", ""),
                "size": list(im.size),
            }
            print(f"保管: {name} {im.size}")
        else:
            continue
        break

    rows = sorted(index.values(), key=lambda e: (e.get("timestamp", ""), e.get("n", 0)), reverse=True)
    INDEX.write_text(json.dumps(rows, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    print(f"保管庫は {len(rows)} 枚になりました（今回 +{added}）")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        print(f"::error::Instagram保管に失敗: {e}")
        sys.exit(1)
