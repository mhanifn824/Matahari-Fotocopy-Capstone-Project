<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Matahari Fotocopy & Percetakan Modern</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    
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
                            700: '#0056d2',
                            800: '#0047b3',
                            900: '#00398f',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { 
            font-family: 'Plus Jakarta Sans', sans-serif; 
            background: #ffffff;
            color: #0f172a;
        }
        .hero-glow {
            background: radial-gradient(circle at 50% -10%, #dbeafe 0%, #eff6ff 35%, #ffffff 80%);
        }
        .banner-glow {
            background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
        }
        /* Custom slim sleek scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        /* Remove default number arrows for clean steppers */
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { 
            -webkit-appearance: none; 
            margin: 0; 
        }
        input[type=number] {
            -moz-appearance: textfield;
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col selection:bg-blue-100 selection:text-blue-900 overflow-x-clip">

    <!-- ======================================================== -->
    <!-- TOP NAVIGATION BAR                                       -->
    <!-- ======================================================== -->
    <header class="bg-white/95 backdrop-blur-md border-b border-slate-100 sticky top-0 z-40 shadow-xs">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 min-h-[64px] py-2 flex items-center justify-between gap-2 sm:gap-4">
            
            <!-- Left Branding -->
            <div class="flex items-center gap-3 sm:gap-6 min-w-0">
                <a href="{{ route('customer.home') }}" class="flex items-center gap-2 sm:gap-2.5 group shrink-0">
                    <img src="{{ asset('images/logo.png') }}" alt="Matahari Fotocopy" class="h-9 sm:h-10 w-auto object-contain transition transform group-hover:scale-105 duration-200">
                    <div class="hidden sm:block">
                        <span class="font-black text-slate-900 text-lg tracking-tight">Matahari<span class="text-blue-600">Fotocopy</span></span>
                        <p class="text-[10px] text-slate-400 font-medium">Digital Printing &amp; Retail ATK</p>
                    </div>
                </a>

                <!-- Nav Menu Links (Desktop) -->
                <nav class="hidden lg:flex items-center gap-1 text-xs font-bold text-slate-600" id="customerNav">
                    <a href="#home" data-target="home" class="nav-item px-3.5 py-2 rounded-xl text-blue-600 bg-blue-50 font-extrabold flex items-center gap-1.5 transition">
                        <span>Home</span>
                    </a>
                    <a href="#katalog-print" data-target="katalog-print" class="nav-item px-3.5 py-2 rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 transition">
                        <span>Digital Printing</span>
                    </a>
                    <a href="#katalog-atk" data-target="katalog-atk" class="nav-item px-3.5 py-2 rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 transition">
                        <span>Katalog ATK</span>
                    </a>
                    <a href="#promo-section" data-target="promo-section" class="nav-item px-3.5 py-2 rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 transition">
                        <span>Promo &amp; Paket</span>
                    </a>
                    <a href="#pesanan-saya" data-target="pesanan-saya" class="nav-item px-3.5 py-2 rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 transition flex items-center gap-1.5">
                        <span>Pesanan Saya</span>
                        @if($customerOrders->where('status_pesanan', '!=', 'selesai')->count() > 0)
                            <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                        @endif
                    </a>
                </nav>
            </div>

            <!-- Right Profile, Points & Logout -->
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <!-- Loyalty Points Badge -->
                <button type="button" onclick="openLoyaltyModal()" class="flex items-center justify-center gap-1.5 px-3 py-2 min-h-[44px] bg-amber-50 hover:bg-amber-100/80 border border-amber-200 text-amber-800 rounded-full text-xs font-bold font-mono transition shadow-2xs whitespace-nowrap shrink-0">
                    <span>⭐</span>
                    <span id="navbarLoyaltyPoints">{{ number_format($saldoPoin) }} Poin</span>
                </button>

                <!-- User Profile Pill -->
                <div class="hidden md:flex items-center gap-2 pl-2 border-l border-slate-200">
                    <div class="w-8 h-8 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center text-xs shadow-2xs">
                        {{ strtoupper(substr($user->nama, 0, 2)) }}
                    </div>
                    <div class="text-left text-xs">
                        <p class="font-bold text-slate-900 leading-tight">{{ $user->nama }}</p>
                        <p class="text-[10px] text-slate-400 font-mono">Member Pelanggan</p>
                    </div>
                </div>

                <!-- Logout Form -->
                <form action="{{ route('logout') }}" method="POST" class="inline shrink-0">
                    @csrf
                    <button type="submit" title="Keluar dari akun" class="min-w-[44px] min-h-[44px] p-2.5 rounded-xl border border-slate-200 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 text-slate-500 text-xs transition flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                    </button>
                </form>
            </div>

        </div>

        <!-- Mobile Quick Navigation Bar (<= lg, horizontally scrollable without clipping) -->
        <nav class="lg:hidden border-t border-slate-100 bg-white/95 px-3 py-1.5 flex items-center gap-1.5 overflow-x-auto custom-scrollbar text-xs font-bold text-slate-600" id="customerMobileNav">
            <a href="#home" data-target="home" class="nav-item shrink-0 whitespace-nowrap px-3 py-2 min-h-[40px] rounded-xl text-blue-600 bg-blue-50 font-extrabold inline-flex items-center gap-1.5 transition">
                <span>Home</span>
            </a>
            <a href="#katalog-print" data-target="katalog-print" class="nav-item shrink-0 whitespace-nowrap px-3 py-2 min-h-[40px] rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 inline-flex items-center transition">
                <span>Digital Printing</span>
            </a>
            <a href="#katalog-atk" data-target="katalog-atk" class="nav-item shrink-0 whitespace-nowrap px-3 py-2 min-h-[40px] rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 inline-flex items-center transition">
                <span>Katalog ATK</span>
            </a>
            <a href="#promo-section" data-target="promo-section" class="nav-item shrink-0 whitespace-nowrap px-3 py-2 min-h-[40px] rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 inline-flex items-center transition">
                <span>Promo &amp; Paket</span>
            </a>
            <a href="#pesanan-saya" data-target="pesanan-saya" class="nav-item shrink-0 whitespace-nowrap px-3 py-2 min-h-[40px] rounded-xl text-slate-600 font-bold hover:text-blue-600 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
                <span>Pesanan Saya</span>
                @if($customerOrders->where('status_pesanan', '!=', 'selesai')->count() > 0)
                    <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                @endif
            </a>
        </nav>
    </header>

    <!-- Flash Message Notification -->
    @if(session('success'))
    <div id="flashNotice" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flashNotice').remove()" class="text-emerald-700 hover:text-emerald-900 font-bold ml-4">✕</button>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div id="flashErrorNotice" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flashErrorNotice').remove()" class="text-rose-700 hover:text-rose-900 font-bold ml-4">✕</button>
        </div>
    </div>
    @endif

    @if($errors->any())
    <div id="flashValidationNotice" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-rose-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                </svg>
                <span>{{ $errors->first() }}</span>
            </div>
            <button type="button" onclick="document.getElementById('flashValidationNotice').remove()" class="text-rose-700 hover:text-rose-900 font-bold ml-4">✕</button>
        </div>
    </div>
    @endif

    <!-- ======================================================== -->
    <!-- SECTION 1: HERO HEADER                                  -->
    <!-- ======================================================== -->
    <section id="home" class="hero-glow pt-14 pb-20 px-4 sm:px-6 lg:px-8 text-center border-b border-slate-100">
        <div class="max-w-4xl mx-auto space-y-6">
            
            <!-- Top Solusi Capsule Pill -->
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-50/90 border border-blue-200/80 text-blue-700 text-xs font-bold tracking-tight shadow-2xs">
                <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span>
                <span>Solusi Percetakan Digital &amp; Belanja Alat Kantor Terlengkap</span>
            </div>

            <!-- Big Main Title -->
            <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-black text-slate-900 tracking-tight leading-[1.15]">
                Cetak Cepat, Hasil Presisi &amp; Lengkap Kebutuhan ATK Anda
            </h1>

            <!-- Subtitle Description -->
            <p class="text-sm sm:text-base text-slate-600 max-w-2xl mx-auto font-normal leading-relaxed">
                Platform percetakan modern dan penyedia perlengkapan alat tulis kantor (ATK) terpercaya. Pesan online, pantau status antrean cetak secara live, atau belanja kebutuhan kantor dengan harga terbaik.
            </p>

            <!-- 3 CTA Action Buttons -->
            <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
                <!-- Button 1: Mulai Pesan Cetak -->
                <button type="button" onclick="openCustomerOrderModal()" class="w-full sm:w-auto min-h-[44px] px-6 py-3.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 shadow-md shadow-blue-500/25 active:scale-95">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Mulai Pesan Cetak</span>
                </button>

                <!-- Button 2: Katalog Alat Tulis (ATK) -->
                <a href="#katalog-atk" class="w-full sm:w-auto min-h-[44px] px-6 py-3.5 bg-white hover:bg-slate-50 border border-blue-200 text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 shadow-2xs active:scale-95">
                    <svg class="w-4 h-4 text-blue-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                    <span>Katalog Alat Tulis (ATK)</span>
                </a>

                <!-- Button 3: Daftar Member & Klaim Poin -->
                <button type="button" onclick="openLoyaltyModal()" class="w-full sm:w-auto min-h-[44px] px-5 py-3.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 active:scale-95">
                    <svg class="w-4 h-4 text-amber-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                    </svg>
                    <span>Daftar Member &amp; Klaim Poin</span>
                </button>
            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 2: VALUE PROPOSITIONS (MENGAPA MEMILIH KAMI)     -->
    <!-- ======================================================== -->
    <section class="py-16 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="text-center space-y-2 mb-10">
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                Mengapa Memilih Matahari FotoCopy?
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 max-w-xl mx-auto">
                Segala kemudahan untuk kebutuhan cetak personal, UMKM, hingga pengadaan korporasi berskala besar.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Card 1 -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-blue-300 hover:shadow-md transition duration-200">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm mb-1.5">Pesan Online &amp; Cek Real-Time</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Upload file desain mandiri, pantau jumlah antrean cetak, serta pantau estimasi waktu cetak langsung dari gadget Anda 24 jam nonstop.
                </p>
            </div>

            <!-- Card 2 -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-blue-300 hover:shadow-md transition duration-200">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm mb-1.5">Kualitas Cetak Presisi Tinggi</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Didukung armada Konica Minolta Production &amp; Roland TrueVIS dengan akurasi warna ICC 99.4%, plus jaminan thermal hot/cold proofing.
                </p>
            </div>

            <!-- Card 3 -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/80 shadow-xs hover:border-blue-300 hover:shadow-md transition duration-200">
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm mb-1.5">One-Stop Shop Cetak &amp; ATK</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Selain percetakan presisi, penuhi kebutuhan kertas HVS, ordner arsip kantor, tinta refill hingga lakban kurir dengan fasilitas tempo &amp; faktur pajak PPN.
                </p>
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 3: PROMO BULAN INI & FLASH SALE                  -->
    <!-- ======================================================== -->
    <section id="promo-section" class="py-10 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="banner-glow rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-xs space-y-6">
            
            <!-- Banner Header & Countdown -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/60">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="px-3 py-1 bg-rose-600 text-white text-[11px] font-black rounded-lg uppercase tracking-wider font-mono">
                        PROMO BULAN INI &amp; FLASH SALE
                    </span>
                    <span class="text-xs font-bold text-slate-700">Paket Hemat Bisnis dan ATK Spesial</span>
                </div>

                <!-- Timer -->
                <div class="flex items-center gap-2 text-xs font-bold text-slate-600">
                    <span>Berakhir dalam:</span>
                    <div class="flex items-center gap-1 font-mono font-black text-slate-900">
                        <span id="cd-hours" class="px-2 py-1 bg-slate-900 text-white rounded-md text-[11px]">12</span>
                        <span>:</span>
                        <span id="cd-minutes" class="px-2 py-1 bg-slate-900 text-white rounded-md text-[11px]">45</span>
                        <span>:</span>
                        <span id="cd-seconds" class="px-2 py-1 bg-slate-900 text-white rounded-md text-[11px]">32</span>
                    </div>
                </div>
            </div>

            <!-- 4 Promo Cards Grid -->
            @php
                $paperOnePromoStok = $stokItems->first(fn ($s) => strtoupper((string) $s->kode_bahan) === 'K-A4-70');
            @endphp
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Promo 1 -->
                <div class="bg-white rounded-2xl p-4.5 border border-slate-200/90 shadow-2xs flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200">PROMO UMKM</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-blue-50 text-blue-700 font-mono">HEMAT 25%</span>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">Paket Branding UMKM</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            10 Box Kartu Nama Premium + X-Banner + 500 Lembar Brosur Art Paper
                        </p>
                    </div>
                    <div class="pt-4 mt-2 border-t border-slate-100">
                        <div class="text-[10px] text-slate-400 line-through">Rp 245.000</div>
                        <div class="text-base font-black text-blue-600 font-mono">Rp 185.000 <span class="text-[11px] font-normal text-slate-500">/paket</span></div>
                        <button type="button" onclick="orderPromoDirect('Paket Branding UMKM', 185000, 'Paket Branding UMKM')" class="mt-3 w-full py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs">
                            <span>🛒 Ambil Promo</span>
                        </button>
                    </div>
                </div>

                <!-- Promo 2 -->
                <div class="bg-white rounded-2xl p-4.5 border border-slate-200/90 shadow-2xs flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-blue-50 text-blue-700">FLASH DEAL</span>
                            @if($paperOnePromoStok)
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold {{ $paperOnePromoStok->jumlah_stok > 0 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700' }} font-mono">
                                    {{ $paperOnePromoStok->jumlah_stok > 0 ? 'STOK '.$paperOnePromoStok->jumlah_stok.' '.strtoupper($paperOnePromoStok->satuan) : 'STOK HABIS' }}
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-50 text-amber-700 font-mono">ATK RETAIL</span>
                            @endif
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">PaperOne A4 75gsm Box</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Kertas fotocopy ultra white kemasan box isi 5 rim. Stok fresh gudang distributor.
                        </p>
                    </div>
                    <div class="pt-4 mt-2 border-t border-slate-100">
                        <div class="text-[10px] text-slate-400 line-through">Rp 48.000</div>
                        <div class="text-base font-black text-blue-600 font-mono">Rp {{ number_format($paperOnePromoStok?->estimasi_harga ?? 42500, 0, ',', '.') }} <span class="text-[11px] font-normal text-slate-500">/rim</span></div>
                        @if($paperOnePromoStok && $paperOnePromoStok->jumlah_stok > 0)
                            <button type="button" onclick="buyAtkNow({{ $paperOnePromoStok->stok_id }}, '{{ addslashes($paperOnePromoStok->nama_bahan) }}', {{ (int) $paperOnePromoStok->estimasi_harga }}, '{{ addslashes($paperOnePromoStok->satuan) }}', {{ (int) $paperOnePromoStok->jumlah_stok }}, '{{ $paperOnePromoStok->gambar_url }}')" class="mt-3 w-full py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 border border-blue-200">
                                <span>⚡ Beli Sekarang</span>
                            </button>
                        @else
                            <button type="button" disabled class="mt-3 w-full py-2 bg-slate-100 text-slate-400 rounded-xl text-xs font-bold cursor-not-allowed flex items-center justify-center gap-1.5 border border-slate-200">
                                <span>Stok Sementara Habis</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Promo 3 -->
                <div class="bg-white rounded-2xl p-4.5 border border-slate-200/90 shadow-2xs flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-cyan-50 text-cyan-700">EXPRESS 1 HARI</span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-slate-100 text-slate-600 font-mono">MIN. 2 RIM</span>
                        </div>
                        <h4 class="font-extrabold text-slate-900 text-sm">Brosur Kilat Art Paper</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">
                            Cetak separasi resolusi 2400 dpi, jaminan warna akurat &amp; lipat mesin otomatis.
                        </p>
                    </div>
                    <div class="pt-4 mt-2 border-t border-slate-100">
                        <div class="text-[10px] text-slate-400 line-through">Rp 310.000</div>
                        <div class="text-base font-black text-blue-600 font-mono">Rp 256.000 <span class="text-[11px] font-normal text-slate-500">/rim</span></div>
                        <button type="button" onclick="orderPromoDirect('Brosur Kilat Art Paper', 256000, 'Cetak Art Paper A3 150gr (Warna)')" class="mt-3 w-full py-2 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 border border-blue-200">
                            <span>📄 Pesan Kilat</span>
                        </button>
                    </div>
                </div>

                <!-- Promo 4 (Member Benefit) -->
                <div class="bg-gradient-to-br from-blue-700 via-blue-800 to-indigo-900 text-white rounded-2xl p-4.5 shadow-sm flex flex-col justify-between">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-white/20 text-white font-mono">MEMBER BARU</span>
                            <span class="text-amber-300 text-sm">👑</span>
                        </div>
                        <h4 class="font-extrabold text-white text-sm">Bonus 50 Poin Member Baru</h4>
                        <p class="text-[11px] text-blue-100 leading-relaxed">
                            Klaim 50 poin selamat datang otomatis saat pendaftaran akun pelanggan baru via website kami.
                        </p>
                    </div>
                    <div class="pt-4 mt-2 border-t border-white/10">
                        <div class="text-base font-black text-white font-mono">Gratis Gabung</div>
                        <button type="button" onclick="openLoyaltyModal()" class="mt-3 w-full py-2 bg-white hover:bg-blue-50 text-blue-800 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs">
                            <span>★ Gabung Sekarang</span>
                        </button>
                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- INTERACTIVE CATALOG SEARCH BAR                           -->
    <!-- ======================================================== -->
    <section id="catalog-search-section" class="pt-6 pb-2 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs">
            <div class="relative flex items-center">
                <!-- Magnifying Glass Icon -->
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/>
                    </svg>
                </div>

                <!-- Search Input -->
                <input
                    type="text"
                    id="catalogSearchInput"
                    oninput="debouncedCatalogSearch(this.value)"
                    placeholder="Cari layanan cetak, jilid, kertas, pulpen, ordner, atau perlengkapan ATK..."
                    class="w-full pl-12 pr-12 py-3.5 rounded-xl border border-slate-200 bg-slate-50/70 hover:bg-white focus:bg-white text-xs sm:text-sm font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 transition"
                >

                <!-- Clear Button (✕) -->
                <button
                    type="button"
                    id="clearSearchBtn"
                    onclick="resetCatalogSearch()"
                    title="Hapus Pencarian"
                    class="hidden absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-rose-600 font-bold text-sm transition"
                >
                    ✕
                </button>
            </div>
        </div>

        <!-- Empty State Box when no items match -->
        <div id="searchEmptyState" class="hidden mt-6 p-8 rounded-3xl bg-white border border-slate-200/90 shadow-xs text-center space-y-3">
            <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center mx-auto">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 10.5a7.5 7.5 0 0013.15 6.15z"/>
                </svg>
            </div>
            <h3 id="searchEmptyText" class="text-sm sm:text-base font-extrabold text-slate-800">
                Produk atau layanan tidak ditemukan. Silakan periksa ejaan atau hubungi kasir.
            </h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Coba gunakan kata kunci yang lebih umum seperti "A4", "Spanduk", "Stiker", "Pulpen", atau "Ordner".
            </p>
            <div class="pt-1">
                <button
                    type="button"
                    onclick="resetCatalogSearch()"
                    class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs inline-flex items-center gap-1.5"
                >
                    <span>Reset Pencarian</span>
                </button>
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 4: KATALOG DIGITAL PRINT & JASA                  -->
    <!-- ======================================================== -->
    <section id="katalog-print" class="py-14 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="space-y-1 mb-8">
            <span class="text-xs font-black uppercase tracking-wider text-blue-600 font-mono">KATALOG DIGITAL PRINT &amp; JASA</span>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                Produk Cetak Pilihan &amp; Custom
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">
                Dikerjakan dengan mesin presisi, finishing presisi, dan jaminan warna tajam.
            </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5" id="printGridContainer">
            
            <!-- Item 1: Kartu Nama Exclusive -->
            <div class="print-item-card bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-lg hover:border-blue-300 transition duration-200 flex flex-col justify-between group">
                <div>
                    <div class="relative h-44 overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/products/kartu_nama.jpg') }}" alt="Kartu Nama Exclusive" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-blue-600 text-white font-mono shadow-2xs">
                            HOT ITEM
                        </span>
                    </div>
                    <div class="p-4 space-y-1.5">
                        <h3 class="font-black text-slate-900 text-sm">Kartu Nama Exclusive</h3>
                        <p class="text-[11px] text-slate-500 leading-snug">
                            240/260/310gsm Matte/Glossy, sudut lengkung/emboss, Doff/Glosy 2 sisi.
                        </p>
                    </div>
                </div>
                <div class="p-4 pt-0">
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Mulai dari:</span>
                        <span class="text-xs font-black text-blue-600 font-mono">Rp 28.000 <span class="text-[10px] text-slate-400 font-normal">/box</span></span>
                    </div>
                    <button type="button" onclick="openOrderForProduct('Kartu Nama Exclusive', 28000)" class="mt-3 w-full py-2 bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                        <span>Custom &amp; Order</span>
                        <span>→</span>
                    </button>
                </div>
            </div>

            <!-- Item 2: Spanduk Flexi Korea 440g -->
            <div class="print-item-card bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-lg hover:border-blue-300 transition duration-200 flex flex-col justify-between group">
                <div>
                    <div class="relative h-44 overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/products/spanduk.jpg') }}" alt="Spanduk Flexi Korea 440g" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-emerald-600 text-white font-mono shadow-2xs">
                            BEST SELLER
                        </span>
                    </div>
                    <div class="p-4 space-y-1.5">
                        <h3 class="font-black text-slate-900 text-sm">Spanduk Flexi Korea 440g</h3>
                        <p class="text-[11px] text-slate-500 leading-snug">
                            Bahan tebal anti-robek, warna cerah tahan cuaca luar ruangan hingga 1.5 tahun. Finishing mata ayam.
                        </p>
                    </div>
                </div>
                <div class="p-4 pt-0">
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Mulai dari:</span>
                        <span class="text-xs font-black text-blue-600 font-mono">Rp 19.500 <span class="text-[10px] text-slate-400 font-normal">/m²</span></span>
                    </div>
                    <button type="button" onclick="openOrderForProduct('Spanduk Flexi Korea 440g', 19500)" class="mt-3 w-full py-2 bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                        <span>Custom &amp; Order</span>
                        <span>→</span>
                    </button>
                </div>
            </div>

            <!-- Item 3: Stiker Vinyl & Transparan -->
            <div class="print-item-card bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-lg hover:border-blue-300 transition duration-200 flex flex-col justify-between group">
                <div>
                    <div class="relative h-44 overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/products/stiker.jpg') }}" alt="Stiker Vinyl & Transparan" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-cyan-600 text-white font-mono shadow-2xs">
                            READY PRINT
                        </span>
                    </div>
                    <div class="p-4 space-y-1.5">
                        <h3 class="font-black text-slate-900 text-sm">Stiker Vinyl &amp; Transparan</h3>
                        <p class="text-[11px] text-slate-500 leading-snug">
                            Cutting kiss-cut/die-cut, laminasi tahan gores. Tahan air &amp; dingin, cocok untuk botol/kemasan.
                        </p>
                    </div>
                </div>
                <div class="p-4 pt-0">
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Mulai dari:</span>
                        <span class="text-xs font-black text-blue-600 font-mono">Rp 12.000 <span class="text-[10px] text-slate-400 font-normal">/A3+</span></span>
                    </div>
                    <button type="button" onclick="openOrderForProduct('Stiker Vinyl & Transparan', 12000)" class="mt-3 w-full py-2 bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                        <span>Custom &amp; Order</span>
                        <span>→</span>
                    </button>
                </div>
            </div>

            <!-- Item 4: Buku Agenda & Kalender Meja -->
            <div class="print-item-card bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-lg hover:border-blue-300 transition duration-200 flex flex-col justify-between group">
                <div>
                    <div class="relative h-44 overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/products/agenda_kalender.svg') }}" alt="Buku Agenda & Kalender Meja" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-black tracking-wider uppercase bg-purple-600 text-white font-mono shadow-2xs">
                            PREMIUM
                        </span>
                    </div>
                    <div class="p-4 space-y-1.5">
                        <h3 class="font-black text-slate-900 text-sm">Buku Agenda &amp; Kalender Meja</h3>
                        <p class="text-[11px] text-slate-500 leading-snug">
                            Hardcover finishing foil emas, spiral kawat, opsi penanggalan custom &amp; penambahan branding logo.
                        </p>
                    </div>
                </div>
                <div class="p-4 pt-0">
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-[11px] text-slate-400">Mulai dari:</span>
                        <span class="text-xs font-black text-blue-600 font-mono">Rp 28.000 <span class="text-[10px] text-slate-400 font-normal">/buku</span></span>
                    </div>
                    <button type="button" onclick="openOrderForProduct('Buku Agenda & Kalender Meja', 28000)" class="mt-3 w-full py-2 bg-blue-50 hover:bg-blue-600 hover:text-white text-blue-700 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                        <span>Custom &amp; Order</span>
                        <span>→</span>
                    </button>
                </div>
            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 5: PERALATAN & ATK TERLENGKAP (INTEGRASI STOK)   -->
    <!-- ======================================================== -->
    <section id="katalog-atk" class="py-14 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="space-y-4">
            
            <!-- Section Header -->
            <div class="space-y-1">
                <span class="inline-block px-3 py-1 bg-blue-50 border border-blue-200 text-blue-700 text-[10px] font-black rounded-full uppercase tracking-wider font-mono">
                    TERSEDIA DI TOKO &amp; BISA KIRIM INSTANT
                </span>
                <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Peralatan &amp; Alat Tulis Kantor (ATK) Terlengkap
                </h2>
                <p class="text-xs sm:text-sm text-slate-500">
                    Penuhi kebutuhan operasional kantor, instansi, dan sekolah dengan harga eceran maupun grosir ATK. Terintegrasi langsung dengan stok fisik toko.
                </p>
            </div>

            <!-- Category Filter Pills -->
            <div class="flex items-center gap-2 overflow-x-auto pb-2 pt-2 scrollbar-none" id="atkCategoryFilter">
                <button type="button" onclick="filterAtkByCategory('Semua')" class="atk-filter-btn px-4 py-2 rounded-xl text-xs font-extrabold transition bg-blue-600 text-white shadow-2xs whitespace-nowrap" data-cat="Semua">
                    Semua ATK
                </button>
                <button type="button" onclick="filterAtkByCategory('Kertas & Amplop')" class="atk-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 hover:bg-slate-200 text-slate-700 whitespace-nowrap" data-cat="Kertas & Amplop">
                    Kertas &amp; Amplop
                </button>
                <button type="button" onclick="filterAtkByCategory('Alat Tulis & Koreksi')" class="atk-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 hover:bg-slate-200 text-slate-700 whitespace-nowrap" data-cat="Alat Tulis & Koreksi">
                    Alat Tulis &amp; Koreksi
                </button>
                <button type="button" onclick="filterAtkByCategory('Ordner & Filing Document')" class="atk-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 hover:bg-slate-200 text-slate-700 whitespace-nowrap" data-cat="Ordner & Filing Document">
                    Ordner &amp; Filing Document
                </button>
                <button type="button" onclick="filterAtkByCategory('Perlengkapan Packing & Jilid')" class="atk-filter-btn px-4 py-2 rounded-xl text-xs font-bold transition bg-slate-100 hover:bg-slate-200 text-slate-700 whitespace-nowrap" data-cat="Perlengkapan Packing & Jilid">
                    Perlengkapan Packing &amp; Jilid
                </button>
            </div>

            <!-- Stock Product Grid (Dynamically Populated from InventarisStok) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 pt-2" id="atkGridContainer">
                @foreach($stokItems as $idx => $stok)
                    @php
                        // Normalize category tag for client-side filtering
                        $cat = $stok->kategori;
                        if (str_contains($cat, 'Kertas')) {
                            $filterTag = 'Kertas & Amplop';
                        } elseif (str_contains($cat, 'Alat Tulis')) {
                            $filterTag = 'Alat Tulis & Koreksi';
                        } elseif (str_contains($cat, 'Ordner')) {
                            $filterTag = 'Ordner & Filing Document';
                        } else {
                            $filterTag = 'Perlengkapan Packing & Jilid';
                        }
                    @endphp
                    <div class="atk-item-card bg-white rounded-2xl border border-slate-200/90 p-3 shadow-2xs hover:shadow-md hover:border-blue-300 transition duration-150 flex flex-col justify-between {{ $idx >= 6 ? 'hidden extra-atk-item' : '' }}" data-category="{{ $filterTag }}">
                        <div>
                            <!-- Visual Stock Image / SVG -->
                            <div class="relative w-full h-24 rounded-xl bg-slate-50 flex items-center justify-center p-2 mb-2.5 overflow-hidden border border-slate-100">
                                <img src="{{ $stok->gambar_url }}" alt="{{ $stok->nama_bahan }}" class="w-full h-full object-contain {{ $stok->jumlah_stok <= 0 ? 'opacity-50 grayscale' : '' }}" loading="lazy">
                                @if($stok->jumlah_stok <= 0)
                                    <span class="absolute top-1.5 right-1.5 px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider bg-rose-600 text-white shadow-xs">
                                        Stok Habis
                                    </span>
                                @endif
                            </div>
                            
                            <!-- Category Badge -->
                            <span class="text-[9px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full inline-block truncate max-w-full font-mono uppercase">
                                {{ $filterTag }}
                            </span>

                            <!-- Title & Spec -->
                            <h4 class="font-extrabold text-slate-900 text-xs mt-1.5 leading-snug line-clamp-2" title="{{ $stok->nama_bahan }}">
                                {{ $stok->nama_bahan }}
                            </h4>
                            <p class="text-[10px] text-slate-400 mt-0.5 truncate" title="{{ $stok->gramatur_detail }}">
                                {{ $stok->gramatur_detail ?: ($stok->satuan . ' standard') }}
                            </p>
                        </div>

                        <!-- Price & Stock Indicator -->
                        <div class="pt-2.5 mt-2 border-t border-slate-100">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-blue-600 font-mono">
                                    Rp {{ number_format($stok->estimasi_harga, 0, ',', '.') }}
                                </span>
                                <span class="text-[9px] font-bold {{ $stok->jumlah_stok <= 3 ? 'text-rose-500' : 'text-slate-400' }}">
                                    Stok: {{ $stok->jumlah_stok }}
                                </span>
                            </div>

                            @if($stok->jumlah_stok <= 0)
                                <button type="button" disabled class="mt-2 w-full min-h-[40px] py-2 bg-slate-100 text-slate-400 cursor-not-allowed pointer-events-none rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1 border border-slate-200">
                                    <span>Stok Habis</span>
                                </button>
                            @else
                                <div class="mt-2 flex items-center gap-1 sm:gap-1.5">
                                    <button type="button" onclick="addToCart({{ $stok->stok_id }}, '{{ addslashes($stok->nama_bahan) }}', {{ $stok->estimasi_harga }}, '{{ $stok->satuan }}', {{ $stok->jumlah_stok }}, '{{ $stok->gambar_url }}')" class="flex-1 min-h-[40px] px-2 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-[11px] font-black transition flex items-center justify-center gap-1 shadow-2xs active:scale-95" title="Tambah ke Keranjang Belanja">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        <span class="truncate">Keranjang</span>
                                    </button>
                                    <button type="button" onclick="buyAtkNow({{ $stok->stok_id }}, '{{ addslashes($stok->nama_bahan) }}', {{ $stok->estimasi_harga }}, '{{ $stok->satuan }}', {{ $stok->jumlah_stok }}, '{{ $stok->gambar_url }}')" class="min-h-[40px] px-2.5 py-2 bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 border border-slate-200 hover:border-blue-200 rounded-xl text-[11px] font-bold transition active:scale-95 shrink-0" title="Beli Langsung">
                                        Beli
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- View More ATK Toggle Button -->
            <div class="text-center pt-6">
                <button type="button" id="btnToggleAllAtk" onclick="toggleAllAtkItems()" class="px-6 py-2.5 rounded-xl border border-blue-200 bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs shadow-2xs transition inline-flex items-center gap-2">
                    <span id="txtToggleAtk">Lihat Semua Katalog ATK ({{ $stokItems->count() }} Produk Siap Kirim)</span>
                    <span id="iconToggleAtk">→</span>
                </button>
            </div>

        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 6: 3 LANGKAH ORDER TANPA ANTRE                   -->
    <!-- ======================================================== -->
    <section class="py-14 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div class="text-center space-y-1 mb-10">
            <span class="text-xs font-black uppercase tracking-wider text-amber-500 font-mono">CARA MUDAH &amp; CEPAT</span>
            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
                3 Langkah Order Tanpa Antre
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Step 1 -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="w-10 h-10 rounded-full bg-blue-600 text-white font-extrabold flex items-center justify-center text-sm font-mono shadow-xs">
                    1
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm">Upload File / Data</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Login ke portal pelanggan, upload file dokumen PDF, DOCX, atau foto melalui sistem pesan online mandiri kami.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="w-10 h-10 rounded-full bg-blue-600 text-white font-extrabold flex items-center justify-center text-sm font-mono shadow-xs">
                    2
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm">Konfirmasi &amp; Proses Cetak</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Pilih spesifikasi kertas, jilid, dan kuantitas. Mesin berkecepatan tinggi kami langsung memproses seketika.
                </p>
            </div>

            <!-- Step 3 -->
            <div class="p-6 rounded-2xl bg-white border border-slate-200/90 shadow-2xs space-y-3">
                <div class="w-10 h-10 rounded-full bg-blue-600 text-white font-extrabold flex items-center justify-center text-sm font-mono shadow-xs">
                    3
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm">Ambil di Tempat / Kirim</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Notifikasi otomatis terkirim begitu hasil cetak selesai. Anda cukup datang ambil langsung tanpa antre atau gunakan kurir instan.
                </p>
            </div>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 7: PESANAN SAYA & LIVE TRACKING ANTREAN          -->
    <!-- ======================================================== -->
    <section id="pesanan-saya" class="py-12 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
        <div id="pesanan-saya-container" class="bg-slate-50/80 rounded-3xl p-6 sm:p-8 border border-slate-200/90 space-y-6 shadow-xs">
            
            <!-- Section Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200/80">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white flex items-center justify-center shadow-md shadow-blue-500/20 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base sm:text-lg font-black text-slate-900 tracking-tight">Pesanan &amp; Antrean Cetak Saya</h3>
                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-ping"></span>
                                Live Tracking
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Lacak status berkas secara waktu nyata: <strong class="text-slate-700">Diterima &rarr; Diproses &rarr; Selesai</strong></p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" onclick="refreshCustomerOrders(this)" title="Perbarui status antrean terkini" class="min-h-[44px] px-3.5 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold rounded-xl shadow-2xs transition flex items-center gap-1.5 active:scale-95">
                        <svg id="refreshIcon" class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        <span>Perbarui Status</span>
                    </button>
                    <button type="button" onclick="openCustomerOrderModal()" class="min-h-[44px] px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-md shadow-blue-500/20 transition flex items-center gap-1.5 active:scale-95">
                        <span>+ Buat Pesanan Baru</span>
                    </button>
                </div>
            </div>

            @if($customerOrders->isEmpty())
                <div class="bg-white rounded-2xl p-10 border border-slate-200 text-center space-y-3.5">
                    <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-600 mx-auto flex items-center justify-center text-2xl shadow-2xs">
                        📄
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-800">Belum Ada Riwayat Pesanan Aktif</p>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1">
                            Kirim berkas dokumen, skripsi, materi pelatihan, atau beli ATK Anda langsung secara online tanpa perlu antre di toko.
                        </p>
                    </div>
                    <button type="button" onclick="openCustomerOrderModal()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition active:scale-95">
                        <span>Mulai Buat Pesanan Sekarang</span>
                    </button>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    @foreach($customerOrders as $orderIndex => $order)
                        @php
                            $alurRaw = strtolower((string) ($order->antreanMesin?->status_alur ?? $order->antreanMesin?->status_antrean ?? $order->status_pesanan ?? 'diterima'));
                            $statusPesananRaw = strtolower((string) $order->status_pesanan);
                            $statusPembayaranRaw = strtolower((string) ($order->antreanMesin?->status_pembayaran ?? ''));
                            $metodeRaw = strtolower((string) $order->metode_pembayaran);
                            $isRetailAtk = ($order->kategori_layanan === 'Retail ATK')
                                || str_starts_with((string) $order->judul_dokumen, 'Beli ATK')
                                || ($order->antreanMesin?->nama_mesin === 'Loket Kasir & Rak ATK');
                            $isCompleted = in_array($alurRaw, ['selesai'], true) || $statusPesananRaw === 'selesai';
                            $isUnpaidCash = ! $isCompleted
                                && (in_array($statusPembayaranRaw, ['belum_lunas', 'belum_bayar'], true)
                                    || ($statusPembayaranRaw === '' && $metodeRaw === 'tunai'));

                            if ($isCompleted) {
                                $currentStep = 3;
                                $statusStepLabel = 'Selesai';
                                $statusBadgeBg = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                $statusDotBg = 'bg-emerald-500';
                                $statusDesc = $isRetailAtk
                                    ? 'Pesanan ATK telah selesai diambil di loket kasir. Terima kasih telah berbelanja di Matahari Fotocopy!'
                                    : 'Pesanan telah selesai diproses & diserahkan. Terima kasih atas pesanan Anda!';
                            } elseif (in_array($alurRaw, ['siap diambil', 'siap', 'siap_pickup'], true) || $statusPesananRaw === 'siap') {
                                if ($isRetailAtk) {
                                    $currentStep = 2;
                                    if ($isUnpaidCash) {
                                        $statusStepLabel = 'Bayar & Ambil di Loket';
                                        $statusBadgeBg = 'bg-amber-50 text-amber-800 border-amber-200';
                                        $statusDotBg = 'bg-amber-500';
                                    } else {
                                        $statusStepLabel = 'Siap Diambil di Loket';
                                        $statusBadgeBg = 'bg-indigo-50 text-indigo-700 border-indigo-200';
                                        $statusDotBg = 'bg-indigo-500';
                                    }
                                    $statusDesc = 'Barang ATK Anda telah disiapkan oleh kasir. Silakan sebutkan Nomor Nota / Tiket di loket kasir toko Bintaro Sektor 7 untuk mengambil barang.';
                                } else {
                                    $currentStep = 3;
                                    $statusStepLabel = 'Siap Diambil';
                                    $statusBadgeBg = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                    $statusDotBg = 'bg-emerald-500';
                                    $statusDesc = 'Hasil cetak Anda telah selesai diproses & siap diambil di loket kasir toko Bintaro Sektor 7.';
                                }
                            } elseif (in_array($alurRaw, ['diterima', 'menunggu', 'antrean'], true) || in_array($statusPesananRaw, ['menunggu', 'diterima'], true)) {
                                $currentStep = 1;
                                $statusStepLabel = ($alurRaw === 'menunggu' || $statusPesananRaw === 'menunggu') ? 'Menunggu Konfirmasi' : 'Diterima di Antrean';
                                $statusBadgeBg = ($alurRaw === 'menunggu' || $statusPesananRaw === 'menunggu') ? 'bg-orange-50 text-orange-800 border-orange-200' : 'bg-blue-50 text-blue-700 border-blue-200';
                                $statusDotBg = ($alurRaw === 'menunggu' || $statusPesananRaw === 'menunggu') ? 'bg-orange-500' : 'bg-blue-500';
                                $statusDesc = ($alurRaw === 'menunggu' || $statusPesananRaw === 'menunggu')
                                    ? 'Pesanan telah masuk antrean workshop toko. Menunggu konfirmasi & pengecekan berkas oleh admin/kasir.'
                                    : 'Pesanan telah diterima toko. Berkas siap dijadwalkan masuk mesin cetak.';
                            } elseif (in_array($alurRaw, ['sedang diproses', 'sedang cetak', 'sedang jilid', 'menunggu bahan', 'cetak', 'salin', 'finishing', 'proses'], true) || $statusPesananRaw === 'proses') {
                                $currentStep = 2;
                                $statusStepLabel = $order->antreanMesin?->status_alur ?: 'Sedang Diproses';
                                $statusBadgeBg = 'bg-amber-50 text-amber-800 border-amber-200';
                                $statusDotBg = 'bg-amber-500';
                                $statusDesc = 'Berkas Anda sedang dikerjakan di workshop (' . ($order->antreanMesin?->nama_mesin ?? 'Mesin Cetak Presisi') . '). Estimasi segera selesai.';
                            } else {
                                $currentStep = 1;
                                $statusStepLabel = 'Diterima di Antrean';
                                $statusBadgeBg = 'bg-blue-50 text-blue-700 border-blue-200';
                                $statusDotBg = 'bg-blue-500';
                                $statusDesc = 'Pesanan telah masuk antrean workshop toko. Menunggu giliran mesin cetak & pengecekan berkas.';
                            }

                            $isPaidAtkStep2 = $isRetailAtk && $currentStep === 2 && ! $isUnpaidCash;
                        @endphp

                        <div class="{{ $orderIndex >= 6 ? 'extra-order-card hidden ' : '' }}bg-white rounded-3xl p-5 border border-slate-200/90 shadow-xs hover:shadow-md transition duration-200 space-y-4 flex flex-col justify-between">
                            
                            <!-- Card Header: Nota & Status Badge -->
                            <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 flex-wrap">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-black text-slate-900 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">
                                        {{ $order->nomor_nota }}
                                    </span>
                                    @if($order->antreanMesin)
                                        <span class="px-2.5 py-1 rounded-lg bg-slate-900 text-white text-[11px] font-mono font-extrabold flex items-center gap-1 shadow-2xs">
                                            <span>Tiket</span>
                                            <span class="text-amber-400">{{ $order->antreanMesin->kode_antrean }}</span>
                                        </span>
                                    @endif
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase font-mono border flex items-center gap-1.5 shrink-0 {{ $statusBadgeBg }}">
                                    <span class="w-2 h-2 rounded-full {{ $statusDotBg }} animate-pulse"></span>
                                    <span>{{ $statusStepLabel }}</span>
                                </span>
                            </div>

                            <!-- Document Details & Pricing -->
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-3">
                                    <h4 class="text-sm font-black text-slate-900 leading-snug tracking-tight">
                                        {{ $order->display_judul }}
                                    </h4>
                                    <span class="font-mono text-xs font-black text-blue-600 bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-lg shrink-0">
                                        Rp {{ number_format($order->total_harga, 0, ',', '.') }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 font-medium flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>{{ $order->display_spesifikasi }}</span>
                                </p>
                                @if($order->antreanMesin && $order->antreanMesin->nama_mesin)
                                    <div class="flex items-center gap-2 pt-1 text-[11px] font-mono text-slate-500">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 font-bold text-slate-700">
                                            ⚙️ {{ $order->antreanMesin->nama_mesin }}
                                        </span>
                                        @if($order->antreanMesin->keterangan_tenggat)
                                            <span class="text-slate-400 font-medium">⏳ {{ $order->antreanMesin->keterangan_tenggat }}</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <!-- Visual Tracking Stepper Bar -->
                            <div class="py-3 px-3 sm:px-4 bg-slate-50/90 rounded-2xl border border-slate-200/80 space-y-3">
                                <div class="flex items-center justify-between text-[11px] font-bold text-slate-500">
                                    <span class="flex items-center gap-1.5 text-slate-800">
                                        <svg class="w-3.5 h-3.5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                        </svg>
                                        <span>{{ $isRetailAtk ? 'Progres Pesanan ATK' : 'Progres Pengerjaan Berkas' }}</span>
                                    </span>
                                    <span class="text-[10px] font-mono text-slate-400">Tahap {{ $currentStep }} dari 3</span>
                                </div>

                                <!-- Stepper Graphic -->
                                <div class="relative flex items-center justify-between px-3 sm:px-6">
                                    <!-- Connecting Line Background -->
                                    <div class="absolute left-7 right-7 top-4 h-1 bg-slate-200 rounded-full z-0"></div>
                                    <!-- Active Progress Line -->
                                    <div class="absolute left-7 top-4 h-1 rounded-full transition-all duration-500 z-0 {{ $currentStep === 1 ? 'w-0' : ($currentStep === 2 ? ($isPaidAtkStep2 ? 'w-1/2 bg-gradient-to-r from-blue-500 to-indigo-500' : 'w-1/2 bg-gradient-to-r from-blue-500 to-amber-500') : 'right-7 bg-emerald-500') }}"></div>

                                    <!-- Step 1: Diterima -->
                                    <div class="relative z-10 flex flex-col items-center text-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-xs transition {{ $currentStep >= 1 ? ($currentStep === 1 ? 'bg-blue-600 text-white ring-4 ring-blue-100 shadow-md shadow-blue-500/30' : 'bg-emerald-500 text-white shadow-xs') : 'bg-white border-2 border-slate-300 text-slate-400' }}">
                                            @if($currentStep > 1)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <span>1</span>
                                            @endif
                                        </div>
                                        <span class="mt-1.5 text-[11px] {{ $currentStep >= 1 ? 'font-black text-slate-900' : 'font-semibold text-slate-400' }}">Diterima</span>
                                        <span class="text-[9px] text-slate-400 hidden sm:block">{{ $isRetailAtk ? 'Pesanan Masuk' : 'Masuk Antrean' }}</span>
                                    </div>

                                    <!-- Step 2: Diproses / Siap Diambil -->
                                    <div class="relative z-10 flex flex-col items-center text-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-xs transition {{ $currentStep === 2 ? ($isPaidAtkStep2 ? 'bg-indigo-600 text-white ring-4 ring-indigo-100 shadow-md shadow-indigo-500/30 animate-pulse' : 'bg-amber-500 text-white ring-4 ring-amber-100 shadow-md shadow-amber-500/30 animate-pulse') : ($currentStep > 2 ? 'bg-emerald-500 text-white shadow-xs' : 'bg-white border-2 border-slate-300 text-slate-400') }}">
                                            @if($currentStep > 2)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <span>2</span>
                                            @endif
                                        </div>
                                        <span class="mt-1.5 text-[11px] {{ $currentStep >= 2 ? 'font-black text-slate-900' : 'font-semibold text-slate-400' }}">{{ $isRetailAtk ? 'Siap Diambil' : 'Diproses' }}</span>
                                        <span class="text-[9px] text-slate-400 hidden sm:block">{{ $isRetailAtk ? 'Di Loket Kasir' : 'Cetak / Jilid' }}</span>
                                    </div>

                                    <!-- Step 3: Selesai -->
                                    <div class="relative z-10 flex flex-col items-center text-center">
                                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-black text-xs transition {{ $currentStep === 3 ? 'bg-emerald-500 text-white ring-4 ring-emerald-100 shadow-md shadow-emerald-500/30' : 'bg-white border-2 border-slate-300 text-slate-400' }}">
                                            @if($currentStep === 3)
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <span>3</span>
                                            @endif
                                        </div>
                                        <span class="mt-1.5 text-[11px] {{ $currentStep === 3 ? 'font-black text-emerald-700' : 'font-semibold text-slate-400' }}">Selesai</span>
                                        <span class="text-[9px] text-slate-400 hidden sm:block">{{ $isRetailAtk ? 'Sudah Diambil' : 'Siap Diambil' }}</span>
                                    </div>
                                </div>

                                <!-- Status Explanation Alert -->
                                <div class="p-2.5 rounded-xl border text-[11px] leading-relaxed flex items-start gap-2.5 {{ $currentStep === 3 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : ($currentStep === 2 ? ($isPaidAtkStep2 ? 'bg-indigo-50 border-indigo-200 text-indigo-950' : 'bg-amber-50 border-amber-200 text-amber-950') : 'bg-blue-50 border-blue-200 text-blue-950') }}">
                                    <span class="text-base shrink-0 leading-none mt-0.5">
                                        @if($currentStep === 3)
                                            🎉
                                        @elseif($currentStep === 2)
                                            {{ $isRetailAtk ? '🛍️' : '🖨️' }}
                                        @else
                                            📥
                                        @endif
                                    </span>
                                    <div>
                                        <strong class="font-extrabold block">
                                            @if($isRetailAtk)
                                                @if($currentStep === 3)
                                                    Pesanan ATK Selesai &amp; Sudah Diambil!
                                                @elseif($currentStep === 2)
                                                    {{ $isUnpaidCash ? 'Menunggu Pembayaran & Pengambilan di Loket' : 'Barang ATK Siap Diambil di Loket!' }}
                                                @else
                                                    Pesanan ATK Telah Diterima!
                                                @endif
                                            @else
                                                @if($currentStep === 3)
                                                    Pesanan Selesai &amp; Siap Diambil di Loket!
                                                @elseif($currentStep === 2)
                                                    Sedang Dikerjakan di Workshop!
                                                @else
                                                    Pesanan Telah Diterima di Antrean!
                                                @endif
                                            @endif
                                        </strong>
                                        <p class="text-[10px] opacity-90 mt-0.5">{{ $statusDesc }}</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Card Footer: Time, Payment & WhatsApp Help Button -->
                            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs text-slate-500">
                                <div class="flex items-center gap-2 flex-wrap text-[11px] font-mono">
                                    <span>🕒 {{ $order->waktu_pesan ? $order->waktu_pesan->copy()->timezone('Asia/Jakarta')->format('d M H:i') : '' }} WIB</span>
                                    <span class="text-slate-300">•</span>
                                    <span class="capitalize">💳 {{ strtoupper($order->metode_pembayaran ?: 'QRIS') }}</span>
                                    @if($isUnpaidCash)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-sans font-bold bg-amber-50 text-amber-800 border border-amber-200">Belum Lunas</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-sans font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Lunas</span>
                                    @endif
                                </div>
                                <a href="https://wa.me/6281277119030?text={{ urlencode('Halo Matahari Fotocopy, saya ingin tanya pesanan saya nomor: ' . $order->nomor_nota . ' (' . ($order->antreanMesin?->kode_antrean ?? '') . ')') }}" target="_blank" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-bold transition shadow-2xs active:scale-95 self-start sm:self-auto">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.664-.698c.969.587 1.761.889 2.796.889 3.182 0 5.768-2.587 5.768-5.766.001-3.18-2.585-5.766-5.768-5.766zm9.969 5.766c0 5.503-4.469 9.972-9.972 9.972-1.748 0-3.385-.45-4.819-1.236l-5.209 1.366 1.39-5.083c-.88-1.488-1.39-3.23-1.39-5.019 0-5.503 4.469-9.972 9.972-9.972 5.503 0 10.028 4.469 10.028 9.972z"/></svg>
                                    <span>Tanya Kasir WA</span>
                                </a>
                            </div>

                        </div>
                    @endforeach
                </div>

                @if($customerOrders->count() > 6)
                    <div class="pt-2 text-center">
                        <button
                            type="button"
                            id="toggleAllOrdersBtn"
                            data-total-orders="{{ $customerOrders->count() }}"
                            onclick="toggleCustomerExtraOrders()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl bg-white hover:bg-blue-50 border border-slate-200 hover:border-blue-300 text-slate-700 hover:text-blue-700 text-xs font-extrabold shadow-2xs transition active:scale-95"
                        >
                            <span id="toggleAllOrdersLabel">Lihat Semua Pesanan ({{ $customerOrders->count() }})</span>
                        </button>
                    </div>
                @endif
            @endif
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- SECTION 8: BOTTOM FLOATING ASSISTANCE BANNER             -->
    <!-- ======================================================== -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-14 w-full">
        <div class="p-4 sm:p-5 rounded-2xl bg-slate-900 text-white flex flex-col sm:flex-row items-center justify-between gap-4 shadow-xl shadow-slate-900/10">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                    </svg>
                </div>
                <div>
                    <h4 class="text-xs sm:text-sm font-extrabold text-white">Ada pertanyaan format file atau custom finishing?</h4>
                    <p class="text-[11px] sm:text-xs text-slate-300">Tim customer service kami siap membantu memeriksa kelayakan file cetak Anda.</p>
                </div>
            </div>

            <a href="https://wa.me/6281277119030?text=Halo%20Matahari%20Fotocopy,%20saya%20ingin%20konsultasi%20cetak%20dokumen" target="_blank" class="px-5 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-xs font-bold transition flex items-center gap-2 shadow-sm flex-shrink-0">
                <span>WhatsApp 0812-7711-9030</span>
            </a>
        </div>
    </section>

    <!-- ======================================================== -->
    <!-- FOOTER                                                   -->
    <!-- ======================================================== -->
    <footer class="bg-slate-50 border-t border-slate-200/80 py-8 text-center text-xs text-slate-400 mt-auto">
        <div class="max-w-7xl mx-auto px-4 space-y-2">
            <p class="text-[11px] text-slate-400">Layanan Cetak Cepat, Jilid Skripsi, Digital Offset, Spanduk, dan Distributor Alat Tulis Kantor (ATK).</p>
        </div>
    </footer>

    <!-- ======================================================== -->
    <!-- MODAL 1: ORDER CETAK & ATK CUSTOMER                      -->
    <!-- ======================================================== -->
    <div id="modalCustomerOrder" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4 transition-all">
        <div class="bg-white rounded-3xl max-w-xl w-full shadow-2xl border border-slate-100 max-h-[92vh] flex flex-col overflow-hidden">
            
            <!-- Modal Header (Fixed) -->
            <div class="px-4 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2 bg-white shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-500 text-white flex items-center justify-center shadow-md shadow-blue-500/20 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-extrabold text-slate-900 text-sm sm:text-base tracking-tight truncate" id="orderModalTitle">Kirim Berkas &amp; Buat Pesanan</h3>
                        <p class="text-[11px] sm:text-xs text-slate-400 font-medium truncate">Pesanan otomatis masuk ke antrean workshop kasir</p>
                    </div>
                </div>
                <button type="button" onclick="closeCustomerOrderModal()" class="min-w-[44px] min-h-[44px] w-11 h-11 sm:w-9 sm:h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center transition shrink-0">
                    ✕
                </button>
            </div>

            <!-- Modal Body (Scrollable with Slim Scrollbar) -->
            <form id="custOrderForm" action="{{ route('customer.order.store') }}" method="POST" enctype="multipart/form-data" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                <div class="px-4 sm:px-6 py-4 overflow-y-auto space-y-3.5 custom-scrollbar text-xs flex-1">
                    
                    <!-- Row 1: Judul Dokumen & Pilih Produk -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">
                                Judul Dokumen / Nama Pesanan <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="judul_dokumen" id="orderModalJudul" required placeholder="Contoh: Modul Pelatihan / Brosur" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-medium placeholder:text-slate-400 bg-slate-50/50 hover:bg-white focus:bg-white transition">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">
                                Pilih Produk Layanan <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <select name="produk_id" id="cust-prod-select" onchange="onCustPrintSelectionChange()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-semibold text-slate-700 bg-slate-50/50 hover:bg-white focus:bg-white transition appearance-none pr-8">
                                    @foreach($availableProducts as $prod)
                                        @php
                                            $stokQty = $prod->stok_jumlah;
                                            $stokSatuan = $prod->stok_satuan ?? '';
                                            $stokIndicator = $stokQty !== null
                                                ? ($stokQty <= 0 ? '[Stok Habis]' : "[Tersedia: {$stokQty} {$stokSatuan}]")
                                                : '';
                                        @endphp
                                        <option
                                            value="{{ $prod->produk_id }}"
                                            data-name="{{ $prod->nama_item }}"
                                            data-price="{{ $prod->harga_dasar }}"
                                            data-stok-kode="{{ $prod->stok_kode ?? '' }}"
                                            data-stok-nama="{{ $prod->stok_nama ?? '' }}"
                                            data-stok-jumlah="{{ $stokQty !== null ? $stokQty : '' }}"
                                            data-stok-satuan="{{ $stokSatuan }}"
                                            data-default-spec="{{ $prod->default_spesifikasi ?? $prod->nama_item }}"
                                        >
                                            {{ $prod->nama_item }} - Rp {{ number_format($prod->harga_dasar, 0, ',', '.') }}{{ $stokIndicator !== '' ? ' '.$stokIndicator : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="absolute right-3 top-3 pointer-events-none text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Row 1b: Opsi Jilid / Finishing (Sinkron Manajemen Stok) -->
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5 text-xs">
                            Opsi Jilid / Finishing
                        </label>
                        <div class="relative">
                            <select name="opsi_finishing" id="cust-finishing-select" onchange="onCustPrintSelectionChange()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-semibold text-slate-700 bg-slate-50/50 hover:bg-white focus:bg-white transition appearance-none pr-8">
                                @foreach($finishingOptions ?? [] as $fin)
                                    <option
                                        value="{{ $fin['key'] }}"
                                        data-fee="{{ $fin['biaya_per_rangkap'] }}"
                                        data-short-label="{{ $fin['short_label'] }}"
                                        data-is-habis="{{ !empty($fin['is_habis']) ? '1' : '0' }}"
                                        data-depleted-name="{{ $fin['depleted_material'] ?? '' }}"
                                    >
                                        {{ $fin['label'] }}{{ !empty($fin['stock_indicator']) ? ' '.$fin['stock_indicator'] : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="absolute right-3 top-3 pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </div>
                        </div>
                    </div>

                    <!-- Stock Depletion Warning Banner (Inline) -->
                    <div id="cust-stock-unavailable-banner" class="hidden rounded-2xl bg-amber-50 border border-amber-300/90 p-3 text-xs text-amber-900">
                        <div class="flex items-start gap-2.5">
                            <span class="text-base leading-none shrink-0 mt-0.5">⚠️</span>
                            <div>
                                <p class="font-extrabold text-amber-950 text-xs">Stok Bahan Sedang Habis</p>
                                <p id="cust-stock-unavailable-desc" class="text-[11px] text-amber-800 mt-0.5 leading-relaxed">
                                    Bahan baku untuk layanan ini sedang kosong di toko. Silakan pilih jenis kertas atau opsi finishing lain.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Row 2: Modern Upload Dropzone Card -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="font-bold text-slate-700 text-xs">Upload Berkas PDF / Dokumen <span class="text-rose-500">*</span></label>
                            <span class="text-[11px] text-rose-500 font-semibold">Wajib untuk Pesanan Cetak</span>
                        </div>
                        
                        <div id="dropzone-cust-file" onclick="document.getElementById('cust-file-input').click()" class="border-2 border-dashed border-blue-200 hover:border-blue-400 bg-blue-50/30 hover:bg-blue-50/60 rounded-2xl p-4 sm:p-5 min-h-[112px] flex flex-col justify-center text-center cursor-pointer transition group relative">
                            <input type="file" name="berkas" id="cust-file-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" onchange="handleCustFileSelect(this)" class="hidden">
                            
                            <!-- Placeholder State -->
                            <div id="cust-file-empty-state" class="flex flex-col items-center justify-center space-y-1.5">
                                <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center group-hover:scale-110 group-hover:bg-blue-200/80 transition duration-200">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                                    </svg>
                                </div>
                                <p class="text-xs font-bold text-slate-700 leading-snug">
                                    <span class="inline-flex items-center justify-center min-h-[44px] sm:min-h-0 px-3 sm:px-0 py-1.5 sm:py-0 rounded-xl sm:rounded-none bg-blue-600 sm:bg-transparent text-white sm:text-blue-600 sm:underline sm:underline-offset-2">Pilih Berkas Dokumen</span>
                                    <span class="hidden sm:inline"> atau seret dokumen ke sini</span>
                                </p>
                                <p class="text-[10px] text-slate-400">PDF, DOC, DOCX, JPG, PNG (Maksimal 20MB)</p>
                            </div>

                            <!-- Selected File State -->
                            <div id="cust-file-selected-state" class="hidden flex flex-wrap sm:flex-nowrap items-center justify-between gap-2 bg-white p-2.5 rounded-xl border border-blue-200 shadow-2xs">
                                <div class="flex items-center gap-2.5 text-left min-w-0 flex-1">
                                    <div id="cust-file-ext-badge" class="w-8 h-8 rounded-lg bg-red-100 text-red-600 font-black text-[10px] flex items-center justify-center shrink-0">
                                        PDF
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p id="cust-file-name" class="font-bold text-slate-800 text-xs truncate">nama_file.pdf</p>
                                        <p id="cust-file-info" class="text-[11px] text-emerald-600 font-semibold truncate">✓ 63 Halaman terdeteksi otomatis</p>
                                    </div>
                                </div>
                                <button type="button" onclick="event.stopPropagation(); removeCustSelectedFile();" class="min-h-[44px] sm:min-h-[36px] text-[11px] font-bold text-slate-500 hover:text-rose-600 px-3 py-2 rounded-lg hover:bg-rose-50 border border-slate-200 sm:border-transparent transition shrink-0">
                                    Ganti Berkas
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- File Validation Error / Warning Banner -->
                    <div id="cust-file-error-banner" class="hidden rounded-2xl bg-rose-50 border border-rose-200/90 p-3.5 text-xs text-rose-800 transition-all duration-200 animate-in fade-in slide-in-from-top-1">
                        <div class="flex items-start gap-3">
                            <div class="w-7 h-7 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <h5 class="font-extrabold text-rose-900 text-xs" id="cust-file-error-title">Berkas Tidak Memenuhi Syarat</h5>
                                <p class="text-[11px] text-rose-700 mt-0.5 leading-relaxed" id="cust-file-error-desc">
                                    Pesan kesalahan validasi berkas akan tampil di sini.
                                </p>
                            </div>
                            <button type="button" onclick="hideCustFileError()" class="text-rose-400 hover:text-rose-700 p-1 rounded-lg hover:bg-rose-100 transition shrink-0" title="Tutup peringatan">
                                ✕
                            </button>
                        </div>
                    </div>

                    <!-- Row 3: 3 Kolom Sejajar Rapi: Halaman, Rangkap, Estimasi -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 items-end">
                        <!-- Kolom 1: Halaman -->
                        <div>
                            <label class="block font-bold text-slate-700 text-xs mb-1.5 h-4 leading-4 truncate">
                                Jml Halaman
                            </label>
                            <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-white shadow-2xs focus-within:ring-2 focus-within:ring-blue-500/20 focus-within:border-blue-500">
                                <button type="button" onclick="adjustCustPages(-1)" class="w-9 h-11 min-h-[44px] flex items-center justify-center text-slate-400 hover:text-blue-600 hover:bg-blue-50/50 transition font-black text-sm select-none shrink-0">−</button>
                                <input type="number" name="jumlah_halaman" id="cust-pages" value="1" min="1" oninput="calculateCustPrice()" class="w-full min-w-0 h-11 text-center font-bold font-mono text-xs text-slate-800 focus:outline-none bg-transparent">
                                <button type="button" onclick="adjustCustPages(1)" class="w-9 h-11 min-h-[44px] flex items-center justify-center text-slate-400 hover:text-blue-600 hover:bg-blue-50/50 transition font-black text-sm select-none shrink-0">+</button>
                            </div>
                        </div>

                        <!-- Kolom 2: Rangkap -->
                        <div>
                            <label class="block font-bold text-slate-700 text-xs mb-1.5 h-4 leading-4 truncate">
                                Jml Rangkap <span id="cust-stock-badge" class="hidden text-[10px] font-extrabold text-emerald-600"></span>
                            </label>
                            <div class="flex items-center border border-slate-200 rounded-xl overflow-hidden bg-white shadow-2xs focus-within:ring-2 focus-within:ring-blue-500/20 focus-within:border-blue-500">
                                <button type="button" onclick="adjustCustQty(-1)" class="w-9 h-11 min-h-[44px] flex items-center justify-center text-slate-400 hover:text-blue-600 hover:bg-blue-50/50 transition font-black text-sm select-none shrink-0">−</button>
                                <input type="number" name="kuantitas" id="cust-qty-input" value="1" min="1" oninput="calculateCustPrice()" class="w-full min-w-0 h-11 text-center font-bold font-mono text-xs text-slate-800 focus:outline-none bg-transparent">
                                <button type="button" onclick="adjustCustQty(1)" class="w-9 h-11 min-h-[44px] flex items-center justify-center text-slate-400 hover:text-blue-600 hover:bg-blue-50/50 transition font-black text-sm select-none shrink-0">+</button>
                            </div>
                        </div>

                        <!-- Kolom 3: Estimasi Biaya Highlight Card -->
                        <div class="col-span-2 sm:col-span-1">
                            <label class="block font-bold text-slate-700 text-xs mb-1.5 h-4 leading-4 truncate">
                                Estimasi Biaya
                            </label>
                            <div class="w-full h-11 px-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-extrabold font-mono text-xs flex items-center justify-center shadow-md shadow-blue-500/20">
                                <span id="cust-price-display">Rp 300</span>
                            </div>
                        </div>
                    </div>
                    <p id="cust-qty-error" class="hidden text-[11px] font-bold text-rose-600">⚠️ Jumlah pesanan melebihi stok yang tersedia!</p>

                    <!-- Row 4: Rincian Hitungan Bersih, Terstruktur & Rapih -->
                    <div id="cust-price-formula-box" class="p-3 rounded-2xl bg-blue-50/70 border border-blue-200/80 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800 flex items-center gap-1.5 text-xs">
                                <span>💡</span>
                                <span>Rincian Perhitungan Biaya</span>
                            </span>
                            <span id="cust-formula-total-lembar" class="text-[11px] font-bold text-blue-700 bg-white border border-blue-200 px-2.5 py-0.5 rounded-full shadow-2xs">
                                Total 1 Lembar Cetak
                            </span>
                        </div>
                        
                        <div class="grid grid-cols-5 items-center p-2.5 rounded-xl bg-white border border-blue-100/90 text-center shadow-2xs">
                            <div class="col-span-1">
                                <span class="text-[10px] text-slate-400 block font-semibold leading-tight">Halaman</span>
                                <span id="cust-breakdown-pages" class="font-mono font-black text-slate-800 text-xs mt-0.5 block">1 Hal</span>
                            </div>
                            <div class="col-span-1 text-slate-300 font-bold text-sm">×</div>
                            <div class="col-span-1">
                                <span class="text-[10px] text-slate-400 block font-semibold leading-tight">Tarif</span>
                                <span id="cust-breakdown-price" class="font-mono font-black text-slate-800 text-xs mt-0.5 block">Rp 300</span>
                            </div>
                            <div class="col-span-1 text-slate-300 font-bold text-sm">×</div>
                            <div class="col-span-1">
                                <span class="text-[10px] text-slate-400 block font-semibold leading-tight">Rangkap</span>
                                <span id="cust-breakdown-qty" class="font-mono font-black text-slate-800 text-xs mt-0.5 block">1 Buku</span>
                            </div>
                        </div>
                        <div id="cust-breakdown-finishing-row" class="hidden flex items-center justify-between px-3 py-1.5 rounded-xl bg-white border border-blue-100/90 text-[11px] font-semibold text-slate-700">
                            <span id="cust-breakdown-finishing-label">Tambahan Finishing</span>
                            <span id="cust-breakdown-finishing-subtotal" class="font-mono font-extrabold text-blue-700">+Rp 0</span>
                        </div>
                    </div>

                    <!-- Row 5: Spesifikasi & Pembayaran (2 Kolom) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">
                                Spesifikasi Kertas &amp; Finishing <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="spesifikasi" id="orderModalSpesifikasi" required placeholder="Contoh: A4 70g • Full Color • Jilid Lakban" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-medium placeholder:text-slate-400 bg-slate-50/50 hover:bg-white focus:bg-white transition">
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5 text-xs">Metode Pembayaran Online</label>
                            <div class="relative">
                                <select name="metode_pembayaran" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 text-xs font-semibold text-slate-700 bg-slate-50/50 hover:bg-white focus:bg-white transition appearance-none pr-8">
                                    <option value="qris">🟡 QRIS Dinamis (Instan Semua E-Wallet &amp; Bank)</option>
                                    <option value="transfer">🟣 Transfer Bank BCA / Mandiri</option>
                                </select>
                                <div class="absolute right-3 top-3 pointer-events-none text-slate-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Sticky Footer: Always visible, never cut off! -->
                <div class="px-4 sm:px-6 py-3.5 bg-slate-50/90 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 shrink-0 rounded-b-3xl">
                    <div class="flex items-center justify-between sm:justify-start gap-1.5">
                        <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Total:</span>
                        <span id="cust-footer-price" class="text-base font-black font-mono text-blue-700">Rp 300</span>
                    </div>
                    <div class="flex items-center gap-2 w-full sm:w-auto">
                        <button type="button" onclick="closeCustomerOrderModal()" class="min-h-[44px] px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 font-bold hover:bg-white hover:border-slate-300 transition text-xs shrink-0">
                            Batal
                        </button>
                        <button type="submit" id="cust-submit-btn" class="flex-1 sm:flex-none min-h-[44px] px-5 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold transition shadow-md shadow-blue-500/25 flex items-center justify-center gap-2 text-xs hover:scale-[1.02] active:scale-[0.98]">
                            <span>Kirim Pesanan Sekarang</span>
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 2: LOYALTY MEMBER INFO (KF-16)                     -->
    <!-- ======================================================== -->
    @php
        $loyaltyKodeMember = $pelanggan?->display_kode_member ?? '-';
        $loyaltyTier = $pelanggan?->loyalty_tier ?? 'Pemula';
        $loyaltyProgress = $pelanggan?->progress_info ?? [
            'current' => 0,
            'target' => 3,
            'percent' => 0,
            'label' => '0x Kunjungan',
            'sub' => 'Kurang 3x kunjungan lagi untuk hadiah pertama',
            'target_badge' => '0/3',
            'is_claimable' => false,
            'reward_name' => 'Jilid Lakban / Map',
        ];
        $redeemPresets = \App\Models\ProgramLoyalitas::REDEEM_PRESETS;
    @endphp
    <div id="modalLoyalty" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div id="modalLoyaltyContent" class="bg-white rounded-3xl max-w-lg w-full p-5 sm:p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[92vh] my-auto">
            <!-- Modal Header -->
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl shrink-0">
                        👑
                    </div>
                    <div class="min-w-0 text-left">
                        <h3 class="font-black text-slate-900 text-base leading-tight">Program Member &amp; Poin Loyalitas</h3>
                        <div class="flex items-center gap-1.5 flex-wrap mt-1">
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[10px] font-extrabold border border-slate-200">
                                ID: {{ $loyaltyKodeMember }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold border border-amber-200">
                                Tier {{ $loyaltyTier }}
                            </span>
                        </div>
                    </div>
                </div>
                <button type="button" onclick="closeLoyaltyModal()" class="min-w-[40px] min-h-[40px] w-10 h-10 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 flex items-center justify-center text-sm font-bold transition shrink-0">
                    ✕
                </button>
            </div>

            <!-- Scrollable Body -->
            <div class="py-4 overflow-y-auto flex-1 space-y-4 text-left">
                <!-- Saldo Poin & Kunjungan -->
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200">
                        <span class="text-[10px] font-bold text-amber-700 uppercase tracking-wider font-mono">Saldo Poin Reward</span>
                        <div class="text-2xl sm:text-3xl font-black text-amber-900 font-mono mt-1">
                            {{ number_format($saldoPoin) }} <span class="text-xs font-bold text-amber-700">pts</span>
                        </div>
                        <p class="text-[10px] text-amber-700 mt-1">Tukarkan di loket kasir toko.</p>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wider font-mono">Total Kunjungan</span>
                        <div class="text-2xl sm:text-3xl font-black text-slate-900 font-mono mt-1">
                            {{ (int) ($pelanggan?->total_kunjungan ?? 0) }}<span class="text-xs font-bold text-slate-500">x</span>
                        </div>
                        <p class="text-[10px] text-slate-500 mt-1">Tunjukkan ID {{ $loyaltyKodeMember }} di kasir.</p>
                    </div>
                </div>

                <!-- Progres Kunjungan Hadiah -->
                <div class="p-4 rounded-2xl bg-slate-50/90 border border-slate-200/90 space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-extrabold text-slate-800">Progres Kunjungan Hadiah ({{ $loyaltyProgress['label'] }})</span>
                        <span class="px-2 py-0.5 rounded-full font-mono text-[10px] font-extrabold {{ !empty($loyaltyProgress['is_claimable']) ? 'bg-emerald-100 text-emerald-700 border border-emerald-200' : 'bg-amber-100 text-amber-800 border border-amber-200' }}">
                            {{ $loyaltyProgress['target_badge'] }}
                        </span>
                    </div>
                    <div class="w-full bg-slate-200 h-2.5 rounded-full overflow-hidden">
                        <div class="h-full rounded-full {{ !empty($loyaltyProgress['is_claimable']) ? 'bg-emerald-500' : 'bg-amber-500' }} transition-all" style="width: {{ min(100, max(0, (int) ($loyaltyProgress['percent'] ?? 0))) }}%"></div>
                    </div>
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <span class="text-slate-600 font-medium">{{ $loyaltyProgress['sub'] }}</span>
                        @if(!empty($loyaltyProgress['is_claimable']))
                            <span class="px-2 py-0.5 rounded-md bg-emerald-600 text-white font-bold text-[10px] whitespace-nowrap shrink-0">
                                🎉 Siap Klaim: {{ $loyaltyProgress['reward_name'] }}
                            </span>
                        @else
                            <span class="text-slate-400 font-semibold whitespace-nowrap shrink-0">
                                Hadiah: {{ $loyaltyProgress['reward_name'] }}
                            </span>
                        @endif
                    </div>
                </div>

                <!-- Katalog Hadiah & Syarat Penukaran -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200 space-y-2">
                        <h4 class="text-[11px] font-black text-slate-800 uppercase tracking-wide flex items-center gap-1.5">
                            <span>🎯</span>
                            <span>4 Tier Stamp Kunjungan</span>
                        </h4>
                        <ul class="space-y-1.5 text-[11px] text-slate-600">
                            <li class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-amber-700">3x</span>
                                <span class="text-right">Gratis Jilid Lakban / Map</span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-amber-700">5x</span>
                                <span class="text-right">Gratis 5 Hlm Warna</span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-amber-700">10x</span>
                                <span class="text-right">Voucher Cetak Rp 25.000</span>
                            </li>
                            <li class="flex items-center justify-between gap-2">
                                <span class="font-mono font-bold text-amber-700">20x</span>
                                <span class="text-right">Flashdisk Sandisk 32GB</span>
                            </li>
                        </ul>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-white border border-slate-200 space-y-2">
                        <h4 class="text-[11px] font-black text-slate-800 uppercase tracking-wide flex items-center gap-1.5">
                            <span>🎁</span>
                            <span>Tukar Poin di Kasir Toko</span>
                        </h4>
                        <ul class="space-y-1.5 text-[11px] text-slate-600">
                            @foreach($redeemPresets as $poinReq => $rewardLabel)
                                <li class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-bold {{ $saldoPoin >= $poinReq ? 'text-emerald-700' : 'text-blue-700' }}">{{ $poinReq }} pts</span>
                                    <span class="text-right">{{ $rewardLabel }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <!-- Riwayat Mutasi Poin Terbaru -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200/80 flex items-center justify-between">
                        <h4 class="text-[11px] font-black text-slate-800 uppercase tracking-wide">Riwayat Mutasi Poin Terbaru</h4>
                        <span class="text-[10px] font-mono font-bold text-slate-500">{{ $loyaltyHistory->count() }} Terbaru</span>
                    </div>
                    <div class="divide-y divide-slate-100 bg-white">
                        @forelse($loyaltyHistory as $mutasi)
                            <div class="px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-700 text-[11px]">
                                        {{ $mutasi->jumlah_poin_masuk > 0 ? 'Perolehan Poin Reward' : 'Penukaran Poin Hadiah' }}
                                    </p>
                                    <p class="text-[10px] font-mono text-slate-400">
                                        {{ ($mutasi->tanggal_transaksi ?? $mutasi->created_at)?->timezone('Asia/Jakarta')->translatedFormat('d M Y • H:i') ?? '-' }} WIB
                                    </p>
                                </div>
                                <div class="shrink-0 font-mono">
                                    @if($mutasi->jumlah_poin_masuk > 0)
                                        <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-extrabold text-[11px]">
                                            +{{ $mutasi->jumlah_poin_masuk }} pts
                                        </span>
                                    @endif
                                    @if($mutasi->jumlah_poin_keluar > 0)
                                        <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 border border-rose-200 font-extrabold text-[11px]">
                                            -{{ $mutasi->jumlah_poin_keluar }} pts
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="px-4 py-5 text-center text-[11px] text-slate-400">
                                Belum ada riwayat mutasi poin. Lakukan transaksi cetak atau belanja ATK untuk mulai mengumpulkan poin!
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="pt-3 border-t border-slate-100 shrink-0">
                <button type="button" onclick="closeLoyaltyModal()" class="w-full min-h-[44px] py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 3: KERANJANG BELANJA ATK (SHOPPING CART)           -->
    <!-- ======================================================== -->
    <div id="modalCart" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-3 sm:p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full p-4 sm:p-6 shadow-2xl border border-slate-100 flex flex-col max-h-[92vh] my-auto">
            
            <!-- Modal Header -->
            <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100 shrink-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg shadow-2xs shrink-0">
                        🛒
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-black text-slate-900 text-base sm:text-lg tracking-tight">Keranjang Belanja ATK</h3>
                            <span id="cartModalItemCountBadge" class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[10px] font-black font-mono shrink-0">0 Item</span>
                        </div>
                        <p class="text-[11px] text-slate-400">Pilih &amp; atur perlengkapan alat tulis kantor yang ingin dibeli</p>
                    </div>
                </div>
                <button type="button" onclick="closeCartModal()" class="min-w-[44px] min-h-[44px] w-11 h-11 sm:w-9 sm:h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 flex items-center justify-center text-sm font-bold transition shrink-0">
                    ✕
                </button>
            </div>

            <!-- Modal Content (Scrollable) -->
            <div class="py-3 overflow-y-auto flex-1 space-y-4" id="cartContentArea">
                
                <!-- Empty State -->
                <div id="cartEmptyState" class="py-12 text-center space-y-3">
                    <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-3xl">
                        🛒
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-800 text-sm">Keranjang Belanja ATK Anda Masih Kosong</h4>
                        <p class="text-xs text-slate-400 max-w-xs mx-auto mt-1">
                            Pilih kertas, pulpen, ordner, lakban, dan kebutuhan kantor lainnya di katalog untuk belanja mudah tanpa antre.
                        </p>
                    </div>
                    <button type="button" onclick="closeCartModal(); window.location.hash='#katalog-atk';" class="min-h-[44px] px-5 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs active:scale-95 inline-flex items-center justify-center gap-2">
                        <span>Jelajahi Katalog ATK</span>
                        <span>&rarr;</span>
                    </button>
                </div>

                <!-- Cart Items Container (Dynamic) -->
                <div id="cartItemsList" class="space-y-2.5 hidden max-h-72 overflow-y-auto pr-1">
                    <!-- Dynamic cart item rows will be injected by JavaScript -->
                </div>

                <!-- Checkout Summary Card (Hidden when empty) -->
                <div id="cartSummaryCard" class="hidden space-y-3.5 pt-2 border-t border-slate-100">
                    
                    <!-- Breakdown Card -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                        <div class="flex items-center justify-between text-slate-500">
                            <span>Total Item</span>
                            <span id="cartSummaryTotalQty" class="font-bold text-slate-800">0 pcs</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-500">
                            <span>Estimasi Poin Reward</span>
                            <span id="cartSummaryBonusPoints" class="font-black text-amber-600 font-mono">+0 Poin ⭐</span>
                        </div>
                        <div class="pt-2 border-t border-slate-200/80 flex items-center justify-between text-sm">
                            <span class="font-extrabold text-slate-900">Total Pembayaran</span>
                            <span id="cartSummaryTotalPrice" class="font-black text-blue-600 font-mono text-base">Rp 0</span>
                        </div>
                    </div>

                    <!-- Pickup Location Note -->
                    <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200/80 flex items-start gap-2.5 text-xs text-blue-800">
                        <span class="text-base shrink-0">🏪</span>
                        <div class="leading-relaxed">
                            <span class="font-bold">Ambil Langsung di Loket Toko:</span>
                            <p class="text-[11px] text-blue-700 mt-0.5">Barang disiapkan langsung oleh staf toko. Cukup sebutkan nama / nomor tiket Anda.</p>
                        </div>
                    </div>

                    <!-- Order Form -->
                    <form id="cartCheckoutForm" onsubmit="handleCartCheckout(event)" class="space-y-3">
                        @csrf
                        <input type="hidden" name="cart_data" id="cartDataJsonInput">
                        <input type="hidden" name="total_harga" id="cartTotalHargaInput">

                        <!-- Catatan Tambahan (Optional) -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1">Catatan Pesanan (Opsional)</label>
                            <input type="text" name="catatan" id="cartCatatanInput" placeholder="Contoh: Tolong siapkan sebelum jam 1 siang / warna biru..." class="w-full px-3 py-2.5 min-h-[44px] text-xs rounded-xl border border-slate-200 focus:outline-hidden focus:border-blue-500 focus:ring-1 focus:ring-blue-500 bg-white">
                        </div>

                        <!-- Metode Pembayaran -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase mb-1.5">Metode Pembayaran</label>
                            <div class="grid grid-cols-3 gap-1.5 sm:gap-2" id="cartPaymentMethodsGroup">
                                <label class="payment-method-card flex flex-col items-center justify-center p-2 sm:p-2.5 min-h-[54px] rounded-xl border-2 border-blue-600 bg-blue-50/50 cursor-pointer text-center transition hover:border-blue-400">
                                    <input type="radio" name="metode_pembayaran" value="qris" checked class="sr-only" onchange="updatePaymentCardStyles(this)">
                                    <span class="text-xs font-black text-blue-700">QRIS</span>
                                    <span class="text-[9px] text-slate-400 mt-0.5 leading-tight">E-Wallet / Bank</span>
                                </label>
                                <label class="payment-method-card flex flex-col items-center justify-center p-2 sm:p-2.5 min-h-[54px] rounded-xl border border-slate-200 bg-white cursor-pointer text-center transition hover:border-blue-400">
                                    <input type="radio" name="metode_pembayaran" value="transfer" class="sr-only" onchange="updatePaymentCardStyles(this)">
                                    <span class="text-xs font-black text-slate-700">Transfer</span>
                                    <span class="text-[9px] text-slate-400 mt-0.5 leading-tight">BCA / BRI / Mandiri</span>
                                </label>
                                <label class="payment-method-card flex flex-col items-center justify-center p-2 sm:p-2.5 min-h-[54px] rounded-xl border border-slate-200 bg-white cursor-pointer text-center transition hover:border-blue-400">
                                    <input type="radio" name="metode_pembayaran" value="tunai" class="sr-only" onchange="updatePaymentCardStyles(this)">
                                    <span class="text-xs font-black text-slate-700">Bayar di Kasir</span>
                                    <span class="text-[9px] text-slate-400 mt-0.5 leading-tight">Tunai saat Ambil</span>
                                </label>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center gap-2 pt-2">
                            <button type="button" onclick="clearCartConfirm()" class="min-h-[44px] min-w-[44px] px-3.5 py-2.5 rounded-xl border border-slate-200 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-200 text-slate-500 text-xs font-bold transition flex items-center justify-center gap-1 shrink-0" title="Kosongkan Keranjang">
                                <span>🗑️</span>
                                <span class="hidden sm:inline">Kosongkan</span>
                            </button>
                            <button type="submit" id="btnSubmitCart" class="flex-1 min-h-[44px] px-4 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-black text-xs transition shadow-md shadow-blue-500/20 flex items-center justify-center gap-2 active:scale-95 disabled:opacity-50 disabled:pointer-events-none">
                                <span id="btnSubmitCartText">Pesan &amp; Checkout ATK Sekarang</span>
                                <span id="btnSubmitCartSpinner" class="hidden animate-spin">⏳</span>
                            </button>
                        </div>
                    </form>

                </div>

            </div>

        </div>
    </div>

    <!-- Floating Quick Cart Button -->
    <div id="floatingCartContainer" class="fixed bottom-4 right-4 sm:bottom-6 sm:right-6 z-40 transition-all duration-300 max-w-[calc(100vw-2rem)]">
        <button type="button" onclick="openCartModal()" class="relative min-h-[44px] flex items-center gap-2.5 px-4 py-3 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-2xl shadow-xl shadow-blue-500/30 font-bold text-xs transition-all duration-200 active:scale-95 group border border-white/20">
            <div class="relative shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span id="floatingCartBadge" class="hidden absolute -top-2.5 -right-2.5 min-w-4.5 h-4.5 px-1 rounded-full bg-amber-400 text-slate-900 text-[10px] font-black flex items-center justify-center font-mono shadow-xs">0</span>
            </div>
            <span class="font-extrabold tracking-tight whitespace-nowrap">Keranjang ATK</span>
            <span id="floatingCartTotal" class="hidden text-amber-300 font-mono font-extrabold text-[11px] pl-2 border-l border-white/20 whitespace-nowrap">Rp 0</span>
        </button>
    </div>

    <!-- Cart Toast Notification -->
    <div id="cartToast" class="fixed top-20 left-4 right-4 sm:left-auto sm:right-8 z-[70] transform -translate-y-4 opacity-0 pointer-events-none transition-all duration-300">
        <div id="cartToastBox" class="flex items-center justify-between sm:justify-start gap-3 px-4 py-3 bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700 text-xs font-semibold">
            <div class="flex items-center gap-2.5 min-w-0">
                <span id="cartToastDot" class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                <span id="cartToastMsg" class="leading-snug">Item berhasil ditambahkan ke keranjang!</span>
            </div>
            <button type="button" id="cartToastActionBtn" onclick="openCartModal()" class="ml-2 px-3 py-1.5 min-h-[36px] bg-blue-600 hover:bg-blue-500 text-white text-[11px] font-bold rounded-xl transition shadow-xs shrink-0">Lihat Keranjang</button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL KONFIRMASI KUSTOM KERANJANG ATK (z-[60])           -->
    <!-- ======================================================== -->
    <div id="modalCartConfirm" onclick="if (event.target === this) closeCartConfirmModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[60] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-sm w-full p-5 sm:p-6 shadow-2xl border border-slate-100 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shrink-0">
                    🗑️
                </div>
                <div class="min-w-0">
                    <h3 id="cartConfirmTitle" class="font-black text-slate-900 text-sm sm:text-base">Konfirmasi Hapus</h3>
                    <p id="cartConfirmMessage" class="text-xs text-slate-500 mt-1 leading-relaxed">Apakah Anda yakin ingin melanjutkan tindakan ini?</p>
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeCartConfirmModal()" class="min-h-[44px] px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-bold transition">
                    Batal
                </button>
                <button type="button" id="btnConfirmCartAction" onclick="executeCartConfirmAction()" class="min-h-[44px] px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL 4: NOTIFIKASI POPUP PESANAN BERHASIL               -->
    <!-- ======================================================== -->
    <div id="modalOrderSuccess" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 shadow-2xl border border-slate-100 text-center space-y-5 my-auto">
            
            <!-- Success Icon with Ping Animation -->
            <div class="relative w-16 h-16 mx-auto">
                <div class="absolute inset-0 rounded-full bg-emerald-100 animate-ping opacity-50"></div>
                <div class="relative w-16 h-16 rounded-full bg-emerald-500 text-white flex items-center justify-center text-3xl shadow-lg shadow-emerald-500/30">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>

            <!-- Title & Subtitle -->
            <div class="space-y-1.5">
                <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-black uppercase tracking-wider font-mono">
                    TRANSAKSI BERHASIL
                </span>
                <h3 class="text-xl font-black text-slate-900 tracking-tight">
                    Pesanan ATK Berhasil Dibuat!
                </h3>
                <p id="successModalMessage" class="text-xs text-slate-500 max-w-xs mx-auto leading-relaxed">
                    Pesanan Anda telah diterima sistem dan langsung diteruskan ke loket kasir toko Matahari Fotocopy.
                </p>
            </div>

            <!-- Order Details Ticket Box -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 text-left space-y-2.5">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/80">
                    <span class="text-xs text-slate-500 font-medium">Nomor Nota</span>
                    <span id="successModalNota" class="font-mono text-xs font-black text-slate-900 bg-white px-2 py-0.5 rounded border border-slate-200">
                        #MF-2026-001
                    </span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/80">
                    <span class="text-xs text-slate-500 font-medium">Nomor Tiket Loket</span>
                    <span id="successModalTiket" class="font-mono text-xs font-black text-amber-900 bg-amber-100 border border-amber-200 px-2.5 py-0.5 rounded-lg shadow-2xs">
                        Tiket A-01
                    </span>
                </div>
                <div class="flex items-center justify-between pb-2 border-b border-slate-200/80">
                    <span class="text-xs text-slate-500 font-medium">Metode Pembayaran</span>
                    <span id="successModalMetode" class="font-mono text-xs font-bold text-slate-700 uppercase">
                        QRIS
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-500 font-medium">Status Pengambilan</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>Siap di Loket Toko</span>
                    </span>
                </div>
            </div>

            <!-- Instruction Box -->
            <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200/80 flex items-start gap-2.5 text-left text-xs text-blue-800">
                <span class="text-base shrink-0">💡</span>
                <p class="text-[11px] text-blue-700 leading-relaxed">
                    Tunjukkan <strong>nomor tiket</strong> atau <strong>nota</strong> ini kepada kasir saat mengambil pesanan Anda di toko.
                </p>
            </div>

            <!-- Action Buttons -->
            <div class="space-y-2 pt-1">
                <button type="button" onclick="goToMyOrdersFromSuccessModal()" class="w-full min-h-[44px] py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-md shadow-blue-500/20 transition flex items-center justify-center gap-2 active:scale-95">
                    <span>Lihat di Pesanan &amp; Antrean Saya</span>
                    <span>&rarr;</span>
                </button>
                <button type="button" onclick="closeOrderSuccessModal()" class="w-full min-h-[44px] py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-bold transition">
                    Lanjut Belanja di Toko
                </button>
            </div>

        </div>
    </div>

    <!-- ======================================================== -->
    <!-- JAVASCRIPT LOGIC                                         -->
    <!-- ======================================================== -->
    <script>
        let lastAutoPrintSpec = '';

        function buildAutoPrintSpec() {
            const prodSelect = document.getElementById('cust-prod-select');
            const finSelect = document.getElementById('cust-finishing-select');
            const prodOpt = prodSelect ? prodSelect.options[prodSelect.selectedIndex] : null;
            const finOpt = finSelect ? finSelect.options[finSelect.selectedIndex] : null;

            const baseSpec = (prodOpt && prodOpt.getAttribute('data-default-spec')) || 'HVS A4 70gr • Hitam Putih';
            const finKey = finSelect ? finSelect.value : 'tanpa_jilid';
            const finShort = (finOpt && finOpt.getAttribute('data-short-label')) || '';

            return (finKey && finKey !== 'tanpa_jilid' && finShort)
                ? `${baseSpec} • ${finShort}`
                : baseSpec;
        }

        function syncCustPrintSpecification(forceReplace = false) {
            const specInput = document.getElementById('orderModalSpesifikasi');
            if (!specInput) return;
            const nextAutoSpec = buildAutoPrintSpec();
            const currentVal = (specInput.value || '').trim();

            if (forceReplace || currentVal === '' || currentVal === lastAutoPrintSpec) {
                specInput.value = nextAutoSpec;
            } else if (lastAutoPrintSpec && currentVal.startsWith(lastAutoPrintSpec)) {
                const extraNote = currentVal.slice(lastAutoPrintSpec.length);
                specInput.value = nextAutoSpec + extraNote;
            }
            lastAutoPrintSpec = nextAutoSpec;
        }

        function getCustSelectedStockBlockReason() {
            const prodSelect = document.getElementById('cust-prod-select');
            const finSelect = document.getElementById('cust-finishing-select');

            if (prodSelect && prodSelect.selectedIndex >= 0) {
                const prodOpt = prodSelect.options[prodSelect.selectedIndex];
                const rawQty = prodOpt.getAttribute('data-stok-jumlah');
                const stokNama = prodOpt.getAttribute('data-stok-nama') || 'bahan kertas';
                if (rawQty !== null && rawQty !== '' && parseInt(rawQty, 10) <= 0) {
                    return `Stok bahan utama "${stokNama}" sedang habis (0). Silakan pilih layanan cetak dengan kertas lain.`;
                }
            }

            if (finSelect && finSelect.selectedIndex >= 0) {
                const finOpt = finSelect.options[finSelect.selectedIndex];
                if (finOpt.getAttribute('data-is-habis') === '1') {
                    const depName = finOpt.getAttribute('data-depleted-name') || 'bahan finishing';
                    return `Stok bahan finishing "${depName}" sedang habis (0). Silakan pilih opsi jilid/finishing lain.`;
                }
            }

            return null;
        }

        function onCustPrintSelectionChange() {
            syncCustPrintSpecification(false);
            calculateCustPrice();
        }

        function openCustomerOrderModal() {
            document.getElementById('modalCustomerOrder').classList.remove('hidden');
            syncCustPrintSpecification(false);
            calculateCustPrice();
        }
        function closeCustomerOrderModal() {
            hideCustFileError();
            document.getElementById('modalCustomerOrder').classList.add('hidden');
        }

        function openLoyaltyModal() {
            document.getElementById('modalLoyalty').classList.remove('hidden');
        }
        function closeLoyaltyModal() {
            document.getElementById('modalLoyalty').classList.add('hidden');
        }

        let detectedPdfPages = null;
        let currentModalMaxStock = null;
        const allowedExtensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
        const maxCustFileSizeBytes = 20971520; // 20 MB (20 * 1024 * 1024 bytes)

        function getCustQtyInput() {
            return document.getElementById('cust-qty-input') || document.getElementById('cust-qty');
        }

        function adjustCustPages(delta) {
            const input = document.getElementById('cust-pages');
            if (!input) return;
            const current = parseInt(input.value || 1);
            const next = Math.max(1, current + delta);
            input.value = next;
            calculateCustPrice();
        }

        function adjustCustQty(delta) {
            const input = getCustQtyInput();
            if (!input) return;
            const current = parseInt(input.value || 1);
            const next = Math.max(1, current + delta);
            input.value = next;
            calculateCustPrice();
        }

        function validateCustQtyAgainstStock() {
            const qtyInput = getCustQtyInput();
            const errorEl = document.getElementById('cust-qty-error');
            const stockBanner = document.getElementById('cust-stock-unavailable-banner');
            const stockDesc = document.getElementById('cust-stock-unavailable-desc');
            const submitBtn = document.getElementById('cust-submit-btn');
            if (!qtyInput) return;

            const qty = parseInt(qtyInput.value || 1);
            const blockReason = getCustSelectedStockBlockReason();
            const exceedsQty = (currentModalMaxStock !== null && qty > currentModalMaxStock);

            if (blockReason) {
                if (stockDesc) stockDesc.textContent = blockReason;
                if (stockBanner) stockBanner.classList.remove('hidden');
            } else {
                if (stockBanner) stockBanner.classList.add('hidden');
            }

            if (exceedsQty) {
                if (errorEl) errorEl.classList.remove('hidden');
            } else {
                if (errorEl) errorEl.classList.add('hidden');
            }

            if (submitBtn) {
                const shouldDisable = Boolean(blockReason || exceedsQty);
                submitBtn.disabled = shouldDisable;
                submitBtn.classList.toggle('opacity-50', shouldDisable);
                submitBtn.classList.toggle('cursor-not-allowed', shouldDisable);
            }
        }

        function showCustFileError(title, message) {
            const banner = document.getElementById('cust-file-error-banner');
            const titleEl = document.getElementById('cust-file-error-title');
            const descEl = document.getElementById('cust-file-error-desc');
            const dropzone = document.getElementById('dropzone-cust-file');

            if (titleEl) titleEl.textContent = title;
            if (descEl) descEl.textContent = message;
            if (banner) banner.classList.remove('hidden');

            // Berikan feedback visual border merah pada dropzone selama beberapa detik
            if (dropzone) {
                dropzone.classList.add('border-rose-400', 'bg-rose-50/30');
                dropzone.classList.remove('border-blue-200', 'bg-blue-50/30');
            }
        }

        function hideCustFileError() {
            const banner = document.getElementById('cust-file-error-banner');
            const dropzone = document.getElementById('dropzone-cust-file');
            if (banner) banner.classList.add('hidden');
            if (dropzone) {
                dropzone.classList.remove('border-rose-400', 'bg-rose-50/30');
                dropzone.classList.add('border-blue-200', 'bg-blue-50/30');
            }
        }

        function resetCustFilePlaceholderState(input) {
            if (input) input.value = '';
            detectedPdfPages = null;
            const emptyState = document.getElementById('cust-file-empty-state');
            const selectedState = document.getElementById('cust-file-selected-state');
            const pagesInput = document.getElementById('cust-pages');
            const extBadgeEl = document.getElementById('cust-file-ext-badge');

            if (emptyState) emptyState.classList.remove('hidden');
            if (selectedState) selectedState.classList.add('hidden');
            if (extBadgeEl) extBadgeEl.textContent = 'PDF';
            if (pagesInput) pagesInput.value = 1;
            calculateCustPrice();
        }

        function removeCustSelectedFile() {
            const input = document.getElementById('cust-file-input');
            resetCustFilePlaceholderState(input);
            hideCustFileError();
        }

        function handleCustFileSelect(input) {
            const file = input && input.files && input.files[0];
            const pagesInput = document.getElementById('cust-pages');
            const emptyState = document.getElementById('cust-file-empty-state');
            const selectedState = document.getElementById('cust-file-selected-state');
            const fileNameEl = document.getElementById('cust-file-name');
            const fileInfoEl = document.getElementById('cust-file-info');
            const extBadgeEl = document.getElementById('cust-file-ext-badge');

            if (!file) {
                resetCustFilePlaceholderState(input);
                return;
            }

            const sizeFormatted = (file.size / 1024 / 1024 >= 1) 
                ? (file.size / 1024 / 1024).toFixed(1) + ' MB'
                : Math.max(1, Math.round(file.size / 1024)) + ' KB';

            // 1. Validasi Ukuran Berkas (Maksimal 20 MB / 20971520 bytes)
            if (file.size > maxCustFileSizeBytes) {
                showCustFileError(
                    'Ukuran Berkas Terlalu Besar',
                    `Berkas yang dipilih berukuran ${sizeFormatted}. Kapasitas maksimal dokumen cetak yang diizinkan adalah 20 MB.`
                );
                resetCustFilePlaceholderState(input);
                return;
            }

            // 2. Validasi Ekstensi File
            const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
            if (!allowedExtensions.includes(ext)) {
                showCustFileError(
                    'Format Berkas Tidak Didukung',
                    `Format .${ext} tidak dapat diproses untuk fotokopi/cetak. Silakan unggah dokumen PDF, Word (.doc/.docx), atau gambar (.jpg/.png).`
                );
                resetCustFilePlaceholderState(input);
                return;
            }

            hideCustFileError();

            if (emptyState) emptyState.classList.add('hidden');
            if (selectedState) selectedState.classList.remove('hidden');
            if (fileNameEl) fileNameEl.textContent = file.name;
            if (extBadgeEl) extBadgeEl.textContent = ext.toUpperCase();

            if (ext === 'pdf' || file.type === 'application/pdf') {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const text = e.target.result;
                    const matches = text.match(/\/Type\s*\/Page\b(?!s)/g);
                    const pages = matches && matches.length > 0 ? matches.length : 1;
                    detectedPdfPages = pages;

                    if (pagesInput) {
                        pagesInput.value = pages;
                    }
                    if (fileInfoEl) {
                        fileInfoEl.textContent = `✓ ${pages} Halaman PDF terdeteksi otomatis (${sizeFormatted})`;
                    }
                    calculateCustPrice();
                };
                reader.readAsBinaryString(file);
            } else {
                detectedPdfPages = 1;
                if (pagesInput && !pagesInput.value) {
                    pagesInput.value = 1;
                }
                if (fileInfoEl) {
                    fileInfoEl.textContent = `✓ Berkas terlampir (${sizeFormatted})`;
                }
                calculateCustPrice();
            }
        }

        function calculateCustPrice() {
            const select = document.getElementById('cust-prod-select');
            if (!select) return;
            const price = parseFloat(select.options[select.selectedIndex]?.getAttribute('data-price') || 300);
            const finSelect = document.getElementById('cust-finishing-select');
            const finOpt = finSelect ? finSelect.options[finSelect.selectedIndex] : null;
            const finishingFee = parseFloat(finOpt?.getAttribute('data-fee') || 0);
            const finishingShort = finOpt?.getAttribute('data-short-label') || 'Finishing';

            const pagesInput = document.getElementById('cust-pages');
            const qtyInput = getCustQtyInput();

            const pages = Math.max(1, parseInt(pagesInput?.value || detectedPdfPages || 1));
            const qty = Math.max(1, parseInt(qtyInput?.value || 1));
            const finishingSubtotal = finishingFee * qty;
            const total = (pages * price * qty) + finishingSubtotal;

            const formattedPrice = new Intl.NumberFormat('id-ID').format(price);
            const formattedTotal = new Intl.NumberFormat('id-ID').format(total);

            const displayEl = document.getElementById('cust-price-display');
            if (displayEl) {
                displayEl.textContent = 'Rp ' + formattedTotal;
            }

            const footerPriceEl = document.getElementById('cust-footer-price');
            if (footerPriceEl) {
                footerPriceEl.textContent = 'Rp ' + formattedTotal;
            }

            const breakdownPages = document.getElementById('cust-breakdown-pages');
            const breakdownPrice = document.getElementById('cust-breakdown-price');
            const breakdownQty = document.getElementById('cust-breakdown-qty');
            const totalLembarBadge = document.getElementById('cust-formula-total-lembar');
            const finRow = document.getElementById('cust-breakdown-finishing-row');
            const finLabelEl = document.getElementById('cust-breakdown-finishing-label');
            const finSubtotalEl = document.getElementById('cust-breakdown-finishing-subtotal');

            if (breakdownPages) breakdownPages.textContent = `${pages} Hal`;
            if (breakdownPrice) breakdownPrice.textContent = `Rp ${formattedPrice}`;
            if (breakdownQty) breakdownQty.textContent = `${qty} ${qty > 1 ? 'Rangkap' : 'Buku'}`;
            if (totalLembarBadge) totalLembarBadge.textContent = `Total ${pages * qty} Lembar Cetak`;

            if (finRow) {
                if (finishingFee > 0) {
                    const formattedFee = new Intl.NumberFormat('id-ID').format(finishingFee);
                    const formattedFinSub = new Intl.NumberFormat('id-ID').format(finishingSubtotal);
                    if (finLabelEl) finLabelEl.textContent = `+ ${finishingShort} (Rp ${formattedFee} × ${qty} rangkap)`;
                    if (finSubtotalEl) finSubtotalEl.textContent = `+Rp ${formattedFinSub}`;
                    finRow.classList.remove('hidden');
                } else {
                    finRow.classList.add('hidden');
                }
            }

            validateCustQtyAgainstStock();
        }

        function resetCustOrderModalState() {
            removeCustSelectedFile();
            const pagesInput = document.getElementById('cust-pages');
            if (pagesInput) pagesInput.value = 1;
            const qtyInput = getCustQtyInput();
            if (qtyInput) {
                qtyInput.value = 1;
                qtyInput.removeAttribute('max');
            }
            const finSelect = document.getElementById('cust-finishing-select');
            if (finSelect) finSelect.value = 'tanpa_jilid';
            currentModalMaxStock = null;
            lastAutoPrintSpec = '';
            const stockBadge = document.getElementById('cust-stock-badge');
            if (stockBadge) {
                stockBadge.textContent = '';
                stockBadge.classList.add('hidden');
            }
            detectedPdfPages = null;
            validateCustQtyAgainstStock();
        }

        function selectCustProductByName(targetName) {
            const select = document.getElementById('cust-prod-select');
            if (!select || !targetName) return false;

            const normalized = targetName.trim().toLowerCase();

            for (let i = 0; i < select.options.length; i++) {
                const dataName = (select.options[i].getAttribute('data-name') || '').trim().toLowerCase();
                if (dataName === normalized) {
                    select.selectedIndex = i;
                    return true;
                }
            }

            for (let i = 0; i < select.options.length; i++) {
                const dataName = (select.options[i].getAttribute('data-name') || '').trim().toLowerCase();
                const optText = (select.options[i].textContent || '').trim().toLowerCase();
                if ((dataName && dataName.includes(normalized)) || optText.includes(normalized)) {
                    select.selectedIndex = i;
                    return true;
                }
            }

            return false;
        }

        function openOrderForProduct(namaItem, hargaDasar) {
            resetCustOrderModalState();
            document.getElementById('orderModalTitle').textContent = 'Pesan Layanan: ' + namaItem;
            document.getElementById('orderModalJudul').value = 'Pesanan ' + namaItem;
            selectCustProductByName(namaItem);
            syncCustPrintSpecification(true);
            openCustomerOrderModal();
            calculateCustPrice();
        }

        function orderPromoDirect(namaPromo, hargaPromo, targetProductName = null) {
            resetCustOrderModalState();
            document.getElementById('orderModalTitle').textContent = 'Ambil Promo: ' + namaPromo;
            document.getElementById('orderModalJudul').value = namaPromo + ' (Flash Sale)';
            selectCustProductByName(targetProductName || namaPromo);
            syncCustPrintSpecification(true);
            const specInput = document.getElementById('orderModalSpesifikasi');
            if (specInput && specInput.value && !specInput.value.toLowerCase().includes('promo')) {
                specInput.value = specInput.value + ' • Promo Spesial';
            }
            openCustomerOrderModal();
            calculateCustPrice();
        }

        // ========================================================
        // SHOPPING CART (KERANJANG ATK) LOGIC
        // ========================================================
        const CART_STORAGE_KEY = 'matahari_atk_cart_v1';

        function getCart() {
            try {
                const stored = localStorage.getItem(CART_STORAGE_KEY);
                return stored ? JSON.parse(stored) : [];
            } catch (e) {
                console.error('Error loading cart:', e);
                return [];
            }
        }

        function saveCart(cart) {
            try {
                localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
                updateCartBadges(cart);
            } catch (e) {
                console.error('Error saving cart:', e);
            }
        }

        function updateCartBadges(cart = null) {
            if (!cart) cart = getCart();
            const totalQty = cart.reduce((sum, item) => sum + (parseInt(item.kuantitas) || 0), 0);
            const totalPrice = cart.reduce((sum, item) => sum + ((parseFloat(item.harga_satuan) || 0) * (parseInt(item.kuantitas) || 0)), 0);

            // Navbar badge
            const navBadge = document.getElementById('cartCountBadge');
            if (navBadge) {
                navBadge.textContent = totalQty;
                if (totalQty > 0) {
                    navBadge.classList.remove('hidden');
                    navBadge.classList.add('inline-flex');
                } else {
                    navBadge.classList.add('hidden');
                    navBadge.classList.remove('inline-flex');
                }
            }

            // Floating badge & total
            const floatBadge = document.getElementById('floatingCartBadge');
            const floatTotal = document.getElementById('floatingCartTotal');
            if (floatBadge) {
                floatBadge.textContent = totalQty;
                if (totalQty > 0) {
                    floatBadge.classList.remove('hidden');
                    floatBadge.classList.add('flex');
                } else {
                    floatBadge.classList.add('hidden');
                    floatBadge.classList.remove('flex');
                }
            }
            if (floatTotal) {
                floatTotal.textContent = 'Rp ' + Number(totalPrice).toLocaleString('id-ID');
                if (totalQty > 0) {
                    floatTotal.classList.remove('hidden');
                } else {
                    floatTotal.classList.add('hidden');
                }
            }

            // Modal Header Item Count
            const modalBadge = document.getElementById('cartModalItemCountBadge');
            if (modalBadge) {
                modalBadge.textContent = `${totalQty} Item`;
            }
        }

        function addToCart(stokId, namaItem, hargaSatuan, satuan, maxStok = 999, gambarUrl = '') {
            if (maxStok !== null && Number(maxStok) <= 0) {
                showCartToast('Maaf, stok item ' + namaItem + ' sedang kosong.', 'error');
                return false;
            }

            const cart = getCart();
            const existingIndex = cart.findIndex(item => Number(item.stok_id) === Number(stokId));

            if (existingIndex > -1) {
                const currentQty = parseInt(cart[existingIndex].kuantitas) || 1;
                const max = Number(cart[existingIndex].max_stok) || 999;
                if (currentQty >= max) {
                    showCartToast(`Jumlah ${namaItem} di keranjang sudah mencapai batas stok yang tersedia (${max} ${satuan}).`, 'error');
                    return false;
                }
                cart[existingIndex].kuantitas = currentQty + 1;
                cart[existingIndex].sub_total = cart[existingIndex].kuantitas * cart[existingIndex].harga_satuan;
            } else {
                cart.push({
                    stok_id: Number(stokId),
                    nama_item: namaItem,
                    harga_satuan: Number(hargaSatuan),
                    kuantitas: 1,
                    sub_total: Number(hargaSatuan),
                    satuan: satuan || 'Pcs',
                    max_stok: Number(maxStok) || 999,
                    gambar_url: gambarUrl || '/images/stok/default.svg'
                });
            }

            saveCart(cart);
            showCartToast(`"${namaItem}" ditambahkan ke keranjang!`);
            renderCartUI();
            return true;
        }

        function buyAtkNow(stokId, namaItem, hargaSatuan, satuan, maxStok = 999, gambarUrl = '') {
            addToCart(stokId, namaItem, hargaSatuan, satuan, maxStok, gambarUrl);
            openCartModal();
        }

        let pendingCartConfirmCallback = null;

        function openCartConfirmModal(title, message, confirmLabel, onConfirm) {
            const modal = document.getElementById('modalCartConfirm');
            const titleEl = document.getElementById('cartConfirmTitle');
            const msgEl = document.getElementById('cartConfirmMessage');
            const btnEl = document.getElementById('btnConfirmCartAction');

            if (titleEl) titleEl.textContent = title;
            if (msgEl) msgEl.textContent = message;
            if (btnEl) btnEl.textContent = confirmLabel || 'Ya, Lanjutkan';
            pendingCartConfirmCallback = onConfirm;

            if (modal) modal.classList.remove('hidden');
        }

        function closeCartConfirmModal() {
            pendingCartConfirmCallback = null;
            const modal = document.getElementById('modalCartConfirm');
            if (modal) modal.classList.add('hidden');
        }

        function executeCartConfirmAction() {
            const cb = pendingCartConfirmCallback;
            closeCartConfirmModal();
            if (typeof cb === 'function') {
                cb();
            }
        }

        function updateCartItemQty(stokId, delta) {
            const cart = getCart();
            const index = cart.findIndex(item => Number(item.stok_id) === Number(stokId));
            if (index === -1) return;

            const current = parseInt(cart[index].kuantitas) || 1;
            const next = current + delta;
            const max = Number(cart[index].max_stok) || 999;

            if (next <= 0) {
                const targetName = cart[index].nama_item;
                openCartConfirmModal(
                    'Hapus Item Keranjang?',
                    `Hapus "${targetName}" dari keranjang belanja ATK Anda?`,
                    'Ya, Hapus Item',
                    function() {
                        removeCartItem(stokId);
                    }
                );
                return;
            } else if (next > max) {
                showCartToast(`Maksimal pesanan untuk item ini adalah ${max} ${cart[index].satuan || 'Pcs'} sesuai stok toko.`, 'error');
                return;
            } else {
                cart[index].kuantitas = next;
                cart[index].sub_total = next * cart[index].harga_satuan;
            }

            saveCart(cart);
            renderCartUI();
        }

        function removeCartItem(stokId) {
            const cart = getCart();
            const index = cart.findIndex(item => Number(item.stok_id) === Number(stokId));
            if (index > -1) {
                cart.splice(index, 1);
                saveCart(cart);
                renderCartUI();
                showCartToast('Item dihapus dari keranjang.', 'info');
            }
        }

        function clearCart() {
            saveCart([]);
            renderCartUI();
        }

        function clearCartConfirm() {
            openCartConfirmModal(
                'Kosongkan Keranjang ATK?',
                'Apakah Anda yakin ingin menghapus seluruh item di dalam keranjang belanja ATK?',
                'Ya, Kosongkan',
                function() {
                    clearCart();
                    showCartToast('Keranjang telah dikosongkan.', 'info');
                }
            );
        }

        function openCartModal() {
            renderCartUI();
            const modal = document.getElementById('modalCart');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }
        }

        function closeCartModal() {
            const modal = document.getElementById('modalCart');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function renderCartUI() {
            const cart = getCart();
            const emptyEl = document.getElementById('cartEmptyState');
            const listEl = document.getElementById('cartItemsList');
            const summaryEl = document.getElementById('cartSummaryCard');

            updateCartBadges(cart);

            if (!emptyEl || !listEl || !summaryEl) return;

            if (cart.length === 0) {
                emptyEl.classList.remove('hidden');
                listEl.classList.add('hidden');
                summaryEl.classList.add('hidden');
                listEl.innerHTML = '';
                return;
            }

            emptyEl.classList.add('hidden');
            listEl.classList.remove('hidden');
            summaryEl.classList.remove('hidden');

            let totalQty = 0;
            let totalPrice = 0;

            let html = '';
            cart.forEach(item => {
                const subTotal = (item.harga_satuan || 0) * (item.kuantitas || 1);
                totalQty += parseInt(item.kuantitas || 1);
                totalPrice += subTotal;

                html += `
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3 p-3 rounded-2xl bg-slate-50 hover:bg-slate-100/70 border border-slate-200/80 transition">
                        <div class="flex items-center gap-3 min-w-0 flex-1">
                            <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 p-1 flex items-center justify-center shrink-0 overflow-hidden">
                                <img src="${item.gambar_url || '/images/stok/default.svg'}" alt="${item.nama_item}" class="w-full h-full object-contain">
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="font-extrabold text-slate-900 text-xs truncate" title="${item.nama_item}">${item.nama_item}</h4>
                                <div class="flex items-center flex-wrap gap-x-2 gap-y-0.5 mt-0.5 text-[11px]">
                                    <span class="font-mono text-blue-600 font-bold">Rp ${Number(item.harga_satuan).toLocaleString('id-ID')}</span>
                                    <span class="text-slate-400">/ ${item.satuan || 'Pcs'}</span>
                                    <span class="text-[9px] text-slate-400 font-medium">(Sisa: ${item.max_stok || 'Aman'})</span>
                                </div>
                            </div>
                        </div>

                        <!-- Stepper & Subtotal -->
                        <div class="flex items-center justify-between sm:justify-end gap-2 sm:gap-3 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-200/70">
                            <div class="flex items-center border border-slate-200 bg-white rounded-xl shadow-2xs overflow-hidden">
                                <button type="button" onclick="updateCartItemQty(${item.stok_id}, -1)" class="w-8 h-8 flex items-center justify-center text-slate-600 hover:bg-slate-100 active:bg-slate-200 font-black text-xs transition">
                                    -
                                </button>
                                <span class="w-8 text-center text-xs font-mono font-bold text-slate-900">${item.kuantitas}</span>
                                <button type="button" onclick="updateCartItemQty(${item.stok_id}, 1)" class="w-8 h-8 flex items-center justify-center text-slate-600 hover:bg-slate-100 active:bg-slate-200 font-black text-xs transition">
                                    +
                                </button>
                            </div>

                            <div class="text-right min-w-[72px] sm:w-20">
                                <span class="font-mono font-black text-xs text-slate-900 block truncate">Rp ${Number(subTotal).toLocaleString('id-ID')}</span>
                            </div>

                            <button type="button" onclick="removeCartItem(${item.stok_id})" title="Hapus dari keranjang" class="min-w-[36px] min-h-[36px] p-2 flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </div>
                    </div>
                `;
            });

            listEl.innerHTML = html;

            // Update Summary Numbers
            const summaryQty = document.getElementById('cartSummaryTotalQty');
            const summaryPrice = document.getElementById('cartSummaryTotalPrice');
            const summaryPoints = document.getElementById('cartSummaryBonusPoints');
            const jsonInput = document.getElementById('cartDataJsonInput');
            const totalInput = document.getElementById('cartTotalHargaInput');

            if (summaryQty) summaryQty.textContent = `${totalQty} pcs (${cart.length} item)`;
            if (summaryPrice) summaryPrice.textContent = 'Rp ' + Number(totalPrice).toLocaleString('id-ID');
            
            // Loyalty points estimate: 1 base point + 1 point per 10k
            const estPoints = 1 + Math.max(0, Math.floor((totalPrice - 1) / 10000));
            if (summaryPoints) summaryPoints.textContent = `+${estPoints} Poin ⭐`;

            if (jsonInput) jsonInput.value = JSON.stringify(cart);
            if (totalInput) totalInput.value = totalPrice;
        }

        function updatePaymentCardStyles(radio) {
            document.querySelectorAll('#cartPaymentMethodsGroup .payment-method-card').forEach(card => {
                card.classList.remove('border-2', 'border-blue-600', 'bg-blue-50/50');
                card.classList.add('border', 'border-slate-200', 'bg-white');
                const title = card.querySelector('span:first-of-type');
                if (title) {
                    title.classList.remove('text-blue-700');
                    title.classList.add('text-slate-700');
                }
            });

            const parentCard = radio.closest('.payment-method-card');
            if (parentCard) {
                parentCard.classList.add('border-2', 'border-blue-600', 'bg-blue-50/50');
                parentCard.classList.remove('border-slate-200', 'bg-white');
                const title = parentCard.querySelector('span:first-of-type');
                if (title) {
                    title.classList.add('text-blue-700');
                    title.classList.remove('text-slate-700');
                }
            }
        }

        let toastTimeout = null;
        function showCartToast(msg, type = 'success') {
            const toast = document.getElementById('cartToast');
            const toastBox = document.getElementById('cartToastBox');
            const toastDot = document.getElementById('cartToastDot');
            const toastMsg = document.getElementById('cartToastMsg');
            const actionBtn = document.getElementById('cartToastActionBtn');
            if (!toast) return;

            if (toastMsg) toastMsg.textContent = msg;

            if (toastBox) {
                toastBox.classList.remove('bg-slate-900/95', 'border-slate-700', 'bg-rose-700/95', 'border-rose-500');
                if (type === 'error') {
                    toastBox.classList.add('bg-rose-700/95', 'border-rose-500');
                } else {
                    toastBox.classList.add('bg-slate-900/95', 'border-slate-700');
                }
            }

            if (toastDot) {
                toastDot.classList.remove('bg-emerald-400', 'bg-amber-300', 'bg-blue-400');
                toastDot.classList.add(type === 'error' ? 'bg-amber-300' : (type === 'info' ? 'bg-blue-400' : 'bg-emerald-400'));
            }

            if (actionBtn) {
                if (type === 'success') {
                    actionBtn.classList.remove('hidden');
                } else {
                    actionBtn.classList.add('hidden');
                }
            }

            toast.classList.remove('opacity-0', 'pointer-events-none', '-translate-y-4');
            toast.classList.add('opacity-100', 'translate-y-0');

            if (toastTimeout) clearTimeout(toastTimeout);
            toastTimeout = setTimeout(() => {
                toast.classList.remove('opacity-100', 'translate-y-0');
                toast.classList.add('opacity-0', 'pointer-events-none', '-translate-y-4');
            }, 3500);
        }

        function handleCartCheckout(e) {
            e.preventDefault();
            const cart = getCart();
            if (cart.length === 0) {
                showCartToast('Keranjang belanja Anda masih kosong.', 'error');
                return;
            }

            const btn = document.getElementById('btnSubmitCart');
            const btnText = document.getElementById('btnSubmitCartText');
            const btnSpinner = document.getElementById('btnSubmitCartSpinner');

            if (btn) {
                btn.disabled = true;
                if (btnText) btnText.textContent = 'Memproses Pesanan ATK...';
                if (btnSpinner) btnSpinner.classList.remove('hidden');
            }

            const form = document.getElementById('cartCheckoutForm');
            const formData = new FormData(form);

            fetch('{{ route("customer.cart.checkout") }}', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                body: formData
            })
            .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, data })))
            .then(result => {
                if (result.ok && result.data.status === 'success') {
                    // Clear cart
                    clearCart();
                    closeCartModal();
                    
                    if (btn) {
                        btn.disabled = false;
                        if (btnText) btnText.textContent = 'Pesan & Checkout ATK Sekarang';
                        if (btnSpinner) btnSpinner.classList.add('hidden');
                    }

                    // Tampilkan Notifikasi Pop-up Pesanan Berhasil
                    showOrderSuccessModal(result.data);
                } else {
                    showCartToast(result.data.message || 'Terjadi kesalahan saat membuat pesanan ATK. Silakan periksa kembali keranjang Anda.', 'error');
                    if (btn) {
                        btn.disabled = false;
                        if (btnText) btnText.textContent = 'Pesan & Checkout ATK Sekarang';
                        if (btnSpinner) btnSpinner.classList.add('hidden');
                    }
                }
            })
            .catch(err => {
                console.error('Checkout error:', err);
                showCartToast('Mengarahkan pemrosesan checkout pesanan...', 'info');
                form.action = '{{ route("customer.cart.checkout") }}';
                form.method = 'POST';
                form.submit();
            });
        }

        function showOrderSuccessModal(data) {
            const modal = document.getElementById('modalOrderSuccess');
            const notaEl = document.getElementById('successModalNota');
            const tiketEl = document.getElementById('successModalTiket');
            const metodeEl = document.getElementById('successModalMetode');
            const msgEl = document.getElementById('successModalMessage');

            if (notaEl && data.nomor_nota) notaEl.textContent = data.nomor_nota;
            if (tiketEl && data.kode_antrean) tiketEl.textContent = 'Tiket ' + data.kode_antrean;
            if (metodeEl && data.metode_pembayaran) {
                const met = String(data.metode_pembayaran).toLowerCase();
                metodeEl.textContent = met === 'tunai' ? 'Bayar Tunai di Kasir' : met.toUpperCase();
            }
            if (msgEl && data.message) msgEl.textContent = data.message;

            if (modal) {
                modal.classList.remove('hidden');
                document.body.classList.add('overflow-hidden');
            }

            // Refresh live tracking in background so "Pesanan Saya" immediately shows the new order
            if (typeof refreshCustomerOrders === 'function') {
                refreshCustomerOrders();
            }
        }

        function closeOrderSuccessModal() {
            const modal = document.getElementById('modalOrderSuccess');
            if (modal) {
                modal.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            }
        }

        function goToMyOrdersFromSuccessModal() {
            closeOrderSuccessModal();
            window.location.hash = '#pesanan-saya';
            const ordersSection = document.getElementById('pesanan-saya');
            if (ordersSection) {
                ordersSection.scrollIntoView({ behavior: 'smooth' });
            }
            if (typeof refreshCustomerOrders === 'function') {
                refreshCustomerOrders();
            }
        }

        function orderAtkItem(namaItem, harga, satuan, maxStok = null) {
            @php
                $stokJson = $stokItems->map(fn($s) => [
                    'stok_id' => $s->stok_id,
                    'nama_bahan' => $s->nama_bahan,
                    'harga' => $s->estimasi_harga,
                    'satuan' => $s->satuan,
                    'max_stok' => $s->jumlah_stok,
                    'gambar_url' => $s->gambar_url
                ]);
            @endphp
            const catalog = @json($stokJson);
            const found = catalog.find(c => (c.nama_bahan || '').toLowerCase() === (namaItem || '').toLowerCase());
            if (found) {
                buyAtkNow(found.stok_id, found.nama_bahan, found.harga, found.satuan, found.max_stok, found.gambar_url);
            } else {
                addToCart(Date.now(), namaItem, harga, satuan, maxStok || 999);
                openCartModal();
            }
        }

        // ========================================================
        // LIVE SEARCH FOR JASA CETAK & ATK CATALOG
        // ========================================================
        let catalogSearchTimeout = null;

        function debouncedCatalogSearch(rawQuery) {
            if (catalogSearchTimeout) clearTimeout(catalogSearchTimeout);
            catalogSearchTimeout = setTimeout(() => {
                performCatalogSearch(rawQuery);
            }, 120);
        }

        function performCatalogSearch(rawQuery) {
            const query = (rawQuery || '').trim().toLowerCase();
            const clearBtn = document.getElementById('clearSearchBtn');
            const emptyState = document.getElementById('searchEmptyState');
            const emptyText = document.getElementById('searchEmptyText');

            if (clearBtn) {
                if (query.length > 0) {
                    clearBtn.classList.remove('hidden');
                } else {
                    clearBtn.classList.add('hidden');
                }
            }

            const printCards = document.querySelectorAll('#katalog-print .print-item-card');
            const atkCards = document.querySelectorAll('#katalog-atk .atk-item-card');

            if (query.length === 0) {
                printCards.forEach(card => card.classList.remove('hidden'));
                atkCards.forEach((card, idx) => {
                    if (!isAllAtkExpanded && idx >= 6) {
                        card.classList.add('hidden');
                    } else {
                        card.classList.remove('hidden');
                    }
                });
                if (emptyState) emptyState.classList.add('hidden');
                return;
            }

            // Expand all ATK items automatically when searching so nothing is hidden behind toggle
            if (!isAllAtkExpanded) {
                toggleAllAtkItems();
            }

            let matchCount = 0;

            printCards.forEach(card => {
                const text = (card.textContent || '').toLowerCase();
                if (text.includes(query)) {
                    card.classList.remove('hidden');
                    matchCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            atkCards.forEach(card => {
                const text = (card.textContent || '').toLowerCase();
                if (text.includes(query)) {
                    card.classList.remove('hidden');
                    matchCount++;
                } else {
                    card.classList.add('hidden');
                }
            });

            if (matchCount === 0) {
                if (emptyText) {
                    emptyText.textContent = `Produk atau layanan '${rawQuery.trim()}' tidak ditemukan. Silakan periksa ejaan atau hubungi kasir.`;
                }
                if (emptyState) emptyState.classList.remove('hidden');
            } else {
                if (emptyState) emptyState.classList.add('hidden');
            }
        }

        function resetCatalogSearch() {
            const input = document.getElementById('catalogSearchInput');
            if (input) {
                input.value = '';
            }
            performCatalogSearch('');
        }

        function filterAtkByCategory(category) {
            // Update button styles
            const buttons = document.querySelectorAll('.atk-filter-btn');
            buttons.forEach(btn => {
                if (btn.getAttribute('data-cat') === category) {
                    btn.classList.add('bg-blue-600', 'text-white', 'shadow-2xs');
                    btn.classList.remove('bg-slate-100', 'text-slate-700');
                } else {
                    btn.classList.remove('bg-blue-600', 'text-white', 'shadow-2xs');
                    btn.classList.add('bg-slate-100', 'text-slate-700');
                }
            });

            // Filter cards
            const cards = document.querySelectorAll('.atk-item-card');
            cards.forEach(card => {
                const cardCat = card.getAttribute('data-category');
                if (category === 'Semua' || cardCat === category) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        }

        let isAllAtkExpanded = false;
        function toggleAllAtkItems() {
            const extraItems = document.querySelectorAll('.extra-atk-item');
            const txt = document.getElementById('txtToggleAtk');
            const icon = document.getElementById('iconToggleAtk');

            isAllAtkExpanded = !isAllAtkExpanded;
            if (isAllAtkExpanded) {
                extraItems.forEach(el => el.classList.remove('hidden'));
                txt.textContent = 'Tampilkan Lebih Sedikit';
                icon.textContent = '↑';
            } else {
                extraItems.forEach(el => el.classList.add('hidden'));
                txt.textContent = 'Lihat Semua Katalog ATK ({{ $stokItems->count() }} Produk Siap Kirim)';
                icon.textContent = '→';
            }
        }

        // Live Countdown Timer for Flash Sale
        let totalSeconds = 12 * 3600 + 45 * 60 + 32;
        setInterval(() => {
            if (totalSeconds > 0) totalSeconds--;
            const h = Math.floor(totalSeconds / 3600);
            const m = Math.floor((totalSeconds % 3600) / 60);
            const s = totalSeconds % 60;
            document.getElementById('cd-hours').textContent = String(h).padStart(2, '0');
            document.getElementById('cd-minutes').textContent = String(m).padStart(2, '0');
            document.getElementById('cd-seconds').textContent = String(s).padStart(2, '0');
        }, 1000);

        // ========================================================
        // DYNAMIC ACTIVE NAVBAR HIGHLIGHT & SCROLLSPY
        // ========================================================
        const trackedNavItems = document.querySelectorAll('#customerNav .nav-item, #customerMobileNav .nav-item');
        const trackedSectionIds = ['home', 'promo-section', 'katalog-print', 'katalog-atk', 'pesanan-saya'];

        function setActiveCustomerNav(targetId) {
            if (!targetId) return;
            trackedNavItems.forEach(item => {
                const itemTarget = item.getAttribute('data-target');
                if (itemTarget === targetId) {
                    item.classList.add('text-blue-600', 'bg-blue-50', 'font-extrabold');
                    item.classList.remove('text-slate-600', 'font-bold');
                } else {
                    item.classList.remove('text-blue-600', 'bg-blue-50', 'font-extrabold');
                    item.classList.add('text-slate-600', 'font-bold');
                }
            });
        }

        // On Click Navbar Item
        trackedNavItems.forEach(link => {
            link.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                if (targetId) {
                    setActiveCustomerNav(targetId);
                }
            });
        });

        // Scrollspy to automatically switch active highlight while scrolling
        function syncNavOnScroll() {
            const scrollY = window.scrollY;
            const windowHeight = window.innerHeight;
            const docHeight = document.documentElement.scrollHeight;

            // When scrolled near bottom, activate last section
            if (scrollY + windowHeight >= docHeight - 80) {
                setActiveCustomerNav('pesanan-saya');
                return;
            }

            // Check sections from bottom to top
            for (let i = trackedSectionIds.length - 1; i >= 0; i--) {
                const secId = trackedSectionIds[i];
                const sec = document.getElementById(secId);
                if (sec) {
                    const rect = sec.getBoundingClientRect();
                    // When section top is scrolled past header threshold (150px)
                    if (rect.top <= 150) {
                        setActiveCustomerNav(secId);
                        return;
                    }
                }
            }

            setActiveCustomerNav('home');
        }

        let navScrollThrottle;
        window.addEventListener('scroll', function() {
            if (!navScrollThrottle) {
                navScrollThrottle = setTimeout(function() {
                    syncNavOnScroll();
                    navScrollThrottle = null;
                }, 40);
            }
        }, { passive: true });

        // Set active on load or initial hash
        window.addEventListener('DOMContentLoaded', function() {
            const hash = window.location.hash.replace('#', '');
            if (hash && trackedSectionIds.includes(hash)) {
                setActiveCustomerNav(hash);
            } else {
                syncNavOnScroll();
            }

            // Initialize ATK shopping cart badge and persistent state
            updateCartBadges();

            // Setup modern drag and drop for modal file upload
            const dropzone = document.getElementById('dropzone-cust-file');
            const fileInput = document.getElementById('cust-file-input');
            if (dropzone && fileInput) {
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropzone.addEventListener(eventName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.add('border-blue-500', 'bg-blue-100/60');
                    }, false);
                });
                ['dragleave', 'drop'].forEach(eventName => {
                    dropzone.addEventListener(eventName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.remove('border-blue-500', 'bg-blue-100/60');
                    }, false);
                });
                dropzone.addEventListener('drop', function(e) {
                    const dt = e.dataTransfer;
                    const files = dt && dt.files;
                    if (files && files.length > 0) {
                        const droppedFile = files[0];
                        const sizeFormatted = (droppedFile.size / 1024 / 1024 >= 1)
                            ? (droppedFile.size / 1024 / 1024).toFixed(1) + ' MB'
                            : Math.max(1, Math.round(droppedFile.size / 1024)) + ' KB';

                        if (droppedFile.size > maxCustFileSizeBytes) {
                            showCustFileError(
                                'Ukuran Berkas Terlalu Besar',
                                `Berkas yang dipilih berukuran ${sizeFormatted}. Kapasitas maksimal dokumen cetak yang diizinkan adalah 20 MB.`
                            );
                            resetCustFilePlaceholderState(fileInput);
                            return;
                        }
                        const ext = droppedFile.name.includes('.') ? droppedFile.name.split('.').pop().toLowerCase() : '';
                        if (!allowedExtensions.includes(ext)) {
                            showCustFileError(
                                'Format Berkas Tidak Didukung',
                                `Format .${ext} tidak dapat diproses untuk fotokopi/cetak. Silakan unggah dokumen PDF, Word (.doc/.docx), atau gambar (.jpg/.png).`
                            );
                            resetCustFilePlaceholderState(fileInput);
                            return;
                        }
                        fileInput.files = files;
                        handleCustFileSelect(fileInput);
                    }
                }, false);
            }

            // Validasi berkas & stok saat form #custOrderForm disubmit
            const custOrderForm = document.getElementById('custOrderForm');
            if (custOrderForm) {
                custOrderForm.addEventListener('submit', function(e) {
                    const blockReason = getCustSelectedStockBlockReason();
                    if (blockReason) {
                        e.preventDefault();
                        const stockBanner = document.getElementById('cust-stock-unavailable-banner');
                        const stockDesc = document.getElementById('cust-stock-unavailable-desc');
                        if (stockDesc) stockDesc.textContent = blockReason;
                        if (stockBanner) {
                            stockBanner.classList.remove('hidden');
                            stockBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        return false;
                    }

                    const input = document.getElementById('cust-file-input');
                    if (!input || !input.files || input.files.length === 0) {
                        e.preventDefault();
                        showCustFileError(
                            'Berkas Dokumen Wajib Diunggah',
                            'Silakan unggah file dokumen cetak Anda (PDF, DOC, DOCX, JPG, atau PNG maks. 20 MB) sebelum mengirim pesanan. Untuk pembelian ATK tanpa berkas, gunakan menu Katalog ATK.'
                        );
                        const errBanner = document.getElementById('cust-file-error-banner');
                        if (errBanner) {
                            errBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        return false;
                    }

                    const file = input.files[0];
                    if (file) {
                        const sizeFormatted = (file.size / 1024 / 1024 >= 1)
                            ? (file.size / 1024 / 1024).toFixed(1) + ' MB'
                            : Math.max(1, Math.round(file.size / 1024)) + ' KB';

                        if (file.size > maxCustFileSizeBytes) {
                            e.preventDefault();
                            showCustFileError(
                                'Ukuran Berkas Terlalu Besar',
                                `Berkas yang dipilih berukuran ${sizeFormatted}. Kapasitas maksimal dokumen cetak yang diizinkan adalah 20 MB.`
                            );
                            resetCustFilePlaceholderState(input);
                            const errBanner = document.getElementById('cust-file-error-banner');
                            if (errBanner) {
                                errBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                            return false;
                        }
                        const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
                        if (!allowedExtensions.includes(ext)) {
                            e.preventDefault();
                            showCustFileError(
                                'Format Berkas Tidak Didukung',
                                `Format .${ext} tidak dapat diproses untuk fotokopi/cetak. Silakan unggah dokumen PDF, Word (.doc/.docx), atau gambar (.jpg/.png).`
                            );
                            resetCustFilePlaceholderState(input);
                            const errBanner = document.getElementById('cust-file-error-banner');
                            if (errBanner) {
                                errBanner.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                            return false;
                        }
                    }
                });
            }
        });

        window.addEventListener('hashchange', function() {
            const hash = window.location.hash.replace('#', '');
            if (hash && trackedSectionIds.includes(hash)) {
                setActiveCustomerNav(hash);
            }
        });

        // ========================================================
        // LIVE TRACKING REFRESH & AUTO-POLLING
        // ========================================================
        let isShowingAllCustomerOrders = false;

        function applyCustomerExtraOrdersState() {
            const extraCards = document.querySelectorAll('#pesanan-saya-container .extra-order-card');
            const btn = document.getElementById('toggleAllOrdersBtn');
            const label = document.getElementById('toggleAllOrdersLabel');
            if (!extraCards.length || !btn) return;

            extraCards.forEach(card => {
                card.classList.toggle('hidden', !isShowingAllCustomerOrders);
            });

            const totalOrders = btn.getAttribute('data-total-orders') || String(6 + extraCards.length);
            if (label) {
                label.textContent = isShowingAllCustomerOrders
                    ? 'Tampilkan Lebih Sedikit'
                    : `Lihat Semua Pesanan (${totalOrders})`;
            }
        }

        function toggleCustomerExtraOrders() {
            isShowingAllCustomerOrders = !isShowingAllCustomerOrders;
            applyCustomerExtraOrdersState();
        }

        function refreshCustomerOrders(btn) {
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('animate-spin');

            fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newContent = doc.getElementById('pesanan-saya-container');
                const currentContent = document.getElementById('pesanan-saya-container');
                if (newContent && currentContent) {
                    currentContent.innerHTML = newContent.innerHTML;
                    applyCustomerExtraOrdersState();
                }

                const newNavbarPoints = doc.getElementById('navbarLoyaltyPoints');
                const currentNavbarPoints = document.getElementById('navbarLoyaltyPoints');
                if (newNavbarPoints && currentNavbarPoints) {
                    currentNavbarPoints.innerHTML = newNavbarPoints.innerHTML;
                }

                const newLoyaltyModalContent = doc.getElementById('modalLoyaltyContent');
                const currentLoyaltyModalContent = document.getElementById('modalLoyaltyContent');
                if (newLoyaltyModalContent && currentLoyaltyModalContent) {
                    currentLoyaltyModalContent.innerHTML = newLoyaltyModalContent.innerHTML;
                }
            })
            .catch(err => {
                console.warn('Gagal sinkronisasi antrean:', err);
            })
            .finally(() => {
                if (icon) {
                    setTimeout(() => icon.classList.remove('animate-spin'), 400);
                }
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeCartConfirmModal();
                closeLoyaltyModal();
            }
        });

        // Auto polling every 15 seconds so customer sees status updates in real time
        setInterval(() => {
            refreshCustomerOrders();
        }, 15000);
    </script>
</body>
</html>
