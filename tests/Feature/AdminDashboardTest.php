<?php

namespace Tests\Feature;

use App\Models\AntreanMesin;
use App\Models\BerkasDokumen;
use App\Models\DetailPesanan;
use App\Models\InventarisStok;
use App\Models\LaporanOmzet;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\ProdukLayanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected ProdukLayanan $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Feri Anto (Admin)',
            'email' => 'admin@123',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '081234567890',
            'role' => 'admin',
        ]);

        $this->customer = User::create([
            'nama' => 'Bagas Wicaksono',
            'email' => 'user@321',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '081234567899',
            'role' => 'user',
        ]);

        Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'saldo_poin' => 250,
        ]);

        $this->product = ProdukLayanan::create([
            'nama_item' => 'Cetak A4 Hitam Putih',
            'kategori' => 'Jasa Cetak',
            'harga_dasar' => 300,
            'status_aktif' => true,
        ]);

        InventarisStok::create([
            'nama_bahan' => 'Kertas HVS A4 70gr',
            'jumlah_stok' => 50,
            'batas_minimum' => 5,
            'satuan' => 'Rim',
        ]);
    }

    public function test_admin_dashboard_renders_in_empty_state_initially(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard Operasional Toko');
        $response->assertSee('PESANAN HARI INI');
        $response->assertSee('PENDAPATAN SHIFT');
        $response->assertSee('ANTREAN AKTIF');
        $response->assertSee('BAHAN KRITIS');
        $response->assertSee('Tren Pendapatan 7 Hari Terakhir');
        $response->assertSee('Metode Pembayaran');
        $response->assertSee('KONSUMSI BAHAN HARI INI');
        $response->assertSee('Antrean Berjalan di Toko');
        $response->assertSee('Belum Ada Antrean Pesanan Berjalan');
        $response->assertSee('0 Antrean Berjalan');
    }

    public function test_live_data_api_returns_json_structure(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.dashboard.live-data'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'timestamp',
            'stats' => [
                'pesanan_hari_ini',
                'pesanan_selesai',
                'pesanan_proses',
                'pendapatan_shift',
                'target_shift',
                'persentase_pendapatan',
                'antrean_aktif',
                'est_tunggu',
                'bahan_kritis_count',
                'pembayaran' => ['qris', 'tunai', 'transfer', 'qris_percent'],
                'konsumsi' => ['kertas_hvs_rim', 'jilid_buku'],
                'tren_7_hari',
            ],
            'activeQueues',
        ]);
    }

    public function test_cashier_can_create_walk_in_order(): void
    {
        $payload = [
            'nama_pemesan' => 'Bagas Wicaksono',
            'tipe_pelanggan' => '⭐ Member Gold',
            'judul_dokumen' => 'Skripsi Bab 1-5 Final',
            'spesifikasi' => 'A4 80g • B/W Bolak-balik • Jilid Softcover',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 150,
            'total_harga' => 85000,
            'metode_pembayaran' => 'qris',
            'status_antrean' => 'cetak',
            'estimasi_waktu' => 15,
        ];

        $response = $this->actingAs($this->admin)->postJson(route('admin.dashboard.walk-in'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $this->assertDatabaseHas('pesanan', [
            'nama_pemesan' => 'Bagas Wicaksono',
            'total_harga' => 85000,
            'metode_pembayaran' => 'qris',
        ]);

        $this->assertDatabaseHas('antrean_mesin', [
            'status_antrean' => 'cetak',
        ]);
    }

    public function test_cashier_can_update_queue_status(): void
    {
        $pesanan = Pesanan::create([
            'nama_pemesan' => 'Bagas Wicaksono',
            'judul_dokumen' => 'Skripsi Bab 1-5',
            'spesifikasi' => 'A4 80g',
            'jenis_pesanan' => 'walk-in',
            'total_harga' => 50000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'qris',
            'waktu_pesan' => now(),
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 1,
            'status_antrean' => 'cetak',
            'estimasi_waktu' => 15,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.dashboard.queue.status', $antrean), [
            'status' => 'selesai',
        ]);

        $response->assertStatus(200);
        $this->assertSame('selesai', $antrean->fresh()->status_antrean);
        $this->assertSame('selesai', $pesanan->fresh()->status_pesanan);
    }

    public function test_customer_order_creates_queue_visible_to_admin(): void
    {
        Storage::fake('local');

        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Modul Praktikum Kimia',
            'spesifikasi' => 'A4 70g • Full Color',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 50,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('pesanan', [
            'judul_dokumen' => 'Modul Praktikum Kimia',
            'jenis_pesanan' => 'online',
        ]);

        // Check admin live data sees the newly created order
        $adminResponse = $this->actingAs($this->admin)->getJson(route('admin.dashboard.live-data'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertJsonFragment([
            'judul_dokumen' => 'Modul Praktikum Kimia',
        ]);
    }

    public function test_demo_seed_and_clear_cycle(): void
    {
        // Seed demo
        $seedResponse = $this->actingAs($this->admin)->post(route('admin.dashboard.seed-demo'));
        $seedResponse->assertRedirect();

        $this->assertGreaterThan(0, Pesanan::count());
        $this->assertGreaterThan(0, AntreanMesin::count());

        // Clear demo
        $clearResponse = $this->actingAs($this->admin)->post(route('admin.dashboard.clear-demo'));
        $clearResponse->assertRedirect();

        $this->assertSame(0, Pesanan::count());
        $this->assertSame(0, AntreanMesin::count());
    }

    public function test_antrean_mesin_page_renders_in_empty_state_initially(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.antrean.index'));

        $response->assertStatus(200);
        $response->assertSee('Manajemen Antrean Online', false);
        $response->assertSee('Belum Ada Antrean Online Berjalan');
    }

    public function test_antrean_live_data_returns_workshop_metrics(): void
    {
        $response = $this->actingAs($this->admin)->getJson(route('admin.antrean.live-data'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'timestamp',
            'workshopData' => [
                'total',
                'diterima',
                'proses',
                'siap',
                'machines' => ['konica', 'ricoh', 'canon'],
            ],
            'queues',
        ]);
    }

    public function test_action_updates_antrean_alur_status(): void
    {
        $pesanan = Pesanan::create([
            'nama_pemesan' => 'Kevin Sanjaya',
            'judul_dokumen' => 'Diktat Kuliah',
            'spesifikasi' => 'A4 B/W',
            'jenis_pesanan' => 'walk-in',
            'total_harga' => 45000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'qris',
            'waktu_pesan' => now(),
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 5,
            'status_antrean' => 'menunggu',
            'estimasi_waktu' => 30,
            'status_alur' => 'Diterima',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), [
            'action' => 'proses_cetak',
        ]);

        $response->assertStatus(200);
        $this->assertSame('Sedang Cetak', $antrean->fresh()->status_alur);
        $this->assertSame('cetak', $antrean->fresh()->status_antrean);
    }

    public function test_customer_order_parses_pdf_pages_and_recalculates_total_harga(): void
    {
        Storage::fake('local');

        $pdfContent = "%PDF-1.4\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R 4 0 R 5 0 R 6 0 R] /Count 4 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R >> endobj\n"
            ."4 0 obj << /Type /Page /Parent 2 0 R >> endobj\n"
            ."5 0 obj << /Type /Page /Parent 2 0 R >> endobj\n"
            ."6 0 obj << /Type /Page /Parent 2 0 R >> endobj\n"
            .'%%EOF';

        $pdfFile = UploadedFile::fake()->createWithContent('skripsi_4_halaman.pdf', $pdfContent);

        // 4 halaman * Rp 300 * 10 rangkap = Rp 12.000
        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Skripsi 4 Halaman',
            'spesifikasi' => 'A4 70g • Hitam Putih',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 10,
            'metode_pembayaran' => 'qris',
            'berkas' => $pdfFile,
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('berkas_dokumen', [
            'nama_file' => 'skripsi_4_halaman.pdf',
            'jumlah_halaman' => 4,
        ]);

        $this->assertDatabaseHas('pesanan', [
            'judul_dokumen' => 'Skripsi 4 Halaman',
            'volume_halaman' => 4,
            'total_harga' => 12000,
        ]);

        // Rp 12.000 (> 10k) => 2 loyalty points added to initial 250 = 252
        $this->assertSame(252, $this->customer->pelanggan->fresh()->saldo_poin);
        $this->assertDatabaseHas('program_loyalitas', [
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'jumlah_poin_masuk' => 2,
        ]);
    }

    public function test_completing_queue_deducts_inventory_stock_and_awards_loyalty_points(): void
    {
        $pelanggan = $this->customer->pelanggan;

        $pesanan = Pesanan::create([
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_pemesan' => $this->customer->nama,
            'judul_dokumen' => 'Modul Pelatihan Besar',
            'spesifikasi' => 'Kertas HVS A4 70gr • B/W',
            'jenis_pesanan' => 'online',
            'volume_halaman' => 250,
            'total_harga' => 35000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'qris',
            'waktu_pesan' => now(),
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 4, // 250 * 4 = 1000 lembar = 2 Rim
            'sub_total' => 35000,
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 9,
            'status_antrean' => 'cetak',
            'estimasi_waktu' => 20,
            'status_alur' => 'Sedang Cetak',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), [
            'action' => 'selesai',
        ]);

        $response->assertStatus(200);

        $stokA4 = InventarisStok::where('nama_bahan', 'Kertas HVS A4 70gr')->first();
        $this->assertSame(48, $stokA4->jumlah_stok); // 50 Rim - 2 Rim = 48 Rim

        // Rp 35.000 (> 30k) => 4 loyalty points added to initial 250 = 254
        $this->assertSame(254, $pelanggan->fresh()->saldo_poin);
        $this->assertDatabaseHas('program_loyalitas', [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'jumlah_poin_masuk' => 4,
        ]);
    }

    public function test_admin_can_download_customer_uploaded_berkas_dokumen(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent('dokumen_cetak.pdf', '%PDF-1.4 dummy content');
        $storedPath = $file->store('berkas_pelanggan', 'local');

        $berkas = BerkasDokumen::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_file' => 'dokumen_cetak.pdf',
            'file_path' => $storedPath,
            'ukuran_file' => 22,
            'jumlah_halaman' => 1,
            'status_validasi' => 'valid (300 DPI)',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.berkas.download', $berkas->berkas_id));

        $response->assertStatus(200);
        $response->assertDownload('dokumen_cetak.pdf');
    }

    public function test_handover_serahkan_action_auto_purges_uploaded_berkas_for_uu_pdp_compliance(): void
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent('rahasia_skripsi.pdf', '%PDF-1.4 confidential content');
        $storedPath = $file->store('berkas_pelanggan', 'local');

        $berkas = BerkasDokumen::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_file' => 'rahasia_skripsi.pdf',
            'file_path' => $storedPath,
            'ukuran_file' => 28,
            'jumlah_halaman' => 1,
            'status_validasi' => 'valid (300 DPI)',
        ]);

        $pesanan = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_pemesan' => $this->customer->nama,
            'judul_dokumen' => 'Skripsi Rahasia',
            'spesifikasi' => 'A4 70g',
            'jenis_pesanan' => 'online',
            'volume_halaman' => 1,
            'total_harga' => 3000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'qris',
            'waktu_pesan' => now(),
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'produk_id' => $this->product->produk_id,
            'berkas_id' => $berkas->berkas_id,
            'kuantitas' => 10,
            'sub_total' => 3000,
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 11,
            'status_antrean' => 'selesai',
            'estimasi_waktu' => 5,
            'status_alur' => 'Siap Diambil',
        ]);

        Storage::disk('local')->assertExists($storedPath);

        $response = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), [
            'action' => 'serahkan',
        ]);

        $response->assertStatus(200);
        Storage::disk('local')->assertMissing($storedPath);
        $this->assertSame('terhapus otomatis (UU PDP)', $berkas->fresh()->status_validasi);
    }

    public function test_admin_can_store_and_update_tarif_layanan(): void
    {
        $storeResponse = $this->actingAs($this->admin)->postJson(route('admin.tarif.store'), [
            'nama_item' => 'Cetak Poster A3+ Art Carton',
            'kategori' => 'Jasa Cetak & Reproduksi',
            'harga_dasar' => 7500,
            'satuan_barang' => 'Lembar',
        ]);

        $storeResponse->assertStatus(200);
        $this->assertDatabaseHas('produk_layanan', [
            'nama_item' => 'Cetak Poster A3+ Art Carton',
            'harga_dasar' => 7500,
        ]);

        $produk = ProdukLayanan::where('nama_item', 'Cetak Poster A3+ Art Carton')->firstOrFail();

        $updateResponse = $this->actingAs($this->admin)->postJson(route('admin.tarif.update', $produk), [
            'harga_dasar' => 8000,
        ]);

        $updateResponse->assertStatus(200);
        $this->assertSame('8000.00', (string) $produk->fresh()->harga_dasar);
    }

    public function test_class_diagram_domain_model_methods(): void
    {
        $berkas = new BerkasDokumen(['nama_file' => 'dokumen.pdf', 'jumlah_halaman' => 5]);
        $this->assertTrue($berkas->validasiFormat());
        $this->assertSame(5, $berkas->parseJumlahHalaman());

        $pesanan = new Pesanan;
        $this->assertSame(15000.0, $pesanan->hitungTotalBiaya(5, 300.0, 10));

        $antrean = new AntreanMesin(['nomor_tiket' => 7]);
        $this->assertSame('A-07', $antrean->generateTiket());

        $stok = InventarisStok::where('nama_bahan', 'Kertas HVS A4 70gr')->firstOrFail();
        $this->assertFalse($stok->cekLowStockAlert());
        $stok->potongStok(500); // 1 Rim
        $this->assertSame(49, $stok->fresh()->jumlah_stok);
    }

    public function test_antrean_action_selesai_removes_it_from_active_list_and_resets_counter(): void
    {
        $pesanan = Pesanan::create([
            'nama_pemesan' => 'Budi Santoso',
            'judul_dokumen' => 'Laporan Akhir Cetak',
            'spesifikasi' => 'A4 HVS',
            'jenis_pesanan' => 'online',
            'total_harga' => 15000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'qris',
            'waktu_pesan' => now(),
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 14,
            'status_antrean' => 'cetak',
            'estimasi_waktu' => 15,
            'status_alur' => 'Sedang Cetak',
        ]);

        // Prior to finishing, proses tab shows this antrean
        $activeResponse = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'proses']));
        $activeResponse->assertStatus(200);
        $activeResponse->assertSee('Laporan Akhir Cetak');

        // Admin marks as selesai
        $finishResponse = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), [
            'action' => 'selesai',
        ]);
        $finishResponse->assertStatus(200);

        $this->assertSame('selesai', $antrean->fresh()->status_antrean);
        $this->assertSame('Selesai', $antrean->fresh()->status_alur);
        $this->assertSame('selesai', $pesanan->fresh()->status_pesanan);

        // After finishing, proses tab no longer shows it
        $afterResponse = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'proses']));
        $afterResponse->assertStatus(200);
        $afterResponse->assertDontSee('Laporan Akhir Cetak');

        // But tab selesai shows it without action button and without Order Web label
        $selesaiResponse = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'selesai']));
        $selesaiResponse->assertStatus(200);
        $selesaiResponse->assertSee('Laporan Akhir Cetak');
        $selesaiResponse->assertDontSee('Order Web');

        // Test siap diambil status shows only Selesai button, not Proses Cetak
        $pesanan2 = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan_id,
            'nama_pemesan' => 'Rina Wijaya',
            'judul_dokumen' => 'Modul Praktikum',
            'total_harga' => 25000,
            'jenis_pesanan' => 'online',
            'metode_pembayaran' => 'qris',
            'status_pesanan' => 'proses',
            'waktu_pesan' => now(),
        ]);

        $antreanSiap = AntreanMesin::create([
            'pesanan_id' => $pesanan2->pesanan_id,
            'nomor_tiket' => 15,
            'status_antrean' => 'siap',
            'estimasi_waktu' => 10,
            'status_alur' => 'Siap Diambil',
        ]);

        $siapTabResponse = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'siap']));
        $siapTabResponse->assertStatus(200);
        $siapTabResponse->assertSee('actionAntrean('.$antreanSiap->antrean_id.", 'selesai')", false);
        $siapTabResponse->assertDontSee('actionAntrean('.$antreanSiap->antrean_id.", 'proses')", false);
    }

    public function test_antrean_sequential_status_workflow(): void
    {
        $pesanan = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan_id,
            'nama_pemesan' => 'Bayu Pratama',
            'judul_dokumen' => 'Proposal Bisnis',
            'total_harga' => 50000,
            'jenis_pesanan' => 'online',
            'metode_pembayaran' => 'qris',
            'status_pesanan' => 'menunggu',
            'waktu_pesan' => now(),
        ]);

        $berkas = BerkasDokumen::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_file' => 'skripsi_final.pdf',
            'file_path' => 'berkas_pelanggan/skripsi_final.pdf',
            'ukuran_file' => 2048,
            'jumlah_halaman' => 10,
            'status_validasi' => 'valid (300 DPI)',
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'produk_id' => $this->product->produk_id,
            'berkas_id' => $berkas->berkas_id,
            'kuantitas' => 10,
            'sub_total' => 5000,
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 16,
            'status_antrean' => 'menunggu',
            'estimasi_waktu' => 15,
            'status_alur' => 'Menunggu',
        ]);

        // 1. Initial State in Semua: Shows 'Terima' action and 'Unduh' button
        $resSemua = $this->actingAs($this->admin)->get(route('admin.antrean.index'));
        $resSemua->assertStatus(200);
        $resSemua->assertSee('actionAntrean('.$antrean->antrean_id.", 'terima')", false);
        $resSemua->assertSee('title="Unduh Berkas Asli (skripsi_final.pdf)"', false);

        // 2. Action: Terima -> moves to Diterima
        $resActionTerima = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'terima']);
        $resActionTerima->assertStatus(200);
        $this->assertSame('Diterima', $antrean->fresh()->status_alur);

        // In Diterima tab: shows 'Proses' action and 'Unduh' button
        $resDiterima = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'diterima']));
        $resDiterima->assertStatus(200);
        $resDiterima->assertSee('actionAntrean('.$antrean->antrean_id.", 'proses')", false);
        $resDiterima->assertSee('title="Unduh Berkas Asli (skripsi_final.pdf)"', false);

        // 3. Action: Proses -> moves to Sedang Diproses
        $resActionProses = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'proses']);
        $resActionProses->assertStatus(200);
        $this->assertSame('Sedang Diproses', $antrean->fresh()->status_alur);

        // In Proses tab: shows 'Siap Diambil' action and 'Unduh' button
        $resProses = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'proses']));
        $resProses->assertStatus(200);
        $resProses->assertSee('actionAntrean('.$antrean->antrean_id.", 'siap')", false);
        $resProses->assertSee('title="Unduh Berkas Asli (skripsi_final.pdf)"', false);

        // 4. Action: Siap -> moves to Siap Diambil
        $resActionSiap = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'siap']);
        $resActionSiap->assertStatus(200);
        $this->assertSame('Siap Diambil', $antrean->fresh()->status_alur);

        // In Siap tab: shows ONLY 'Selesai' action, 'Unduh' button is hidden
        $resSiap = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'siap']));
        $resSiap->assertStatus(200);
        $resSiap->assertSee('actionAntrean('.$antrean->antrean_id.", 'selesai')", false);
        $resSiap->assertDontSee('title="Unduh Berkas Asli (skripsi_final.pdf)"', false);

        // 5. Action: Selesai -> moves to Selesai tab, leaving Semua tab
        $resActionSelesai = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'selesai']);
        $resActionSelesai->assertStatus(200);
        $this->assertSame('Selesai', $antrean->fresh()->status_alur);

        // In Selesai tab: shows '—' (no action buttons, no unduh)
        $resSelesai = $this->actingAs($this->admin)->get(route('admin.antrean.index', ['tab' => 'selesai']));
        $resSelesai->assertStatus(200);
        $resSelesai->assertDontSee('actionAntrean('.$antrean->antrean_id, false);
        $resSelesai->assertDontSee('title="Unduh Berkas Asli (skripsi_final.pdf)"', false);
    }

    public function test_customer_cannot_order_when_stock_is_zero(): void
    {
        InventarisStok::create([
            'nama_bahan' => 'Pulpen Gel Faster C600',
            'kategori' => 'Alat Tulis & Koreksi',
            'jumlah_stok' => 0,
            'batas_minimum' => 5,
            'satuan' => 'Box',
        ]);

        $initialOrderCount = Pesanan::count();

        $jsonResponse = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Beli ATK: Pulpen Gel Faster C600',
            'spesifikasi' => 'Produk ATK Retail • Satuan: Box',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
        ]);

        $jsonResponse->assertStatus(422);
        $jsonResponse->assertJsonFragment([
            'status' => 'error',
            'message' => 'Maaf, stok bahan baku/produk Pulpen Gel Faster C600 sedang kosong (0). Pesanan tidak dapat diproses.',
        ]);
        $this->assertSame($initialOrderCount, Pesanan::count());

        // Also verify web redirect with flash error
        $webResponse = $this->actingAs($this->customer)
            ->from(route('customer.home'))
            ->post(route('customer.order.store'), [
                'judul_dokumen' => 'Beli ATK: Pulpen Gel Faster C600',
                'spesifikasi' => 'Produk ATK Retail • Satuan: Box',
                'produk_id' => $this->product->produk_id,
                'kuantitas' => 1,
                'metode_pembayaran' => 'qris',
            ]);

        $webResponse->assertRedirect(route('customer.home'));
        $webResponse->assertSessionHas('error', 'Maaf, stok bahan baku/produk Pulpen Gel Faster C600 sedang kosong (0). Pesanan tidak dapat diproses.');
        $this->assertSame($initialOrderCount, Pesanan::count());
    }

    public function test_customer_cannot_order_when_quantity_exceeds_available_stock(): void
    {
        InventarisStok::create([
            'nama_bahan' => 'Ordner Bantex Folio #1465',
            'kategori' => 'Ordner & Filing Document',
            'jumlah_stok' => 5,
            'batas_minimum' => 3,
            'satuan' => 'Pcs',
        ]);

        $initialOrderCount = Pesanan::count();

        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Beli ATK: Ordner Bantex Folio #1465',
            'spesifikasi' => 'Produk ATK Retail • Satuan: Pcs',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 8,
            'metode_pembayaran' => 'qris',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment([
            'status' => 'error',
            'message' => 'Jumlah pesanan melebihi sisa stok yang tersedia (Tersisa: 5).',
        ]);
        $this->assertSame($initialOrderCount, Pesanan::count());
    }

    public function test_customer_can_order_when_stock_is_sufficient(): void
    {
        InventarisStok::create([
            'nama_bahan' => 'Amplop Putih Panjang Paperline',
            'kategori' => 'Kertas & Amplop',
            'jumlah_stok' => 12,
            'batas_minimum' => 3,
            'satuan' => 'Box',
        ]);

        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Beli ATK: Amplop Putih Panjang Paperline',
            'spesifikasi' => 'Produk ATK Retail • Satuan: Box',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 4,
            'metode_pembayaran' => 'qris',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'message' => 'Pesanan berhasil dikirim ke antrean online workshop toko.',
        ]);

        $this->assertDatabaseHas('pesanan', [
            'judul_dokumen' => 'Beli ATK: Amplop Putih Panjang Paperline',
            'jenis_pesanan' => 'online',
            'status_pesanan' => 'menunggu',
        ]);
    }

    public function test_walkin_checkout_with_kirim_workshop_true_creates_antrean(): void
    {
        $payload = [
            'nama_pemesan' => 'Dimas Anggara',
            'tipe_pelanggan' => 'Walk-in Tamu',
            'items' => [
                [
                    'nama_item' => 'Cetak & Jilid Skripsi Hardcover',
                    'kuantitas' => 3,
                    'harga_satuan' => 35000,
                    'sub_total' => 105000,
                    'rincian' => '3 Buku Hardcover Navy',
                ],
            ],
            'subtotal' => 105000,
            'diskon' => 0,
            'total_harga' => 105000,
            'metode_pembayaran' => 'TUNAI',
            'uang_diterima' => 110000,
            'kembalian' => 5000,
            'kirim_workshop' => true,
        ];

        $response = $this->actingAs($this->admin)->postJson(route('admin.walkin.checkout'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $this->assertDatabaseHas('pesanan', [
            'nama_pemesan' => 'Dimas Anggara',
            'jenis_pesanan' => 'walk-in',
            'status_pesanan' => 'proses',
            'total_harga' => 105000,
        ]);

        $pesanan = Pesanan::where('nama_pemesan', 'Dimas Anggara')->firstOrFail();

        $this->assertDatabaseHas('antrean_mesin', [
            'pesanan_id' => $pesanan->pesanan_id,
            'status_antrean' => 'menunggu',
            'status_alur' => 'Menunggu',
        ]);
    }

    public function test_customer_order_rejects_unsupported_file_extension(): void
    {
        Storage::fake('local');

        $invalidFile = UploadedFile::fake()->create('app.exe', 500, 'application/x-msdownload');

        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Cetak File Berbahaya',
            'spesifikasi' => 'A4 70g • Hitam Putih',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
            'berkas' => $invalidFile,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['berkas']);
        $response->assertJsonFragment([
            'Format berkas tidak didukung. Hanya file PDF, DOC, DOCX, JPG, atau PNG yang dapat dicetak.',
        ]);

        $this->assertDatabaseMissing('pesanan', [
            'judul_dokumen' => 'Cetak File Berbahaya',
        ]);
    }

    public function test_customer_order_rejects_file_exceeding_20mb(): void
    {
        Storage::fake('local');

        $oversizedPdf = UploadedFile::fake()->create('dokumen_besar.pdf', 25600, 'application/pdf');

        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Cetak Dokumen Sangat Besar',
            'spesifikasi' => 'A4 70g • Hitam Putih',
            'produk_id' => $this->product->produk_id,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
            'berkas' => $oversizedPdf,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['berkas']);
        $response->assertJsonFragment([
            'Ukuran berkas dokumen melebihi batas maksimal 20 MB.',
        ]);

        $this->assertDatabaseMissing('pesanan', [
            'judul_dokumen' => 'Cetak Dokumen Sangat Besar',
        ]);
    }

    public function test_sequential_antrean_flow_deducts_paper_stock_once_and_prevents_double_loyalty_points(): void
    {
        Storage::fake('local');

        $pelanggan = $this->customer->pelanggan;
        $pelanggan->update([
            'saldo_poin' => 100,
            'total_kunjungan' => 2,
            'total_belanja' => 20000,
            'loyalty_tier' => 'Pemula',
        ]);

        // 1. Customer submits online print order: 250 halaman * 4 rangkap = 1000 lembar (2 Rim), total Rp 300.000
        $orderRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Skripsi Sequential Flow Test',
            'spesifikasi' => 'Kertas HVS A4 70gr • Hitam Putih',
            'produk_id' => $this->product->produk_id,
            'jumlah_halaman' => 250,
            'kuantitas' => 4,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('skripsi.pdf', 100, 'application/pdf'),
        ]);
        $orderRes->assertStatus(200);

        $pesanan = Pesanan::where('judul_dokumen', 'Skripsi Sequential Flow Test')->firstOrFail();
        $antrean = AntreanMesin::where('pesanan_id', $pesanan->pesanan_id)->firstOrFail();
        $stokA4 = InventarisStok::where('nama_bahan', 'Kertas HVS A4 70gr')->firstOrFail();

        // At order creation: points allocated once, stock NOT deducted yet
        $pointsAfterOrder = $pelanggan->fresh()->saldo_poin;
        $this->assertGreaterThan(100, $pointsAfterOrder);
        $this->assertTrue($pesanan->fresh()->poin_teralokasi);
        $this->assertFalse($pesanan->fresh()->stok_terpotong);
        $this->assertSame(50, $stokA4->fresh()->jumlah_stok);
        $this->assertSame(3, $pelanggan->fresh()->total_kunjungan);

        // 2. terima -> stock still untouched
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'terima'])->assertStatus(200);
        $this->assertSame(50, $stokA4->fresh()->jumlah_stok);
        $this->assertFalse($pesanan->fresh()->stok_terpotong);

        // 3. proses -> stock still untouched
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'proses'])->assertStatus(200);
        $this->assertSame(50, $stokA4->fresh()->jumlah_stok);
        $this->assertFalse($pesanan->fresh()->stok_terpotong);

        // 4. siap -> stock deducted EXACTLY ONCE (50 -> 48), points NOT doubled
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'siap'])->assertStatus(200);
        $this->assertSame(48, $stokA4->fresh()->jumlah_stok);
        $this->assertTrue($pesanan->fresh()->stok_terpotong);
        $this->assertSame($pointsAfterOrder, $pelanggan->fresh()->saldo_poin);
        $this->assertSame(3, $pelanggan->fresh()->total_kunjungan);

        // 5. selesai -> stock remains 48 (not deducted a second time), points remain unchanged
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), ['action' => 'selesai'])->assertStatus(200);
        $this->assertSame(48, $stokA4->fresh()->jumlah_stok);
        $this->assertSame($pointsAfterOrder, $pelanggan->fresh()->saldo_poin);
        $this->assertSame(3, $pelanggan->fresh()->total_kunjungan);
    }

    public function test_customer_print_order_requires_uploaded_berkas(): void
    {
        $response = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Makalah Tanpa Berkas',
            'spesifikasi' => 'HVS A4 70gr • Hitam Putih',
            'produk_id' => $this->product->produk_id,
            'jumlah_halaman' => 10,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['berkas']);
        $this->assertDatabaseMissing('pesanan', [
            'judul_dokumen' => 'Makalah Tanpa Berkas',
        ]);
    }

    public function test_completing_f4_and_kalkir_print_orders_deducts_matching_stock_not_hvs_a4(): void
    {
        Storage::fake('local');

        // Initialize full standard inventory & print service catalog
        $this->actingAs($this->customer)->get(route('customer.home'))->assertStatus(200);

        $stokA4 = InventarisStok::where('kode_bahan', 'K-A4-70')->firstOrFail();
        $stokF4 = InventarisStok::where('kode_bahan', 'K-F4-75')->firstOrFail();
        $stokKalkir = InventarisStok::where('kode_bahan', 'K-KLK-A3')->firstOrFail();

        $stokA4->update(['jumlah_stok' => 20]);
        $stokF4->update(['jumlah_stok' => 15]);
        $stokKalkir->update(['jumlah_stok' => 25]);

        $produkF4 = ProdukLayanan::where('nama_item', 'Cetak F4 Hitam Putih')->firstOrFail();
        $produkKalkir = ProdukLayanan::where('nama_item', 'Cetak Kertas Kalkir A3 (Drafting)')->firstOrFail();

        // 1. Order Cetak F4 Hitam Putih (100 halaman * 1 rangkap = 100 lembar -> 1 Rim F4)
        $resF4 = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Dokumen Legal Folio',
            'spesifikasi' => 'Folio F4 75gr • Hitam Putih',
            'produk_id' => $produkF4->produk_id,
            'jumlah_halaman' => 100,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('dokumen_f4.pdf', 100, 'application/pdf'),
        ]);
        $resF4->assertStatus(200);
        $antreanF4 = AntreanMesin::findOrFail($resF4->json('antrean.antrean_id'));

        $this->actingAs($this->admin)
            ->postJson(route('admin.antrean.action', $antreanF4), ['action' => 'selesai'])
            ->assertStatus(200);

        $this->assertSame(14, $stokF4->fresh()->jumlah_stok);
        $this->assertSame(20, $stokA4->fresh()->jumlah_stok);

        // 2. Order Cetak Kertas Kalkir A3 (5 halaman * 2 rangkap = 10 lembar -> 10 Lembar K-KLK-A3)
        $resKalkir = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Denah Arsitektur A3',
            'spesifikasi' => 'Kertas Kalkir A3 80gsm • Drafting',
            'produk_id' => $produkKalkir->produk_id,
            'jumlah_halaman' => 5,
            'kuantitas' => 2,
            'metode_pembayaran' => 'transfer',
            'berkas' => UploadedFile::fake()->create('denah_a3.pdf', 100, 'application/pdf'),
        ]);
        $resKalkir->assertStatus(200);
        $antreanKalkir = AntreanMesin::findOrFail($resKalkir->json('antrean.antrean_id'));

        $this->actingAs($this->admin)
            ->postJson(route('admin.antrean.action', $antreanKalkir), ['action' => 'selesai'])
            ->assertStatus(200);

        $this->assertSame(15, $stokKalkir->fresh()->jumlah_stok);
        $this->assertSame(20, $stokA4->fresh()->jumlah_stok);
    }

    public function test_completing_print_order_with_spiral_binding_deducts_paper_and_spiral_stock(): void
    {
        Storage::fake('local');

        $this->actingAs($this->customer)->get(route('customer.home'))->assertStatus(200);

        $stokA470 = InventarisStok::where('kode_bahan', 'K-A4-70')->firstOrFail();
        $stokA480 = InventarisStok::where('kode_bahan', 'K-HVS-A480')->firstOrFail();
        $stokSpiral = InventarisStok::where('kode_bahan', 'J-SPR-10')->firstOrFail();

        $stokA470->update(['jumlah_stok' => 20]);
        $stokA480->update(['jumlah_stok' => 12]);
        $stokSpiral->update(['jumlah_stok' => 30]);

        $produkSkripsi80 = ProdukLayanan::where('nama_item', 'Cetak Skripsi A4 80gr (Hitam Putih)')->firstOrFail();

        // 50 halaman * Rp 500 * 3 rangkap = 75.000 + (Rp 8.000 * 3) = 99.000
        $res = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Draft Skripsi Bab 1-5',
            'spesifikasi' => 'HVS A4 80gr Skripsi • Hitam Putih',
            'produk_id' => $produkSkripsi80->produk_id,
            'jumlah_halaman' => 50,
            'kuantitas' => 3,
            'opsi_finishing' => 'jilid_spiral',
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('skripsi_80gr.pdf', 100, 'application/pdf'),
        ]);
        $res->assertStatus(200);

        $pesanan = Pesanan::findOrFail($res->json('pesanan.pesanan_id'));
        $this->assertSame(99000.0, (float) $pesanan->total_harga);
        $this->assertStringContainsString('Jilid Spiral Kawat', $pesanan->spesifikasi);

        $antrean = AntreanMesin::findOrFail($res->json('antrean.antrean_id'));
        $this->actingAs($this->admin)
            ->postJson(route('admin.antrean.action', $antrean), ['action' => 'selesai'])
            ->assertStatus(200);

        // 150 lembar -> 1 Rim HVS A4 80gr deducted (12 -> 11), 3 spiral wires deducted (30 -> 27), A4 70gr untouched (20)
        $this->assertSame(11, $stokA480->fresh()->jumlah_stok);
        $this->assertSame(27, $stokSpiral->fresh()->jumlah_stok);
        $this->assertSame(20, $stokA470->fresh()->jumlah_stok);
    }

    public function test_customer_cannot_order_print_service_when_required_paper_stock_is_zero(): void
    {
        Storage::fake('local');

        $this->actingAs($this->customer)->get(route('customer.home'))->assertStatus(200);

        $stokKalkir = InventarisStok::where('kode_bahan', 'K-KLK-A3')->firstOrFail();
        $stokKalkir->update(['jumlah_stok' => 0]);

        $produkKalkir = ProdukLayanan::where('nama_item', 'Cetak Kertas Kalkir A3 (Drafting)')->firstOrFail();
        $initialOrderCount = Pesanan::count();

        $res = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Denah Gedung Utama',
            'spesifikasi' => 'Kertas Kalkir A3 80gsm • Drafting',
            'produk_id' => $produkKalkir->produk_id,
            'jumlah_halaman' => 2,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('denah.pdf', 100, 'application/pdf'),
        ]);

        $res->assertStatus(422);
        $res->assertJsonFragment([
            'status' => 'error',
            'message' => 'Maaf, stok bahan baku/produk Kertas Kalkir A3 Transparan sedang kosong (0). Pesanan tidak dapat diproses.',
        ]);
        $this->assertSame($initialOrderCount, Pesanan::count());
    }

    public function test_dashboard_update_queue_status_selesai_purges_berkas_and_siap_preserves_unpaid_status(): void
    {
        Storage::fake('local');

        $pelanggan = $this->customer->pelanggan;
        $pelanggan->update([
            'saldo_poin' => 50,
            'total_kunjungan' => 1,
            'total_belanja' => 0,
            'loyalty_tier' => 'Pemula',
        ]);

        $storedPath = 'berkas_pelanggan/uu_pdp_dashboard_test.pdf';
        Storage::disk('local')->put($storedPath, '%PDF-1.4 fake document content');

        $berkas = BerkasDokumen::create([
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_file' => 'uu_pdp_dashboard_test.pdf',
            'file_path' => $storedPath,
            'ukuran_file' => 1024,
            'jumlah_halaman' => 20,
            'status_validasi' => 'valid (300 DPI)',
        ]);

        $pesanan = Pesanan::create([
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_pemesan' => $this->customer->nama,
            'judul_dokumen' => 'Dokumen Rahasia Pelanggan',
            'spesifikasi' => 'Kertas HVS A4 70gr • Hitam Putih',
            'jenis_pesanan' => 'online',
            'total_harga' => 25000,
            'volume_halaman' => 20,
            'status_pesanan' => 'proses',
            'stok_terpotong' => false,
            'poin_teralokasi' => false,
            'metode_pembayaran' => 'TUNAI',
            'waktu_pesan' => now(),
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'produk_id' => $this->product->produk_id,
            'berkas_id' => $berkas->berkas_id,
            'kuantitas' => 1,
            'sub_total' => 25000,
        ]);

        $antrean = AntreanMesin::create([
            'pesanan_id' => $pesanan->pesanan_id,
            'nomor_tiket' => 11,
            'status_antrean' => 'cetak',
            'status_alur' => 'Sedang Cetak',
            'status_pembayaran' => 'belum_lunas',
            'estimasi_waktu' => 15,
        ]);

        // 1. Update status to 'siap' MUST preserve 'belum_lunas' and MUST NOT allocate points yet
        $siapRes = $this->actingAs($this->admin)->postJson(route('admin.dashboard.queue.status', $antrean), [
            'status' => 'siap',
        ]);

        $siapRes->assertOk();
        $this->assertSame('siap', $antrean->fresh()->status_antrean);
        $this->assertSame('belum_lunas', $antrean->fresh()->status_pembayaran);
        $this->assertFalse($pesanan->fresh()->poin_teralokasi);
        $this->assertSame(50, $pelanggan->fresh()->saldo_poin);
        Storage::disk('local')->assertExists($storedPath);

        // 2. Update status to 'selesai' marks lunas + selesai, purges file (UU PDP), allocates points once, and syncs LaporanOmzet
        $selesaiRes = $this->actingAs($this->admin)->postJson(route('admin.dashboard.queue.status', $antrean), [
            'status' => 'selesai',
        ]);

        $selesaiRes->assertOk();
        $this->assertSame('selesai', $antrean->fresh()->status_antrean);
        $this->assertSame('lunas', $antrean->fresh()->status_pembayaran);
        $this->assertSame('selesai', $pesanan->fresh()->status_pesanan);
        $this->assertTrue($pesanan->fresh()->poin_teralokasi);
        $this->assertSame('terhapus otomatis (UU PDP)', $berkas->fresh()->status_validasi);
        Storage::disk('local')->assertMissing($storedPath);

        $pointsAfterSelesai = $pelanggan->fresh()->saldo_poin;
        $this->assertGreaterThan(50, $pointsAfterSelesai);

        // LaporanOmzet synchronized for current month with Rp 25.000 online paid order
        $laporan = LaporanOmzet::where('periode', now()->format('Y-m'))->first();
        $this->assertNotNull($laporan);
        $this->assertSame(25000.0, (float) $laporan->total_pendapatan_online);

        // Calling 'selesai' a second time remains idempotent for loyalty points
        $this->actingAs($this->admin)->postJson(route('admin.dashboard.queue.status', $antrean), [
            'status' => 'selesai',
        ])->assertOk();
        $this->assertSame($pointsAfterSelesai, $pelanggan->fresh()->saldo_poin);
    }

    public function test_dashboard_live_data_includes_weekly_revenue_trend(): void
    {
        // Paid order in current week (2 days ago): Rp 60.000
        $paidCurrent = Pesanan::create([
            'nama_pemesan' => 'Pelanggan Lunas Minggu Ini',
            'jenis_pesanan' => 'walk-in',
            'total_harga' => 60000,
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now()->subDays(2),
        ]);
        $this->assertNotNull($paidCurrent);

        // Paid order 2 weeks ago (10 days ago): Rp 40.000
        Pesanan::create([
            'nama_pemesan' => 'Pelanggan Lunas Minggu Lalu',
            'jenis_pesanan' => 'walk-in',
            'total_harga' => 40000,
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'TUNAI',
            'waktu_pesan' => now()->subDays(10),
        ]);

        // Unpaid cash online order in current week: Rp 99.000 (MUST be excluded by Pesanan::terbayar())
        $unpaidOrder = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Pelanggan Belum Bayar',
            'jenis_pesanan' => 'online',
            'kategori_layanan' => 'Retail ATK',
            'total_harga' => 99000,
            'status_pesanan' => 'menunggu',
            'metode_pembayaran' => 'TUNAI',
            'waktu_pesan' => now()->subDay(),
        ]);

        AntreanMesin::create([
            'pesanan_id' => $unpaidOrder->pesanan_id,
            'nomor_tiket' => 21,
            'status_antrean' => 'siap',
            'status_alur' => 'Siap Diambil',
            'status_pembayaran' => 'belum_lunas',
            'estimasi_waktu' => 10,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('admin.dashboard.live-data'));

        $response->assertOk();
        $tren4Minggu = $response->json('stats.tren_4_minggu');
        $this->assertIsArray($tren4Minggu);
        $this->assertCount(4, $tren4Minggu);

        foreach ($tren4Minggu as $entry) {
            $this->assertArrayHasKey('label', $entry);
            $this->assertArrayHasKey('revenue', $entry);
            $this->assertArrayHasKey('is_current', $entry);
        }

        // Only paid orders (60.000 + 40.000 = 100.000) counted; unpaid 99.000 excluded
        $this->assertSame(60000.0, (float) $tren4Minggu[3]['revenue']);
        $this->assertTrue($tren4Minggu[3]['is_current']);
        $this->assertSame(40000.0, (float) $tren4Minggu[2]['revenue']);
        $this->assertSame(100000.0, (float) array_sum(array_column($tren4Minggu, 'revenue')));
    }

    public function test_admin_walkin_page_renders_tarif_management_modal_and_real_members(): void
    {
        $pelanggan = $this->customer->pelanggan;
        $pelanggan->update([
            'kode_member' => 'MTH-0777',
            'loyalty_tier' => 'Reguler',
            'saldo_poin' => 180,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.walkin.index'));

        $response->assertOk();
        $response->assertSee('Kelola Tarif Layanan');
        $response->assertSee('id="modalKelolaTarif"', false);
        $response->assertSee(route('admin.tarif.store'), false);
        $response->assertSee(route('admin.tarif.update', $this->product), false);
        $response->assertSee('MTH-0777 - Bagas Wicaksono - 081234567899 (Reguler)');
        $response->assertDontSee('MTH-8821');
    }

    public function test_admin_antrean_kanban_displays_all_active_printing_statuses_simultaneously_on_default_tab(): void
    {
        $pesananMenunggu = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Pelanggan Kanban Menunggu',
            'judul_dokumen' => 'Dokumen Order Masuk Kanban',
            'kategori_layanan' => 'Fotokopi & Print B/W',
            'spesifikasi' => 'HVS A4 70gr • Hitam Putih',
            'jenis_pesanan' => 'online',
            'total_harga' => 12000,
            'status_pesanan' => 'menunggu',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now(),
        ]);
        $antreanMenunggu = AntreanMesin::create([
            'pesanan_id' => $pesananMenunggu->pesanan_id,
            'nomor_tiket' => 101,
            'status_antrean' => 'menunggu',
            'status_alur' => 'Menunggu',
            'nama_mesin' => 'Mesin Konica 1',
            'nama_operator' => 'Budi',
            'estimasi_waktu' => 15,
        ]);

        $pesananProses = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Pelanggan Kanban Diproses',
            'judul_dokumen' => 'Dokumen Sedang Diproses Kanban',
            'kategori_layanan' => 'Fotokopi & Print B/W',
            'spesifikasi' => 'HVS A4 80gr • Warna',
            'jenis_pesanan' => 'online',
            'total_harga' => 24000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now(),
        ]);
        $antreanProses = AntreanMesin::create([
            'pesanan_id' => $pesananProses->pesanan_id,
            'nomor_tiket' => 102,
            'status_antrean' => 'cetak',
            'status_alur' => 'Sedang Diproses',
            'nama_mesin' => 'Mesin Ricoh 2',
            'nama_operator' => 'Sari',
            'estimasi_waktu' => 20,
        ]);

        $pesananSiap = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Pelanggan Kanban Siap',
            'judul_dokumen' => 'Dokumen Siap Diambil Kanban',
            'kategori_layanan' => 'Fotokopi & Print B/W',
            'spesifikasi' => 'Art Paper A3 150gr • Warna',
            'jenis_pesanan' => 'online',
            'total_harga' => 35000,
            'status_pesanan' => 'siap',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now(),
        ]);
        $antreanSiap = AntreanMesin::create([
            'pesanan_id' => $pesananSiap->pesanan_id,
            'nomor_tiket' => 103,
            'status_antrean' => 'siap',
            'status_alur' => 'Siap Diambil',
            'nama_mesin' => 'Mesin Ricoh 2',
            'nama_operator' => 'Sari',
            'estimasi_waktu' => 5,
        ]);

        // Completed printing order & Retail ATK order MUST NOT appear in active printing Kanban
        $pesananSelesai = Pesanan::create([
            'pelanggan_id' => $this->customer->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Pelanggan Kanban Selesai',
            'judul_dokumen' => 'Dokumen Sudah Selesai Kanban',
            'kategori_layanan' => 'Fotokopi & Print B/W',
            'jenis_pesanan' => 'online',
            'total_harga' => 10000,
            'status_pesanan' => 'selesai',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now(),
        ]);
        AntreanMesin::create([
            'pesanan_id' => $pesananSelesai->pesanan_id,
            'nomor_tiket' => 104,
            'status_antrean' => 'selesai',
            'status_alur' => 'Selesai',
            'nama_mesin' => 'Mesin Konica 1',
            'estimasi_waktu' => 0,
        ]);

        // Open default tab ('Order Masuk')
        $response = $this->actingAs($this->admin)->get(route('admin.antrean.index'));
        $response->assertOk();

        // Extract only #view-kanban-container section HTML to assert Kanban contents directly
        $html = $response->getContent();
        $kanbanStart = strpos($html, 'id="view-kanban-container"');
        $atkSectionStart = strpos($html, 'id="section-atk"');
        $this->assertNotFalse($kanbanStart);
        $this->assertNotFalse($atkSectionStart);
        $kanbanHtml = substr($html, $kanbanStart, $atkSectionStart - $kanbanStart);

        $this->assertStringContainsString('ORDER MASUK / DITERIMA', $kanbanHtml);
        $this->assertStringContainsString('SEDANG DIPROSES', $kanbanHtml);
        $this->assertStringContainsString('FINISHING / JILID', $kanbanHtml);
        $this->assertStringContainsString('SIAP DI RAK LOKET', $kanbanHtml);

        $this->assertStringContainsString('Pelanggan Kanban Menunggu', $kanbanHtml);
        $this->assertStringContainsString("actionAntrean({$antreanMenunggu->antrean_id}, 'terima')", $kanbanHtml);

        $this->assertStringContainsString('Pelanggan Kanban Diproses', $kanbanHtml);
        $this->assertStringContainsString("actionAntrean({$antreanProses->antrean_id}, 'siap')", $kanbanHtml);

        $this->assertStringContainsString('Pelanggan Kanban Siap', $kanbanHtml);
        $this->assertStringContainsString("kanban-handover-form-{$antreanSiap->antrean_id}", $kanbanHtml);
        $this->assertStringContainsString('openModalKonfirmasiAmbilAtk(this)', $kanbanHtml);

        $this->assertStringNotContainsString('Pelanggan Kanban Selesai', $kanbanHtml);
    }
}
