@echo off
setlocal EnableExtensions EnableDelayedExpansion

REM ============================================================
REM  BookPlay - pakai tunnel ngrok untuk build APK
REM
REM  ngrok gratis menghasilkan URL baru setiap kali dijalankan,
REM  jadi URL itu tidak boleh ditulis manual berulang kali.
REM  Skrip ini mengambil URL aktif dari API lokal ngrok
REM  (http://127.0.0.1:4040), menyimpannya ke app\local.properties,
REM  lalu membangun APK dengan URL tersebut.
REM
REM  Pakai:  use-ngrok.bat          (build + pasang kalau HP tersambung)
REM          use-ngrok.bat --build  (build saja, tanpa install)
REM
REM  Prasyarat: ngrok sudah jalan (mis. `ngrok http 8000`) dan
REM  backend Laravel hidup di port 8000.
REM ============================================================

cd /d "%~dp0"

set "BUILD_ONLY=0"
if /i "%~1"=="--build" set "BUILD_ONLY=1"

echo [1/4] Membaca URL tunnel ngrok...
for /f "usebackq delims=" %%U in (`powershell -NoProfile -Command "try { (Invoke-RestMethod -TimeoutSec 5 http://127.0.0.1:4040/api/tunnels).tunnels | Where-Object { $_.proto -eq 'https' } | Select-Object -First 1 -ExpandProperty public_url } catch { '' }"`) do set "NGROK_URL=%%U"

if not defined NGROK_URL (
    echo [ERROR] Tidak ada tunnel https di http://127.0.0.1:4040
    echo         Jalankan dulu:  ngrok http 8000
    pause
    exit /b 1
)

set "API_URL=%NGROK_URL%/api/v1/"
echo         URL API: %API_URL%

echo [2/4] Menulis URL ke app\local.properties...
powershell -NoProfile -Command ^
  "$p = 'app\local.properties';" ^
  "$line = 'BOOKPLAY_API_BASE_URL=%API_URL%';" ^
  "if (Test-Path $p) { $c = Get-Content $p; if ($c -match '^BOOKPLAY_API_BASE_URL=') { $c = $c -replace '^BOOKPLAY_API_BASE_URL=.*', $line } else { $c += $line }; Set-Content -Path $p -Value $c -Encoding ascii } else { Set-Content -Path $p -Value $line -Encoding ascii }"
if errorlevel 1 (
    echo [ERROR] Gagal menulis app\local.properties
    pause
    exit /b 1
)

echo [3/4] Build APK (debug) dengan URL ngrok...
call app\gradlew.bat -p app assembleDebug "-PBOOKPLAY_API_BASE_URL=%API_URL%"
if errorlevel 1 (
    echo [GAGAL] Build APK gagal, lihat pesan di atas.
    pause
    exit /b 1
)

if "%BUILD_ONLY%"=="1" (
    echo.
    echo [OK] APK siap: app\app\build\outputs\apk\debug\app-debug.apk
    echo      URL yang tertanam: %API_URL%
    exit /b 0
)

echo [4/4] Memasang APK ke HP...
set "ADB="
for %%A in (adb.exe) do if exist "%%~$PATH:A" set "ADB=%%~$PATH:A"
if not defined ADB if exist "%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe" set "ADB=%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe"

if not defined ADB (
    echo [PERINGATAN] adb tidak ditemukan. Pasang APK manual:
    echo               app\app\build\outputs\apk\debug\app-debug.apk
    pause
    exit /b 0
)

"%ADB%" install -r app\app\build\outputs\apk\debug\app-debug.apk
if errorlevel 1 (
    echo [PERINGATAN] Install gagal ^(HP belum tersambung / izin USB?^).
    echo               APK tetap sudah dibangun dengan URL: %API_URL%
    pause
    exit /b 0
)

echo.
echo [OK] Selesai. Aplikasi sekarang memakai tunnel:
echo      %API_URL%
echo      Catatan: kalau ngrok di-restart, jalankan skrip ini lagi.
pause
exit /b 0
