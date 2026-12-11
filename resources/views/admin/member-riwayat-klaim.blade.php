<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Riwayat Klaim Hadiah Member - Matahari Fotocopy</title>
    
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

        <!-- HEADER & BREADCRUMB -->
        <div class="px-4 md:px-8 pt-6 pb-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-400 mb-1">
                        <a href="{{ route('admin.member.index') }}" class="hover:text-amber-600 transition">Data Member &amp; Loyalitas</a>
                        <span>/</span>
                        <span class="text-slate-700">Riwayat Klaim Hadiah</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Arsip Riwayat Klaim Hadiah Reward
                    </h1>
                    <p class="text-xs text-slate-500 font-medium mt-1">
                        Catatan lengkap penukaran hadiah kunjungan dan reward member di loket kasir Bintaro Sektor 7
                    </p>
                </div>

                <a href="{{ route('admin.member.index') }}" class="bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 shadow-2xs transition active:scale-95 self-start lg:self-center">
                    <span>←</span>
                    <span>Kembali ke Data Member</span>
                </a>
            </div>
        </div>

        <!-- WORKSPACE -->
        <div class="px-4 md:px-8 pb-10 space-y-5">

            <!-- KPI CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono">KLAIM HADIAH BULAN INI ({{ now()->translatedFormat('F Y') }})</span>
                    <div class="mt-2 flex items-baseline">
                        <span class="text-3xl font-black text-amber-500 font-mono">{{ $totalKlaimBulanIni }}</span>
                        <span class="text-xs text-slate-500 font-bold ml-1.5">Reward Diserahkan</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono">TOTAL SELURUH KLAIM TERCATAT</span>
                    <div class="mt-2 flex items-baseline">
                        <span class="text-3xl font-black text-slate-900 font-mono">{{ $totalSemuaKlaim }}</span>
                        <span class="text-xs text-slate-500 font-bold ml-1.5">Transaksi Klaim</span>
                    </div>
                </div>
            </div>

            <!-- FILTER BAR -->
            <form method="GET" action="{{ route('admin.member.riwayat-klaim') }}" class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80 flex flex-col lg:flex-row items-stretch lg:items-end justify-between gap-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Cari Member / Hadiah / Nota</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama member, hadiah, atau no nota..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Periode Waktu</label>
                        <select name="periode" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="bulan_ini" {{ $periode === 'bulan_ini' ? 'selected' : '' }}>Bulan Ini ({{ now()->translatedFormat('F Y') }})</option>
                            <option value="semua" {{ $periode === 'semua' ? 'selected' : '' }}>Semua Waktu (Keseluruhan Arsip)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Tipe Klaim</label>
                        <select name="tipe" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="Semua Tipe">Semua Tipe Klaim</option>
                            @foreach($tipeList as $tp)
                            <option value="{{ $tp }}" {{ request('tipe') == $tp ? 'selected' : '' }}>{{ $tp }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow-2xs">
                        Terapkan Filter
                    </button>
                    @if(request()->hasAny(['search', 'tipe', 'periode']))
                    <a href="{{ route('admin.member.riwayat-klaim') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs px-3 py-2 rounded-xl transition">
                        Reset
                    </a>
                    @endif
                </div>
            </form>

            <!-- TABEL RIWAYAT KLAIM -->
            <div class="bg-white rounded-3xl border border-slate-200/90 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/80 text-[10px] font-bold uppercase tracking-wider text-slate-500 font-mono">
                                <th class="py-3 px-4">NO. NOTA KLAIM</th>
                                <th class="py-3 px-4">WAKTU PENYERAHAN</th>
                                <th class="py-3 px-4">NAMA MEMBER</th>
                                <th class="py-3 px-4">HADIAH / REWARD</th>
                                <th class="py-3 px-4">TIPE KLAIM</th>
                                <th class="py-3 px-4">KASIR BERTUGAS</th>
                                <th class="py-3 px-4 text-center">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @forelse($claims as $c)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900 whitespace-nowrap">
                                    {{ $c->no_nota ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-500 whitespace-nowrap">
                                    {{ $c->waktu_formatted ?? ($c->created_at?->translatedFormat('d M Y • H:i') ?? '-') }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-extrabold text-slate-900">{{ $c->nama_member }}</div>
                                    @if($c->pelanggan)
                                    <span class="text-[10px] font-mono text-slate-400">{{ $c->pelanggan->display_kode_member }}</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center gap-1.5 font-bold text-slate-800 bg-amber-50/80 border border-amber-200/80 px-2.5 py-1 rounded-xl">
                                        <span>🎁</span>
                                        <span>{{ $c->nama_hadiah }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 font-mono">
                                        {{ $c->tipe_klaim }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ $c->nama_kasir ?? 'Admin Kasir' }}
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($c->pelanggan_id)
                                    <a href="{{ route('admin.member.detail', $c->pelanggan_id) }}" class="inline-flex items-center gap-1 bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] px-3 py-1 rounded-xl transition">
                                        <span>Profil Member</span>
                                        <span>&gt;</span>
                                    </a>
                                    @else
                                    <span class="text-slate-400 text-[11px]">-</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400 font-medium">
                                    Belum ada riwayat klaim hadiah pada periode atau filter yang dipilih.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                    <div>
                        Menampilkan <strong>{{ $claims->count() }}</strong> dari <strong>{{ $claims->total() }}</strong> riwayat klaim
                    </div>
                    <div>
                        {{ $claims->links() }}
                    </div>
                </div>
            </div>

        </div>
    </main>
</body>
</html>