@echo off
setlocal
cd /d "%~dp0"
if not exist "php\php.exe" goto missing
if not exist "web\index.php" goto missing
set "PORT="
for /f "delims=" %%P in ('php\php.exe -n port.php') do set "PORT=%%P"
if not defined PORT goto failed
echo Workly HR - http://127.0.0.1:%PORT%/
echo Giu cua so nay khi dung web. Nhan Ctrl+C de dung.
if not "%~1"=="--no-browser" start "" /b php\php.exe -n port.php %PORT%
php\php.exe -n -d extension_dir=php/ext -d extension=mbstring -d extension=pdo_sqlite -d display_errors=0 -S 127.0.0.1:%PORT% -t web
goto failed
:missing
echo Hay giai nen toan bo Workly-Portable.zip roi mo lai Chay-Web.bat o thu muc ngoai cung.
pause
exit /b 1
:failed
echo Khong khoi dong duoc. Can Windows 64-bit cho phep chay chuong trinh.
pause
exit /b 1
