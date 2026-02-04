# Aplikasi Antrian - Dokumentasi Lengkap

## 📋 Daftar Isi
1. [Pengenalan](#pengenalan)
2. [Persyaratan Sistem](#persyaratan-sistem)
3. [Instalasi](#instalasi)
4. [Struktur Folder](#struktur-folder)
5. [Panduan Pengguna](#panduan-pengguna)
6. [API Reference](#api-reference)
7. [Troubleshooting](#troubleshooting)

## 🎯 Pengenalan

Aplikasi Antrian adalah sistem manajemen antrian berbasis web yang dirancang untuk mengelola dan memantau antrian pelayanan di kantor atau layanan publik. Aplikasi ini menyediakan:

- **Ambil Nomor Antrian**: Pengunjung dapat mengambil nomor antrian untuk loket pilihan
- **Panel Petugas**: Petugas dapat memanggil antrian dan menandai selesai
- **Display Monitor**: Menampilkan antrian yang sedang berjalan secara real-time
- **Dashboard Admin**: Mengelola loket, user, dan laporan

## 💻 Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Apache/Nginx Web Server
- Modern Web Browser (Chrome, Firefox, Safari, Edge)

## 🚀 Instalasi

### 1. Download/Clone Project
```bash
git clone <repository-url>
cd AplikasiAntrian
```

### 2. Setup Database
- Buka phpMyAdmin
- Buat database baru bernama `db_antrian`
- Import file `config/database.sql`

### 3. Konfigurasi
Edit file `config/koneksi.php` sesuaikan dengan pengaturan database Anda:
```php
$conn = mysqli_connect('localhost', 'root', '', 'db_antrian');
```

### 4. Akses Aplikasi
```
http://localhost/AplikasiAntrian
```

## 📁 Struktur Folder

```
AplikasiAntrian/
├── index.html              # Halaman utama
├── config/
│   ├── koneksi.php         # Konfigurasi database
│   ├── functions.php       # Fungsi utility
│   └── database.sql        # Schema database
├── auth/
│   ├── login.php           # Halaman login
│   └── logout.php          # Logout handler
├── admin/
│   ├── index.php           # Dashboard admin
│   ├── loket.php           # Manajemen loket
│   ├── user.php            # Manajemen user
│   └── laporan.php         # Laporan antrian
├── pengunjung/
│   └── index.php           # Ambil nomor antrian
├── petugas/
│   └── index.php           # Panggil antrian
├── display/
│   └── index.php           # Display monitor
├── assets/
│   ├── css/
│   │   └── style.css       # Global styles
│   └── js/
│       └── script.js       # Utility functions
├── README.md               # File ini
├── SETUP.md                # Panduan setup
└── API_REFERENCE.md        # Referensi API
```

## 👥 Panduan Pengguna

### Login
Akses: `http://localhost/AplikasiAntrian/auth/login.php`

**Akun Demo:**
- **Admin**: username: `admin`, password: `123456`
- **Petugas**: username: `petugas_a`, password: `123456`

### Untuk Pengunjung
1. Klik tombol "Ambil Nomor Antrian" di halaman utama
2. Pilih loket yang ingin dituju
3. Klik "Pilih"
4. Simpan atau catat nomor antrian yang muncul

### Untuk Petugas
1. Login dengan akun petugas
2. Klik tombol "Panggil" untuk memanggil antrian berikutnya
3. Klik "Selesai" setelah selesai melayani
4. Klik "Lewati" jika pelanggan tidak hadir

### Untuk Admin
1. Login dengan akun admin
2. Akses dashboard untuk melihat statistik
3. Kelola loket di menu "Loket"
4. Kelola user di menu "User"
5. Lihat laporan di menu "Laporan"

### Display Monitor
Akses: `http://localhost/AplikasiAntrian/display/`
- Menampilkan antrian secara real-time
- Auto-refresh setiap 3 detik
- Filter berdasarkan loket

## 🔐 Keamanan

- Password di-hash menggunakan bcrypt
- Session management untuk proteksi
- SQL Injection prevention
- CSRF protection ready

## 📊 Database Schema

### Table: users
```sql
- id_user (INT, PRIMARY KEY)
- username (VARCHAR, UNIQUE)
- password (VARCHAR, HASHED)
- nama_lengkap (VARCHAR)
- role (ENUM: admin, petugas, pengunjung)
- email (VARCHAR)
- status (VARCHAR: aktif, nonaktif)
```

### Table: loket
```sql
- id_loket (INT, PRIMARY KEY)
- kode_loket (VARCHAR, UNIQUE)
- nama_loket (VARCHAR)
- deskripsi (TEXT)
- status (VARCHAR: aktif, nonaktif)
```

### Table: antrian
```sql
- id_antrian (INT, PRIMARY KEY)
- id_loket (INT, FOREIGN KEY)
- nomor_antrian (VARCHAR)
- status (ENUM: menunggu, dipanggil, selesai, lewati)
- tanggal (DATE)
- waktu_ambil (TIME)
- waktu_panggil (TIME)
- waktu_selesai (TIME)
```

### Table: laporan_harian
```sql
- id_laporan (INT, PRIMARY KEY)
- id_loket (INT, FOREIGN KEY)
- tanggal (DATE)
- total_antrian (INT)
- total_selesai (INT)
- total_lewati (INT)
- rata_waktu_layanan (INT)
```

## 🐛 Troubleshooting

### Masalah: Login Gagal
- Pastikan database terhubung
- Periksa username dan password
- Cek file `config/koneksi.php`

### Masalah: Nomor Antrian Tidak Muncul
- Pastikan loket sudah ditambahkan di admin panel
- Cek status loket harus "aktif"
- Refresh halaman

### Masalah: Display Monitor Tidak Update
- Pastikan koneksi internet stabil
- Cek auto-refresh JavaScript
- Buka developer console untuk error

### Masalah: Database Error
- Pastikan MySQL running
- Cek kredensial database
- Jalankan query database.sql lagi

## 📞 Dukungan

Untuk bantuan lebih lanjut, silakan merujuk ke file:
- `SETUP.md` - Panduan setup lengkap
- `API_REFERENCE.md` - Referensi API detail

---

**Versi**: 1.0  
**Last Updated**: 2024  
**License**: MIT
