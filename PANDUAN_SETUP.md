# 🚀 PANDUAN SETUP SERVER PORT 5774

## ⚡ Cara Setup (Tanpa XAMPP)

### **Langkah 1: Download PHP**
1. Buka: https://windows.php.net/downloads/releases/
2. Download: **PHP 8.2 Thread Safe (x64) - ZIP**
3. Extract ke folder: **`C:\php\`**

### **Langkah 2: Setup Database**
- Tetap gunakan **MySQL dari XAMPP** atau install **MySQL standalone**
- Pastikan database `sdit` sudah ada

### **Langkah 3: Jalankan Server**
1. Double-click: **`start_server_5774.bat`**
2. Server akan berjalan di: **`http://localhost:5774`**

## 🌐 **URL yang Bisa Diakses:**

- **Admin Login**: http://localhost:5774/admin/admin_login.php
- **Dashboard**: http://localhost:5774/admin/admin_dashboard.php
- **Kelola Absensi**: http://localhost:5774/admin/kelola_absensi_guru.php
- **Absensi Guru**: http://localhost:5774/absensi_guru.php

## 🔧 **Alternatif Jika PHP Tidak Ada:**

### **Opsi 1: Gunakan XAMPP PHP**
- File batch akan otomatis detect PHP dari XAMPP
- Tidak perlu download PHP terpisah

### **Opsi 2: Tambah PHP ke PATH**
1. Download PHP ke folder manapun
2. Tambahkan folder PHP ke Windows PATH
3. Restart Command Prompt

## ⚠️ **Catatan Penting:**

1. **MySQL harus tetap berjalan** (dari XAMPP atau service)
2. **Port 5774** harus bebas
3. **Jangan tutup Command Prompt** saat server berjalan

## 🛑 **Cara Stop Server:**
- Tekan **Ctrl + C** di Command Prompt
- Atau tutup window Command Prompt

---
**Server akan berjalan di**: `http://localhost:5774/`