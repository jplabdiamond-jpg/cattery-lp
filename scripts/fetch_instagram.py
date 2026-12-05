#!/usr/bin/env python3
"""Instagram の最新投稿を取得し、画像をリポジトリに保存して instagram.json を書き出す。

書き出す内容は2種類。
- posts   : 最新の投稿（「日々のもふもふを、そのまま」セクション用）。正方形トリム
- kittens : キャプションに募集キーワードを含む投稿だけ（「家族を募集している子猫」用）。4:5トリム

Instagram API with Unified Login を使う。
- ホストは graph.facebook.com（graph.instagram.com ではない）
- トークンは システムユーザーアクセストークン（SUAT）。無期限なので更新不要
- SUAT では /me がシステムユーザーを指すため、Instagramアカウントは ID で指定する
- 対象は Business / Creator アカウントのみ（個人アカウントは API 非対応）
- media_url は期限切れになるため、必ず画像を落として自前で持つ
"""
import json, os, re, sys, pathlib, urllib.request, urllib.error, urllib.parse, io

TOKEN    = os.environ.get("IG_TOKEN", "").strip()
IG_USER  = os.environ.get("IG_USER_ID", "17841447659095274").strip()  # @mememarufamily
VERSION  = os.environ.get("IG_API_VERSION", "v23.0").strip()
SCAN     = int(os.environ.get("IG_SCAN", "50"))    # 募集投稿を探すために遡る件数
FEED_N   = int(os.environ.get("IG_LIMIT", "9"))     # フィードに出す枚数（デスクトップ3×3）
KIT_N    = int(os.environ.get("IG_KIT_LIMIT", "10"))  # 子猫カードの最大枚数
DECOR_N  = int(os.environ.get("IG_DECOR", "4"))     # 本文まわりに散らす装飾写真の枚数
# 打ち間違い（#ご家族様募集中 / #募集中 など）でも拾えるよう、ゆるく「募集」で判定する
KEYWORD  = os.environ.get("IG_KIT_KEYWORD", "募集").strip()
OUT_DIR  = pathlib.Path(os.environ.get("IG_OUT", "ig"))
JSON_PATH = pathlib.Path("instagram.json")
QUALITY  = 80
SQ_EDGE  = 1080                 # 正方形。3カラム全幅（1タイル最大約546px）の2倍DPRをカバー
KIT_W, KIT_H = 1024, 1280      # 4:5。元画像が許す範囲で最大（1080角の投稿なら864x1080になる）


def api(path, **params):
    params["access_token"] = TOKEN
    url = f"https://graph.facebook.com/{VERSION}/{path}?" + urllib.parse.urlencode(params)
    try:
        with urllib.request.urlopen(url, timeout=30) as r:
            return json.loads(r.read())
    except urllib.error.HTTPError as e:
        detail = e.read().decode("utf-8", "replace")[:400]
        raise RuntimeError(f"{e.code} {path} → {detail}") from None


def crop_to(im, tw, th):
    """中央を tw:th の比率で切り出し、元より大きくしない範囲で縮小する。"""
    from PIL import Image
    w, h = im.size
    if w * th > h * tw:                     # 元画像のほうが横長 → 左右を削る
        cw, ch = h * tw // th, h
    else:                                   # 縦長 → 上下を削る
        cw, ch = w, w * th // tw
    im = im.crop(((w - cw) // 2, (h - ch) // 2, (w + cw) // 2, (h + ch) // 2))
    if cw > tw:                             # 小さい元画像を引き伸ばさない
        im = im.resize((tw, th), Image.LANCZOS)
    return im


def title_of(caption):
    """キャプションの先頭（最初のハッシュタグまで）をカードの見出しとして使う。"""
    head = caption.split("#", 1)[0].strip()
    if not head:                            # 先頭がいきなりタグなら、タグを除いた全文から拾う
        head = re.sub(r"#\S+", " ", caption)
        head = " ".join(head.split())
    head = head.replace("\n", " ").strip()
    return head[:40]


def main():
    if not TOKEN:
        print("IG_TOKEN が未設定のためスキップします（サイトはフォールバック表示のまま）")
        return 0
    from PIL import Image

    username = api(IG_USER, fields="username").get("username", "")
    data = api(f"{IG_USER}/media",
               fields="id,caption,media_type,media_url,permalink,thumbnail_url,timestamp",
               limit=SCAN)
    items = [m for m in data.get("data", []) if m.get("thumbnail_url") or m.get("media_url")]
    if not items:
        print("投稿が0件でした。既存の instagram.json は変更しません。")
        return 0

    feed = items[:FEED_N]
    kits = [m for m in items if KEYWORD in (m.get("caption") or "")][:KIT_N]

    # 装飾枠は募集投稿を避ける（同じ写真が子猫カードと装飾の両方に出ないようにする）。
    # フィードに出ていない投稿を優先し、足りなければフィードの投稿で埋める。
    kit_ids, feed_ids = {m["id"] for m in kits}, {m["id"] for m in feed}
    pool = [m for m in items if m["id"] not in kit_ids]
    decor = [m for m in pool if m["id"] not in feed_ids][:DECOR_N]
    if len(decor) < DECOR_N:
        decor += [m for m in pool if m["id"] in feed_ids][:DECOR_N - len(decor)]

    need = {}                               # name -> (src, 切り出しサイズ)
    for m in feed + decor:
        need[f"{m['id']}-{SQ_EDGE}.webp"] = (m, (SQ_EDGE, SQ_EDGE))
    for m in kits:
        need[f"{m['id']}-kit{KIT_W}.webp"] = (m, (KIT_W, KIT_H))

    OUT_DIR.mkdir(exist_ok=True)
    cache = {}
    for name, (m, (tw, th)) in need.items():
        dest = OUT_DIR / name
        if dest.exists():                   # 既存分は再ダウンロードしない
            continue
        src = m.get("thumbnail_url") if m.get("media_type") == "VIDEO" else m.get("media_url")
        if m["id"] not in cache:
            with urllib.request.urlopen(src, timeout=60) as r:
                cache[m["id"]] = r.read()
        im = Image.open(io.BytesIO(cache[m["id"]])).convert("RGB")
        crop_to(im, tw, th).save(dest, "WEBP", quality=QUALITY, method=6)
        print(f"取得: {name}")

    for f in OUT_DIR.glob("*.webp"):         # 一覧から外れた画像は削除
        if f.name not in need:
            f.unlink(); print(f"削除: {f.name}")

    def entry(m, name, extra=None):
        cap = (m.get("caption") or "").strip()
        out = {
            "id": m["id"],
            "permalink": m.get("permalink", f"https://www.instagram.com/{username}/"),
            "image": f"{OUT_DIR.name}/{name}",
            "alt": (cap.replace("\n", " ")[:80] or "Instagramの投稿"),
            "type": m.get("media_type", "IMAGE"),
            "timestamp": m.get("timestamp", ""),
        }
        if extra:
            out.update(extra)
        return out

    posts = [entry(m, f"{m['id']}-{SQ_EDGE}.webp") for m in feed]
    decor_out = [entry(m, f"{m['id']}-{SQ_EDGE}.webp") for m in decor]
    kittens = []
    for m in kits:
        cap = (m.get("caption") or "").strip()
        ts = m.get("timestamp", "")
        date = f"{ts[0:4]}.{int(ts[5:7])}.{int(ts[8:10])}" if len(ts) >= 10 else ""
        kittens.append(entry(m, f"{m['id']}-kit{KIT_W}.webp",
                             {"title": title_of(cap), "date": date}))

    JSON_PATH.write_text(
        json.dumps({"username": username, "posts": posts, "decor": decor_out, "kittens": kittens},
                   ensure_ascii=False, indent=1) + "\n",
        encoding="utf-8")
    print(f"フィード {len(posts)} 件 / 装飾 {len(decor_out)} 件 / "
          f"募集中（「{KEYWORD}」を含む）{len(kittens)} 件 を書き出しました（@{username}）")
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        print(f"::error::Instagram取得に失敗: {e}")
        sys.exit(1)
