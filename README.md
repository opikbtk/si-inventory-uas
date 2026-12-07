# SI-INVENTORY — Sistem Informasi Inventory Berbasis RBAC

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-5.7%2B%20%2F%2010.3%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
![RBAC](https://img.shields.io/badge/Access%20Control-RBAC%20(28%20Permissions)-2EA44F?style=flat-square)
![Course](https://img.shields.io/badge/Tugas-UAS%20Pemrograman%20Web%202-0969DA?style=flat-square)

Aplikasi web **Sistem Informasi Inventory (Persediaan Barang)** berbasis **PHP Native + MySQL** yang dilengkapi pengelolaan **RBAC (Role-Based Access Control)**, alur persetujuan transaksi stok, laporan dengan ekspor CSV, serta audit trail aktivitas pengguna. Dibuat untuk memenuhi tugas **Ujian Akhir Semester (UAS) Mata Kuliah Pemrograman Web 2**.

---

## Identitas Mahasiswa & Proyek

| Keterangan | Detail |
| --- | --- |
| **Nama Mahasiswa** | Mohamad Taufik Wibowo |
| **NIM** | `231011400164` |
| **Kelas** | `07TPLE004` |
| **Mata Kuliah** | Pemrograman Web 2 |
| **Nama Aplikasi** | SI-INVENTORY — Sistem Informasi Inventory |
| **Studi Kasus** | CV Berkah Jaya Mandiri |
| **Live Demo (Hosting)** | **<https://opikbtk.my.id>** |
| **Versi** | `1.0.0` |
| **Dokumen Laporan** | [UAS_07TPLE004_231011400164_MOHAMAD-TAUFIK-WIBOWO.docx](UAS_07TPLE004_231011400164_MOHAMAD-TAUFIK-WIBOWO.docx) |

---

## Ringkasan Pemenuhan Ketentuan UAS

- **Minimal 3 CRUD pada 3 fitur:** Tersedia 6 modul CRUD/pengelolaan: **Data Barang**, **Kategori Barang**, **Supplier**, **Transaksi Stok (Masuk/Keluar)**, **Manajemen User**, dan **Role & Permission**.
- **Minimal 3 Role:** **Administrator**, **Staff Gudang**, dan **Manajer** (serta 1 akun berstatus nonaktif untuk pengujian penolakan login).
- **Pengelolaan RBAC (Role-Based Access Control):** Tersedia **28 permission** yang dapat diatur langsung per role lewat antarmuka matriks hak akses, dengan validasi ganda pada level router (`index.php`) dan level aksi modul (mencegah akses langsung via URL).
- **Dokumentasi Word, Screenshot, & SQL:** Lengkap di repository ini bersama panduan instalasi lokal maupun hosting.

---

## Fitur Utama

1. **Autentikasi & Keamanan Session** — Login/logout dengan hashing password `bcrypt` (`password_hash`/`password_verify`), pembatasan akun nonaktif, `session_regenerate_id()`, cookie `HttpOnly` + `SameSite=Lax`, dan proteksi CSRF (`hash_equals()`).
2. **Dashboard Analitik** — Ringkasan total barang, nilai inventory, transaksi bulan berjalan, peringatan stok kritis, grafik tren stok 6 bulan, serta ringkasan hak akses role aktif.
3. **Master Data (CRUD)** — Pengelolaan **Data Barang**, **Kategori Barang**, dan **Supplier** lengkap dengan pencarian dan paginasi.
4. **Transaksi Stok & Alur Persetujuan** — Pencatatan barang masuk dan barang keluar; stok barang hanya bertambah/berkurang setelah transaksi berstatus disetujui oleh **Manajer** atau **Administrator**.
5. **Manajemen User & RBAC Dinamis** — Pengelolaan pengguna, role, dan matriks 28 permission melalui UI, lengkap dengan halaman `403 Akses Ditolak` saat user mengakses rute/aksi tanpa izin.
6. **Laporan & Ekspor CSV** — Laporan stok barang, transaksi per periode, dan rekap nilai persediaan per kategori yang dapat dicetak maupun diunduh ke format `.csv`.
7. **Log Aktivitas (Audit Trail)** — Mencatat aktivitas login, tambah, ubah, hapus, setujui, tolak, dan unduh laporan.
8. **Profil Pengguna** — Melihat informasi akun, daftar permission yang dimiliki, dan ubah kata sandi.

---

## Akun Demo

Gunakan akun berikut untuk mencoba aplikasi sesuai masing-masing role:

| Role | Username | Password | Cakupan Hak Akses |
| --- | --- | --- | --- |
| **Administrator** | `admin` | `Admin#123` | Akses penuh ke seluruh modul (**28 permission**) |
| **Staff Gudang** | `gudang` | `Gudang#123` | Data master (barang, kategori, supplier), transaksi, & laporan (**13 permission**) |
| **Manajer** | `manajer` | `Manajer#123` | Persetujuan transaksi, laporan, log aktivitas, & data *read-only* (**10 permission**) |
| **Akun Nonaktif** *(uji)* | `budi` | — | Akun dinonaktifkan untuk menguji penolakan saat login |

---

## Matriks Hak Akses (Ringkas)

| Modul | Administrator | Staff Gudang | Manajer |
| --- | :---: | :---: | :---: |
| Dashboard | Ya | Ya | Ya |
| Data Barang *(lihat / tambah / ubah / hapus)* | Ya | Ya / Ya / Ya / – | Lihat saja |
| Kategori & Supplier | Ya | Lihat, tambah, ubah | Lihat saja |
| Transaksi Stok | Ya | Ya | Lihat saja |
| Persetujuan Transaksi | Ya | – | Ya |
| Laporan & Ekspor CSV | Ya | Ya | Ya |
| Manajemen User | Ya | – | Lihat saja |
| Role & Permission | Ya | – | – |
| Log Aktivitas | Ya | – | Ya |

> Matriks permission lengkap dapat dilihat dan dikonfigurasi langsung melalui menu **Role & Permission** saat login sebagai **Administrator**.

---

## Struktur Database (`db_inventory_uas`)

Skema database tersedia dalam dua file di folder `inventory-app/database/`:
- [`inventory_db.sql`](inventory-app/database/inventory_db.sql) — Versi lokal (menyertakan `CREATE DATABASE db_inventory_uas` & `USE db_inventory_uas`).
- [`inventory_db_hosting.sql`](inventory-app/database/inventory_db_hosting.sql) — Versi hosting (tanpa `CREATE DATABASE`, siap import ke database yang sudah dibuat di cPanel/VistaPanel).

Terdapat **9 tabel** utama:
1. `roles` — Daftar role pengguna
2. `permissions` — Daftar 28 permission per modul/aksi
3. `role_permissions` — Relasi mapping role ke permission (RBAC)
4. `users` — Data akun pengguna, role, dan status aktif/nonaktif
5. `kategori` — Kategori barang
6. `supplier` — Data pemasok/supplier
7. `barang` — Master data barang, stok, satuan, dan harga
8. `transaksi` — Transaksi stok masuk/keluar beserta status persetujuan
9. `log_aktivitas` — Riwayat audit aktivitas pengguna

---

## Panduan Instalasi & Menjalankan Secara Lokal

### Prasyarat
- **XAMPP** / **Laragon** / web server dengan **PHP 8.0+** (diuji pada PHP 8.2, ekstensi `mysqli` & `mbstring` aktif)
- **MySQL 5.7+** atau **MariaDB 10.3+** (diuji pada MariaDB 10.4)
- Browser modern (tidak memerlukan Composer atau CDN eksternal — seluruh aset CSS/JS lokal)

### Langkah-langkah (XAMPP)

1. **Clone repository** atau unduh ZIP lalu salin folder `inventory-app` ke `htdocs`:
   ```bash
   git clone https://github.com/opikbtk/si-inventory-uas.git
   ```
   Salin isi folder `si-inventory-uas/inventory-app/` ke `C:\xampp\htdocs\inventory-app\`.

2. **Jalankan Apache & MySQL** melalui **XAMPP Control Panel**.

3. **Import Database:**
   - Buka `http://localhost/phpmyadmin`
   - Pilih tab **Import** → klik **Choose File**
   - Pilih file `inventory-app/database/inventory_db.sql` → klik **Go**
   - Skrip otomatis membuat database `db_inventory_uas` beserta seluruh tabel dan data awal.

4. **Periksa Konfigurasi Database** di [`inventory-app/config/config.php`](inventory-app/config/config.php):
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
   > **Tips:** Jika MySQL lokal Anda berjalan di port lain (misalnya `3307`), Anda bisa langsung mengubah `'port'` pada `config.php` atau membuat file opsional `inventory-app/config/config.local.php` untuk menimpa `$DB_CONFIG`.

5. **Jalankan Aplikasi:**
   Buka browser dan akses:
   ```text
   http://localhost/inventory-app/
   ```
   Login menggunakan salah satu [Akun Demo](#akun-demo).

---

## Panduan Upload ke Hosting

Aplikasi ini sudah di-deploy online di **<https://opikbtk.my.id>** (cPanel Shared Hosting + Cloudflare HTTPS).

Untuk deploy ke shared hosting (seperti cPanel atau InfinityFree):
1. Import [`inventory-app/database/inventory_db_hosting.sql`](inventory-app/database/inventory_db_hosting.sql) ke database hosting lewat phpMyAdmin.
2. Upload seluruh isi folder `inventory-app/` ke `htdocs/` atau `public_html/`.
3. Sesuaikan `$DB_CONFIG` pada `config/config.php` dengan kredensial database hosting.

Panduan langkah demi langkah tersedia lengkap pada [`inventory-app/PANDUAN_HOSTING.md`](inventory-app/PANDUAN_HOSTING.md).

---

## Struktur Repository

```text
si-inventory-uas/
├── README.md                                                 # Dokumentasi utama repository
├── UAS_07TPLE004_231011400164_MOHAMAD-TAUFIK-WIBOWO.docx     # Dokumen laporan UAS (Word)
├── docs/
│   └── screenshot/                                           # 22 screenshot tampilan aplikasi
└── inventory-app/                                            # Source code aplikasi web
    ├── index.php                                             # Front controller (router + cek RBAC)
    ├── login.php                                             # Halaman login
    ├── logout.php                                            # Proses logout
    ├── export.php                                            # Ekspor laporan ke CSV
    ├── .htaccess                                             # Keamanan direktori & HTTP header
    ├── README.md                                             # Dokumentasi teknis aplikasi
    ├── PANDUAN_HOSTING.md                                    # Panduan deploy ke InfinityFree
    ├── config/
    │   ├── config.php                                        # Identitas app & konfigurasi DB
    │   └── koneksi.php                                       # Koneksi MySQLi
    ├── includes/
    │   ├── auth.php                                          # Manajemen session & autentikasi
    │   ├── rbac.php                                          # Helper RBAC (can, wajib_akses, menu)
    │   ├── helpers.php                                       # Escaping, CSRF, format, paginasi, log
    │   └── transaksi_proses.php                              # Logika proses transaksi & persetujuan
    ├── partials/                                             # Header, footer, halaman 403 & 404
    ├── modules/                                              # dashboard, barang, kategori, supplier,
    │                                                         # transaksi, persetujuan, laporan, users,
    │                                                         # roles, log, profil
    ├── assets/                                               # CSS, JS, dan SVG lokal (offline-ready)
    └── database/
        ├── inventory_db.sql                                  # SQL lengkap (lokal)
        └── inventory_db_hosting.sql                          # SQL tanpa CREATE DATABASE (hosting)
```

---

## Cuplikan Tampilan Aplikasi

| Halaman Login | Dashboard Administrator |
| :---: | :---: |
| ![Login](docs/screenshot/01-halaman-login.png) | ![Dashboard Admin](docs/screenshot/02-dashboard-admin.png) |

| Pengelolaan Role & Permission (RBAC) | Persetujuan Transaksi (Manajer) |
| :---: | :---: |
| ![Role Permission](docs/screenshot/11-role-permission.png) | ![Persetujuan Manajer](docs/screenshot/19-persetujuan-manajer.png) |

| Proteksi Akses 403 (RBAC) | Laporan Stok Barang |
| :---: | :---: |
| ![Akses Ditolak 403](docs/screenshot/20-akses-ditolak-403.png) | ![Laporan Stok](docs/screenshot/14-laporan-stok.png) |

Daftar lengkap seluruh screenshot tersedia di folder [`docs/screenshot/`](docs/screenshot/).
