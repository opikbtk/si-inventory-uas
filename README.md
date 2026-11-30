# UAS Pemrograman Web 2 — SI-INVENTORY (Sistem Informasi Inventory)

Repository ini berisi source code, skema database SQL, screenshot, dan dokumentasi tugas UAS mata kuliah **Pemrograman Web 2**.

| Identitas | Keterangan |
| --- | --- |
| **Nama** | Mohamad Taufik Wibowo |
| **NIM** | 231011400164 |
| **Kelas** | 07TPLE004 |
| **Aplikasi** | SI-INVENTORY — Sistem Informasi Inventory |
| **Studi Kasus** | CV Berkah Jaya Mandiri |
| **Teknologi** | PHP Native (PHP 8.x) + MySQL / MariaDB |

---

## Struktur Repository

```text
.
├── inventory-app/                                              # Source code aplikasi web & file SQL
│   ├── database/
│   │   ├── inventory_db.sql                                    # SQL lengkap (CREATE DATABASE + tabel + data awal)
│   │   └── inventory_db_hosting.sql                            # SQL khusus hosting (tanpa CREATE DATABASE)
│   ├── README.md                                               # Dokumentasi teknis & cara menjalankan aplikasi
│   └── PANDUAN_HOSTING.md                                      # Panduan upload ke shared hosting
├── docs/
│   └── screenshot/                                             # Screenshot tampilan aplikasi per modul & role
└── UAS_07TPLE004_231011400164_MOHAMAD-TAUFIK-WIBOWO.docx       # Dokumen laporan/dokumentasi UAS (Word)
```

## Ringkasan Fitur & Pemenuhan Syarat UAS

1. **Minimal 3 CRUD pada 3 fitur**: Data Barang, Kategori Barang, Supplier, Transaksi Stok (masuk/keluar) + Persetujuan, Manajemen User, dan Role & Permission.
2. **Minimal 3 Role**: `Administrator`, `Staff Gudang`, dan `Manajer` (plus akun nonaktif `budi` untuk uji penolakan login).
3. **Pengelolaan RBAC (Role Based Access Control)**: 28 permission yang dapat diatur per role melalui antarmuka matriks hak akses, dengan validasi di level router (`index.php`) maupun aksi modul.
4. **Laporan & Audit Trail**: Laporan stok, transaksi per periode, rekap nilai persediaan per kategori (cetak & ekspor CSV), serta log aktivitas pengguna.

Untuk petunjuk instalasi lokal (XAMPP), akun demo, dan detail arsitektur, silakan baca [inventory-app/README.md](inventory-app/README.md).
