<?php

namespace Tests\Feature;

use App\Models\AntreanMesin;
use App\Models\InventarisStok;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAtkCartTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;

    protected User $admin;

    protected Pelanggan $pelanggan;

    protected InventarisStok $stokKertas;

    protected InventarisStok $stokPulpen;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin Matahari',
            'email' => 'admin@matahari.com',
            'password' => Hash::make('password123'),
            'nomor_telepon' => '081234567890',
            'role' => 'admin',
        ]);

        $this->customer = User::create([
            'nama' => 'Rina Maharani',
            'email' => 'rina@customer.com',
            'password' => Hash::make('password123'),
            'nomor_telepon' => '081234567891',
            'role' => 'user',
        ]);

        $this->pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'saldo_poin' => 50,
        ]);

        $this->stokKertas = InventarisStok::create([
            'kode_bahan' => 'K-A4-70',
            'nama_bahan' => 'Kertas HVS A4 70gr PaperOne',
            'gramatur_detail' => '210 x 297 mm • Putih',
            'kategori' => 'Kertas & Amplop',
            'jumlah_stok' => 20,
            'batas_minimum' => 5,
            'kapasitas_maksimal' => 50,
            'satuan' => 'Rim',
        ]);

        $this->stokPulpen = InventarisStok::create([
            'kode_bahan' => 'P-FST-01',
            'nama_bahan' => 'Pulpen Faster C600 Hitam',
            'gramatur_detail' => '0.5 mm • Tinta Hitam',
            'kategori' => 'Alat Tulis & Koreksi',
            'jumlah_stok' => 50,
            'batas_minimum' => 10,
            'kapasitas_maksimal' => 100,
            'satuan' => 'Pcs',
        ]);
    }

    public function test_customer_portal_renders_atk_cart_elements(): void
    {
        $response = $this->actingAs($this->customer)->get(route('customer.home'));

        $response->assertStatus(200);
        $response->assertDontSee('navbarCartBtn');
        $response->assertSee('Keranjang Belanja ATK');
        $response->assertSee('modalCart');
        $response->assertSee('modalOrderSuccess');
        $response->assertSee('Pesanan ATK Berhasil Dibuat!');
        $response->assertSee('floatingCartContainer');
        $response->assertSee('Kertas HVS A4 70gr PaperOne');
        $response->assertSee('Pulpen Faster C600 Hitam');
    }

    public function test_customer_can_checkout_atk_cart_via_ajax_successfully(): void
    {
        $expectedKertasSubTotal = (float) $this->stokKertas->estimasi_harga * 2;
        $expectedPulpenSubTotal = (float) $this->stokPulpen->estimasi_harga * 5;
        $expectedTotalHarga = $expectedKertasSubTotal + $expectedPulpenSubTotal;

        $items = [
            [
                'stok_id' => $this->stokKertas->stok_id,
                'nama_item' => $this->stokKertas->nama_bahan,
                'kuantitas' => 2,
                'harga_satuan' => $this->stokKertas->estimasi_harga,
                'sub_total' => $expectedKertasSubTotal,
            ],
            [
                'stok_id' => $this->stokPulpen->stok_id,
                'nama_item' => $this->stokPulpen->nama_bahan,
                'kuantitas' => 5,
                'harga_satuan' => $this->stokPulpen->estimasi_harga,
                'sub_total' => $expectedPulpenSubTotal,
            ],
        ];

        $response = $this->actingAs($this->customer)
            ->postJson(route('customer.cart.checkout'), [
                'items' => $items,
                'total_harga' => $expectedTotalHarga,
                'metode_pembayaran' => 'qris',
                'catatan' => 'Mohon disiapkan sebelum jam 2 siang',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'total_harga' => $expectedTotalHarga,
            'metode_pembayaran' => 'QRIS',
        ]);
        $response->assertJsonStructure([
            'status',
            'message',
            'pesanan_id',
            'nomor_nota',
            'kode_antrean',
            'total_harga',
            'metode_pembayaran',
            'redirect_url',
        ]);

        // Assert stock decremented
        $this->assertEquals(18, $this->stokKertas->fresh()->jumlah_stok);
        $this->assertEquals(45, $this->stokPulpen->fresh()->jumlah_stok);

        // Assert pesanan created
        $pesanan = Pesanan::where('pelanggan_id', $this->pelanggan->pelanggan_id)->latest()->first();
        $this->assertNotNull($pesanan);
        $this->assertEquals('online', $pesanan->jenis_pesanan);
        $this->assertEquals('Retail ATK', $pesanan->kategori_layanan);
        $this->assertEquals($expectedTotalHarga, (float) $pesanan->total_harga);
        $this->assertStringContainsString('Kertas HVS A4 70gr PaperOne (2 Rim)', $pesanan->spesifikasi);
        $this->assertStringContainsString('Pulpen Faster C600 Hitam (5 Pcs)', $pesanan->spesifikasi);
        $this->assertStringContainsString('Mohon disiapkan sebelum jam 2 siang', $pesanan->spesifikasi);

        // Assert detail items created
        $this->assertCount(2, $pesanan->detailPesanan);

        // Assert antrean ticket created
        $antrean = AntreanMesin::where('pesanan_id', $pesanan->pesanan_id)->first();
        $this->assertNotNull($antrean);
        $this->assertEquals('siap', $antrean->status_antrean);
        $this->assertEquals('Siap Diambil', $antrean->status_alur);

        // Assert loyalty points allocated for paid order
        $this->assertGreaterThan(50, $this->pelanggan->fresh()->saldo_poin);
    }

    public function test_customer_atk_checkout_recalculates_authoritative_server_prices_and_blocks_tampering(): void
    {
        $expectedKertasSubTotal = (float) $this->stokKertas->estimasi_harga * 2;
        $expectedPulpenSubTotal = (float) $this->stokPulpen->estimasi_harga * 3;
        $expectedTotalHarga = $expectedKertasSubTotal + $expectedPulpenSubTotal;

        $response = $this->actingAs($this->customer)
            ->postJson(route('customer.cart.checkout'), [
                'items' => [
                    [
                        'stok_id' => $this->stokKertas->stok_id,
                        'nama_item' => $this->stokKertas->nama_bahan,
                        'kuantitas' => 2,
                        'harga_satuan' => 1,
                        'sub_total' => 2,
                    ],
                    [
                        'stok_id' => $this->stokPulpen->stok_id,
                        'nama_item' => $this->stokPulpen->nama_bahan,
                        'kuantitas' => 3,
                        'harga_satuan' => 0,
                        'sub_total' => 0,
                    ],
                ],
                'total_harga' => 2,
                'metode_pembayaran' => 'qris',
            ]);

        $response->assertOk();
        $response->assertJson([
            'status' => 'success',
            'total_harga' => $expectedTotalHarga,
        ]);

        $pesanan = Pesanan::with('detailPesanan')->findOrFail($response->json('pesanan_id'));
        $this->assertSame($expectedTotalHarga, (float) $pesanan->total_harga);
        $this->assertEqualsCanonicalizing(
            [$expectedKertasSubTotal, $expectedPulpenSubTotal],
            $pesanan->detailPesanan->pluck('sub_total')->map(fn ($v) => (float) $v)->all()
        );
    }

    public function test_customer_can_checkout_atk_cart_via_form_with_cart_data_json(): void
    {
        $expectedPrice = (float) $this->stokKertas->estimasi_harga;

        $items = [
            [
                'stok_id' => $this->stokKertas->stok_id,
                'nama_item' => $this->stokKertas->nama_bahan,
                'kuantitas' => 1,
                'harga_satuan' => $expectedPrice,
                'sub_total' => $expectedPrice,
            ],
        ];

        $response = $this->actingAs($this->customer)
            ->post(route('customer.cart.checkout'), [
                'cart_data' => json_encode($items),
                'total_harga' => $expectedPrice,
                'metode_pembayaran' => 'tunai',
                'catatan' => 'Bayar tunai di kasir gerai',
            ]);

        $response->assertRedirect(route('customer.home').'#pesanan-saya');
        $response->assertSessionHas('success');

        // Check stock decremented
        $this->assertEquals(19, $this->stokKertas->fresh()->jumlah_stok);

        $pesanan = Pesanan::where('pelanggan_id', $this->pelanggan->pelanggan_id)->latest()->first();
        $this->assertNotNull($pesanan);
        $this->assertEquals($expectedPrice, (float) $pesanan->total_harga);
        $this->assertEquals('TUNAI', $pesanan->metode_pembayaran);
    }

    public function test_checkout_fails_if_stock_is_insufficient(): void
    {
        $this->stokKertas->update(['jumlah_stok' => 2]);

        $items = [
            [
                'stok_id' => $this->stokKertas->stok_id,
                'nama_item' => $this->stokKertas->nama_bahan,
                'kuantitas' => 5, // exceeds available stock 2
                'harga_satuan' => 45000,
                'sub_total' => 225000,
            ],
        ];

        $response = $this->actingAs($this->customer)
            ->postJson(route('customer.cart.checkout'), [
                'items' => $items,
                'total_harga' => 225000,
                'metode_pembayaran' => 'qris',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => 'error',
        ]);
        $response->assertJsonPath('message', fn ($msg) => str_contains($msg, 'melebihi stok yang tersedia'));

        // Stock must not change
        $this->assertEquals(2, $this->stokKertas->fresh()->jumlah_stok);
    }

    public function test_checkout_fails_if_stock_is_zero(): void
    {
        $this->stokPulpen->update(['jumlah_stok' => 0]);

        $items = [
            [
                'stok_id' => $this->stokPulpen->stok_id,
                'nama_item' => $this->stokPulpen->nama_bahan,
                'kuantitas' => 1,
                'harga_satuan' => 4500,
                'sub_total' => 4500,
            ],
        ];

        $response = $this->actingAs($this->customer)
            ->postJson(route('customer.cart.checkout'), [
                'items' => $items,
                'total_harga' => 4500,
                'metode_pembayaran' => 'qris',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'status' => 'error',
        ]);

        // Stock remains 0
        $this->assertEquals(0, $this->stokPulpen->fresh()->jumlah_stok);
    }

    public function test_guest_cannot_access_cart_checkout(): void
    {
        $response = $this->postJson(route('customer.cart.checkout'), [
            'items' => [
                [
                    'stok_id' => $this->stokKertas->stok_id,
                    'nama_item' => $this->stokKertas->nama_bahan,
                    'kuantitas' => 1,
                    'harga_satuan' => 45000,
                    'sub_total' => 45000,
                ],
            ],
            'total_harga' => 45000,
            'metode_pembayaran' => 'qris',
        ]);

        $response->assertStatus(401);
    }

    public function test_admin_pembelian_online_displays_both_printing_and_atk_tables(): void
    {
        // 1. Create a printing order
        $pesananPrint = Pesanan::create([
            'pelanggan_id' => $this->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Rina Maharani',
            'judul_dokumen' => 'Modul Skripsi Bab 1-4',
            'kategori_layanan' => 'Jasa Cetak & Fotocopy',
            'spesifikasi' => 'A4 70gr • Hitam Putih • Jilid Biasa',
            'jenis_pesanan' => 'online',
            'total_harga' => 35000,
            'status_pesanan' => 'proses',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now(),
        ]);

        $antreanPrint = AntreanMesin::create([
            'pesanan_id' => $pesananPrint->pesanan_id,
            'nomor_tiket' => 1,
            'nama_mesin' => 'Mesin Ricoh 2',
            'status_antrean' => 'menunggu',
            'status_alur' => 'Menunggu',
            'estimasi_waktu' => 15,
        ]);

        // 2. Create an ATK retail order
        $pesananAtk = Pesanan::create([
            'pelanggan_id' => $this->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Rina Maharani',
            'judul_dokumen' => 'Beli ATK: Kertas HVS A4 70gr PaperOne (1 Rim)',
            'kategori_layanan' => 'Retail ATK',
            'spesifikasi' => 'Kertas HVS A4 70gr PaperOne (1 Rim)',
            'jenis_pesanan' => 'online',
            'total_harga' => 45000,
            'status_pesanan' => 'siap',
            'metode_pembayaran' => 'QRIS',
            'waktu_pesan' => now(),
        ]);

        $antreanAtk = AntreanMesin::create([
            'pesanan_id' => $pesananAtk->pesanan_id,
            'nomor_tiket' => 2,
            'nama_mesin' => 'Loket Kasir & Rak ATK',
            'status_antrean' => 'siap',
            'status_alur' => 'Siap Diambil',
            'estimasi_waktu' => 5,
        ]);

        // 3. Visit admin antrean index (Pembelian Online)
        $response = $this->actingAs($this->admin)->get(route('admin.antrean.index'));

        $response->assertStatus(200);
        $response->assertSee('Pembelian Online');
        $response->assertSee('Pembelian Khusus Printing (Antrean Workshop)');
        $response->assertSee('Pembelian Khusus ATK (Alat Tulis Kantor)');
        $response->assertSee('section-printing');
        $response->assertSee('section-atk');

        // Check printing item is rendered
        $response->assertSee('Modul Skripsi Bab 1-4');
        $response->assertSee('Mesin Ricoh 2');

        // Check ATK item is rendered in ATK table with handover action column
        $response->assertSee('Tabel Pembelian Retail ATK Online');
        $response->assertSee('Kertas HVS A4 70gr PaperOne (1 Rim)');
        $response->assertSee('Loket Kasir &amp; Rak ATK', false);
        $response->assertSee('AKSI SERAH TERIMA');
        $response->assertSee('Barang Sudah Diambil');
    }

    public function test_admin_can_handover_atk_order_via_serahkan_action(): void
    {
        $pesananAtk = Pesanan::create([
            'pelanggan_id' => $this->pelanggan->pelanggan_id,
            'nama_pemesan' => 'Rina Maharani',
            'judul_dokumen' => 'Beli ATK: Pulpen Faster C600 Hitam (2 Pcs)',
            'kategori_layanan' => 'Retail ATK',
            'spesifikasi' => 'Pulpen Faster C600 Hitam (2 Pcs)',
            'jenis_pesanan' => 'online',
            'total_harga' => 9000,
            'status_pesanan' => 'siap',
            'metode_pembayaran' => 'TUNAI',
            'waktu_pesan' => now(),
        ]);

        $antreanAtk = AntreanMesin::create([
            'pesanan_id' => $pesananAtk->pesanan_id,
            'nomor_tiket' => 3,
            'nama_mesin' => 'Loket Kasir & Rak ATK',
            'status_antrean' => 'siap',
            'status_alur' => 'Siap Diambil',
            'status_pembayaran' => 'belum_lunas',
            'estimasi_waktu' => 5,
        ]);

        // Before handover: customer sees Step 2/3, unpaid cash status, and NOT 'Pesanan Selesai & Siap Diambil di Loket!'
        $custBeforeResponse = $this->actingAs($this->customer)->get(route('customer.home'));
        $custBeforeResponse->assertStatus(200);
        $custBeforeResponse->assertSee('Progres Pesanan ATK');
        $custBeforeResponse->assertSee('Tahap 2 dari 3');
        $custBeforeResponse->assertSee('Bayar &amp; Ambil di Loket', false);
        $custBeforeResponse->assertSee('Belum Lunas');
        $custBeforeResponse->assertSee('Menunggu Pembayaran &amp; Pengambilan di Loket', false);
        $custBeforeResponse->assertDontSee('Pesanan Selesai &amp; Siap Diambil di Loket!', false);
        $custBeforeResponse->assertSee('Barang ATK Anda telah disiapkan oleh kasir. Silakan sebutkan Nomor Nota / Tiket di loket kasir toko Bintaro Sektor 7 untuk mengambil barang.');

        $response = $this->actingAs($this->admin)->post(route('admin.antrean.action', $antreanAtk), [
            'action' => 'serahkan',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $antreanAtk->refresh();
        $pesananAtk->refresh();

        $this->assertEquals('Selesai', $antreanAtk->status_alur);
        $this->assertEquals('selesai', $antreanAtk->status_antrean);
        $this->assertEquals('lunas', $antreanAtk->status_pembayaran);
        $this->assertEquals('selesai', $pesananAtk->status_pesanan);
        $this->assertGreaterThan(50, $this->pelanggan->fresh()->saldo_poin);

        // After handover: admin table displays completed badge and customer sees Step 3/3 'Selesai' message for Retail ATK
        $adminAfterResponse = $this->actingAs($this->admin)->get(route('admin.antrean.index'));
        $adminAfterResponse->assertStatus(200);
        $adminAfterResponse->assertSee('✓ Transaksi Selesai');

        $custAfterResponse = $this->actingAs($this->customer)->get(route('customer.home'));
        $custAfterResponse->assertStatus(200);
        $custAfterResponse->assertSee('Tahap 3 dari 3');
        $custAfterResponse->assertSee('Pesanan ATK Selesai &amp; Sudah Diambil!', false);
        $custAfterResponse->assertSee('Lunas');
        $custAfterResponse->assertSee('Pesanan ATK telah selesai diambil di loket kasir. Terima kasih telah berbelanja di Matahari Fotocopy!');
    }

    public function test_unpaid_cash_atk_order_is_excluded_from_revenue_reports_until_handover(): void
    {
        $expectedPrice = (float) $this->stokKertas->estimasi_harga;
        $expectedFormatted = number_format($expectedPrice, 0, ',', '.');
        $expectedRawInt = (string) (int) $expectedPrice;

        // 1. Pelanggan checkout keranjang ATK dengan metode Bayar di Kasir (tunai)
        $checkoutRes = $this->actingAs($this->customer)->postJson(route('customer.cart.checkout'), [
            'items' => [
                [
                    'stok_id' => $this->stokKertas->stok_id,
                    'nama_item' => $this->stokKertas->nama_bahan,
                    'kuantitas' => 1,
                    'harga_satuan' => $expectedPrice,
                    'sub_total' => $expectedPrice,
                ],
            ],
            'total_harga' => $expectedPrice,
            'metode_pembayaran' => 'tunai',
            'catatan' => 'Bayar tunai saat ambil di loket',
        ]);

        $checkoutRes->assertStatus(200);
        $pesanan = Pesanan::findOrFail($checkoutRes->json('pesanan_id'));
        $antrean = AntreanMesin::where('pesanan_id', $pesanan->pesanan_id)->firstOrFail();
        $nomorNota = $pesanan->nomor_nota;

        $this->assertSame('belum_lunas', $antrean->status_pembayaran);

        // 2. Sebelum diserahkan: seluruh laporan pendapatan & dashboard belum mengakui nominal maupun nota tersebut
        $laporanBefore = $this->actingAs($this->admin)->get(route('admin.laporan.index'));
        $laporanBefore->assertStatus(200);
        $laporanBefore->assertViewHas('totalPesananOmzet', 0.0);
        $laporanBefore->assertDontSee($nomorNota);
        $laporanBefore->assertDontSee('Rp '.$expectedFormatted);

        $transaksiBefore = $this->actingAs($this->admin)->get(route('admin.laporan.transaksi'));
        $transaksiBefore->assertStatus(200);
        $transaksiBefore->assertViewHas('totalOmzet', 0.0);
        $transaksiBefore->assertDontSee($nomorNota);
        $transaksiBefore->assertDontSee('Rp '.$expectedFormatted);

        $exportBefore = $this->actingAs($this->admin)->get(route('admin.laporan.export'));
        $exportBefore->assertStatus(200);
        $csvBefore = $exportBefore->streamedContent();
        $this->assertStringNotContainsString($nomorNota, $csvBefore);
        $this->assertStringNotContainsString($expectedRawInt, $csvBefore);

        $dashboardBefore = $this->actingAs($this->admin)->getJson(route('admin.dashboard.live-data'));
        $dashboardBefore->assertStatus(200);
        $this->assertEquals(0, (float) $dashboardBefore->json('stats.pendapatan_shift'));
        $this->assertEquals(0, (float) $dashboardBefore->json('stats.pembayaran.tunai'));

        // 3. Admin mengklik "Barang Sudah Diambil" (action = serahkan) -> status_pembayaran = lunas
        $handoverRes = $this->actingAs($this->admin)->postJson(route('admin.antrean.action', $antrean), [
            'action' => 'serahkan',
        ]);
        $handoverRes->assertStatus(200);
        $this->assertSame('lunas', $antrean->fresh()->status_pembayaran);
        $this->assertSame('selesai', $pesanan->fresh()->status_pesanan);

        // 4. Sesudah diserahkan: seluruh laporan pendapatan, transaksi, ekspor CSV, dan dashboard mengakui harga server
        $laporanAfter = $this->actingAs($this->admin)->get(route('admin.laporan.index'));
        $laporanAfter->assertStatus(200);
        $laporanAfter->assertViewHas('totalPesananOmzet', $expectedPrice);
        $laporanAfter->assertSee($nomorNota);
        $laporanAfter->assertSee($expectedFormatted);

        $transaksiAfter = $this->actingAs($this->admin)->get(route('admin.laporan.transaksi'));
        $transaksiAfter->assertStatus(200);
        $transaksiAfter->assertViewHas('totalOmzet', $expectedPrice);
        $transaksiAfter->assertSee($nomorNota);
        $transaksiAfter->assertSee($expectedFormatted);

        $exportAfter = $this->actingAs($this->admin)->get(route('admin.laporan.export'));
        $exportAfter->assertStatus(200);
        $csvAfter = $exportAfter->streamedContent();
        $this->assertStringContainsString($nomorNota, $csvAfter);
        $this->assertStringContainsString($expectedRawInt, $csvAfter);

        $dashboardAfter = $this->actingAs($this->admin)->getJson(route('admin.dashboard.live-data'));
        $dashboardAfter->assertStatus(200);
        $this->assertEquals($expectedPrice, (float) $dashboardAfter->json('stats.pendapatan_shift'));
        $this->assertEquals($expectedPrice, (float) $dashboardAfter->json('stats.pembayaran.tunai'));
    }
}
