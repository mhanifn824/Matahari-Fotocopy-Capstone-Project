<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use ReflectionMethod;
use Tests\TestCase;

class AdminMemberTest extends TestCase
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

    protected function tearDown(): void
    {
        $filePath = storage_path('app/loyalty_program_config.json');
        if (file_exists($filePath)) {
            @unlink($filePath);
        }

        parent::tearDown();
    }

    public function test_admin_member_page_renders_successfully_for_authenticated_admin(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.member.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Member & Program Hadiah Kunjungan', false);
        $response->assertSee('TOTAL MEMBER AKTIF');
        $response->assertSee('HADIAH TERKLAIM');
        $response->assertSee('MEMBER PALING LOYAL');
        $response->assertSee('TOTAL POIN BEREDAR');
        $response->assertSee('Program Hadiah Stamp Kunjungan');
        $response->assertSee('Log Klaim Hadiah Hari Ini');
        $response->assertSee('Scan Member Card / QR WA');
    }

    public function test_guest_and_non_admin_cannot_access_admin_member(): void
    {
        $guestResponse = $this->get(route('admin.member.index'));
        $guestResponse->assertRedirect(route('login'));

        $userResponse = $this->actingAs($this->customer)->get(route('admin.member.index'));
        $userResponse->assertRedirect(route('customer.dashboard'));
    }

    public function test_admin_can_register_new_member(): void
    {
        $payload = [
            'nama' => 'Bayu Wicaksono',
            'nomor_telepon' => '0819-8765-4321',
            'kategori_member' => 'Mahasiswa UPJ/STAN',
            'instansi_detail' => 'Mahasiswa S1 Informatika',
            'badge_label' => 'UPJ BINTARO',
            'saldo_poin' => 50,
        ];

        $response = $this->actingAs($this->admin)->postJson(route('admin.member.store'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $this->assertDatabaseHas('users', [
            'nama' => 'Bayu Wicaksono',
            'nomor_telepon' => '0819-8765-4321',
        ]);

        $this->assertDatabaseHas('pelanggan', [
            'kategori_member' => 'Mahasiswa UPJ/STAN',
            'instansi_detail' => 'Mahasiswa S1 Informatika',
            'badge_label' => 'UPJ BINTARO',
        ]);
    }

    public function test_admin_can_claim_member_reward(): void
    {
        $user = User::create([
            'nama' => 'Agus Priyono',
            'email' => 'agus@example.com',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '0812-7777-8888',
            'role' => 'user',
        ]);

        $pelanggan = Pelanggan::create([
            'user_id' => $user->user_id,
            'kode_member' => 'MTH-9901',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 500,
            'total_kunjungan' => 10,
            'hadiah_terklaim_count' => 0,
        ]);

        $payload = [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Voucher Cetak Rp 25.000',
            'tipe_klaim' => 'Milestone 10x',
            'poin_tukar' => 0,
        ];

        $response = $this->actingAs($this->admin)->postJson(route('admin.member.klaim-hadiah'), $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
        ]);

        $pelanggan->refresh();
        $this->assertEquals(1, $pelanggan->hadiah_terklaim_count);

        $this->assertDatabaseHas('log_klaim_hadiah', [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Voucher Cetak Rp 25.000',
            'tipe_klaim' => 'Milestone 10x',
        ]);
    }

    public function test_admin_can_scan_and_lookup_member(): void
    {
        $user = User::create([
            'nama' => 'Rina Melati',
            'email' => 'rina@example.com',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '0813-5555-6666',
            'role' => 'user',
        ]);

        Pelanggan::create([
            'user_id' => $user->user_id,
            'kode_member' => 'MTH-7788',
            'kategori_member' => 'Instansi/Dosen',
            'instansi_detail' => 'Dosen Teknik',
            'saldo_poin' => 300,
            'total_kunjungan' => 5,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('admin.member.scan-ajax', ['code' => 'MTH-7788']));

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'member' => [
                'nama' => 'Rina Melati',
                'kode_member' => 'MTH-7788',
            ],
        ]);
    }

    public function test_admin_can_update_loyalty_program_config(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.member.update-program-hadiah'), [
            'poin_dasar_transaksi' => 1,
            'kelipatan_nominal_bonus' => 10000,
            'stamp_per_transaksi' => 2,
            'masa_berlaku_bulan' => 6,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $filePath = storage_path('app/loyalty_program_config.json');
        $this->assertFileExists($filePath);
        $data = json_decode((string) file_get_contents($filePath), true);
        $this->assertSame(1, $data['poin_dasar_transaksi']);
        $this->assertSame(10000, $data['kelipatan_nominal_bonus']);
        $this->assertSame(2, $data['stamp_per_transaksi']);
        $this->assertSame(6, $data['masa_berlaku_bulan']);
    }

    public function test_loyalty_point_allocation_follows_tiered_rules(): void
    {
        $pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-TEST',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 0,
        ]);

        $controller = app(DashboardController::class);
        $method = new ReflectionMethod(DashboardController::class, 'allocateLoyaltyPointsForOrder');

        // Belanja < 10k => 1 poin
        $p1 = new Pesanan(['pelanggan_id' => $pelanggan->pelanggan_id, 'total_harga' => 5000]);
        $this->assertSame(1, $method->invoke($controller, $p1));

        // Belanja pas 10k => 1 poin
        $p2 = new Pesanan(['pelanggan_id' => $pelanggan->pelanggan_id, 'total_harga' => 10000]);
        $this->assertSame(1, $method->invoke($controller, $p2));

        // Belanja > 10k (misal 12.000) => 2 poin
        $p3 = new Pesanan(['pelanggan_id' => $pelanggan->pelanggan_id, 'total_harga' => 12000]);
        $this->assertSame(2, $method->invoke($controller, $p3));

        // Belanja > 20k (misal 25.000) => 3 poin
        $p4 = new Pesanan(['pelanggan_id' => $pelanggan->pelanggan_id, 'total_harga' => 25000]);
        $this->assertSame(3, $method->invoke($controller, $p4));

        // Belanja > 30k (misal 35.000) => 4 poin
        $p5 = new Pesanan(['pelanggan_id' => $pelanggan->pelanggan_id, 'total_harga' => 35000]);
        $this->assertSame(4, $method->invoke($controller, $p5));
    }

    public function test_paid_member_transaction_increments_visits_spending_and_updates_loyalty_tier_once(): void
    {
        $pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-TIER-01',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 10,
            'total_kunjungan' => 4,
            'total_belanja' => 100000,
            'loyalty_tier' => 'Pemula',
        ]);

        $response = $this->actingAs($this->admin)->postJson(route('admin.walkin.checkout'), [
            'nama_pemesan' => $this->customer->nama,
            'tipe_pelanggan' => 'Member Umum',
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'items' => [
                [
                    'nama_item' => 'Print Dokumen A4 H/P',
                    'kuantitas' => 50,
                    'harga_satuan' => 500,
                    'sub_total' => 25000,
                ],
            ],
            'subtotal' => 25000,
            'diskon' => 0,
            'total_harga' => 25000,
            'metode_pembayaran' => 'QRIS',
        ]);

        $response->assertStatus(200);

        $pelanggan->refresh();
        $this->assertSame(13, $pelanggan->saldo_poin); // 10 + 3 poin (> 20k)
        $this->assertSame(5, $pelanggan->total_kunjungan); // 4 + 1 kunjungan
        $this->assertEquals(125000.0, (float) $pelanggan->total_belanja);
        $this->assertSame('Reguler', $pelanggan->loyalty_tier); // 5 >= 5 => Reguler
        $this->assertNotNull($pelanggan->terakhir_kunjungan);

        $pesanan = Pesanan::where('pelanggan_id', $pelanggan->pelanggan_id)->latest('pesanan_id')->firstOrFail();
        $this->assertTrue($pesanan->poin_teralokasi);

        // Calling allocation a second time for the same Pesanan must be idempotent (return 0)
        $controller = app(DashboardController::class);
        $method = new ReflectionMethod(DashboardController::class, 'allocateLoyaltyPointsForOrder');
        $this->assertSame(0, $method->invoke($controller, $pesanan));
        $this->assertSame(13, $pelanggan->fresh()->saldo_poin);
        $this->assertSame(5, $pelanggan->fresh()->total_kunjungan);
    }

    public function test_admin_can_export_members_as_csv(): void
    {
        Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-EXP-01',
            'kategori_member' => 'Mahasiswa UPJ/STAN',
            'saldo_poin' => 120,
            'total_kunjungan' => 12,
            'total_belanja' => 275000,
            'loyalty_tier' => 'Emas',
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.member.export'));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=Data_Member_Matahari_Fotocopy_', (string) $response->headers->get('Content-Disposition'));

        $csvContent = $response->streamedContent();
        $this->assertStringContainsString('Kode Member', $csvContent);
        $this->assertStringContainsString('MTH-EXP-01', $csvContent);
        $this->assertStringContainsString('Rian Pratama', $csvContent);
        $this->assertStringContainsString('Emas', $csvContent);
    }
}
