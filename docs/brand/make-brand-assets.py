#!/usr/bin/env python3
"""Membuat aset logo PlayBook dari artwork resmi (monogram BP di latar gelap).

Sumber: docs/brand/logo-bp-source.jpg (736x736).
Keluaran web : bookplay-backend/public/brand/playbook-logo.png (512),
               playbook-logo-32.png, apple-touch-icon.png, favicon.ico
Keluaran app : drawable/ic_launcher_foreground.png (adaptive 432),
               drawable/ic_launcher_monochrome.png, mipmap-*/ic_launcher[_round].webp

Jalankan dari akar repo: python docs/brand/make-brand-assets.py
"""
from pathlib import Path

from PIL import Image, ImageDraw

ROOT = Path(__file__).resolve().parents[2]
SRC = ROOT / "docs/brand/logo-bp-source.jpg"
PUBLIC = ROOT / "bookplay-backend/public/brand"
RES = ROOT / "app/app/src/main/res"

BG = (30, 30, 30)          # #1E1E1E, sama dengan latar artwork
MONOGRAM = (232, 234, 238)  # warna monogram pada artwork


def source() -> Image.Image:
    return Image.open(SRC).convert("RGB")


def square(img: Image.Image, size: int) -> Image.Image:
    """Skala artwork persis seperti aslinya (latar ikut), tanpa distorsi."""
    side = min(img.size)
    left = (img.width - side) // 2
    top = (img.height - side) // 2
    return img.crop((left, top, left + side, top + side)).resize((size, size), Image.LANCZOS)


def circular(img: Image.Image, size: int) -> Image.Image:
    tile = square(img, size).convert("RGBA")
    mask = Image.new("L", (size, size), 0)
    ImageDraw.Draw(mask).ellipse((0, 0, size - 1, size - 1), fill=255)
    tile.putalpha(mask)
    return tile


def monogram_mask(size: int) -> Image.Image:
    """Ambil hanya bentuk monogram terang (untuk themed/monochrome icon)."""
    gray = Image.open(SRC).convert("L")
    mask = Image.new("L", gray.size, 0)
    src_px = gray.load()
    dst_px = mask.load()

    for y in range(gray.height):
        for x in range(gray.width):
            v = src_px[x, y]
            dst_px[x, y] = 0 if v <= 90 else (255 if v >= 140 else int((v - 90) / 50 * 255))

    bbox = mask.getbbox()
    if bbox:
        mask = mask.crop(bbox)

    canvas = Image.new("L", (size, size), 0)
    mw, mh = mask.size
    scale = min((size * 0.52) / mw, (size * 0.52) / mh)
    resized = mask.resize((max(1, round(mw * scale)), max(1, round(mh * scale))), Image.LANCZOS)
    canvas.paste(resized, ((size - resized.width) // 2, (size - resized.height) // 2))
    return canvas


def monochrome(size: int) -> Image.Image:
    out = Image.new("RGBA", (size, size), (255, 255, 255, 0))
    out.putalpha(monogram_mask(size))
    return out


if __name__ == "__main__":
    PUBLIC.mkdir(parents=True, exist_ok=True)
    (RES / "drawable").mkdir(parents=True, exist_ok=True)

    art = source()

    square(art, 512).save(PUBLIC / "playbook-logo.png")
    square(art, 180).save(PUBLIC / "apple-touch-icon.png")
    square(art, 32).save(PUBLIC / "playbook-logo-32.png")
    square(art, 64).save(PUBLIC / "favicon.png")
    Image.open(PUBLIC / "favicon.png").save(
        ROOT / "bookplay-backend/public/favicon.ico",
        sizes=[(16, 16), (32, 32), (48, 48)],
    )

    # Adaptive: foreground memuat artwork yang sama (latar gelap menyatu dengan
    # background #1E1E1E), sehingga hasil di layar identik dengan logo aslinya.
    square(art, 432).save(RES / "drawable/ic_launcher_foreground.png")
    monochrome(432).save(RES / "drawable/ic_launcher_monochrome.png")

    for dpi, size in {"mdpi": 48, "hdpi": 72, "xhdpi": 96, "xxhdpi": 144, "xxxhdpi": 192}.items():
        folder = RES / f"mipmap-{dpi}"
        folder.mkdir(parents=True, exist_ok=True)
        square(art, size).save(folder / "ic_launcher.webp", "WEBP", quality=100, method=6)
        circular(art, size).save(folder / "ic_launcher_round.webp", "WEBP", quality=100, method=6)

    print("Logo resmi dipakai untuk web dan ikon Android.")
