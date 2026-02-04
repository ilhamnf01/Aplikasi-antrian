# Daftar File - Aplikasi Antrian

## 📁 File Structure & Description

### Root Files
| File | Deskripsi |
|------|-----------|
| `index.html` | Halaman utama dengan 3 tombol akses |
| `README.md` | Dokumentasi lengkap aplikasi |
| `SETUP.md` | Panduan instalasi dan setup |
| `API_REFERENCE.md` | Referensi API dan fungsi |
| `DAFTAR_FILE.md` | File ini - daftar lengkap file |

---

## 🔧 Config Directory (`/config`)

| File | Fungsi | Line | Deskripsi |
|------|--------|------|-----------|
| `koneksi.php` | Database Connection | ~30 | Setup koneksi MySQL dengan error handling |
| `functions.php` | Helper Functions | ~150 | Semua fungsi utility untuk queue management |
| `database.sql` | Database Schema | ~100 | Script SQL untuk membuat tables dan data |

### `koneksi.php` - Includes:
- MySQLi connection setup
- Database constants (APP_NAME, APP_VERSION, DB_CONNECTION)
- Error handling

### `functions.php` - Exported Functions:
1. `query($query)` - Execute SQL query
2. `fetch($result)` - Fetch single row
3. `fetchAll($result)` - Fetch all rows
4. `getAllLoket()` - Get all active loket
5. `generateNomorAntrian($id_loket)` - Generate queue number
6. `ambilNomorAntrian($id_loket)` - Take queue number
7. `getAntrianBerikutnya($id_loket)` - Get next queue
8. `getAntrianDipanggil($id_loket)` - Get current being served
9. `panggilAntrian($id_antrian, $id_loket)` - Call queue
10. `selesaikanAntrian($id_antrian)` - Complete service
11. `lewatiAntrian($id_antrian)` - Skip queue
12. `getStatistikHariIni($id_loket)` - Get daily stats

### `database.sql` - Includes:
- CREATE TABLE statements (users, loket, antrian, laporan_harian)
- INSERT sample data (3 admin + petugas, 3 loket)
- Indexes and constraints

---

## 🔐 Auth Directory (`/auth`)

| File | Fungsi | Lines | Pages |
|------|--------|-------|-------|
| `login.php` | User Authentication | ~150 | POST login form, form validation |
| `logout.php` | Session Destroy | ~10 | Destroy session, redirect home |

### `login.php` - Features:
- Modern animated gradient background (glassmorphism)
- Show/hide password toggle
- Floating logo animation
- Form validation
- Session management
- Password verification using bcrypt
- Redirect based on role (admin → admin panel, petugas → control panel)

### `logout.php` - Actions:
- Destroy session
- Clear cookies (if used)
- Redirect to homepage

---

## 👥 Admin Directory (`/admin`)

| File | Fungsi | Lines | Pages |
|------|--------|-------|-------|
| `index.php` | Admin Dashboard | ~200 | 4 tabs: Dashboard, Loket, User, Laporan |
| `loket.php` | Loket CRUD | ~150 | Add/Edit loket, form validation |
| `user.php` | User CRUD | ~160 | Add/Edit user, password management |
| `laporan.php` | Reports & Analytics | ~180 | Filter by date/loket, statistics |

### `index.php` - Tabs:
1. **Dashboard** - Shows today's statistics and recent activities
2. **Loket** - List all loket with status
3. **User** - List all users with roles
4. **Laporan** - View daily report summary

Features:
- Role-based access control (admin only)
- Tab navigation with AJAX
- Session validation
- Statistics cards with gradient
- Data tables with hover effects

### `loket.php` - Features:
- Add new loket form
- Edit existing loket
- Status management (aktif/nonaktif)
- Form validation
- Database insert/update
- Success/error messages

### `user.php` - Features:
- Add new user form
- Edit existing user
- Role selection (admin, petugas, pengunjung)
- Password hashing with bcrypt
- Optional password change on edit
- Form validation
- Success/error messages

### `laporan.php` - Features:
- Filter by date
- Filter by loket
- Statistics cards (total, selesai, menunggu, dipanggil)
- Detailed antrian table
- Print functionality
- Status badges

---

## 👨‍💼 Pengunjung Directory (`/pengunjung`)

| File | Fungsi | Lines | Pages |
|------|--------|-------|-------|
| `index.php` | Ambil Nomor Antrian | ~400 | Form, loket selection, success message |

### Features:
- Modern animated gradient background
- Loket selection with glass cards
- Smooth hover animations
- Success message with large number display
- Responsive grid layout (3 columns on desktop, 1 on mobile)
- Form validation
- Database insert (antrian table)
- Auto-generated queue number (format: A-001, A-002, etc.)

---

## 👔 Petugas Directory (`/petugas`)

| File | Fungsi | Lines | Pages |
|------|--------|-------|-------|
| `index.php` | Panggil Antrian | ~350 | 3 loket cards, call/complete/skip buttons |

### Features:
- Modern gradient background with animation
- 3 loket cards in responsive grid
- Each card shows:
  - Loket code and name
  - Current being served number
  - Next queue number
- Action buttons:
  - 📢 Panggil (Call next)
  - ✓ Selesai (Complete)
  - ⊘ Lewati (Skip)
- Queue list at bottom
- Auto-refresh every 5 seconds
- Session validation (petugas only)

---

## 📺 Display Directory (`/display`)

| File | Fungsi | Lines | Pages |
|------|--------|-------|-------|
| `index.php` | Public Display Monitor | ~450 | Real-time queue display with auto-refresh |

### Features:
- 4-color animated gradient background (-45deg)
- Live clock with Indonesian formatting
- Statistics bar (total, selesai, menunggu, dipanggil)
- Currently called section with gradient cards
- Queue list with status badges
- Loket filter buttons (sidebar)
- Auto-refresh every 3 seconds
- Responsive design (1-2 columns)
- Floating animations

---

## 🎨 Assets Directory (`/assets`)

### CSS (`/assets/css`)

| File | Fungsi | Lines | Scope |
|------|--------|-------|-------|
| `style.css` | Global Styles | ~100 | Common utilities, responsive design |

#### Includes:
- Reset styles
- Typography defaults
- Button styles (`.btn`, `.btn-primary`, `.btn-secondary`)
- Card styles (`.card` with shadow & hover)
- Responsive grid system
- Animation keyframes
- Utility classes (`.text-center`, `.mt-20`, `.mb-10`, etc.)

### JavaScript (`/assets/js`)

| File | Fungsi | Lines | Scope |
|------|--------|-------|-------|
| `script.js` | Utility Functions | ~120 | Reusable JS functions |

#### Functions:
- `formatTime(seconds)` - Convert seconds to HH:MM:SS
- `formatDate(date)` - Format date in Indonesian
- `ajaxRequest(url, method, data)` - Fetch wrapper
- `showNotification(message, type)` - Toast notification
- `validateForm(formElement)` - Form validation
- `smoothScroll(target)` - Smooth scrolling
- `Storage` - localStorage wrapper
- `debounce(func, wait)` - Debounce function
- `throttle(func, limit)` - Throttle function

---

## 📊 Database Tables

### users
```sql
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    nama_lengkap VARCHAR(100),
    role ENUM('admin', 'petugas', 'pengunjung'),
    email VARCHAR(100),
    telepon VARCHAR(15),
    status VARCHAR(20) DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### loket
```sql
CREATE TABLE loket (
    id_loket INT AUTO_INCREMENT PRIMARY KEY,
    kode_loket VARCHAR(10) UNIQUE,
    nama_loket VARCHAR(100),
    deskripsi TEXT,
    status VARCHAR(20) DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### antrian
```sql
CREATE TABLE antrian (
    id_antrian INT AUTO_INCREMENT PRIMARY KEY,
    id_loket INT NOT NULL,
    nomor_antrian VARCHAR(50),
    status ENUM('menunggu', 'dipanggil', 'selesai', 'lewati'),
    tanggal DATE,
    waktu_ambil TIME,
    waktu_panggil TIME,
    waktu_selesai TIME,
    FOREIGN KEY (id_loket) REFERENCES loket(id_loket),
    INDEX idx_loket_status (id_loket, status),
    INDEX idx_tanggal (tanggal)
);
```

### laporan_harian
```sql
CREATE TABLE laporan_harian (
    id_laporan INT AUTO_INCREMENT PRIMARY KEY,
    id_loket INT NOT NULL,
    tanggal DATE,
    total_antrian INT DEFAULT 0,
    total_selesai INT DEFAULT 0,
    total_lewati INT DEFAULT 0,
    rata_waktu_layanan INT DEFAULT 0,
    FOREIGN KEY (id_loket) REFERENCES loket(id_loket),
    UNIQUE KEY unique_loket_tanggal (id_loket, tanggal)
);
```

---

## 🚀 File Statistics

| Category | Count | Total Lines |
|----------|-------|------------|
| PHP Files | 16 | ~2500 |
| HTML/CSS | 1 | ~200 |
| SQL | 1 | ~100 |
| JavaScript | 1 | ~120 |
| Documentation | 4 | ~800 |
| **TOTAL** | **23** | **~3720** |

---

## 🔄 File Dependencies

```
index.html
├── auth/login.php
├── pengunjung/index.php
│   ├── config/koneksi.php
│   └── config/functions.php
├── petugas/index.php
│   ├── config/koneksi.php
│   └── config/functions.php
├── display/index.php
│   ├── config/koneksi.php
│   └── config/functions.php
└── admin/
    ├── index.php
    ├── loket.php
    ├── user.php
    └── laporan.php
    ├── config/koneksi.php
    └── config/functions.php

config/
├── koneksi.php
├── functions.php
└── database.sql

assets/
├── css/style.css
└── js/script.js
```

---

## 📝 File Permissions

| File/Folder | Permissions | Notes |
|-------------|-------------|-------|
| `/config` | 755 | Config directory readable |
| `config/koneksi.php` | 644 | No executable |
| `/admin` | 755 | Protected by PHP |
| `/petugas` | 755 | Protected by PHP |
| `/pengunjung` | 755 | Public access |
| `/display` | 755 | Public access |
| `index.html` | 644 | Static file |

---

## 🎯 Version History

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | 2024 | Initial release - Complete system |

---

**Last Updated**: 2024  
**Total Files**: 23  
**Total Size**: ~150 KB (uncompressed)
