@echo off
setlocal
set "PHP_EXE="
if exist "D:\xampp\php\php.exe" (
    set "PHP_EXE=D:\xampp\php\php.exe"
) else if exist "C:\xampp\php\php.exe" (
    set "PHP_EXE=C:\xampp\php\php.exe"
) else if exist "D:\Apps\php84\php.exe" (
    set "PHP_EXE=D:\Apps\php84\php.exe"
)

if not defined PHP_EXE (
    for /f "delims=" %%P in ('where.exe php.exe 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%P"
)

if not defined PHP_EXE (
    echo PHP executable not found. Add PHP to PATH. 1>&2
    exit /b 1
)

"%PHP_EXE%" -d opcache.enable=0 %*
exit /b %errorlevel%
