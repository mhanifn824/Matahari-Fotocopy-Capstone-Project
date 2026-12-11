# Sistem Informasi Pemesanan & Kasir UMKM Matahari Fotocopy

**Capstone Project Kelompok 28 — S1 Sistem Informasi, Telkom University Jakarta**

Aplikasi web terintegrasi untuk mendigitalisasi operasional harian **Matahari Fotocopy (Bintaro Sektor 7)**, mencakup pemesanan cetak dokumen online dengan deteksi jumlah halaman PDF otomatis, keranjang belanja Alat Tulis Kantor (ATK), kasir POS *walk-in*, manajemen antrean mesin cetak, pengelolaan stok bahan baku & barang toko, program loyalitas member, serta laporan pendapatan harian/bulanan.

---

## Anggota Kelompok 28

| No. | Nama Anggota | Program Studi |
| :-: | :--- | :--- |
| 1 | **Muhammad Hanif Naufal** | S1 Sistem Informasi — Telkom University Jakarta |
| 2 | **Annisa Yasmina Zahra** | S1 Sistem Informasi — Telkom University Jakarta |
| 3 | **Aulia Rahmatika** | S1 Sistem Informasi — Telkom University Jakarta |
| 4 | **Ruth Chaterine Anatasya Lumbantobing** | S1 Sistem Informasi — Telkom University Jakarta |

---

## Teknologi (*Tech Stack*)

- **Backend Framework:** Laravel 13 (PHP 8.3+ / 8.4)
- **Database:** MySQL (Produksi & Sandbox) / SQLite In-Memory (Automated Testing)
- **Frontend Styling:** Tailwind CSS & Vanilla JavaScript (Blade Templates)
- **Deployment & Container:** Docker & Railway Cloud

---

## Akses Lingkungan Sandbox (Evaluasi Dosen)

Untuk keperluan peninjauan dan pengujian fitur secara menyeluruh, silakan gunakan lingkungan **Sandbox** berikut:

- **URL Aplikasi:** https://matahari-fotocopy-capstone-project-production.up.railway.app
- **Akun Uji Admin / Kasir:** `admin@123` / `12345` *(pilih tab **Login Admin / Kasir**)*
- **Akun Uji Pelanggan:** `user@321` / `12345` *(pilih tab **Login User / Pelanggan**)*

> **Catatan Pemisahan Lingkungan:** Lingkungan **Sandbox** ini dikhususkan untuk uji coba bebas dan evaluasi akademik tanpa memengaruhi data riil. Lingkungan **Production** dipisahkan tersendiri khusus untuk operasional harian mitra Matahari Fotocopy.

---

## Ringkasan Fitur Utama (MVP V1)

1. **Autentikasi & Pemisahan Peran (*Role Separation*):** Jalur masuk terpisah untuk Pelanggan/Member dan Admin/Kasir, serta registrasi akun pelanggan baru dengan bonus sambutan 50 poin loyalitas.
2. **Portal Pelanggan Online:**
   - Unggah dokumen cetak (`PDF`, `DOC`, `DOCX`, `JPG`, `PNG` maks. 20 MB) dengan deteksi otomatis jumlah halaman PDF dan kalkulasi estimasi biaya instan.
   - Katalog ATK terintegrasi stok fisik toko secara *real-time* lengkap dengan Keranjang Belanja ATK.
   - Pelacakan status antrean pesanan langsung (*Diterima → Diproses → Siap Diambil / Selesai*).
3. **Dashboard Operasional & Pembelian Online (Admin/Kasir):**
   - Ringkasan KPI pesanan harian, pendapatan shift, antrean aktif, dan peringatan stok kritis.
   - Pengelolaan antrean cetak (tampilan tabel & papan kanban), unduh berkas pelanggan, serta penghapusan berkas otomatis pasca-serah terima (kepatuhan privasi UU PDP).
   - Tab serah terima pembelian ATK online di loket kasir.
4. **Kasir POS Walk-in:** Transaksi cepat tatap muka untuk fotokopi, cetak, jilid, dan ATK dengan sinkronisasi otomatis ke stok barang dan laporan pendapatan.
5. **Stok Bahan & Barang Toko:** Pencatatan bahan masuk dari pemasok, tambah item baru, penambahan stok cepat, pengaturan batas minimum stok, serta pemotongan stok otomatis saat pesanan selesai.
6. **Data Member & Program Hadiah Kunjungan:** Pemantauan progres kunjungan, saldo poin, tingkatan *loyalty tier* (`Pemula`, `Reguler`, `Emas`, `VIP Platinum`), klaim hadiah di loket, pemindaian ID member, dan ekspor data member ke CSV.
7. **Laporan Pendapatan & Penjualan Toko:** Filter rentang tanggal, grafik tren pendapatan 7 hari, daftar transaksi lengkap dengan pencarian, serta ekspor laporan ke CSV dan rekap cetak PDF.

---

## Cara Menjalankan Secara Lokal

### Prasyarat
- PHP `>= 8.3` beserta ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo`
- Composer `>= 2.x`
- Node.js `>= 20.x` & NPM
- MySQL / MariaDB (atau SQLite untuk pengembangan cepat)

### Langkah Instalasi

```bash
# 1. Clone repositori
git clone <url-repositori>
cd fotocopy-matahari

# 2. Instal dependensi PHP & frontend
composer install
npm install

# 3. Salin file konfigurasi environment dan buat app key
cp .env.example .env
php artisan key:generate

# 4. Sesuaikan kredensial database pada file .env, lalu jalankan migrasi & seeder
php artisan migrate --seed

# 5. Jalankan server lokal
php artisan serve
```

Aplikasi dapat diakses di `http://127.0.0.1:8000`.

### Menjalankan Pengujian Otomatis (*Automated Tests*)

Seluruh *unit & feature test* dijalankan menggunakan PHPUnit dengan basis data SQLite in-memory:

```bash
php artisan test
```
