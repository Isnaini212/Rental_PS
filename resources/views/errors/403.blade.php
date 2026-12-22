<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak — Rental PS Mpok</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#0F172A] antialiased flex items-center justify-center px-4">
    <div class="w-full max-w-md bg-white border border-[#CBD5E1] rounded-2xl p-8 text-center shadow-sm space-y-5">
        <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-red-50 text-red-600 border border-red-200 mx-auto">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
            </svg>
        </div>

        <div class="space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                Kode Error 403 &bull; Akses Ditolak
            </span>
            <h1 class="text-2xl font-bold text-[#0F172A]">Anda Tidak Memiliki Hak Akses</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                Halaman ini hanya dapat diakses oleh peran tertentu. Akun Anda saat ini tidak memiliki izin untuk membuka menu ini.
            </p>
        </div>

        <div class="pt-2 flex flex-col sm:flex-row gap-2.5 justify-center">
            @auth
                <a
                    href="{{ route('dashboard.index') }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors"
                >
                    <span>Kembali ke Dashboard</span>
                </a>
            @else
                <a
                    href="{{ route('login') }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors"
                >
                    <span>Ke Halaman Login</span>
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
