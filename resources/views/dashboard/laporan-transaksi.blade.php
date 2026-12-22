@extends('layouts.dashboard')

@section('title', 'Cetak Laporan Transaksi')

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
        $csvUrl = route('dashboard.laporan-transaksi.csv', request()->query());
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
                    <p class="font-bold text-[#0F172A]">LAPORAN TRANSAKSI KEUANGAN</p>
                    <p class="text-slate-600">Periode: {{ $tanggalMulai }} s.d. {{ $tanggalAkhir }}</p>
                </div>
            </div>
        </div>

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 no-print">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-2xl font-bold text-[#0F172A]">Cetak Laporan Transaksi</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#2563EB] border border-blue-200">
                        Owner / Admin Only
                    </span>
                </div>
                <p class="text-sm text-slate-600 mt-0.5">Rekapitulasi pendapatan bersih transaksi lunas Cash &amp; QRIS.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if ($isEmpty)
                    <button type="button" disabled class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#CBD5E1] bg-slate-100 text-slate-400 text-sm font-semibold cursor-not-allowed">
                        <span>Unduh CSV</span>
                    </button>
                    <button type="button" disabled class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-sm font-semibold cursor-not-allowed">
                        <span>Cetak Laporan Keuangan</span>
                    </button>
                @else
                    <a
                        href="{{ $csvUrl }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-sm font-semibold text-[#0F172A] shadow-xs transition-colors"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Unduh CSV</span>
                    </a>
                    <button
                        type="button"
                        onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                        </svg>
                        <span>Cetak Laporan Keuangan</span>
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
                        href="{{ route('dashboard.laporan-transaksi', ['periode' => $key, 'metode' => $metode, 'q' => $search]) }}"
                        class="px-3.5 py-1.5 rounded-xl text-xs sm:text-sm font-semibold border transition-colors {{ $periode === $key ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-[#F8FAFC] text-[#0F172A] border-[#CBD5E1] hover:bg-slate-100' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('dashboard.laporan-transaksi') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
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

                <select name="metode" class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A]">
                    <option value="">Semua Metode (Cash &amp; QRIS)</option>
                    <option value="Cash" @selected($metode === 'Cash')>Cash</option>
                    <option value="QRIS" @selected($metode === 'QRIS')>QRIS</option>
                </select>

                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari Kode, Nota, Nama..."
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

        <!-- 3 Kartu KPI Keuangan -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="bg-[#2563EB] text-white rounded-2xl p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-blue-100">Total Pendapatan Bersih</p>
                <p class="mt-2 text-3xl font-extrabold">Rp {{ number_format($kpi['total_pendapatan'], 0, ',', '.') }}</p>
                <p class="mt-2 text-xs text-blue-100">{{ $kpi['total_jam'] }} Jam Terjual &bull; {{ $kpi['jumlah_transaksi'] }} Transaksi Lunas</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-amber-700">Pendapatan Cash (Tunai Kasir)</p>
                <p class="mt-2 text-3xl font-extrabold text-[#0F172A]">Rp {{ number_format($kpi['cash_pendapatan'], 0, ',', '.') }}</p>
                <p class="mt-2 text-xs text-slate-600">&bull; {{ $kpi['cash_jam'] }} Jam Rental &bull; {{ $kpi['cash_persen'] }}% dari total</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-[#2563EB]">Pendapatan QRIS</p>
                <p class="mt-2 text-3xl font-extrabold text-[#0F172A]">Rp {{ number_format($kpi['qris_pendapatan'], 0, ',', '.') }}</p>
                <p class="mt-2 text-xs text-slate-600">&bull; {{ $kpi['qris_jam'] }} Jam Rental &bull; {{ $kpi['qris_persen'] }}% dari total</p>
            </div>
        </div>

        @if ($isEmpty)
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-8 text-center shadow-xs space-y-2">
                <p class="text-base font-bold text-[#0F172A]">Tidak Ada Transaksi Lunas</p>
                <p class="text-sm text-slate-600">Tidak ditemukan transaksi berstatus Lunas pada periode atau filter yang dipilih.</p>
            </div>
        @else
            <!-- Desktop Table -->
            <div class="hidden lg:block bg-white border border-[#CBD5E1] rounded-2xl shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F8FAFC] border-b border-[#CBD5E1] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-3.5 px-4">Kode Bayar &amp; No. Nota</th>
                                <th class="py-3.5 px-4">Waktu Transaksi</th>
                                <th class="py-3.5 px-4">Pelanggan &amp; Layanan</th>
                                <th class="py-3.5 px-4">Metode Bayar</th>
                                <th class="py-3.5 px-4">Petugas Kasir</th>
                                <th class="py-3.5 px-4 text-right">Nominal &amp; Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($items as $row)
                                @php
                                    $pelanggan = $row->reservasi?->pelanggan?->nama_pelanggan
                                        ?? $row->sesiSewa?->pelanggan?->nama_pelanggan
                                        ?? 'Walk-in';
                                    $unit = $row->reservasi?->unitPs?->nama_unit
                                        ?? $row->sesiSewa?->unitPs?->nama_unit
                                        ?? '-';
                                    if ($row->penambahanWaktu) {
                                        $layanan = "Tambah Waktu (+{$row->penambahanWaktu->tambahan_menit} Menit) • {$unit}";
                                    } elseif ($row->reservasi) {
                                        $layanan = "Reservasi Check-in ({$row->reservasi->kode_reservasi}) • {$unit}";
                                    } else {
                                        $layanan = "Sesi Walk-in • {$unit}";
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-3.5 px-4">
                                        <p class="font-mono text-xs font-bold text-[#2563EB]">{{ $row->kode_pembayaran }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">{{ $row->no_nota ?? '-' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-xs text-slate-600">
                                        {{ $row->tanggal_bayar?->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <p class="font-bold text-[#0F172A]">{{ $pelanggan }}</p>
                                        <p class="text-xs text-[#2563EB]">{{ $layanan }}</p>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-1 rounded-md text-xs font-bold border {{ $row->metode_bayar === 'QRIS' ? 'bg-blue-50 text-[#2563EB] border-blue-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                                            {{ strtoupper($row->metode_bayar) }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 font-medium text-[#0F172A]">{{ $row->user?->nama_user ?? '-' }}</td>
                                    <td class="py-3.5 px-4 text-right">
                                        <span class="font-bold text-[#0F172A]">Rp {{ number_format((float) $row->jumlah_bayar, 0, ',', '.') }}</span>
                                        <span class="ml-2 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Lunas</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-[#F8FAFC] border-t border-[#CBD5E1] text-xs sm:text-sm font-bold text-[#0F172A]">
                            <tr>
                                <td colspan="3" class="py-3.5 px-4">
                                    Total ({{ $kpi['jumlah_transaksi'] }} transaksi lunas)
                                </td>
                                <td colspan="2" class="py-3.5 px-4 text-right text-slate-600">
                                    Cash: Rp {{ number_format($kpi['cash_pendapatan'], 0, ',', '.') }} &bull;
                                    QRIS: Rp {{ number_format($kpi['qris_pendapatan'], 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-4 text-right text-[#2563EB] whitespace-nowrap">
                                    TOTAL: Rp {{ number_format($kpi['total_pendapatan'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Mobile Cards -->
            <div class="lg:hidden space-y-3">
                @foreach ($items as $row)
                    @php
                        $pelanggan = $row->reservasi?->pelanggan?->nama_pelanggan
                            ?? $row->sesiSewa?->pelanggan?->nama_pelanggan
                            ?? 'Walk-in';
                        $unit = $row->reservasi?->unitPs?->nama_unit
                            ?? $row->sesiSewa?->unitPs?->nama_unit
                            ?? '-';
                        if ($row->penambahanWaktu) {
                            $layanan = "Tambah Waktu (+{$row->penambahanWaktu->tambahan_menit} Menit) • {$unit}";
                        } elseif ($row->reservasi) {
                            $layanan = "Reservasi Check-in ({$row->reservasi->kode_reservasi}) • {$unit}";
                        } else {
                            $layanan = "Sesi Walk-in • {$unit}";
                        }
                    @endphp
                    <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 shadow-xs space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-[#2563EB]">{{ $row->kode_pembayaran }}</span>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $row->metode_bayar === 'QRIS' ? 'bg-blue-50 text-[#2563EB] border-blue-200' : 'bg-amber-50 text-amber-800 border-amber-200' }}">
                                    {{ strtoupper($row->metode_bayar) }}
                                </span>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Lunas</span>
                        </div>

                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-bold text-[#0F172A]">{{ $pelanggan }}</p>
                                <p class="text-xs text-slate-500">{{ $layanan }}</p>
                            </div>
                            <p class="text-base font-extrabold text-[#2563EB] whitespace-nowrap shrink-0">Rp {{ number_format((float) $row->jumlah_bayar, 0, ',', '.') }}</p>
                        </div>

                        <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl px-3 py-2 text-[11px] text-slate-600 flex justify-between">
                            <span>{{ $row->tanggal_bayar?->format('d M Y, H:i') }} WIB</span>
                            <span>Kasir: {{ $row->user?->nama_user ?? '-' }}</span>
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
