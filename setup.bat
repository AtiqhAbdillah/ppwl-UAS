@echo off
setlocal
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
    echo PHP tidak ditemukan. Tambahkan PHP 8.3 atau lebih baru ke PATH.
    exit /b 1
)

php -r "exit(PHP_VERSION_ID < 80300 ? 1 : 0);"
if errorlevel 1 (
    echo Aplikasi ini membutuhkan PHP 8.3 atau lebih baru.
    exit /b 1
)

php -m | findstr /i /c:"pdo_sqlite" >nul
if errorlevel 1 (
    echo Ekstensi PDO SQLite belum aktif di PHP.
    exit /b 1
)

where composer >nul 2>nul
if errorlevel 1 (
    echo Composer tidak ditemukan. Instal Composer lalu coba lagi.
    exit /b 1
)

where npm >nul 2>nul
if errorlevel 1 (
    echo npm tidak ditemukan. Instal Node.js lalu coba lagi.
    exit /b 1
)

if not exist ".env" (
    copy ".env.example" ".env" >nul
    if errorlevel 1 exit /b 1
)

if not exist "database\database.sqlite" (
    type nul > "database\database.sqlite"
    if errorlevel 1 exit /b 1
)

call composer install --no-interaction --prefer-dist
if errorlevel 1 exit /b 1

call npm ci --ignore-scripts
if errorlevel 1 exit /b 1

findstr /r /c:"^APP_KEY=$" ".env" >nul
if not errorlevel 1 (
    php artisan key:generate
    if errorlevel 1 exit /b 1
)

php artisan migrate --force
if errorlevel 1 exit /b 1

call npm run build
if errorlevel 1 exit /b 1

echo.
echo Setup selesai. Jalankan serve.bat untuk membuka aplikasi di localhost.
