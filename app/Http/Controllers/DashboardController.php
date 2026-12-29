<?php

namespace App\Http\Controllers;

use App\Models\AntreanMesin;
use App\Models\BerkasDokumen;
use App\Models\DetailPesanan;
use App\Models\InventarisStok;
use App\Models\LaporanOmzet;
use App\Models\LogKlaimHadiah;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\ProdukLayanan;
use App\Models\ProgramLoyalitas;
use App\Models\RiwayatBahanMasuk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    /**
     * Display the Admin & Cashier dashboard.
     */
    public function admin(): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $stats = $this->calculateDashboardStats();

        $activeQueues = AntreanMesin::with(['pesanan.pelanggan.user', 'pesanan.detailPesanan.produkLayanan'])
            ->where('status_antrean', '!=', 'selesai')
            ->orderBy('nomor_tiket', 'asc')
            ->take(10)
            ->get();

        $inventoryAlerts = InventarisStok::whereColumn('jumlah_stok', '<=', 'batas_minimum')->get();
        $inventoryItems = InventarisStok::orderBy('nama_bahan', 'asc')->get();
        $products = ProdukLayanan::where('status_aktif', true)->get();

        return view('admin.dashboard', compact(
            'user',
            'stats',
            'activeQueues',
            'inventoryAlerts',
            'inventoryItems',
            'products'
        ));
    }

    /**
     * Display the Machine & Workshop Queue Management page.
     */
    public function antreanIndex(Request $request): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $activeSection = $request->query('section', 'printing');
        $filter = $request->query('tab', 'masuk');
        if ($filter === 'semua') {
            $filter = 'masuk';
        }
        $search = $request->query('q', '');

        $workshopData = $this->calculateWorkshopStats();

        // 1. Pembelian Khusus Printing (Antrean Cetak & Workshop - Excludes Retail ATK)
        $basePrintingQuery = AntreanMesin::with([
            'pesanan.pelanggan.user',
            'pesanan.detailPesanan.produkLayanan',
            'pesanan.detailPesanan.berkasDokumen',
        ])->where(function ($q) {
            $q->whereNull('nama_mesin')
                ->orWhere('nama_mesin', '!=', 'Loket Kasir & Rak ATK');
        })->whereHas('pesanan', function ($q) {
            $q->where('kategori_layanan', '!=', 'Retail ATK')
                ->where('judul_dokumen', 'not like', 'Beli ATK%');
        });

        if (! empty($search)) {
            $basePrintingQuery->whereHas('pesanan', function ($q) use ($search) {
                $q->where('nama_pemesan', 'like', "%{$search}%")
                    ->orWhere('judul_dokumen', 'like', "%{$search}%");
            });
        }

        // Full active printing queue for Kanban board (not restricted by single active tab or pagination)
        $kanbanList = (clone $basePrintingQuery)
            ->where('status_antrean', '!=', 'selesai')
            ->where(function ($q) {
                $q->whereNull('status_alur')
                    ->orWhere('status_alur', '!=', 'Selesai');
            })
            ->orderBy('nomor_tiket', 'asc')
            ->get();

        $queryPrinting = clone $basePrintingQuery;

        if ($filter === 'selesai') {
            $queryPrinting->where(function ($q) {
                $q->where('status_antrean', 'selesai')
                    ->orWhere('status_alur', 'Selesai');
            });
        } elseif ($filter === 'siap') {
            $queryPrinting->whereIn('status_alur', ['Siap Diambil', 'siap', 'siap_pickup']);
        } elseif ($filter === 'proses') {
            $queryPrinting->whereIn('status_alur', ['Sedang Diproses', 'Sedang Cetak', 'Sedang Jilid', 'Menunggu Bahan', 'cetak', 'salin', 'finishing', 'proses']);
        } elseif ($filter === 'diterima') {
            $queryPrinting->whereIn('status_alur', ['Diterima', 'diterima']);
        } else {
            $queryPrinting->whereIn('status_alur', ['Menunggu', 'menunggu', 'order masuk'])
                ->where('status_antrean', '!=', 'selesai');
        }

        $antreanList = $queryPrinting->orderBy('nomor_tiket', 'asc')->paginate(5)->withQueryString();

        // 2. Pembelian Khusus ATK (Alat Tulis Kantor - Siap di Loket Kasir)
        $queryAtk = AntreanMesin::with([
            'pesanan.pelanggan.user',
            'pesanan.detailPesanan.produkLayanan',
        ])->where(function ($q) {
            $q->where('nama_mesin', 'Loket Kasir & Rak ATK')
                ->orWhereHas('pesanan', function ($sub) {
                    $sub->where('kategori_layanan', 'Retail ATK')
                        ->orWhere('judul_dokumen', 'like', 'Beli ATK%');
                });
        });

        if (! empty($search)) {
            $queryAtk->whereHas('pesanan', function ($q) use ($search) {
                $q->where('nama_pemesan', 'like', "%{$search}%")
                    ->orWhere('spesifikasi', 'like', "%{$search}%")
                    ->orWhere('nomor_nota_kustom', 'like', "%{$search}%");
            });
        }

        $atkOrdersList = $queryAtk->latest()->get();

        $activeAtkCount = AntreanMesin::where(function ($q) {
            $q->where('nama_mesin', 'Loket Kasir & Rak ATK')
                ->orWhereHas('pesanan', function ($sub) {
                    $sub->where('kategori_layanan', 'Retail ATK')
                        ->orWhere('judul_dokumen', 'like', 'Beli ATK%');
                });
        })->where('status_antrean', '!=', 'selesai')
            ->where('status_alur', '!=', 'Selesai')
            ->count();

        return view('admin.antrean', compact(
            'user',
            'workshopData',
            'antreanList',
            'kanbanList',
            'atkOrdersList',
            'activeAtkCount',
            'activeSection',
            'filter',
            'search'
        ));
    }

    /**
     * Provide real-time live data for dashboard AJAX auto-refresh.
     */
    public function liveData(): JsonResponse
    {
        $stats = $this->calculateDashboardStats();

        $activeQueues = AntreanMesin::with(['pesanan.pelanggan.user', 'pesanan.detailPesanan.produkLayanan'])
            ->where('status_antrean', '!=', 'selesai')
            ->orderBy('nomor_tiket', 'asc')
            ->take(10)
            ->get()
            ->map(function ($queue) {
                return [
                    'antrean_id' => $queue->antrean_id,
                    'nomor_tiket' => $queue->nomor_tiket,
                    'kode_antrean' => $queue->kode_antrean,
                    'status_antrean' => $queue->status_antrean,
                    'status_label' => $queue->status_label,
                    'status_color' => $queue->status_color,
                    'status_alur' => $queue->status_alur ?? 'Diterima',
                    'nama_mesin' => $queue->nama_mesin ?? 'Mesin Konica 1',
                    'nama_operator' => $queue->nama_operator ?? 'Feri',
                    'estimasi_waktu' => $queue->estimasi_waktu,
                    'nomor_nota' => $queue->pesanan?->nomor_nota ?? '#MF-'.str_pad((string) $queue->pesanan_id, 3, '0', STR_PAD_LEFT),
                    'nama_pelanggan' => $queue->pesanan?->display_name ?? 'Pelanggan Walk-in',
                    'tipe_pelanggan' => $queue->pesanan?->display_tipe ?? 'Walk-in • Reguler',
                    'judul_dokumen' => $queue->pesanan?->display_judul ?? 'Dokumen Fotokopi',
                    'spesifikasi' => $queue->pesanan?->display_spesifikasi ?? 'A4 70g • Standard Print',
                    'tenggat' => $queue->pesanan?->display_tenggat ?? ($queue->created_at->addMinutes(30)->format('H:i').' WIB'),
                ];
            });

        $inventoryAlerts = InventarisStok::whereColumn('jumlah_stok', '<=', 'batas_minimum')->get();

        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'stats' => $stats,
            'activeQueues' => $activeQueues,
            'inventoryAlerts' => $inventoryAlerts,
        ]);
    }

    /**
     * Provide real-time centralized notifications across all Admin pages.
     */
    public function globalNotifications(Request $request): JsonResponse
    {
        $readIds = session()->get('admin_read_notification_ids', []);
        if (! is_array($readIds)) {
            $readIds = [];
        }

        $notifications = [];

        // 1. Notifikasi Pesanan (Pembelian Online)
        $latestOrders = Pesanan::where('jenis_pesanan', 'online')
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->orderBy('waktu_pesan', 'desc')
            ->take(8)
            ->get();

        foreach ($latestOrders as $order) {
            $id = 'order_'.$order->pesanan_id;
            $orderTime = $order->waktu_pesan ? Carbon::parse($order->waktu_pesan)->timezone('Asia/Jakarta') : $order->created_at?->timezone('Asia/Jakarta');
            $timeStr = $orderTime ? $orderTime->locale('id')->diffForHumans() : 'Baru saja';
            $nomorNota = $order->nomor_nota ?? ('#MF-'.str_pad((string) $order->pesanan_id, 3, '0', STR_PAD_LEFT));
            $namaPemesan = $order->nama_pemesan ?: 'Pelanggan Online';
            $judul = $order->judul_dokumen ?: ($order->kategori_layanan ?: 'Pesanan Online');
            $nominal = 'Rp '.number_format($order->total_harga, 0, ',', '.');

            $notifications[] = [
                'id' => $id,
                'type' => 'pesanan',
                'title' => 'Pesanan Online Masuk',
                'message' => "{$nomorNota} • {$namaPemesan} ({$judul}) - {$nominal}",
                'time' => $timeStr,
                'timestamp' => $orderTime ? $orderTime->timestamp : now()->timestamp,
                'url' => route('admin.antrean.index'),
                'badge' => 'Pesanan Online',
                'badge_color' => 'bg-amber-100 text-amber-800',
                'is_read' => in_array($id, $readIds, true),
            ];
        }

        // 2. Notifikasi Stok Menipis (Batas Minimum)
        $criticalStocks = InventarisStok::whereColumn('jumlah_stok', '<=', 'batas_minimum')
            ->orderBy('jumlah_stok', 'asc')
            ->take(6)
            ->get();

        foreach ($criticalStocks as $stock) {
            $id = 'stock_'.$stock->bahan_id;
            $stockTime = $stock->updated_at ? Carbon::parse($stock->updated_at) : now();
            $notifications[] = [
                'id' => $id,
                'type' => 'stok',
                'title' => 'Peringatan Stok Menipis!',
                'message' => "{$stock->nama_bahan} tersisa {$stock->jumlah_stok} {$stock->satuan} (Min: {$stock->batas_minimum} {$stock->satuan})",
                'time' => 'Batas Kritis',
                'timestamp' => $stockTime->timestamp,
                'url' => route('admin.stok.index'),
                'badge' => 'Stok Menipis',
                'badge_color' => 'bg-rose-100 text-rose-800',
                'is_read' => in_array($id, $readIds, true),
            ];
        }

        // 3. Notifikasi Member Baru Registrasi
        $newMembers = User::where('role', 'user')
            ->orderBy('created_at', 'desc')
            ->take(6)
            ->get();

        foreach ($newMembers as $member) {
            $id = 'member_'.$member->user_id;
            $memberTime = $member->created_at ? Carbon::parse($member->created_at) : now();
            $timeStr = $memberTime->locale('id')->diffForHumans();
            $kontak = $member->nomor_telepon ?: $member->email;

            $notifications[] = [
                'id' => $id,
                'type' => 'member',
                'title' => 'Member Baru Bergabung',
                'message' => "{$member->nama} ({$kontak}) telah mendaftar sebagai member.",
                'time' => $timeStr,
                'timestamp' => $memberTime->timestamp,
                'url' => route('admin.member.index'),
                'badge' => 'Member Baru',
                'badge_color' => 'bg-blue-100 text-blue-800',
                'is_read' => in_array($id, $readIds, true),
            ];
        }

        usort($notifications, function ($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        $unreadCount = count(array_filter($notifications, function ($n) {
            return empty($n['is_read']);
        }));

        return response()->json([
            'status' => 'success',
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
            'read_ids' => $readIds,
        ]);
    }

    /**
     * Mark a single notification as read in session.
     */
    public function markNotificationRead(Request $request): JsonResponse
    {
        $id = $request->input('id');
        $readIds = session()->get('admin_read_notification_ids', []);
        if (! is_array($readIds)) {
            $readIds = [];
        }

        if ($id && ! in_array($id, $readIds, true)) {
            $readIds[] = $id;
            session()->put('admin_read_notification_ids', $readIds);
        }

        return response()->json([
            'status' => 'success',
            'read_ids' => $readIds,
        ]);
    }

    /**
     * Mark all notifications as read in session.
     */
    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        $readIds = session()->get('admin_read_notification_ids', []);
        if (! is_array($readIds)) {
            $readIds = [];
        }

        $readIds = array_values(array_unique(array_merge($readIds, (array) $ids)));
        session()->put('admin_read_notification_ids', $readIds);

        return response()->json([
            'status' => 'success',
            'read_ids' => $readIds,
        ]);
    }

    /**
     * Provide real-time data for Antrean Mesin view.
     */
    public function antreanLiveData(): JsonResponse
    {
        $workshopData = $this->calculateWorkshopStats();

        $queues = AntreanMesin::with([
            'pesanan.pelanggan.user',
            'pesanan.detailPesanan.produkLayanan',
            'pesanan.detailPesanan.berkasDokumen',
        ])
            ->where('status_antrean', '!=', 'selesai')
            ->orderBy('nomor_tiket', 'asc')
            ->take(20)
            ->get()
            ->map(function ($queue) {
                $berkas = $queue->pesanan?->detailPesanan?->firstWhere('berkas_id', '!=', null)?->berkasDokumen;

                return [
                    'antrean_id' => $queue->antrean_id,
                    'pesanan_id' => $queue->pesanan_id,
                    'berkas_id' => $berkas?->berkas_id,
                    'download_url' => $berkas ? route('admin.berkas.download', $berkas->berkas_id) : null,
                    'nomor_tiket' => $queue->nomor_tiket,
                    'kode_antrean' => $queue->kode_antrean,
                    'nomor_nota' => $queue->pesanan?->nomor_nota ?? '#MF-'.str_pad((string) $queue->pesanan_id, 3, '0', STR_PAD_LEFT),
                    'nama_pelanggan' => $queue->pesanan?->display_name ?? 'Pelanggan',
                    'tipe_pelanggan' => $queue->pesanan?->display_tipe ?? 'Walk-in',
                    'judul_dokumen' => $queue->pesanan?->display_judul ?? 'Dokumen Cetak',
                    'spesifikasi' => $queue->pesanan?->display_spesifikasi ?? '',
                    'nama_mesin' => $queue->nama_mesin ?? 'Mesin Konica 1',
                    'nama_operator' => $queue->nama_operator ?? 'Feri',
                    'tenggat' => $queue->pesanan?->display_tenggat ?? '15:30 WIB',
                    'keterangan_tenggat' => $queue->keterangan_tenggat ?? 'Sesuai Jadwal',
                    'status_pembayaran' => $queue->status_pembayaran ?? 'lunas',
                    'metode_pembayaran' => strtoupper($queue->pesanan?->metode_pembayaran ?? 'QRIS'),
                    'total_harga' => $queue->pesanan?->total_harga ?? 0,
                    'status_alur' => $queue->status_alur ?? 'Diterima',
                    'badge_alur' => $queue->badge_alur_color,
                ];
            });

        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'workshopData' => $workshopData,
            'queues' => $queues,
        ]);
    }

    /**
     * Store walk-in order created by cashier.
     */
    public function storeWalkInOrder(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama_pemesan' => 'required|string|max:150',
            'tipe_pelanggan' => 'nullable|string|max:50',
            'judul_dokumen' => 'required|string|max:200',
            'spesifikasi' => 'required|string',
            'produk_id' => 'nullable|exists:produk_layanan,produk_id',
            'kuantitas' => 'nullable|integer|min:1',
            'total_harga' => 'required|numeric|min:0',
            'metode_pembayaran' => 'required|string|in:qris,tunai,transfer',
            'status_antrean' => 'required|string|in:cetak,salin,menunggu,finishing,siap',
            'estimasi_waktu' => 'nullable|integer|min:0',
        ]);

        return DB::transaction(function () use ($validated, $request) {
            $pesanan = Pesanan::create([
                'nama_pemesan' => $validated['nama_pemesan'],
                'tipe_pelanggan' => $validated['tipe_pelanggan'] ?? 'Walk-in • Reguler',
                'judul_dokumen' => $validated['judul_dokumen'],
                'spesifikasi' => $validated['spesifikasi'],
                'tenggat_waktu' => now()->timezone('Asia/Jakarta')->addMinutes($validated['estimasi_waktu'] ?? 30)->format('H:i').' WIB',
                'jenis_pesanan' => 'walk-in',
                'total_harga' => $validated['total_harga'],
                'status_pesanan' => 'proses',
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'waktu_pesan' => now(),
            ]);

            $produkId = $validated['produk_id'] ?? ProdukLayanan::first()?->produk_id ?? 1;
            $kuantitas = $validated['kuantitas'] ?? 1;

            DetailPesanan::create([
                'pesanan_id' => $pesanan->pesanan_id,
                'produk_id' => $produkId,
                'kuantitas' => $kuantitas,
                'sub_total' => $validated['total_harga'],
            ]);

            $nextTiket = (AntreanMesin::whereDate('created_at', Carbon::today())->max('nomor_tiket') ?? 0) + 1;

            $statusAlurMap = [
                'cetak' => 'Sedang Cetak',
                'salin' => 'Sedang Cetak',
                'menunggu' => 'Diterima',
                'finishing' => 'Sedang Jilid',
                'siap' => 'Siap Diambil',
            ];

            $namaMesin = match ($validated['status_antrean']) {
                'cetak' => 'Mesin Konica 1',
                'salin' => 'Mesin Ricoh 2',
                'finishing' => 'Workshop Finis',
                'siap' => 'Meja Kasir A',
                default => 'Mesin Konica 1',
            };

            $antrean = AntreanMesin::create([
                'pesanan_id' => $pesanan->pesanan_id,
                'nomor_tiket' => $nextTiket,
                'status_antrean' => $validated['status_antrean'],
                'estimasi_waktu' => $validated['estimasi_waktu'] ?? 15,
                'nama_mesin' => $namaMesin,
                'nama_operator' => Auth::user()?->nama ?? 'Feri',
                'status_alur' => $statusAlurMap[$validated['status_antrean']] ?? 'Diterima',
                'status_pembayaran' => 'lunas',
                'keterangan_tenggat' => 'Sesuai Jadwal',
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pesanan Walk-in berhasil dicatat dan masuk antrean.',
                    'pesanan' => $pesanan,
                    'antrean' => $antrean,
                ]);
            }

            return redirect()->back()
                ->with('success', 'Pesanan Walk-in #'.$antrean->kode_antrean.' berhasil ditambahkan ke antrean.');
        });
    }

    /**
     * Update active queue status (KF-13 & KF-15 integrated).
     */
    public function updateQueueStatus(Request $request, AntreanMesin $antrean): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|string|in:cetak,salin,menunggu,finishing,siap,selesai',
        ]);

        return DB::transaction(function () use ($validated, $request, $antrean) {
            $statusAlurMap = [
                'cetak' => 'Sedang Cetak',
                'salin' => 'Sedang Cetak',
                'menunggu' => 'Diterima',
                'finishing' => 'Sedang Jilid',
                'siap' => 'Siap Diambil',
                'selesai' => 'Selesai',
            ];

            $newStatusAlur = $statusAlurMap[$validated['status']] ?? 'Sedang Cetak';
            $pesanan = $antrean->pesanan;

            $updatePayload = [
                'status_antrean' => $validated['status'],
                'status_alur' => $newStatusAlur,
            ];

            if ($validated['status'] === 'selesai') {
                $updatePayload['status_pembayaran'] = 'lunas';
            }

            $antrean->update($updatePayload);

            if ($validated['status'] === 'selesai') {
                if ($pesanan) {
                    $pesanan->update([
                        'status_pesanan' => 'selesai',
                    ]);

                    if (! $pesanan->stok_terpotong && $pesanan->kategori_layanan !== 'Retail ATK') {
                        $this->deductInventoryStockForOrder($pesanan);
                    }

                    if (! $pesanan->poin_teralokasi) {
                        $this->allocateLoyaltyPointsForOrder($pesanan);
                    }

                    $this->purgeOrderFiles($pesanan);
                }

                $this->syncMonthlyOmset();
            } elseif ($validated['status'] === 'siap' && $pesanan) {
                if (! $pesanan->stok_terpotong && $pesanan->kategori_layanan !== 'Retail ATK') {
                    $this->deductInventoryStockForOrder($pesanan);
                }

                $isPaid = ($antrean->status_pembayaran ?? 'lunas') === 'lunas';
                if ($isPaid && ! $pesanan->poin_teralokasi) {
                    $this->allocateLoyaltyPointsForOrder($pesanan);
                }
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Status antrean berhasil diperbarui menjadi '.$antrean->status_label,
                    'antrean' => $antrean->fresh(),
                ]);
            }

            return redirect()->back()
                ->with('success', 'Status antrean '.$antrean->kode_antrean.' diperbarui.');
        });
    }

    /**
     * Update Antrean Alur from Antrean Mesin page action button (KF-13 & KF-15 integrated).
     */
    public function updateAntreanAlur(Request $request, AntreanMesin $antrean): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|string|in:terima,proses,proses_cetak,siap,selesai,serahkan,tunggu_bahan',
        ]);

        return DB::transaction(function () use ($validated, $request, $antrean) {
            $pesanan = $antrean->pesanan;

            switch ($validated['action']) {
                case 'terima':
                    $antrean->update([
                        'status_alur' => 'Diterima',
                        'status_antrean' => 'diterima',
                    ]);
                    if ($pesanan) {
                        $pesanan->update(['status_pesanan' => 'diterima']);
                    }
                    $msg = 'Antrean '.$antrean->kode_antrean.' telah diterima.';
                    break;
                case 'proses':
                    $antrean->update([
                        'status_alur' => 'Sedang Diproses',
                        'status_antrean' => 'cetak',
                    ]);
                    if ($pesanan) {
                        $pesanan->update(['status_pesanan' => 'proses']);
                    }
                    $msg = 'Antrean '.$antrean->kode_antrean.' mulai diproses.';
                    break;
                case 'proses_cetak':
                    $antrean->update([
                        'status_alur' => 'Sedang Cetak',
                        'status_antrean' => 'cetak',
                    ]);
                    if ($pesanan) {
                        $pesanan->update(['status_pesanan' => 'proses']);
                    }
                    $msg = 'Antrean '.$antrean->kode_antrean.' mulai diproses cetak.';
                    break;
                case 'siap':
                    $antrean->update([
                        'status_alur' => 'Siap Diambil',
                        'status_antrean' => 'siap',
                        'status_pembayaran' => 'lunas',
                    ]);
                    if ($pesanan) {
                        $pesanan->update(['status_pesanan' => 'siap']);
                        if (! $pesanan->stok_terpotong && $pesanan->kategori_layanan !== 'Retail ATK') {
                            $this->deductInventoryStockForOrder($pesanan);
                        }
                        if (! $pesanan->poin_teralokasi) {
                            $this->allocateLoyaltyPointsForOrder($pesanan);
                        }
                    }
                    $msg = 'Antrean '.$antrean->kode_antrean.' telah siap diambil.';
                    break;
                case 'selesai':
                    $antrean->update([
                        'status_alur' => 'Selesai',
                        'status_antrean' => 'selesai',
                        'status_pembayaran' => 'lunas',
                    ]);
                    if ($pesanan) {
                        $pesanan->update(['status_pesanan' => 'selesai']);
                        if (! $pesanan->stok_terpotong && $pesanan->kategori_layanan !== 'Retail ATK') {
                            $this->deductInventoryStockForOrder($pesanan);
                        }
                        if (! $pesanan->poin_teralokasi) {
                            $this->allocateLoyaltyPointsForOrder($pesanan);
                        }
                        $this->purgeOrderFiles($pesanan);
                    }
                    $msg = 'Antrean '.$antrean->kode_antrean.' telah selesai.';
                    break;
                case 'serahkan':
                    $antrean->update([
                        'status_alur' => 'Selesai',
                        'status_antrean' => 'selesai',
                        'status_pembayaran' => 'lunas',
                    ]);
                    if ($pesanan) {
                        $pesanan->update(['status_pesanan' => 'selesai']);
                        if (! $pesanan->stok_terpotong && $pesanan->kategori_layanan !== 'Retail ATK') {
                            $this->deductInventoryStockForOrder($pesanan);
                        }
                        if (! $pesanan->poin_teralokasi) {
                            $this->allocateLoyaltyPointsForOrder($pesanan);
                        }
                        $this->purgeOrderFiles($pesanan);
                    }
                    $this->syncMonthlyOmset();
                    $msg = 'Pesanan '.$antrean->kode_antrean.' telah diserahkan ke pelanggan.';
                    break;
                case 'tunggu_bahan':
                    $antrean->update([
                        'status_alur' => 'Menunggu Bahan',
                        'status_antrean' => 'menunggu',
                    ]);
                    $msg = 'Status antrean diubah ke Menunggu Bahan.';
                    break;
                default:
                    $msg = 'Status diperbarui.';
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => $msg,
                    'antrean' => $antrean,
                ]);
            }

            return redirect()->back()->with('success', $msg);
        });
    }

    /**
     * Securely download customer's original document file from private storage
     * by berkas_id, pesanan_id, or antrean_id for cashier/operator printing.
     */
    public function downloadBerkas(int|string $id): StreamedResponse|RedirectResponse|JsonResponse
    {
        $berkas = BerkasDokumen::find($id);

        if (! $berkas) {
            $detail = DetailPesanan::where('pesanan_id', $id)
                ->whereNotNull('berkas_id')
                ->with('berkasDokumen')
                ->first();
            $berkas = $detail?->berkasDokumen;
        }

        if (! $berkas) {
            $antrean = AntreanMesin::with('pesanan.detailPesanan.berkasDokumen')->find($id);
            $berkas = $antrean?->pesanan?->detailPesanan?->firstWhere('berkas_id', '!=', null)?->berkasDokumen;
        }

        if (! $berkas || empty($berkas->file_path) || ! Storage::disk('local')->exists($berkas->file_path)) {
            if (request()->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Berkas dokumen tidak ditemukan di penyimpanan privat.',
                ], 404);
            }

            abort(404, 'Berkas dokumen tidak ditemukan di penyimpanan privat.');
        }

        return Storage::disk('local')->download($berkas->file_path, $berkas->nama_file);
    }

    /**
     * Auto-purge customer uploaded document files after order handover (UU PDP No. 27/2022 - NFR-S).
     */
    protected function purgeOrderFiles(Pesanan $pesanan): void
    {
        $pesanan->loadMissing('detailPesanan.berkasDokumen');

        foreach ($pesanan->detailPesanan as $detail) {
            if ($detail->berkasDokumen) {
                $detail->berkasDokumen->purgeBerkas();
            }
        }
    }

    /**
     * Store or update service tariff in master produk_layanan (UC-14 / KF-14: Kelola Tarif Layanan).
     */
    public function storeTarifLayanan(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama_item' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'harga_dasar' => 'required|numeric|min:0',
            'status_aktif' => 'nullable|boolean',
        ]);

        $namaItem = trim($validated['nama_item']);
        $kategori = trim($validated['kategori']);

        $produk = ProdukLayanan::updateOrCreate(
            ['nama_item' => $namaItem],
            [
                'kategori' => $kategori,
                'harga_dasar' => $validated['harga_dasar'],
                'status_aktif' => $validated['status_aktif'] ?? true,
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Tarif layanan {$produk->nama_item} berhasil disimpan.",
                'produk' => $produk->fresh(),
            ]);
        }

        return redirect()->back()
            ->with('success', "Tarif layanan {$produk->nama_item} berhasil diperbarui.");
    }

    /**
     * Update an existing ProdukLayanan tariff record (UC-14 / KF-14).
     */
    public function updateTarifLayanan(Request $request, ProdukLayanan $produk): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama_item' => 'sometimes|required|string|max:100',
            'kategori' => 'sometimes|required|string|max:50',
            'harga_dasar' => 'required|numeric|min:0',
            'status_aktif' => 'nullable|boolean',
        ]);

        if (isset($validated['nama_item'])) {
            $validated['nama_item'] = trim($validated['nama_item']);
        }
        if (isset($validated['kategori'])) {
            $validated['kategori'] = trim($validated['kategori']);
        }

        $produk->update($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Tarif layanan {$produk->nama_item} berhasil diperbarui.",
                'produk' => $produk->fresh(),
            ]);
        }

        return redirect()->back()
            ->with('success', "Tarif layanan {$produk->nama_item} berhasil diperbarui.");
    }

    /**
     * Store or restock inventory item.
     */
    public function storeStock(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama_bahan' => 'required|string|max:100',
            'jumlah_stok' => 'required|integer|min:0',
            'batas_minimum' => 'required|integer|min:1',
            'satuan' => 'required|string|max:30',
        ]);

        $stok = InventarisStok::updateOrCreate(
            ['nama_bahan' => $validated['nama_bahan']],
            [
                'jumlah_stok' => $validated['jumlah_stok'],
                'batas_minimum' => $validated['batas_minimum'],
                'satuan' => $validated['satuan'],
            ]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Inventaris stok '.$stok->nama_bahan.' berhasil diperbarui.',
                'item' => $stok,
            ]);
        }

        return redirect()->back()
            ->with('success', 'Data stok inventaris berhasil diperbarui.');
    }

    /**
     * Seed realistic sample demo data matching the reference screenshot.
     */
    public function seedDemoOrders(): JsonResponse|RedirectResponse
    {
        DB::transaction(function () {
            // Clear current data first (use query()->delete() for MySQL foreign-key & transaction compatibility)
            AntreanMesin::query()->delete();
            DetailPesanan::query()->delete();
            Pesanan::query()->delete();

            $today = Carbon::today();

            // Set up inventory alerts to match screenshot: 2 items low
            InventarisStok::updateOrCreate(
                ['nama_bahan' => 'Kertas HVS A4 70gr'],
                ['jumlah_stok' => 2, 'batas_minimum' => 5, 'satuan' => 'Rim']
            );
            InventarisStok::updateOrCreate(
                ['nama_bahan' => 'Tinta Konica Hitam'],
                ['jumlah_stok' => 1, 'batas_minimum' => 2, 'satuan' => 'Btl']
            );
            InventarisStok::updateOrCreate(
                ['nama_bahan' => 'Kertas HVS F4 70gr'],
                ['jumlah_stok' => 45, 'batas_minimum' => 5, 'satuan' => 'Rim']
            );

            // Fetch product IDs
            $prodCetakA4 = ProdukLayanan::where('nama_item', 'like', '%Cetak A4 Hitam%')->first()
                ?? ProdukLayanan::create(['nama_item' => 'Cetak A4 Hitam Putih', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 300, 'status_aktif' => true]);
            $prodCetakWarna = ProdukLayanan::where('nama_item', 'like', '%Cetak A4 Warna%')->first()
                ?? ProdukLayanan::create(['nama_item' => 'Cetak A4 Warna', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 1000, 'status_aktif' => true]);
            $prodJilid = ProdukLayanan::where('nama_item', 'like', '%Jilid Spiral%')->first()
                ?? ProdukLayanan::create(['nama_item' => 'Jilid Spiral Kawat', 'kategori' => 'Jilid', 'harga_dasar' => 8000, 'status_aktif' => true]);

            // The 5 active priority orders exactly from reference image:
            $referenceOrders = [
                [
                    'tiket' => 1,
                    'nota' => '#MF-2401',
                    'nama' => 'Pak Hendra Wijaya',
                    'tipe' => '👑 Platinum',
                    'judul' => 'Skripsi Bab 1-6 (142 hlm)',
                    'spesifikasi' => 'A4 75gr HVS • 3 Rangkap • Hardcover...',
                    'mesin' => 'Mesin Konica 1',
                    'operator' => 'Operator: Budi',
                    'tenggat' => '15:30 WIB',
                    'ket_tenggat' => '⚡ Mendesak',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Sedang Cetak',
                    'status_antrean' => 'cetak',
                    'total' => 85000,
                    'metode' => 'qris',
                    'est' => 15,
                    'jenis' => 'walk-in',
                    'produk_id' => $prodCetakA4->produk_id,
                    'qty' => 142,
                ],
                [
                    'tiket' => 2,
                    'nota' => '#MF-2402',
                    'nama' => 'Dina Rahmawati',
                    'tipe' => 'Walk-in',
                    'judul' => 'Brosur Promosi UPJ (12 hlm)',
                    'spesifikasi' => 'A4 Art Paper 150gr Full Color • 100 Lembar',
                    'mesin' => 'Mesin Ricoh 2',
                    'operator' => 'Operator: Feri',
                    'tenggat' => '16:00 WIB',
                    'ket_tenggat' => 'Est. 45 mnt',
                    'bayar_status' => 'belum_bayar',
                    'status_alur' => 'Diterima',
                    'status_antrean' => 'menunggu',
                    'total' => 180000,
                    'metode' => 'tunai',
                    'est' => 45,
                    'jenis' => 'walk-in',
                    'produk_id' => $prodCetakWarna->produk_id,
                    'qty' => 100,
                ],
                [
                    'tiket' => 3,
                    'nota' => '#MF-2403',
                    'nama' => 'Bagas Prasetyo',
                    'tipe' => 'Reguler',
                    'judul' => 'Laporan Keuangan Tahunan (68 hlm)',
                    'spesifikasi' => 'F4 Folio HVS • Jilid Spiral Kawat Mika',
                    'mesin' => 'Mesin Canon 3',
                    'operator' => 'Workshop Finis',
                    'tenggat' => '16:15 WIB',
                    'ket_tenggat' => 'Sesuai Jadwal',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Sedang Jilid',
                    'status_antrean' => 'finishing',
                    'total' => 65000,
                    'metode' => 'transfer',
                    'est' => 20,
                    'jenis' => 'online',
                    'produk_id' => $prodJilid->produk_id,
                    'qty' => 68,
                ],
                [
                    'tiket' => 4,
                    'nota' => '#MF-2404',
                    'nama' => 'Ibu Siti Aminah',
                    'tipe' => 'Walk-in',
                    'judul' => 'Fotokopi KTP & KK',
                    'spesifikasi' => '4 lbr x 20 rangkap • HVS Bolak-balik',
                    'mesin' => 'Meja Kasir A',
                    'operator' => 'Operator: Feri',
                    'tenggat' => '14:40 WIB',
                    'ket_tenggat' => 'Telah Rampung',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Siap Diambil',
                    'status_antrean' => 'siap',
                    'total' => 45000,
                    'metode' => 'tunai',
                    'est' => 0,
                    'jenis' => 'walk-in',
                    'produk_id' => $prodCetakA4->produk_id,
                    'qty' => 80,
                ],
                [
                    'tiket' => 5,
                    'nota' => '#MF-2405',
                    'nama' => 'Kevin Sanjaya',
                    'tipe' => 'Mhs STAN',
                    'judul' => 'Diktat Kuliah Akuntansi (210 hlm)',
                    'spesifikasi' => 'A4 B/W Dupleks • Jilid Lakban Hitam',
                    'mesin' => 'Mesin Konica 2',
                    'operator' => 'Operator: Joko',
                    'tenggat' => '17:00 WIB',
                    'ket_tenggat' => 'Tunggu Bahan',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Menunggu Bahan',
                    'status_antrean' => 'menunggu',
                    'total' => 95000,
                    'metode' => 'qris',
                    'est' => 30,
                    'jenis' => 'walk-in',
                    'produk_id' => $prodCetakA4->produk_id,
                    'qty' => 210,
                ],
                // 3 more to reach 8 active queues
                [
                    'tiket' => 6,
                    'nota' => '#MF-2406',
                    'nama' => 'Anisa Rahma',
                    'tipe' => 'Member Umum',
                    'judul' => 'Cetak Sertifikat Seminar',
                    'spesifikasi' => 'Art Carton 260g • Full Color',
                    'mesin' => 'Mesin Konica 1',
                    'operator' => 'Operator: Budi',
                    'tenggat' => '17:15 WIB',
                    'ket_tenggat' => 'Sesuai Jadwal',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Sedang Cetak',
                    'status_antrean' => 'cetak',
                    'total' => 60000,
                    'metode' => 'qris',
                    'est' => 15,
                    'jenis' => 'online',
                    'produk_id' => $prodCetakWarna->produk_id,
                    'qty' => 30,
                ],
                [
                    'tiket' => 7,
                    'nota' => '#MF-2407',
                    'nama' => 'Toko Buku Al-Falah',
                    'tipe' => 'Walk-in',
                    'judul' => 'Cetak Pamflet Pengajian',
                    'spesifikasi' => 'F4 70g • HVS Cetak Blok',
                    'mesin' => 'Mesin Konica 1',
                    'operator' => 'Operator: Budi',
                    'tenggat' => '17:30 WIB',
                    'ket_tenggat' => 'Sesuai Jadwal',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Diterima',
                    'status_antrean' => 'menunggu',
                    'total' => 40000,
                    'metode' => 'qris',
                    'est' => 15,
                    'jenis' => 'walk-in',
                    'produk_id' => $prodCetakA4->produk_id,
                    'qty' => 100,
                ],
                [
                    'tiket' => 8,
                    'nota' => '#MF-2408',
                    'nama' => 'Rini Septiani',
                    'tipe' => 'Member Umum',
                    'judul' => 'Cetak E-Book Resep Masakan',
                    'spesifikasi' => 'A4 70g • Jilid Spiral',
                    'mesin' => 'Mesin Canon 3',
                    'operator' => 'Workshop Finis',
                    'tenggat' => '17:45 WIB',
                    'ket_tenggat' => 'Telah Rampung',
                    'bayar_status' => 'lunas',
                    'status_alur' => 'Siap Diambil',
                    'status_antrean' => 'siap',
                    'total' => 75000,
                    'metode' => 'qris',
                    'est' => 0,
                    'jenis' => 'online',
                    'produk_id' => $prodJilid->produk_id,
                    'qty' => 1,
                ],
            ];

            foreach ($referenceOrders as $item) {
                $p = Pesanan::create([
                    'nama_pemesan' => $item['nama'],
                    'tipe_pelanggan' => $item['tipe'],
                    'judul_dokumen' => $item['judul'],
                    'spesifikasi' => $item['spesifikasi'],
                    'tenggat_waktu' => $item['tenggat'],
                    'jenis_pesanan' => $item['jenis'],
                    'total_harga' => $item['total'],
                    'status_pesanan' => 'proses',
                    'metode_pembayaran' => $item['metode'],
                    'waktu_pesan' => $today->copy()->setTime(10, $item['tiket'] * 15),
                ]);

                DetailPesanan::create([
                    'pesanan_id' => $p->pesanan_id,
                    'produk_id' => $item['produk_id'],
                    'kuantitas' => $item['qty'],
                    'sub_total' => $item['total'],
                ]);

                AntreanMesin::create([
                    'pesanan_id' => $p->pesanan_id,
                    'nomor_tiket' => $item['tiket'],
                    'status_antrean' => $item['status_antrean'],
                    'estimasi_waktu' => $item['est'],
                    'nama_mesin' => $item['mesin'],
                    'nama_operator' => $item['operator'],
                    'status_alur' => $item['status_alur'],
                    'status_pembayaran' => $item['bayar_status'],
                    'keterangan_tenggat' => $item['ket_tenggat'],
                ]);
            }

            // Seed 16 completed orders earlier today to reach:
            // Total 24 Nota (18 Selesai, 6 Proses)
            // Total Revenue: Rp 1.250.000
            $completedOrders = [
                ['total' => 65000, 'metode' => 'qris'],
                ['total' => 75000, 'metode' => 'qris'],
                ['total' => 85000, 'metode' => 'qris'],
                ['total' => 50000, 'metode' => 'qris'],
                ['total' => 45000, 'metode' => 'qris'],
                ['total' => 60000, 'metode' => 'qris'],
                ['total' => 30000, 'metode' => 'tunai'],
                ['total' => 25000, 'metode' => 'tunai'],
                ['total' => 20000, 'metode' => 'tunai'],
                ['total' => 35000, 'metode' => 'transfer'],
                ['total' => 25000, 'metode' => 'qris'],
                ['total' => 20000, 'metode' => 'qris'],
                ['total' => 20000, 'metode' => 'qris'],
                ['total' => 25000, 'metode' => 'qris'],
                ['total' => 15000, 'metode' => 'qris'],
                ['total' => 15000, 'metode' => 'qris'],
            ];

            foreach ($completedOrders as $idx => $comp) {
                $p = Pesanan::create([
                    'nama_pemesan' => 'Pelanggan Gerai #'.($idx + 1),
                    'tipe_pelanggan' => 'Walk-in • Reguler',
                    'judul_dokumen' => 'Fotokopi Dokumen #'.($idx + 1),
                    'spesifikasi' => 'A4 70g • Hitam Putih',
                    'tenggat_waktu' => 'Selesai',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => $comp['total'],
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => $comp['metode'],
                    'waktu_pesan' => $today->copy()->setTime(8, $idx * 15),
                ]);

                DetailPesanan::create([
                    'pesanan_id' => $p->pesanan_id,
                    'produk_id' => $prodCetakA4->produk_id,
                    'kuantitas' => max(1, (int) round($comp['total'] / 300)),
                    'sub_total' => $comp['total'],
                ]);
            }

            // Historical 6 days
            $pastRevenues = [950000, 1100000, 800000, 1200000, 1150000, 1050000];
            for ($d = 6; $d >= 1; $d--) {
                $pastDate = $today->copy()->subDays($d);
                $rev = $pastRevenues[6 - $d] ?? 1000000;
                Pesanan::create([
                    'nama_pemesan' => 'Rekap Harian '.$pastDate->format('d M'),
                    'tipe_pelanggan' => 'Sistem Rekap',
                    'judul_dokumen' => 'Rekap Transaksi Harian',
                    'spesifikasi' => 'Omzet Operasional',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => $rev,
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => 'qris',
                    'waktu_pesan' => $pastDate->setTime(17, 0),
                ]);
            }
        });

        if (request()->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Data simulasi referensi berhasil dimuat.',
            ]);
        }

        return redirect()->back()
            ->with('success', 'Data referensi berhasil diaktifkan untuk simulasi.');
    }

    /**
     * Clear all orders back to pristine empty state.
     */
    public function clearDemoOrders(): JsonResponse|RedirectResponse
    {
        DB::transaction(function () {
            AntreanMesin::query()->delete();
            DetailPesanan::query()->delete();
            Pesanan::query()->delete();

            // Reset stocks to safe levels
            InventarisStok::updateOrCreate(
                ['nama_bahan' => 'Kertas HVS A4 70gr'],
                ['jumlah_stok' => 50, 'batas_minimum' => 5, 'satuan' => 'Rim']
            );
            InventarisStok::updateOrCreate(
                ['nama_bahan' => 'Tinta Konica Hitam'],
                ['jumlah_stok' => 10, 'batas_minimum' => 2, 'satuan' => 'Btl']
            );
            InventarisStok::updateOrCreate(
                ['nama_bahan' => 'Kertas HVS F4 70gr'],
                ['jumlah_stok' => 40, 'batas_minimum' => 5, 'satuan' => 'Rim']
            );
        });

        if (request()->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Dashboard berhasil dikembalikan ke Kondisi Kosong (Empty State).',
            ]);
        }

        return redirect()->back()
            ->with('success', 'Dashboard berhasil direset ke Kondisi Awal Kosong (Empty State).');
    }

    /**
     * Display the Customer portal dashboard.
     */
    public function customer(): View
    {
        $user = Auth::user();
        $user->load('pelanggan');

        $this->ensureInventoryItemsExist();
        $this->ensureCatalogProductsExist();

        $pelanggan = $user->pelanggan;
        $saldoPoin = $pelanggan ? $pelanggan->saldo_poin : 0;

        $loyaltyHistory = $pelanggan
            ? ProgramLoyalitas::where('pelanggan_id', $pelanggan->pelanggan_id)
                ->orderByDesc('tanggal_transaksi')
                ->orderByDesc('poin_id')
                ->take(5)
                ->get()
            : collect();

        $customerOrders = $pelanggan
            ? Pesanan::where('pelanggan_id', $pelanggan->pelanggan_id)
                ->with(['detailPesanan.produkLayanan', 'antreanMesin'])
                ->latest()
                ->get()
            : collect();

        $stokItems = InventarisStok::orderBy('nama_bahan', 'asc')->get();
        $stokByKode = $stokItems->filter(fn (InventarisStok $s) => filled($s->kode_bahan))->keyBy('kode_bahan');

        $preferredPrintOrder = [
            'Cetak A4 Hitam Putih',
            'Cetak A4 Warna',
            'Cetak Skripsi A4 80gr (Hitam Putih)',
            'Cetak Skripsi A4 80gr (Warna)',
            'Cetak F4 Hitam Putih',
            'Cetak F4 Warna',
            'Cetak Art Paper A3 150gr (Warna)',
            'Cetak Foto 4R Glossy 230gr',
            'Cetak Kertas Kalkir A3 (Drafting)',
            'Kartu Nama Exclusive',
            'Spanduk Flexi Korea 440g',
            'Stiker Vinyl & Transparan',
            'Buku Agenda & Kalender Meja',
            'Paket Branding UMKM',
        ];

        $availableProducts = ProdukLayanan::where('status_aktif', true)
            ->where('kategori', 'Jasa Cetak')
            ->get()
            ->reject(function (ProdukLayanan $prod): bool {
                $lower = mb_strtolower(trim($prod->nama_item));

                return str_starts_with($lower, 'fotokopi a4 h/p')
                    || str_starts_with($lower, 'print warna a4');
            })
            ->sortBy(function (ProdukLayanan $prod) use ($preferredPrintOrder): int {
                $idx = array_search($prod->nama_item, $preferredPrintOrder, true);

                return $idx === false ? (1000 + (int) $prod->produk_id) : $idx;
            })
            ->values()
            ->map(function (ProdukLayanan $prod) use ($stokItems): ProdukLayanan {
                $linkedStok = $this->resolvePaperStockForText($prod->nama_item, $stokItems);
                $prod->setAttribute('stok_kode', $linkedStok?->kode_bahan);
                $prod->setAttribute('stok_nama', $linkedStok?->nama_bahan);
                $prod->setAttribute('stok_jumlah', $linkedStok !== null ? (int) $linkedStok->jumlah_stok : null);
                $prod->setAttribute('stok_satuan', $linkedStok?->satuan);
                $prod->setAttribute('default_spesifikasi', $this->getDefaultSpecForPrintProduct($prod->nama_item));

                return $prod;
            });

        $finishingOptions = collect($this->getPrintFinishingOptions())->map(function (array $opt) use ($stokByKode): array {
            $depletedMaterial = null;
            $stockParts = [];
            $minQty = null;

            foreach ($opt['required_stock_codes'] as $code) {
                $stok = $stokByKode->get($code);
                if (! $stok) {
                    continue;
                }

                $qty = (int) $stok->jumlah_stok;
                if ($qty <= 0 && $depletedMaterial === null) {
                    $depletedMaterial = $stok->nama_bahan;
                }

                if ($minQty === null || $qty < $minQty) {
                    $minQty = $qty;
                }

                $stockParts[] = "{$qty} {$stok->satuan}";
            }

            $opt['is_habis'] = $depletedMaterial !== null;
            $opt['depleted_material'] = $depletedMaterial;
            $opt['min_stock_qty'] = $minQty;
            $opt['stock_indicator'] = $opt['required_stock_codes'] === []
                ? ''
                : ($depletedMaterial !== null
                    ? '[Stok Habis]'
                    : ($stockParts !== [] ? '[Tersedia: '.$stockParts[0].']' : ''));

            return $opt;
        })->values()->all();

        return view('customer.home', compact(
            'user',
            'pelanggan',
            'saldoPoin',
            'loyaltyHistory',
            'customerOrders',
            'availableProducts',
            'stokItems',
            'finishingOptions'
        ));
    }

    /**
     * Store order placed by Customer from customer portal.
     * Automatically integrates and forwards into Antrean Mesin in real time!
     */
    public function storeCustomerOrder(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $user->load('pelanggan');

        if ($request->hasFile('berkas') && ! $request->file('berkas')->isValid()) {
            $msg = 'Gagal mengunggah berkas. Ukuran berkas melebihi kapasitas unggah server.';
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $msg,
                    'errors' => [
                        'berkas' => [$msg],
                    ],
                ], 422);
            }

            return redirect()->back()
                ->withInput()
                ->with('error', $msg)
                ->withErrors(['berkas' => $msg]);
        }

        $judulRaw = mb_strtolower(trim((string) $request->input('judul_dokumen', '')));
        $spekRaw = mb_strtolower(trim((string) $request->input('spesifikasi', '')));
        $isLegacyAtkOrder = str_starts_with($judulRaw, 'beli atk:')
            || str_contains($spekRaw, 'produk atk retail');

        $berkasValidationRule = $isLegacyAtkOrder
            ? 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:20480'
            : 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:20480';

        $validated = $request->validate([
            'judul_dokumen' => 'required|string|max:200',
            'spesifikasi' => 'required|string',
            'produk_id' => 'required|exists:produk_layanan,produk_id',
            'kuantitas' => 'required|integer|min:1',
            'jumlah_halaman' => 'nullable|integer|min:1',
            'opsi_finishing' => 'nullable|string|in:tanpa_jilid,jilid_lakban,jilid_spiral,jilid_hardcover,laminating_a4',
            'metode_pembayaran' => 'required|string|in:qris,transfer',
            'berkas' => $berkasValidationRule,
        ], [
            'berkas.required' => 'Berkas dokumen wajib diunggah untuk pesanan cetak.',
            'berkas.file' => 'Berkas yang diunggah harus berupa file dokumen valid.',
            'berkas.mimes' => 'Format berkas tidak didukung. Hanya file PDF, DOC, DOCX, JPG, atau PNG yang dapat dicetak.',
            'berkas.max' => 'Ukuran berkas dokumen melebihi batas maksimal 20 MB.',
        ]);

        $produk = ProdukLayanan::findOrFail($validated['produk_id']);
        $kuantitas = (int) $validated['kuantitas'];
        $estimatedPages = max(1, (int) ($validated['jumlah_halaman'] ?? 1));
        $finishingOptions = $this->getPrintFinishingOptions();
        $finishingKey = $validated['opsi_finishing'] ?? 'tanpa_jilid';
        $finishingConfig = $finishingOptions[$finishingKey] ?? $finishingOptions['tanpa_jilid'];

        $matchedStok = $this->findMatchingInventoryStock($produk, $validated['judul_dokumen'], $validated['spesifikasi'], $isLegacyAtkOrder);

        if ($matchedStok) {
            if ((int) $matchedStok->jumlah_stok <= 0) {
                $msg = "Maaf, stok bahan baku/produk {$matchedStok->nama_bahan} sedang kosong (0). Pesanan tidak dapat diproses.";
                if ($request->expectsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $msg,
                    ], 422);
                }

                return redirect()->back()->withInput()->with('error', $msg);
            }

            if ($isLegacyAtkOrder) {
                if ($kuantitas > (int) $matchedStok->jumlah_stok) {
                    $msg = "Jumlah pesanan melebihi sisa stok yang tersedia (Tersisa: {$matchedStok->jumlah_stok}).";
                    if ($request->expectsJson()) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $msg,
                        ], 422);
                    }

                    return redirect()->back()->withInput()->with('error', $msg);
                }
            } else {
                $requiredPaperUnits = $this->calculateRequiredPaperStockUnits($matchedStok, $estimatedPages * $kuantitas);
                if ($requiredPaperUnits > (int) $matchedStok->jumlah_stok) {
                    $msg = "Jumlah pesanan melebihi sisa stok {$matchedStok->nama_bahan} yang tersedia (Tersisa: {$matchedStok->jumlah_stok} {$matchedStok->satuan}).";
                    if ($request->expectsJson()) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $msg,
                        ], 422);
                    }

                    return redirect()->back()->withInput()->with('error', $msg);
                }
            }
        }

        // Validasi ketersediaan stok bahan finishing/jilid jika dipilih
        if (! $isLegacyAtkOrder && $finishingKey !== 'tanpa_jilid') {
            $estimatedTotalLembar = $estimatedPages * $kuantitas;
            foreach ($finishingConfig['required_stock_codes'] as $finCode) {
                $finStock = InventarisStok::where('kode_bahan', $finCode)->first();
                if (! $finStock) {
                    continue;
                }

                if ((int) $finStock->jumlah_stok <= 0) {
                    $msg = "Maaf, stok bahan finishing {$finStock->nama_bahan} sedang kosong (0). Pesanan tidak dapat diproses.";
                    if ($request->expectsJson()) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $msg,
                        ], 422);
                    }

                    return redirect()->back()->withInput()->with('error', $msg);
                }

                $neededFinUnits = $this->calculateRequiredFinishingUnits($finCode, $kuantitas, $estimatedTotalLembar);
                if ($neededFinUnits > (int) $finStock->jumlah_stok) {
                    $msg = "Stok bahan finishing {$finStock->nama_bahan} tidak mencukupi (Tersisa: {$finStock->jumlah_stok} {$finStock->satuan}).";
                    if ($request->expectsJson()) {
                        return response()->json([
                            'status' => 'error',
                            'message' => $msg,
                        ], 422);
                    }

                    return redirect()->back()->withInput()->with('error', $msg);
                }
            }
        }

        return DB::transaction(function () use ($validated, $user, $request, $produk, $kuantitas, $finishingKey, $finishingConfig) {
            $pelanggan = $user->pelanggan;
            if (! $pelanggan) {
                $pelanggan = Pelanggan::create([
                    'user_id' => $user->user_id,
                    'saldo_poin' => 50,
                ]);
                $pelanggan->update([
                    'kode_member' => Pelanggan::generateUniqueKodeMember((int) $pelanggan->pelanggan_id),
                ]);
            }

            $jumlahHalaman = max(1, (int) ($validated['jumlah_halaman'] ?? 1));

            $berkasId = null;
            if ($request->hasFile('berkas')) {
                $file = $request->file('berkas');

                try {
                    $path = $file->store('berkas_pelanggan', 'local');
                } catch (\Throwable) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
                    $path = $file->storeAs('berkas_pelanggan', Str::random(40).'.'.$ext, 'local');
                }

                if ($this->isPdfFile($file, $path)) {
                    $detectedPages = $this->detectRealPdfPageCount($file, $path);
                    if ($detectedPages !== null && $detectedPages > 0) {
                        $jumlahHalaman = $detectedPages;
                    }
                }

                $berkas = BerkasDokumen::create([
                    'pelanggan_id' => $pelanggan->pelanggan_id,
                    'nama_file' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'ukuran_file' => $file->getSize(),
                    'jumlah_halaman' => $jumlahHalaman,
                    'status_validasi' => 'valid (300 DPI)',
                ]);
                $berkasId = $berkas->berkas_id;
            }

            $biayaFinishing = (int) ($finishingConfig['biaya_per_rangkap'] ?? 0);
            $totalHarga = ($jumlahHalaman * (float) $produk->harga_dasar * $kuantitas) + ($biayaFinishing * $kuantitas);

            $spesifikasiFinal = trim($validated['spesifikasi']);
            if ($finishingKey !== 'tanpa_jilid' && ! str_contains(mb_strtolower($spesifikasiFinal), mb_strtolower($finishingConfig['short_label']))) {
                $spesifikasiFinal .= ' • '.$finishingConfig['short_label'];
            }

            $pesanan = Pesanan::create([
                'pelanggan_id' => $pelanggan->pelanggan_id,
                'nama_pemesan' => $user->nama,
                'tipe_pelanggan' => $pelanggan->kategori_member ?? null,
                'judul_dokumen' => $validated['judul_dokumen'],
                'spesifikasi' => $spesifikasiFinal,
                'tenggat_waktu' => now()->timezone('Asia/Jakarta')->addMinutes(45)->format('H:i').' WIB',
                'jenis_pesanan' => 'online',
                'total_harga' => $totalHarga,
                'volume_halaman' => $jumlahHalaman,
                'status_pesanan' => 'menunggu',
                'metode_pembayaran' => $validated['metode_pembayaran'],
                'waktu_pesan' => now(),
            ]);

            DetailPesanan::create([
                'pesanan_id' => $pesanan->pesanan_id,
                'produk_id' => $produk->produk_id,
                'berkas_id' => $berkasId,
                'kuantitas' => $kuantitas,
                'sub_total' => $totalHarga,
            ]);

            $nextTiket = (AntreanMesin::whereDate('created_at', Carbon::today())->max('nomor_tiket') ?? 0) + 1;

            // Route dynamically to appropriate workshop machine
            $namaMesin = (str_contains(strtolower($spesifikasiFinal.' '.$produk->nama_item), 'warna')
                || str_contains(strtolower($spesifikasiFinal.' '.$produk->nama_item), 'color')
                || str_contains(strtolower($spesifikasiFinal.' '.$produk->nama_item), 'foto'))
                ? 'Mesin Ricoh 2'
                : 'Mesin Konica 1';
            $operator = 'Operator: Budi';

            $antrean = AntreanMesin::create([
                'pesanan_id' => $pesanan->pesanan_id,
                'nomor_tiket' => $nextTiket,
                'status_antrean' => 'menunggu',
                'estimasi_waktu' => 25,
                'nama_mesin' => $namaMesin,
                'nama_operator' => $operator,
                'status_alur' => 'Menunggu',
                'status_pembayaran' => 'lunas',
                'keterangan_tenggat' => 'Est. 45 mnt',
            ]);

            // Allocate loyalty points when customer order is paid (lunas)
            $this->allocateLoyaltyPointsForOrder($pesanan);

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pesanan berhasil dikirim ke antrean online workshop toko.',
                    'pesanan' => $pesanan,
                    'antrean' => $antrean,
                ]);
            }

            return redirect()->to(route('customer.home').'#pesanan-saya')
                ->with('success', 'Pesanan Anda berhasil dikirim ke antrean online workshop toko!');
        });
    }

    /**
     * Store ATK cart order placed by Customer from the customer portal shopping cart.
     * Decrements physical inventory, creates order & queue ticket, and awards points.
     */
    public function storeCustomerCartCheckout(Request $request): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $user->load('pelanggan');

        // Allow cart_data JSON string if passed from HTML hidden field
        if ($request->has('cart_data') && is_string($request->input('cart_data'))) {
            $decoded = json_decode($request->input('cart_data'), true);
            if (is_array($decoded)) {
                $request->merge(['items' => $decoded]);
            }
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.stok_id' => 'required|integer',
            'items.*.nama_item' => 'required|string|max:150',
            'items.*.kuantitas' => 'required|integer|min:1',
            'items.*.harga_satuan' => 'required|numeric|min:0',
            'items.*.sub_total' => 'required|numeric|min:0',
            'total_harga' => 'required|numeric|min:0',
            'metode_pembayaran' => 'required|string|in:qris,transfer,tunai,QRIS,TRANSFER,TUNAI',
            'catatan' => 'nullable|string|max:500',
        ], [
            'items.required' => 'Keranjang belanja Anda masih kosong.',
            'items.min' => 'Pilih minimal satu item ATK untuk dipesan.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        $this->ensureCatalogProductsExist();

        // Stock availability verification (aggregated per stok_id)
        $requestedQtyByStokId = [];
        foreach ($validated['items'] as $item) {
            $stok = InventarisStok::find($item['stok_id']);
            if (! $stok) {
                $stok = InventarisStok::where('nama_bahan', $item['nama_item'])->first();
            }

            if (! $stok || $stok->jumlah_stok <= 0) {
                $itemName = $stok ? $stok->nama_bahan : $item['nama_item'];
                $msg = "Maaf, stok item '{$itemName}' saat ini sedang kosong.";
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 422);
                }

                return redirect()->back()->with('error', $msg);
            }

            $requestedQtyByStokId[$stok->stok_id] = ($requestedQtyByStokId[$stok->stok_id] ?? 0) + (int) $item['kuantitas'];
            if ($requestedQtyByStokId[$stok->stok_id] > $stok->jumlah_stok) {
                $msg = "Pesanan '{$stok->nama_bahan}' melebihi stok yang tersedia (Sisa: {$stok->jumlah_stok}).";
                if ($request->expectsJson()) {
                    return response()->json(['status' => 'error', 'message' => $msg], 422);
                }

                return redirect()->back()->with('error', $msg);
            }
        }

        return DB::transaction(function () use ($validated, $user, $request) {
            $pelanggan = $user->pelanggan;
            if (! $pelanggan) {
                $pelanggan = Pelanggan::create([
                    'user_id' => $user->user_id,
                    'saldo_poin' => 50,
                ]);
                $pelanggan->update([
                    'kode_member' => Pelanggan::generateUniqueKodeMember((int) $pelanggan->pelanggan_id),
                ]);
            }

            // Recalculate authoritative server-side item subtotals & grand total from InventarisStok::estimasi_harga
            $itemStrings = [];
            $resolvedItems = [];
            $serverTotalHarga = 0.0;
            $firstItemName = $validated['items'][0]['nama_item'] ?? 'Item ATK';
            $otherCount = count($validated['items']) - 1;

            foreach ($validated['items'] as $item) {
                $stok = InventarisStok::find($item['stok_id'])
                    ?? InventarisStok::where('nama_bahan', $item['nama_item'])->first();
                $kuantitas = (int) $item['kuantitas'];
                $satuan = $stok ? $stok->satuan : 'Pcs';
                $itemStrings[] = $item['nama_item'].' ('.$kuantitas.' '.$satuan.')';

                $serverUnitPrice = $stok ? (float) $stok->estimasi_harga : (float) $item['harga_satuan'];
                $serverSubTotal = round($serverUnitPrice * $kuantitas, 2);
                $serverTotalHarga += $serverSubTotal;

                $resolvedItems[] = [
                    'nama_item' => $item['nama_item'],
                    'kuantitas' => $kuantitas,
                    'sub_total' => $serverSubTotal,
                ];

                // Decrement stock
                if ($stok) {
                    $stok->decrement('jumlah_stok', $kuantitas);
                }
            }

            $serverTotalHarga = round($serverTotalHarga, 2);

            $spesifikasiSummary = implode(' • ', $itemStrings);
            if (! empty($validated['catatan'])) {
                $spesifikasiSummary .= ' [Catatan: '.$validated['catatan'].']';
            }

            $judulDokumen = 'Beli ATK: '.$firstItemName.($otherCount > 0 ? " (+{$otherCount} item lainnya)" : '');
            $metodeClean = strtolower($validated['metode_pembayaran']);
            $isPaid = in_array($metodeClean, ['qris', 'transfer'], true);

            $pesanan = Pesanan::create([
                'pelanggan_id' => $pelanggan->pelanggan_id,
                'nama_pemesan' => $user->nama,
                'tipe_pelanggan' => $pelanggan->kategori_member ?? 'Member Pelanggan',
                'judul_dokumen' => $judulDokumen,
                'spesifikasi' => $spesifikasiSummary,
                'tenggat_waktu' => 'Siap Diambil di Loket',
                'jenis_pesanan' => 'online',
                'kategori_layanan' => 'Retail ATK',
                'total_harga' => $serverTotalHarga,
                'volume_halaman' => count($validated['items']),
                'status_pesanan' => 'menunggu',
                'stok_terpotong' => true,
                'metode_pembayaran' => strtoupper($metodeClean),
                'waktu_pesan' => now(),
            ]);

            // Save order item details with server-computed subtotals
            foreach ($resolvedItems as $item) {
                $produk = ProdukLayanan::where('nama_item', 'like', '%'.$item['nama_item'].'%')->first();
                if (! $produk) {
                    $produk = ProdukLayanan::where('kategori', 'Alat Tulis & Map')->first()
                        ?? ProdukLayanan::first();
                }

                DetailPesanan::create([
                    'pesanan_id' => $pesanan->pesanan_id,
                    'produk_id' => $produk ? $produk->produk_id : 1,
                    'kuantitas' => $item['kuantitas'],
                    'sub_total' => $item['sub_total'],
                ]);
            }

            $nextTiket = (AntreanMesin::whereDate('created_at', Carbon::today())->max('nomor_tiket') ?? 0) + 1;

            $antrean = AntreanMesin::create([
                'pesanan_id' => $pesanan->pesanan_id,
                'nomor_tiket' => $nextTiket,
                'status_antrean' => 'siap',
                'estimasi_waktu' => 10,
                'nama_mesin' => 'Loket Kasir & Rak ATK',
                'nama_operator' => 'Staf Kasir Retail',
                'status_alur' => 'Siap Diambil',
                'status_pembayaran' => $isPaid ? 'lunas' : 'belum_lunas',
                'keterangan_tenggat' => 'Ambil di Loket',
            ]);

            // Allocate loyalty points & sync monthly revenue only when order is already paid (QRIS/Transfer)
            if ($isPaid) {
                $this->allocateLoyaltyPointsForOrder($pesanan);
                $this->syncMonthlyOmset();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pesanan ATK berhasil dibuat! Silakan ambil barang Anda di loket kasir Matahari Fotocopy.',
                    'pesanan_id' => $pesanan->pesanan_id,
                    'nomor_nota' => $pesanan->nomor_nota,
                    'kode_antrean' => $antrean->kode_antrean,
                    'total_harga' => (float) $pesanan->total_harga,
                    'metode_pembayaran' => $pesanan->metode_pembayaran,
                    'redirect_url' => route('customer.home').'#pesanan-saya',
                ]);
            }

            return redirect()->to(route('customer.home').'#pesanan-saya')
                ->with('success', 'Pesanan ATK Anda (Tiket: '.$antrean->kode_antrean.') berhasil dibuat! Silakan ambil barang di loket kasir.');
        });
    }

    /**
     * Master finishing/binding options for customer online printing (KF-05 / Tabel 4.3).
     *
     * @return array<string, array{
     *     key: string,
     *     label: string,
     *     short_label: string,
     *     biaya_per_rangkap: int,
     *     required_stock_codes: list<string>
     * }>
     */
    protected function getPrintFinishingOptions(): array
    {
        return [
            'tanpa_jilid' => [
                'key' => 'tanpa_jilid',
                'label' => 'Tanpa Jilid (Rp 0)',
                'short_label' => 'Tanpa Jilid',
                'biaya_per_rangkap' => 0,
                'required_stock_codes' => [],
            ],
            'jilid_lakban' => [
                'key' => 'jilid_lakban',
                'label' => 'Jilid Lakban + Mika (+Rp 3.000 / rangkap)',
                'short_label' => 'Jilid Lakban + Mika',
                'biaya_per_rangkap' => 3000,
                'required_stock_codes' => ['J-LKB-BK', 'J-MIK-01'],
            ],
            'jilid_spiral' => [
                'key' => 'jilid_spiral',
                'label' => 'Jilid Spiral Kawat (+Rp 8.000 / rangkap)',
                'short_label' => 'Jilid Spiral Kawat',
                'biaya_per_rangkap' => 8000,
                'required_stock_codes' => ['J-SPR-10', 'J-MIK-01'],
            ],
            'jilid_hardcover' => [
                'key' => 'jilid_hardcover',
                'label' => 'Jilid Hardcover Skripsi (+Rp 25.000 / rangkap)',
                'short_label' => 'Jilid Hardcover Skripsi',
                'biaya_per_rangkap' => 25000,
                'required_stock_codes' => ['J-HDC-A4'],
            ],
            'laminating_a4' => [
                'key' => 'laminating_a4',
                'label' => 'Laminating Panas A4 (+Rp 5.000 / rangkap)',
                'short_label' => 'Laminating Panas A4',
                'biaya_per_rangkap' => 5000,
                'required_stock_codes' => ['J-LMN-A4'],
            ],
        ];
    }

    /**
     * Build a concise default specification summary for each print service.
     */
    protected function getDefaultSpecForPrintProduct(string $productName): string
    {
        $upper = strtoupper($productName);

        if (str_contains($upper, 'PAKET BRANDING')) {
            return 'Paket Branding UMKM • Kartu Nama, X-Banner & Brosur';
        }
        if (str_contains($upper, 'SPANDUK') || str_contains($upper, 'FLEXI')) {
            return 'Spanduk Flexi Korea 440g • Outdoor High-Res';
        }
        if (str_contains($upper, 'STIKER') || str_contains($upper, 'VINYL')) {
            return 'Stiker Vinyl & Transparan Waterproof • Kiss-Cut';
        }
        if (str_contains($upper, 'KARTU NAMA')) {
            return 'Kertas Brief Card / Manila Putih • Kartu Nama Full Color';
        }
        if (str_contains($upper, 'BUKU AGENDA') || str_contains($upper, 'KALENDER')) {
            return 'Buku Agenda & Kalender Meja • Cover Tebal Full Color';
        }
        if (str_contains($upper, 'KALKIR')) {
            return 'Kertas Kalkir A3 80gsm • Drafting';
        }
        if (str_contains($upper, 'ART PAPER') || str_contains($upper, 'BROSUR')) {
            return 'Art Paper A3 150gr Glossy • Full Color';
        }
        if (str_contains($upper, 'FOTO 4R') || str_contains($upper, 'GLOSSY 4R')) {
            return 'Photo Paper 4R Glossy 230gr • Full Color';
        }
        if (str_contains($upper, 'F4') || str_contains($upper, 'FOLIO')) {
            return str_contains($upper, 'WARNA') ? 'Folio F4 75gr • Full Color' : 'Folio F4 75gr • Hitam Putih';
        }
        if (str_contains($upper, '80GR') || str_contains($upper, 'SKRIPSI')) {
            return str_contains($upper, 'WARNA') ? 'HVS A4 80gr Skripsi • Full Color' : 'HVS A4 80gr Skripsi • Hitam Putih';
        }

        return str_contains($upper, 'WARNA') ? 'HVS A4 70gr • Full Color' : 'HVS A4 70gr • Hitam Putih';
    }

    /**
     * Resolve primary paper stock record from inventaris_stok based on product/specification text.
     */
    protected function resolvePaperStockForText(string $text, ?Collection $allStok = null): ?InventarisStok
    {
        $allStok = $allStok ?? InventarisStok::orderBy('stok_id', 'asc')->get();
        if ($allStok->isEmpty()) {
            return null;
        }

        $upper = strtoupper($text);
        $findByCode = fn (string $code): ?InventarisStok => $allStok->first(
            fn (InventarisStok $s) => strtoupper((string) $s->kode_bahan) === $code
        );

        // 0. Media cetak khusus di luar kertas HVS (tidak memblokir & tidak salah memotong K-A4-70)
        if (
            str_contains($upper, 'SPANDUK FLEXI')
            || str_contains($upper, 'SPANDUK')
            || str_contains($upper, 'FLEXI KOREA')
            || str_contains($upper, 'STIKER VINYL')
            || str_contains($upper, 'STIKER')
            || str_contains($upper, 'PAKET BRANDING UMKM')
            || str_contains($upper, 'PAKET BRANDING')
        ) {
            return null;
        }

        // 1. Kartu Nama -> Kertas Brief Card / Manila Putih (K-BC-PUT)
        if (str_contains($upper, 'KARTU NAMA') || str_contains($upper, 'K-BC-PUT')) {
            return $findByCode('K-BC-PUT')
                ?? $allStok->first(function (InventarisStok $s): bool {
                    $name = strtoupper($s->nama_bahan);

                    return str_contains($name, 'BRIEF CARD') || str_contains($name, 'MANILA PUTIH');
                });
        }

        // 2. Buku Agenda / Kalender -> Papan Hardcover (J-HDC-A4)
        if (str_contains($upper, 'BUKU AGENDA') || str_contains($upper, 'KALENDER')) {
            return $findByCode('J-HDC-A4')
                ?? $allStok->first(fn (InventarisStok $s) => str_contains(strtoupper($s->nama_bahan), 'HARDCOVER'));
        }

        // 3. Kertas Kalkir A3
        if (str_contains($upper, 'KALKIR') || str_contains($upper, 'K-KLK-A3')) {
            return $findByCode('K-KLK-A3')
                ?? $allStok->first(fn (InventarisStok $s) => str_contains(strtoupper($s->nama_bahan), 'KALKIR'));
        }

        // 4. Art Paper A3 150gr & Brosur
        if (str_contains($upper, 'ART PAPER') || str_contains($upper, 'A3 150') || str_contains($upper, 'BROSUR') || str_contains($upper, 'K-A3-150')) {
            return $findByCode('K-A3-150')
                ?? $allStok->first(function (InventarisStok $s): bool {
                    $name = strtoupper($s->nama_bahan);

                    return str_contains($name, 'ART PAPER') || (str_contains($name, 'A3') && str_contains($name, '150'));
                });
        }

        // 5. Photo Paper 4R Glossy
        if (str_contains($upper, 'PHOTO PAPER') || str_contains($upper, 'FOTO 4R') || str_contains($upper, 'GLOSSY 4R') || str_contains($upper, 'K-GLS-4R')) {
            return $findByCode('K-GLS-4R')
                ?? $allStok->first(function (InventarisStok $s): bool {
                    $name = strtoupper($s->nama_bahan);

                    return str_contains($name, 'PHOTO PAPER') || str_contains($name, 'GLOSSY 4R');
                });
        }

        // 6. Folio F4 75gr (exclude Ordner F4 / Amplop Folio)
        if (str_contains($upper, 'F4') || str_contains($upper, 'FOLIO') || str_contains($upper, 'K-F4-75')) {
            return $findByCode('K-F4-75')
                ?? $allStok->first(function (InventarisStok $s): bool {
                    $name = strtoupper($s->nama_bahan);

                    return ! str_contains($name, 'ORDNER')
                        && ! str_contains($name, 'AMPLOP')
                        && (str_contains($name, 'F4') || str_contains($name, 'FOLIO'));
                });
        }

        // 7. HVS A4 80gr / Skripsi (skip if explicitly 70gr)
        $isExplicit70gr = str_contains($upper, '70G') || str_contains($upper, '70 GR') || str_contains($upper, '70GR');
        $is80grOrSkripsi = str_contains($upper, '80G')
            || str_contains($upper, '80 GR')
            || str_contains($upper, '80GR')
            || str_contains($upper, 'K-HVS-A480')
            || (! $isExplicit70gr && str_contains($upper, 'SKRIPSI'));

        if ($is80grOrSkripsi) {
            $match80 = $findByCode('K-HVS-A480')
                ?? $allStok->first(function (InventarisStok $s): bool {
                    $name = strtoupper($s->nama_bahan);

                    return str_contains($name, 'A4') && str_contains($name, '80');
                });
            if ($match80) {
                return $match80;
            }
        }

        // 8. Default: HVS A4 70gr
        return $findByCode('K-A4-70')
            ?? $allStok->first(fn (InventarisStok $s) => $s->nama_bahan === 'Kertas HVS A4 70gr')
            ?? $allStok->first(fn (InventarisStok $s) => str_contains(strtoupper($s->nama_bahan), 'HVS A4 70'))
            ?? $allStok->first(fn (InventarisStok $s) => str_contains(strtoupper($s->nama_bahan), 'HVS A4') && ! str_contains(strtoupper($s->nama_bahan), '80'))
            ?? $allStok->first(fn (InventarisStok $s) => str_contains(strtoupper((string) $s->kategori), 'KERTAS'));
    }

    /**
     * Calculate required stock units for a given paper stock item and sheet count.
     */
    protected function calculateRequiredPaperStockUnits(InventarisStok $stok, int $totalLembar): int
    {
        $totalLembar = max(1, $totalLembar);
        $satuanLower = strtolower(trim((string) $stok->satuan));
        $kodeUpper = strtoupper((string) $stok->kode_bahan);

        if ($satuanLower === 'rim') {
            return (int) ceil($totalLembar / 500);
        }

        if ($kodeUpper === 'K-GLS-4R' || ($satuanLower === 'pak' && str_contains(strtolower($stok->nama_bahan), 'photo'))) {
            return (int) ceil($totalLembar / 20);
        }

        return $totalLembar;
    }

    /**
     * Calculate required stock units for a finishing material stock code.
     */
    protected function calculateRequiredFinishingUnits(string $stockCode, int $kuantitas, int $totalLembar): int
    {
        return match (strtoupper($stockCode)) {
            'J-LKB-BK' => max(1, (int) ceil($kuantitas / 10)),
            'J-MIK-01' => max(1, (int) ceil($kuantitas / 25)),
            'J-SPR-10' => max(1, $kuantitas),
            'J-HDC-A4' => max(1, $kuantitas * 2),
            'J-LMN-A4' => max(1, (int) ceil($totalLembar / 20)),
            default => 1,
        };
    }

    /**
     * Find matching physical stock record from inventaris_stok based on product name,
     * order title, or specification.
     */
    protected function findMatchingInventoryStock(ProdukLayanan $produk, string $judulDokumen, string $spesifikasi, bool $isLegacyAtkOrder = false): ?InventarisStok
    {
        $allStok = InventarisStok::orderBy('stok_id', 'asc')->get();
        if ($allStok->isEmpty()) {
            return null;
        }

        $haystack = mb_strtolower($produk->nama_item.' '.$judulDokumen.' '.$spesifikasi);
        $produkNamaLower = mb_strtolower(trim($produk->nama_item));

        if (! $isLegacyAtkOrder) {
            $produkUpper = strtoupper($produk->nama_item);
            if (
                str_contains($produkUpper, 'SPANDUK')
                || str_contains($produkUpper, 'FLEXI')
                || str_contains($produkUpper, 'STIKER')
                || str_contains($produkUpper, 'VINYL')
                || str_contains($produkUpper, 'PAKET BRANDING')
            ) {
                return null;
            }
        }

        // 1. Direct substring match on full nama_bahan (longest match first — essential for legacy ATK orders)
        $sortedStok = $allStok->sortByDesc(fn (InventarisStok $s) => mb_strlen($s->nama_bahan));
        foreach ($sortedStok as $stok) {
            $namaBahanLower = mb_strtolower(trim($stok->nama_bahan));
            if ($namaBahanLower !== '' && str_contains($haystack, $namaBahanLower)) {
                return $stok;
            }
            if ($isLegacyAtkOrder && mb_strlen($produkNamaLower) >= 4 && str_contains($namaBahanLower, $produkNamaLower)) {
                return $stok;
            }
        }

        if ($isLegacyAtkOrder) {
            return null;
        }

        // 2. Accurate print-service paper mapping (prioritize product + specification before title)
        return $this->resolvePaperStockForText($produk->nama_item.' '.$spesifikasi, $allStok)
            ?? $this->resolvePaperStockForText($produk->nama_item.' '.$spesifikasi.' '.$judulDokumen, $allStok);
    }

    /**
     * Check whether the uploaded file is a PDF document.
     */
    protected function isPdfFile(UploadedFile $file, ?string $storedPath = null): bool
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $clientMime = strtolower((string) $file->getClientMimeType());

        if ($ext === 'pdf' || str_contains($clientMime, 'pdf')) {
            return true;
        }

        if ($storedPath && Storage::disk('local')->exists($storedPath)) {
            $head = (string) Storage::disk('local')->get($storedPath);
            if (str_starts_with(ltrim($head), '%PDF-')) {
                return true;
            }
        }

        try {
            $detectedMime = strtolower((string) $file->getMimeType());

            return str_contains($detectedMime, 'pdf');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Detect actual PDF page count from raw PDF structure, returning null when no page markers exist.
     */
    protected function detectRealPdfPageCount(UploadedFile|string $file, ?string $storedPath = null): ?int
    {
        $content = '';

        if ($storedPath && Storage::disk('local')->exists($storedPath)) {
            $content = (string) Storage::disk('local')->get($storedPath);
        }

        if ($content === '') {
            $filePath = $file instanceof UploadedFile ? ($file->getRealPath() ?: $file->getPathname()) : $file;
            if ($filePath && is_file($filePath)) {
                $content = (string) @file_get_contents($filePath);
            }
        }

        if ($content === '') {
            return null;
        }

        // 1. Match individual /Type /Page dictionary objects (excluding /Pages)
        $pageObjectCount = preg_match_all('/\/Type\s*\/Page(?!s)\b/i', $content, $pageMatches);

        // 2. Inspect /Count N entries in /Pages tree dictionaries
        $treeCount = 0;
        if (preg_match_all('/\/Type\s*\/Pages\b[^>]*?\/Count\s+(\d+)/is', $content, $treeMatches) && ! empty($treeMatches[1])) {
            $treeCount = max(array_map('intval', $treeMatches[1]));
        } elseif (preg_match_all('/\/Count\s+(\d+)/i', $content, $countMatches) && ! empty($countMatches[1])) {
            $treeCount = max(array_map('intval', $countMatches[1]));
        }

        $detectedPages = max((int) $pageObjectCount, (int) $treeCount);

        return $detectedPages > 0 ? $detectedPages : null;
    }

    /**
     * Native stream/regex parser to calculate real PDF page count (KF-04).
     */
    public function parsePdfPageCount(UploadedFile|string $file, ?string $storedPath = null): int
    {
        return $this->detectRealPdfPageCount($file, $storedPath) ?? 1;
    }

    /**
     * Automatically deduct raw paper, finishing, and high-volume toner stock from inventaris_stok
     * based on order specification & volume (KF-13).
     */
    protected function deductInventoryStockForOrder(Pesanan $pesanan): ?InventarisStok
    {
        if ($pesanan->stok_terpotong === true) {
            return null;
        }

        $pesanan->loadMissing('detailPesanan.produkLayanan');

        $productNames = $pesanan->detailPesanan
            ->map(fn ($d) => $d->produkLayanan?->nama_item ?? '')
            ->filter()
            ->implode(' ');

        $primarySpec = trim($productNames.' '.($pesanan->spesifikasi ?? ''));
        $specCombined = strtoupper(trim($primarySpec.' '.($pesanan->judul_dokumen ?? '')));

        $allStok = InventarisStok::orderBy('stok_id', 'asc')->get();
        if ($allStok->isEmpty()) {
            return null;
        }

        // 1. Resolve primary paper stock (prioritize product + specification before title)
        $stok = $this->resolvePaperStockForText($primarySpec !== '' ? $primarySpec : $specCombined, $allStok);
        if (! $stok) {
            return null;
        }

        $volumeHalaman = max(1, (int) ($pesanan->volume_halaman ?? 1));
        $kuantitas = max(1, (int) ($pesanan->detailPesanan->sum('kuantitas') ?: 1));
        $totalLembar = $volumeHalaman * $kuantitas;

        $potongan = $this->calculateRequiredPaperStockUnits($stok, $totalLembar);
        $stok->update([
            'jumlah_stok' => max(0, (int) $stok->jumlah_stok - $potongan),
        ]);

        // 2. Deduct finishing/binding materials when specified
        $deductByCode = function (string $code, int $qty): void {
            if ($qty <= 0) {
                return;
            }

            $finStock = InventarisStok::where('kode_bahan', $code)->first();
            if ($finStock && (int) $finStock->jumlah_stok > 0) {
                $finStock->update([
                    'jumlah_stok' => max(0, (int) $finStock->jumlah_stok - $qty),
                ]);
            }
        };

        if (str_contains($specCombined, 'JILID LAKBAN')) {
            $deductByCode('J-LKB-BK', $this->calculateRequiredFinishingUnits('J-LKB-BK', $kuantitas, $totalLembar));
            $deductByCode('J-MIK-01', $this->calculateRequiredFinishingUnits('J-MIK-01', $kuantitas, $totalLembar));
        }
        if (str_contains($specCombined, 'JILID SPIRAL')) {
            $deductByCode('J-SPR-10', $this->calculateRequiredFinishingUnits('J-SPR-10', $kuantitas, $totalLembar));
        }
        if (str_contains($specCombined, 'HARDCOVER') && strtoupper((string) $stok->kode_bahan) !== 'J-HDC-A4') {
            $deductByCode('J-HDC-A4', $this->calculateRequiredFinishingUnits('J-HDC-A4', $kuantitas, $totalLembar));
        }
        if (str_contains($specCombined, 'LAMINATING')) {
            $deductByCode('J-LMN-A4', $this->calculateRequiredFinishingUnits('J-LMN-A4', $kuantitas, $totalLembar));
        }

        // 3. Realistic ink/toner deduction ONLY for high-volume print jobs (>= 250 sheets)
        if ($totalLembar >= 250) {
            $isColor = str_contains($specCombined, 'WARNA')
                || str_contains($specCombined, 'COLOR')
                || str_contains($specCombined, 'FOTO')
                || str_contains($specCombined, 'ART PAPER');

            if ($isColor) {
                $deductByCode('T-RIC-CY', 1);
            } else {
                $tonerBw = InventarisStok::where('kode_bahan', 'T-KON-BK')->first()
                    ?? InventarisStok::where('nama_bahan', 'Tinta Botol Hitam')->first();
                if ($tonerBw && (int) $tonerBw->jumlah_stok > 0) {
                    $tonerBw->update([
                        'jumlah_stok' => max(0, (int) $tonerBw->jumlah_stok - 1),
                    ]);
                }
            }
        }

        if ($pesanan->exists) {
            $pesanan->update(['stok_terpotong' => true]);
        } else {
            $pesanan->stok_terpotong = true;
        }

        return $stok->fresh();
    }

    public function getLoyaltyProgramConfig(): array
    {
        $default = [
            'poin_dasar_transaksi' => 1,
            'kelipatan_nominal_bonus' => 10000,
            'nominal_per_poin' => 10000,
            'stamp_per_transaksi' => 1,
            'masa_berlaku_bulan' => 12,
        ];

        $filePath = storage_path('app/loyalty_program_config.json');
        if (file_exists($filePath)) {
            $saved = json_decode((string) @file_get_contents($filePath), true);
            if (is_array($saved)) {
                return array_merge($default, $saved);
            }
        }

        return $default;
    }

    /**
     * Automatically allocate loyalty points when a registered customer's order is paid/completed (KF-15).
     * Grants loyalty points based on tiered policy:
     * - Base: 1 transaction = 1 point
     * - Tier bonus: > 10k gets 2, > 20k gets 3, > 30k gets 4, etc.
     */
    protected function allocateLoyaltyPointsForOrder(Pesanan $pesanan): int
    {
        if ($pesanan->poin_teralokasi === true) {
            return 0;
        }

        if (! $pesanan->pelanggan_id) {
            return 0;
        }

        $pelanggan = Pelanggan::find($pesanan->pelanggan_id);
        if (! $pelanggan) {
            return 0;
        }

        $totalHarga = (float) $pesanan->total_harga;
        if ($totalHarga <= 0) {
            return 0;
        }

        $config = $this->getLoyaltyProgramConfig();
        $poinDasar = max(1, (int) ($config['poin_dasar_transaksi'] ?? 1));
        $kelipatan = max(1000, (int) ($config['kelipatan_nominal_bonus'] ?? ($config['nominal_per_poin'] ?? 10000)));
        $stampMasuk = max(1, (int) ($config['stamp_per_transaksi'] ?? 1));

        // 1 poin dasar transaksi + 1 poin tiap melampaui kelipatan nominal
        $bonus = (int) floor(($totalHarga - 1) / $kelipatan);
        $poinMasuk = $poinDasar + max(0, $bonus);

        if ($poinMasuk <= 0) {
            return 0;
        }

        return DB::transaction(function () use ($pelanggan, $pesanan, $poinMasuk, $stampMasuk, $totalHarga) {
            $newKunjungan = (int) $pelanggan->total_kunjungan + $stampMasuk;
            $newBelanja = round((float) $pelanggan->total_belanja + $totalHarga, 2);
            $newSaldoPoin = (int) $pelanggan->saldo_poin + $poinMasuk;

            $newTier = match (true) {
                $newKunjungan >= 20 => 'VIP Platinum',
                $newKunjungan >= 10 => 'Emas',
                $newKunjungan >= 5 => 'Reguler',
                default => 'Pemula',
            };

            $pelanggan->update([
                'saldo_poin' => $newSaldoPoin,
                'total_kunjungan' => $newKunjungan,
                'total_belanja' => $newBelanja,
                'loyalty_tier' => $newTier,
                'terakhir_kunjungan' => now(),
            ]);

            ProgramLoyalitas::create([
                'pelanggan_id' => $pelanggan->pelanggan_id,
                'jumlah_poin_masuk' => $poinMasuk,
                'jumlah_poin_keluar' => 0,
                'tanggal_transaksi' => now(),
            ]);

            if ($pesanan->exists) {
                $pesanan->update(['poin_teralokasi' => true]);
            } else {
                $pesanan->poin_teralokasi = true;
            }

            return $poinMasuk;
        });
    }

    /**
     * Calculate key operational dashboard metrics and trends.
     */
    protected function calculateDashboardStats(): array
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        $pesananHariIni = Pesanan::whereDate('waktu_pesan', $today)->count();
        $pesananKemarin = Pesanan::whereDate('waktu_pesan', $yesterday)->count();
        $pesananTrendPercent = $pesananKemarin > 0
            ? (int) round((($pesananHariIni - $pesananKemarin) / $pesananKemarin) * 100)
            : null;
        $pesananSelesai = Pesanan::whereDate('waktu_pesan', $today)->where('status_pesanan', 'selesai')->count();
        $pesananProses = Pesanan::whereDate('waktu_pesan', $today)->where('status_pesanan', '!=', 'selesai')->count();

        $pendapatanShift = (float) Pesanan::terbayar()->whereDate('waktu_pesan', $today)->sum('total_harga');
        $targetShift = 1500000;
        $persentasePendapatan = $targetShift > 0 ? min(100, round(($pendapatanShift / $targetShift) * 100)) : 0;

        $activeQueueQuery = AntreanMesin::where('status_antrean', '!=', 'selesai');
        $antreanAktif = $activeQueueQuery->count();
        $estTunggu = (int) $activeQueueQuery->sum('estimasi_waktu');

        $antreanWalkIn = AntreanMesin::where('status_antrean', '!=', 'selesai')
            ->whereHas('pesanan', fn ($q) => $q->where('jenis_pesanan', 'walk-in'))
            ->count();

        $antreanOnline = AntreanMesin::where('status_antrean', '!=', 'selesai')
            ->whereHas('pesanan', fn ($q) => $q->whereIn('jenis_pesanan', ['online', 'web', 'wa']))
            ->count();

        $bahanKritisList = InventarisStok::whereColumn('jumlah_stok', '<=', 'batas_minimum')->get();
        $bahanKritisCount = $bahanKritisList->count();

        // Payment method breakdown (case-insensitive across MySQL & SQLite)
        $qrisTotal = (float) Pesanan::terbayar()
            ->whereDate('waktu_pesan', $today)
            ->whereRaw('LOWER(metode_pembayaran) = ?', ['qris'])
            ->sum('total_harga');
        $tunaiTotal = (float) Pesanan::terbayar()
            ->whereDate('waktu_pesan', $today)
            ->whereRaw('LOWER(metode_pembayaran) = ?', ['tunai'])
            ->sum('total_harga');
        $transferTotal = (float) Pesanan::terbayar()
            ->whereDate('waktu_pesan', $today)
            ->whereRaw('LOWER(metode_pembayaran) IN (?, ?)', ['transfer', 'edc'])
            ->sum('total_harga');

        $totalMetode = $qrisTotal + $tunaiTotal + $transferTotal;
        $qrisPercent = $totalMetode > 0 ? round(($qrisTotal / $totalMetode) * 100) : 0;
        $tunaiPercent = $totalMetode > 0 ? round(($tunaiTotal / $totalMetode) * 100) : 0;
        $transferPercent = $totalMetode > 0 ? round(($transferTotal / $totalMetode) * 100) : 0;

        // Material consumption today
        $totalKuantitasCetak = DetailPesanan::whereHas('pesanan', fn ($q) => $q->whereDate('waktu_pesan', $today))
            ->whereHas('produkLayanan', fn ($q) => $q->where('kategori', 'Jasa Cetak'))
            ->sum('kuantitas');

        $totalJilid = DetailPesanan::whereHas('pesanan', fn ($q) => $q->whereDate('waktu_pesan', $today))
            ->whereHas('produkLayanan', fn ($q) => $q->where('kategori', 'Jilid'))
            ->sum('kuantitas');

        // 7-day trend
        $tren7Hari = [];
        $totalOmzet7Hari = 0;
        $startDate = Carbon::today()->subDays(6);

        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->copy()->addDays($i);
            $dayLabel = match ($date->dayOfWeek) {
                0 => 'Min',
                1 => 'Sen',
                2 => 'Sel',
                3 => 'Rab',
                4 => 'Kamis',
                5 => 'Jum',
                6 => 'Sab',
            }.' ('.$date->format('j').')';

            $dailyRevenue = (float) Pesanan::terbayar()->whereDate('waktu_pesan', $date)->sum('total_harga');
            $totalOmzet7Hari += $dailyRevenue;

            $tren7Hari[] = [
                'date' => $date->format('Y-m-d'),
                'label' => $dayLabel,
                'revenue' => $dailyRevenue,
                'is_today' => $date->isToday(),
            ];
        }

        $rataRataOmzetHarian = round($totalOmzet7Hari / 7);

        // 4-week trend (4 blocks of 7 days ending today, paid orders only)
        $tren4Minggu = [];
        $totalOmzet4Minggu = 0.0;
        $firstWeekStart = Carbon::today()->subDays(27);

        for ($w = 3; $w >= 0; $w--) {
            $weekEnd = Carbon::today()->subDays($w * 7)->endOfDay();
            $weekStart = $weekEnd->copy()->subDays(6)->startOfDay();

            $weeklyRevenue = (float) Pesanan::terbayar()
                ->whereBetween('waktu_pesan', [$weekStart, $weekEnd])
                ->sum('total_harga');
            $totalOmzet4Minggu += $weeklyRevenue;

            $weekLabel = $weekStart->month === $weekEnd->month
                ? $weekStart->format('j').'-'.$weekEnd->format('j M')
                : $weekStart->format('j M').'-'.$weekEnd->format('j M');

            $tren4Minggu[] = [
                'label' => $weekLabel,
                'revenue' => $weeklyRevenue,
                'is_current' => $w === 0,
            ];
        }

        $rataRataPendapatanMingguan = round($totalOmzet4Minggu / 4);

        return [
            'pesanan_hari_ini' => $pesananHariIni,
            'pesanan_kemarin' => $pesananKemarin,
            'pesanan_trend_percent' => $pesananTrendPercent,
            'pesanan_selesai' => $pesananSelesai,
            'pesanan_proses' => $pesananProses,
            'pendapatan_shift' => $pendapatanShift,
            'target_shift' => $targetShift,
            'persentase_pendapatan' => $persentasePendapatan,
            'antrean_aktif' => $antreanAktif,
            'est_tunggu' => $estTunggu,
            'antrean_walk_in' => $antreanWalkIn,
            'antrean_online' => $antreanOnline,
            'bahan_kritis_count' => $bahanKritisCount,
            'bahan_kritis_items' => $bahanKritisList,
            'pembayaran' => [
                'qris' => $qrisTotal,
                'tunai' => $tunaiTotal,
                'transfer' => $transferTotal,
                'qris_percent' => $qrisPercent,
                'tunai_percent' => $tunaiPercent,
                'transfer_percent' => $transferPercent,
                'total' => $totalMetode,
            ],
            'konsumsi' => [
                'kertas_hvs_rim' => $totalKuantitasCetak > 0 ? round($totalKuantitasCetak / 500, 1) : 0,
                'jilid_buku' => (int) $totalJilid,
            ],
            'tren_7_hari' => $tren7Hari,
            'rata_rata_omzet_harian' => $rataRataOmzetHarian,
            'periode_7_hari' => $startDate->format('j').' - '.Carbon::today()->format('j M'),
            'tren_4_minggu' => $tren4Minggu,
            'rata_rata_pendapatan_mingguan' => $rataRataPendapatanMingguan,
            'periode_4_minggu' => $firstWeekStart->format('j M').' - '.Carbon::today()->format('j M'),
        ];
    }

    /**
     * Calculate Workshop and Machine Loads stats.
     */
    protected function calculateWorkshopStats(): array
    {
        $activeQueues = AntreanMesin::with('pesanan')
            ->where('status_antrean', '!=', 'selesai')
            ->where('status_alur', '!=', 'Selesai')
            ->where(function ($q) {
                $q->whereNull('nama_mesin')
                    ->orWhere('nama_mesin', '!=', 'Loket Kasir & Rak ATK');
            })
            ->whereHas('pesanan', function ($q) {
                $q->where('kategori_layanan', '!=', 'Retail ATK')
                    ->where('judul_dokumen', 'not like', 'Beli ATK%');
            })
            ->get();

        $totalCount = $activeQueues->count();

        $masukCount = $activeQueues->filter(fn ($q) => in_array(strtolower($q->status_alur ?? $q->status_antrean), ['menunggu', 'order masuk']))->count();
        $diterimaCount = $activeQueues->filter(fn ($q) => in_array(strtolower($q->status_alur ?? $q->status_antrean), ['diterima']))->count();
        $prosesCount = $activeQueues->filter(fn ($q) => in_array(strtolower($q->status_alur ?? $q->status_antrean), ['sedang diproses', 'sedang cetak', 'sedang jilid', 'menunggu bahan', 'cetak', 'salin', 'finishing', 'proses']))->count();
        $siapCount = $activeQueues->filter(fn ($q) => in_array(strtolower($q->status_alur ?? $q->status_antrean), ['siap diambil', 'siap', 'siap_pickup']))->count();

        $konicaQueues = $activeQueues->filter(fn ($q) => str_contains(strtolower($q->nama_mesin ?? ''), 'konica 1') || str_contains(strtolower($q->pesanan?->judul_dokumen ?? ''), 'skripsi'))->count();
        $ricohQueues = $activeQueues->filter(fn ($q) => str_contains(strtolower($q->nama_mesin ?? ''), 'ricoh'))->count();
        $canonQueues = $activeQueues->filter(fn ($q) => str_contains(strtolower($q->nama_mesin ?? ''), 'canon') || str_contains(strtolower($q->nama_mesin ?? ''), 'kasir a'))->count();

        if ($totalCount === 0) {
            $konicaPct = 0;
            $konicaStatus = 'Standby • Siap Order';
            $ricohPct = 0;
            $ricohStatus = 'Standby • Siap Order';
            $canonPct = 0;
            $canonStatus = 'Standby • Siap Order';
        } else {
            if ($konicaQueues >= 3) {
                $konicaPct = 85;
                $konicaStatus = "Beban Sibuk (Queue: {$konicaQueues})";
            } elseif ($konicaQueues > 0) {
                $konicaPct = 60;
                $konicaStatus = "Stabil (Queue: {$konicaQueues})";
            } else {
                $konicaPct = 0;
                $konicaStatus = 'Standby • Siap Order';
            }

            $ricohPct = $ricohQueues > 0 ? 40 : 0;
            $ricohStatus = $ricohQueues > 0 ? "Stabil (Queue: {$ricohQueues})" : 'Standby • Siap Order';

            $canonPct = $canonQueues > 0 ? min(100, $canonQueues * 25) : 0;
            $canonStatus = $canonQueues > 0 ? "Beban Aktif (Queue: {$canonQueues})" : 'Standby • Siap Order';
        }

        return [
            'total' => $totalCount,
            'masuk' => $masukCount,
            'diterima' => $diterimaCount,
            'proses' => $prosesCount,
            'siap' => $siapCount,
            'selesai' => AntreanMesin::where('status_antrean', 'selesai')->orWhere('status_alur', 'Selesai')->count(),
            'machines' => [
                'konica' => [
                    'nama' => 'MESIN KONICA 1 • HEAVY',
                    'sub' => 'Cetak Skripsi',
                    'status' => $konicaStatus,
                    'pct' => $konicaPct,
                    'queue' => $konicaQueues,
                ],
                'ricoh' => [
                    'nama' => 'MESIN RICOH 2 • DIGITAL',
                    'sub' => 'Warna High-speed',
                    'status' => $ricohStatus,
                    'pct' => $ricohPct,
                    'queue' => $ricohQueues,
                ],
                'canon' => [
                    'nama' => 'CANON 3 / KASIR A',
                    'sub' => 'Fotokopi Dokumen',
                    'status' => $canonStatus,
                    'pct' => $canonPct,
                    'queue' => $canonQueues,
                ],
            ],
        ];
    }

    /**
     * Display the Kasir POS Walk-in page.
     */
    public function walkInIndex(Request $request): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $this->ensureInventoryItemsExist();
        $this->ensureCatalogProductsExist();

        $todayWalkInOrders = Pesanan::with(['pelanggan.user', 'detailPesanan.produkLayanan'])
            ->where('jenis_pesanan', 'walk-in')
            ->whereDate('waktu_pesan', Carbon::today())
            ->orderBy('waktu_pesan', 'desc')
            ->get();

        $todayOmset = (float) $todayWalkInOrders->sum('total_harga');
        $todayCount = $todayWalkInOrders->count();

        // Calculate next invoice code dynamically
        $maxPesananId = Pesanan::max('pesanan_id') ?? 0;
        $nextNotaCode = '#W-'.(1000 + $maxPesananId + 1);

        $activeAntreanCount = AntreanMesin::where('status_antrean', '!=', 'selesai')->count();

        $categories = [
            'Semua Item',
            'Fotokopi & Print',
            'Alat Tulis & Map',
            'Jilid & Finishing',
            'Jasa & Lainnya',
        ];

        $catalogProducts = ProdukLayanan::where('status_aktif', true)
            ->orderBy('kategori', 'asc')
            ->orderBy('nama_item', 'asc')
            ->get();

        $inventoryStockMap = InventarisStok::all()->keyBy('nama_bahan');

        foreach ($catalogProducts as $prod) {
            $stok = $this->findMatchingInventarisStok($prod->nama_item);
            $prod->stok_item = $stok;
            $prod->stok_qty = $stok ? (int) $stok->jumlah_stok : null;
            $prod->is_habis = ($prod->stok_qty !== null && $prod->stok_qty <= 0);
        }

        $members = Pelanggan::with('user')
            ->orderBy('pelanggan_id', 'asc')
            ->get();

        // Sync monthly revenue report
        $this->syncMonthlyOmset();

        return view('admin.walkin', compact(
            'user',
            'todayWalkInOrders',
            'todayOmset',
            'todayCount',
            'nextNotaCode',
            'activeAntreanCount',
            'categories',
            'catalogProducts',
            'inventoryStockMap',
            'members'
        ));
    }

    /**
     * Return live data for Kasir Walk-in POS.
     */
    public function walkInLiveData(): JsonResponse
    {
        $todayWalkInOrders = Pesanan::with(['pelanggan.user', 'detailPesanan.produkLayanan'])
            ->where('jenis_pesanan', 'walk-in')
            ->whereDate('waktu_pesan', Carbon::today())
            ->orderBy('waktu_pesan', 'desc')
            ->get();

        $todayOmset = (float) $todayWalkInOrders->sum('total_harga');
        $todayCount = $todayWalkInOrders->count();

        $maxPesananId = Pesanan::max('pesanan_id') ?? 0;
        $nextNotaCode = '#W-'.(1000 + $maxPesananId + 1);
        $activeAntreanCount = AntreanMesin::where('status_antrean', '!=', 'selesai')->count();

        $orders = $todayWalkInOrders->map(function ($order) {
            return [
                'id' => $order->pesanan_id,
                'no_nota' => $order->kode_nota_walkin,
                'waktu' => $order->waktu_transaksi_format,
                'nama' => $order->display_name,
                'tipe' => $order->display_tipe,
                'items_summary' => $order->spesifikasi ?: $order->display_judul,
                'total' => (float) $order->total_harga,
                'total_formatted' => 'Rp '.number_format((float) $order->total_harga, 0, ',', '.'),
                'metode' => strtoupper($order->metode_pembayaran),
                'metode_badge_class' => $order->metode_badge_class,
            ];
        });

        $catalog = ProdukLayanan::where('status_aktif', true)
            ->orderBy('kategori', 'asc')
            ->orderBy('nama_item', 'asc')
            ->get()
            ->map(function ($prod) {
                $stokItem = $this->findMatchingInventarisStok($prod->nama_item);
                $stokQty = $stokItem ? (int) $stokItem->jumlah_stok : null;
                $isHabis = ($stokQty !== null && $stokQty <= 0);

                return [
                    'produk_id' => $prod->produk_id,
                    'nama_item' => $prod->nama_item,
                    'kategori' => $prod->kategori,
                    'harga_dasar' => (float) $prod->harga_dasar,
                    'stok_id' => $stokItem?->stok_id,
                    'stok_qty' => $stokQty,
                    'jumlah_stok' => $stokQty,
                    'satuan' => $stokItem?->satuan ?? '',
                    'is_habis' => $isHabis,
                ];
            });

        return response()->json([
            'status' => 'success',
            'todayOmset' => $todayOmset,
            'todayOmsetFormatted' => 'Rp '.number_format($todayOmset, 0, ',', '.'),
            'todayCount' => $todayCount,
            'nextNotaCode' => $nextNotaCode,
            'activeAntreanCount' => $activeAntreanCount,
            'orders' => $orders,
            'catalog' => $catalog,
        ]);
    }

    /**
     * Store POS walk-in transaction (checkout).
     */
    public function storeWalkInCheckout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nama_pemesan' => 'required|string|max:150',
            'tipe_pelanggan' => 'nullable|string|max:100',
            'pelanggan_id' => 'nullable|exists:pelanggan,pelanggan_id',
            'items' => 'required|array|min:1',
            'items.*.nama_item' => 'required|string',
            'items.*.kuantitas' => 'required|integer|min:1',
            'items.*.harga_satuan' => 'required|numeric|min:0',
            'items.*.sub_total' => 'required|numeric|min:0',
            'items.*.rincian' => 'nullable|string',
            'items.*.produk_id' => 'nullable',
            'subtotal' => 'required|numeric|min:0',
            'diskon' => 'nullable|numeric|min:0',
            'total_harga' => 'required|numeric|min:0',
            'metode_pembayaran' => 'required|string',
            'uang_diterima' => 'nullable|numeric',
            'kembalian' => 'nullable|numeric',
            'kirim_workshop' => 'nullable|boolean',
        ]);

        $this->ensureCatalogProductsExist();

        // Validasi stok produk: tolak jika stok habis (0) atau kuantitas melebihi sisa stok
        $requestedQtyByStokId = [];
        foreach ($validated['items'] as $item) {
            $stokItem = $this->findMatchingInventarisStok($item['nama_item']);
            if (! $stokItem) {
                continue;
            }

            if ((int) $stokItem->jumlah_stok <= 0) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Stok produk habis. Produk tidak dapat ditambahkan ke nota.',
                ], 422);
            }

            $requestedQtyByStokId[$stokItem->stok_id] = ($requestedQtyByStokId[$stokItem->stok_id] ?? 0) + (int) $item['kuantitas'];
            if ($requestedQtyByStokId[$stokItem->stok_id] > (int) $stokItem->jumlah_stok) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Jumlah pembelian '{$stokItem->nama_bahan}' melebihi sisa stok yang tersedia (Tersisa: {$stokItem->jumlah_stok} {$stokItem->satuan}).",
                ], 422);
            }
        }

        return DB::transaction(function () use ($validated) {
            // Recalculate authoritative subtotal, bounded discount, and final total on the server
            $serverSubtotal = 0.0;
            $computedItems = [];
            $itemStrings = [];
            foreach ($validated['items'] as $item) {
                $qty = (int) $item['kuantitas'];
                $unitPrice = (float) $item['harga_satuan'];
                $lineSubTotal = round($qty * $unitPrice, 2);
                $serverSubtotal += $lineSubTotal;

                $computedItems[] = array_merge($item, [
                    'kuantitas' => $qty,
                    'harga_satuan' => $unitPrice,
                    'server_sub_total' => $lineSubTotal,
                ]);

                $sub = $item['nama_item'].' ('.$qty.'x)';
                if (! empty($item['rincian'])) {
                    $sub = $item['nama_item'].' '.$item['rincian'].' ('.$qty.'x)';
                }
                $itemStrings[] = $sub;
            }
            $serverSubtotal = round($serverSubtotal, 2);
            $serverDiskon = min(max(0.0, (float) ($validated['diskon'] ?? 0)), $serverSubtotal);
            $serverTotal = round(max(0.0, $serverSubtotal - $serverDiskon), 2);

            $spesifikasiSummary = implode(' + ', $itemStrings);
            $judulUtama = $computedItems[0]['nama_item'] ?? 'Penjualan Walk-in Kasir';

            $kirimWorkshop = ! empty($validated['kirim_workshop']);

            $pesanan = Pesanan::create([
                'pelanggan_id' => $validated['pelanggan_id'] ?? null,
                'nama_pemesan' => $validated['nama_pemesan'],
                'tipe_pelanggan' => Str::limit($validated['tipe_pelanggan'] ?? 'Walk-in Tamu', 50, ''),
                'judul_dokumen' => Str::limit($judulUtama, 200, ''),
                'spesifikasi' => $spesifikasiSummary,
                'tenggat_waktu' => now()->timezone('Asia/Jakarta')->addMinutes(15)->format('H:i').' WIB',
                'jenis_pesanan' => 'walk-in',
                'total_harga' => $serverTotal,
                'status_pesanan' => $kirimWorkshop ? 'proses' : 'selesai',
                'metode_pembayaran' => strtoupper($validated['metode_pembayaran']),
                'waktu_pesan' => now(),
            ]);

            // Save details & deduct stock for matching inventory items
            $hasPhysicalItemDeducted = false;
            $hasUnmatchedPrintItem = false;

            foreach ($computedItems as $item) {
                $produkId = $item['produk_id'] ?? null;
                if (! $produkId || ! ProdukLayanan::where('produk_id', $produkId)->exists()) {
                    $prod = ProdukLayanan::where('nama_item', 'like', '%'.$item['nama_item'].'%')->first();
                    $produkId = $prod?->produk_id ?? (ProdukLayanan::first()?->produk_id ?? 1);
                }

                DetailPesanan::create([
                    'pesanan_id' => $pesanan->pesanan_id,
                    'produk_id' => $produkId,
                    'kuantitas' => $item['kuantitas'],
                    'sub_total' => $item['server_sub_total'],
                ]);

                // Integrasi Manajemen Stok: Pengurangan stok langsung untuk barang/bahan ATK & Jilid yang dibeli
                $stokItem = $this->findMatchingInventarisStok($item['nama_item']);
                if ($stokItem) {
                    $stokItem->decrement('jumlah_stok', min((int) $stokItem->jumlah_stok, (int) $item['kuantitas']));
                    $hasPhysicalItemDeducted = true;
                } else {
                    $itemNameLower = strtolower($item['nama_item']);
                    if (
                        str_contains($itemNameLower, 'cetak')
                        || str_contains($itemNameLower, 'fotokopi')
                        || str_contains($itemNameLower, 'fotocopy')
                        || str_contains($itemNameLower, 'print')
                    ) {
                        $hasUnmatchedPrintItem = true;
                    }
                }
            }

            // Deduct paper materials ONLY if there is an unmatched printing/photocopy service item
            if ($hasUnmatchedPrintItem) {
                $this->deductInventoryStockForOrder($pesanan);
            } elseif ($hasPhysicalItemDeducted) {
                $pesanan->update(['stok_terpotong' => true]);
            }

            // Jika kirim_workshop dicentang, masukkan ke antrean pengerjaan (antrean_mesin)
            $antrean = null;
            if ($kirimWorkshop) {
                $nextTiket = (AntreanMesin::whereDate('created_at', Carbon::today())->max('nomor_tiket') ?? 0) + 1;
                $namaMesin = str_contains(strtolower($spesifikasiSummary), 'warna') ? 'Mesin Ricoh 2' : 'Mesin Konica 1';

                $antrean = AntreanMesin::create([
                    'pesanan_id' => $pesanan->pesanan_id,
                    'nomor_tiket' => $nextTiket,
                    'status_antrean' => 'menunggu',
                    'estimasi_waktu' => 15,
                    'nama_mesin' => $namaMesin,
                    'nama_operator' => Auth::user()?->nama ?? 'Operator Kasir',
                    'status_alur' => 'Menunggu',
                    'status_pembayaran' => 'lunas',
                    'keterangan_tenggat' => 'Est. 15 mnt',
                ]);
            }

            // Allocate loyalty points if walk-in transaction belongs to a registered member (KF-15)
            $this->allocateLoyaltyPointsForOrder($pesanan);

            // Synchronize monthly revenue report immediately
            $this->syncMonthlyOmset();

            return response()->json([
                'status' => 'success',
                'message' => 'Transaksi POS Walk-in berhasil disimpan ke tabel transaksi.',
                'pesanan' => [
                    'id' => $pesanan->pesanan_id,
                    'no_nota' => $pesanan->kode_nota_walkin,
                    'nama' => $pesanan->display_name,
                    'total' => (float) $pesanan->total_harga,
                    'total_formatted' => 'Rp '.number_format((float) $pesanan->total_harga, 0, ',', '.'),
                    'metode' => $pesanan->metode_pembayaran,
                    'waktu' => $pesanan->waktu_transaksi_format,
                ],
                'antrean' => $antrean ? [
                    'kode' => $antrean->kode_antrean,
                    'mesin' => $antrean->nama_mesin,
                ] : null,
            ]);
        });
    }

    /**
     * Seed Walk-in Demo data matching reference screenshot.
     */
    public function seedWalkInDemo(): RedirectResponse
    {
        $this->ensureCatalogProductsExist();

        // Remove previous demo walk-in orders for a fresh reference state
        Pesanan::where('jenis_pesanan', 'walk-in')->delete();

        $demoItems = [
            [
                'nama' => 'CV Berkah Jaya',
                'tipe' => 'Member Bisnis',
                'judul' => 'Kertas HVS A4 70gr (2 Rim)',
                'spesifikasi' => 'Kertas HVS A4 70gr (2 Rim)',
                'total' => 96000,
                'metode' => 'Transfer',
                'waktu' => Carbon::today()->setHour(13)->setMinute(52),
            ],
            [
                'nama' => 'Dimas Prasetyo',
                'tipe' => 'Member MTH-7102',
                'judul' => 'Print Warna A4 + Jilid Lakban',
                'spesifikasi' => 'Print Warna A4 (24 lbr) + Jilid Lakban Mika',
                'total' => 29000,
                'metode' => 'BCA',
                'waktu' => Carbon::today()->setHour(14)->setMinute(5),
            ],
            [
                'nama' => 'Budi Santoso',
                'tipe' => 'Walk-in Tamu',
                'judul' => 'Materai 10.000 + Pulpen Faster',
                'spesifikasi' => 'Materai 10.000 (2 pcs) + Pulpen Faster (1 pcs)',
                'total' => 28500,
                'metode' => 'Tunai',
                'waktu' => Carbon::today()->setHour(14)->setMinute(18),
            ],
            [
                'nama' => 'Anisa Rahma',
                'tipe' => '0857-1122-3344',
                'judul' => 'Fotokopi A4 H/P + Map Stopmap Folio',
                'spesifikasi' => 'Fotokopi A4 H/P (12 lbr) + Map Stopmap Folio (2 pcs)',
                'total' => 10000,
                'metode' => 'QRIS',
                'waktu' => Carbon::today()->setHour(14)->setMinute(26),
            ],
        ];

        // Add 30 other completed transactions to reach exactly 34 transactions and Rp 1.482.500 omset
        $currentSum = 96000 + 29000 + 28500 + 10000; // 163,500
        $targetSum = 1482500;
        $remainder = $targetSum - $currentSum; // 1,319,000 across 30 transactions (~43,966 per tx)

        $firstProd = ProdukLayanan::first()?->produk_id ?? 1;

        // Seed the 4 screenshot transactions
        foreach ($demoItems as $d) {
            $pes = Pesanan::create([
                'nama_pemesan' => $d['nama'],
                'tipe_pelanggan' => $d['tipe'],
                'judul_dokumen' => $d['judul'],
                'spesifikasi' => $d['spesifikasi'],
                'jenis_pesanan' => 'walk-in',
                'total_harga' => $d['total'],
                'status_pesanan' => 'selesai',
                'metode_pembayaran' => $d['metode'],
                'waktu_pesan' => $d['waktu'],
            ]);

            DetailPesanan::create([
                'pesanan_id' => $pes->pesanan_id,
                'produk_id' => $firstProd,
                'kuantitas' => 1,
                'sub_total' => $d['total'],
            ]);
        }

        // Seed additional transactions up to 34
        $names = ['Rian Pratama', 'Siti Aminah', 'Ahmad Dani', 'Hendro Wijaya', 'Ratna Dewi', 'Doni Kusuma', 'Eka Saputra', 'Maya Indah', 'Lestari Store', 'Fajar Grafika'];
        $methods = ['QRIS', 'Tunai', 'BCA', 'Transfer'];
        $baseSlice = round($remainder / 30);
        for ($i = 1; $i <= 30; $i++) {
            $val = ($i === 30) ? ($targetSum - (Pesanan::where('jenis_pesanan', 'walk-in')->sum('total_harga'))) : $baseSlice;
            $pes = Pesanan::create([
                'nama_pemesan' => $names[$i % count($names)].' ('.($i + 10).')',
                'tipe_pelanggan' => 'Walk-in Pelanggan',
                'judul_dokumen' => 'Penjualan ATK & Jasa Cetak',
                'spesifikasi' => 'Fotokopi / ATK / Cetak Nota #W-'.(1000 + $i),
                'jenis_pesanan' => 'walk-in',
                'total_harga' => $val,
                'status_pesanan' => 'selesai',
                'metode_pembayaran' => $methods[$i % count($methods)],
                'waktu_pesan' => Carbon::today()->setHour(8)->setMinute(15)->addMinutes($i * 10),
            ]);

            DetailPesanan::create([
                'pesanan_id' => $pes->pesanan_id,
                'produk_id' => $firstProd,
                'kuantitas' => 1,
                'sub_total' => $val,
            ]);
        }

        // Synchronize monthly omset
        $this->syncMonthlyOmset();

        return redirect()->route('admin.walkin.index')
            ->with('success', 'Data Demo Kasir Walk-in berhasil dimuat: 34 Transaksi • Omset Rp 1.482.500 (Sesuai Referensi Gambar).');
    }

    /**
     * Clear Walk-in orders back to pristine Empty State.
     */
    public function clearWalkInDemo(): RedirectResponse
    {
        Pesanan::where('jenis_pesanan', 'walk-in')->delete();
        $this->syncMonthlyOmset();

        return redirect()->route('admin.walkin.index')
            ->with('success', 'Semua transaksi walk-in telah dikosongkan. Kondisi Empty State aktif (0 Transaksi, Rp 0).');
    }

    /**
     * Ensure standard categorized products exist in database for the POS catalog.
     */
    public function ensureCatalogProductsExist(): void
    {
        $standards = [
            // Master Layanan Cetak Online (Portal Pelanggan — kategori 'Jasa Cetak')
            ['nama_item' => 'Cetak A4 Hitam Putih', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 300],
            ['nama_item' => 'Cetak A4 Warna', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 1000],
            ['nama_item' => 'Cetak Skripsi A4 80gr (Hitam Putih)', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 500],
            ['nama_item' => 'Cetak Skripsi A4 80gr (Warna)', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 1500],
            ['nama_item' => 'Cetak F4 Hitam Putih', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 350],
            ['nama_item' => 'Cetak F4 Warna', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 1200],
            ['nama_item' => 'Cetak Art Paper A3 150gr (Warna)', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 5000],
            ['nama_item' => 'Cetak Foto 4R Glossy 230gr', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 3000],
            ['nama_item' => 'Cetak Kertas Kalkir A3 (Drafting)', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 4000],
            ['nama_item' => 'Kartu Nama Exclusive', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 28000],
            ['nama_item' => 'Spanduk Flexi Korea 440g', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 19500],
            ['nama_item' => 'Stiker Vinyl & Transparan', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 12000],
            ['nama_item' => 'Buku Agenda & Kalender Meja', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 28000],
            ['nama_item' => 'Paket Branding UMKM', 'kategori' => 'Jasa Cetak', 'harga_dasar' => 185000],

            // Fotokopi & Print (Kasir Walk-in)
            ['nama_item' => 'Fotokopi A4 H/P (Dokumen)', 'kategori' => 'Fotokopi & Print', 'harga_dasar' => 250],
            ['nama_item' => 'Print Warna A4 (Tinta Pigment)', 'kategori' => 'Fotokopi & Print', 'harga_dasar' => 1000],
            ['nama_item' => 'Fotokopi F4 / Folio H/P', 'kategori' => 'Fotokopi & Print', 'harga_dasar' => 300],
            ['nama_item' => 'Print Dokumen A4 H/P', 'kategori' => 'Fotokopi & Print', 'harga_dasar' => 500],

            // Alat Tulis & Map
            ['nama_item' => 'Stopmap Folio Diamond (Biru)', 'kategori' => 'Alat Tulis & Map', 'harga_dasar' => 3500],
            ['nama_item' => 'Stopmap Folio Diamond (Merah/Kuning)', 'kategori' => 'Alat Tulis & Map', 'harga_dasar' => 3500],
            ['nama_item' => 'Materai Tempel 10.000 Fisik', 'kategori' => 'Alat Tulis & Map', 'harga_dasar' => 12000],
            ['nama_item' => 'Pulpen Faster C600 Hitam', 'kategori' => 'Alat Tulis & Map', 'harga_dasar' => 4500],
            ['nama_item' => 'Kertas HVS A4 70gr (1 Rim)', 'kategori' => 'Alat Tulis & Map', 'harga_dasar' => 48000],
            ['nama_item' => 'Amplop Coklat Tali Folio', 'kategori' => 'Alat Tulis & Map', 'harga_dasar' => 3000],

            // Jilid & Finishing
            ['nama_item' => 'Jilid Lakban Mika + Karton Navy', 'kategori' => 'Jilid & Finishing', 'harga_dasar' => 5000],
            ['nama_item' => 'Jilid Spiral Kawat + Mika', 'kategori' => 'Jilid & Finishing', 'harga_dasar' => 10000],
            ['nama_item' => 'Laminating Panas A4/F4 Presisi', 'kategori' => 'Jilid & Finishing', 'harga_dasar' => 5000],

            // Jasa & Lainnya
            ['nama_item' => 'Scan Dokumen / PDF (High-Res)', 'kategori' => 'Jasa & Lainnya', 'harga_dasar' => 1500],
            ['nama_item' => 'Ketik Dokumen / Edit Naskah', 'kategori' => 'Jasa & Lainnya', 'harga_dasar' => 10000],
        ];

        foreach ($standards as $item) {
            ProdukLayanan::firstOrCreate(
                ['nama_item' => $item['nama_item']],
                [
                    'kategori' => $item['kategori'],
                    'harga_dasar' => $item['harga_dasar'],
                    'status_aktif' => true,
                ]
            );
        }

        // Integrasi Manajemen Stok: Pastikan seluruh item inventaris stok masuk ke katalog ProdukLayanan
        $inventoryItems = InventarisStok::all();
        foreach ($inventoryItems as $stok) {
            $cat = $this->mapInventarisCategoryToCatalog($stok);
            $harga = $this->getEstimatedPriceForInventaris($stok);

            ProdukLayanan::firstOrCreate(
                ['nama_item' => $stok->nama_bahan],
                [
                    'kategori' => $cat,
                    'harga_dasar' => $harga,
                    'status_aktif' => true,
                ]
            );
        }
    }

    /**
     * Map InventarisStok item into one of the 4 POS categories.
     */
    public function mapInventarisCategoryToCatalog(InventarisStok $stok): string
    {
        $cat = strtolower($stok->kategori ?? '');
        $name = strtolower($stok->nama_bahan ?? '');

        // Jilid & Finishing
        if (
            str_contains($cat, 'jilid') ||
            str_contains($cat, 'packing') ||
            str_contains($name, 'jilid') ||
            str_contains($name, 'spiral') ||
            str_contains($name, 'lakban') ||
            str_contains($name, 'mika') ||
            str_contains($name, 'laminat') ||
            str_contains($name, 'hardcover') ||
            str_contains($name, 'buffalo')
        ) {
            return 'Jilid & Finishing';
        }

        // Fotokopi & Print
        if (
            str_contains($cat, 'tinta') ||
            str_contains($cat, 'toner') ||
            str_contains($name, 'print') ||
            str_contains($name, 'fotokopi') ||
            str_contains($name, 'cetak')
        ) {
            return 'Fotokopi & Print';
        }

        // Jasa & Lainnya
        if (
            str_contains($cat, 'jasa') ||
            str_contains($name, 'scan') ||
            str_contains($name, 'ketik') ||
            str_contains($name, 'desain')
        ) {
            return 'Jasa & Lainnya';
        }

        // Alat Tulis & Map (Default for retail papers, stationery, pens, folders, etc.)
        return 'Alat Tulis & Map';
    }

    /**
     * Get estimated default price for an inventory item.
     */
    public function getEstimatedPriceForInventaris(InventarisStok $stok): float
    {
        $name = strtolower($stok->nama_bahan);
        $satuan = strtolower($stok->satuan);

        if (str_contains($name, 'hvs a4 70')) {
            return 48000;
        }
        if (str_contains($name, 'folio f4') || str_contains($name, 'f4 75')) {
            return 52000;
        }
        if (str_contains($name, 'hvs a4 80')) {
            return 55000;
        }
        if (str_contains($name, 'art paper a3')) {
            return 65000;
        }
        if (str_contains($name, 'photo paper') || str_contains($name, 'glossy')) {
            return 25000;
        }
        if (str_contains($name, 'kalkir')) {
            return 3000;
        }
        if (str_contains($name, 'brief card') || str_contains($name, 'manila')) {
            return 15000;
        }
        if (str_contains($name, 'toner konica')) {
            return 175000;
        }
        if (str_contains($name, 'toner ricoh')) {
            return 225000;
        }
        if (str_contains($name, 'canon')) {
            return 45000;
        }
        if (str_contains($name, 'kawat spiral') || str_contains($name, 'ring kawat')) {
            return 10000;
        }
        if (str_contains($name, 'lakban jilid') || str_contains($name, 'lakban nachi')) {
            return 12000;
        }
        if (str_contains($name, 'lakban coklat') || str_contains($name, 'daimaru')) {
            return 15000;
        }
        if (str_contains($name, 'mika')) {
            return 8000;
        }
        if (str_contains($name, 'laminating')) {
            return 5000;
        }
        if (str_contains($name, 'hardcover')) {
            return 15000;
        }
        if (str_contains($name, 'ordner bantex')) {
            return 28000;
        }
        if (str_contains($name, 'zebra kokoro')) {
            return 35000;
        }
        if (str_contains($name, 'stapler heavy duty') || str_contains($name, 'kangaro')) {
            return 85000;
        }

        if ($satuan === 'rim') {
            return 50000;
        }
        if ($satuan === 'pak' || $satuan === 'pack') {
            return 15000;
        }
        if ($satuan === 'roll') {
            return 12000;
        }
        if ($satuan === 'unit') {
            return 50000;
        }
        if ($satuan === 'batang') {
            return 10000;
        }
        if ($satuan === 'botol' || $satuan === 'tabung') {
            return 75000;
        }
        if ($satuan === 'lembar') {
            return 2500;
        }

        return 5000;
    }

    /**
     * Cari kecocokan data InventarisStok berdasarkan nama item katalog/pesanan.
     */
    public function findMatchingInventarisStok(string $namaItem): ?InventarisStok
    {
        $cleanName = trim($namaItem);
        if ($cleanName === '') {
            return null;
        }

        // 1. Exact match by nama_bahan
        $exact = InventarisStok::where('nama_bahan', $cleanName)->first();
        if ($exact) {
            return $exact;
        }

        // 2. Exact match case-insensitive
        $exactCi = InventarisStok::whereRaw('LOWER(nama_bahan) = ?', [strtolower($cleanName)])->first();
        if ($exactCi) {
            return $exactCi;
        }

        // 3. Substring match
        $sub = InventarisStok::where('nama_bahan', 'like', '%'.$cleanName.'%')->first();
        if ($sub) {
            return $sub;
        }

        $all = InventarisStok::all();
        $subInCollection = $all->first(function ($s) use ($cleanName) {
            $sName = strtolower($s->nama_bahan);
            $cName = strtolower($cleanName);

            return str_contains($sName, $cName) || str_contains($cName, $sName);
        });
        if ($subInCollection) {
            return $subInCollection;
        }

        // 4. Token-based matching without parenthetical details like (1 Rim), (Biru), etc.
        $simplified = preg_replace('/\s*\(.*?\)\s*/', ' ', $cleanName);
        $simplified = trim(preg_replace('/\s+/', ' ', $simplified));
        if ($simplified !== '' && $simplified !== $cleanName) {
            $tokenMatch = $all->first(function ($s) use ($simplified) {
                $sName = strtolower($s->nama_bahan);
                $cSimp = strtolower($simplified);

                return str_contains($sName, $cSimp) || str_contains($cSimp, $sName);
            });
            if ($tokenMatch) {
                return $tokenMatch;
            }
        }

        return null;
    }

    /**
     * Synchronize monthly omset aggregation into laporan_omzet table.
     */
    public function syncMonthlyOmset(?string $periode = null): LaporanOmzet
    {
        $periode = $periode ?? now()->format('Y-m');
        $date = Carbon::createFromFormat('Y-m', $periode);

        $totalOffline = (float) Pesanan::terbayar()
            ->where('jenis_pesanan', 'walk-in')
            ->whereYear('waktu_pesan', $date->year)
            ->whereMonth('waktu_pesan', $date->month)
            ->sum('total_harga');

        $totalOnline = (float) Pesanan::terbayar()
            ->where('jenis_pesanan', 'online')
            ->whereYear('waktu_pesan', $date->year)
            ->whereMonth('waktu_pesan', $date->month)
            ->sum('total_harga');

        return LaporanOmzet::updateOrCreate(
            ['periode' => $periode],
            [
                'total_pendapatan_offline' => $totalOffline,
                'total_pendapatan_online' => $totalOnline,
                'tanggal_generate' => now(),
            ]
        );
    }

    /**
     * Display the Manajemen Bahan & Stok Gerai page.
     */
    public function stokIndex(Request $request): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $this->ensureInventoryItemsExist();

        $activeAntreanCount = AntreanMesin::where('status_antrean', '!=', 'selesai')->count();

        // Query items
        $query = InventarisStok::query();

        // Filters
        if ($request->filled('kategori') && $request->kategori !== 'Semua Kategori') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            if ($request->status === 'Aman') {
                $query->whereColumn('jumlah_stok', '>', 'batas_minimum');
            } elseif ($request->status === 'Menipis') {
                $query->whereColumn('jumlah_stok', '<=', 'batas_minimum')->where('jumlah_stok', '>', 0);
            } elseif (in_array($request->status, ['Kritis', 'Habis', 'Kritis / Habis'], true)) {
                $query->where('jumlah_stok', '<=', 0);
            }
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_bahan', 'like', "%{$search}%")
                    ->orWhere('kode_bahan', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        $items = $query->orderBy('stok_id', 'asc')->paginate(8)->withQueryString();

        // Overall inventory stats
        $allItems = InventarisStok::all();
        $totalItems = $allItems->count();
        $stokAman = $allItems->filter(fn ($i) => $i->jumlah_stok > $i->batas_minimum)->count();
        $stokMenipis = $allItems->filter(fn ($i) => $i->jumlah_stok <= $i->batas_minimum && $i->jumlah_stok > 0)->count();
        $stokKritis = $allItems->filter(fn ($i) => $i->jumlah_stok <= 0)->count();

        $persenAman = $totalItems > 0 ? round(($stokAman / $totalItems) * 100, 1) : 0;

        // Names of menipis items for cards
        $menipisNames = $allItems->filter(fn ($i) => $i->jumlah_stok <= $i->batas_minimum && $i->jumlah_stok > 0)
            ->take(3)
            ->map(fn ($i) => explode(' ', $i->nama_bahan)[1] ?? $i->nama_bahan)
            ->implode(', ');
        if (! $menipisNames) {
            $menipisNames = 'Semua stok dalam batas aman';
        }

        $kritisItem = $allItems->filter(fn ($i) => $i->jumlah_stok <= 0)->first();
        $kritisSummary = $kritisItem ? "{$kritisItem->nama_bahan} (0 {$kritisItem->satuan})" : 'Tidak ada bahan habis';

        // Critical item for red banner
        $criticalBannerItem = $allItems->filter(fn ($i) => $i->jumlah_stok <= $i->batas_minimum)->sortBy('jumlah_stok')->first();

        // Recent incoming delivery mutasi
        $recentMutasi = RiwayatBahanMasuk::orderBy('waktu_masuk', 'desc')->take(5)->get();

        $dynamicCategories = $allItems->pluck('kategori')
            ->filter(fn ($cat) => filled($cat))
            ->unique()
            ->sort()
            ->values()
            ->all();
        $categories = array_merge(['Semua Kategori'], $dynamicCategories);
        $statuses = ['Semua Status', 'Aman', 'Menipis', 'Kritis / Habis'];

        return view('admin.stok', compact(
            'user',
            'items',
            'totalItems',
            'stokAman',
            'stokMenipis',
            'stokKritis',
            'persenAman',
            'menipisNames',
            'kritisSummary',
            'criticalBannerItem',
            'recentMutasi',
            'activeAntreanCount',
            'categories',
            'statuses'
        ));
    }

    /**
     * Return live JSON data for stock management.
     */
    public function stokLiveData(Request $request): JsonResponse
    {
        $query = InventarisStok::query();

        if ($request->filled('kategori') && $request->kategori !== 'Semua Kategori') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            if ($request->status === 'Aman') {
                $query->whereColumn('jumlah_stok', '>', 'batas_minimum');
            } elseif ($request->status === 'Menipis') {
                $query->whereColumn('jumlah_stok', '<=', 'batas_minimum')->where('jumlah_stok', '>', 0);
            } elseif (in_array($request->status, ['Kritis', 'Habis', 'Kritis / Habis'], true)) {
                $query->where('jumlah_stok', '<=', 0);
            }
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_bahan', 'like', "%{$search}%")
                    ->orWhere('kode_bahan', 'like', "%{$search}%");
            });
        }

        $items = $query->orderBy('stok_id', 'asc')->get()->map(function ($it) {
            return [
                'stok_id' => $it->stok_id,
                'kode_bahan' => $it->display_kode,
                'nama_bahan' => $it->nama_bahan,
                'gramatur_detail' => $it->gramatur_detail,
                'kategori' => $it->kategori,
                'jumlah_stok' => $it->jumlah_stok,
                'satuan' => $it->satuan,
                'batas_minimum' => $it->batas_minimum,
                'persentase_kapasitas' => $it->persentase_kapasitas,
                'status_stok' => $it->status_stok,
                'status_badge_class' => $it->status_badge_class,
                'terakhir_restock' => $it->terakhir_restock_formatted,
                'gambar_url' => $it->gambar_url,
            ];
        });

        $allItems = InventarisStok::all();
        $totalItems = $allItems->count();
        $stokAman = $allItems->filter(fn ($i) => $i->jumlah_stok > $i->batas_minimum)->count();
        $stokMenipis = $allItems->filter(fn ($i) => $i->jumlah_stok <= $i->batas_minimum && $i->jumlah_stok > 0)->count();
        $stokKritis = $allItems->filter(fn ($i) => $i->jumlah_stok <= 0)->count();

        return response()->json([
            'status' => 'success',
            'stats' => [
                'total' => $totalItems,
                'aman' => $stokAman,
                'menipis' => $stokMenipis,
                'kritis' => $stokKritis,
            ],
            'items' => $items,
        ]);
    }

    /**
     * Export inventory stock list to CSV format.
     */
    public function stokExport(Request $request): StreamedResponse
    {
        $this->ensureInventoryItemsExist();

        $query = InventarisStok::query();

        if ($request->filled('kategori') && $request->kategori !== 'Semua Kategori') {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('status') && $request->status !== 'Semua Status') {
            if ($request->status === 'Aman') {
                $query->whereColumn('jumlah_stok', '>', 'batas_minimum');
            } elseif ($request->status === 'Menipis') {
                $query->whereColumn('jumlah_stok', '<=', 'batas_minimum')->where('jumlah_stok', '>', 0);
            } elseif (in_array($request->status, ['Kritis', 'Habis', 'Kritis / Habis'], true)) {
                $query->where('jumlah_stok', '<=', 0);
            }
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('nama_bahan', 'like', "%{$search}%")
                    ->orWhere('kode_bahan', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        $items = $query->orderBy('stok_id', 'asc')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=Data_Stok_Matahari_Fotocopy_'.date('Ymd_His').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($items): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Kode Bahan',
                'Nama Bahan',
                'Kategori',
                'Sisa Stok',
                'Satuan',
                'Batas Minimum',
                'Status',
                'Terakhir Restock',
            ]);

            foreach ($items as $item) {
                fputcsv($file, [
                    $item->display_kode,
                    $item->nama_bahan,
                    $item->kategori ?? '-',
                    (int) $item->jumlah_stok,
                    $item->satuan ?? '-',
                    (int) $item->batas_minimum,
                    $item->status_stok,
                    $item->terakhir_restock_formatted,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Store incoming stock delivery (+ Catat Bahan Masuk).
     */
    public function storeBahanMasuk(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'stok_id' => 'required|exists:inventaris_stok,stok_id',
            'no_surat_jalan' => 'required|string|max:50',
            'jumlah_masuk' => 'required|integer|min:1',
            'satuan' => 'nullable|string|max:30',
            'mitra_supplier' => 'nullable|string|max:150',
        ]);

        $stok = InventarisStok::findOrFail($validated['stok_id']);
        $stok->increment('jumlah_stok', $validated['jumlah_masuk']);
        $stok->update(['terakhir_restock' => now()]);

        $mutasi = RiwayatBahanMasuk::create([
            'no_surat_jalan' => $validated['no_surat_jalan'],
            'stok_id' => $stok->stok_id,
            'nama_item' => $stok->nama_bahan,
            'spesifikasi' => $stok->gramatur_detail ?: ($stok->satuan.' Bahan Baku'),
            'jumlah_masuk' => $validated['jumlah_masuk'],
            'satuan' => $validated['satuan'] ?? $stok->satuan,
            'mitra_supplier' => $validated['mitra_supplier'] ?? 'CV Sinar Abadi Bintaro',
            'status_penerimaan' => 'Diterima',
            'waktu_masuk' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Stok bahan {$stok->nama_bahan} berhasil ditambahkan sebanyak {$validated['jumlah_masuk']} {$stok->satuan}.",
                'stok' => $stok,
                'mutasi' => $mutasi,
            ]);
        }

        return redirect()->back()->with('success', "Stok bahan {$stok->nama_bahan} berhasil ditambah sebanyak {$validated['jumlah_masuk']} {$stok->satuan}.");
    }

    /**
     * Store new inventory item (+ Tambah Item Baru).
     */
    public function storeTambahItemBaru(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'kode_bahan' => 'required|string|max:50|unique:inventaris_stok,kode_bahan',
            'nama_bahan' => 'required|string|max:100',
            'gramatur_detail' => 'nullable|string|max:150',
            'kategori' => 'required|string|max:50',
            'jumlah_stok' => 'required|integer|min:0',
            'batas_minimum' => 'required|integer|min:1',
            'kapasitas_maksimal' => 'nullable|integer|min:1',
            'satuan' => 'required|string|max:30',
            'gambar' => 'nullable|image|mimes:jpeg,png,jpg,webp,svg|max:5120',
        ]);

        $item = InventarisStok::create([
            'kode_bahan' => strtoupper($validated['kode_bahan']),
            'nama_bahan' => $validated['nama_bahan'],
            'gramatur_detail' => $validated['gramatur_detail'],
            'kategori' => $validated['kategori'],
            'jumlah_stok' => $validated['jumlah_stok'],
            'batas_minimum' => $validated['batas_minimum'],
            'kapasitas_maksimal' => $validated['kapasitas_maksimal'] ?? ($validated['batas_minimum'] * 3),
            'satuan' => $validated['satuan'],
            'terakhir_restock' => now(),
        ]);

        // Sinkronisasi otomatis ke katalog Kasir Walk-in (ProdukLayanan)
        $posCategory = $this->mapInventarisCategoryToCatalog($item);
        $estimatedPrice = $this->getEstimatedPriceForInventaris($item);
        ProdukLayanan::updateOrCreate(
            ['nama_item' => $item->nama_bahan],
            [
                'kategori' => $posCategory,
                'harga_dasar' => $estimatedPrice,
                'status_aktif' => true,
            ]
        );

        if ($request->hasFile('gambar')) {
            $file = $request->file('gambar');
            $ext = strtolower($file->getClientOriginalExtension());
            $code = strtolower(trim($validated['kode_bahan']));
            $filename = "{$code}.{$ext}";
            $destination = public_path('images/stok');
            if (! file_exists($destination)) {
                mkdir($destination, 0755, true);
            }
            $file->move($destination, $filename);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Item inventaris {$item->nama_bahan} ({$item->kode_bahan}) berhasil didaftarkan.",
                'item' => $item,
            ]);
        }

        return redirect()->back()->with('success', "Item inventaris {$item->nama_bahan} ({$item->kode_bahan}) berhasil didaftarkan.");
    }

    /**
     * Quick Add Stock from row action button (+ Stok).
     */
    public function quickAddStok(Request $request, InventarisStok $stok): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'jumlah' => 'nullable|integer|min:1',
        ]);

        $jumlah = (int) ($validated['jumlah'] ?? 5);
        $stok->increment('jumlah_stok', $jumlah);
        $stok->update(['terakhir_restock' => now()]);

        $nextSj = 'SJ-'.date('Y-m').'-'.rand(10, 99);
        RiwayatBahanMasuk::create([
            'no_surat_jalan' => $nextSj,
            'stok_id' => $stok->stok_id,
            'nama_item' => $stok->nama_bahan,
            'spesifikasi' => $stok->gramatur_detail ?: ($stok->satuan.' Tambahan'),
            'jumlah_masuk' => $jumlah,
            'satuan' => $stok->satuan,
            'mitra_supplier' => 'CV Sinar Abadi Bintaro',
            'status_penerimaan' => 'Diterima',
            'waktu_masuk' => now(),
        ]);

        $stok->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Stok {$stok->nama_bahan} bertambah {$jumlah} {$stok->satuan}. Total sisa: {$stok->jumlah_stok} {$stok->satuan}.",
                'stok' => $stok,
            ]);
        }

        return redirect()->back()->with('success', "Stok {$stok->nama_bahan} bertambah {$jumlah} {$stok->satuan}. Total sisa: {$stok->jumlah_stok} {$stok->satuan}.");
    }

    /**
     * Update minimum stock threshold (batas_minimum) for an inventory item.
     */
    public function updateBatasMinimum(Request $request, InventarisStok $stok): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'batas_minimum' => 'required|integer|min:1',
        ]);

        $stok->update([
            'batas_minimum' => $validated['batas_minimum'],
        ]);

        $stok->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Batas minimum {$stok->nama_bahan} berhasil diperbarui menjadi {$stok->batas_minimum} {$stok->satuan}.",
                'stok' => $stok,
            ]);
        }

        return redirect()->back()->with('success', "Batas minimum {$stok->nama_bahan} berhasil diperbarui menjadi {$stok->batas_minimum} {$stok->satuan}.");
    }

    /**
     * Ensure standard 18 inventory items and recent mutasi exist matching screenshot.
     */
    public function ensureInventoryItemsExist(): void
    {
        $standards = [
            [
                'kode_bahan' => 'K-A4-70',
                'nama_bahan' => 'Kertas HVS A4 70gr PaperOne',
                'gramatur_detail' => '210 × 297 mm • Putih Cerah',
                'kategori' => 'Kertas',
                'jumlah_stok' => 2,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 50,
                'satuan' => 'Rim',
                'terakhir_restock' => Carbon::now()->subDays(2),
            ],
            [
                'kode_bahan' => 'K-F4-75',
                'nama_bahan' => 'Kertas Folio F4 75gr Sinar Dunia',
                'gramatur_detail' => '215 × 330 mm • Nota & Dokumen Resmi',
                'kategori' => 'Kertas',
                'jumlah_stok' => 12,
                'batas_minimum' => 4,
                'kapasitas_maksimal' => 40,
                'satuan' => 'Rim',
                'terakhir_restock' => Carbon::now()->subDay(),
            ],
            [
                'kode_bahan' => 'K-A3-150',
                'nama_bahan' => 'Art Paper A3 150gr Glossy',
                'gramatur_detail' => '297 × 420 mm • Pamflet & Cover Skripsi',
                'kategori' => 'Kertas Khusus',
                'jumlah_stok' => 8,
                'batas_minimum' => 2,
                'kapasitas_maksimal' => 20,
                'satuan' => 'Rim',
                'terakhir_restock' => Carbon::now()->subDays(4),
            ],
            [
                'kode_bahan' => 'T-KON-BK',
                'nama_bahan' => 'Toner Konica Minolta TN-324 Black',
                'gramatur_detail' => 'Kartrid Bubuk • Mesin 02 Bizhub',
                'kategori' => 'Tinta & Toner',
                'jumlah_stok' => 1,
                'batas_minimum' => 2,
                'kapasitas_maksimal' => 10,
                'satuan' => 'Tabung',
                'terakhir_restock' => Carbon::now()->subDays(9),
            ],
            [
                'kode_bahan' => 'J-SPR-10',
                'nama_bahan' => 'Kawat Spiral No. 10 (1/2 inch)',
                'gramatur_detail' => 'Panjang A4 • Kapasitas 60-100 lembar',
                'kategori' => 'Bahan Jilid',
                'jumlah_stok' => 45,
                'batas_minimum' => 15,
                'kapasitas_maksimal' => 100,
                'satuan' => 'Batang',
                'terakhir_restock' => Carbon::now()->subDays(6),
            ],
            [
                'kode_bahan' => 'J-LKB-BK',
                'nama_bahan' => 'Lakban Jilid Hitam 2 Inch Nachi',
                'gramatur_detail' => 'Kain Cloth Tape Tebal • 48mm x 12m',
                'kategori' => 'Bahan Jilid',
                'jumlah_stok' => 3,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 25,
                'satuan' => 'Roll',
                'terakhir_restock' => Carbon::now()->subDays(12),
            ],
            [
                'kode_bahan' => 'K-KLK-A3',
                'nama_bahan' => 'Kertas Kalkir A3 Transparan',
                'gramatur_detail' => 'Tracing Paper • 80gsm Drafting',
                'kategori' => 'Kertas Khusus',
                'jumlah_stok' => 0,
                'batas_minimum' => 2,
                'kapasitas_maksimal' => 15,
                'satuan' => 'Lembar',
                'terakhir_restock' => Carbon::now()->subDays(19),
            ],
            [
                'kode_bahan' => 'K-BC-PUT',
                'nama_bahan' => 'Kertas Brief Card / Manila Putih',
                'gramatur_detail' => '160gsm • Cover Jilid & Kartu',
                'kategori' => 'Kertas Khusus',
                'jumlah_stok' => 15,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 30,
                'satuan' => 'Pak',
                'terakhir_restock' => Carbon::now()->subDays(3),
            ],
            [
                'kode_bahan' => 'T-RIC-CY',
                'nama_bahan' => 'Toner Ricoh Pro C5300 Cyan',
                'gramatur_detail' => 'Toner Digital Warna Premium',
                'kategori' => 'Tinta & Toner',
                'jumlah_stok' => 3,
                'batas_minimum' => 1,
                'kapasitas_maksimal' => 5,
                'satuan' => 'Tabung',
                'terakhir_restock' => Carbon::now()->subDays(5),
            ],
            [
                'kode_bahan' => 'T-RIC-MG',
                'nama_bahan' => 'Toner Ricoh Pro C5300 Magenta',
                'gramatur_detail' => 'Toner Digital Warna Premium',
                'kategori' => 'Tinta & Toner',
                'jumlah_stok' => 3,
                'batas_minimum' => 1,
                'kapasitas_maksimal' => 5,
                'satuan' => 'Tabung',
                'terakhir_restock' => Carbon::now()->subDays(5),
            ],
            [
                'kode_bahan' => 'T-RIC-YL',
                'nama_bahan' => 'Toner Ricoh Pro C5300 Yellow',
                'gramatur_detail' => 'Toner Digital Warna Premium',
                'kategori' => 'Tinta & Toner',
                'jumlah_stok' => 4,
                'batas_minimum' => 1,
                'kapasitas_maksimal' => 5,
                'satuan' => 'Tabung',
                'terakhir_restock' => Carbon::now()->subDays(5),
            ],
            [
                'kode_bahan' => 'J-MIK-01',
                'nama_bahan' => 'Mika Transparan Bening Jilid',
                'gramatur_detail' => 'Tebal 0.10mm • Cover Depan A4',
                'kategori' => 'Bahan Jilid',
                'jumlah_stok' => 20,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 50,
                'satuan' => 'Pak',
                'terakhir_restock' => Carbon::now()->subDays(10),
            ],
            [
                'kode_bahan' => 'J-KTN-NV',
                'nama_bahan' => 'Karton Manila Buffalo Navy',
                'gramatur_detail' => 'Cover Belakang Jilid Skripsi',
                'kategori' => 'Bahan Jilid',
                'jumlah_stok' => 18,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 40,
                'satuan' => 'Pak',
                'terakhir_restock' => Carbon::now()->subDays(8),
            ],
            [
                'kode_bahan' => 'K-HVS-A480',
                'nama_bahan' => 'Kertas HVS A4 80gr PaperOne',
                'gramatur_detail' => 'Premium Print Skripsi',
                'kategori' => 'Kertas',
                'jumlah_stok' => 10,
                'batas_minimum' => 3,
                'kapasitas_maksimal' => 30,
                'satuan' => 'Rim',
                'terakhir_restock' => Carbon::now()->subDays(7),
            ],
            [
                'kode_bahan' => 'K-GLS-4R',
                'nama_bahan' => 'Photo Paper Glossy 4R 230gr',
                'gramatur_detail' => 'Kertas Foto Kilap Instan',
                'kategori' => 'Kertas Khusus',
                'jumlah_stok' => 8,
                'batas_minimum' => 2,
                'kapasitas_maksimal' => 20,
                'satuan' => 'Pak',
                'terakhir_restock' => Carbon::now()->subDays(13),
            ],
            [
                'kode_bahan' => 'T-CAN-BK',
                'nama_bahan' => 'Tinta Botol Canon GI-790 Black',
                'gramatur_detail' => 'Tinta Pigment Cetak Cepat',
                'kategori' => 'Tinta & Toner',
                'jumlah_stok' => 6,
                'batas_minimum' => 2,
                'kapasitas_maksimal' => 15,
                'satuan' => 'Botol',
                'terakhir_restock' => Carbon::now()->subDays(11),
            ],
            [
                'kode_bahan' => 'J-LMN-A4',
                'nama_bahan' => 'Plastik Laminating Panas A4 100mic',
                'gramatur_detail' => 'Laminasi Ijazah & Sertifikat',
                'kategori' => 'Bahan Jilid',
                'jumlah_stok' => 14,
                'batas_minimum' => 3,
                'kapasitas_maksimal' => 30,
                'satuan' => 'Pak',
                'terakhir_restock' => Carbon::now()->subDays(6),
            ],
            [
                'kode_bahan' => 'J-HDC-A4',
                'nama_bahan' => 'Papan Hardcover No. 30 Tebal',
                'gramatur_detail' => 'Jilid Skripsi Lux Emas',
                'kategori' => 'Bahan Jilid',
                'jumlah_stok' => 25,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 50,
                'satuan' => 'Lembar',
                'terakhir_restock' => Carbon::now()->subDays(16),
            ],
            [
                'kode_bahan' => 'O-BNT-F4',
                'nama_bahan' => 'Ordner Bantex F4 7cm Tebal Biru',
                'gramatur_detail' => 'Kapasitas 500 Lembar • Mekanik Kuat',
                'kategori' => 'Ordner & Filing Document',
                'jumlah_stok' => 16,
                'batas_minimum' => 4,
                'kapasitas_maksimal' => 40,
                'satuan' => 'Pcs',
                'terakhir_restock' => Carbon::now()->subDays(3),
            ],
            [
                'kode_bahan' => 'P-ZBR-KOK',
                'nama_bahan' => 'Zebra Kokoro Gel Pen 0.5mm (1 Pack)',
                'gramatur_detail' => 'Isi 12 Pcs • Tinta Gel Hitam Cepat Kering',
                'kategori' => 'Alat Tulis & Koreksi',
                'jumlah_stok' => 22,
                'batas_minimum' => 5,
                'kapasitas_maksimal' => 50,
                'satuan' => 'Pack',
                'terakhir_restock' => Carbon::now()->subDays(2),
            ],
            [
                'kode_bahan' => 'L-DMR-CKL',
                'nama_bahan' => 'Lakban Coklat Daimaru 48mm x 90y',
                'gramatur_detail' => 'Daya Rekat Ekstra Kuat untuk Packing',
                'kategori' => 'Perlengkapan Packing & Jilid',
                'jumlah_stok' => 35,
                'batas_minimum' => 8,
                'kapasitas_maksimal' => 60,
                'satuan' => 'Roll',
                'terakhir_restock' => Carbon::now()->subDays(5),
            ],
            [
                'kode_bahan' => 'J-SPR-04',
                'nama_bahan' => 'Ring Kawat Spiral No. 4 & Mika Biru',
                'gramatur_detail' => 'Jilid Kalender & Proposal A4',
                'kategori' => 'Perlengkapan Packing & Jilid',
                'jumlah_stok' => 40,
                'batas_minimum' => 10,
                'kapasitas_maksimal' => 80,
                'satuan' => 'Batang',
                'terakhir_restock' => Carbon::now()->subDays(4),
            ],
            [
                'kode_bahan' => 'A-STP-KNG',
                'nama_bahan' => 'Stapler Heavy Duty Kangaro HD-23S17',
                'gramatur_detail' => 'Staples Tebal Jilid hingga 160 Lembar',
                'kategori' => 'Alat Tulis & Koreksi',
                'jumlah_stok' => 5,
                'batas_minimum' => 2,
                'kapasitas_maksimal' => 15,
                'satuan' => 'Unit',
                'terakhir_restock' => Carbon::now()->subDays(7),
            ],
        ];

        foreach ($standards as $item) {
            InventarisStok::firstOrCreate(
                ['kode_bahan' => $item['kode_bahan']],
                $item
            );
        }

        // Clean up only legacy seeder stock rows with missing kode_bahan
        InventarisStok::whereNull('kode_bahan')
            ->whereIn('nama_bahan', ['Kertas HVS A4 70gr', 'Kertas HVS F4 70gr', 'Tinta Botol Hitam'])
            ->delete();

        // Ensure recent delivery logs exist
        if (RiwayatBahanMasuk::count() < 5) {
            $deliveries = [
                [
                    'no_surat_jalan' => 'SJ-2024-10-88',
                    'nama_item' => 'HVS Folio F4 75gr',
                    'spesifikasi' => 'Sinar Dunia • 15 Rim',
                    'jumlah_masuk' => 15,
                    'satuan' => 'Rim',
                    'mitra_supplier' => 'CV Sinar Abadi Bintaro',
                    'status_penerimaan' => 'Diterima',
                    'waktu_masuk' => Carbon::now()->subDay()->setHour(10)->setMinute(15),
                ],
                [
                    'no_surat_jalan' => 'SJ-2024-10-82',
                    'nama_item' => 'Art Paper A3 150gr',
                    'spesifikasi' => 'Glossy • 10 Rim',
                    'jumlah_masuk' => 10,
                    'satuan' => 'Rim',
                    'mitra_supplier' => 'CV Sinar Abadi Bintaro',
                    'status_penerimaan' => 'Diterima',
                    'waktu_masuk' => Carbon::now()->subDays(4)->setHour(14)->setMinute(40),
                ],
                [
                    'no_surat_jalan' => 'SJ-2024-10-77',
                    'nama_item' => 'Spiral Kawat #10',
                    'spesifikasi' => 'A4 Box • 50 Batang',
                    'jumlah_masuk' => 50,
                    'satuan' => 'Batang',
                    'mitra_supplier' => 'CV Sinar Abadi Bintaro',
                    'status_penerimaan' => 'Diterima',
                    'waktu_masuk' => Carbon::now()->subDays(6)->setHour(9)->setMinute(12),
                ],
                [
                    'no_surat_jalan' => 'SJ-2024-10-65',
                    'nama_item' => 'Toner TN-324 BK',
                    'spesifikasi' => 'Konica • 2 Tabung',
                    'jumlah_masuk' => 2,
                    'satuan' => 'Tabung',
                    'mitra_supplier' => 'CV Sinar Abadi Bintaro',
                    'status_penerimaan' => 'Diterima',
                    'waktu_masuk' => Carbon::now()->subDays(9)->setHour(11)->setMinute(30),
                ],
                [
                    'no_surat_jalan' => 'SJ-2024-10-54',
                    'nama_item' => 'Mika Bening Jilid',
                    'spesifikasi' => 'Tebal 0.10mm • 5 Pak',
                    'jumlah_masuk' => 5,
                    'satuan' => 'Pak',
                    'mitra_supplier' => 'CV Sinar Abadi Bintaro',
                    'status_penerimaan' => 'Diterima',
                    'waktu_masuk' => Carbon::now()->subDays(10)->setHour(16)->setMinute(5),
                ],
            ];

            foreach ($deliveries as $deliv) {
                RiwayatBahanMasuk::firstOrCreate(
                    ['no_surat_jalan' => $deliv['no_surat_jalan']],
                    $deliv
                );
            }
        }
    }

    /**
     * Display Data Member & Program Hadiah Kunjungan.
     */
    public function memberIndex(Request $request): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $activeAntreanCount = AntreanMesin::where('status_antrean', '!=', 'selesai')->count();

        $tab = $request->input('tab', 'semua');
        $search = $request->input('q');
        $sort = $request->input('sort', 'kunjungan_desc');

        $query = Pelanggan::with('user');

        // Tab category filtering
        if ($tab === 'mahasiswa') {
            $query->where('kategori_member', 'Mahasiswa UPJ/STAN');
        } elseif ($tab === 'instansi') {
            $query->where('kategori_member', 'Instansi/Dosen');
        } elseif ($tab === 'umum') {
            $query->where('kategori_member', 'Member Umum');
        } elseif ($tab === 'siap_klaim') {
            $query->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('total_kunjungan', '>=', 3)->where('hadiah_terklaim_count', '<', 1);
                })->orWhere(function ($sub) {
                    $sub->where('total_kunjungan', '>=', 5)->where('hadiah_terklaim_count', '<', 2);
                })->orWhere(function ($sub) {
                    $sub->where('total_kunjungan', '>=', 10)->where('hadiah_terklaim_count', '<', 3);
                })->orWhere(function ($sub) {
                    $sub->where('total_kunjungan', '>=', 20)->where('hadiah_terklaim_count', '<', 4);
                });
            });
        }

        // Search filtering
        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_member', 'like', "%{$search}%")
                    ->orWhere('instansi_detail', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('nama', 'like', "%{$search}%")
                            ->orWhere('nomor_telepon', 'like', "%{$search}%");
                    });
            });
        }

        // Sorting
        if ($sort === 'kunjungan_desc') {
            $query->orderBy('total_kunjungan', 'desc');
        } elseif ($sort === 'poin_desc') {
            $query->orderBy('saldo_poin', 'desc');
        } elseif ($sort === 'belanja_desc') {
            $query->orderBy('total_belanja', 'desc');
        } else {
            $query->orderBy('pelanggan_id', 'asc');
        }

        $members = $query->paginate(7)->withQueryString();

        // Calculate KPI Metrics dynamically across real registered members
        $allMembers = Pelanggan::all();
        $totalMemberAktif = $allMembers->count();
        $memberBaruBulanIni = Pelanggan::whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();
        $hadiahTerklaim = LogKlaimHadiah::count();
        $memberPalingLoyal = $allMembers->filter(fn ($m) => $m->total_kunjungan >= 10)->count();
        $totalPoinBeredar = (int) $allMembers->sum('saldo_poin');

        // Category counts
        $countSemua = $allMembers->count();
        $countMahasiswa = $allMembers->where('kategori_member', 'Mahasiswa UPJ/STAN')->count();
        $countInstansi = $allMembers->where('kategori_member', 'Instansi/Dosen')->count();
        $countUmum = $allMembers->where('kategori_member', 'Member Umum')->count();
        $countSiapKlaim = $allMembers->filter(function ($m) {
            $k = $m->total_kunjungan;
            $h = $m->hadiah_terklaim_count;

            return ($k >= 3 && $h < 1) || ($k >= 5 && $h < 2) || ($k >= 10 && $h < 3) || ($k >= 20 && $h < 4);
        })->count();

        // Today's claim logs
        $todayClaims = LogKlaimHadiah::orderBy('waktu_klaim', 'desc')->take(6)->get();

        $loyaltyConfig = $this->getLoyaltyProgramConfig();

        return view('admin.member', compact(
            'user',
            'members',
            'tab',
            'search',
            'sort',
            'totalMemberAktif',
            'memberBaruBulanIni',
            'hadiahTerklaim',
            'memberPalingLoyal',
            'totalPoinBeredar',
            'countSemua',
            'countMahasiswa',
            'countInstansi',
            'countUmum',
            'countSiapKlaim',
            'todayClaims',
            'activeAntreanCount',
            'loyaltyConfig'
        ));
    }

    /**
     * Export registered members list to CSV format.
     */
    public function memberExport(Request $request): StreamedResponse
    {
        $members = Pelanggan::with('user')
            ->orderBy('pelanggan_id', 'asc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=Data_Member_Matahari_Fotocopy_'.date('Ymd_His').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($members) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'Kode Member',
                'Nama',
                'No. WhatsApp',
                'Kategori',
                'Total Kunjungan',
                'Total Belanja',
                'Saldo Poin',
                'Tier',
            ]);

            foreach ($members as $m) {
                fputcsv($file, [
                    $m->display_kode_member,
                    $m->user?->nama ?? 'Member Toko',
                    $m->display_whatsapp,
                    $m->kategori_member ?? 'Member Umum',
                    (int) $m->total_kunjungan,
                    (int) $m->total_belanja,
                    (int) $m->saldo_poin,
                    $m->loyalty_tier ?? 'Pemula',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Update rules for the loyalty program and stamps (KF-15).
     */
    public function updateProgramHadiahConfig(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'poin_dasar_transaksi' => 'nullable|integer|min:1|max:100',
            'kelipatan_nominal_bonus' => 'nullable|integer|min:1000|max:1000000',
            'nominal_per_poin' => 'nullable|integer|min:100|max:1000000',
            'stamp_per_transaksi' => 'nullable|integer|min:1|max:10',
            'masa_berlaku_bulan' => 'required|integer|min:1|max:60',
        ]);

        if (empty($validated['poin_dasar_transaksi'])) {
            $validated['poin_dasar_transaksi'] = 1;
        }
        if (empty($validated['kelipatan_nominal_bonus'])) {
            $validated['kelipatan_nominal_bonus'] = $validated['nominal_per_poin'] ?? 10000;
        }
        $validated['nominal_per_poin'] = $validated['kelipatan_nominal_bonus'];
        if (empty($validated['stamp_per_transaksi'])) {
            $validated['stamp_per_transaksi'] = 1;
        }

        $filePath = storage_path('app/loyalty_program_config.json');
        @file_put_contents($filePath, json_encode($validated, JSON_PRETTY_PRINT));

        return redirect()->back()->with('success', 'Konfigurasi aturan program hadiah gerai berhasil diperbarui dan aktif.');
    }

    /**
     * Store a new registered member (+ Daftarkan Member Baru).
     */
    public function storeMember(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'nomor_telepon' => 'required|string|max:30',
            'kategori_member' => 'required|string|max:50',
            'instansi_detail' => 'nullable|string|max:150',
            'badge_label' => 'nullable|string|max:50',
            'saldo_poin' => 'nullable|integer|min:0',
        ]);

        $nomorTelepon = trim($validated['nomor_telepon']);
        $existingUser = User::with('pelanggan')->where('nomor_telepon', $nomorTelepon)->first();

        if ($existingUser && $existingUser->isAdminOrStaff()) {
            $message = 'Nomor WhatsApp tersebut terdaftar pada akun staf/admin.';
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', $message);
        }

        if ($existingUser && $existingUser->pelanggan !== null) {
            $message = 'Nomor WhatsApp tersebut sudah terdaftar sebagai member aktif.';
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                ], 422);
            }

            return redirect()->back()->withInput()->with('error', $message);
        }

        $pelanggan = DB::transaction(function () use ($validated, $nomorTelepon, $existingUser): Pelanggan {
            $nextCode = Pelanggan::generateUniqueKodeMember();

            if ($existingUser) {
                $user = $existingUser;
            } else {
                $emailCandidate = 'member_'.strtolower($nextCode).'@mataharifotocopy.com';
                while (User::where('email', $emailCandidate)->exists()) {
                    $emailCandidate = 'member_'.strtolower($nextCode).'_'.Str::lower(Str::random(4)).'@mataharifotocopy.com';
                }

                $user = User::create([
                    'nama' => $validated['nama'],
                    'nomor_telepon' => $nomorTelepon,
                    'email' => $emailCandidate,
                    'password' => Hash::make('12345'),
                    'role' => 'user',
                ]);
            }

            $saldoPoin = isset($validated['saldo_poin']) ? (int) $validated['saldo_poin'] : 50;

            $pelanggan = Pelanggan::create([
                'user_id' => $user->user_id,
                'kode_member' => $nextCode,
                'kategori_member' => $validated['kategori_member'],
                'instansi_detail' => $validated['instansi_detail'] ?? $validated['kategori_member'],
                'badge_label' => $validated['badge_label'] ?? strtoupper(substr($validated['kategori_member'], 0, 10)),
                'saldo_poin' => $saldoPoin,
                'total_kunjungan' => 1,
                'total_belanja' => 0,
                'loyalty_tier' => 'Pemula',
                'hadiah_terklaim_count' => 0,
                'terakhir_kunjungan' => now(),
            ]);

            if ($saldoPoin > 0) {
                ProgramLoyalitas::create([
                    'pelanggan_id' => $pelanggan->pelanggan_id,
                    'jumlah_poin_masuk' => $saldoPoin,
                    'jumlah_poin_keluar' => 0,
                    'tanggal_transaksi' => now(),
                ]);
            }

            return $pelanggan->load('user');
        });

        $memberNama = $pelanggan->user?->nama ?? $validated['nama'];

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Member {$memberNama} ({$pelanggan->kode_member}) berhasil didaftarkan.",
                'member' => $pelanggan,
            ]);
        }

        return redirect()->back()->with('success', "Member {$memberNama} ({$pelanggan->kode_member}) berhasil didaftarkan.");
    }

    /**
     * Claim milestone or point reward for member.
     */
    public function storeKlaimHadiah(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'pelanggan_id' => 'required|exists:pelanggan,pelanggan_id',
            'nama_hadiah' => 'required|string|max:150',
            'tipe_klaim' => 'required|string|max:100',
            'poin_tukar' => 'nullable|integer|min:0',
        ]);

        $poinTukar = (int) ($validated['poin_tukar'] ?? 0);

        $result = DB::transaction(function () use ($validated, $poinTukar): array {
            $pelanggan = Pelanggan::with('user')
                ->where('pelanggan_id', $validated['pelanggan_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($poinTukar > 0) {
                if ((int) $pelanggan->saldo_poin < $poinTukar) {
                    return [
                        'ok' => false,
                        'message' => 'Saldo poin member tidak mencukupi untuk penukaran ini.',
                    ];
                }

                $transaksi = ProgramLoyalitas::tukarVoucher($pelanggan->pelanggan_id, $poinTukar);
                if (! $transaksi) {
                    return [
                        'ok' => false,
                        'message' => 'Saldo poin member tidak mencukupi untuk penukaran ini.',
                    ];
                }
            } else {
                if (($pelanggan->progress_info['is_claimable'] ?? false) !== true) {
                    return [
                        'ok' => false,
                        'message' => 'Member belum memenuhi syarat kunjungan untuk klaim hadiah milestone.',
                    ];
                }

                $pelanggan->increment('hadiah_terklaim_count');
            }

            $notaRef = '#MTH-'.rand(8900, 9999);
            $log = LogKlaimHadiah::create([
                'pelanggan_id' => $pelanggan->pelanggan_id,
                'nama_member' => $pelanggan->user?->nama ?? 'Member',
                'nama_hadiah' => $validated['nama_hadiah'],
                'tipe_klaim' => $validated['tipe_klaim'],
                'nama_kasir' => Auth::user()->nama ?? 'Feri Anto',
                'no_nota' => $notaRef,
                'waktu_klaim' => now(),
            ]);

            return [
                'ok' => true,
                'pelanggan' => $pelanggan->fresh('user'),
                'log' => $log,
                'nota_ref' => $notaRef,
            ];
        });

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $result['message'],
                ], 422);
            }

            return redirect()->back()->with('error', $result['message']);
        }

        $pelanggan = $result['pelanggan'];
        $notaRef = $result['nota_ref'];
        $log = $result['log'];

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => "Klaim {$validated['nama_hadiah']} untuk {$pelanggan->user?->nama} berhasil dicatat (Nota {$notaRef}).",
                'log' => $log,
            ]);
        }

        return redirect()->back()->with('success', "Klaim {$validated['nama_hadiah']} untuk {$pelanggan->user?->nama} berhasil dicatat (Nota {$notaRef}).");
    }

    /**
     * Barcode & ID quick lookup via AJAX.
     */
    public function scanMemberAjax(Request $request): JsonResponse
    {
        $code = trim((string) $request->input('code'));
        if (empty($code)) {
            return response()->json(['status' => 'error', 'message' => 'Kode member / No. HP tidak boleh kosong.'], 400);
        }

        $member = Pelanggan::with('user')
            ->where('kode_member', 'like', "%{$code}%")
            ->orWhereHas('user', function ($q) use ($code) {
                $q->where('nomor_telepon', 'like', "%{$code}%")
                    ->orWhere('nama', 'like', "%{$code}%");
            })
            ->first();

        if (! $member) {
            return response()->json(['status' => 'not_found', 'message' => "Member dengan ID/HP \"{$code}\" tidak ditemukan."], 404);
        }

        return response()->json([
            'status' => 'success',
            'member' => [
                'pelanggan_id' => $member->pelanggan_id,
                'kode_member' => $member->display_kode_member,
                'nama' => $member->user?->nama,
                'telepon' => $member->user?->nomor_telepon,
                'kategori' => $member->kategori_member,
                'instansi' => $member->instansi_detail,
                'poin' => $member->saldo_poin,
                'kunjungan' => $member->total_kunjungan,
                'belanja' => 'Rp '.number_format($member->total_belanja, 0, ',', '.'),
                'progress' => $member->progress_info,
            ],
        ]);
    }

    /**
     * Ensure 7 standard reference members and today claim logs exist.
     */
    public function ensureMembersExist(): void
    {
        if (Pelanggan::count() < 7) {
            $referenceData = [
                [
                    'nama' => 'Pak Hendra Wijaya',
                    'telepon' => '0812-9844-3109',
                    'email' => 'hendra.upj@example.com',
                    'kode_member' => 'MTH-0142',
                    'kategori_member' => 'Instansi/Dosen',
                    'instansi_detail' => 'Dosen Arsitektur',
                    'badge_label' => 'DOSEN UPJ',
                    'total_kunjungan' => 14,
                    'total_belanja' => 845000,
                    'saldo_poin' => 620,
                    'loyalty_tier' => 'Emas',
                    'hadiah_terklaim_count' => 3,
                ],
                [
                    'nama' => 'Nadia Putri',
                    'telepon' => '0857-1120-9941',
                    'email' => 'nadia.putri@example.com',
                    'kode_member' => 'MTH-0782',
                    'kategori_member' => 'Mahasiswa UPJ/STAN',
                    'instansi_detail' => 'Mahasiswi S1',
                    'badge_label' => 'UPJ BINTARO',
                    'total_kunjungan' => 8,
                    'total_belanja' => 315000,
                    'saldo_poin' => 230,
                    'loyalty_tier' => 'Reguler',
                    'hadiah_terklaim_count' => 1,
                ],
                [
                    'nama' => 'Dimas Prasetyo',
                    'telepon' => '0813-8902-1277',
                    'email' => 'dimas.stan@example.com',
                    'kode_member' => 'MTH-0821',
                    'kategori_member' => 'Mahasiswa UPJ/STAN',
                    'instansi_detail' => 'Tingkat Akhir',
                    'badge_label' => 'PKN STAN',
                    'total_kunjungan' => 10,
                    'total_belanja' => 520000,
                    'saldo_poin' => 490,
                    'loyalty_tier' => 'Emas',
                    'hadiah_terklaim_count' => 2,
                ],
                [
                    'nama' => 'Budi Santoso',
                    'telepon' => '0811-923-441',
                    'email' => 'notaris.budi@example.com',
                    'kode_member' => 'MTH-0012',
                    'kategori_member' => 'Instansi/Dosen',
                    'instansi_detail' => 'Kantor Notaris Bintaro',
                    'badge_label' => 'VIP PLATINUM',
                    'total_kunjungan' => 22,
                    'total_belanja' => 2450000,
                    'saldo_poin' => 1820,
                    'loyalty_tier' => 'VIP Platinum',
                    'hadiah_terklaim_count' => 3,
                ],
                [
                    'nama' => 'Siti Nurhaliza',
                    'telepon' => '0878-4390-1922',
                    'email' => 'siti.upj@example.com',
                    'kode_member' => 'MTH-0904',
                    'kategori_member' => 'Mahasiswa UPJ/STAN',
                    'instansi_detail' => 'Mahasiswa UPJ',
                    'badge_label' => 'MAHASISWA UPJ',
                    'total_kunjungan' => 4,
                    'total_belanja' => 145000,
                    'saldo_poin' => 95,
                    'loyalty_tier' => 'Pemula',
                    'hadiah_terklaim_count' => 1,
                ],
                [
                    'nama' => 'Anisa Rahma',
                    'telepon' => '0813-2289-0144',
                    'email' => 'anisa.rahma@example.com',
                    'kode_member' => 'MTH-1102',
                    'kategori_member' => 'Member Umum',
                    'instansi_detail' => 'Umum Sektor 3',
                    'badge_label' => 'WARGA BINTARO',
                    'total_kunjungan' => 3,
                    'total_belanja' => 78000,
                    'saldo_poin' => 65,
                    'loyalty_tier' => 'Pemula',
                    'hadiah_terklaim_count' => 0,
                ],
                [
                    'nama' => 'Rizky Kurniawan',
                    'telepon' => '0895-3411-8890',
                    'email' => 'rizky.stan@example.com',
                    'kode_member' => 'MTH-0551',
                    'kategori_member' => 'Mahasiswa UPJ/STAN',
                    'instansi_detail' => 'Mahasiswa Akuntansi',
                    'badge_label' => 'PKN STAN',
                    'total_kunjungan' => 7,
                    'total_belanja' => 410000,
                    'saldo_poin' => 310,
                    'loyalty_tier' => 'Reguler',
                    'hadiah_terklaim_count' => 1,
                ],
            ];

            foreach ($referenceData as $m) {
                $user = User::firstOrCreate(
                    ['email' => $m['email']],
                    [
                        'nama' => $m['nama'],
                        'nomor_telepon' => $m['telepon'],
                        'password' => Hash::make('12345'),
                        'role' => 'user',
                    ]
                );

                Pelanggan::firstOrCreate(
                    ['kode_member' => $m['kode_member']],
                    [
                        'user_id' => $user->user_id,
                        'kategori_member' => $m['kategori_member'],
                        'instansi_detail' => $m['instansi_detail'],
                        'badge_label' => $m['badge_label'],
                        'total_kunjungan' => $m['total_kunjungan'],
                        'total_belanja' => $m['total_belanja'],
                        'saldo_poin' => $m['saldo_poin'],
                        'loyalty_tier' => $m['loyalty_tier'],
                        'hadiah_terklaim_count' => $m['hadiah_terklaim_count'],
                        'terakhir_kunjungan' => Carbon::now()->subHours(rand(1, 10)),
                    ]
                );
            }
        }

        // Preseed today's claim logs if empty
        if (LogKlaimHadiah::count() < 3) {
            $claims = [
                [
                    'nama_member' => 'Fauzan Ramadhan',
                    'nama_hadiah' => 'Voucher Cetak Rp 25.000',
                    'tipe_klaim' => 'Milestone 10x',
                    'nama_kasir' => 'Feri Anto',
                    'no_nota' => 'Nota #MTH-9021',
                    'waktu_klaim' => Carbon::today()->setHour(14)->setMinute(12),
                ],
                [
                    'nama_member' => 'Bu Retno Kusuma',
                    'nama_hadiah' => 'Gratis Jilid Lakban Mika (2 Eks)',
                    'tipe_klaim' => 'Milestone 5x',
                    'nama_kasir' => 'Feri Anto',
                    'no_nota' => 'Nota #MTH-9018',
                    'waktu_klaim' => Carbon::today()->setHour(13)->setMinute(45),
                ],
                [
                    'nama_member' => 'Gilang Permana (STAN)',
                    'nama_hadiah' => '1 Lusin Pulpen Pilot BP-1',
                    'tipe_klaim' => 'Tukar 250 Poin',
                    'nama_kasir' => 'Feri Anto',
                    'no_nota' => 'Nota #MTH-8994',
                    'waktu_klaim' => Carbon::today()->setHour(11)->setMinute(20),
                ],
            ];

            foreach ($claims as $c) {
                LogKlaimHadiah::firstOrCreate(
                    ['no_nota' => $c['no_nota']],
                    $c
                );
            }
        }
    }

    /**
     * Display Laporan Penjualan & Analitik Gerai.
     */
    public function laporanIndex(Request $request): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $activeAntreanCount = AntreanMesin::where('status_antrean', '!=', 'selesai')->count();
        $rentang = $request->input('rentang');
        $tanggalMulaiInput = $request->input('tanggal_mulai');
        $tanggalAkhirInput = $request->input('tanggal_akhir');

        $query = Pesanan::terbayar();
        $pesanErrorTanggal = null;

        if ($tanggalMulaiInput && $tanggalAkhirInput) {
            $parsedStart = Carbon::parse($tanggalMulaiInput)->startOfDay();
            $parsedEnd = Carbon::parse($tanggalAkhirInput)->endOfDay();

            if ($parsedStart->gt($parsedEnd)) {
                $pesanErrorTanggal = 'Rentang tanggal tidak valid. Tanggal mulai tidak boleh lebih besar dari tanggal akhir. Silakan masukkan tanggal yang benar.';
                // Menolak proses filter dan menggunakan rentang default
                $rentang = 'semua';
                $firstOrderDate = Pesanan::terbayar()->min('waktu_pesan');
                $startDate = $firstOrderDate ? Carbon::parse($firstOrderDate)->startOfDay() : Carbon::today()->startOfDay();
                $endDate = Carbon::today()->endOfDay();
                $daysCount = max(1, $startDate->diffInDays(Carbon::today()) + 1);
                $rentangLabel = 'Semua Transaksi';
            } else {
                $rentang = 'rentang_tanggal';
                $startDate = $parsedStart;
                $endDate = $parsedEnd;
                $query->whereBetween('waktu_pesan', [$startDate, $endDate]);
                $daysCount = max(1, $startDate->diffInDays($endDate) + 1);
                $rentangLabel = $startDate->translatedFormat('d M Y').' - '.$endDate->translatedFormat('d M Y');
            }
        } elseif ($rentang === 'hari_ini') {
            $startDate = Carbon::today()->startOfDay();
            $endDate = Carbon::today()->endOfDay();
            $query->whereBetween('waktu_pesan', [$startDate, $endDate]);
            $daysCount = 1;
            $rentangLabel = 'Hari Ini ('.Carbon::today()->translatedFormat('d M Y').')';
            $tanggalMulaiInput = Carbon::today()->format('Y-m-d');
            $tanggalAkhirInput = Carbon::today()->format('Y-m-d');
        } elseif ($rentang === '7_hari') {
            $startDate = Carbon::today()->subDays(6)->startOfDay();
            $endDate = Carbon::today()->endOfDay();
            $query->whereBetween('waktu_pesan', [$startDate, $endDate]);
            $daysCount = 7;
            $rentangLabel = '7 Hari Terakhir ('.Carbon::today()->subDays(6)->translatedFormat('d M').' - '.Carbon::today()->translatedFormat('d M Y').')';
            $tanggalMulaiInput = Carbon::today()->subDays(6)->format('Y-m-d');
            $tanggalAkhirInput = Carbon::today()->format('Y-m-d');
        } elseif ($rentang === 'bulan_ini') {
            $startDate = Carbon::today()->startOfMonth()->startOfDay();
            $endDate = Carbon::today()->endOfMonth()->endOfDay();
            $query->whereBetween('waktu_pesan', [$startDate, $endDate]);
            $daysCount = max(1, $startDate->diffInDays(Carbon::today()) + 1);
            $rentangLabel = 'Bulan Ini ('.Carbon::today()->translatedFormat('F Y').')';
            $tanggalMulaiInput = Carbon::today()->startOfMonth()->format('Y-m-d');
            $tanggalAkhirInput = Carbon::today()->format('Y-m-d');
        } else {
            // Default: Keseluruhan Transaksi (Total Pesanan dari seluruh transaksi)
            $rentang = 'semua';
            $firstOrderDate = Pesanan::terbayar()->min('waktu_pesan');
            $startDate = $firstOrderDate ? Carbon::parse($firstOrderDate)->startOfDay() : Carbon::today()->startOfDay();
            $endDate = Carbon::today()->endOfDay();
            $daysCount = max(1, $startDate->diffInDays(Carbon::today()) + 1);
            $rentangLabel = 'Semua Transaksi';
            $tanggalMulaiInput = $startDate->format('Y-m-d');
            $tanggalAkhirInput = Carbon::today()->format('Y-m-d');
        }

        // Metrics according to selected filter
        $totalPesananOmzet = (float) (clone $query)->sum('total_harga');
        $totalNotaPesanan = (int) (clone $query)->count();

        // Rata-rata Rp / hari dan rata-rata nota / hari berdasarkan data pesanan & periode yang sesuai
        $rataRataOmzetPerHari = $daysCount > 0 ? round($totalPesananOmzet / $daysCount) : 0;
        $rataRataNotaPerHari = $daysCount > 0 ? round($totalNotaPesanan / $daysCount, 1) : 0;

        // Legacy compatibility
        $totalOmzet7Hari = $totalPesananOmzet;
        $totalShiftSaatIni = (float) Pesanan::terbayar()
            ->whereDate('waktu_pesan', Carbon::today())
            ->sum('total_harga');

        // Dynamic 7-day revenue trend: Always displays 7 days up to today (the running date)
        $trend7Hari = [];
        $maxDaily = 0;
        $dailyBuckets = [];

        for ($i = 0; $i < 7; $i++) {
            $dt = Carbon::today()->subDays(6 - $i);
            $dayQuery = Pesanan::terbayar()->whereDate('waktu_pesan', $dt);
            $dayTotal = (float) (clone $dayQuery)->sum('total_harga');
            $dayCount = (int) (clone $dayQuery)->count();

            if ($dayTotal > $maxDaily) {
                $maxDaily = $dayTotal;
            }
            $dailyBuckets[] = [
                'date' => $dt,
                'total' => $dayTotal,
                'count' => $dayCount,
            ];
        }

        foreach ($dailyBuckets as $b) {
            $dt = $b['date'];
            $total = $b['total'];
            $count = $b['count'];
            $hariTanggal = $dt->locale('id')->translatedFormat('l, j M');
            $height = $maxDaily > 0 ? max(12, (int) round(($total / $maxDaily) * 100)) : 0;

            if ($total >= 1000000) {
                $label = round($total / 1000000, 1).'Jt';
            } elseif ($total >= 1000) {
                $label = round($total / 1000).'Rb';
            } elseif ($total > 0) {
                $label = 'Rp '.number_format($total, 0, ',', '.');
            } else {
                $label = 'Rp 0';
            }

            $trend7Hari[] = [
                'hari' => $hariTanggal,
                'hari_tanggal' => $hariTanggal,
                'total' => $total,
                'count' => $count,
                'label' => $label,
                'height' => $height,
                'is_peak' => ($maxDaily > 0 && $total === $maxDaily),
            ];
        }

        $rentangTanggalLabel = Carbon::today()->subDays(6)->locale('id')->translatedFormat('d M').' - '.Carbon::today()->locale('id')->translatedFormat('d M Y');

        // Query orders for recent transaction logs (5 per page)
        $orders = (clone $query)->orderBy('waktu_pesan', 'desc')->paginate(5)->withQueryString();

        return view('admin.laporan', compact(
            'user',
            'orders',
            'rentang',
            'rentangLabel',
            'tanggalMulaiInput',
            'tanggalAkhirInput',
            'totalPesananOmzet',
            'totalOmzet7Hari',
            'totalNotaPesanan',
            'rataRataNotaPerHari',
            'rataRataOmzetPerHari',
            'totalShiftSaatIni',
            'trend7Hari',
            'activeAntreanCount',
            'rentangTanggalLabel',
            'pesanErrorTanggal'
        ));
    }

    /**
     * Display all transactions (Transaksi Terakhir Gerai).
     */
    public function transaksiIndex(Request $request): View
    {
        $user = Auth::user();
        $user->load('adminKasir');

        $activeAntreanCount = AntreanMesin::where('status_antrean', '!=', 'selesai')->count();

        $search = $request->input('q');
        $jenis = $request->input('jenis', 'semua');
        $tanggalMulaiInput = $request->input('tanggal_mulai');
        $tanggalAkhirInput = $request->input('tanggal_akhir');

        $query = Pesanan::with(['pelanggan.user', 'detailPesanan.produkLayanan'])
            ->terbayar();

        if ($search) {
            $cleanSearch = trim($search);
            $query->where(function ($q) use ($cleanSearch) {
                $q->where('nama_pemesan', 'like', "%{$cleanSearch}%")
                    ->orWhereHas('pelanggan.user', function ($qu) use ($cleanSearch) {
                        $qu->where('nama', 'like', "%{$cleanSearch}%");
                    })
                    ->orWhere('nomor_nota_kustom', 'like', "%{$cleanSearch}%")
                    ->orWhere('judul_dokumen', 'like', "%{$cleanSearch}%")
                    ->orWhere('spesifikasi', 'like', "%{$cleanSearch}%");

                if (preg_match('/(\d+)$/', $cleanSearch, $matches)) {
                    $possibleId = (int) $matches[1];
                    if ($possibleId > 0) {
                        $q->orWhere('pesanan_id', $possibleId);
                    }
                }
            });
        }

        if ($jenis === 'walk-in') {
            $query->where('jenis_pesanan', 'walk-in');
        } elseif ($jenis === 'online') {
            $query->where('jenis_pesanan', 'online');
        }

        $pesanErrorTanggal = null;

        if ($tanggalMulaiInput && $tanggalAkhirInput) {
            $parsedStart = Carbon::parse($tanggalMulaiInput)->startOfDay();
            $parsedEnd = Carbon::parse($tanggalAkhirInput)->endOfDay();

            if ($parsedStart->gt($parsedEnd)) {
                $pesanErrorTanggal = 'Rentang tanggal tidak valid. Tanggal mulai tidak boleh lebih besar dari tanggal akhir. Silakan masukkan tanggal yang benar.';
            } else {
                $query->whereBetween('waktu_pesan', [$parsedStart, $parsedEnd]);
            }
        }

        $totalCount = (clone $query)->count();
        $totalOmzet = (float) (clone $query)->sum('total_harga');
        $totalWalkIn = (clone $query)->where('jenis_pesanan', 'walk-in')->count();
        $totalOnline = (clone $query)->where('jenis_pesanan', 'online')->count();

        $orders = $query->orderBy('waktu_pesan', 'desc')->paginate(15)->withQueryString();

        return view('admin.transaksi_gerai', compact(
            'user',
            'orders',
            'activeAntreanCount',
            'search',
            'jenis',
            'tanggalMulaiInput',
            'tanggalAkhirInput',
            'totalCount',
            'totalOmzet',
            'totalWalkIn',
            'totalOnline',
            'pesanErrorTanggal'
        ));
    }

    /**
     * Export reports to CSV/Excel format.
     */
    public function laporanExport(Request $request): StreamedResponse
    {
        $rentang = $request->input('rentang');
        $tanggalMulaiInput = $request->input('tanggal_mulai');
        $tanggalAkhirInput = $request->input('tanggal_akhir');

        $query = Pesanan::terbayar();

        if ($tanggalMulaiInput && $tanggalAkhirInput) {
            $startDate = Carbon::parse($tanggalMulaiInput)->startOfDay();
            $endDate = Carbon::parse($tanggalAkhirInput)->endOfDay();
            $query->whereBetween('waktu_pesan', [$startDate, $endDate]);
        } elseif ($rentang === 'hari_ini') {
            $query->whereBetween('waktu_pesan', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()]);
        } elseif ($rentang === '7_hari') {
            $query->whereBetween('waktu_pesan', [Carbon::today()->subDays(6)->startOfDay(), Carbon::today()->endOfDay()]);
        } elseif ($rentang === 'bulan_ini') {
            $query->whereBetween('waktu_pesan', [Carbon::today()->startOfMonth()->startOfDay(), Carbon::today()->endOfMonth()->endOfDay()]);
        }

        $orders = $query->orderBy('waktu_pesan', 'desc')->get();

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=Laporan_Omzet_Matahari_Fotocopy_'.date('Ymd_His').'.csv',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($orders) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No. Nota', 'Waktu & Tanggal', 'Tipe Pesanan', 'Nama Pelanggan', 'Layanan & Spesifikasi', 'Metode Bayar', 'Total (Rp)', 'Kasir']);

            foreach ($orders as $o) {
                fputcsv($file, [
                    $o->nomor_nota,
                    $o->waktu_pesan ? $o->waktu_pesan->format('d M Y H:i') : '-',
                    strtoupper($o->jenis_pesanan),
                    $o->display_name,
                    $o->display_spesifikasi ?: $o->display_judul,
                    $o->metode_pembayaran ?? 'Tunai',
                    (int) $o->total_harga,
                    $o->kasir_nama ?? 'Feri Anto',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Ensure 7-day realistic order transactions exist matching screenshot.
     */
    public function ensureLaporanOrdersExist(): void
    {
        if (Pesanan::count() < 10) {
            $refOrders = [
                [
                    'nomor_nota_kustom' => '#MTR-2410-098',
                    'nama_pemesan' => 'Ananda Rizky (UPJ)',
                    'tipe_pelanggan' => 'Mahasiswa UPJ',
                    'judul_dokumen' => 'Print Skripsi + Jilid Hardcover',
                    'spesifikasi' => '180 Lembar A4 • Kertas 80gr • Tinta Hitam',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => 84000,
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => 'QRIS Statis',
                    'kasir_nama' => 'Feri Anto',
                    'volume_halaman' => 180,
                    'kategori_layanan' => 'Penjilidan Skripsi/Spiral',
                    'waktu_pesan' => Carbon::today()->setHour(14)->setMinute(28),
                ],
                [
                    'nomor_nota_kustom' => '#MTR-2410-097',
                    'nama_pemesan' => 'PT Tri Dharma Mandiri',
                    'tipe_pelanggan' => 'Instansi',
                    'judul_dokumen' => 'Brosur Promosi Full Color',
                    'spesifikasi' => '250 Lembar A4 • Art Paper 150gr • Lipat 3',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => 375000,
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => 'Debit BCA',
                    'kasir_nama' => 'Feri Anto',
                    'volume_halaman' => 250,
                    'kategori_layanan' => 'Print Warna & Brosur',
                    'waktu_pesan' => Carbon::today()->setHour(14)->setMinute(15),
                ],
                [
                    'nomor_nota_kustom' => '#MTR-2410-096',
                    'nama_pemesan' => 'Dimas Prakoso',
                    'tipe_pelanggan' => 'PKN STAN',
                    'judul_dokumen' => 'Fotokopi Modul Kuliah STAN',
                    'spesifikasi' => '45 Lembar F4 • Bolak-balik • Jilid Lakban',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => 22500,
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => 'Tunai Pas',
                    'kasir_nama' => 'Feri Anto',
                    'volume_halaman' => 45,
                    'kategori_layanan' => 'Fotokopi & Print B/W',
                    'waktu_pesan' => Carbon::today()->setHour(13)->setMinute(50),
                ],
                [
                    'nomor_nota_kustom' => '#MTR-2410-095',
                    'nama_pemesan' => 'Siti Nurhaliza',
                    'tipe_pelanggan' => 'Mahasiswa UPJ',
                    'judul_dokumen' => 'Scan Berkas CPNS + Flashdisk',
                    'spesifikasi' => '12 Dokumen • 600 DPI PDF • Burn Arsip',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => 18000,
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => 'QRIS Shopee',
                    'kasir_nama' => 'Feri Anto',
                    'volume_halaman' => 12,
                    'kategori_layanan' => 'ATK, Map & Scan Dokumen',
                    'waktu_pesan' => Carbon::today()->setHour(13)->setMinute(35),
                ],
                [
                    'nomor_nota_kustom' => '#MTR-2410-094',
                    'nama_pemesan' => 'Bpk. Hendro (Kelurahan)',
                    'tipe_pelanggan' => 'Instansi',
                    'judul_dokumen' => 'Print Gambar Denah A3 Poster',
                    'spesifikasi' => '8 Lembar A3+ • Matte Photo • High Resolution',
                    'jenis_pesanan' => 'walk-in',
                    'total_harga' => 64000,
                    'status_pesanan' => 'selesai',
                    'metode_pembayaran' => 'Tunai',
                    'kasir_nama' => 'Feri Anto',
                    'volume_halaman' => 8,
                    'kategori_layanan' => 'Print Warna & Brosur',
                    'waktu_pesan' => Carbon::today()->setHour(13)->setMinute(10),
                ],
            ];

            foreach ($refOrders as $ord) {
                Pesanan::firstOrCreate(
                    ['nomor_nota_kustom' => $ord['nomor_nota_kustom']],
                    $ord
                );
            }
        }
    }

    public function stokMutasiIndex(Request $request)
    {
        $query = RiwayatBahanMasuk::with('inventarisStok')
            ->orderByDesc('waktu_masuk')
            ->orderByDesc('id');

        // Filter Pencarian (No. Surat Jalan / Nama Item / Supplier)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('no_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('nama_item', 'like', "%{$search}%")
                    ->orWhere('mitra_supplier', 'like', "%{$search}%");
            });
        }

        // Filter Mitra Supplier
        if ($request->filled('supplier') && $request->supplier !== 'Semua Supplier') {
            $query->where('mitra_supplier', $request->supplier);
        }

        // Filter Tanggal Mulai & Selesai
        if ($request->filled('dari_tanggal')) {
            $query->whereDate('waktu_masuk', '>=', $request->dari_tanggal);
        }
        if ($request->filled('sampai_tanggal')) {
            $query->whereDate('waktu_masuk', '<=', $request->sampai_tanggal);
        }

        $mutasiList = $query->paginate(15)->withQueryString();

        // Data Statistik Ringkas untuk KPI Card
        $totalTransaksiMasuk = RiwayatBahanMasuk::count();
        $totalUnitMasuk = RiwayatBahanMasuk::sum('jumlah_masuk');
        $mutasiBulanIni = RiwayatBahanMasuk::whereMonth('waktu_masuk', now()->month)
            ->whereYear('waktu_masuk', now()->year)
            ->count();
        $suppliers = RiwayatBahanMasuk::whereNotNull('mitra_supplier')
            ->distinct()
            ->pluck('mitra_supplier');

        return view('admin.mutasi-stok', compact(
            'mutasiList',
            'totalTransaksiMasuk',
            'totalUnitMasuk',
            'mutasiBulanIni',
            'suppliers'
        ));
    }

    public function memberRiwayatKlaimIndex(Request $request)
    {
        $query = LogKlaimHadiah::with('pelanggan.user')
            ->orderByDesc('created_at');

        // Filter Pencarian (Nama Member / Hadiah / No Nota / Kasir)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_member', 'like', "%{$search}%")
                    ->orWhere('nama_hadiah', 'like', "%{$search}%")
                    ->orWhere('no_nota', 'like', "%{$search}%")
                    ->orWhere('nama_kasir', 'like', "%{$search}%");
            });
        }

        // Filter Tipe Klaim
        if ($request->filled('tipe') && $request->tipe !== 'Semua Tipe') {
            $query->where('tipe_klaim', $request->tipe);
        }

        // Filter Bulan (Default bulan berjalan jika filter periode = bulan_ini, atau semua jika dipilih)
        $periode = $request->get('periode', 'bulan_ini');
        if ($periode === 'bulan_ini') {
            $query->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year);
        }

        $claims = $query->paginate(15)->withQueryString();

        $totalKlaimBulanIni = LogKlaimHadiah::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $totalSemuaKlaim = LogKlaimHadiah::count();
        $tipeList = LogKlaimHadiah::whereNotNull('tipe_klaim')->distinct()->pluck('tipe_klaim');

        return view('admin.member-riwayat-klaim', compact(
            'claims',
            'totalKlaimBulanIni',
            'totalSemuaKlaim',
            'tipeList',
            'periode'
        ));
    }

    public function memberDetail($pelangganId)
    {
        $member = Pelanggan::with([
            'user',
            'programLoyalitas' => fn ($q) => $q->orderByDesc('tanggal_transaksi')->orderByDesc('poin_id'),
            'logKlaimHadiah' => fn ($q) => $q->orderByDesc('created_at'),
            'pesanan' => fn ($q) => $q->orderByDesc('created_at')->limit(10),
        ])->findOrFail($pelangganId);

        return view('admin.member-detail', compact('member'));
    }

    public function memberTambahPoin(Request $request, $pelangganId)
    {
        $request->validate([
            'jumlah_poin' => 'required|integer|min:1|max:10000',
        ]);

        $member = Pelanggan::with('user')->findOrFail($pelangganId);
        $poin = (int) $request->jumlah_poin;

        // 1. Tambah saldo poin & catat log ke tabel program_loyalitas
        ProgramLoyalitas::tambahPoin($member->pelanggan_id, $poin);

        // 2. Tambah 1x frekuensi kunjungan & update waktu kunjungan terakhir
        $member->increment('total_kunjungan', 1);
        $member->refresh();

        $tierBaru = $member->loyalty_tier;
        if ($member->total_kunjungan >= 20) {
            $tierBaru = 'VIP Platinum';
        } elseif ($member->total_kunjungan >= 10) {
            $tierBaru = 'Emas';
        } elseif ($member->total_kunjungan >= 5) {
            $tierBaru = 'Reguler';
        } elseif (blank($tierBaru)) {
            $tierBaru = 'Pemula';
        }

        $member->update([
            'terakhir_kunjungan' => now(),
            'loyalty_tier' => $tierBaru,
        ]);

        $nama = $member->user?->nama ?? $member->display_kode_member;

        return redirect()
            ->route('admin.member.detail', $member->pelanggan_id)
            ->with('success', "Berhasil menambahkan +{$poin} poin & +1x kunjungan ke akun {$nama}.");
    }

    public function memberTukarPoin(Request $request, $pelangganId)
    {
        $request->validate([
            'jumlah_poin' => 'required|integer|min:'.ProgramLoyalitas::MINIMUM_REDEEM_POINTS,
            'nama_reward' => 'required|string|max:150',
        ], [
            'jumlah_poin.min' => 'Penukaran poin minimal '.ProgramLoyalitas::MINIMUM_REDEEM_POINTS.' pts.',
        ]);

        $member = Pelanggan::with('user')->findOrFail($pelangganId);
        $poinKeluar = (int) $request->jumlah_poin;

        $transaksi = ProgramLoyalitas::tukarVoucher($member->pelanggan_id, $poinKeluar);

        if (! $transaksi) {
            return redirect()
                ->route('admin.member.detail', $member->pelanggan_id)
                ->with('error', "Saldo poin tidak mencukupi (Saldo saat ini: {$member->saldo_poin} pts).");
        }

        $nama = $member->user?->nama ?? $member->display_kode_member;

        LogKlaimHadiah::create([
            'pelanggan_id' => $member->pelanggan_id,
            'nama_member' => $nama,
            'nama_hadiah' => $request->nama_reward,
            'tipe_klaim' => "Tukar {$poinKeluar} Poin",
            'nama_kasir' => auth()->user()?->nama ?? 'Admin Kasir',
            'no_nota' => 'RDM-'.date('Ymd').'-'.rand(100, 999),
        ]);

        return redirect()
            ->route('admin.member.detail', $member->pelanggan_id)
            ->with('success', "Berhasil menukarkan {$poinKeluar} poin milik {$nama} dengan {$request->nama_reward}.");
    }
}
