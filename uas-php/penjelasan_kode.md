# Penjelasan Kode — UAS ERP: Master Produk & Kontrol Stok

---

## 1. STRUKTUR TABEL DATABASE (database.sql)

```sql
CREATE TABLE products (
    id      INT             AUTO_INCREMENT PRIMARY KEY,
    code    VARCHAR(20)     UNIQUE NOT NULL,
    name    VARCHAR(100)    NOT NULL,
    price   DECIMAL(10,2)   NOT NULL,
    stock   INT             DEFAULT 0
);
```

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | INT AUTO_INCREMENT | Primary Key, nomor unik tiap produk |
| `code` | VARCHAR(20) UNIQUE | **Kode unik barang** — tidak boleh sama |
| `name` | VARCHAR(100) | Nama produk |
| `price` | DECIMAL(10,2) | Harga produk (10 digit, 2 desimal) |
| `stock` | INT DEFAULT 0 | **Kolom utama penampung nilai stok** |

> **Sesuai Slide 3**: Tabel tunggal `products` dengan kolom esensial: code (UNIQUE), name, price, stock.

---

## 2. KONFIGURASI & HELPER (config.php)

### session_start()
```php
session_start();
```
Memulai session untuk menyimpan **flash messages** (notifikasi sukses/error) antar halaman.

### Koneksi PDO
```php
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

function getPDO(): PDO {
    global $dsn, $user, $pass;
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}
```
- **`ERRMODE_EXCEPTION`** — error PDO jadi exception, mudah di-try-catch
- **`FETCH_ASSOC`** — hasil query berupa array assosiatif (nama kolom => nilai)
- **`EMULATE_PREPARES = false`** — prepared statement **asli** dikirim ke MySQL, lebih aman

### Helper redirect()
```php
function redirect(string $url): never {
    header("Location: $url");
    exit;
}
```
- **`header("Location: ...")`** — mengirim HTTP header untuk redirect ke halaman lain (Slide 7: poin penilaian penting!)
- **`exit`** — menghentikan eksekusi setelah redirect

### Helper esc() — XSS Protection
```php
function esc(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
```
Mengubah karakter HTML `< > " '` menjadi entity HTML agar tidak dieksekusi sebagai kode oleh browser. **Anti Cross-Site Scripting (XSS).**

---

## 3. DAFTAR PRODUK (index.php) — Fitur READ

### Tangkap parameter dari URL (Method GET)
```php
$search = trim($_GET['search'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));
```
- **`$_GET`** — data dikirim lewat URL (query string), digunakan untuk search & pagination
- **`??`** (null coalescing) — jika parameter tidak ada, pakai default

### Query dengan Prepared Statement
```php
$stmt = $pdo->prepare("SELECT * FROM products $where ORDER BY id ASC LIMIT :lim OFFSET :off");
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
```
- **`prepare()`** — prepared statement, kirim template query ke MySQL
- **`bindValue()`** — binding parameter satu per satu (keamanan SQL Injection)
- **`fetchAll()`** — ambil SEMUA baris hasil query sebagai array

### Tampilkan data dengan htmlspecialchars
```php
<?= esc($p['name']) ?>
```
Setiap data dari database **WAJIB** di-escape sebelum ditampilkan ke HTML.

### Tombol Aksi Cepat (Sesuai Slide 4)
```php
<a href="edit.php?id=<?= $p['id'] ?>">Edit</a>
<a href="hapus.php?id=<?= $p['id'] ?>">Hapus</a>
<a href="update_stok.php?id=<?= $p['id'] ?>&action=tambah">+ Stok</a>
<a href="update_stok.php?id=<?= $p['id'] ?>&action=kurang">- Stok</a>
```
- Parameter `id` dikirim via **URL (GET)** ke halaman masing-masing
- Parameter `action=tambah` atau `action=kurang` menentukan jenis operasi stok

---

## 4. TAMBAH PRODUK (tambah.php) — Fitur CREATE

### Deteksi Method POST (Slide 7: Poin Penting!)
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
```
- **`$_SERVER['REQUEST_METHOD']`** — cek apakah form dikirim dengan method POST
- **POST** — data dikirim dalam body HTTP (tidak terlihat di URL), aman untuk operasi yang mengubah data

### Validasi Input Server-Side
```php
if ($code === '') $errors[] = 'Kode produk wajib diisi.';
elseif (strlen($code) > 20) $errors[] = 'Kode produk maksimal 20 karakter.';
if ($price === '') $errors[] = 'Harga produk wajib diisi.';
elseif (!is_numeric($price) || (float) $price < 0) $errors[] = 'Harga harus angka positif.';
```
Validasi dilakukan di **server-side** (tidak bisa dimanipulasi user) sebelum query dijalankan.

### INSERT dengan Prepared Statement
```php
$stmt = $pdo->prepare("INSERT INTO products (code, name, price) VALUES (:code, :name, :price)");
$stmt->execute([':code' => $code, ':name' => $name, ':price' => $price]);
```
- **Placeholder `:code`, `:name`, `:price`** — nilai dikirim terpisah dari query
- **Anti SQL Injection** — data tidak bisa mengubah struktur query (Slide 6: Wajib!)

### Handle Duplicate Entry
```php
catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        $errors[] = "Kode produk \"$code\" sudah digunakan.";
    }
}
```
Kode error `23000` = integrity constraint violation (misal: UNIQUE code duplikat).

### Flash Message Sukses
```php
setFlash('success', "Produk \"$name\" berhasil ditambahkan.");
redirect('index.php');
```
Setelah sukses, simpan pesan ke session lalu redirect ke index.

---

## 5. EDIT PRODUK (edit.php) — Fitur UPDATE

### Ambil ID dari URL atau POST
```php
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
```
- Saat pertama load (GET), ID dari URL
- Saat submit form (POST), ID dari hidden input

### SELECT untuk memastikan produk ada
```php
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();
```
Ambil data produk, jika tidak ditemukan → redirect dengan error.

### UPDATE dengan Prepared Statement
```php
$stmt = $pdo->prepare("UPDATE products SET name = :name, price = :price WHERE id = :id");
$stmt->execute([':name' => $name, ':price' => $price, ':id' => $id]);
```
Hanya field `name` dan `price` yang bisa diubah. Kode produk **tidak bisa diedit** (field disabled).

### Redirect setelah sukses
```php
setFlash('success', "Produk \"$name\" berhasil diperbarui.");
redirect('index.php');
```
Redirect menggunakan `header("Location: ...")` — **ini termasuk materi penilaian** (Slide 7).

---

## 6. HAPUS PRODUK (hapus.php) — Fitur DELETE

### Cek parameter GET
```php
$id = (int) ($_GET['id'] ?? 0);
```
ID produk dikirim lewat URL.

### Konfirmasi dari sisi client
```html
onclick="return confirm('Hapus produk ...?')"
```
Konfirmasi pakai JavaScript **sebelum** link diikuti. Jika user klik "Cancel", link tidak jalan.

### SELECT dulu, baru DELETE
```php
$stmt = $pdo->prepare("SELECT name FROM products WHERE id = :id");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch();
if (!$product) { ... error ... }

$stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
$stmt->execute([':id' => $id]);
```
- **Cek dulu apakah produk ada** → informasikan nama produk di flash message
- **Baru hapus** → lalu redirect ke index

---

## 7. UPDATE STOK (update_stok.php) — Fitur KONTROL STOK

Ini adalah **inti dari soal UAS** (Slide 2 & 5).

### Tangkap parameter action dari URL
```php
$id     = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($id <= 0 || !in_array($action, ['tambah', 'kurang'], true)) {
    setFlash('danger', 'Parameter tidak valid.');
    redirect('index.php');
}
```
- `action` hanya boleh `tambah` atau `kurang` (validasi dengan `in_array()`)

### Logika Tambah Stok (Inbound)
```php
$sql = "UPDATE products SET stock = stock + :qty WHERE id = :id";
```
- **`stock = stock + :qty`** — menambah nilai stok lama dengan qty baru

### Logika Kurang Stok (Outbound)
```php
$sql = "UPDATE products SET stock = stock - :qty WHERE id = :id";
```
- **`stock = stock - :qty`** — mengurangi nilai stok lama dengan qty baru

### Validasi stok mencukupi
```php
if ($action === 'kurang' && (int) $qty > (int) $product['stock']) {
    $errors[] = 'Stok tidak mencukupi. Stok saat ini: ' . $product['stock'];
}
```
**Cegah stok negatif** — jika stok tersedia kurang dari jumlah yang akan dikurangi, tampilkan error.

### Eksekusi dengan Prepared Statement
```php
$upd = $pdo->prepare($sql);
$upd->execute([':qty' => (int) $qty, ':id' => $id]);
```
Sesuai **Slide 5** — placeholder `:jumlah` dan `:id` binding dengan array `execute()`.

---

## 8. RINGKASAN NILAI-NILAI PENTING UAS

### A. Alur Kirim Data Form (Slide 7)
| Method | Letak Data | Penggunaan |
|---|---|---|
| **GET** | URL (query string) | Search, pagination, ambil ID untuk edit/hapus |
| **POST** | Body HTTP (tersembunyi) | Tambah data, edit data, update stok |

Cek method: `$_SERVER['REQUEST_METHOD'] === 'POST'`

### B. Koneksi & Eksekusi SQL (Slide 7)
1. Buat objek PDO: `new PDO($dsn, $user, $pass, $options)`
2. Prepare query: `$pdo->prepare("SQL...")`
3. Execute: `$stmt->execute([':param' => $value])`
4. Ambil hasil: `fetch()` (satu baris) / `fetchAll()` (semua baris)

### C. Redirect (Slide 7)
```php
header("Location: index.php");
exit;
```
WAJIB ada `exit` setelah `header()` agar script berhenti.

### D. Prepared Statement = WAJIB (Slide 6)
```php
// BENAR (WAJIB)
$stmt = $pdo->prepare("INSERT INTO products (name) VALUES (:name)");
$stmt->execute([':name' => $data]);

// SALAH (BAHAYA! SQL Injection)
$sql = "INSERT INTO products (name) VALUES ('$data')";
$pdo->query($sql);
```

### E. Empat Tombol Aksi di Index (Slide 4)
1. **Edit** → `edit.php?id=X` (Update data)
2. **Hapus** → `hapus.php?id=X` (Delete data)
3. **+ Stok** → `update_stok.php?id=X&action=tambah` (Stok Masuk)
4. **- Stok** → `update_stok.php?id=X&action=kurang` (Stok Keluar)

### F. Operasi CRUD Lengkap
| Operasi | SQL | File |
|---|---|---|
| **C**reate | `INSERT INTO products ...` | `tambah.php` |
| **R**ead | `SELECT * FROM products ...` | `index.php` |
| **U**pdate | `UPDATE products SET ...` | `edit.php` |
| **D**elete | `DELETE FROM products ...` | `hapus.php` |
| Stok + | `UPDATE SET stock = stock + :qty` | `update_stok.php` |
| Stok - | `UPDATE SET stock = stock - :qty` | `update_stok.php` |

---

## 9. STRUKTUR FILE (Sesuai Slide 4)

```
uas-php/
├── database.sql         # Skema tabel + data sample
├── config.php           # Koneksi DB + helper functions
├── header.php           # Navbar Bootstrap (include)
├── footer.php           # Footer + script JS (include)
├── index.php            # READ — Daftar produk + tombol aksi
├── tambah.php           # CREATE — Form + proses tambah produk
├── edit.php             # UPDATE — Form + proses edit produk
├── hapus.php            # DELETE — Proses hapus produk
└── update_stok.php      # STOK — Form + proses tambah/kurang stok
```

---

## 10. PERSIAPAN DEMO UAS (Slide 8)

Yang akan dinilai saat demo:
1. **Tambah barang** → Buka `tambah.php`, isi form, submit, lihat hasil di index
2. **Edit harga** → Klik tombol Edit, ubah harga, submit
3. **Hapus barang** → Klik tombol Hapus, konfirmasi, lihat barang hilang
4. **Tambah stok** → Klik tombol + Stok, masukkan jumlah, submit
5. **Kurangi stok** → Klik tombol - Stok, masukkan jumlah, submit
6. **Cek keamanan** → Pastikan pakai Prepared Statement di semua query
7. **Cek validasi** → Coba submit form kosong → harus muncul error
