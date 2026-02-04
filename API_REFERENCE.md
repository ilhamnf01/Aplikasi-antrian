# API Reference - Aplikasi Antrian

## Base URL
```
http://localhost/AplikasiAntrian
```

## 🔐 Authentication

### Login
**Endpoint**: `POST /auth/login.php`

**Request Body**:
```json
{
    "username": "admin",
    "password": "123456"
}
```

**Response** (Success):
```json
{
    "success": true,
    "message": "Login berhasil",
    "user": {
        "id_user": 1,
        "username": "admin",
        "nama_lengkap": "Administrator",
        "role": "admin"
    }
}
```

**Response** (Error):
```json
{
    "success": false,
    "message": "Username atau password salah"
}
```

### Logout
**Endpoint**: `GET /auth/logout.php`
- Destroys session
- Redirects to homepage

---

## 📋 Queue Management Functions

### Get All Active Loket
**Function**: `getAllLoket()`
**Returns**: Array of loket objects

```php
$loket = getAllLoket();
// Returns:
// [
//     {
//         'id_loket': 1,
//         'kode_loket': 'A',
//         'nama_loket': 'Loket A',
//         'deskripsi': 'Pelayanan Umum',
//         'status': 'aktif'
//     },
//     ...
// ]
```

### Generate Nomor Antrian
**Function**: `generateNomorAntrian($id_loket)`
**Parameter**: `$id_loket` (int)
**Returns**: String (Format: `A-001`)

```php
$nomor = generateNomorAntrian(1);
// Returns: "A-001", "A-002", etc.
```

### Ambil Nomor Antrian
**Function**: `ambilNomorAntrian($id_loket)`
**Parameter**: `$id_loket` (int)
**Returns**: String (nomor antrian) | Throws Exception

```php
try {
    $nomor = ambilNomorAntrian(1);
    echo "Nomor: " . $nomor; // "A-001"
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
```

### Get Antrian Berikutnya
**Function**: `getAntrianBerikutnya($id_loket)`
**Parameter**: `$id_loket` (int)
**Returns**: Array | null

```php
$antrian = getAntrianBerikutnya(1);
// Returns:
// {
//     'id_antrian': 5,
//     'id_loket': 1,
//     'nomor_antrian': 'A-003',
//     'status': 'menunggu',
//     'tanggal': '2024-01-15',
//     'waktu_ambil': '10:30:45'
// }
```

### Panggil Antrian
**Function**: `panggilAntrian($id_antrian, $id_loket)`
**Parameters**: 
- `$id_antrian` (int)
- `$id_loket` (int)
**Returns**: Query result

```php
panggilAntrian(5, 1);
// Updates antrian status to 'dipanggil'
// Sets waktu_panggil to current time
```

### Selesaikan Antrian
**Function**: `selesaikanAntrian($id_antrian)`
**Parameter**: `$id_antrian` (int)
**Returns**: Query result

```php
selesaikanAntrian(5);
// Updates antrian status to 'selesai'
// Sets waktu_selesai to current time
```

### Lewati Antrian
**Function**: `lewatiAntrian($id_antrian)`
**Parameter**: `$id_antrian` (int)
**Returns**: Query result

```php
lewatiAntrian(5);
// Updates antrian status to 'lewati'
```

### Get Antrian Dipanggil
**Function**: `getAntrianDipanggil($id_loket)`
**Parameter**: `$id_loket` (int)
**Returns**: Array | null

```php
$current = getAntrianDipanggil(1);
// Returns current being served antrian
```

### Get Statistik Harian
**Function**: `getStatistikHariIni($id_loket = null)`
**Parameter**: `$id_loket` (int, optional)
**Returns**: Array

```php
$stats = getStatistikHariIni(1);
// Returns:
// {
//     'total': 15,
//     'selesai': 10,
//     'menunggu': 3,
//     'dipanggil': 1,
//     'lewati': 1
// }
```

---

## 🛠️ Helper Functions

### Query Execution
**Function**: `query($query_string)`
**Parameter**: `$query_string` (string SQL)
**Returns**: mysqli_result | Dies on error

```php
$result = query("SELECT * FROM loket WHERE status = 'aktif'");
```

### Fetch Single Row
**Function**: `fetch($result)`
**Parameter**: `$result` (mysqli_result)
**Returns**: Associative array

```php
$result = query("SELECT * FROM users WHERE id_user = 1");
$user = fetch($result);
echo $user['username']; // "admin"
```

### Fetch All Rows
**Function**: `fetchAll($result)`
**Parameter**: `$result` (mysqli_result)
**Returns**: Array of associative arrays

```php
$result = query("SELECT * FROM users");
$users = fetchAll($result);
foreach ($users as $user) {
    echo $user['nama_lengkap'];
}
```

---

## 📊 Database Queries

### Get All Antrian Hari Ini
```sql
SELECT a.*, l.nama_loket, l.kode_loket
FROM antrian a
JOIN loket l ON a.id_loket = l.id_loket
WHERE a.tanggal = CURDATE()
ORDER BY a.waktu_ambil ASC;
```

### Get Antrian by Status
```sql
SELECT * FROM antrian
WHERE tanggal = CURDATE()
AND status = 'menunggu'
ORDER BY waktu_ambil ASC;
```

### Get Statistics
```sql
SELECT
    COUNT(*) as total,
    SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
    SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
    SUM(CASE WHEN status = 'dipanggil' THEN 1 ELSE 0 END) as dipanggil
FROM antrian
WHERE tanggal = CURDATE();
```

---

## 🔐 Security Notes

- All queries use `mysqli_real_escape_string()` to prevent SQL injection
- Passwords are hashed with `PASSWORD_BCRYPT`
- Session validation required for protected pages
- Use `htmlspecialchars()` when displaying user input

---

## 🚀 Usage Examples

### Example 1: Ambil Nomor Antrian
```php
<?php
require_once 'config/koneksi.php';
require_once 'config/functions.php';

try {
    $nomor = ambilNomorAntrian(1); // Loket A
    echo "Nomor antrian Anda: " . $nomor;
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
```

### Example 2: Panggil dan Selesai Layanan
```php
<?php
require_once 'config/koneksi.php';
require_once 'config/functions.php';

// Dapatkan antrian berikutnya
$antrian = getAntrianBerikutnya(1);

if ($antrian) {
    // Panggil
    panggilAntrian($antrian['id_antrian'], 1);
    echo "Memanggil: " . $antrian['nomor_antrian'];
    
    // ... Layani ...
    
    // Selesai
    selesaikanAntrian($antrian['id_antrian']);
    echo "Layanan selesai";
}
?>
```

### Example 3: Display Real-time Queue
```php
<?php
require_once 'config/koneksi.php';
require_once 'config/functions.php';

$today = date('Y-m-d');
$antrian_list = fetchAll(query("
    SELECT * FROM antrian
    WHERE tanggal = '$today'
    ORDER BY waktu_ambil ASC
"));

foreach ($antrian_list as $a) {
    echo $a['nomor_antrian'] . " - " . $a['status'];
}
?>
```

---

## 📝 Error Codes

| Code | Message | Solution |
|------|---------|----------|
| 500 | Database connection failed | Check koneksi.php credentials |
| 403 | Unauthorized access | Login required or insufficient permission |
| 404 | Page not found | Check URL endpoint |
| 400 | Bad request | Validate input parameters |

---

## 🔄 Session Variables

When logged in, `$_SESSION` contains:
```php
$_SESSION['user_id']       // int
$_SESSION['username']      // string
$_SESSION['nama_lengkap']  // string
$_SESSION['role']          // 'admin', 'petugas', 'pengunjung'
$_SESSION['email']         // string
```

---

**API Version**: 1.0  
**Last Updated**: 2024
