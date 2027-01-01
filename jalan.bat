```bat
@echo off
cd /d "%~dp0"

echo ========================================
echo          SIANTAR SERVER
echo ========================================

start "SiAntar API Server" cmd /k "php artisan serve --host=0.0.0.0 --port=8000"

start "SiAntar Scheduler" cmd /k "php artisan schedule:work"

start "SiAntar Reverb" cmd /k "php artisan reverb:start --host=0.0.0.0 --port=8080"

echo.
echo Semua layanan SiAntar sedang dijalankan.
echo API       : http://127.0.0.1:8000
echo Reverb    : http://127.0.0.1:8080
echo.
pause
```