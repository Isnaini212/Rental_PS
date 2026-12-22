@extends('layouts.public')

@section('title', 'Cetak Bukti Pembayaran — Rental PS Mpok')

@section('content')
    <style>
        @media print {
            header, footer, .no-print {
                display: none !important;
            }
            body {
                background: #FFFFFF !important;
            }
            .print-card {
                border: 1px solid #CBD5E1 !important;
                box-shadow: none !important;
                margin: 0 auto !important;
            }
        }
    </style>

    <div class="max-w-xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-6">
        @if (! $reservasi)
            <!-- Kode Reservasi Tidak Ditemukan -->
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-8 text-center shadow-xs space-y-4">
                <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-red-50 text-red-600 border border-red-200 mx-auto">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
                <h1 class="text-xl font-bold text-[#0F172A]">Kode Reservasi Tidak Ditemukan</h1>
                <p class="text-sm text-slate-600">
                    Kode reservasi <span class="font-mono font-semibold text-[#0F172A]">{{ $kodeReservasi }}</span> tidak terdaftar di sistem kami.
                </p>

                <div class="pt-2 flex flex-col sm:flex-row gap-3 justify-center">
                    <button
                        type="button"
                        disabled
                        class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 text-sm font-semibold cursor-not-allowed"
                    >
                        Unduh Bukti
                    </button>
                    <button
                        type="button"
                        disabled
                        class="px-5 py-2.5 rounded-xl bg-slate-100 text-slate-400 text-sm font-semibold cursor-not-allowed"
                    >
                        Cetak Bukti
                    </button>
                </div>

                <div class="pt-2">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#2563EB] hover:underline">
                        <span>&larr;</span>
                        <span>Kembali ke Beranda</span>
                    </a>
                </div>
            </div>
        @else
            @php
                $endTime = $reservasi->jadwal_mulai->copy()->addHours($reservasi->durasi_jam);
                $graceDeadline = $reservasi->jadwal_mulai->copy()->addMinutes(20);
                $isCash = ($pembayaran?->metode_bayar ?? 'Cash') === 'Cash';

                $statusReservasiClass = match ($reservasi->status_reservasi) {
                    'Sudah Check-in' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Siap Check-in' => 'bg-blue-50 text-[#2563EB] border-blue-200',
                    'Batal Otomatis' => 'bg-red-50 text-red-700 border-red-200',
                    default => 'bg-amber-50 text-amber-700 border-amber-200',
                };

                $statusPembayaranText = match ($pembayaran?->status_pembayaran) {
                    'Lunas' => 'Lunas',
                    'Menunggu Verifikasi' => 'Menunggu Verifikasi Kasir',
                    'Ditolak' => 'Ditolak',
                    default => 'Belum Bayar (Bayar di Kasir)',
                };

                $statusPembayaranClass = match ($pembayaran?->status_pembayaran) {
                    'Lunas' => 'text-emerald-700',
                    'Menunggu Verifikasi' => 'text-[#2563EB]',
                    'Ditolak' => 'text-red-700',
                    default => 'text-amber-700',
                };
            @endphp

            <!-- Title Header -->
            <div class="text-center space-y-2 no-print">
                <div class="inline-flex items-center justify-center w-11 h-11 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-[#0F172A]">Cetak Bukti Pembayaran</h1>
                <p class="text-sm text-slate-600">Tunjukkan bukti ini kepada petugas saat check-in di lokasi.</p>
            </div>

            <!-- Receipt Card -->
            <div class="print-card bg-white border border-[#CBD5E1] rounded-2xl overflow-hidden shadow-xs">
                <!-- Blue Header -->
                <div class="bg-[#2563EB] text-white px-5 py-4 flex items-center justify-between gap-3">
                    <span class="text-xs sm:text-sm font-bold tracking-wider uppercase">Bukti Reservasi &amp; Pembayaran</span>
                    <span class="px-3 py-1 rounded-full bg-white text-[#2563EB] text-xs font-bold font-mono shrink-0">
                        {{ $reservasi->kode_reservasi }}
                    </span>
                </div>

                <!-- Details -->
                <div class="p-5 sm:p-6 space-y-3.5 text-sm">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">ID Pembayaran</span>
                        <span class="font-mono font-semibold text-[#0F172A]">{{ $pembayaran?->kode_pembayaran ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Nama Pelanggan</span>
                        <span class="font-semibold text-[#0F172A] text-right">{{ $reservasi->pelanggan->nama_pelanggan ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">No. WhatsApp</span>
                        <span class="font-semibold text-[#0F172A]">{{ $reservasi->pelanggan->no_whatsapp ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Unit PS3</span>
                        <span class="font-semibold text-[#0F172A] text-right">{{ $reservasi->unitPs->nama_unit ?? '-' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Tanggal Booking</span>
                        <span class="font-semibold text-[#0F172A]">{{ $reservasi->tanggal_booking->locale('id')->translatedFormat('d F Y') }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Jadwal &amp; Durasi</span>
                        <span class="font-semibold text-[#0F172A] text-right">
                            {{ $reservasi->jadwal_mulai->format('H:i') }} &ndash; {{ $endTime->format('H:i') }} WIB ({{ $reservasi->durasi_jam }} Jam)
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Status Reservasi</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusReservasiClass }}">
                            {{ $reservasi->status_reservasi }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Metode Pembayaran</span>
                        <span class="font-bold uppercase text-[#0F172A]">{{ $pembayaran?->metode_bayar ?? 'Cash' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-slate-500">Status Pembayaran</span>
                        <span class="font-semibold text-right {{ $statusPembayaranClass }}">{{ $statusPembayaranText }}</span>
                    </div>

                    <!-- Total Biaya -->
                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-4 flex items-center justify-between gap-3 mt-2">
                        <span class="font-bold text-[#0F172A]">Total Biaya</span>
                        <span class="text-2xl font-extrabold text-[#2563EB]">
                            Rp {{ number_format((float) ($pembayaran?->jumlah_bayar ?? 0), 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="border-t border-dashed border-[#CBD5E1] my-2"></div>

                    @if ($isCash)
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 flex items-center gap-3.5">
                            <div class="w-12 h-12 rounded-lg bg-white border border-amber-200 flex items-center justify-center shrink-0 text-[#0F172A]">
                                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm10 0h2v2h-2v-2zm4 0h2v2h-2v-2zm-4 4h2v2h-2v-2zm4 0h2v2h-2v-2zm-2-2h2v2h-2v-2z"/>
                                </svg>
                            </div>
                            <p class="text-xs text-amber-900 leading-relaxed">
                                <strong class="block uppercase tracking-wide">Grace Period Cash</strong>
                                Maksimal check-in 20 menit dari jam mulai (<strong>{{ $graceDeadline->format('H:i') }} WIB</strong>) sebelum dibatalkan otomatis.
                            </p>
                        </div>
                    @else
                        <div class="rounded-xl bg-blue-50 border border-blue-200 p-4 flex items-center justify-between gap-3.5">
                            <div class="flex items-center gap-3">
                                @if ($pembayaran?->bukti_bayar)
                                    <a
                                        href="{{ asset('storage/' . $pembayaran->bukti_bayar) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="w-14 h-14 rounded-lg border border-blue-200 bg-white overflow-hidden shrink-0 block"
                                        title="Klik untuk memperbesar bukti transfer"
                                    >
                                        <img
                                            src="{{ asset('storage/' . $pembayaran->bukti_bayar) }}"
                                            alt="Bukti transfer QRIS"
                                            class="w-full h-full object-cover"
                                        >
                                    </a>
                                @endif
                                <div class="text-xs text-blue-900 leading-relaxed">
                                    <strong class="block uppercase tracking-wide">Pembayaran QRIS</strong>
                                    @if ($pembayaran?->status_pembayaran === 'Lunas')
                                        Pembayaran QRIS telah diverifikasi dan dinyatakan <strong>Lunas</strong>.
                                    @else
                                        Pembayaran QRIS diterima &mdash; Menunggu verifikasi petugas saat check-in di lokasi.
                                    @endif
                                </div>
                            </div>
                            @if ($pembayaran?->bukti_bayar)
                                <a
                                    href="{{ asset('storage/' . $pembayaran->bukti_bayar) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-3 py-1.5 rounded-lg bg-white border border-blue-300 text-[#2563EB] text-xs font-semibold shrink-0 hover:bg-blue-50 no-print"
                                >
                                    Lihat Bukti
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 no-print">
                <a
                    href="{{ route('bukti-pembayaran.pdf', ['kode_reservasi' => $reservasi->kode_reservasi]) }}"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white shadow-xs transition-colors"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <span>Unduh Bukti</span>
                </a>

                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-white hover:bg-slate-50 border border-[#CBD5E1] text-sm font-semibold text-[#0F172A] shadow-xs transition-colors cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                    </svg>
                    <span>Cetak Bukti</span>
                </button>
            </div>

            <div class="text-center no-print">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 hover:text-[#2563EB]">
                    <span>&larr;</span>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>
        @endif
    </div>
@endsection
