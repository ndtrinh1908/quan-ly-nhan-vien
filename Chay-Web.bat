@echo off
setlocal
cd /d "%~dp0"
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" set "PHP=php"
"%PHP%" -v >nul 2>&1
if errorlevel 1 (
    echo Khong tim thay PHP. Kiem tra C:\xampp\php hoac PATH.
    pause
    exit /b 1
)
set "FLAGS="
"%PHP%" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);"
if errorlevel 1 set "FLAGS=-n -d extension_dir=C:\xampp\php\ext -d extension=mbstring -d extension=pdo_sqlite"
"%PHP%" %FLAGS% -r "exit(PHP_VERSION_ID >= 80000 && extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);"
if errorlevel 1 (
    echo Can PHP 8 voi pdo_sqlite va mbstring. Xem README.md.
    pause
    exit /b 1
)
echo Mo http://127.0.0.1:8080 trong trinh duyet. Nhan Ctrl+C de dung.
"%PHP%" %FLAGS% -S 127.0.0.1:8080
pause
