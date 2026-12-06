import re, subprocess, sys, time

ADB = r"C:\Users\ADVAN\AppData\Local\Android\Sdk\platform-tools\adb.exe"
OUT = "app/build-logs/ui-probe.xml"


def dump():
    xml = subprocess.run([ADB, "shell", "uiautomator dump /sdcard/ui.xml; cat /sdcard/ui.xml"],
                         capture_output=True, text=True, encoding="utf-8", errors="replace").stdout
    open(OUT, "w", encoding="utf-8").write(xml)
    return xml


def find(xml, label):
    for m in re.finditer(r'<node[^>]*>', xml):
        tag = m.group(0)
        t = re.search(r'text="([^"]*)"', tag)
        b = re.search(r'bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"', tag)
        if t and b and t.group(1) == label:
            x1, y1, x2, y2 = [int(v) for v in b.groups()]
            return (x1 + x2) // 2, (y1 + y2) // 2  # dump 1:1 dengan layar
    return None


xml = dump()
if "Check-out" not in xml:
    subprocess.run([ADB, "shell", "input", "swipe", "540", "1800", "540", "600", "300"])
    time.sleep(1)
    xml = dump()

point = find(xml, "Check-out")
print("titik Check-out:", point)
if point:
    subprocess.run([ADB, "shell", "input", "tap", str(point[0]), str(point[1])])
    time.sleep(2)
    xml = dump()
    for label in ("Check-out ruangan?", "Check-out", "Batal"):
        print(label, "->", "ADA" if f'text="{label}"' in xml else "tidak ada")
