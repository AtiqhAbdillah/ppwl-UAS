@echo off
cd /d "%~dp0"
title Laravel Development Server - Komunitas Literasi
if not exist ".env" (
    echo File .env belum ada. Jalankan setup.bat terlebih dahulu.
    exit /b 1
)
if not exist "vendor\autoload.php" (
    echo Dependensi Laravel belum terpasang. Jalankan setup.bat terlebih dahulu.
    exit /b 1
)
if not exist "public\build\manifest.json" (
    echo Aset frontend belum dibangun. Jalankan setup.bat terlebih dahulu.
    exit /b 1
)
echo Menjalankan aplikasi di http://127.0.0.1:8000 ...

if exist "D:\xampp\php\php.exe" (
    "D:\xampp\php\php.exe" -d opcache.enable=0 artisan serve --host=127.0.0.1 --port=8000
) else if exist "C:\xampp\php\php.exe" (
    "C:\xampp\php\php.exe" -d opcache.enable=0 artisan serve --host=127.0.0.1 --port=8000
) else if exist "D:\Apps\php84\php.exe" (
    "D:\Apps\php84\php.exe" -d opcache.enable=0 artisan serve --host=127.0.0.1 --port=8000
) else (
    call php.bat -d opcache.enable=0 artisan serve --host=127.0.0.1 --port=8000
)
