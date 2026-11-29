@echo off
setlocal
cd /d "C:\ukomp"

echo [1/6] Menyalakan tunnel (window baru)...
start "BookPlay Tunnel" cmd /k "cd /d C:\ukomp && call start-usb-tunnel.bat"

echo [2/6] Menyalakan backend Laravel di port 8000 (window baru)...
start "BookPlay Backend" cmd /k "cd /d C:\ukomp\bookplay-backend && php artisan serve"

echo [3/6] Menyalakan queue worker (email struk & notifikasi)...
start "BookPlay Queue" cmd /k "cd /d C:\ukomp\bookplay-backend && php artisan queue:work --tries=3 --timeout=120"

echo [4/6] Menyalakan scheduler (auto check-out tiap menit)...
start "BookPlay Scheduler" cmd /k "cd /d C:\ukomp\bookplay-backend && php artisan schedule:work"

echo Menunggu 5 detik agar tunnel/backend siap...
timeout /t 5 /nobreak >nul

echo [5/6] Build APK dengan URL localhost...
cd /d "C:\ukomp\app"
call gradlew.bat assembleDebug -PBOOKPLAY_API_BASE_URL=http://localhost:8000/api/v1/
if errorlevel 1 goto :gagal

echo [6/6] Install APK ke HP...
cd /d "C:\ukomp"
"%LOCALAPPDATA%\Android\Sdk\platform-tools\adb.exe" install -r app\app\build\outputs\apk\debug\app-debug.apk
if errorlevel 1 goto :gagal

echo.
echo [OK] Selesai. Buka app di HP, lalu login.
echo      Queue dan scheduler berjalan di window terpisah - jangan ditutup selama development.
pause
exit /b 0

:gagal
echo.
echo [GAGAL] Periksa pesan error di atas.
pause
exit /b 1
