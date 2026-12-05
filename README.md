<div align="center">
  <img src="dimpos-laravel/public/img/logo.png" alt="Logo DimPOS Cemil.Land" width="112" />

  <h1>DimPOS — Sistem POS Dimsum Store</h1>

  <p>
    <strong>Order Fast, Close Smart</strong> · Mitra: <strong>Cemil.Land</strong><br />
    <sub>Kelompok 2 — Mata Kuliah Manajemen Proyek · Program Studi Teknik Komputer, Universitas Jenderal Soedirman</sub>
  </p>

  <p>
    <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+" />
    <img src="https://img.shields.io/badge/Laravel-13.44-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13.44" />
    <img src="https://img.shields.io/badge/SQLite-Default-003B57?style=for-the-badge&logo=sqlite&logoColor=white" alt="SQLite" />
    <img src="https://img.shields.io/badge/MySQL-Ready-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="MySQL" />
    <img src="https://img.shields.io/badge/Composer-2.x-885630?style=for-the-badge&logo=composer&logoColor=white" alt="Composer" />
  </p>

  <p>
    <img src="https://img.shields.io/badge/HTML5-Blade-E34F26?style=for-the-badge&logo=html5&logoColor=white" alt="HTML5 Blade" />
    <img src="https://img.shields.io/badge/CSS3-Offline_Custom-1572B6?style=for-the-badge&logo=css&logoColor=white" alt="CSS3" />
    <img src="https://img.shields.io/badge/JavaScript-Vanilla_JS-F7DF1E?style=for-the-badge&logo=javascript&logoColor=23255E" alt="JavaScript" />
    <img src="https://img.shields.io/badge/DomPDF-v3.1.2-B4561A?style=for-the-badge" alt="DomPDF 3.1.2" />
    <img src="https://img.shields.io/badge/ESC%2FPOS-v5.0-23255E?style=for-the-badge" alt="ESC/POS 5.0" />
    <img src="https://img.shields.io/badge/PHPUnit_12-8%2F8_Passed-2D7A32?style=for-the-badge&logo=php&logoColor=white" alt="PHPUnit 8/8 Passed" />
    <img src="https://img.shields.io/badge/Launcher-C%2B%2B20_Win32_.exe-00599C?style=for-the-badge&logo=cplusplus&logoColor=white" alt="C++20 Win32 Launcher" />
    <img src="https://img.shields.io/badge/Mode-100%25_Offline_Localhost-F79953?style=for-the-badge" alt="100% Offline Localhost" />
  </p>

  <p>
    <a href="https://github.com/apipippp/dimpos-laravel/releases/latest">
      <img src="https://img.shields.io/badge/Download-Setup--DimPOS.exe_(Windows_x64)-2D7A32?style=for-the-badge&logo=windows&logoColor=white" alt="Download Setup-DimPOS.exe" />
    </a>
  </p>

  <p>
    <a href="#pratinjau-antarmuka">Pratinjau</a> ·
    <a href="#1-spesifikasi-web--sistem">Spesifikasi &amp; Package</a> ·
    <a href="#2-penjelasan-library-eksternal-yang-diinstal-barryvdh--mike42">DomPDF &amp; ESC/POS</a> ·
    <a href="#3-alur-sistem--proses-bisnis">Alur Sistem</a> ·
    <a href="#4-peta-rilis-sdlc-incremental-riwayat-git">Rilis SDLC</a> ·
    <a href="#6-cara-instalasi--menjalankan-di-localhost">Instalasi</a> ·
    <a href="#8-pengujian-otomatis-qa">QA</a> ·
    <a href="#9-struktur-direktori-utama">Struktur</a> ·
    <a href="#10-tim-pengembang-kelompok-11">Tim</a>
  </p>
</div>

---

**DimPOS** adalah aplikasi Point of Sale (POS) berbasis web lokal (*standalone / localhost*) yang dirancang khusus untuk **sisi kasir internal toko dimsum** tanpa memerlukan koneksi internet maupun biaya langganan. Sistem ini dibangun menggunakan **Laravel 13 + Blade Templating** dengan metodologi **SDLC Incremental** dalam 3 siklus rilis terpisah (`increment-1`, `increment-2`, `increment-3`) serta iterasi umpan balik stakeholder (`pertemuan-13` → `pertemuan-14`).

---

## Pratinjau Antarmuka

### Tampilan Desktop (Laptop `1366×768` — Checkout Tanpa Scroll)
| Kasir POS (Multi-Order & Delivery Ongkir Otomatis) | Laporan Harian & Ekspor PDF Resmi |
|---|---|
| ![Kasir Desktop DimPOS](docs/screenshots/desktop-pos.png) | ![Laporan Harian DimPOS](docs/screenshots/desktop-laporan.png) |

### Tampilan Mobile (`390×844` — Bottom Navbar & Pop-up Sheet Ala Aplikasi)
| Kasir & Minuman Botol | Pop-up Sheet Checkout (1 Layar) | Katalog Menu Baris Ringkas |
|---|---|---|
| <img src="docs/screenshots/mobile-pos.png" alt="Mobile Kasir DimPOS" width="240" /> | <img src="docs/screenshots/mobile-checkout.png" alt="Mobile Checkout Pop-up" width="240" /> | <img src="docs/screenshots/mobile-menu.png" alt="Mobile Menu Ringkas" width="240" /> |

---

## 1. Spesifikasi Web & Sistem

### A. Spesifikasi Teknologi Web (Tech Stack)
| Komponen | Teknologi / Versi Terpasang | Keterangan |
|---|---|---|
| **Bahasa & Runtime** | PHP `^8.3` (teruji di `8.4.22`) | Dijalankan via Laragon / XAMPP / PHP CLI; ekstensi: `pdo_sqlite`/`pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `intl`, `dom`, `openssl` |
| **Framework Web** | **Laravel `13.44.1`** (`laravel/framework ^13.17`) | Pola **MVC + Service Layer** (`OrderService`, `ReportService`, `ShippingCalculator`, `ThermalPrinterService`, `DatabaseBackupService`) |
| **Template Engine** | **Blade Templating** (bawaan Laravel 13) | Layout modular (`layouts/app.blade.php`, `partials/popup.blade.php`) + proteksi CSRF & escape XSS otomatis |
| **Database & ORM** | **SQLite** (default siap pakai) / **MySQL & MariaDB** + **Eloquent ORM** | 6 tabel bisnis relasional + 3 tabel sistem Laravel (`cache`, `jobs`, `sessions`), migrasi & seeder otomatis |
| **Frontend & Styling** | **Pure CSS3** (`public/css/dimpos.css`) + **Vanilla JavaScript** (`public/js/app-ui.js`, `public/js/pos.js`) | 100% offline tanpa CDN/font eksternal, SVG icon inline, cache-busting `?v=filemtime(...)`, desktop nol-scroll & mobile app UX (`0px` overflow) |
| **Keamanan & Akses** | Laravel Session Auth (`bcrypt`) + Middleware `EnsureRole` | RBAC 2 peran internal (`admin` & `kasir`), validasi input server-side, kalkulasi harga & ongkir ulang di server |
| **Generator PDF** | `barryvdh/laravel-dompdf` (`3.1.2`) | Ekspor Laporan Harian A4 PDF resmi & unduh Struk Thermal PDF (58/80 mm) |
| **Driver Printer Thermal** | `mike42/escpos-php` (`5.0`) | Cetak langsung perintah ESC/POS ke printer 58/80 mm (Windows Share & Network `IP:9100`) |
| **Desktop Launcher (`.exe`)** | **C++20 Native Win32** (`DimPOS.exe`, MinGW-w64 `g++ 15.2.0` + `windres`) | Launcher 1-klik ber-ikon Cemil.Land: nyalakan server `0.0.0.0:8000` (prioritas PHP portable), tampilkan IP Wi-Fi ramah kasir & auto-buka browser |
| **Installer Windows (`.exe`)** | **Inno Setup `6.7.3`** (`installer/dimpos_setup.iss`, kompresi `LZMA2`) | Menghasilkan 1 file `Setup-DimPOS.exe` (~46 MB) lengkap dengan PHP 8.4 portable, pilih direktori, ikon Desktop, opsional Auto-Run Windows & Uninstaller |
| **Akses Mobile (1 Wi-Fi)** | **Web App Manifest (`public/manifest.json`)** | Memungkinkan *Add to Home Screen* di Chrome/Safari HP agar tampil layar penuh ala aplikasi |
| **Pengujian Otomatis** | **PHPUnit `12.5.45`** | 8 skenario unit & integrasi (75 assertion) pada SQLite `:memory:` |

### B. Daftar Lengkap Package, Library & Plugin

#### 1. Dependensi Produksi (`composer.json` → `require`)
| Package | Versi Terpasang | Fungsi di DimPOS |
|---|---|---|
| `laravel/framework` | `13.44.1` (`^13.17`) | Framework inti web: routing, controller, middleware RBAC, Eloquent ORM, Blade, migrasi, session, dan validasi. |
| `barryvdh/laravel-dompdf` | `3.1.2` (`^3.1`) | Wrapper Laravel untuk engine **DomPDF** — merender HTML/Blade menjadi dokumen PDF (Laporan Harian A4 & Struk 58/80 mm). |
| `mike42/escpos-php` | `5.0` (`^5.0`) | Library protokol biner **ESC/POS** untuk cetak langsung ke printer struk thermal (Windows Shared Printer, LAN/Wi-Fi, dan `DummyPrintConnector` untuk QA). |
| `laravel/tinker` | `3.0` (`^3.0`) | Konsol REPL Artisan untuk inspeksi model/database saat pengembangan dan debugging. |

#### 2. Dependensi Pengembangan & QA (`composer.json` → `require-dev`)
| Package | Versi Terpasang | Fungsi |
|---|---|---|
| `phpunit/phpunit` | `12.5.45` (`^12.5.12`) | Menjalankan suite pengujian otomatis (`ShippingCalculatorTest` & `DimPosFlowTest`). |
| `fakerphp/faker` | `1.24.1` (`^1.23`) | Generator data simulasi untuk kebutuhan factory & pengujian. |
| `mockery/mockery` | `1.6.15` (`^1.6`) | Library *mocking* objek dalam pengujian otomatis. |
| `nunomaduro/collision` | `8.9.6` (`^8.6`) | Penampil error & stack trace CLI yang rapi saat menjalankan Artisan/PHPUnit. |
| `laravel/pint` | `1.32.3` (`^1.27`) | Formatter gaya penulisan kode PHP standar Laravel. |
| `laravel/pail` | `1.2.5` (`^1.2.5`) | Pemantau log aplikasi secara real-time di terminal. |
| `laravel/pao` | `1.1.6` (`^1.0.6`) | Pelapor ringkasan hasil uji otomatis terstruktur di CLI. |

#### 3. Plugin & Tooling Frontend (`package.json` — Opsional / Bawaan Scaffold)
| Package / Plugin | Versi (`package.json`) | Status Pemakaian di DimPOS |
|---|---|---|
| `vite` & `laravel-vite-plugin` | `^8.0.0` & `^3.1` | Bawaan skeleton Laravel 13 (**tidak wajib di-build saat operasional**). |
| `tailwindcss` & `@tailwindcss/vite` | `^4.0.0` & `^4.0.0` | Bawaan skeleton Laravel 13 (**tidak dipakai di runtime**; UI memakai CSS kustom ringan di `public/css/dimpos.css`). |
| `concurrently` & `@laravel/multiplex` | `^10.0.3` & `^0.4.1` | Utilitas dev server paralel bawaan script `composer dev` (opsional). |

> **Kenapa tidak mewajibkan Node.js / `npm run build` di kasir?** Seluruh CSS (`public/css/dimpos.css`), JavaScript (`public/js/app-ui.js`, `public/js/pos.js`), ikon SVG, dan foto produk disajikan langsung dari folder `public/` & `storage/` agar PC/laptop toko cukup menginstal PHP + Laragon/XAMPP tanpa perlu Node.js maupun koneksi internet.

#### 4. Desktop Launcher Native Windows (`DimPOS.exe` — Folder `launcher/`)
Untuk memudahkan kasir/staf non-IT agar tidak perlu mengetik perintah terminal, DimPOS dilengkapi executable Windows standalone [DimPOS.exe](dimpos-laravel/DimPOS.exe) dengan ikon logo Cemil.Land tertanam langsung di binary:

| Komponen Launcher | Teknologi / Library | Fungsi |
|---|---|---|
| **Bahasa & Standar** | **C++20** ([dimpos_launcher.cpp](launcher/dimpos_launcher.cpp)) & **Win32 RC** ([dimpos.rc](launcher/dimpos.rc)) | Native binary x64 tanpa ketergantungan runtime eksternal (tidak butuh Python / .NET). |
| **Compiler & Linker** | **MinGW-w64 GCC/G++ `15.2.0`** (`-std=c++20 -O2 -static -static-libgcc -static-libstdc++`) | Menghasilkan `.exe` mandiri (*static-linked*) siap klik ganda di Windows 10/11. |
| **Resource Compiler** | **GNU `windres`** (`launcher/build.ps1`) | Menanam ikon multi-resolusi `dimpos.ico` (`16–256 px`) dan metadata properti `VERSIONINFO` ke dalam `.exe`. |
| **Generator Ikon** | **Python Pillow (`PIL`)** | Mengonversi `public/img/logo.png` (`400×400`) menjadi ikon Windows multi-ukuran [launcher/dimpos.ico](launcher/dimpos.ico). |
| **Win32 Core API** | `windows.h` (`kernel32`) | Auto-deteksi `php.exe` (`PATH`, Laragon, XAMPP), jalankan server PHP router Laravel pada `0.0.0.0:8000`, tampilan terminal UTF-8 berwarna ramah pengguna, serta **Windows Job Object** (`JOB_OBJECT_LIMIT_KILL_ON_JOB_CLOSE`) agar proses PHP otomatis mati bersih saat jendela ditutup. |
| **WinSock2 API** | `winsock2.h`, `ws2tcpip.h` (`-lws2_32`) | Pengecekan non-blocking kesiapan port `8000` (juga mencegah error jika server sudah aktif sebelumnya). |
| **IP Helper API** | `iphlpapi.h` (`-liphlpapi`) | Deteksi otomatis alamat IPv4 Wi-Fi/LAN lokal (`GetAdaptersAddresses`) dengan filter adapter virtual/loopback untuk menampilkan link akses HP di terminal. |
| **Windows Shell API** | `shellapi.h` (`-lshell32`) | Membuka DimPOS otomatis dalam mode aplikasi Chrome/Edge (`--app=http://127.0.0.1:8000`) dengan fallback browser default. |
| **PWA Manifest** | [dimpos-laravel/public/manifest.json](dimpos-laravel/public/manifest.json) | Memudahkan HP yang membuka link LAN dari terminal untuk memasang ikon DimPOS ke *Home Screen* layar penuh. |

#### 5. Windows Standalone Installer (`Setup-DimPOS.exe` — Folder `installer/`)
Untuk penyerahan langsung ke mitra Cemil.Land tanpa perlu instalasi Laragon, XAMPP, PHP, maupun Composer secara manual, tersedia skrip pembangun installer 1-file:

| Komponen Installer | Teknologi / Berkas | Fungsi |
|---|---|---|
| **Installer Engine** | **Inno Setup `6.7.3`** ([dimpos_setup.iss](installer/dimpos_setup.iss)) | Wizard Windows modern berbahasa Indonesia dengan kompresi solid **LZMA2** (~46 MB hasil akhir `Setup-DimPOS.exe`). |
| **Fitur Wizard** | Custom Directory, Tasks & Uninstaller | Pengguna bebas memilih folder tujuan (default `%LocalAppData%\DimPOS` agar tidak terkendala UAC), centang **Shortcut Desktop**, centang opsional **Auto-Run saat Windows menyala** (`HKCU\...\Run`), dan **Uninstaller** bersih di *Apps & Features*. |
| **Bundled Runtime** | **PHP `8.4.22` Portable** + [php-portable.ini](installer/php-portable.ini) | Membundel `php.exe` beserta DLL & ekstensi wajib saja (`pdo_sqlite`, `sqlite3`, `pdo_mysql`, `mysqli`, `mbstring`, `gd`, `fileinfo`, `intl`, `openssl`, `curl`, `exif`, `xsl`, `zip`) dan otomatis menjalankan `storage:link` pasca-instal. |
| **Branding & Otomasi** | [wizard_large.bmp](installer/wizard_large.bmp), [wizard_small.bmp](installer/wizard_small.bmp), [build_installer.ps1](installer/build_installer.ps1) | Banner Cemil.Land kustom dan skrip PowerShell 1-perintah untuk staging bersih, seeding SQLite, dan kompilasi `Setup-DimPOS.exe`. |

### C. Spesifikasi Perangkat Keras (Hardware)
- **PC / Laptop Kasir:** Minimal Intel Core i3 / AMD Ryzen 3, RAM 4 GB (disarankan 8 GB), OS Windows 10/11 (optimal di resolusi `1366×768` ke atas tanpa scroll pada panel checkout).
- **Perangkat Mobile (opsional via LAN lokal):** Mendukung layar HP (`390×844`) dengan navigasi bawah (*bottom navigation bar*), pop-up sheet untuk Checkout/Multi-Order/Filter/Kategori, serta katalog `/menu` baris ringkas.
- **Printer Thermal (opsional untuk cetak fisik):** Ukuran kertas **58 mm** atau **80 mm** dengan koneksi USB, Bluetooth (terpasang sebagai Windows Shared Printer), atau LAN/Network (`IP:9100`).
- **Jaringan:** Tidak wajib internet (berjalan penuh di `http://127.0.0.1:8000` atau `localhost`).

### D. Hak Akses Pengguna (Internal Sisi Kasir)
Pelanggan **tidak** mengakses website maupun membuat akun. Seluruh pesanan (datang langsung maupun masuk lewat WhatsApp) diinput oleh operator toko melalui 2 peran internal:
- **Admin (`admin`):** Akses penuh ke seluruh modul — Kasir POS, Log & Antrean, Laporan Harian, Manajemen Menu & Kategori, Backup Database, dan Pengaturan (toko, ongkir, QRIS, rekening, printer ESC/POS, pengguna).
- **Kasir (`kasir`):** Akses operasional harian — Kasir POS, Log & Antrean, dan Laporan Harian. Akses ke Menu, Backup, dan Pengaturan dikunci oleh middleware `EnsureRole`.

---

## 2. Penjelasan Library Eksternal yang Diinstal (`barryvdh` & `mike42`)

Saat menjalankan `composer install`, ada dua pustaka utama tambahan di luar bawaan Laravel yang memang menjadi spesifikasi proyek DimPOS:

### A. `barryvdh/laravel-dompdf` (v3.1) — Pembuat Dokumen PDF Resmi
- **Apa itu?** Paket *wrapper* resmi untuk Laravel yang menghubungkan engine **DomPDF** (konverter HTML + CSS menjadi berkas `.pdf` langsung di server PHP tanpa perlu software pihak ketiga atau dialog print browser).
- **Kenapa dipakai di DimPOS?**
  1. Di **Increment 3**, pemilik toko membutuhkan **Laporan Penjualan Harian dalam format PDF resmi** berukuran A4 yang langsung terunduh (`Laporan_DimPOS_YYYY-MM-DD.pdf`) untuk diarsipkan atau dikirim lewat WhatsApp.
  2. Di **Increment 1**, kasir juga memiliki opsi **Unduh Struk PDF** (`Struk_DMYYMMDD-NNN.pdf`) berukuran kertas thermal 58 mm / 80 mm jika pelanggan WhatsApp meminta nota digital.
- **Cara kerjanya di kode:**
  - [ReportController.php](dimpos-laravel/app/Http/Controllers/ReportController.php) (`exportPdf`) merender tampilan Blade [resources/views/reports/pdf.blade.php](dimpos-laravel/resources/views/reports/pdf.blade.php) via `Pdf::loadView(...)->setPaper('a4', 'portrait')->download(...)`.
  - [ReceiptController.php](dimpos-laravel/app/Http/Controllers/ReceiptController.php) (`pdf`) merender [resources/views/receipt/pdf.blade.php](dimpos-laravel/resources/views/receipt/pdf.blade.php) dengan lebar custom 58 mm (`164.41 pt`) atau 80 mm (`226.77 pt`).

### B. `mike42/escpos-php` (v5.0) — Driver Cetak Langsung Printer Thermal (ESC/POS)
- **Apa itu?** Pustaka PHP standar industri untuk menghasilkan perintah biner protokol **ESC/POS** (Epson Standard Code for Point of Sale) — bahasa asli yang dimengerti hampir semua printer struk thermal 58 mm dan 80 mm (Epson, Xprinter, Blueprint, Panda, Eppos, VSC, dll.) untuk mengatur teks rata tengah, teks tebal, ukuran nomor antrean besar, garis pemisah, gulung kertas (*feed*), dan potong kertas otomatis (*cut*).
- **Kenapa dipakai di DimPOS?**
  - Mencetak lewat browser (`window.print()`) biasanya memunculkan jendela dialog cetak setiap transaksi. Dengan `mike42/escpos-php`, aplikasi Laravel dapat mengirim perintah cetak **langsung ke printer thermal** tanpa dialog browser.
- **Cara kerjanya di kode ([ThermalPrinterService.php](dimpos-laravel/app/Services/ThermalPrinterService.php)):**
  - **Mode `windows` (`WindowsPrintConnector`):** Mengirim perintah ESC/POS ke printer thermal USB/Bluetooth yang sudah di-share di Windows (misalnya nama share `POS-58`).
  - **Mode `network` (`NetworkPrintConnector`):** Mengirim perintah ESC/POS ke printer thermal jaringan LAN/Wi-Fi menggunakan `IP:Port` (contoh `192.168.1.50:9100`).
  - **Mode `browser` (default fallback):** Tetap menyediakan tombol **Print Browser** di halaman struk (mendukung Chrome `--kiosk-printing`) agar aplikasi tetap mudah didemokan meski printer fisik belum terpasang.
  - **`DummyPrintConnector`:** Dipakai oleh pengujian otomatis PHPUnit untuk memverifikasi isi byte ESC/POS (nama toko, nomor antrean, kode nota, item, total) tanpa membutuhkan perangkat keras printer fisik saat testing.

---

## 3. Alur Sistem & Proses Bisnis

```mermaid
flowchart TD
    Start(["👤 Pelanggan Datang Langsung / Pesan via WhatsApp"]) --> Login["🔐 Kasir Login ke DimPOS (Laptop / HP 1 Wi-Fi)"]
    Login --> Input["🛒 Pilih Menu & Qty (+ / −)"]

    Input --> Jenis{"📦 Tipe Pesanan?"}
    Jenis -->|"Takeaway"| Pick["🥡 Jadwal Ambil (Langsung / Pre-Order)"]
    Jenis -->|"Delivery"| Ship["🛵 Isi Alamat & Jarak km — Ongkir Otomatis (≤2 km Gratis, >2 km = ceil × Rp 2.000)"]

    Pick --> Draft{"⏸️ Tunda Pesanan?"}
    Ship --> Draft
    Draft -->|"Simpan Draft"| Queue["📋 Masuk Tab Multi-Order Paralel (Tersimpan di DB)"]
    Queue -.->|"Pilih Tab saat Siap Bayar"| Pay
    Draft -->|"Langsung Bayar"| Pay["💳 Pilih Pembayaran: Cash · QRIS Statis · Transfer Bank"]

    Pay --> Server["⚙️ Klik Bayar & Print — Validasi & Hitung Ulang di Server, Buat Kode Nota & Antrean #001"]

    Server --> Out1["🖨️ Cetak Struk 58/80 mm (Browser · ESC/POS · Unduh PDF)"]
    Server --> Out2["📌 Log & Antrean (Baru → Diproses → Siap → Selesai / Batal)"]
    Server --> Out3["📊 Laporan Harian (Omset, Tren 7 Hari, PDF A4 DomPDF & Backup .SQL)"]

    classDef navy fill:#23255E,stroke:#191A46,stroke-width:2px,color:#FFFFFF
    classDef cream fill:#FBF5F1,stroke:#23255E,stroke-width:1.5px,color:#23255E
    classDef accent fill:#F79953,stroke:#B4561A,stroke-width:2px,color:#191A46
    classDef ok fill:#E6F2DF,stroke:#2E5E1C,stroke-width:1.5px,color:#1F4512

    class Start,Server navy
    class Login,Input,Pick,Ship,Queue,Pay cream
    class Jenis,Draft accent
    class Out1,Out2,Out3 ok
```

### Aturan Bisnis Utama
1. **Tanpa Dine-in:** Sistem hanya melayani jalur **Takeaway** dan **Delivery** (sesuai revisi scope terbaru). Input tipe selain keduanya otomatis ditolak validasi server (`HTTP 422`).
2. **Multi-Order (Keranjang Paralel):** Kasir dapat menekan **Simpan Draft** untuk menunda pesanan pelanggan A (misalnya chat WA yang masih dikonfirmasi) sambil melayani pelanggan B yang datang langsung, lalu berpindah kembali lewat bar tab **Multi-Order** di atas layar kasir. Draft tidak masuk omset laporan sampai diselesaikan lewat **Bayar & Print**.
3. **Kalkulasi Ongkir Otomatis:** Diimplementasikan di [ShippingCalculator.php](dimpos-laravel/app/Services/ShippingCalculator.php) — jarak `≤ 2 km` gratis (`Rp 0`), jarak di atas `2 km` dihitung `ceil(jarak - 2) × Rp 2.000` (contoh: `4,3 km` → kelebihan `2,3 km` dibulatkan ke atas `3 km × Rp 2.000 = Rp 6.000`). Nilai radius gratis dan tarif per km dapat diubah oleh Admin di menu **Pengaturan**.
4. **Integritas Riwayat Transaksi:** Tabel `order_items` menyimpan *snapshot* `menu_name` dan `price` pada saat transaksi terjadi, sehingga perubahan harga atau penghapusan menu di kemudian hari tidak merusak data laporan lama.

---

## 4. Peta Rilis SDLC Incremental (Riwayat Git)

Pengembangan dilakukan bertahap sesuai 3 siklus SDLC Incremental dengan branch dan tag terpisah yang ter-merge ke `main`:

| Siklus | Branch & Tag | Ruang Lingkup Rilis |
|---|---|---|
| **Increment 1** | `increment-1` · `v1.0-increment-1` | Core POS & Takeaway: Autentikasi (`admin` & `kasir`), CRUD Kategori & Produk (gambar dummy & upload lokal + toggle stok), transaksi Takeaway + nomor antrean harian (`#001`), struk thermal 58/80 mm (Browser, ESC/POS, PDF). |
| **Increment 2** | `increment-2` · `v2.0-increment-2` | Delivery & Multi-Order: Migrasi kolom delivery & draft, jalur Delivery + kalkulasi ongkir jarak otomatis, Multi-Order keranjang paralel/draft, pembayaran Cash/QRIS/Transfer, Log & Status Pesanan, Pengaturan toko/printer/pengguna. |
| **Increment 3** | `increment-3` · `v3.0-increment-3` | Laporan & Backup: Laporan harian komparatif (% omset & transaksi vs kemarin, tren 7 hari, menu terlaris, rekap tipe & metode bayar), Ekspor PDF resmi A4 (`barryvdh/laravel-dompdf`), Backup Database `.sql` lokal, serta suite uji otomatis PHPUnit. |
| **Rilis Pertemuan 13** | `pertemuan-13` · `v3.0-p13-execution` | Snapshot eksekusi core 3 Increment siap pilot UAT (foto katalog awal, checkout desktop nol scroll, `README.md`). |
| **Rilis Pertemuan 14** | `pertemuan-14` / `main` · `v3.1-p14-prepitching` | Iterasi pasca-umpan balik stakeholder: klik kartu menu toggle pilih/batal, ubah nama kategori, seluruh notifikasi & konfirmasi pakai pop-up modal (`app-ui.js`), mobile app UX (bottom navbar, pop-up sheet, kartu `/menu` ringkas `143px`, `0px` overflow), dan foto minuman kemasan botol takeaway (Aqua botol, Teh Botol Sosro, Lemon Tea botol). |

---

## 5. Struktur Database (6 Tabel Utama)

```mermaid
erDiagram
    USERS ||--o{ ORDERS : "memproses"
    CATEGORIES ||--o{ MENUS : "mengelompokkan"
    ORDERS ||--|{ ORDER_ITEMS : "memiliki"
    MENUS ||--o{ ORDER_ITEMS : "direferensikan"

    USERS {
        int id PK
        string username UK
        string name
        string role "admin | kasir"
        string password
    }
    CATEGORIES {
        int id PK
        string name
        int sort_order
    }
    MENUS {
        int id PK
        int category_id FK
        string name
        int price
        string image
        bool is_available
    }
    ORDERS {
        int id PK
        int user_id FK
        string code UK
        int queue_number
        string order_type "takeaway | delivery"
        bool is_draft
        string draft_label
        int shipping_fee
        int total
        string payment_method "cash | qris | transfer"
        string status
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int menu_id FK
        string menu_name "snapshot"
        int price "snapshot"
        int qty
        int subtotal
    }
    SETTINGS {
        string skey PK
        text svalue
    }
```

- `users` — Akun operator toko (`username`, `name`, `role`: `admin`|`kasir`, `password` bcrypt).
- `settings` — Pengaturan key-value toko, aturan ongkir, QRIS, rekening bank, lebar struk, driver ESC/POS, dan timestamp `last_backup`.
- `categories` — Kategori menu (`Dimsum`, `Gorengan`, `Minuman`, dapat ditambah/hapus oleh Admin).
- `menus` — Katalog produk (`category_id`, `name`, `price`, `description`, `image`, `is_available`).
- `orders` — Transaksi resmi & draft Multi-Order (`code`, `queue_number`, `order_type`, `is_draft`, `draft_label`, data pelanggan, alamat/jarak/ongkir, total, metode bayar, status).
- `order_items` — Rincian item pesanan dengan *snapshot* nama dan harga menu.

---

## 6. Cara Instalasi & Menjalankan di Localhost

### Prasyarat
- PHP `>= 8.3` (ekstensi `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `gd`, `fileinfo`)
- Composer `>= 2.x`

### Cara Cepat Harian untuk Kasir (1-Klik via `DimPOS.exe`)
Setelah instalasi awal selesai, staf kasir cukup **klik ganda `DimPOS.exe`** (bisa dibuat shortcut ke Desktop):
1. Terminal **DimPOS — Server Kasir Cemil.Land** terbuka dengan panduan ramah pengguna dan menyalakan server otomatis di `0.0.0.0:8000`.
2. Jendela aplikasi web DimPOS otomatis terbuka di laptop kasir (`http://127.0.0.1:8000`).
3. Staf/pemilik yang memakai HP cukup menyambung ke **Wi-Fi yang sama**, lalu membuka alamat `http://<IP-WiFi>:8000` yang tampil di terminal (dan pilih **Tambahkan ke Layar Utama** agar menjadi ikon aplikasi).
4. Saat toko tutup, cukup tutup jendela terminal `DimPOS.exe` (tombol `X` atau `Ctrl+C`) — server PHP otomatis dimatikan dengan aman.

> **Build ulang dari source (opsional bagi developer):**
> - Rebuild launcher `DimPOS.exe`: `.\launcher\build.ps1` (membutuhkan MinGW-w64 `g++` & `windres`).
> - Rebuild installer standalone `Setup-DimPOS.exe`: `.\installer\build_installer.ps1` (membutuhkan Inno Setup 6 `ISCC.exe` & folder PHP 8.4 lokal).

### Opsi A — Instalasi Awal dengan SQLite (Paling Cepat / Default)
```bash
git clone https://github.com/apipippp/dimpos-laravel.git
cd dimpos-laravel/dimpos-laravel
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate:fresh --seed
php artisan serve
```
Buka browser di **`http://127.0.0.1:8000`**. Seeder otomatis mengisi 2 akun, pengaturan toko **Cemil.Land**, 3 kategori, dan 10 menu lengkap dengan foto produk asli (dimsum, gorengan, dan minuman kemasan botol takeaway).

### Opsi B — Menggunakan MySQL / MariaDB (Laragon / XAMPP)
1. Buat database kosong bernama `dimpos` melalui phpMyAdmin / HeidiSQL.
2. Ubah konfigurasi database di file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=dimpos
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan migrasi, seeder, dan server lokal:
   ```bash
   php artisan migrate:fresh --seed
   php artisan serve
   ```

### Akun Default Seeder
| Peran | Username | Password | Akses |
|---|---|---|---|
| **Admin (Pemilik)** | `admin` | `admin123` | Semua menu (Kasir, Log, Laporan, Menu & Kategori, Backup, Pengaturan) |
| **Kasir** | `kasir` | `kasir123` | Kasir, Log & Antrean, Laporan Harian |

> Segera ubah password bawaan melalui menu **Pengaturan → Pengguna Sistem** sebelum dipakai operasional toko.

---

## 7. Konfigurasi Printer Thermal 58 mm / 80 mm

1. **Browser Print (Default):** Setelah klik **Bayar & Print**, pilih printer thermal pada dialog cetak (set *Margins: None* dan ukuran 58/80 mm). Untuk cetak otomatis tanpa dialog di Google Chrome, jalankan Chrome dengan flag `--kiosk-printing`.
2. **Cetak Langsung ESC/POS (`mike42/escpos-php`):**
   - Masuk sebagai **Admin** → buka menu **Pengaturan → Printer Thermal ESC/POS**.
   - Pilih **ESC/POS Windows Shared Printer** lalu isi nama *share printer* Windows (misalnya `POS-58`), atau pilih **ESC/POS Network (IP:Port)** untuk printer LAN (misalnya `192.168.1.50:9100`).
   - Klik **Cetak ESC/POS** di halaman struk.

---

## 8. Pengujian Otomatis (QA)

Jalankan seluruh uji unit dan fitur dengan:
```bash
php artisan test --testdox
```
Cakupan pengujian meliputi:
- `ShippingCalculatorTest` — verifikasi batas gratis ongkir, pembulatan ke atas per km, tarif kustom, dan batas nilai negatif.
- `DimPosFlowTest` — verifikasi redirect guest, RBAC admin vs kasir, CRUD kategori/menu, penolakan tipe `dinein`, transaksi Takeaway + antrean `#001` + byte ESC/POS + PDF struk, Multi-Order 2 draft paralel + Delivery ongkir 4,3 km + QRIS + update status, serta Laporan Harian + Ekspor PDF A4 + Backup `.sql`.

---

## 9. Struktur Direktori Utama

```text
dimpos-laravel/                  # Root repositori GitHub
├── dimpos-laravel/              # Aplikasi web utama Laravel 13
│   ├── app/
│   │   ├── Http/Controllers/    # Auth, Pos, Order, Receipt, Report, Menu, Category, Backup, Setting
│   │   ├── Http/Middleware/     # EnsureRole (RBAC admin vs kasir)
│   │   ├── Models/              # User, Setting, Category, Menu, Order, OrderItem
│   │   ├── Services/            # OrderService, ReportService, ShippingCalculator, ThermalPrinterService, DatabaseBackupService
│   │   └── Support/             # Format helper (rupiah, label status/tipe/bayar)
│   ├── database/
│   │   ├── migrations/          # Migrasi bertahap Increment 1–3
│   │   └── seeders/             # DatabaseSeeder + 10 aset foto menu asli (termasuk minuman botol)
│   ├── public/
│   │   ├── css/dimpos.css       # Stylesheet 100% offline (desktop nol-scroll + mobile app UX)
│   │   ├── js/app-ui.js         # Global pop-up notifikasi/konfirmasi, mobile sheets & jam live
│   │   ├── js/pos.js            # Logika keranjang, toggle kartu, Multi-Order draft & kalkulasi bayar
│   │   ├── img/                 # Logo DimPOS & favicon
│   │   └── manifest.json        # Web App Manifest untuk shortcut full-screen di HP
│   ├── resources/views/         # Blade views (layouts, partials/popup, pos, orders, receipt, reports, menus, backup, settings)
│   ├── tests/                   # PHPUnit Unit & Feature tests (8 skenario, 75 assertion)
│   └── DimPOS.exe               # Executable launcher 1-klik Windows (ber-ikon Cemil.Land)
├── launcher/
│   ├── dimpos_launcher.cpp      # Source code C++20 Win32 launcher (auto PHP, LAN IP, Job Object, single-instance)
│   ├── dimpos.rc                # Windows resource script (embed ikon Cemil.Land & metadata versi)
│   ├── dimpos.ico               # Ikon multi-resolusi (16–256 px) dari public/img/logo.png
│   └── build.ps1                # Skrip build ulang dimpos-laravel/DimPOS.exe via windres + MinGW-w64 g++
├── installer/
│   ├── dimpos_setup.iss         # Skrip Inno Setup 6 (Setup-DimPOS.exe: custom dir, desktop icon, opsional auto-run)
│   ├── build_installer.ps1      # Skrip staging + bundle PHP 8.4 portable + seeding SQLite + compile installer
│   ├── php-portable.ini         # Konfigurasi php.ini portable siap pakai (SQLite, MySQL, GD, DomPDF, ESC/POS)
│   └── wizard_*.bmp             # Aset banner wizard installer bertema Cemil.Land
├── docs/screenshots/            # Tangkapan layar desktop & mobile untuk dokumentasi repositori
└── README.md
```

---

## 10. Tim Pengembang (Kelompok 2)

| Anggota | Peran | Tanggung Jawab Utama |
|---|---|---|
| **Nayla Zazki** | Project Manager | Kontrol 3 siklus SDLC Incremental, manajemen scope & rilis Git (`v1.0`–`v3.1`). |
| **Afif Nur R.** | System Analyst | Pemodelan 6 tabel relasional, alur Multi-Order draft & aturan ongkir jarak. |
| **M. Faizal** | Backend & Database | Arsitektur Laravel 13, migrasi/seeder, Service Layer, DomPDF & Backup `.sql`. |
| **Ardhis A. R.** | UI/UX & Hardware | Antarmuka Blade offline (desktop nol-scroll, mobile bottom-nav & pop-up) serta ESC/POS 58/80 mm. |
| **Zulfan** | Quality Assurance | Suite uji otomatis PHPUnit (`8 test / 75 assertion`) & audit responsivitas lintas layar. |
