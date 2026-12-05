"""Ambil 15 tangkapan layar admin dari perangkat lewat adb (A6).

Prasyarat:
  - backend hidup di 127.0.0.1:8000 + `adb reverse tcp:8000 tcp:8000`
  - aplikasi sudah login admin (sesi admin tersimpan), cabang aktif sudah dipilih
    kalau akunnya super admin (kalau tidak, layar tertentu menampilkan data gabungan)

Pakai:
  python docs/screenshots/shoot-admin.py            # ambil semua
  python docs/screenshots/shoot-admin.py 04 11      # hanya nomor tertentu
"""
import os
import re
import subprocess
import sys
import time

ADB = os.environ.get(
    "ADB",
    r"C:\Users\ADVAN\AppData\Local\Android\Sdk\platform-tools\adb.exe",
)
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "admin")
PKG = "com.example.ukomp"

# (nomor, nama berkas, judul yang harus terlihat, jalur menu)
SHOTS = [
    ("01", "dashboard", "Dashboard", []),
    ("02", "scan", "Scan tiket", []),
    ("03", "booking", "Booking", []),
    ("04", "tiket", "Tiket", []),
    ("05", "lainnya", "Akun & pengaturan", []),
    ("06", "ruangan", "Ruangan", ["Ruangan"]),
    ("07", "kategori-ruangan", "Kategori ruangan", ["Kategori ruangan"]),
    ("08", "fnb", "F&B", ["F&B"]),
    ("09", "bundling", "Bundling", ["Bundling"]),
    ("10", "jam-operasional", "Jam operasional", ["Jam operasional"]),
    ("11", "laporan", "Laporan", ["Laporan"]),
    ("12", "log-aktivitas", "Log aktivitas", ["Log aktivitas"]),
    ("13", "cabang", "Cabang", ["Cabang"]),
    ("14", "pengguna", "Pengguna", ["Pengguna"]),
    ("15", "transaksi", "Transaksi", ["Transaksi"]),
]

TAB = {"Dashboard": (108, 2150), "Scan": (324, 2150), "Booking": (540, 2150),
       "Tiket": (756, 2150), "Lainnya": (972, 2150)}


def adb(*args, binary=False):
    res = subprocess.run([ADB, *args], capture_output=True)
    return res.stdout if binary else res.stdout.decode("utf-8", "replace")


def nodes():
    adb("shell", "uiautomator", "dump", "/sdcard/ui.xml")
    xml = adb("exec-out", "cat", "/sdcard/ui.xml")
    found = {}
    for m in re.finditer(r'text="([^"]+)"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"', xml):
        text, x1, y1, x2, y2 = m.groups()
        text = text.replace("&amp;", "&")
        if text.strip():
            found.setdefault(text, ((int(x1) + int(x2)) // 2, (int(y1) + int(y2)) // 2))
    return found


def tap(x, y, wait=1.2):
    adb("shell", "input", "tap", str(x), str(y))
    time.sleep(wait)


def scroll_down():
    adb("shell", "input", "swipe", "540", "1800", "540", "900", "300")
    time.sleep(1.5)


def find(text, scrolls=3):
    for _ in range(scrolls + 1):
        got = nodes()
        if text in got:
            return got[text]
        scroll_down()
    return None


def ensure_admin():
    adb("shell", "am", "start", "-n", f"{PKG}/.MainActivity")
    time.sleep(6)
    if "Admin BookPlay" in nodes():
        return
    # Panel admin dibuka dari Profil → "Buka panel admin" (sesi admin tersimpan).
    tap(*TAB["Lainnya"], wait=2.5)  # tab paling kanan = Profil
    pos = find("Buka panel admin", scrolls=1)
    if not pos:
        pos = find("Masuk sebagai admin", scrolls=0)
    if not pos:
        raise SystemExit("Tidak bisa masuk panel admin: sesi admin tidak ada.")
    tap(*pos, wait=4)


def back_to_menu():
    pos = nodes().get("← Kembali ke menu")
    if pos:
        tap(*pos, wait=1.5)


def shot(number, name, expect_title, menu):
    if not menu:
        tab = {"01": "Dashboard", "02": "Scan", "03": "Booking",
               "04": "Tiket", "05": "Lainnya"}[number]
        tap(*TAB[tab], wait=3.5)
        if tab == "Lainnya" and number == "05":
            adb("shell", "input", "swipe", "540", "900", "540", "1800", "200")  # ke atas
            time.sleep(1)
    else:
        tap(*TAB["Lainnya"], wait=2.5)
        pos = find(menu[0])
        if not pos:
            raise SystemExit(f"Menu '{menu[0]}' tidak ditemukan untuk {name}")
        tap(*pos, wait=4)

    got = nodes()
    if expect_title not in got and expect_title != "Akun & pengaturan":
        raise SystemExit(f"{number} {name}: teks '{expect_title}' tidak muncul di layar")

    path = os.path.join(OUT, f"{number}-{name}.png")
    with open(path, "wb") as fh:
        fh.write(adb("exec-out", "screencap", "-p", binary=True))
    print(f"OK  {number}-{name}.png  ({os.path.getsize(path) // 1024} KB)")
    back_to_menu()


def main():
    only = set(sys.argv[1:])
    ensure_admin()
    os.makedirs(OUT, exist_ok=True)
    for number, name, title, menu in SHOTS:
        if only and number not in only:
            continue
        shot(number, name, title, menu)
    print("selesai")


if __name__ == "__main__":
    main()
