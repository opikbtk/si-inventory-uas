# SI-INVENTORY — Sistem Informasi Inventory

Aplikasi web sistem informasi inventory (persediaan barang) berbasis **PHP native + MySQL** dengan
pengelolaan **RBAC (Role Based Access Control)**. Dibuat untuk memenuhi tugas **UAS Pemrograman Web 2**.

| Item | Keterangan |
| --- | --- |
| Nama | Mohamad Taufik Wibowo |
| NIM | 231011400164 |
| Kelas | 07TPLE004 |
| Mata Kuliah | Pemrograman Web 2 |
| Studi kasus | CV Berkah Jaya Mandiri |
| Versi | 1.0.0 |

---

## 1. Fitur Utama

1. **Autentikasi** — login/logout, pembatasan akun nonaktif, session aman, kata sandi ter-hash (bcrypt).
2. **Dashboard** — statistik total barang, nilai inventory, transaksi bulan berjalan, stok kritis,
   grafik tren stok 6 bulan, dan ringkasan hak akses.
3. **CRUD lebih dari 3 fitur**
   - Data Barang (create, read, update, delete)
   - Kategori Barang
   - Supplier
   - Transaksi Stok (masuk/keluar) + persetujuan
   - Manajemen User
   - Role & Permission
4. **Tiga role pengguna** — Administrator, Staff Gudang, Manajer.
5. **Pengelolaan RBAC** — 28 permission, pengaturan per role lewat antarmuka, matriks hak akses,
   pengecekan hak akses pada level halaman **dan** level aksi (tidak bisa ditembus lewat URL).
6. **Alur persetujuan transaksi** — stok hanya berubah setelah transaksi disetujui Manajer/Administrator.
7. **Laporan** — stok barang, transaksi per periode, rekap nilai persediaan per kategori;
   dapat dicetak dan diunduh sebagai CSV.
8. **Log aktivitas (audit trail)** — mencatat login, tambah, ubah, hapus, setujui, tolak, unduh.
9. **Profil pengguna** — data akun, daftar hak akses, ubah kata sandi.

## 2. Akun Demo

| Role | Username | Password | Hak akses |
| --- | --- | --- | --- |
| Administrator | `admin` | `Admin#123` | Seluruh modul (28 permission) |
| Staff Gudang | `gudang` | `Gudang#123` | Data master + transaksi + laporan (13 permission) |
| Manajer | `manajer` | `Manajer#123` | Persetujuan, laporan, log, data read only (10 permission) |

Tersedia satu akun **nonaktif** (`budi`) untuk menguji penolakan login.

## 3. Cara Menjalankan Secara Lokal (XAMPP)

1. Salin folder aplikasi ini ke `C:\xampp\htdocs\inventory-app`.
2. Jalankan **Apache** dan **MySQL** pada XAMPP Control Panel.
3. Buka <http://localhost/phpmyadmin> → menu **Import** → pilih `database/inventory_db.sql` → **Go**.
   (Skrip ini otomatis membuat database `db_inventory_uas`.)
4. Periksa `config/config.php`:
   ```php
   $DB_CONFIG = [
       'host'    => '127.0.0.1',
       'port'    => 3306,
       'user'    => 'root',
       'pass'    => '',
       'name'    => 'db_inventory_uas',
       'charset' => 'utf8mb4',
   ];
   ```
5. Buka <http://localhost/inventory-app/> lalu login dengan akun demo.

> Jika MySQL menggunakan port lain (misalnya 3307), ubah nilai `port` pada `config/config.php`,
> atau buat file `config/config.local.php` yang menetapkan ulang variabel `$DB_CONFIG`
> (file tersebut otomatis dimuat bila ada dan tidak disertakan pada paket pengumpulan).

## 4. Struktur Folder

```
inventory-app/
├── index.php              # Front controller (router + pengecekan hak akses)
├── login.php  logout.php  # Autentikasi
├── export.php             # Unduh laporan CSV
├── .htaccess              # Keamanan folder & header
├── config/
│   ├── config.php         # Identitas aplikasi + konfigurasi database
│   └── koneksi.php        # Koneksi mysqli
├── includes/
│   ├── auth.php           # Session & login
│   ├── rbac.php           # Implementasi RBAC (can, wajib_akses, menu)
│   ├── helpers.php        # Fungsi bantu (escaping, CSRF, format, paginasi, log)
│   └── transaksi_proses.php
├── partials/              # header, footer, halaman 403 & 404
├── modules/               # dashboard, barang, kategori, supplier, transaksi,
│                          # persetujuan, laporan, users, roles, log, profil
├── assets/                # css, js, img (tanpa CDN — dapat berjalan offline)
└── database/
    ├── inventory_db.sql         # Struktur + data awal (dipakai di lokal)
    └── inventory_db_hosting.sql # Versi tanpa CREATE DATABASE (untuk hosting)
```

## 5. Matriks Hak Akses (ringkas)

| Modul | Administrator | Staff Gudang | Manajer |
| --- | :-: | :-: | :-: |
| Dashboard | Ya | Ya | Ya |
| Data Barang (lihat/tambah/ubah/hapus) | Ya | Ya / Ya / Ya / – | Lihat saja |
| Kategori & Supplier | Ya | Lihat, tambah, ubah | Lihat saja |
| Transaksi Stok | Ya | Ya | Lihat saja |
| Persetujuan Transaksi | Ya | – | Ya |
| Laporan | Ya | Ya | Ya |
| Manajemen User | Ya | – | Lihat saja |
| Role & Permission | Ya | – | – |
| Log Aktivitas | Ya | – | Ya |

Matriks lengkap dapat dilihat langsung pada menu **Role & Permission** di dalam aplikasi.

## 6. Keamanan

- Kata sandi disimpan dengan `password_hash()` (bcrypt) dan diverifikasi dengan `password_verify()`.
- Seluruh query memakai **prepared statement** (mysqli) → aman dari SQL injection.
- Semua output di-escape dengan `htmlspecialchars()` → aman dari XSS.
- Setiap formulir memakai **token CSRF** yang diverifikasi dengan `hash_equals()`.
- Cookie session `HttpOnly` + `SameSite=Lax`, `session_regenerate_id()` saat login.
- Pengecekan permission pada level halaman (router) dan level aksi (modul).

## 7. Kebutuhan Sistem

- PHP 8.0 atau lebih baru (diuji pada PHP 8.2), ekstensi `mysqli` dan `mbstring`.
- MySQL 5.7+/MariaDB 10.3+ (diuji pada MariaDB 10.4).
- Web server Apache/Nginx. Tidak memerlukan Composer maupun koneksi internet (aset lokal).

## 8. Catatan

- File `config/config.local.php` (jika ada) hanya untuk konfigurasi pengembangan dan tidak disertakan
  pada paket pengumpulan.
- Petunjuk unggah ke hosting ada pada `PANDUAN_HOSTING.md`.
