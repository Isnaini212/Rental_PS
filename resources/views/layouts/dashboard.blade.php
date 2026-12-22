@php
    $user = auth()->user();
    $role = $user->role;

    $menuItems = [
        [
            'label' => 'Entry Durasi & Sisa Waktu',
            'short' => 'Durasi',
            'route' => 'dashboard.durasi',
            'active' => request()->routeIs('dashboard.durasi'),
            'roles' => ['staff', 'admin'],
            'icon' => 'clock',
        ],
        [
            'label' => 'Entry Check-in Reservasi',
            'short' => 'Check-in',
            'route' => 'dashboard.check-in',
            'active' => request()->routeIs('dashboard.check-in', 'dashboard.verifikasi-pembayaran', 'dashboard.nota'),
            'roles' => ['staff', 'admin'],
            'icon' => 'check-badge',
        ],
        [
            'label' => 'Cetak Laporan Booking',
            'short' => 'Lap. Booking',
            'route' => 'dashboard.laporan-booking',
            'active' => request()->routeIs('dashboard.laporan-booking'),
            'roles' => ['staff', 'admin', 'owner'],
            'icon' => 'calendar',
        ],
        [
            'label' => 'Cetak Laporan Transaksi',
            'short' => 'Lap. Transaksi',
            'route' => 'dashboard.laporan-transaksi',
            'active' => request()->routeIs('dashboard.laporan-transaksi'),
            'roles' => ['admin', 'owner'],
            'icon' => 'document-chart',
        ],
    ];

    $visibleMenus = collect($menuItems)->filter(fn ($item) => in_array($role, $item['roles'], true));

    $roleBadge = match ($role) {
        'admin' => 'bg-blue-50 text-[#2563EB] border-blue-200',
        'owner' => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Internal') — Rental PS Mpok</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased">
    <div class="min-h-screen flex">
        <!-- Sidebar Desktop -->
        <aside class="hidden lg:flex lg:w-72 lg:flex-col lg:fixed lg:inset-y-0 bg-white border-r border-[#CBD5E1]">
            <!-- Brand -->
            <div class="h-16 px-6 flex items-center gap-3 border-b border-[#CBD5E1]">
                <div class="w-9 h-9 rounded-xl bg-[#2563EB] text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12v2.5M7.25 13.25h2.5M15.5 12.75h.01M17 14.25h.01" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold tracking-wide text-[#0F172A]">RENTAL PS MPOK</p>
                    <p class="text-[11px] text-slate-500">Sistem Manajemen Internal</p>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto" aria-label="Menu Utama">
                <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-2">Menu Operasional</p>
                @foreach ($visibleMenus as $item)
                    <a
                        href="{{ route($item['route']) }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors {{ $item['active'] ? 'bg-[#2563EB] text-white shadow-xs' : 'text-[#0F172A] hover:bg-slate-100' }}"
                    >
                        @if ($item['icon'] === 'clock')
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @elseif ($item['icon'] === 'check-badge')
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        @elseif ($item['icon'] === 'calendar')
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                        @else
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                            </svg>
                        @endif
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach
            </nav>

            <!-- Store Info -->
            <div class="p-4 m-4 rounded-xl bg-[#F8FAFC] border border-[#CBD5E1] text-xs text-slate-600 space-y-1">
                <p class="font-semibold text-[#0F172A]">Jam Operasional</p>
                <p>09.00 &ndash; 17.00 WIB</p>
                <p class="pt-1 text-[11px] text-slate-500">Jl. Raya Swadana No.147, Duri Kosambi, Jakarta Barat</p>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 lg:pl-72 flex flex-col min-w-0">
            <!-- Header -->
            <header class="sticky top-0 z-20 h-16 bg-white border-b border-[#CBD5E1] px-4 sm:px-6 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="lg:hidden w-8 h-8 rounded-lg bg-[#2563EB] text-white flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                        </svg>
                    </div>
                    <!-- Real-time WIB Clock -->
                    <div
                        x-data="{
                            time: '',
                            date: '',
                            updateClock() {
                                const now = new Date();
                                this.time = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: 'Asia/Jakarta',
                                    hour: '2-digit',
                                    minute: '2-digit',
                                    second: '2-digit',
                                    hour12: false
                                }).format(now).replaceAll('.', ':') + ' WIB';
                                this.date = new Intl.DateTimeFormat('id-ID', {
                                    timeZone: 'Asia/Jakarta',
                                    weekday: 'long',
                                    day: 'numeric',
                                    month: 'short',
                                    year: 'numeric'
                                }).format(now);
                            }
                        }"
                        x-init="updateClock(); setInterval(() => updateClock(), 1000)"
                        class="flex items-center gap-2 text-xs sm:text-sm"
                    >
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] font-mono font-semibold text-[#0F172A]">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span x-text="time"></span>
                        </span>
                        <span class="hidden sm:inline text-slate-500" x-text="date"></span>
                    </div>
                </div>

                <!-- User Info & Logout -->
                <div class="flex items-center gap-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-[#0F172A] leading-tight">{{ $user->nama_user }}</p>
                        <p class="text-xs text-slate-500">{{ '@' . $user->username }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border capitalize {{ $roleBadge }}">
                        {{ $user->role }}
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-xs sm:text-sm font-medium text-[#0F172A] transition-colors cursor-pointer"
                            title="Keluar dari sistem"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                            <span class="hidden sm:inline">Logout</span>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-4 sm:p-6 pb-24 lg:pb-8">
                @yield('content')
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-[#CBD5E1] px-2 py-1.5" aria-label="Navigasi Mobile">
        <div class="grid gap-1" style="grid-template-columns: repeat({{ $visibleMenus->count() }}, minmax(0, 1fr));">
            @foreach ($visibleMenus as $item)
                <a
                    href="{{ route($item['route']) }}"
                    class="flex flex-col items-center justify-center py-1.5 px-1 rounded-xl text-[11px] font-medium transition-colors {{ $item['active'] ? 'bg-blue-50 text-[#2563EB] font-semibold' : 'text-slate-600 hover:bg-slate-50' }}"
                >
                    @if ($item['icon'] === 'clock')
                        <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    @elseif ($item['icon'] === 'check-badge')
                        <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    @elseif ($item['icon'] === 'calendar')
                        <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                        </svg>
                    @else
                        <svg class="w-5 h-5 mb-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    @endif
                    <span class="truncate max-w-full">{{ $item['short'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
