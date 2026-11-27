@echo off
setlocal
cd /d "C:\ukomp"

echo [1/4] Menyalakan tunnel (window baru)...
start "BookPlay Tunnel" cmd /k "cd /d C:\ukomp && call start-usb-tunnel.bat"

echo [2/4] Menyalakan backend Laravel di port 8000 (window baru)...
start "BookPlay Backend" cmd /k "cd /d C:\ukomp\bookplay-backend && php artisan serve"

echo Menunggu 5 detik agar tunnel/backend siap...
timeout /t 5 /nobreak >nul

echo [3/4] Build APK dengan URL localhost...
cd /d "C:\ukomp\app"
call gradlew.bat assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/
if errorlevel 1 goto :gagal

echo [4/4] Install APK ke HP...
cd /d "C:\ukomp"
"%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe" install -r app\app\build\outputs\apk\debug\app-debug.apk
if errorlevel 1 goto :gagal

echo.
echo [OK] Selesai. Buka app di HP, lalu login.
pause
exit /b 0

:gagal
echo.
echo [ERROR] Ada langkah yang gagal. Cek window Tunnel/Backend.
pause
exit /b 1