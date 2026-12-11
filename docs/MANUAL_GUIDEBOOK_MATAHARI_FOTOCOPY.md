<p align="center">
  <img src="../public/images/logo.png" alt="Logo Matahari Fotocopy" width="140" />
</p>

# BUKU PANDUAN PENGGUNAAN SISTEM (MANUAL GUIDEBOOK)
### Sistem Informasi Pemesanan, Antrean Online, Kasir Walk-in, Manajemen Stok & Member — Matahari Fotocopy Bintaro *(Versi MVP V1)*

- **Ditujukan kepada:** Pemilik & Operator Gerai Matahari Fotocopy (**Bapak Feri Anto**) — Jam Operasional **08.00–21.00 WIB**
- **Tujuan Dokumen:** Pegangan praktis sebelum pelaksanaan Uji Coba Pengguna (**UAT**) dan pengisian kuesioner kepuasan kemudahan sistem (**SUS**)
- **Disusun oleh:** Tim Capstone Project S1 Sistem Informasi Telkom University
  - Muhammad Hanif Naufal
  - Annisa Yasmina Zahra
  - Aulia Rahmatika
  - Ruth Chaterine Anatasya Lumbantobing

> **Tips Cetak PDF Rapi (A4):** Buka berkas [`MANUAL_GUIDEBOOK_MATAHARI_FOTOCOPY.html`](MANUAL_GUIDEBOOK_MATAHARI_FOTOCOPY.html) di Google Chrome / Microsoft Edge, lalu klik tombol **"Cetak / Simpan sebagai PDF"** (atau tekan `Ctrl + P` → *Save as PDF*).

---

## BAGIAN 1: PENGENALAN SISTEM & BATASAN OPERASIONAL *(PENTING DIBACA SEBELUM UJI COBA)*

### 1.1 Gambaran Singkat Sistem
Website **Matahari Fotocopy** adalah sistem mandiri milik gerai sendiri **tanpa potongan komisi aplikasi pihak ketiga**. Sistem memisahkan dua jalur akses:
1. **Portal Admin / Kasir:** Ruang kerja pemilik dan operator untuk menerima berkas pesanan online, mencatat transaksi langsung (walk-in), memantau stok, mengelola member & hadiah, serta melihat rekap omzet.
2. **Portal Pelanggan:** Ruang belanja pembeli untuk mencari jasa cetak/ATK, mengunggah berkas dokumen, belanja ATK lewat keranjang, memantau progres cetak, dan melihat saldo poin.

### 1.2 Batasan Operasional: Otomatis di Sistem vs. Tetap Manual di Toko

| Dikerjakan Otomatis oleh Sistem (MVP V1) | Tetap Dilakukan Manual oleh Pemilik / Kasir |
| :--- | :--- |
| Menerima unggahan berkas pelanggan secara online. | **Mengoperasikan mesin fotokopi/printer** setelah mengunduh berkas pelanggan. |
| Menolak otomatis berkas berukuran **> 20 MB** atau format terlarang (hanya terima PDF, DOC, DOCX, JPG, PNG). | **Memverifikasi pembayaran masuk** (cek mutasi QRIS/transfer atau terima uang tunai di loket). |
| Menghitung jumlah halaman **PDF** dan estimasi biaya cetak otomatis. | **Memesan ulang bahan ke pemasok** (misal grosir Ciputat / CV Sinar Abadi) lewat WhatsApp menggunakan tombol pintas di sistem. |
| Memberikan nomor nota dan nomor tiket antrean otomatis. | **Penyerahan barang langsung di loket gerai** (Versi V1 berfokus pada ambil di toko; belum menyediakan fitur antar/kurir otomatis internal). |
| Mencatat transaksi walk-in, memotong stok otomatis, & mengunci barang ATK yang stoknya habis (`0`). | **Pengecekan fisik rak (stok opname)** jika ada kertas rusak atau selisih fisik. |
| Menampilkan peringatan merah saat stok menipis, menghitung poin member, menghapus berkas selesai demi privasi, serta merekap omzet otomatis. | Menyerahkan hadiah fisik kepada member setelah verifikasi klaim di layar kasir. |

### 1.3 Informasi Akses & Akun Uji Coba (UAT)

| Peran Akses | Tab Login yang Dipilih | Email | Kata Sandi | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Admin / Kasir** | **Login Admin / Kasir** | `admin@123` | `12345` | Akun Admin Matahari (Uji) — Shift Pagi-Sore |
| **Pelanggan Uji** | **Login User / Pelanggan** | `user@321` | `12345` | Akun Pelanggan Setia (Uji) — Saldo 250 Poin |

---

## BAGIAN 2: PANDUAN MASUK & KELUAR SISTEM (LOGIN MULTI-PERAN)

### Cara Masuk (Login)
1. Buka alamat website **Matahari Fotocopy** di browser.
2. Pada bagian **Pilih Jalur Masuk**, pilih tab yang sesuai:
   - **Login Admin / Kasir** untuk pemilik/kasir.
   - **Login User / Pelanggan** untuk simulasi pembeli.
3. Masukkan **Email** dan **Kata Sandi** sesuai tabel di Bagian 1.3.
4. Klik **ikon mata** di ujung kanan kotak kata sandi bila ingin mengecek ketikan sandi.
5. Klik **Masuk ke Dashboard Admin** (atau **Masuk ke Akun Pelanggan**).

> **Catatan Keamanan:** Akun pelanggan tidak dapat masuk melalui tab Admin, dan akun Admin tidak dapat masuk melalui tab Pelanggan. Di tab Pelanggan tersedia tombol **Daftar Akun Pelanggan Baru** (otomatis mendapat bonus 50 Poin), sedangkan akun staf/kasir dikelola oleh pemilik.

### Cara Keluar Aman (Logout)
- **Di Portal Admin / Kasir:** Klik tombol **Keluar Sistem** di pojok kiri bawah menu samping (sidebar).
- **Di Portal Pelanggan:** Klik ikon tombol keluar (pintu dengan panah) di pojok kanan atas layar.

---

## BAGIAN 3: PANDUAN LENGKAP PORTAL ADMIN / KASIR

Panel sebelah kiri menampilkan **6 Menu Utama**: **Dashboard**, **Pembelian Online**, **Kasir Walk-in**, **Manajemen Stok**, **Data Member**, dan **Laporan Omzet**.

### 3.1 Menu 1 — Dashboard & Lonceng Notifikasi Terpusat
1. **Spanduk Status Stok:** Muncul warna merah (**Peringatan Stok Kritis!** + tombol **Buka Menu Stok**) jika ada bahan menipis, atau warna hijau (**Status Inventaris Gerai Optimal**) jika semua aman.
2. **4 Kartu Ringkasan:** Pantau **Pesanan Hari Ini**, **Pendapatan Shift** (progres terhadap target Rp 1.500.000), **Antrean Aktif** (Walk-In vs Online + estimasi tunggu), dan **Bahan Kritis**.
3. **Grafik & Komposisi:** Lihat grafik **Tren Omzet 7 Hari Terakhir**, diagram **Metode Pembayaran** (*QRIS Dinamis, Tunai Kasir, Transfer / EDC*), serta **Konsumsi Bahan Hari Ini** (*Kertas HVS A4* & *Jilid Spiral/Mika*).
4. **Tabel Antrean Berjalan di Gerai:** Pantau antrean prioritas teratas atau klik **Kelola Semua Antrean →**.
5. **Lonceng Notifikasi Terpusat (🔔) di Pojok Kanan Atas:** Menampilkan pemberitahuan **Pesanan Online Masuk**, **Peringatan Stok Menipis**, dan **Member Baru Bergabung** secara otomatis. Klik salah satu item untuk langsung membuka menunya, atau klik **Tandai Semua Dibaca**.

### 3.2 Menu 2 — Pembelian Online (Antrean Printing & Retail ATK)
Halaman ini dilengkapi pencarian cepat dan dipisah menjadi **2 Tab Utama**:

#### A. Tab `1. Pembelian Khusus Printing (Antrean Workshop)`
- Tersedia filter 5 tahap status: **Order Masuk → Diterima → Sedang Diproses → Siap Diambil → Selesai**.
- Di kanan atas tersedia tombol ganti tampilan **Tampilan Tabel** vs **Papan Kanban** serta tombol **Cetak**.
- **Alur Operator:**
  1. Pesanan baru muncul di **Order Masuk** → klik **✓ Terima**.
  2. Klik **⬇ Unduh** untuk mengambil berkas asli pelanggan dan mencetaknya manual di mesin, lalu klik **⚙️ Proses**.
  3. Setelah selesai dicetak/dijilid, klik **📦 Siap Diambil**.
  4. Saat pelanggan mengambil hasil cetak, klik **✓ Selesai** (atau **Serahkan ke Pelanggan ✓** di Papan Kanban).
  5. **Otomatis:** Saat ditandai selesai, stok kertas terpotong otomatis dan **berkas dokumen pelanggan langsung dihapus otomatis** demi menjaga privasi.

#### B. Tab `2. Pembelian Khusus ATK (Alat Tulis Kantor)`
1. Klik tab **2. Pembelian Khusus ATK (Alat Tulis Kantor)**.
2. Cek rincian barang di kolom **Daftar Item ATK & Catatan** dan status pembayaran (*Lunas* atau *Bayar di Kasir (Tunai)*).
3. Saat pelanggan mengambil barang ATK di loket (dan membayar jika tunai), klik tombol hijau **✓ Barang Sudah Diambil** lalu konfirmasi → status menjadi **✓ Transaksi Selesai**.

### 3.3 Menu 3 — Kasir Walk-in (Transaksi Langsung di Toko)
1. **Pilih Produk/Layanan:** Saring lewat tombol kategori (*Semua Item, Fotokopi & Print, Alat Tulis & Map, Jilid & Finishing, Jasa & Lainnya*) atau kolom **Cari barang atau layanan ATK...**, lalu klik kartu item untuk memasukkannya ke nota sebelah kanan.
2. **Atur Jumlah:** Klik **`-`** / **`+`** atau **ketik langsung jumlahnya** pada kolom angka di nota (hapus item dengan ikon tempat sampah).
3. **Data Pelanggan & Diskon Member (Opsional):** Klik **Ganti** pada kartu pelanggan, masukkan Nama/WA, dan pilih status member (otomatis menghitung potongan diskon bila berlaku), lalu klik **Terapkan ke Nota Ini**.
4. **Pilih Metode Bayar:** Pilih **QRIS**, **Tunai**, atau **Transfer**.
5. **Selesaikan Transaksi:** Klik **Selesaikan Transaksi (Enter)** → periksa pratinjau struk → klik **Submit Transaksi (Enter)** → klik **OK / Transaksi Baru (Enter)**. Transaksi langsung masuk tabel *Transaksi Walk-In Kasir Hari Ini*, menambah omzet, dan memotong stok otomatis.

> **Catatan MVP V1:** Agar pelayanan loket cepat, seluruh transaksi di halaman **Kasir Walk-in** langsung tercatat selesai ke omzet & memotong stok tanpa perlu langkah tambahan kirim ke antrean workshop; sedangkan pesanan cetak online otomatis masuk dan dipantau di menu **Pembelian Online**.

### 3.4 Menu 4 — Manajemen Stok (Inventaris Bahan & Stok Gerai)
- **3 Status Stok:** **Aman** (hijau), **Menipis** (kuning/amber), dan **Kritis / Habis** (merah — memunculkan spanduk merah *Peringatan Stok Kritis!*).
- **Hubungi Pemasok:** Klik **Pesan ke Supplier** pada spanduk peringatan untuk membuka pesan WhatsApp siap kirim ke pemasok secara manual.
- **Catat Stok Masuk Resmi:** Klik **+ Catat Bahan Masuk**, isi Nomor Surat Jalan, pilih item, isi jumlah masuk & nama supplier, lalu klik **Simpan Penerimaan Bahan Masuk**.
- **Tambah Stok Cepat:** Klik **+ Stok** pada baris barang di tabel lalu ketik jumlah masuk.
- **Tambah Item Baru:** Klik **+ Tambah Item Baru**, isi detail barang & unggah foto produk (otomatis tampil di Katalog ATK pelanggan), lalu klik **Daftarkan Item ke Inventaris**.
- **Riwayat Belanja:** Klik **⏱️ Riwayat Mutasi Bahan** untuk melihat kartu *Riwayat Bahan Masuk Terbaru*.

### 3.5 Menu 5 — Data Member & Program Hadiah Kunjungan
- **Aturan Poin:** Setiap transaksi tercatat 1 kunjungan + poin bertingkat (*≤ Rp 10.000 = 1 Poin; > Rp 10.000 = 2 Poin; > Rp 20.000 = 3 Poin, dst.*).
- **4 Tingkatan Hadiah:**
  1. **Tier 1 • Pemula (3x Kunjungan):** Gratis Jilid Lakban Mika / 1 Map Folio Bening.
  2. **Tier 2 • Reguler (5x Kunjungan):** Gratis 5 Halaman Warna / Diskon 15% Poster/Stiker.
  3. **Tier 3 • Emas (10x Kunjungan — Favorit):** Voucher Rp 25.000 + Pulpen / Gratis Hardcover Skripsi 1 Eks.
  4. **Tier VIP • Matahari Club (20x Kunjungan):** Flashdisk Sandisk 32GB / Saldo Nota Tunai Rp 50.000.
- **Langkah Kasir:**
  1. Daftarkan member lewat **+ Daftarkan Member Baru** (bonus 50 poin awal).
  2. Cari member lewat kotak pencarian tabel (tekan `Enter`) atau kotak kanan **Scan Member Card / QR WA** lalu klik **Cek**.
  3. Buka tab **Siap Klaim**, klik **Klaim Hadiah** / **Klaim VIP**, lalu klik **Konfirmasi Serahkan Hadiah ke Pelanggan**. Riwayat langsung muncul di **Log Klaim Hadiah Hari Ini**.
  4. Ubah masa berlaku poin lewat tombol **Atur Program Hadiah** → **Simpan Konfigurasi**.

### 3.6 Menu 6 — Laporan Omzet & Transaksi Terakhir Gerai
1. Gunakan filter cepat (**Semua Transaksi**, **Hari Ini**, **7 Hari Terakhir**) atau pilih tanggal kustom lalu klik **Terapkan**.
2. Pantau grafik batang **Tren Pendapatan 7 Hari**, kartu **TOTAL PESANAN**, dan **TOTAL NOTA PESANAN**.
3. Unduh laporan lewat tombol **Ekspor Laporan Excel (.xlsx)** (format tabel yang langsung terbuka di Excel) atau **Unduh Rekap PDF** (cetak / simpan PDF via browser).
4. Klik **Lihat Semua →** pada tabel *Transaksi Terakhir Gerai* untuk membuka halaman daftar lengkap, mencari nota tertentu, memfilter **Kasir Walk-In** vs **Pembelian Online**, dan mengunduh via **Ekspor Data (.csv)**.

---

## BAGIAN 4: GAMBARAN SINGKAT PORTAL PELANGGAN

1. **Navigasi & Search Bar:** Menu atas terdiri dari *Home, Digital Printing, Katalog ATK, Promo & Paket, Pesanan Saya*. Pelanggan dapat mencari layanan cetak maupun ATK langsung melalui kolom pencarian.
2. **Pesan Cetak Online (*Kirim Berkas & Buat Pesanan*):**
   - Unggah dokumen format **PDF, DOC, DOCX, JPG, atau PNG** maksimal **20 MB**.
   - Berkas terlarang (seperti `.exe`) atau ukuran `> 20 MB` langsung ditolak dengan **kotak peringatan merah**.
   - Jumlah halaman **PDF** terhitung otomatis dan menampilkan rumus estimasi harga transparan (`Halaman × Tarif × Rangkap`).
3. **Belanja ATK via Keranjang (*Keranjang Belanja ATK*):**
   - Barang dengan stok `0` otomatis terkunci berlabel **"Stok Habis"**.
   - Barang tersedia dapat dimasukkan lewat **+ Keranjang** / **Beli**, lalu checkout dengan pilihan bayar **QRIS**, **Transfer**, atau **Bayar di Kasir** (tunai saat ambil di loket).
4. **Lacak Pesanan (*Pesanan Saya*):** Menampilkan nomor nota, nomor tiket antrean, garis progres 3 tahap (**Diterima → Diproses → Selesai**), tombol **Perbarui Status**, dan tombol **Tanya Kasir WA**.
5. **Cek Saldo Poin:** Klik lencana **⭐ X Poin** di pojok kanan atas untuk melihat saldo poin loyalitas aktif.

---

## BAGIAN 5: PANDUAN SKENARIO UJI COBA MANDIRI (CHECKLIST UAT 10 MENIT)

Lakukan 8 langkah uji coba berikut sebelum mengisi kuesioner **SUS**:

| No | Cek | Skenario Uji Coba | Ringkasan Langkah | Catatan Masukan |
| :-: | :-: | :--- | :--- | :--- |
| 1 | `[ ]` | **Dashboard & Notifikasi Admin** | Login tab **Login Admin / Kasir** (`admin@123` / `12345`), cek 4 kartu ringkasan dan klik **Lonceng Notifikasi (🔔)**. | |
| 2 | `[ ]` | **Simulasi Pelanggan (Cetak & ATK)** | Login tab **Login User / Pelanggan** (`user@321` / `12345`), coba *Search Bar*, unggah 1 PDF valid (cek halaman & harga otomatis), dan checkout 1 item ATK via *Keranjang ATK*. | |
| 3 | `[ ]` | **Proses Pembelian Online (Admin)** | Kembali login Admin → **Pembelian Online**: proses pesanan cetak (**Terima → Unduh → Proses → Siap Diambil → Selesai**) dan konfirmasi pesanan ATK dengan **Barang Sudah Diambil**. | |
| 4 | `[ ]` | **Transaksi Kasir Walk-in** | Buka **Kasir Walk-in**, pilih item, atur jumlah & metode bayar, lalu **Selesaikan Transaksi (Enter) → Submit** dan cek nota tersimpan di tabel. | |
| 5 | `[ ]` | **Manajemen Stok** | Buka **Manajemen Stok**, cek status/peringatan stok kritis dan coba tambah stok masuk (**+ Catat Bahan Masuk** atau **+ Stok**). | |
| 6 | `[ ]` | **Data Member** | Buka **Data Member**, cari member uji, dan tinjau tab **Siap Klaim** serta program hadiah kunjungan. | |
| 7 | `[ ]` | **Laporan Omzet** | Buka **Laporan Omzet**, pastikan transaksi uji masuk ke rekap, lalu coba klik tombol ekspor Excel / unduh rekap PDF. | |
| 8 | `[ ]` | **Pengisian Kuesioner SUS** | Isi 10 pertanyaan kuesioner **SUS** secara jujur sesuai pengalaman setelah mencoba langkah 1–7. | |

---

## BAGIAN 6: FAQ SINGKAT & BANTUAN KENDALA (TROUBLESHOOTING)

1. **Bagaimana jika internet toko lambat atau putus sesaat?**
   Data yang sudah tersimpan tetap aman. Saat internet pulih, tekan `F5` (Refresh). Selama offline, kasir dapat mencatat nota sementara lalu menginputnya di menu **Kasir Walk-in** setelah koneksi normal.
2. **Bagaimana jika pelanggan gagal mengunggah berkas (format salah, rusak, atau >20 MB)?**
   Sistem membatasi ukuran maksimal **20 MB** dan hanya menerima **PDF, DOC, DOCX, JPG, PNG** demi keamanan dari virus. Minta pelanggan menyimpan berkas sebagai PDF atau memperkecil ukuran gambar; untuk file desain sangat besar dapat dikirim langsung lewat WhatsApp gerai atau flashdisk di loket.
3. **Bagaimana jika stok di layar web berbeda dengan fisik rak toko?**
   Buka menu **Manajemen Stok** untuk menambah stok masuk (**+ Catat Bahan Masuk** / **+ Stok**) dan lakukan pengecekan fisik berkala (*stok opname*) agar stok web selalu akurat.
4. **Bagaimana jika kasir lupa klik "Barang Sudah Diambil" (ATK) atau "Selesai" (Cetak)?**
   Buka menu **Pembelian Online**, cari nomor nota atau nama pelanggan di kotak pencarian atas, lalu klik **✓ Barang Sudah Diambil** (Tab ATK) atau lanjutkan hingga **✓ Selesai** (Tab Printing).
5. **Ke mana menghubungi jika butuh pendampingan atau menemukan kendala?**
   Hubungi **Tim Pendamping Capstone Project S1 Sistem Informasi Telkom University** melalui grup WhatsApp koordinasi Matahari Fotocopy (sertakan foto layar/screenshot kendala bila ada).
