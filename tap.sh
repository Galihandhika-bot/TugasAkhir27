#!/usr/bin/env bash
# Tap elemen berdasarkan teks (uiautomator dump). Pemakaian: ./tap.sh "Teks" [tunggu-detil]
set -euo pipefail
export PATH="$PATH:$HOME/AppData/Local/Android/Sdk/platform-tools"
export MSYS2_ARG_CONV_EXCL="*"

needle="$1"
index="${2:-0}"

adb shell uiautomator dump //sdcard/ui.xml >/dev/null 2>&1
adb exec-out cat /sdcard/ui.xml > .ui.xml

coords=$(python - "$needle" "$index" <<'PY'
import re, sys

needle, index = sys.argv[1], int(sys.argv[2])
xml = open('C:/TA27/.ui.xml', encoding='utf-8').read()
hits = []

for m in re.finditer(r'<node[^>]*>', xml):
    tag = m.group(0)
    text = (re.search(r'text="([^"]*)"', tag) or re.search(r'text=""', tag)).group(1)
    desc = re.search(r'content-desc="([^"]*)"', tag)
    label = text or (desc.group(1) if desc else '')
    label = label.replace('&amp;', '&').replace('&#10;', '\n')

    if label == needle or (needle in label and label):
        bounds = [int(x) for x in re.findall(r'\d+', re.search(r'bounds="([^"]*)"', tag).group(1))]

        # Node dengan bounds 0x0 (mis. item nav yang belum ter-layout) dilewati.
        if bounds[2] - bounds[0] <= 0 or bounds[3] - bounds[1] <= 0:
            continue

        hits.append(((bounds[0] + bounds[2]) // 2, (bounds[1] + bounds[3]) // 2, label))

if len(hits) <= index:
    sys.exit(f'NOTFOUND {needle!r} (hits={len(hits)})')

x, y, label = hits[index]
print(f'{x} {y}')
PY
)

read -r x y <<< "$coords"
echo "tap $needle -> $x,$y"
adb shell input tap "$x" "$y"
