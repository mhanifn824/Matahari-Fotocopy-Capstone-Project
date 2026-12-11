# Panduan Deployment Produksi ke Railway — Matahari Fotocopy

Panduan ini menjelaskan langkah deployment aplikasi Laravel **Matahari Fotocopy** ke **Railway** menggunakan **Dockerfile (`php:8.4-apache` + Node 22 multi-stage)** dan layanan **MySQL** terkelola.

---

## 1. Prasyarat

- Kode terbaru (termasuk `Dockerfile`, `.dockerignore`, `railway.json`, `docker/php-custom.ini`, dan `docker/start.sh`) sudah di-**commit** dan di-**push** ke repositori GitHub.
- Akun [Railway](https://railway.com/) yang sudah terhubung dengan akun GitHub Anda.
- Nilai `APP_KEY` produksi yang baru. Buat di terminal lokal dengan perintah:
  ```bash
  php artisan key:generate --show
  ```
  Simpan hasilnya (format `base64:...`) untuk dimasukkan ke Railway Variables.

---

## 2. Membuat Proyek, Menghubungkan GitHub, dan Menambahkan MySQL

1. Masuk ke dashboard Railway lalu klik **New Project**.
2. Pilih **Deploy from GitHub repo**, kemudian pilih repositori **fotocopy-matahari**.
   - Railway akan otomatis mendeteksi `railway.json` dan `Dockerfile` di root proyek.
3. Di dalam canvas proyek yang sama, klik **+ Create** (atau **+ New**) → pilih **Database** → pilih **Add MySQL**.
   - Pastikan nama service database adalah **`MySQL`** (nama bawaan Railway) agar referensi variabel `${{MySQL.*}}` di bawah langsung cocok.
4. Klik service aplikasi web Laravel → buka tab **Settings** → bagian **Networking** → klik **Generate Domain** untuk mendapatkan domain HTTPS publik (contoh: `https://fotocopy-matahari-production.up.railway.app`).

---

## 3. Konfigurasi Environment Variables

Buka service aplikasi web Laravel → masuk ke tab **Variables** → klik **Raw Editor** lalu tempel daftar variabel berikut (sesuaikan `APP_KEY` dan `APP_URL` dengan nilai milik Anda):

```env
APP_NAME="Matahari Fotocopy"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:GANTI_DENGAN_HASIL_KEY_GENERATE_SHOW
APP_URL=https://GANTI-DOMAIN-ANDA.up.railway.app
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}

SESSION_DRIVER=database
CACHE_STORE=database
FILESYSTEM_DISK=local
LOG_CHANNEL=stderr
```

### Catatan Penting Variabel

- **Jangan tambahkan variabel `PORT` secara manual** kecuali diperlukan; Railway otomatis menyuntikkan variabel `PORT` dan `docker/start.sh` menyesuaikan konfigurasi Apache secara dinamis.
- **Migrasi & Seeding Otomatis:** Saat container pertama kali menyala, `docker/start.sh` otomatis menjalankan `php artisan migrate --force` dan menjalankan `php artisan db:seed --force` **hanya jika tabel `users` masih kosong (`count === 0`)**. Pada redeploy berikutnya, data transaksi, stok, dan akun tidak akan ditimpa ulang.
- **HTTPS & CSRF:** `bootstrap/app.php` sudah mempercayai reverse proxy (`trustProxies(at: '*')`) dan `AppServiceProvider` memaksa skema HTTPS pada `APP_ENV=production` untuk mencegah galat `419 Page Expired` dan mixed-content.
- **Batas Unggah 20 MB:** `docker/php-custom.ini` sudah mengatur `upload_max_filesize = 25M` dan `post_max_size = 25M` agar fitur unggah PDF hingga 20 MB berjalan penuh.

Setelah menyimpan variabel, klik **Deploy** (atau biarkan Railway memicu redeploy otomatis).

---

## 4. Menambahkan Railway Volume (Opsional, Sangat Disarankan)

Secara bawaan, sistem berkas container bersifat *ephemeral* (berkas unggahan pelanggan akan hilang saat container di-redeploy). Agar dokumen PDF pelanggan tetap tersimpan permanen:

1. Di canvas proyek Railway, klik service aplikasi web Laravel.
2. Buka tab **Volumes** (atau klik kanan pada service → **Add Volume**).
3. Isi **Mount Path** dengan:
   ```text
   /var/www/html/storage/app/private
   ```
4. Simpan dan lakukan redeploy.

> **Catatan:** Script `docker/start.sh` otomatis membuat subdirektori `berkas_pelanggan` dan memperbaiki kepemilikan izin tulis ke `www-data:www-data` (`775`) setiap kali container menyala, sehingga volume yang baru dipasang langsung siap menerima unggahan berkas pelanggan.
> Jika Anda juga ingin mempertahankan perubahan foto stok (`public/images/stok`) atau konfigurasi hadiah lokal (`storage/app/loyalty_program_config.json`) lintas redeploy, pastikan perubahan tersebut di-backup atau dipertimbangkan dalam strategi penyimpanan persisten tambahan.

---

## 5. Checklist Verifikasi Pasca-Deploy

Setelah status deployment di Railway berubah menjadi **Active / Online**, lakukan pengujian berikut secara berurutan:

- [ ] **Healthcheck `/up`:** Buka `https://<domain-anda>.up.railway.app/up` di browser dan pastikan merespons **HTTP 200 OK** (halaman *Application up*).
- [ ] **Login Admin Uji:** Buka halaman login `/`, masuk menggunakan kredensial `admin@123` / `12345`, dan pastikan berhasil masuk ke Dashboard Admin tanpa galat `419 Page Expired`.
- [ ] **Login Pelanggan Uji:** Logout lalu masuk menggunakan `user@321` / `12345`, dan pastikan masuk ke Portal Pelanggan (`/customer/home`).
- [ ] **Uji Unggah PDF Valid:** Dari Portal Pelanggan, buat pesanan cetak baru dengan mengunggah berkas `.pdf` valid (termasuk file berukuran besar hingga batas 20 MB). Pastikan pesanan masuk ke panel **Antrean Mesin** admin dan berkas bisa diunduh kembali.
- [ ] **Uji Penolakan Berkas `.exe`:** Coba unggah berkas berformat terlarang (mis. `.exe` atau file rename `.exe` ke `.pdf`). Pastikan sistem menolak unggahan dengan pesan validasi yang sesuai.
- [ ] **Uji Transaksi Kasir Walk-in:** Login sebagai admin, buka menu **Kasir Walk-in**, lakukan transaksi checkout, lalu verifikasi transaksi tercatat di **Laporan Penjualan** dengan stempel waktu **WIB (`Asia/Jakarta`)**.
- [ ] **Uji Non-Destructive Redeploy (Opsional):** Trigger satu kali **Redeploy** dari dashboard Railway dan pastikan log startup menampilkan `Skipping db:seed` serta data transaksi/stok hasil pengujian tetap utuh.

