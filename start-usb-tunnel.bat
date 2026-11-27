@echo off
setlocal EnableExtensions EnableDelayedExpansion

REM ============================================================
REM  BookPlay USB Tunnel (adb reverse)
REM  Menghubungkan HP ke backend Laravel di PC lewat USB.
REM  Setelah tunnel aktif, di HP pakai:
REM     http://localhost:8000/api/v1/
REM  Port 8080 (Reverb) juga diteruskan untuk websocket.
REM ============================================================

REM ---- Konfigurasi port (ubah di sini bila perlu) ----
set "API_PORT=8000"
set "REVERB_PORT=8080"

REM ---- Cari adb ----
set "ADB="
for %%A in (adb.exe) do if exist "%%~$PATH:A" set "ADB=%%~$PATH:A"

if not defined ADB if exist "%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe" set "ADB=%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe"
if not defined ADB if exist "%USERPROFILE%\AppData\Local\Android\Sdk\platform-tools\adb.exe" set "ADB=%USERPROFILE%\AppData\Local\Android\Sdk\platform-tools\adb.exe"
if not defined ADB if exist "%ANDROID_HOME%\platform-tools\adb.exe" set "ADB=%ANDROID_HOME%\platform-tools\adb.exe"

if not defined ADB (
    echo [ERROR] adb tidak ditemukan.
    echo         Install Android platform-tools atau tambahkan ke PATH.
    echo         Lokasi umum: %LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe
    pause
    exit /b 1
)

echo [INFO] adb   : %ADB%
echo [INFO] API  : tcp:%API_PORT%
echo [INFO] WS   : tcp:%REVERB_PORT%
echo.

REM ---- Nyalakan server & tunggu USB ----
echo [INFO] Menyalakan adb server...
"%ADB%" start-server >nul

echo [INFO] Menunggu perangkat (colok USB + izinkan USB debugging)...
"%ADB%" wait-for-device

echo [INFO] Daftar perangkat:
"%ADB%" devices
echo.

REM ---- Bersihkan reverse lama agar tidak bentrok ----
"%ADB%" -d reverse --remove tcp:%API_PORT% >nul 2>&1
"%ADB%" -d reverse --remove tcp:%REVERB_PORT% >nul 2>&1

REM ---- Buat tunnel ----
echo [INFO] Membuat tunnel API  %API_PORT% ...
"%ADB%" -d reverse tcp:%API_PORT% tcp:%API_PORT%
if errorlevel 1 goto :gagal

echo [INFO] Membuat tunnel WS   %REVERB_PORT% ...
"%ADB%" -d reverse tcp:%REVERB_PORT% tcp:%REVERB_PORT%
if errorlevel 1 goto :gagal

echo.
echo [OK] Tunnel aktif:
"%ADB%" -d reverse --list
echo.
echo  Di HP, set base URL aplikasi ke:
echo     http://localhost:%API_PORT%/api/v1/
echo.
echo  Selesai. Tunnel TETAP AKTIF sampai perangkat dilepas atau adb server dimatikan.
echo  Untuk menutup tunnel: "%ADB%" -d reverse --remove-all
echo.
echo  Tekan tombol apa saja untuk menutup jendela ini.
pause >nul
exit /b 0

:gagal
echo.
echo [ERROR] Gagal membuat tunnel. Pastikan USB debugging aktif
echo         dan perangkat sudah diizinkan di dialog "Allow USB debugging".
"%ADB%" devices
pause
exit /b 1