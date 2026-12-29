<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Detail Member {{ $member->user?->nama ?? $member->display_kode_member }} - Matahari Fotocopy</title>
    
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                        mono: ['"JetBrains Mono"', 'monospace'],
                    },
                    colors: {
                        amber: { 450: '#F59E0B', 500: '#F59E0B', 600: '#D97706' }
                    }
                }
            }
        }
    </script>
    <style>
        .sidebar-bg {
            background: linear-gradient(180deg, #d3e6fe 0%, #bfdbfe 35%, #a3cdfe 70%, #96c7fe 100%);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row antialiased selection:bg-amber-100 selection:text-amber-900 bg-[#F4F7FC]">

    <!-- LEFT SIDEBAR -->
    @include('admin.partials.sidebar', ['active' => 'member'])

    <!-- MAIN CONTENT -->
    <main class="flex-1 flex flex-col min-w-0 bg-[#F4F7FC]">
        
        <!-- TOPBAR -->
        <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30 px-4 md:px-8 py-3 flex items-center justify-end min-h-[60px]">
            @include('admin.partials.topbar-right')
        </header>

        <!-- FLASH SUCCESS -->
        @if(session('success'))
        <div id="flashAlert" class="mx-4 md:mx-8 mt-4 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-4 h-4 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flashAlert').remove()" class="text-emerald-600 hover:text-emerald-900 font-bold ml-4">✕</button>
        </div>
        @endif

        <!-- FLASH ERROR -->
        @if(session('error'))
        <div id="flashErrorAlert" class="mx-4 md:mx-8 mt-4 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="font-bold">⚠️</span>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flashErrorAlert').remove()" class="text-rose-600 hover:text-rose-900 font-bold ml-4">✕</button>
        </div>
        @endif

        <!-- VALIDATION ERRORS -->
        @if($errors->any())
        <div id="validationErrorAlert" class="mx-4 md:mx-8 mt-4 p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="font-bold">⚠️</span>
                <span>{{ $errors->first() }}</span>
            </div>
            <button type="button" onclick="document.getElementById('validationErrorAlert').remove()" class="text-rose-600 hover:text-rose-900 font-bold ml-4">✕</button>
        </div>
        @endif

        @php
            $prog = $member->progress_info;
            $minRedeemPoin = \App\Models\ProgramLoyalitas::MINIMUM_REDEEM_POINTS;
            $defaultRedeemPoin = $member->saldo_poin > 0 ? min($minRedeemPoin, $member->saldo_poin) : $minRedeemPoin;
            $canRedeemPoin = $member->saldo_poin >= $minRedeemPoin;
        @endphp

        <!-- HEADER & BREADCRUMB -->
        <div class="px-4 md:px-8 pt-6 pb-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-400 mb-1">
                        <a href="{{ route('admin.member.index') }}" class="hover:text-amber-600 transition">Data Member &amp; Loyalitas</a>
                        <span>/</span>
                        <span class="text-slate-700">{{ $member->display_kode_member }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Profil &amp; Manajemen Poin Member
                    </h1>
                </div>

                <a href="{{ route('admin.member.index') }}" class="bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 shadow-2xs transition active:scale-95 self-start lg:self-center">
                    <span>←</span>
                    <span>Kembali ke Daftar Member</span>
                </a>
            </div>
        </div>

        <!-- WORKSPACE -->
        <div class="px-4 md:px-8 pb-10 space-y-6">

            <!-- TOP SECTION: PROFIL MEMBER (KIRI) + AKSI KLAIM & POIN (KANAN) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- KARTU PROFIL MEMBER (2 KOLOM) -->
                <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/90 shadow-2xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-2xl bg-amber-100 text-amber-800 font-black flex items-center justify-center text-lg flex-shrink-0 border border-amber-200">
                                {{ $member->initials }}
                            </div>
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h2 class="text-xl font-black text-slate-900">{{ $member->user?->nama ?? 'Member Toko' }}</h2>
                                    @if($member->badge_label)
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold uppercase bg-slate-100 text-slate-700 border border-slate-200">
                                        {{ $member->badge_label }}
                                    </span>
                                    @endif
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-50 text-amber-800 border border-amber-200">
                                        {{ $member->loyalty_tier ?? 'Pemula' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 font-mono">
                                    ID: <strong class="text-slate-800">{{ $member->display_kode_member }}</strong> • {{ $member->kategori_member ?? 'Member Umum' }} {{ $member->instansi_detail ? '• ' . $member->instansi_detail : '' }}
                                </p>
                            </div>
                        </div>

                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $member->display_whatsapp) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 font-mono text-xs font-bold transition self-start sm:self-center">
                            <span>💬</span>
                            <span>{{ $member->display_whatsapp }}</span>
                        </a>
                    </div>

                    <!-- 3 METRIK UTAMA MEMBER -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-800 font-mono">SALDO POIN AKTIF</span>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-3xl font-black text-amber-600 font-mono">{{ number_format($member->saldo_poin, 0, ',', '.') }}</span>
                                <span class="text-xs font-bold text-amber-800">pts</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">TOTAL KUNJUNGAN</span>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-3xl font-black text-slate-900 font-mono">{{ $member->total_kunjungan }}x</span>
                                <span class="text-xs font-bold text-slate-500">Transaksi</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">AKUMULASI BELANJA</span>
                            <div class="mt-1 flex items-baseline gap-1">
                                <span class="text-xl font-black text-slate-900 font-mono">Rp {{ number_format($member->total_belanja, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- PROGRESS STAMP KUNJUNGAN -->
                    <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-extrabold text-slate-800">Progress Program Hadiah Kunjungan ({{ $prog['label'] }})</span>
                            <span class="font-mono font-bold text-amber-600">{{ $prog['target_badge'] }}</span>
                        </div>
                        <div class="w-full bg-slate-200/80 h-2.5 rounded-full overflow-hidden">
                            <div class="h-full rounded-full bg-amber-500" style="width: {{ $prog['percent'] }}%"></div>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-500">
                            <span>{{ $prog['sub'] }}</span>
                            <span>Hadiah Terklaim: <strong class="text-slate-700">{{ $member->hadiah_terklaim_count }}x</strong></span>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: KLAIM HADIAH MILESTONE, TAMBAH POIN & TUKAR POIN -->
                <div class="space-y-5">

                    <!-- FORM 0: KLAIM HADIAH MILESTONE (MUNCUL OTOMATIS JIKA KUNJUNGAN TERCAPAI) -->
                    @if($prog['is_claimable'])
                    <div class="bg-amber-50 rounded-3xl p-5 border-2 border-amber-400 shadow-xs space-y-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-black text-base shadow-xs">
                                🎉
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-amber-950">Siap Klaim Hadiah Kunjungan!</h3>
                                <p class="text-[11px] text-amber-800 font-semibold">Target {{ $prog['label'] }} telah tercapai</p>
                            </div>
                        </div>

                        <form action="{{ route('admin.member.klaim-hadiah') }}" method="POST" class="space-y-2.5 text-xs">
                            @csrf
                            <input type="hidden" name="pelanggan_id" value="{{ $member->pelanggan_id }}">
                            <input type="hidden" name="nama_hadiah" value="{{ $prog['reward_name'] }}">
                            <input type="hidden" name="tipe_klaim" value="Milestone Kunjungan">
                            
                            <div class="p-3 rounded-xl bg-white border border-amber-200 font-extrabold text-slate-900 flex items-center justify-between">
                                <span>🎁 {{ $prog['reward_name'] }}</span>
                                <span class="text-[10px] font-mono text-amber-700 bg-amber-100 px-2 py-0.5 rounded">GRATIS</span>
                            </div>

                            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-xs shadow-sm transition active:scale-95">
                                Konfirmasi Klaim Hadiah Sekarang
                            </button>
                        </form>
                    </div>
                    @endif

                    <!-- FORM 1: TAMBAH POIN MEMBER -->
                    <div class="bg-white rounded-3xl p-5 border border-amber-200 shadow-2xs space-y-3.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-black text-base shadow-xs">
                                ★
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Tambah Poin Loyalitas</h3>
                                <p class="text-[11px] text-slate-400">Tambah saldo poin pelanggan</p>
                            </div>
                        </div>

                        <form action="{{ route('admin.member.tambah-poin', $member->pelanggan_id) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Jumlah Poin Masuk</label>
                                <div class="relative">
                                    <input type="number" id="inputJumlahPoin" name="jumlah_poin" value="5" min="1" max="10000" required class="w-full pr-14 pl-3.5 py-2 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500 font-mono font-extrabold text-slate-900 text-sm">
                                    <span class="absolute right-3.5 top-2.5 font-bold text-slate-400 text-xs">pts</span>
                                </div>
                            </div>

                            <!-- Tombol Cepat Preset Poin -->
                            <div class="grid grid-cols-4 gap-1.5">
                                <button type="button" onclick="document.getElementById('inputJumlahPoin').value = 1" class="py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 font-mono font-bold text-xs transition">+1</button>
                                <button type="button" onclick="document.getElementById('inputJumlahPoin').value = 5" class="py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 font-mono font-bold text-xs transition">+5</button>
                                <button type="button" onclick="document.getElementById('inputJumlahPoin').value = 10" class="py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 font-mono font-bold text-xs transition">+10</button>
                                <button type="button" onclick="document.getElementById('inputJumlahPoin').value = 25" class="py-1.5 rounded-lg bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 font-mono font-bold text-xs transition">+25</button>
                            </div>

                            <button type="submit" class="w-full py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-xs shadow-sm transition active:scale-95">
                                + Tambahkan Poin ke Saldo Member
                            </button>
                        </form>
                    </div>

                    <!-- FORM 2: TUKAR POIN (POTONG POIN MEMBER) -->
                    <div class="bg-white rounded-3xl p-5 border border-blue-200 shadow-2xs space-y-3.5">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-black text-base shadow-xs">
                                🎁
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Tukar Poin (Redeem)</h3>
                                <p class="text-[11px] text-slate-400">Minimal {{ $minRedeemPoin }} pts untuk voucher / hadiah</p>
                            </div>
                        </div>

                        <form action="{{ route('admin.member.tukar-poin', $member->pelanggan_id) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Pilih Paket Penukaran Cepat</label>
                                <select onchange="pilihPaketRedeem(this)" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    <option value="100|Gratis Jilid Lakban / Map">100 Poin → Gratis Jilid Lakban / Map</option>
                                    <option value="200|Voucher Cetak Rp 10.000">200 Poin → Voucher Cetak Rp 10.000</option>
                                    <option value="350|Voucher Cetak Rp 25.000">350 Poin → Voucher Cetak Rp 25.000</option>
                                    <option value="750|Flashdisk Sandisk 32GB">750 Poin → Flashdisk Sandisk 32GB</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Poin Dipotong</label>
                                    <input type="number" id="redeemPoinInput" name="jumlah_poin" value="{{ $canRedeemPoin ? $minRedeemPoin : $defaultRedeemPoin }}" min="{{ $minRedeemPoin }}" max="{{ max($minRedeemPoin, $member->saldo_poin) }}" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-mono font-extrabold text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Nama Hadiah</label>
                                    <input type="text" id="redeemRewardInput" name="nama_reward" value="Gratis Jilid Lakban / Map" required class="w-full px-3 py-2 rounded-xl border border-slate-200 font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>

                            <button type="submit" {{ ! $canRedeemPoin ? 'disabled' : '' }} class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white font-extrabold text-xs shadow-sm transition active:scale-95">
                                @if($canRedeemPoin)
                                    Konfirmasi Tukar &amp; Potong Poin
                                @elseif($member->saldo_poin > 0)
                                    Saldo Belum Mencukupi (Min. {{ $minRedeemPoin }} pts)
                                @else
                                    Saldo Poin Kosong (0 pts)
                                @endif
                            </button>
                        </form>
                    </div>

                </div>

            </div>

            <!-- BOTTOM SECTION: RIWAYAT MUTASI POIN & RIWAYAT KLAIM HADIAH -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- RIWAYAT MUTASI POIN (PROGRAM LOYALITAS) -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Riwayat Mutasi Poin</h3>
                            <p class="text-[11px] text-slate-400">Catatan poin masuk &amp; penukaran poin pelanggan</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-700">
                            {{ $member->programLoyalitas->count() }} Log
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/80 text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">
                                    <th class="py-2.5 px-4">TANGGAL</th>
                                    <th class="py-2.5 px-4 text-center">POIN MASUK</th>
                                    <th class="py-2.5 px-4 text-center">POIN KELUAR</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($member->programLoyalitas as $log)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3 px-4 font-mono text-slate-600">
                                        {{ ($log->tanggal_transaksi ?? $log->created_at)?->translatedFormat('d M Y • H:i') ?? '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono">
                                        @if($log->jumlah_poin_masuk > 0)
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-extrabold">+{{ $log->jumlah_poin_masuk }} pts</span>
                                        @else
                                        <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center font-mono">
                                        @if($log->jumlah_poin_keluar > 0)
                                        <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 font-extrabold">-{{ $log->jumlah_poin_keluar }} pts</span>
                                        @else
                                        <span class="text-slate-300">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-slate-400">
                                        Belum ada riwayat transaksi poin untuk member ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- RIWAYAT KLAIM HADIAH MEMBER INI -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xs overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-black text-slate-900">Riwayat Klaim &amp; Tukar Hadiah</h3>
                            <p class="text-[11px] text-slate-400">Daftar reward yang pernah diklaim/ditukar member ini</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-mono font-bold bg-amber-50 text-amber-800 border border-amber-200">
                            {{ $member->logKlaimHadiah->count() }} Klaim
                        </span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/80 text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">
                                    <th class="py-2.5 px-4">WAKTU &amp; NOTA</th>
                                    <th class="py-2.5 px-4">HADIAH</th>
                                    <th class="py-2.5 px-4">TIPE</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($member->logKlaimHadiah as $claim)
                                <tr class="hover:bg-slate-50/60">
                                    <td class="py-3 px-4 font-mono">
                                        <div class="font-bold text-slate-800">{{ $claim->no_nota ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $claim->created_at?->translatedFormat('d M Y • H:i') ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4 font-bold text-slate-800">
                                        🎁 {{ $claim->nama_hadiah }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 font-mono text-[10px] font-bold">
                                            {{ $claim->tipe_klaim }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="3" class="py-8 text-center text-slate-400">
                                        Member ini belum pernah melakukan klaim atau penukaran hadiah.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <script>
        function pilihPaketRedeem(selectEl) {
            const parts = selectEl.value.split('|');
            if (parts.length === 2) {
                document.getElementById('redeemPoinInput').value = parts[0];
                document.getElementById('redeemRewardInput').value = parts[1];
            }
        }
    </script>
</body>
</html>