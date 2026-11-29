<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Arsip Mutasi Bahan Masuk - Matahari Fotocopy</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans & JetBrains Mono -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS CDN -->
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
                        brand: {
                            50: '#f0f7ff',
                            100: '#e0effe',
                            200: '#bae0fd',
                            300: '#7cc5fb',
                            400: '#36a6f6',
                            500: '#0c87eb',
                            600: '#0069c7',
                            700: '#0154a1',
                            800: '#064785',
                            900: '#0b3c6f',
                        },
                        amber: {
                            450: '#F59E0B',
                            500: '#F59E0B',
                            600: '#D97706',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F4F7FC;
        }
        .sidebar-bg {
            background: linear-gradient(180deg, #d3e6fe 0%, #bfdbfe 35%, #a3cdfe 70%, #96c7fe 100%);
        }
        .font-mono {
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row antialiased selection:bg-amber-100 selection:text-amber-900">

    <!-- LEFT SIDEBAR -->
    @include('admin.partials.sidebar', ['active' => 'stok'])

    <!-- MAIN CONTENT AREA -->
    <main class="flex-1 flex flex-col min-w-0 bg-[#F4F7FC]">
        
        <!-- TOPBAR NAVIGATION -->
        <header class="bg-white/95 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-30 px-4 md:px-8 py-3 flex items-center justify-end min-h-[60px]">
            @include('admin.partials.topbar-right')
        </header>

        <!-- SUBHEADER & TOP ACTIONS -->
        <div class="px-4 md:px-8 pt-6 pb-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                
                <!-- Breadcrumb & Title -->
                <div>
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-400 mb-1">
                        <a href="{{ route('admin.stok.index') }}" class="hover:text-amber-600 transition">Inventaris Stok</a>
                        <span>/</span>
                        <span class="text-slate-700">Arsip Mutasi Bahan</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                        Arsip Riwayat Mutasi Bahan Masuk
                    </h1>
                    <p class="text-xs text-slate-500 font-medium mt-1">
                        Log lengkap penerimaan stok bahan baku, surat jalan supplier, dan riwayat restock gudang
                    </p>
                </div>

                <!-- Tombol Kembali -->
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('admin.stok.index') }}" class="bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 font-bold text-xs px-4 py-2.5 rounded-xl flex items-center gap-2 shadow-2xs transition active:scale-95">
                        <span>←</span>
                        <span>Kembali ke Daftar Stok</span>
                    </a>
                </div>

            </div>
        </div>

        <!-- WORKSPACE CONTENT -->
        <div class="px-4 md:px-8 pb-10 space-y-6">

            <!-- 3 KPI SUMMARY CARDS -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono">TOTAL SURAT JALAN / FAKTUR</span>
                    <div class="mt-2 flex items-baseline">
                        <span class="text-3xl font-black text-slate-900 font-mono">{{ $totalTransaksiMasuk }}</span>
                        <span class="text-xs text-slate-500 font-bold ml-1.5">Penerimaan</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono">PENERIMAAN BULAN INI</span>
                    <div class="mt-2 flex items-baseline">
                        <span class="text-3xl font-black text-amber-500 font-mono">{{ $mutasiBulanIni }}</span>
                        <span class="text-xs text-slate-500 font-bold ml-1.5">Kali Restock</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 font-mono">AKUMULASI VOLUME MASUK</span>
                    <div class="mt-2 flex items-baseline">
                        <span class="text-3xl font-black text-emerald-600 font-mono">+{{ number_format($totalUnitMasuk, 0, ',', '.') }}</span>
                        <span class="text-xs text-slate-500 font-bold ml-1.5">Total Satuan</span>
                    </div>
                </div>
            </div>

            <!-- FILTER BAR -->
            <form method="GET" action="{{ route('admin.stok.mutasi') }}" class="bg-white rounded-2xl p-4 shadow-xs border border-slate-200/80 flex flex-col lg:flex-row items-stretch lg:items-end justify-between gap-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 flex-1">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Cari Surat Jalan / Bahan</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Contoh: SJ-2026 atau HVS A4..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Mitra Supplier</label>
                        <select name="supplier" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="Semua Supplier">Semua Supplier</option>
                            @foreach($suppliers as $sup)
                            <option value="{{ $sup }}" {{ request('supplier') == $sup ? 'selected' : '' }}>{{ $sup }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Dari Tanggal</label>
                        <input type="date" name="dari_tanggal" value="{{ request('dari_tanggal') }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Sampai Tanggal</label>
                        <input type="date" name="sampai_tanggal" value="{{ request('sampai_tanggal') }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs font-mono text-slate-700 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow-2xs">
                        Filter Arsip
                    </button>
                    @if(request()->hasAny(['search', 'supplier', 'dari_tanggal', 'sampai_tanggal']))
                    <a href="{{ route('admin.stok.mutasi') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs px-3 py-2 rounded-xl transition">
                        Reset
                    </a>
                    @endif
                </div>
            </form>

            <!-- TABEL ARSIP MUTASI -->
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200/80 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 text-slate-500 font-bold uppercase tracking-wider text-[11px] border-b border-slate-200/80">
                                <th class="py-3 px-4">No. Surat Jalan</th>
                                <th class="py-3 px-4">Waktu Penerimaan</th>
                                <th class="py-3 px-4">Kode & Nama Bahan</th>
                                <th class="py-3 px-4">Spesifikasi</th>
                                <th class="py-3 px-4 text-center">Jumlah Masuk</th>
                                <th class="py-3 px-4">Mitra Supplier</th>
                                <th class="py-3 px-4 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($mutasiList as $mut)
                            <tr class="hover:bg-slate-50/60 transition font-medium text-slate-800">
                                <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900 whitespace-nowrap">
                                    {{ $mut->no_surat_jalan }}
                                </td>

                                <td class="py-3.5 px-4 font-mono text-slate-600 whitespace-nowrap">
                                    {{ $mut->waktu_formatted }}
                                </td>

                                <td class="py-3.5 px-4">
                                    <div class="font-extrabold text-slate-900">{{ $mut->nama_item }}</div>
                                    @if($mut->inventarisStok)
                                    <span class="text-[10px] font-mono text-slate-400">Kode: {{ $mut->inventarisStok->display_kode }}</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-slate-500">
                                    {{ $mut->spesifikasi ?: '-' }}
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-mono font-extrabold">
                                        +{{ $mut->jumlah_masuk }} {{ $mut->satuan }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-slate-700 font-semibold whitespace-nowrap">
                                    {{ $mut->mitra_supplier ?: 'CV Sinar Abadi Bintaro' }}
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                        ✓✓ {{ $mut->status_penerimaan ?? 'Diterima' }}
                                    </span>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="py-10 text-center text-slate-400 font-medium">
                                    Belum ada data arsip mutasi bahan masuk yang sesuai dengan filter.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="px-5 py-3.5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
                    <div>
                        Menampilkan <span class="font-bold text-slate-800">{{ $mutasiList->count() }}</span> dari <span class="font-bold text-slate-800">{{ $mutasiList->total() }}</span> total riwayat mutasi
                    </div>
                    <div>
                        {{ $mutasiList->links() }}
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Live Clock -->
    <script>
        setInterval(() => {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const clockEl = document.getElementById('liveClockDisplay');
            if (clockEl) {
                clockEl.textContent = `${hours}:${minutes} WIB • ${now.getDate()} ${months[now.getMonth()]}`;
            }
        }, 1000);
    </script>
</body>
</html>