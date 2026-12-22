<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk Sistem Internal — Rental PS Mpok</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased flex flex-col">
    <!-- Top Bar -->
    <header class="w-full bg-white border-b border-[#CBD5E1]">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-14 flex items-center justify-between">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-[#0F172A] hover:text-[#2563EB] transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke Beranda</span>
            </a>

            <div class="text-[#2563EB]" aria-label="Rental PS Mpok">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12v2.5M7.25 13.25h2.5M15.5 12.75h.01M17 14.25h.01" />
                </svg>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex items-center justify-center px-4 py-8 sm:py-12">
        <div class="w-full max-w-4xl">
            <!-- Mobile Hero (visible < md, matches UI-04 Mobile) -->
            <div class="md:hidden text-center mb-6 space-y-4">
                <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-[#2563EB] text-white shadow-sm">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12v2.5M7.25 13.25h2.5M15.5 12.75h.01M17 14.25h.01" />
                    </svg>
                </div>
                <p class="text-xs font-bold tracking-wider uppercase text-[#2563EB]">RENTAL PS MPOK</p>
                <h1 class="text-2xl font-bold tracking-tight text-[#0F172A]">Portal Manajemen &amp; Operasional</h1>
                <p class="text-sm text-slate-600 max-w-md mx-auto">
                    Akses terproteksi autentikasi terenkripsi dengan pembatasan hak akses berbasis peran (RBAC).
                </p>

                <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-200">&bull; Admin</span>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-200">&bull; Owner</span>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-200">&bull; Staff</span>
                </div>

                <div class="bg-white border border-[#CBD5E1] rounded-xl p-3.5 flex items-center justify-between text-left">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Protokol Keamanan</p>
                            <p class="text-xs font-semibold text-[#0F172A] leading-snug">Hanya yang berwenang yang bisa login</p>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </div>
            </div>

            <!-- Split Card (Desktop & Form Card on Mobile) -->
            <div class="bg-white border border-[#CBD5E1] rounded-2xl shadow-sm overflow-hidden grid grid-cols-1 md:grid-cols-2">
                <!-- Left Panel (Desktop) -->
                <div class="hidden md:flex flex-col justify-between bg-[#F8FAFC] border-r border-[#CBD5E1] p-8 lg:p-10">
                    <div class="space-y-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#2563EB] text-white flex items-center justify-center shadow-xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12v2.5M7.25 13.25h2.5M15.5 12.75h.01M17 14.25h.01" />
                                </svg>
                            </div>
                            <span class="text-sm font-bold tracking-wider uppercase text-[#0F172A]">RENTAL PS MPOK</span>
                        </div>

                        <div class="space-y-2.5">
                            <h1 class="text-2xl font-bold leading-snug text-[#0F172A]">
                                Portal Manajemen &amp; Operasional
                            </h1>
                            <p class="text-sm leading-relaxed text-slate-600">
                                Akses terproteksi autentikasi terenkripsi dengan pembatasan hak akses berbasis peran (RBAC).
                            </p>
                        </div>

                        <div class="bg-white border border-[#CBD5E1] rounded-xl p-4 flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-full bg-blue-50 text-[#2563EB] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Protokol Keamanan</p>
                                <p class="text-xs font-semibold text-[#0F172A]">hanya yang berwenang yang bisa login</p>
                            </div>
                        </div>
                    </div>

                    <div class="pt-6">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-2.5">Hak Akses Terdaftar:</p>
                        <div class="flex flex-wrap gap-2">
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-100">Admin</span>
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-100">Owner</span>
                            <span class="px-3 py-1 rounded-md text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-100">Staff</span>
                        </div>
                    </div>
                </div>

                <!-- Right Panel: Login Form -->
                <div class="p-6 sm:p-8 lg:p-10 bg-white flex flex-col justify-center">
                    <div class="mb-6">
                        <a href="{{ route('home') }}" class="hidden md:inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-[#2563EB] transition-colors mb-4">
                            <span>&larr;</span>
                            <span>Halaman Publik</span>
                        </a>
                        <h2 class="text-xl sm:text-2xl font-bold text-[#0F172A]">Masuk Sistem Internal</h2>
                        <p class="text-sm text-slate-500 mt-1">Gunakan kredensial akun terdaftar Anda untuk melanjutkan.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert">
                            <p class="font-semibold">Autentikasi Gagal</p>
                            <ul class="mt-1 list-disc list-inside text-xs space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" x-data="{ showPassword: false }">
                        @csrf

                        <div>
                            <label for="username" class="block text-sm font-semibold text-[#0F172A] mb-1.5">
                                Username <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="username"
                                name="username"
                                type="text"
                                value="{{ old('username') }}"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="Masukkan username"
                                class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                            >
                        </div>

                        <div>
                            <label for="password" class="block text-sm font-semibold text-[#0F172A] mb-1.5">
                                Password <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan password"
                                    class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 pr-11 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                                >
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 px-3.5 flex items-center text-slate-400 hover:text-[#0F172A] focus:outline-none"
                                    :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                                >
                                    <svg x-show="!showPassword" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <svg x-show="showPassword" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-2">
                            <button
                                type="submit"
                                class="w-full rounded-xl bg-[#2563EB] hover:bg-blue-700 active:bg-blue-800 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <span>Login</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
