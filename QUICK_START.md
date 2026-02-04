# 🚀 Quick Start Guide - Aplikasi Antrian

## ⚡ 5-Minute Setup

### Step 1: Database (2 min)
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Create database: `db_antrian`
3. Go to Import tab
4. Select file: `config/database.sql`
5. Click "Go"

✅ Database ready with 3 loket and 4 demo users

### Step 2: Access Application (1 min)
```
http://localhost/AplikasiAntrian
```

### Step 3: Test Login (2 min)
- Click "Login Sistem"
- Use credentials:
  - Username: `admin`
  - Password: `123456`
  - Click "Login"

✅ You're in the admin dashboard!

---

## 🎮 Try All Features

### 1️⃣ Ambil Nomor Antrian (Pengunjung)
```
Homepage → Ambil Nomor Antrian
→ Pilih Loket (A, B, atau C)
→ Terima nomor antrian
```

### 2️⃣ Panggil Antrian (Petugas)
```
Login dengan: petugas_a / 123456
→ Klik tombol "Panggil"
→ Klik "Selesai" setelah layani
```

### 3️⃣ Lihat Display (Public Monitor)
```
http://localhost/AplikasiAntrian/display
→ Melihat antrian real-time
→ Filter by loket (opsional)
```

### 4️⃣ Admin Panel
```
Login dengan: admin / 123456
→ Dashboard: Lihat statistik
→ Loket: Kelola loket
→ User: Kelola user
→ Laporan: Lihat laporan harian
```

---

## 📁 Project Structure

```
AplikasiAntrian/
├── index.html                 ← Halaman utama (3 tombol)
├── auth/login.php             ← Login modern
├── pengunjung/index.php       ← Ambil nomor
├── petugas/index.php          ← Panggil antrian
├── display/index.php          ← Monitor display
├── admin/
│   ├── index.php              ← Dashboard
│   ├── loket.php              ← Kelola loket
│   ├── user.php               ← Kelola user
│   └── laporan.php            ← Laporan
├── config/
│   ├── koneksi.php            ← Database connection
│   ├── functions.php          ← Helper functions
│   └── database.sql           ← Schema & data
└── assets/
    ├── css/style.css          ← Global styles
    └── js/script.js           ← Utility functions
```

---

## 🔐 Demo Accounts

| Username | Password | Role | Lokasi |
|----------|----------|------|--------|
| admin | 123456 | Admin | Admin Panel |
| petugas_a | 123456 | Petugas | Loket A |
| petugas_b | 123456 | Petugas | Loket B |
| petugas_c | 123456 | Petugas | Loket C |

**Note**: Change passwords in production!

---

## 💡 Key URLs

| Halaman | URL |
|--------|-----|
| Homepage | `http://localhost/AplikasiAntrian/` |
| Login | `http://localhost/AplikasiAntrian/auth/login.php` |
| Ambil Nomor | `http://localhost/AplikasiAntrian/pengunjung/` |
| Panel Petugas | `http://localhost/AplikasiAntrian/petugas/` |
| Display Monitor | `http://localhost/AplikasiAntrian/display/` |
| Admin Dashboard | `http://localhost/AplikasiAntrian/admin/` |

---

## 🎨 Modern Features

✨ All pages include:
- Animated gradient backgrounds
- Glassmorphism containers
- Smooth hover animations
- Responsive mobile design
- Real-time updates
- Premium UI/UX

---

## 📚 Full Documentation

- 📖 **README.md** - Dokumentasi lengkap
- 🛠️ **SETUP.md** - Panduan instalasi detail
- 🔗 **API_REFERENCE.md** - Referensi fungsi
- 📋 **DAFTAR_FILE.md** - Daftar semua file

---

## ⚠️ Troubleshooting

### "Connection refused"
→ Pastikan MySQL running

### "Table doesn't exist"
→ Import database.sql lagi di phpMyAdmin

### "Login gagal"
→ Check username: `admin`, password: `123456`

### "Nomor antrian tidak muncul"
→ Refresh halaman (F5)

---

## ✅ Checklist

- [ ] Database `db_antrian` dibuat
- [ ] Schema di-import dari `database.sql`
- [ ] Bisa akses `http://localhost/AplikasiAntrian`
- [ ] Bisa login dengan admin/123456
- [ ] Bisa ambil nomor antrian
- [ ] Bisa lihat display monitor
- [ ] Bisa panggil antrian (petugas)

---

**Semua selesai!** 🎉 Aplikasi siap digunakan.

Jika ada pertanyaan, lihat **README.md** atau **SETUP.md**

---

**Happy queuing!** 📞
