#!/usr/bin/env python3
"""Membuat ulang ikon peluncur PlayBook dari logo B+P.

Sumber: docs/brand/logo-bp-source.jpg (736x736, latar #1E1E1E, monogram terang).
Keluaran:
  app/app/src/main/res/drawable/ic_launcher_foreground.png   (adaptive, 432px)
  app/app/src/main/res/drawable/ic_launcher_monochrome.png   (themed icon)
  app/app/src/main/res/mipmap-*/ic_launcher[_round].webp       (legacy 48..192)

Jalankan dari akar repo:  python docs/brand/make-app-icon.py
Butuh Pillow:             python -m pip install pillow
"""
from pathlib import Path

from PIL import Image, ImageDraw

SRC = Path("docs/brand/logo-bp-source.jpg")
RES = Path("app/app/src/main/res")

MARKS = (232, 234, 238)   # warna monogram
BG = (30, 30, 30)         # #1E1E1E, sama dengan latar logo


def alpha_mask(img: Image.Image) -> Image.Image:
    """Latar gelap (~33) -> transparan, monogram terang (~210) -> opaque."""
    px = img.load()
    mask = Image.new("L", img.size, 0)
    mp = mask.load()
    for y in range(img.size[1]):
        for x in range(img.size[0]):
            v = px[x, y]
            mp[x, y] = 0 if v <= 90 else (255 if v >= 140 else int((v - 90) / 50 * 255))
    return mask


def mark_only(src: Image.Image, box: int, colorize=None) -> Image.Image:
    mask = alpha_mask(src)
    bbox = mask.getbbox()
    mask = mask.crop(bbox)
    mw, mh = mask.size
    scale = min(box / mw, box / mh)
    size = (max(1, round(mw * scale)), max(1, round(mh * scale)))
    m = mask.resize(size, Image.LANCZOS)
    out = Image.new("RGBA", size, (colorize or MARKS) + (0,))
    out.putalpha(m)
    return out


def compose(canvas: int, ratio: float, bg=None, circle=False, colorize=None) -> Image.Image:
    img = Image.new("RGBA", (canvas, canvas), (0, 0, 0, 0))
    if bg is not None:
        if circle:
            ImageDraw.Draw(img).ellipse((0, 0, canvas - 1, canvas - 1), fill=bg + (255,))
        else:
            img.paste(bg + (255,), (0, 0, canvas, canvas))
    mark = mark_only(SRC_IMG, int(canvas * ratio), colorize)
    img.alpha_composite(mark, ((canvas - mark.width) // 2, (canvas - mark.height) // 2))
    return img


SRC_IMG = Image.open(SRC).convert("L")

if __name__ == "__main__":
    # Adaptive: monogram 52% dari kanvas 108dp -> aman di safe zone 66dp.
    compose(432, 0.52).save(RES / "drawable/ic_launcher_foreground.png")
    compose(432, 0.52, colorize=(255, 255, 255)).save(RES / "drawable/ic_launcher_monochrome.png")

    for dpi, size in {"mdpi": 48, "hdpi": 72, "xhdpi": 96, "xxhdpi": 144, "xxxhdpi": 192}.items():
        folder = RES / f"mipmap-{dpi}"
        folder.mkdir(parents=True, exist_ok=True)
        compose(size, 0.66, bg=BG).save(folder / "ic_launcher.webp", "WEBP", quality=100, method=6)
        compose(size, 0.62, bg=BG, circle=True).save(folder / "ic_launcher_round.webp", "WEBP", quality=100, method=6)

    print("Ikon dibuat: foreground, monochrome, 5 densitas legacy.")
