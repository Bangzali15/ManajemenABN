@echo off
echo ========================================
echo    SDIT - Sistem Absensi Guru
echo ========================================
echo.
echo Starting PHP Built-in Server...
echo Server akan berjalan di: http://localhost:8000
echo.
echo URL Admin Panel:
echo - Login: http://localhost:8000/admin/admin_login.php
echo - Dashboard: http://localhost:8000/admin/admin_dashboard.php
echo - Kelola Absensi: http://localhost:8000/admin/kelola_absensi_guru.php
echo.
echo Tekan Ctrl+C untuk menghentikan server
echo ========================================
echo.

cd /d "C:\xampp\htdocs\SDIT"
if exist "C:\xampp\php\php.exe" (
    C:\xampp\php\php.exe -S localhost:8000
) else (
    echo ERROR: PHP tidak ditemukan di C:\xampp\php\php.exe
    echo Pastikan XAMPP terinstall dengan benar
    echo.
    echo Alternatif: Coba jalankan manual dengan:
    echo php -S localhost:8000
    echo.
)

pause