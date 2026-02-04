# Setup Guide - Aplikasi Antrian

## ✅ Checklist Instalasi

### 1. Persiapan Environment
- [ ] PHP 7.4+ terinstall
- [ ] MySQL Server running
- [ ] Apache/Nginx running
- [ ] Akses phpMyAdmin

### 2. Database Setup

#### Step 1: Buat Database
```sql
CREATE DATABASE db_antrian;
USE db_antrian;
```

#### Step 2: Import Schema
1. Buka phpMyAdmin
2. Pilih database `db_antrian`
3. Tab "Import"
4. Upload file `config/database.sql`
5. Klik "Go"

#### Step 3: Verifikasi Tables
Pastikan 4 table sudah dibuat:
- `users`
- `loket`
- `antrian`
- `laporan_harian`

### 3. Konfigurasi File

Edit `config/koneksi.php`:
```php
$conn = mysqli_connect('localhost', 'root', '', 'db_antrian');
```

Sesuaikan dengan:
- `localhost` - Host MySQL
- `root` - Username MySQL
- `` - Password MySQL
- `db_antrian` - Nama database

### 4. Verifikasi Instalasi

1. Akses `http://localhost/AplikasiAntrian`
2. Lihat halaman utama dengan 3 tombol
3. Coba login dengan:
   - Username: `admin`
   - Password: `123456`

## 🎮 Demo Data

Database sudah berisi:

### Users
| Username | Password | Role | Nama |
|----------|----------|------|------|
| admin | 123456 | Admin | Administrator |
| petugas_a | 123456 | Petugas | Petugas Loket A |
| petugas_b | 123456 | Petugas | Petugas Loket B |
| petugas_c | 123456 | Petugas | Petugas Loket C |

### Loket
| Kode | Nama | Deskripsi |
|------|------|-----------|
| A | Loket A | Pelayanan Umum |
| B | Loket B | Pelayanan Khusus |
| C | Loket C | Pendaftaran |

## 🔧 Troubleshooting Setup

### Error: "Database connection failed"
```
Solusi:
1. Pastikan MySQL service running
2. Verifikasi kredensial di koneksi.php
3. Check localhost:3306 terbuka
```

### Error: "Table doesn't exist"
```
Solusi:
1. Import database.sql lagi
2. Pastikan database: db_antrian dipilih
3. Cek phpMyAdmin untuk melihat tables
```

### Error: "Access denied for user"
```
Solusi:
1. Verifikasi username/password MySQL
2. Pastikan user punya privilege lengkap
3. Coba reset password MySQL
```

### Pages Blank/White
```
Solusi:
1. Check PHP error logs
2. Aktifkan error reporting di PHP
3. Verifikasi file permissions
```

## 📋 Post-Installation

### 1. Ubah Default Password
1. Login sebagai admin
2. Masuk ke menu User
3. Edit user petugas
4. Ubah password

### 2. Tambah Loket Baru (Opsional)
1. Login sebagai admin
2. Menu Loket
3. Klik "Tambah Loket"
4. Isi form dan simpan

### 3. Tambah User Baru (Opsional)
1. Login sebagai admin
2. Menu User
3. Klik "Tambah User"
4. Isi form dan simpan

### 4. Test Seluruh Fitur
- [ ] Ambil nomor antrian
- [ ] Panggil antrian (petugas)
- [ ] Lihat display monitor
- [ ] Check admin dashboard
- [ ] Generate laporan

## 🌐 Deploy ke Production

### 1. Persiapan
- [ ] Update `config/koneksi.php` dengan host production
- [ ] Ubah semua default password
- [ ] Disable debug mode
- [ ] Setup HTTPS/SSL

### 2. Optimasi
- [ ] Compress CSS/JS files
- [ ] Setup caching
- [ ] Configure auto-backup database

### 3. Monitoring
- [ ] Setup error logging
- [ ] Monitor database size
- [ ] Regular backup schedule
- [ ] Security patches

## 📞 Bantuan

Jika masalah persisten, cek:
1. PHP error logs: `/var/log/php.log` atau `C:\xampp\php\logs`
2. MySQL error logs: `/var/log/mysql/error.log` atau MySQL Admin
3. Apache logs: `/var/log/apache2/` atau XAMPP logs
4. Browser console: F12 -> Console tab

---

**Setup Version**: 1.0  
**Last Updated**: 2024
