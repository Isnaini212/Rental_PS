@extends('layouts.dashboard')

@section('title', 'Cetak Laporan Booking')

@section('content')
    <style>
        @media print {
            aside, header, nav, .no-print {
                display: none !important;
            }
            .lg\:pl-72 {
                padding-left: 0 !important;
            }
            body, main {
                background: #FFFFFF !important;
                padding: 0 !important;
            }
            .print-only {
                display: block !important;
            }
        }
    </style>

    @php
        $isEmpty = $items->isEmpty();
        $csvUrl = route('dashboard.laporan-booking.csv', request()->query());
    @endphp

    <div class="max-w-7xl mx-auto space-y-6">
        <!-- Kop Cetak (Hanya Tampil Saat Print) -->
        <div class="hidden print-only border-b-2 border-[#0F172A] pb-4 mb-4">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-xl font-extrabold text-[#0F172A]">RENTAL PS MPOK</h2>
                    <p class="text-xs text-slate-600">Jl. Raya Swadana No.147, RT.15/RW.1, Duri Kosambi, Cengkareng, Jakarta Barat 11750</p>
                </div>
                <div class="text-right text-xs">
                    <p class="font-bold text-[#0F172A]">LAPORAN BOOKING &amp; KEHADIRAN</p>
                    <p class="text-slate-600">Periode: {{ $tanggalMulai }} s.d. {{ $tanggalAkhir }}</p>
                </div>
            </div>
        </div>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
            <div>
                <h1 class="text-2xl font-bold text-[#0F172A]">Cetak Laporan Booking</h1>
                <p class="text-sm text-slate-600 mt-0.5">Rekapitulasi reservasi online, kedatangan pelanggan, dan status toleransi grace period.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($isEmpty)
                    <button type="button" disabled class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#CBD5E1] bg-slate-100 text-slate-400 text-sm font-semibold cursor-not-allowed">
                        <span>Export CSV</span>
                    </button>
                    <button type="button" disabled class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-sm font-semibold cursor-not-allowed">
                        <span>Cetak Laporan Booking</span>
                    </button>
                @else
                    <a
                        href="{{ $csvUrl }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-sm font-semibold text-[#0F172A] shadow-xs transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Export CSV</span>
                    </a>
                    <button
                        type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                        </svg>
                        <span>Cetak Laporan Booking</span>
                    </button>
                @endif
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 no-print">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Bar -->
        <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 shadow-xs space-y-3 no-print">
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $key => $label)
                    <a
                        href="{{ route('dashboard.laporan-booking', ['periode' => $key, 'status' => $status, 'q' => $search]) }}"
                        class="px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-semibold border transition-colors {{ $periode === $key ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-[#F8FAFC] text-[#0F172A] border-[#CBD5E1] hover:bg-slate-100' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('dashboard.laporan-booking') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="hidden" name="periode" value="custom">

                <input
                    type="date"
                    name="tanggal_mulai"
                    value="{{ $tanggalMulai }}"
                    required
                    class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A]"
                >

                <input
                    type="date"
                    name="tanggal_akhir"
                    value="{{ $tanggalAkhir }}"
                    required
                    class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A]"
                >

                <select name="status" class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A]">
                    <option value="">Semua Status Reservasi</option>
                    @foreach (['Menunggu Check-in', 'Siap Check-in', 'Sudah Check-in', 'Batal Otomatis', 'Dibatalkan'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                    @endforeach
                </select>

                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari Kode, Nama, No. WA..."
                    class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A]"
                >

                <button
                    type="submit"
                    class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors cursor-pointer"
                >
                    Terapkan Filter
                </button>
            </form>
        </div>

        <!-- 3 Kartu KPI -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Reservasi</p>
                <p class="mt-2 text-3xl font-extrabold text-[#0F172A]">{{ $kpi['total_reservasi'] }} <span class="text-sm font-semibold text-[#2563EB]">Reservasi</span></p>
                <p class="mt-1 text-xs text-slate-500">{{ $tanggalMulai }} s.d. {{ $tanggalAkhir }}</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sudah Check-in</p>
                <p class="mt-2 text-3xl font-extrabold text-emerald-600">{{ $kpi['sudah_checkin'] }} <span class="text-sm font-semibold text-[#0F172A]">Reservasi</span></p>
                <p class="mt-1 text-xs text-emerald-700">&bull; Tingkat kehadiran {{ $kpi['persentase_hadir'] }}%</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Batal Otomatis (Grace Period)</p>
                <p class="mt-2 text-3xl font-extrabold text-red-600">{{ $kpi['batal_otomatis'] }} <span class="text-sm font-semibold text-[#0F172A]">Reservasi</span></p>
                <p class="mt-1 text-xs text-red-700">&bull; Melewati batas toleransi 20 menit</p>
            </div>
        </div>

        @if ($isEmpty)
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-8 text-center shadow-xs space-y-2">
                <p class="text-base font-bold text-[#0F172A]">Tidak Ada Data Reservasi</p>
                <p class="text-sm text-slate-600">Tidak ditemukan data reservasi pada periode atau filter yang dipilih.</p>
            </div>
        @else
            <!-- Desktop Table -->
            <div class="hidden lg:block bg-white border border-[#CBD5E1] rounded-2xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F8FAFC] border-b border-[#CBD5E1] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-3.5 px-4">Kode Reservasi</th>
                                <th class="py-3.5 px-4">Tanggal &amp; Jadwal</th>
                                <th class="py-3.5 px-4">Unit PS3</th>
                                <th class="py-3.5 px-4">Pelanggan &amp; No. WA</th>
                                <th class="py-3.5 px-4">Waktu Check-in</th>
                                <th class="py-3.5 px-4 text-right">Status Reservasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($items as $row)
                                @php
                                    $badgeClass = match ($row->status_reservasi) {
                                        'Sudah Check-in' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'Siap Check-in' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                                        'Batal Otomatis', 'Dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                                        default => 'bg-amber-50 text-amber-800 border-amber-200',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4 font-mono text-xs font-bold text-[#2563EB]">{{ $row->kode_reservasi }}</td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-[#0F172A]">{{ $row->tanggal_booking->locale('id')->translatedFormat('d M Y') }}</p>
                                        <p class="text-xs text-slate-500">{{ $row->jadwal_mulai->format('H:i') }} WIB &bull; {{ $row->durasi_jam }} Jam</p>
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-[#0F172A]">{{ $row->unitPs->nama_unit ?? '-' }}</td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-semibold text-[#0F172A]">{{ $row->pelanggan->nama_pelanggan ?? '-' }}</p>
                                        <p class="text-xs text-slate-500">{{ $row->pelanggan->no_whatsapp ?? '-' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs font-semibold text-[#2563EB]">
                                        {{ $row->waktu_checkin ? $row->waktu_checkin->format('H:i') . ' WIB' : '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                                            {{ $row->status_reservasi }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:hidden space-y-3">
                @foreach ($items as $row)
                    @php
                        $badgeClass = match ($row->status_reservasi) {
                            'Sudah Check-in' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                            'Siap Check-in' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                            'Batal Otomatis', 'Dibatalkan' => 'bg-red-50 text-red-700 border-red-200',
                            default => 'bg-amber-50 text-amber-800 border-amber-200',
                        };
                    @endphp
                    <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#2563EB]">{{ $row->kode_reservasi }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">{{ $row->status_reservasi }}</span>
                        </div>
                        <div class="flex justify-between items-start gap-2 text-xs">
                            <div>
                                <p class="text-sm font-bold text-[#0F172A]">{{ $row->pelanggan->nama_pelanggan ?? '-' }}</p>
                                <p class="text-slate-500">{{ $row->pelanggan->no_whatsapp ?? '-' }}</p>
                            </div>
                            <div class="text-right">
                                <p class="font-bold text-[#0F172A]">{{ $row->unitPs->nama_unit ?? '-' }}</p>
                                <p class="text-slate-500">{{ $row->jadwal_mulai->format('H:i') }} WIB ({{ $row->durasi_jam }} Jam)</p>
                            </div>
                        </div>
                        <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl px-3 py-2 text-xs flex justify-between">
                            <span class="text-slate-500">Tanggal: {{ $row->tanggal_booking->locale('id')->translatedFormat('d M Y') }}</span>
                            <span class="font-semibold text-[#0F172A]">Check-in: {{ $row->waktu_checkin ? $row->waktu_checkin->format('H:i') . ' WIB' : '—' }}</span>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            <div class="no-print">
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endsection
