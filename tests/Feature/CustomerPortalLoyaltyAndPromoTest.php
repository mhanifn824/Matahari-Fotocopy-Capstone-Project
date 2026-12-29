<?php

namespace Tests\Feature;

use App\Models\AntreanMesin;
use App\Models\InventarisStok;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\ProdukLayanan;
use App\Models\ProgramLoyalitas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalLoyaltyAndPromoTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

    protected Pelanggan $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin Matahari',
            'email' => 'admin@matahari.com',
            'password' => Hash::make('password123'),
            'nomor_telepon' => '081200001111',
            'role' => 'admin',
        ]);

        $this->customer = User::create([
            'nama' => 'Nadia Kusuma',
            'email' => 'nadia@customer.com',
            'password' => Hash::make('password123'),
            'nomor_telepon' => '081200002222',
            'role' => 'user',
        ]);

        $this->pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-0321',
            'kategori_member' => 'Mahasiswa UPJ/STAN',
            'saldo_poin' => 240,
            'total_kunjungan' => 3,
            'total_belanja' => 150000,
            'loyalty_tier' => 'Pemula',
            'hadiah_terklaim_count' => 0,
        ]);
    }

    public function test_customer_portal_loyalty_modal_renders_real_member_profile_progress_catalog_and_history(): void
    {
        ProgramLoyalitas::create([
            'pelanggan_id' => $this->pelanggan->pelanggan_id,
            'jumlah_poin_masuk' => 150,
            'jumlah_poin_keluar' => 0,
            'tanggal_transaksi' => now()->subDay(),
        ]);

        ProgramLoyalitas::create([
            'pelanggan_id' => $this->pelanggan->pelanggan_id,
            'jumlah_poin_masuk' => 0,
            'jumlah_poin_keluar' => 100,
            'tanggal_transaksi' => now(),
        ]);

        $response = $this->actingAs($this->customer)->get(route('customer.home'));

        $response->assertOk();
        $response->assertSee('id="navbarLoyaltyPoints"', false);
        $response->assertSee('id="modalLoyaltyContent"', false);
        $response->assertSee('ID: MTH-0321');
        $response->assertSee('Tier Pemula');
        $response->assertSee('240');
        $response->assertSee('3/3 SELESAI');
        $response->assertSee('Tercapai Kunjungan ke-3!');
        $response->assertSee('Siap Klaim: Jilid Lakban / Map');
        $response->assertSee('100 pts');
        $response->assertSee('200 pts');
        $response->assertSee('350 pts');
        $response->assertSee('750 pts');
        $response->assertSee('+150 pts');
        $response->assertSee('-100 pts');
        $response->assertSee('WIB');
        $response->assertSee("doc.getElementById('navbarLoyaltyPoints')", false);
        $response->assertSee("doc.getElementById('modalLoyaltyContent')", false);
    }

    public function test_customer_portal_exposes_custom_print_services_and_routes_promos_accurately(): void
    {
        $response = $this->actingAs($this->customer)->get(route('customer.home'));

        $response->assertOk();

        // All 5 custom/package printing services exist in produk_layanan & dropdown with exact prices
        $expectedServices = [
            'Kartu Nama Exclusive' => 28000,
            'Spanduk Flexi Korea 440g' => 19500,
            'Stiker Vinyl & Transparan' => 12000,
            'Buku Agenda & Kalender Meja' => 28000,
            'Paket Branding UMKM' => 185000,
        ];

        foreach ($expectedServices as $nama => $harga) {
            $this->assertDatabaseHas('produk_layanan', [
                'nama_item' => $nama,
                'kategori' => 'Jasa Cetak',
                'harga_dasar' => $harga,
            ]);
            $response->assertSee('data-name="'.e($nama).'"', false);
        }

        // PaperOne promo routes to ATK cart via buyAtkNow using K-A4-70 instead of upload PDF modal
        $stokPaperOne = InventarisStok::where('kode_bahan', 'K-A4-70')->firstOrFail();
        $response->assertSee('buyAtkNow('.$stokPaperOne->stok_id.',', false);
        $response->assertDontSee("orderPromoDirect('PaperOne A4 75gsm Box'", false);

        // Brosur Kilat & Paket Branding UMKM pass explicit target services into orderPromoDirect
        $response->assertSee("orderPromoDirect('Brosur Kilat Art Paper', 256000, 'Cetak Art Paper A3 150gr (Warna)')", false);
        $response->assertSee("orderPromoDirect('Paket Branding UMKM', 185000, 'Paket Branding UMKM')", false);
    }

    public function test_custom_print_orders_deduct_mapped_materials_and_special_media_does_not_block_or_deduct_hvs(): void
    {
        Storage::fake('local');

        // Seed standard inventory & catalog products via customer portal
        $this->actingAs($this->customer)->get(route('customer.home'))->assertOk();

        $stokHvs = InventarisStok::where('kode_bahan', 'K-A4-70')->firstOrFail();
        $stokBriefCard = InventarisStok::where('kode_bahan', 'K-BC-PUT')->firstOrFail();
        $stokHardcover = InventarisStok::where('kode_bahan', 'J-HDC-A4')->firstOrFail();
        $stokArtPaper = InventarisStok::where('kode_bahan', 'K-A3-150')->firstOrFail();

        // Set K-A4-70 to 0 to prove special non-HVS media (Spanduk, Stiker, Paket UMKM) are NOT blocked by HVS stock
        $stokHvs->update(['jumlah_stok' => 0]);
        $stokBriefCard->update(['jumlah_stok' => 15]);
        $stokHardcover->update(['jumlah_stok' => 25]);
        $stokArtPaper->update(['jumlah_stok' => 8]);

        // 1. Spanduk Flexi Korea 440g succeeds even with HVS = 0 and never deducts HVS
        $produkSpanduk = ProdukLayanan::where('nama_item', 'Spanduk Flexi Korea 440g')->firstOrFail();
        $spandukRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Spanduk Toko 3x1 Meter',
            'spesifikasi' => 'Spanduk Flexi Korea 440g • Outdoor High-Res',
            'produk_id' => $produkSpanduk->produk_id,
            'jumlah_halaman' => 1,
            'kuantitas' => 2,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('spanduk.pdf', 100, 'application/pdf'),
        ]);
        $spandukRes->assertOk();
        $this->assertSame(39000.0, (float) $spandukRes->json('pesanan.total_harga'));

        // Restore HVS stock to 10 before completing Spanduk, Stiker, and Paket UMKM to confirm HVS stays 10
        $stokHvs->update(['jumlah_stok' => 10]);

        $antreanSpanduk = AntreanMesin::findOrFail($spandukRes->json('antrean.antrean_id'));
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antreanSpanduk), ['action' => 'selesai'])->assertOk();
        $this->assertSame(10, $stokHvs->fresh()->jumlah_stok);

        // 2. Stiker Vinyl & Transparan -> does not deduct HVS
        $produkStiker = ProdukLayanan::where('nama_item', 'Stiker Vinyl & Transparan')->firstOrFail();
        $stikerRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Stiker Kemasan Kopi',
            'spesifikasi' => 'Stiker Vinyl & Transparan Waterproof',
            'produk_id' => $produkStiker->produk_id,
            'jumlah_halaman' => 1,
            'kuantitas' => 3,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('stiker.pdf', 100, 'application/pdf'),
        ]);
        $stikerRes->assertOk();
        $antreanStiker = AntreanMesin::findOrFail($stikerRes->json('antrean.antrean_id'));
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antreanStiker), ['action' => 'selesai'])->assertOk();
        $this->assertSame(10, $stokHvs->fresh()->jumlah_stok);

        // 3. Paket Branding UMKM -> does not deduct HVS or Art Paper
        $produkUmkm = ProdukLayanan::where('nama_item', 'Paket Branding UMKM')->firstOrFail();
        $umkmRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Paket Branding UMKM (Flash Sale)',
            'spesifikasi' => 'Paket Branding UMKM • Kartu Nama, X-Banner & Brosur',
            'produk_id' => $produkUmkm->produk_id,
            'jumlah_halaman' => 1,
            'kuantitas' => 1,
            'metode_pembayaran' => 'transfer',
            'berkas' => UploadedFile::fake()->create('branding.pdf', 100, 'application/pdf'),
        ]);
        $umkmRes->assertOk();
        $this->assertSame(185000.0, (float) $umkmRes->json('pesanan.total_harga'));
        $antreanUmkm = AntreanMesin::findOrFail($umkmRes->json('antrean.antrean_id'));
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antreanUmkm), ['action' => 'selesai'])->assertOk();
        $this->assertSame(10, $stokHvs->fresh()->jumlah_stok);
        $this->assertSame(8, $stokArtPaper->fresh()->jumlah_stok);

        // 4. Kartu Nama Exclusive -> deducts K-BC-PUT, not HVS
        $produkKartuNama = ProdukLayanan::where('nama_item', 'Kartu Nama Exclusive')->firstOrFail();
        $kartuRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Kartu Nama Direktur',
            'spesifikasi' => 'Kertas Brief Card / Manila Putih • Kartu Nama Full Color',
            'produk_id' => $produkKartuNama->produk_id,
            'jumlah_halaman' => 1,
            'kuantitas' => 2,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('kartu_nama.pdf', 100, 'application/pdf'),
        ]);
        $kartuRes->assertOk();
        $antreanKartu = AntreanMesin::findOrFail($kartuRes->json('antrean.antrean_id'));
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antreanKartu), ['action' => 'selesai'])->assertOk();
        $this->assertSame(13, $stokBriefCard->fresh()->jumlah_stok);
        $this->assertSame(10, $stokHvs->fresh()->jumlah_stok);

        // 5. Buku Agenda & Kalender Meja -> deducts J-HDC-A4 once, not HVS
        $produkAgenda = ProdukLayanan::where('nama_item', 'Buku Agenda & Kalender Meja')->firstOrFail();
        $agendaRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Kalender Meja 2027',
            'spesifikasi' => 'Buku Agenda & Kalender Meja • Cover Tebal Full Color',
            'produk_id' => $produkAgenda->produk_id,
            'jumlah_halaman' => 1,
            'kuantitas' => 3,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('kalender.pdf', 100, 'application/pdf'),
        ]);
        $agendaRes->assertOk();
        $antreanAgenda = AntreanMesin::findOrFail($agendaRes->json('antrean.antrean_id'));
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antreanAgenda), ['action' => 'selesai'])->assertOk();
        $this->assertSame(22, $stokHardcover->fresh()->jumlah_stok);
        $this->assertSame(10, $stokHvs->fresh()->jumlah_stok);

        // 6. Brosur Kilat Art Paper -> deducts K-A3-150, not HVS
        $produkArtPaper = ProdukLayanan::where('nama_item', 'Cetak Art Paper A3 150gr (Warna)')->firstOrFail();
        $brosurRes = $this->actingAs($this->customer)->postJson(route('customer.order.store'), [
            'judul_dokumen' => 'Brosur Kilat Art Paper (Flash Sale)',
            'spesifikasi' => 'Brosur Promosi Full Color',
            'produk_id' => $produkArtPaper->produk_id,
            'jumlah_halaman' => 2,
            'kuantitas' => 1,
            'metode_pembayaran' => 'qris',
            'berkas' => UploadedFile::fake()->create('brosur.pdf', 100, 'application/pdf'),
        ]);
        $brosurRes->assertOk();
        $antreanBrosur = AntreanMesin::findOrFail($brosurRes->json('antrean.antrean_id'));
        $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antreanBrosur), ['action' => 'selesai'])->assertOk();
        $this->assertSame(7, $stokArtPaper->fresh()->jumlah_stok);
        $this->assertSame(10, $stokHvs->fresh()->jumlah_stok);
    }

    public function test_customer_orders_section_shows_view_all_toggle_when_more_than_six_orders(): void
    {
        for ($i = 1; $i <= 8; $i++) {
            Pesanan::create([
                'pelanggan_id' => $this->pelanggan->pelanggan_id,
                'nama_pemesan' => $this->customer->nama,
                'judul_dokumen' => "Dokumen Pesanan #{$i}",
                'spesifikasi' => 'HVS A4 70gr • Hitam Putih',
                'jenis_pesanan' => 'online',
                'total_harga' => 10000 + ($i * 1000),
                'status_pesanan' => 'selesai',
                'metode_pembayaran' => 'QRIS',
                'waktu_pesan' => now()->subMinutes(10 - $i),
            ]);
        }

        $response = $this->actingAs($this->customer)->get(route('customer.home'));

        $response->assertOk();
        $response->assertSee('Lihat Semua Pesanan (8)');
        $response->assertSee('toggleCustomerExtraOrders()', false);
        $this->assertSame(2, substr_count($response->getContent(), 'extra-order-card hidden'));
    }
}
