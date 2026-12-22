<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Rental PS Mpok — Rental & Booking PS3 Tanpa Antre')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased flex flex-col">
    <!-- Public Navbar (Tanpa Login/Register Pelanggan) -->
    <header class="sticky top-0 z-30 w-full bg-white/95 backdrop-blur border-b border-[#CBD5E1]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <div class="w-9 h-9 rounded-xl bg-[#2563EB] text-white flex items-center justify-center shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12v2.5M7.25 13.25h2.5M15.5 12.75h.01M17 14.25h.01" />
                    </svg>
                </div>
                <span class="text-sm sm:text-base font-bold tracking-wide text-[#0F172A]">RENTAL PS MPOK</span>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-600" aria-label="Navigasi Publik">
                <a href="{{ route('home') }}#ketersediaan-unit" class="hover:text-[#2563EB] transition-colors">Ketersediaan Unit</a>
                <a href="{{ route('home') }}#cara-booking" class="hover:text-[#2563EB] transition-colors">Cara Booking</a>
                <a href="{{ route('home') }}#lokasi" class="hover:text-[#2563EB] transition-colors">Lokasi</a>
            </nav>

            <a
                href="{{ route('reservasi.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors shrink-0"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="sm:hidden">Booking</span>
                <span class="hidden sm:inline">Booking Sekarang</span>
            </a>
        </div>
    </header>

    <!-- Page Content -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-[#CBD5E1] mt-12">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <p class="text-sm font-bold tracking-wide text-[#0F172A]">RENTAL PS MPOK</p>
                <p class="text-xs text-slate-500">
                    Rental &amp; Booking PS3 Real-Time Tanpa Antre &bull; Buka Setiap Hari 09.00 &ndash; 17.00 WIB
                </p>
                <p class="text-xs text-slate-400">
                    <a href="{{ route('login') }}" class="hover:text-[#2563EB] underline underline-offset-2">Portal Petugas</a>
                </p>
            </div>

            <a
                href="https://wa.me/6281234567890?text=Halo%20Rental%20PS%20Mpok%2C%20saya%20ingin%20bertanya%20mengenai%20ketersediaan%20unit."
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs sm:text-sm font-semibold text-white shadow-xs transition-colors"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                </svg>
                <span>Chat WhatsApp</span>
            </a>
        </div>
    </footer>
</body>
</html>
