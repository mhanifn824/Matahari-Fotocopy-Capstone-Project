<?php

namespace Tests\Feature;

use App\Models\InventarisStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStokTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $customer;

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
            'nama' => 'Rian Pratama',
            'email' => 'rian@example.com',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '0812-9876-5432',
            'role' => 'user',
        ]);
    }

    public function test_admin_stok_page_renders_successfully_for_authenticated_admin(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stok.index'));

        $response->assertStatus(200);
        $response->assertSee('Stok Bahan & Barang Toko', false);
        $response->assertDontSee('GUDANG UTAMA BINTARO');
        $response->assertSee('Catat Bahan Masuk');
        $response->assertSee('Tambah Item Baru');
        $response->assertSee('TOTAL ITEM TERDAFTAR');
        $response->assertSee('STOK AMAN');
        $response->assertSee('STOK MENIPIS');
        $response->assertSee('STOK KRITIS / HABIS');
        $response->assertSee('Daftar Stok Bahan');
        $response->assertSee('Riwayat Bahan Masuk Terbaru');
    }

    public function test_guest_and_non_admin_cannot_access_admin_stok(): void
    {
        $guestResponse = $this->get(route('admin.stok.index'));
        $guestResponse->assertRedirect(route('login'));

        $userResponse = $this->actingAs($this->customer)->get(route('admin.stok.index'));
        $userResponse->assertRedirect(route('customer.dashboard'));
    }

    public function test_admin_stok_live_data_returns_accurate_json_payload(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stok.live-data'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'status',
            'stats' => [
                'total',
                'aman',
                'menipis',
                'kritis',
            ],
            'items',
        ]);
    }

    public function test_catat_bahan_masuk_records_delivery_and_increments_inventory(): void
    {
        $item = InventarisStok::create([
            'nama_bahan' => 'Kertas Glossy Premium',
            'kode_bahan' => 'K-GLS-01',
            'kategori' => 'Kertas Khusus',
            'jumlah_stok' => 5,
            'satuan' => 'Rim',
            'batas_minimum' => 3,
            'kapasitas_maksimal' => 20,
        ]);

        $payload = [
            'stok_id' => $item->stok_id,
            'no_surat_jalan' => 'SJ-2026-TEST-99',
            'mitra_supplier' => 'CV Sumber Kertas Nusantara',
            'jumlah_masuk' => 10,
            'satuan' => 'Rim',
        ];

        $response = $this->actingAs($this->admin)->postJson(route('admin.stok.catat-masuk'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $item->refresh();
        $this->assertEquals(15, $item->jumlah_stok);

        $this->assertDatabaseHas('riwayat_bahan_masuk', [
            'stok_id' => $item->stok_id,
            'no_surat_jalan' => 'SJ-2026-TEST-99',
            'mitra_supplier' => 'CV Sumber Kertas Nusantara',
            'jumlah_masuk' => 10,
        ]);
    }

    public function test_quick_add_stok_increments_inventory_stock_by_one_unit(): void
    {
        $item = InventarisStok::create([
            'nama_bahan' => 'Toner TN-324 Black',
            'kode_bahan' => 'T-KON-BK',
            'kategori' => 'Tinta & Toner',
            'jumlah_stok' => 1,
            'satuan' => 'Tabung',
            'batas_minimum' => 2,
            'kapasitas_maksimal' => 10,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.stok.quick-add', ['stok' => $item->stok_id]), [
            'jumlah' => 2,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $item->refresh();
        $this->assertEquals(3, $item->jumlah_stok);
    }

    public function test_tambah_item_baru_creates_new_inventory_record(): void
    {
        $payload = [
            'nama_bahan' => 'Tinta Cyan Epson L-Series',
            'kode_bahan' => 'T-EP-CYAN',
            'kategori' => 'Tinta & Toner',
            'gramatur_detail' => '70ml • Botol Original 003',
            'jumlah_stok' => 8,
            'satuan' => 'Botol',
            'batas_minimum' => 3,
            'kapasitas_maksimal' => 25,
        ];

        $response = $this->actingAs($this->admin)->postJson(route('admin.stok.tambah-item'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $this->assertDatabaseHas('inventaris_stok', [
            'kode_bahan' => 'T-EP-CYAN',
            'nama_bahan' => 'Tinta Cyan Epson L-Series',
            'jumlah_stok' => 8,
            'satuan' => 'Botol',
        ]);
    }

    public function test_tambah_item_baru_with_uploaded_image_saves_image_to_stok_folder(): void
    {
        $fakeImage = UploadedFile::fake()->image('test_product.png', 100, 100);

        $payload = [
            'nama_bahan' => 'Kertas Foto Glossy A4',
            'kode_bahan' => 'K-FOTO-A4',
            'kategori' => 'Kertas Khusus',
            'gramatur_detail' => '230gsm Glossy Print',
            'jumlah_stok' => 15,
            'satuan' => 'Pak',
            'batas_minimum' => 3,
            'kapasitas_maksimal' => 30,
            'gambar' => $fakeImage,
        ];

        $response = $this->actingAs($this->admin)->post(route('admin.stok.tambah-item'), $payload);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('inventaris_stok', [
            'kode_bahan' => 'K-FOTO-A4',
            'nama_bahan' => 'Kertas Foto Glossy A4',
        ]);

        $savedImagePath = public_path('images/stok/k-foto-a4.png');
        $this->assertFileExists($savedImagePath);

        // Clean up test file
        if (file_exists($savedImagePath)) {
            unlink($savedImagePath);
        }
    }

    public function test_customer_can_access_customer_home_page(): void
    {
        $response = $this->actingAs($this->customer)->get(route('customer.home'));

        $response->assertStatus(200);
        $response->assertSee('Home');
        $response->assertSee('Cetak Cepat, Hasil Presisi');
        $response->assertSee('Katalog Alat Tulis (ATK)');
    }

    public function test_update_batas_minimum_updates_inventory_threshold_and_validates_input(): void
    {
        $item = InventarisStok::create([
            'nama_bahan' => 'Kertas HVS F4 75gr',
            'kode_bahan' => 'K-F4-75-TST',
            'kategori' => 'Kertas',
            'jumlah_stok' => 15,
            'satuan' => 'Rim',
            'batas_minimum' => 3,
            'kapasitas_maksimal' => 30,
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.stok.update-min', ['stok' => $item->stok_id]), [
            'batas_minimum' => 8,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);
        $this->assertSame(8, $item->fresh()->batas_minimum);

        $invalidResponse = $this->actingAs($this->admin)->postJson(route('admin.stok.update-min', ['stok' => $item->stok_id]), [
            'batas_minimum' => 0,
        ]);

        $invalidResponse->assertStatus(422);
        $invalidResponse->assertJsonValidationErrors(['batas_minimum']);
        $this->assertSame(8, $item->fresh()->batas_minimum);
    }

    public function test_restocking_standard_item_persists_after_reloading_stok_and_walkin_pages(): void
    {
        $initialResponse = $this->actingAs($this->admin)->get(route('admin.stok.index'));
        $initialResponse->assertStatus(200);
        $initialResponse->assertSee('7 Kategori Material Operasional');
        $initialResponse->assertSee('Alat Tulis &amp; Koreksi', false);
        $initialResponse->assertSee('Ordner &amp; Filing Document', false);
        $initialResponse->assertSee('Perlengkapan Packing &amp; Jilid', false);

        $kalkir = InventarisStok::where('kode_bahan', 'K-KLK-A3')->firstOrFail();
        $this->assertSame(0, $kalkir->jumlah_stok);

        // Verify Kritis / Habis filter works on both stok index and live-data endpoint
        $this->actingAs($this->admin)
            ->get(route('admin.stok.index', ['status' => 'Kritis / Habis']))
            ->assertStatus(200)
            ->assertSee('K-KLK-A3');

        $this->actingAs($this->admin)
            ->getJson(route('admin.stok.live-data', ['status' => 'Kritis / Habis']))
            ->assertStatus(200)
            ->assertJsonFragment(['kode_bahan' => 'K-KLK-A3']);

        // Restock K-KLK-A3 (+10 Lembar) and update batas_minimum to 5
        $this->actingAs($this->admin)
            ->post(route('admin.stok.catat-masuk'), [
                'stok_id' => $kalkir->stok_id,
                'no_surat_jalan' => 'SJ-2026-KALKIR-01',
                'jumlah_masuk' => 10,
                'satuan' => 'Lembar',
                'mitra_supplier' => 'CV Sinar Abadi Bintaro',
            ])
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->postJson(route('admin.stok.update-min', ['stok' => $kalkir->stok_id]), [
                'batas_minimum' => 5,
            ])
            ->assertStatus(200);

        // Reload both /admin/stok and /admin/walk-in (both trigger ensureInventoryItemsExist())
        $reloadedStok = $this->actingAs($this->admin)->get(route('admin.stok.index'));
        $reloadedStok->assertStatus(200);
        $reloadedStok->assertDontSee('Kertas Kalkir A3 (0 Lembar)');
        $reloadedStok->assertSee('Tidak ada bahan habis');

        $this->actingAs($this->admin)
            ->get(route('admin.walkin.index'))
            ->assertStatus(200);

        // Verify persisted values in database were NOT overwritten back to demo defaults
        $kalkir->refresh();
        $this->assertSame(10, $kalkir->jumlah_stok);
        $this->assertSame(5, $kalkir->batas_minimum);
        $this->assertNotNull($kalkir->terakhir_restock);
        $this->assertTrue($kalkir->terakhir_restock->isToday());

        $this->assertDatabaseHas('inventaris_stok', [
            'kode_bahan' => 'K-KLK-A3',
            'jumlah_stok' => 10,
            'batas_minimum' => 5,
        ]);
    }

    public function test_admin_can_export_stok_as_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.stok.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=Data_Stok_Matahari_Fotocopy_', (string) $response->headers->get('Content-Disposition'));

        $csvContent = $response->streamedContent();
        $this->assertStringContainsString('"Kode Bahan","Nama Bahan",Kategori,"Sisa Stok",Satuan,"Batas Minimum",Status,"Terakhir Restock"', $csvContent);
        $this->assertStringContainsString('K-KLK-A3', $csvContent);
    }
}
