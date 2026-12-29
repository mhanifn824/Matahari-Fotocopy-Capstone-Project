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

    public function test_store_member_rejects_admin_phone_and_duplicate_active_member_without_500(): void
    {
        // 1. Phone belonging to admin/staff must be rejected with 422
        $adminPhoneRes = $this->actingAs($this->admin)->postJson(route('admin.member.store'), [
            'nama' => 'Coba Pakai Nomor Admin',
            'nomor_telepon' => $this->admin->nomor_telepon,
            'kategori_member' => 'Member Umum',
        ]);

        $adminPhoneRes->assertUnprocessable();
        $adminPhoneRes->assertJson([
            'status' => 'error',
            'message' => 'Nomor WhatsApp tersebut terdaftar pada akun staf/admin.',
        ]);

        // 2. First registration for a customer phone succeeds and records initial ProgramLoyalitas log
        $firstRes = $this->actingAs($this->admin)->postJson(route('admin.member.store'), [
            'nama' => 'Member Aktif Pertama',
            'nomor_telepon' => '0819-2222-3333',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 50,
        ]);
        $firstRes->assertOk();
        $createdPelangganId = $firstRes->json('member.pelanggan_id');

        $this->assertDatabaseHas('program_loyalitas', [
            'pelanggan_id' => $createdPelangganId,
            'jumlah_poin_masuk' => 50,
            'jumlah_poin_keluar' => 0,
        ]);

        // 3. Duplicate registration for same phone returns 422 instead of HTTP 500
        $dupRes = $this->actingAs($this->admin)->postJson(route('admin.member.store'), [
            'nama' => 'Member Duplikat',
            'nomor_telepon' => '0819-2222-3333',
            'kategori_member' => 'Member Umum',
        ]);

        $dupRes->assertUnprocessable();
        $dupRes->assertJson([
            'status' => 'error',
            'message' => 'Nomor WhatsApp tersebut sudah terdaftar sebagai member aktif.',
        ]);
    }

    public function test_store_member_generates_non_colliding_kode_member_after_row_deletion(): void
    {
        $user1 = User::create([
            'nama' => 'Member Satu',
            'email' => 'member1@example.com',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '0811-1000-0001',
            'role' => 'user',
        ]);
        $p1 = Pelanggan::create([
            'user_id' => $user1->user_id,
            'kode_member' => 'MTH-0001',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 50,
        ]);

        $user2 = User::create([
            'nama' => 'Member Dua',
            'email' => 'member2@example.com',
            'password' => Hash::make('12345'),
            'nomor_telepon' => '0811-1000-0002',
            'role' => 'user',
        ]);
        Pelanggan::create([
            'user_id' => $user2->user_id,
            'kode_member' => 'MTH-0002',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 50,
        ]);

        // Delete row 1 so Pelanggan::count() becomes 1 while MTH-0002 already exists
        $p1->delete();

        $res = $this->actingAs($this->admin)->postJson(route('admin.member.store'), [
            'nama' => 'Member Tiga',
            'nomor_telepon' => '0811-1000-0003',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 50,
        ]);

        $res->assertOk();
        $this->assertSame('MTH-0003', $res->json('member.kode_member'));
    }

    public function test_member_index_kpi_counts_hadiah_terklaim_without_double_counting(): void
    {
        $pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-KPI-01',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 200,
            'total_kunjungan' => 5,
            'hadiah_terklaim_count' => 0,
        ]);

        $this->actingAs($this->admin)->postJson(route('admin.member.klaim-hadiah'), [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Gratis 5 Halaman Warna',
            'tipe_klaim' => 'Milestone 5x',
            'poin_tukar' => 0,
        ])->assertOk();

        // Exactly 1 LogKlaimHadiah exists; hadiah_terklaim_count is also 1 -> KPI must be 1, NOT 2
        $page = $this->actingAs($this->admin)->get(route('admin.member.index'));
        $page->assertOk();
        $page->assertViewHas('hadiahTerklaim', 1);
    }

    public function test_store_klaim_hadiah_validates_milestone_eligibility_and_point_balance(): void
    {
        $pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-KLAIM-01',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 120,
            'total_kunjungan' => 2,
            'hadiah_terklaim_count' => 0,
        ]);

        // 1. Milestone claim with only 2 visits (< 3) must be rejected
        $milestoneFail = $this->actingAs($this->admin)->postJson(route('admin.member.klaim-hadiah'), [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Gratis Jilid Lakban / Map',
            'tipe_klaim' => 'Milestone 3x',
            'poin_tukar' => 0,
        ]);
        $milestoneFail->assertUnprocessable();
        $milestoneFail->assertJson([
            'status' => 'error',
            'message' => 'Member belum memenuhi syarat kunjungan untuk klaim hadiah milestone.',
        ]);

        // 2. Point exchange exceeding saldo_poin must be rejected
        $pointFail = $this->actingAs($this->admin)->postJson(route('admin.member.klaim-hadiah'), [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Voucher Cetak Rp 10.000',
            'tipe_klaim' => 'Tukar Poin',
            'poin_tukar' => 200,
        ]);
        $pointFail->assertUnprocessable();
        $pointFail->assertJson([
            'status' => 'error',
            'message' => 'Saldo poin member tidak mencukupi untuk penukaran ini.',
        ]);
        $this->assertSame(120, $pelanggan->fresh()->saldo_poin);

        // 3. Valid point exchange deducts saldo_poin via ProgramLoyalitas::tukarVoucher and logs outgoing points
        $pointOk = $this->actingAs($this->admin)->postJson(route('admin.member.klaim-hadiah'), [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Gratis Jilid Lakban / Map',
            'tipe_klaim' => 'Tukar 100 Poin',
            'poin_tukar' => 100,
        ]);
        $pointOk->assertOk();
        $this->assertSame(20, $pelanggan->fresh()->saldo_poin);
        $this->assertDatabaseHas('program_loyalitas', [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'jumlah_poin_masuk' => 0,
            'jumlah_poin_keluar' => 100,
        ]);
        $this->assertDatabaseHas('log_klaim_hadiah', [
            'pelanggan_id' => $pelanggan->pelanggan_id,
            'nama_hadiah' => 'Gratis Jilid Lakban / Map',
        ]);
    }

    public function test_pelanggan_progress_info_under_five_visits_is_accurate(): void
    {
        $unclaimed1 = new Pelanggan(['total_kunjungan' => 1, 'hadiah_terklaim_count' => 0]);
        $info1 = $unclaimed1->progress_info;
        $this->assertSame(3, $info1['target']);
        $this->assertSame(33.0, (float) $info1['percent']);
        $this->assertSame('Kurang 2x kunjungan lagi untuk hadiah pertama', $info1['sub']);
        $this->assertSame('1/3', $info1['target_badge']);
        $this->assertFalse($info1['is_claimable']);

        $unclaimed3 = new Pelanggan(['total_kunjungan' => 3, 'hadiah_terklaim_count' => 0]);
        $info3 = $unclaimed3->progress_info;
        $this->assertSame(3, $info3['target']);
        $this->assertSame(100, $info3['percent']);
        $this->assertSame('Tercapai Kunjungan ke-3!', $info3['sub']);
        $this->assertSame('3/3 SELESAI', $info3['target_badge']);
        $this->assertTrue($info3['is_claimable']);

        $claimed3 = new Pelanggan(['total_kunjungan' => 3, 'hadiah_terklaim_count' => 1]);
        $infoClaimed3 = $claimed3->progress_info;
        $this->assertSame(5, $infoClaimed3['target']);
        $this->assertSame(60.0, (float) $infoClaimed3['percent']);
        $this->assertSame('Kurang 2x lagi dapat Gratis 5 Hlm Warna', $infoClaimed3['sub']);
        $this->assertSame('3/5', $infoClaimed3['target_badge']);
        $this->assertFalse($infoClaimed3['is_claimable']);
    }

    public function test_member_tambah_poin_uses_unified_tier_names_and_member_tukar_poin_enforces_minimum_100(): void
    {
        $pelanggan = Pelanggan::create([
            'user_id' => $this->customer->user_id,
            'kode_member' => 'MTH-TIER-UNI',
            'kategori_member' => 'Member Umum',
            'saldo_poin' => 50,
            'total_kunjungan' => 4,
            'loyalty_tier' => 'Pemula',
        ]);

        // Detail page renders raised presets 100/200/350/750
        $detailPage = $this->actingAs($this->admin)->get(route('admin.member.detail', $pelanggan->pelanggan_id));
        $detailPage->assertOk();
        $detailPage->assertSee('100|Gratis Jilid Lakban / Map');
        $detailPage->assertSee('200|Voucher Cetak Rp 10.000');
        $detailPage->assertSee('350|Voucher Cetak Rp 25.000');
        $detailPage->assertSee('750|Flashdisk Sandisk 32GB');

        // Attempting to redeem 50 welcome points directly must fail validation (min: 100)
        $redeemLow = $this->actingAs($this->admin)->post(route('admin.member.tukar-poin', $pelanggan->pelanggan_id), [
            'jumlah_poin' => 50,
            'nama_reward' => 'Voucher Cetak Rp 25.000',
        ]);
        $redeemLow->assertSessionHasErrors('jumlah_poin');
        $this->assertSame(50, $pelanggan->fresh()->saldo_poin);

        // 4 -> 5 visits upgrades to 'Reguler' (not 'Tier Reguler')
        $this->actingAs($this->admin)->post(route('admin.member.tambah-poin', $pelanggan->pelanggan_id), [
            'jumlah_poin' => 60,
        ])->assertRedirect(route('admin.member.detail', $pelanggan->pelanggan_id));
        $this->assertSame('Reguler', $pelanggan->fresh()->loyalty_tier);

        // 9 -> 10 visits upgrades to 'Emas' (not 'Tier Emas')
        $pelanggan->update(['total_kunjungan' => 9]);
        $this->actingAs($this->admin)->post(route('admin.member.tambah-poin', $pelanggan->pelanggan_id), [
            'jumlah_poin' => 10,
        ])->assertRedirect(route('admin.member.detail', $pelanggan->pelanggan_id));
        $this->assertSame('Emas', $pelanggan->fresh()->loyalty_tier);

        // 19 -> 20 visits upgrades to 'VIP Platinum' (not 'VIP Club')
        $pelanggan->update(['total_kunjungan' => 19]);
        $this->actingAs($this->admin)->post(route('admin.member.tambah-poin', $pelanggan->pelanggan_id), [
            'jumlah_poin' => 10,
        ])->assertRedirect(route('admin.member.detail', $pelanggan->pelanggan_id));
        $this->assertSame('VIP Platinum', $pelanggan->fresh()->loyalty_tier);

        // Now with 130 points, redeeming 100 points succeeds
        $redeemOk = $this->actingAs($this->admin)->post(route('admin.member.tukar-poin', $pelanggan->pelanggan_id), [
            'jumlah_poin' => 100,
            'nama_reward' => 'Gratis Jilid Lakban / Map',
        ]);
        $redeemOk->assertRedirect(route('admin.member.detail', $pelanggan->pelanggan_id));
        $redeemOk->assertSessionHas('success');
        $this->assertSame(30, $pelanggan->fresh()->saldo_poin);
    }
}
