@echo off
title CKT Archive & Stickers - Laravel Server
echo ======================================================
echo   Commune de Kasba Tadla - Archive & Stickers System
echo ======================================================
echo.
echo [1/2] Checking XAMPP MariaDB (MySQL)...
netstat -an | findstr ":3306 " >nul
if errorlevel 1 (
    echo Starting XAMPP MariaDB...
    start "" /B "C:\xampp\mysql\bin\mysqld.exe" --defaults-file="C:\xampp\mysql\bin\my.ini" --standalone
    timeout /t 3 /nobreak >nul
) else (
    echo MariaDB is already running on port 3306.
)

echo.
echo [2/2] Starting Laravel server on http://127.0.0.1:8000 ...
echo Press Ctrl+C to stop.
echo.
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
