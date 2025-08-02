@echo off
echo ========================================
echo    SDIT SERVER - PORT 5774
echo ========================================
echo.
echo Starting server di: http://localhost:5774
echo.
echo URL Admin Panel:
echo - Login: http://localhost:5774/admin/admin_login.php
echo - Dashboard: http://localhost:5774/admin/admin_dashboard.php
echo - Kelola Absensi: http://localhost:5774/admin/kelola_absensi_guru.php
echo.
echo Tekan Ctrl+C untuk stop server
echo ========================================
echo.

REM Cek apakah PHP ada di berbagai lokasi
if exist "C:\php\php.exe" (
    echo Using PHP from C:\php\
    cd /d "%~dp0"
    C:\php\php.exe -S localhost:5774
) else if exist "C:\xampp\php\php.exe" (
    echo Using PHP from XAMPP
    cd /d "%~dp0"
    C:\xampp\php\php.exe -S localhost:5774
) else if exist "php.exe" (
    echo Using PHP from PATH
    cd /d "%~dp0"
    php.exe -S localhost:5774
) else (
    echo ERROR: PHP tidak ditemukan!
    echo.
    echo Silakan:
    echo 1. Download PHP dari: https://windows.php.net/downloads/
    echo 2. Extract ke C:\php\
    echo 3. Atau install XAMPP
    echo.
    pause
)

pause