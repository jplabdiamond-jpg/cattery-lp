#!/usr/bin/env python3
"""手元の画像から Instagram セクションの表示データを作る（個人アカウント向けの手動運用）。

使い方:
    python3 scripts/build_instagram.py <画像フォルダ>

<画像フォルダ> の中身:
    - 画像ファイル（.jpg / .jpeg / .png / .webp）をファイル名順に並べたもの
    - links.txt（任意）… 1行1件、画像と同じ順番で投稿URLを書く
          https://www.instagram.com/p/XXXX/
          https://www.instagram.com/reel/YYYY/ | 動画 | らむちゃんの朝の運動
      「| 動画」を付けると再生マークが出ます。そのあとに説明文（alt）を書けます。
      行が足りない分はプロフィールへのリンクになります。先頭が # の行は無視します。

出力:
    ig/01.webp …（正方形にトリムして640pxのWebP）
    instagram.json
"""
import json, re, sys, pathlib
from PIL import Image

EDGE, QUALITY = 640, 82
EXTS = {".jpg", ".jpeg", ".png", ".webp"}
PROFILE = "https://www.instagram.com/mememarufamily/"
OUT_DIR = pathlib.Path("ig")


def read_links(folder):
    """links.txt を [(url, is_video, alt), ...] にして返す。"""
    path = folder / "links.txt"
    if not path.exists():
        return []
    rows = []
    for line in path.read_text(encoding="utf-8").splitlines():
        line = line.strip()
        if not line or line.startswith("#"):
            continue
        parts = [p.strip() for p in line.split("|")]
        url = parts[0]
        is_video = len(parts) > 1 and parts[1] in ("動画", "video", "VIDEO", "reel", "REEL")
        alt = parts[2] if len(parts) > 2 else ""
        rows.append((url, is_video, alt))
    return rows


def main(argv):
    if len(argv) != 2:
        print(__doc__)
        return 2
    folder = pathlib.Path(argv[1])
    if not folder.is_dir():
        print(f"フォルダが見つかりません: {folder}")
        return 1

    images = sorted(p for p in folder.iterdir() if p.suffix.lower() in EXTS)
    if not images:
        print(f"画像が見つかりません（対応拡張子: {', '.join(sorted(EXTS))}）")
        return 1

    links = read_links(folder)
    if links and len(links) < len(images):
        print(f"注意: links.txt は {len(links)} 行、画像は {len(images)} 枚です。"
              f"不足分はプロフィールへのリンクになります。")

    OUT_DIR.mkdir(exist_ok=True)
    for old in OUT_DIR.glob("*.webp"):   # 作り直しのたびに一掃する
        old.unlink()

    posts = []
    for i, src in enumerate(images):
        im = Image.open(src).convert("RGB")
        w, h = im.size
        side = min(w, h)                 # 中央で正方形にトリム
        im = im.crop(((w - side) // 2, (h - side) // 2,
                      (w + side) // 2, (h + side) // 2)).resize((EDGE, EDGE), Image.LANCZOS)
        name = f"{i + 1:02d}.webp"
        im.save(OUT_DIR / name, "WEBP", quality=QUALITY, method=6)

        url, is_video, alt = links[i] if i < len(links) else (PROFILE, False, "")
        posts.append({
            "id": f"m{i + 1:02d}",
            "permalink": url,
            "image": f"{OUT_DIR.name}/{name}",
            "alt": alt or "Instagramの投稿",
            "type": "VIDEO" if is_video else "IMAGE",
        })
        kb = (OUT_DIR / name).stat().st_size // 1024
        print(f"  {name}  ← {src.name}  ({w}x{h} → {EDGE}x{EDGE}, {kb}KB)")

    username = re.sub(r"[^\w.]", "", PROFILE.rstrip("/").rsplit("/", 1)[-1])
    pathlib.Path("instagram.json").write_text(
        json.dumps({"username": username, "posts": posts}, ensure_ascii=False, indent=1) + "\n",
        encoding="utf-8")
    print(f"\n{len(posts)} 件を書き出しました。instagram.json と ig/ をコミットしてください。")
    if len(posts) not in (2, 3, 4, 6):
        print(f"注意: {len(posts)} 枚だと列（6/3/2）で割り切れず、最終行に余りが出ます。"
              f"6枚がおすすめです。")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
