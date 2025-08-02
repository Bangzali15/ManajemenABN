# 🚀 SDIT - Cara Menjalankan Server

## ⚡ Cara Cepat (Tinggal Klik)

1. **Double-click file `start_server.bat`**
2. **Server akan otomatis berjalan di `http://localhost:8000`**

## 🌐 URL yang Bisa Diakses

### Admin Panel:
- **Login**: http://localhost:8000/admin/admin_login.php
- **Dashboard**: http://localhost:8000/admin/admin_dashboard.php  
- **Data Siswa**: http://localhost:8000/admin/data_siswa.php
- **Data Guru**: http://localhost:8000/admin/data_guru.php
- **Kelola Absensi**: http://localhost:8000/admin/kelola_absensi_guru.php

### Aplikasi Guru:
- **Absensi Guru**: http://localhost:8000/absensi_guru.php
- **Dashboard**: http://localhost:8000/index.php

## 🛑 Cara Menghentikan Server

- Tekan **Ctrl + C** di command prompt
- Atau tutup window command prompt

## ⚠️ Catatan Penting

1. **MySQL harus tetap berjalan** (bisa dari XAMPP Control Panel)
2. **Jangan tutup command prompt** selama menggunakan aplikasi
3. **Port 8000** harus bebas (tidak digunakan aplikasi lain)

## 🔧 Jika Ada Masalah

- **Port sudah digunakan**: Edit file `start_server.bat`, ganti `8000` dengan port lain
- **PHP tidak ditemukan**: Pastikan XAMPP terinstall di `C:\xampp\`
- **Database error**: Pastikan MySQL service berjalan

---
**Developed by**: Tim Pengembang SDIT
**Version**: 1.0.0