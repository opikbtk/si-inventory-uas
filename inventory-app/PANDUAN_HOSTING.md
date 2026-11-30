# PANDUAN HOSTING — InfinityFree

Panduan mengunggah **SI-INVENTORY** ke hosting gratis [InfinityFree](https://infinityfree.com)
(support PHP 8 + MySQL, subdomain gratis).

---

## 1. Buat Akun Hosting & Subdomain

1. Buka <https://infinityfree.com> → **Sign Up** (gunakan email aktif, verifikasi email).
2. Masuk ke **Client Area** → **Create Account**.
3. Pilih **Free Subdomain**, isi nama subdomain, contoh:
   - Subdomain: `si-inventory-uas`
   - Domain: `infinityfreeapp.com`
   - Alamat aplikasi: `https://si-inventory-uas.infinityfreeapp.com`
4. Tunggu proses aktivasi (biasanya beberapa menit sampai 1 jam).

## 2. Buat Database MySQL

1. Dari Client Area, klik **Control Panel** pada akun hosting tersebut (VistaPanel).
2. Buka menu **MySQL Databases**.
3. Isi nama database, misalnya `inventory`, lalu **Create Database**.
4. Catat informasi yang muncul:

| Item | Contoh nilai |
| --- | --- |
| MySQL Host | `sql300.infinityfree.com` |
| Database Name | `if0_38123456_inventory` |
| Database User | `if0_38123456` |
| Password | (password akun hosting Anda) |

## 3. Import Struktur Database

1. Pada VistaPanel, buka **phpMyAdmin**.
2. Pilih database `if0_xxxxxxxx_inventory` di panel kiri.
3. Tab **Import** → **Choose File** → pilih `database/inventory_db_hosting.sql`
   (versi ini **tanpa** perintah `CREATE DATABASE`, sehingga aman di hosting).
4. Klik **Go** dan tunggu sampai muncul pesan sukses.
5. Periksa panel kiri: harus ada 9 tabel (`barang`, `kategori`, `log_aktivitas`, `permissions`,
   `role_permissions`, `roles`, `supplier`, `transaksi`, `users`).

> Jika memakai `inventory_db.sql` (versi lokal), hapus/beri komentar pada dua baris
> `CREATE DATABASE ...` dan `USE db_inventory_uas;` sebelum import.

## 4. Unggah Source Code

1. Pada VistaPanel, buka **File Manager** (atau gunakan FTP: FileZilla dengan kredensial FTP
   dari menu **FTP Accounts**).
2. Masuk ke folder **htdocs** dan **hapus** file bawaan `index2.html` / `default.php` bila ada.
3. Unggah seluruh isi folder aplikasi ke dalam `htdocs`, sehingga strukturnya menjadi:

```
htdocs/
├── index.php
├── login.php
├── logout.php
├── export.php
├── .htaccess
├── config/
├── includes/
├── modules/
├── partials/
├── assets/
└── database/
```

Cara praktis: unggah satu file ZIP lalu **Extract** melalui File Manager.

## 5. Sesuaikan Konfigurasi Database

Edit `config/config.php` **di hosting** (File Manager → klik kanan → Edit):

```php
$DB_CONFIG = [
    'host'    => 'sql300.infinityfree.com',     // MySQL Host dari VistaPanel
    'port'    => 3306,
    'user'    => 'if0_38123456',                // Database User
    'pass'    => 'PASSWORD_AKUN_HOSTING_ANDA',  // Password akun hosting
    'name'    => 'if0_38123456_inventory',      // Database Name
    'charset' => 'utf8mb4',
];
```

Simpan, lalu buka alamat subdomain Anda.

## 6. Pengujian Setelah Upload

| Uji | Harapan |
| --- | --- |
| Buka `https://subdomain-anda/` | Muncul halaman login |
| Login `admin` / `Admin#123` | Masuk dashboard Administrator |
| Login `gudang` / `Gudang#123` | Menu Role & Permission tidak muncul |
| Login `manajer` / `Manajer#123` | Dapat membuka menu Persetujuan |
| Buka `index.php?page=roles` sebagai manajer | Muncul halaman **403 Akses Ditolak** |
| Tambah barang lalu lihat daftar | Data tersimpan |
| Catat transaksi lalu setujui (sebagai admin/manajer) | Stok barang berubah |

## 7. Pemecahan Masalah

| Gejala | Penyebab & solusi |
| --- | --- |
| "Koneksi database gagal" | Nilai `host`/`user`/`pass`/`nama` pada `config/config.php` belum sesuai VistaPanel. |
| Halaman putih / error 500 | Versi PHP hosting bukan 8.x, atau file `.htaccess` tidak didukung; coba hapus `.htaccess`. |
| Tampilan tanpa CSS | Folder `assets` belum terunggah lengkap. |
| Error saat import SQL | Gunakan `database/inventory_db_hosting.sql` (tanpa `CREATE DATABASE`). |
| Redirect ke `localhost` | Pastikan mengakses lewat alamat subdomain, bukan file lokal. |

## 8. Setelah Hosting Aktif

Ganti alamat pada dokumentasi Word (`UAS_<KELAS>_<NIM>_<NAMA>.docx`) dengan URL hosting Anda:
buka dokumen → **Ctrl+H** → cari `si-inventory-uas.infinityfreeapp.com` → ganti dengan subdomain Anda.
