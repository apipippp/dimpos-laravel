# DimPOS — Sistem POS Dimsum Store (Laravel)

**Order Fast, Close Smart** · untuk **Cemil.Land** (Kelompok 2 — Manajemen Proyek, Teknik Komputer UNSOED)

Aplikasi kasir berbasis web lokal (*standalone/localhost*) menggunakan **Laravel 13 + Blade Templating**, **DomPDF** (`barryvdh/laravel-dompdf`), dan **ESC/POS** (`mike42/escpos-php`). Dibangun mengikuti metodologi **SDLC Incremental** dalam 3 siklus rilis yang tercatat pada riwayat branch dan tag Git.

## Peta Rilis SDLC Incremental

| Siklus | Branch / Tag | Ruang Lingkup |
|---|---|---|
| **Increment 1** | `increment-1` / `v1.0-increment-1` | Core POS & Takeaway: Autentikasi (`admin` & `kasir`), CRUD Kategori & Produk (gambar + status stok), transaksi **Takeaway** (tanpa Dine-in) dengan nomor antrean harian, struk thermal 58/80 mm (Browser, ESC/POS, PDF). |
| **Increment 2** | `increment-2` / `v2.0-increment-2` | Delivery & Multi-Order: Jalur **Delivery** + kalkulasi ongkir otomatis berdasarkan jarak, **Multi-Order** (simpan draft & ganti antrean beberapa pelanggan secara paralel), metode bayar **Cash, QRIS statis, Transfer Bank**, Log & Status Pesanan (`Baru → Diproses → Siap Ambil/Antar → Selesai / Batal`), Pengaturan toko/printer/pengguna. |
| **Increment 3** | `increment-3` / `v3.0-increment-3` | Laporan & Backup: Laporan harian (omset, % vs kemarin, tren 7 hari, menu terlaris, rekap tipe & pembayaran), **Ekspor Laporan Resmi PDF** (`barryvdh/laravel-dompdf`), dan **Backup Database `.sql`** lokal. |

## Akun Default (Seeder)

- **Admin (akses penuh):** username `admin`, password `admin123`
- **Kasir (Kasir, Log & Antrean, Laporan):** username `kasir`, password `kasir123`

Segera ganti password default di menu **Pengaturan** sebelum dipakai operasional toko.

## Cara Menjalankan di Localhost (Laragon / XAMPP)

### Opsi A — Langsung Jalan dengan SQLite (Default)
```bash
composer install
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```
Buka `http://127.0.0.1:8000` di browser PC kasir.

### Opsi B — Menggunakan MySQL / MariaDB (Laragon / XAMPP)
1. Buat database bernama `dimpos` di phpMyAdmin / HeidiSQL.
2. Ubah konfigurasi database pada file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dimpos
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi dan seeder:
   ```bash
   php artisan migrate:fresh --seed
   php artisan serve
   ```

## Konfigurasi Printer Thermal 58 mm / 80 mm

1. **Browser Print (default):** klik **Print Browser** di halaman struk (mendukung Chrome `--kiosk-printing`).
2. **ESC/POS Langsung (`mike42/escpos-php`):** buka menu **Pengaturan → Printer Thermal ESC/POS**:
   - Pilih **ESC/POS Windows Shared Printer** dan isi nama share printer (contoh: `POS-58`), atau
   - Pilih **ESC/POS Network (IP:Port)** dan isi alamat printer (contoh: `192.168.1.50:9100`).
3. **Unduh Struk PDF:** tersedia langsung di halaman struk melalui DomPDF.

## Pengujian Otomatis

```bash
php artisan test
```
