@extends('layouts.dashboard')

@section('title', 'Entry Check-in Reservasi')

@section('content')
    <style>
        @media print {
            body * {
                visibility: hidden !important;
            }
            #nota-print-area,
            #nota-print-area * {
                visibility: visible !important;
            }
            #nota-print-area {
                position: fixed !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                max-width: 340px !important;
                margin: 0 auto !important;
                border: 1px dashed #94A3B8 !important;
                padding: 16px !important;
                background: #FFFFFF !important;
            }
        }
    </style>

    <div
        x-data="{
            rows: @js($rowsJson),
            nowMs: Date.now(),
            verifyModalOpen: false,
            confirmReschedule: false,
            notaModalOpen: {{ $initialNotaJson ? 'true' : 'false' }},
            lightboxOpen: false,
            lightboxUrl: '',
            selectedRow: null,
            activeNota: @js($initialNotaJson),
            init() {
                setInterval(() => {
                    this.nowMs = Date.now();
                }, 1000);
            },
            graceRemaining(row) {
                if (row.metode_bayar !== 'Cash' || row.status_reservasi !== 'Menunggu Check-in') {
                    return null;
                }
                const diffSec = Math.floor((new Date(row.grace_deadline_iso).getTime() - this.nowMs) / 1000);
                if (diffSec <= 0) {
                    return '00:00 (Habis)';
                }
                if (diffSec > 3600) {
                    return 'Batas ' + row.grace_deadline_label;
                }
                const mins = String(Math.floor(diffSec / 60)).padStart(2, '0');
                const secs = String(diffSec % 60).padStart(2, '0');
                return mins + ':' + secs;
            },
            isEarlyCheckIn(row) {
                if (!row || !row.jadwal_mulai_iso) return false;
                return this.nowMs < new Date(row.jadwal_mulai_iso).getTime();
            },
            openVerifyModal(row) {
                this.selectedRow = row;
                this.confirmReschedule = false;
                this.verifyModalOpen = true;
            },
            openNotaFromRow(row) {
                if (row.status_pembayaran !== 'Lunas') return;
                this.activeNota = {
                    id_pembayaran: row.id_pembayaran,
                    no_nota: row.no_nota,
                    tanggal_bayar_label: row.tanggal_bayar_label || '-',
                    kasir_nama: row.kasir_nama || '-',
                    nama_pelanggan: row.nama_pelanggan,
                    layanan: row.nama_unit + ' (' + row.durasi_jam + ' Jam)',
                    metode_bayar: row.metode_bayar,
                    status_pembayaran: row.status_pembayaran,
                    jumlah_bayar: row.jumlah_bayar,
                    nota_pdf_url: row.nota_pdf_url
                };
                this.notaModalOpen = true;
            },
            openLightbox(url) {
                if (!url) return;
                this.lightboxUrl = url;
                this.lightboxOpen = true;
            },
            formatRupiah(val) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(val || 0);
            }
        }"
        class="max-w-7xl mx-auto space-y-6"
    >
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-[#0F172A]">Entry Check-in Reservasi</h1>
                <p class="text-sm text-slate-600 mt-0.5">Validasi kedatangan pelanggan, verifikasi pembayaran, dan penegakan batas toleransi 20 menit.</p>
            </div>
            <a
                href="{{ route('dashboard.durasi') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white shadow-xs transition-colors shrink-0"
            >
                <span>+ Mulai Walk-in (UI-05)</span>
            </a>
        </div>

        <!-- Flash Alerts -->
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800">
                {{ session('success') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm font-medium text-amber-800">
                {{ session('warning') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Menunggu Check-in</p>
                <p class="mt-2 text-2xl font-extrabold text-amber-600">{{ $kpi['menunggu'] }} <span class="text-sm font-semibold text-[#0F172A]">Reservasi</span></p>
                <p class="mt-1 text-xs text-amber-700">&bull; Dalam Grace Period Cash</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Siap Check-in</p>
                <p class="mt-2 text-2xl font-extrabold text-[#2563EB]">{{ $kpi['siap'] }} <span class="text-sm font-semibold text-[#0F172A]">Reservasi</span></p>
                <p class="mt-1 text-xs text-[#2563EB]">QRIS / Menunggu Verifikasi</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sudah Check-in</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-600">{{ $kpi['sudah'] }} <span class="text-sm font-semibold text-[#0F172A]">Reservasi</span></p>
                <p class="mt-1 text-xs text-emerald-700">Sesi Bermain / Selesai</p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Batal Otomatis</p>
                <p class="mt-2 text-2xl font-extrabold text-red-600">{{ $kpi['batal'] }} <span class="text-sm font-semibold text-[#0F172A]">Unit Dilepas</span></p>
                <p class="mt-1 text-xs text-red-700">Melewati Grace 20 Menit</p>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="{{ route('dashboard.check-in') }}" class="bg-white border border-[#CBD5E1] rounded-2xl p-4 shadow-xs flex flex-col md:flex-row items-stretch md:items-center gap-3">
            <div class="relative flex-1">
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari Kode, Nama, atau No. WA..."
                    class="w-full rounded-xl border border-[#CBD5E1] bg-white pl-3.5 pr-3 py-2 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                >
            </div>

            <select
                name="status"
                class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
            >
                <option value="">Semua Status Reservasi</option>
                @foreach (['Menunggu Check-in', 'Siap Check-in', 'Sudah Check-in', 'Batal Otomatis', 'Dibatalkan'] as $st)
                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                @endforeach
            </select>

            <input
                type="date"
                name="tanggal"
                value="{{ $tanggal }}"
                class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
            >

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors cursor-pointer"
                >
                    Cari
                </button>
                @if ($search !== '' || $statusFilter !== '' || $tanggal !== $today)
                    <a
                        href="{{ route('dashboard.check-in') }}"
                        class="px-3.5 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-sm font-medium text-slate-600"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>

        <!-- Alternate Flow Empty State -->
        <template x-if="rows.length === 0">
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-8 text-center shadow-xs space-y-3">
                <p class="text-base font-bold text-[#0F172A]">Data Reservasi Tidak Ditemukan</p>
                <p class="text-sm text-slate-600">
                    Tidak ada antrean reservasi yang sesuai dengan pencarian atau tanggal yang dipilih.
                </p>
                <div class="pt-1">
                    <a
                        href="{{ route('dashboard.durasi') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors"
                    >
                        <span>Arahkan ke Walk-in (UI-05)</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            </div>
        </template>

        <!-- Desktop Table -->
        <div x-show="rows.length > 0" class="hidden lg:block bg-white border border-[#CBD5E1] rounded-2xl shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F8FAFC] border-b border-[#CBD5E1] text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="py-3.5 px-4">Kode Reservasi</th>
                            <th class="py-3.5 px-4">Pelanggan &amp; No. WA</th>
                            <th class="py-3.5 px-4">Unit &amp; Jadwal</th>
                            <th class="py-3.5 px-4">Pembayaran</th>
                            <th class="py-3.5 px-4">Status &amp; Grace Period</th>
                            <th class="py-3.5 px-4">Waktu Check-in</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="row in rows" :key="row.id_reservasi">
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-block px-2.5 py-1 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] font-mono text-xs font-bold text-[#0F172A] whitespace-nowrap" x-text="row.kode_reservasi"></span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-[#0F172A]" x-text="row.nama_pelanggan"></p>
                                    <p class="text-xs text-slate-500" x-text="row.no_whatsapp"></p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-bold text-[#0F172A]" x-text="row.nama_unit"></p>
                                    <p class="text-xs text-slate-500" x-text="row.tanggal_booking + ', ' + row.jadwal_mulai + ' (' + row.durasi_jam + ' Jam)'"></p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span
                                        class="inline-block px-2.5 py-1 rounded-lg text-xs font-semibold border"
                                        :class="{
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': row.status_pembayaran === 'Lunas',
                                            'bg-red-50 text-red-700 border-red-200': row.status_pembayaran === 'Ditolak',
                                            'bg-blue-50 text-[#2563EB] border-blue-200': row.metode_bayar === 'QRIS' && row.status_pembayaran === 'Menunggu Verifikasi',
                                            'bg-amber-50 text-amber-800 border-amber-200': row.metode_bayar === 'Cash' && row.status_pembayaran === 'Belum Bayar'
                                        }"
                                        x-text="row.metode_bayar.toUpperCase() + ' • ' + formatRupiah(row.jumlah_bayar) + ' (' + row.status_pembayaran + ')'"
                                    ></span>
                                </td>
                                <td class="py-3.5 px-4 space-y-1">
                                    <span
                                        class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                                        :class="{
                                            'bg-amber-50 text-amber-800 border-amber-200': row.status_reservasi === 'Menunggu Check-in',
                                            'bg-blue-50 text-[#2563EB] border-blue-200': row.status_reservasi === 'Siap Check-in',
                                            'bg-emerald-50 text-emerald-700 border-emerald-200': row.status_reservasi === 'Sudah Check-in',
                                            'bg-red-50 text-red-700 border-red-200': row.status_reservasi === 'Batal Otomatis' || row.status_reservasi === 'Dibatalkan'
                                        }"
                                        x-text="row.status_reservasi"
                                    ></span>

                                    <!-- Grace Countdown (Cash only) -->
                                    <template x-if="row.metode_bayar === 'Cash' && row.status_reservasi === 'Menunggu Check-in'">
                                        <p class="text-[11px] font-bold text-red-600" x-text="'Grace: ' + graceRemaining(row)"></p>
                                    </template>

                                    <!-- QRIS Verification Label -->
                                    <template x-if="row.metode_bayar === 'QRIS' && (row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in')">
                                        <p
                                            class="text-[11px] font-semibold"
                                            :class="row.status_pembayaran === 'Ditolak' ? 'text-red-600' : 'text-[#2563EB]'"
                                            x-text="row.status_pembayaran === 'Ditolak' ? 'QRIS Ditolak' : 'Menunggu Verifikasi Kasir'"
                                        ></p>
                                    </template>
                                </td>
                                <td class="py-3.5 px-4 text-xs font-semibold text-[#0F172A]" x-text="row.waktu_checkin || '—'"></td>
                                <td class="py-3.5 px-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <!-- Cash Unpaid: Step 1 Konfirmasi Bayar Cash -->
                                        <template x-if="(row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in') && row.metode_bayar === 'Cash' && row.status_pembayaran !== 'Lunas'">
                                            <button
                                                type="button"
                                                @click="openVerifyModal(row)"
                                                class="px-3 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                                            >
                                                Konfirmasi Bayar Cash
                                            </button>
                                        </template>

                                        <!-- Cash Paid: Step 2 Check-in -->
                                        <template x-if="(row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in') && row.metode_bayar === 'Cash' && row.status_pembayaran === 'Lunas'">
                                            <div class="inline-flex items-center gap-2">
                                                <template x-if="isEarlyCheckIn(row)">
                                                    <button
                                                        type="button"
                                                        @click="openVerifyModal(row)"
                                                        class="px-3 py-1.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                                                    >
                                                        Check-in
                                                    </button>
                                                </template>
                                                <template x-if="!isEarlyCheckIn(row)">
                                                    <form :action="row.verify_url" method="POST">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="px-3 py-1.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                                                        >
                                                            Check-in
                                                        </button>
                                                    </form>
                                                </template>
                                                <button
                                                    type="button"
                                                    @click="openNotaFromRow(row)"
                                                    class="px-3 py-1.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-semibold text-[#0F172A] transition-colors cursor-pointer"
                                                >
                                                    Cetak Nota
                                                </button>
                                            </div>
                                        </template>

                                        <!-- QRIS Active -->
                                        <template x-if="(row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in') && row.metode_bayar === 'QRIS'">
                                            <button
                                                type="button"
                                                @click="openVerifyModal(row)"
                                                class="px-3 py-1.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                                            >
                                                Verifikasi QRIS &amp; Check-in
                                            </button>
                                        </template>

                                        <!-- Manual Cancel Button -->
                                        <template x-if="row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in'">
                                            <form :action="row.cancel_url" method="POST" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?')">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="px-2.5 py-1.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-xs font-semibold text-slate-600 transition-colors cursor-pointer"
                                                >
                                                    Batalkan
                                                </button>
                                            </form>
                                        </template>

                                        <!-- Sudah Check-in -> Cetak Nota -->
                                        <template x-if="row.status_reservasi === 'Sudah Check-in'">
                                            <button
                                                type="button"
                                                @click="openNotaFromRow(row)"
                                                class="px-3 py-1.5 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-semibold text-[#0F172A] transition-colors cursor-pointer"
                                            >
                                                Cetak Nota
                                            </button>
                                        </template>

                                        <!-- Batal Otomatis / Dibatalkan -->
                                        <template x-if="row.status_reservasi === 'Batal Otomatis' || row.status_reservasi === 'Dibatalkan'">
                                            <span class="px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-[11px] font-semibold text-red-700" x-text="row.status_reservasi"></span>
                                        </template>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards -->
        <div x-show="rows.length > 0" class="lg:hidden space-y-3">
            <template x-for="row in rows" :key="'m-' + row.id_reservasi">
                <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <span class="px-2.5 py-1 rounded-lg bg-[#F8FAFC] border border-[#CBD5E1] font-mono text-xs font-bold text-[#0F172A]" x-text="row.kode_reservasi"></span>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-xs font-semibold border"
                            :class="{
                                'bg-amber-50 text-amber-800 border-amber-200': row.status_reservasi === 'Menunggu Check-in',
                                'bg-blue-50 text-[#2563EB] border-blue-200': row.status_reservasi === 'Siap Check-in',
                                'bg-emerald-50 text-emerald-700 border-emerald-200': row.status_reservasi === 'Sudah Check-in',
                                'bg-red-50 text-red-700 border-red-200': row.status_reservasi === 'Batal Otomatis' || row.status_reservasi === 'Dibatalkan'
                            }"
                            x-text="row.status_reservasi"
                        ></span>
                    </div>

                    <div>
                        <p class="text-base font-bold text-[#0F172A]" x-text="row.nama_pelanggan"></p>
                        <p class="text-xs text-slate-500" x-text="row.no_whatsapp"></p>
                    </div>

                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl px-3 py-2 flex items-center justify-between text-xs">
                        <span class="font-bold text-[#0F172A]" x-text="row.nama_unit"></span>
                        <span class="text-slate-600" x-text="row.jadwal_mulai + ' WIB (' + row.durasi_jam + ' Jam)'"></span>
                    </div>

                    <template x-if="row.metode_bayar === 'Cash' && row.status_reservasi === 'Menunggu Check-in'">
                        <div class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 flex items-center justify-between text-xs text-amber-900">
                            <div>
                                <p class="font-bold uppercase">Grace Period Berjalan</p>
                                <p x-text="'Batas Maksimal: ' + row.grace_deadline_label"></p>
                            </div>
                            <span class="text-base font-extrabold text-amber-700 font-mono" x-text="graceRemaining(row)"></span>
                        </div>
                    </template>

                    <template x-if="row.metode_bayar === 'QRIS' && (row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in')">
                        <p class="text-xs font-semibold" :class="row.status_pembayaran === 'Ditolak' ? 'text-red-600' : 'text-[#2563EB]'" x-text="row.status_pembayaran === 'Ditolak' ? 'QRIS Ditolak' : 'Menunggu Verifikasi Kasir'"></p>
                    </template>

                    <div class="flex flex-col gap-2 pt-1">
                        <template x-if="(row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in') && row.metode_bayar === 'Cash' && row.status_pembayaran !== 'Lunas'">
                            <button type="button" @click="openVerifyModal(row)" class="w-full py-2.5 rounded-xl bg-amber-600 text-xs font-semibold text-white">
                                Konfirmasi Bayar Cash
                            </button>
                        </template>
                        <template x-if="(row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in') && row.metode_bayar === 'Cash' && row.status_pembayaran === 'Lunas'">
                            <div class="space-y-2">
                                <template x-if="isEarlyCheckIn(row)">
                                    <button type="button" @click="openVerifyModal(row)" class="w-full py-2.5 rounded-xl bg-[#2563EB] text-xs font-semibold text-white">
                                        Check-in
                                    </button>
                                </template>
                                <template x-if="!isEarlyCheckIn(row)">
                                    <form :action="row.verify_url" method="POST">
                                        @csrf
                                        <button type="submit" class="w-full py-2.5 rounded-xl bg-[#2563EB] text-xs font-semibold text-white">
                                            Check-in
                                        </button>
                                    </form>
                                </template>
                                <button type="button" @click="openNotaFromRow(row)" class="w-full py-2 rounded-xl border border-[#CBD5E1] bg-white text-xs font-semibold text-[#0F172A]">
                                    Cetak Nota
                                </button>
                            </div>
                        </template>
                        <template x-if="(row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in') && row.metode_bayar === 'QRIS'">
                            <button type="button" @click="openVerifyModal(row)" class="w-full py-2.5 rounded-xl bg-[#2563EB] text-xs font-semibold text-white">
                                Verifikasi QRIS &amp; Check-in
                            </button>
                        </template>
                        <template x-if="row.status_reservasi === 'Menunggu Check-in' || row.status_reservasi === 'Siap Check-in'">
                            <form :action="row.cancel_url" method="POST" onsubmit="return confirm('Yakin ingin membatalkan reservasi ini?')">
                                @csrf
                                <button type="submit" class="w-full py-2 rounded-xl border border-[#CBD5E1] text-xs font-semibold text-slate-600">
                                    Batalkan
                                </button>
                            </form>
                        </template>
                        <template x-if="row.status_reservasi === 'Sudah Check-in'">
                            <button type="button" @click="openNotaFromRow(row)" class="w-full py-2.5 rounded-xl border border-[#CBD5E1] bg-white text-xs font-semibold text-[#0F172A]">
                                Cetak Nota
                            </button>
                        </template>
                    </div>
                </div>
            </template>
        </div>

        <!-- SOP Footer Note -->
        <div class="bg-white border border-[#CBD5E1] rounded-2xl px-4 py-3 text-xs text-slate-600 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <p><strong class="text-[#0F172A]">SOP Grace Period:</strong> Pelanggan Cash memiliki toleransi 20 menit dari jadwal slot. Jika lewat tanpa check-in, sistem otomatis membatalkan dan melepas unit menjadi 'Tersedia'.</p>
            <span class="font-semibold text-[#0F172A] shrink-0" x-text="'Menampilkan ' + rows.length + ' reservasi'"></span>
        </div>

        <!-- Modal UI-09: Verifikasi Pembayaran Online / Cash -->
        <div
            x-show="verifyModalOpen && selectedRow"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @keydown.escape.window="verifyModalOpen = false"
        >
            <div class="bg-white border border-[#CBD5E1] rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.outside="verifyModalOpen = false">
                <div class="px-5 py-4 border-b border-[#CBD5E1] flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2 min-w-0">
                        <h2 class="text-sm sm:text-base font-bold text-[#0F172A] truncate" x-text="selectedRow?.metode_bayar === 'Cash' ? (selectedRow?.status_pembayaran === 'Lunas' ? 'Konfirmasi Check-in' : 'Konfirmasi Pembayaran Cash') : 'Verifikasi Pembayaran Online'"></h2>
                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#2563EB] font-mono text-xs font-bold whitespace-nowrap shrink-0" x-text="selectedRow?.kode_reservasi"></span>
                    </div>
                    <button type="button" @click="verifyModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] flex items-center justify-center text-slate-500 hover:bg-slate-50 cursor-pointer shrink-0">&times;</button>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Summary Card -->
                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Pelanggan</span>
                            <span class="font-semibold text-[#0F172A] text-right" x-text="selectedRow?.nama_pelanggan + ' (' + selectedRow?.no_whatsapp + ')'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Unit</span>
                            <span class="font-semibold text-[#0F172A] text-right" x-text="selectedRow?.nama_unit + ' • ' + selectedRow?.jadwal_mulai + '–' + selectedRow?.jadwal_selesai + ' WIB (' + selectedRow?.durasi_jam + ' Jam)'"></span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-slate-500">Metode</span>
                            <span class="font-bold text-[#0F172A]" x-text="selectedRow?.metode_bayar"></span>
                        </div>
                        <div class="pt-2 border-t border-[#CBD5E1] flex justify-between items-center">
                            <span class="font-bold text-[#0F172A]">Total</span>
                            <span class="text-xl font-extrabold text-[#2563EB]" x-text="formatRupiah(selectedRow?.jumlah_bayar)"></span>
                        </div>
                    </div>

                    <!-- QRIS Preview -->
                    <template x-if="selectedRow?.metode_bayar === 'QRIS'">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#0F172A]">Bukti Pembayaran Online</span>
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border"
                                    :class="selectedRow?.status_pembayaran === 'Ditolak' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-amber-50 text-amber-800 border-amber-200'"
                                    x-text="selectedRow?.status_pembayaran === 'Ditolak' ? 'QRIS Ditolak' : 'Menunggu Verifikasi Kasir'"
                                ></span>
                            </div>

                            <div class="border border-dashed border-[#CBD5E1] rounded-xl p-4 text-center bg-[#F8FAFC]">
                                <template x-if="selectedRow?.bukti_bayar_url">
                                    <div class="space-y-2">
                                        <img
                                            :src="selectedRow.bukti_bayar_url"
                                            alt="Bukti Transfer QRIS"
                                            @click="openLightbox(selectedRow.bukti_bayar_url)"
                                            class="max-h-44 mx-auto rounded-lg border border-[#CBD5E1] cursor-zoom-in object-contain"
                                        >
                                        <button
                                            type="button"
                                            @click="openLightbox(selectedRow.bukti_bayar_url)"
                                            class="text-xs font-semibold text-[#2563EB] hover:underline cursor-pointer"
                                        >
                                            Klik untuk perbesar struk
                                        </button>
                                    </div>
                                </template>
                                <template x-if="!selectedRow?.bukti_bayar_url">
                                    <p class="text-xs text-slate-500 py-4">Tidak ada gambar bukti transfer yang diunggah.</p>
                                </template>
                            </div>
                        </div>
                    </template>

                    <!-- Cash Info -->
                    <template x-if="selectedRow?.metode_bayar === 'Cash' && selectedRow?.status_pembayaran !== 'Lunas'">
                        <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900">
                            <strong>Pelunasan Tunai di Kasir:</strong> Pastikan pelanggan telah menyerahkan uang tunai sebesar <strong x-text="formatRupiah(selectedRow?.jumlah_bayar)"></strong> sebelum menekan tombol Konfirmasi Bayar Cash. Setelah pembayaran lunas, pelanggan baru dapat melakukan check-in.
                        </div>
                    </template>

                    <!-- Early Check-in Confirmation -->
                    <template x-if="(selectedRow?.metode_bayar !== 'Cash' || selectedRow?.status_pembayaran === 'Lunas') && isEarlyCheckIn(selectedRow)">
                        <div class="rounded-xl bg-amber-50 border border-amber-300 p-3.5 space-y-2.5 text-xs text-amber-950">
                            <p class="font-bold text-amber-900">Jadwal Booking Belum Dimulai (Lebih Awal)</p>
                            <p>
                                Jadwal booking pelanggan ini adalah <strong x-text="selectedRow?.tanggal_booking + ', ' + selectedRow?.jadwal_mulai + ' WIB'"></strong>.
                                Apakah Anda yakin ingin memajukan &amp; memindahkan jadwal check-in ke waktu sekarang? Sistem akan memeriksa bentrok jadwal dan jam tutup operasional (17.00 WIB).
                            </p>
                            <label class="flex items-start gap-2 cursor-pointer font-semibold text-amber-900 pt-1">
                                <input type="checkbox" x-model="confirmReschedule" class="mt-0.5 rounded border-amber-400 text-[#2563EB] focus:ring-[#2563EB]">
                                <span>Ya, saya yakin ingin memajukan jadwal check-in ini</span>
                            </label>
                        </div>
                    </template>
                </div>

                <!-- Footer Actions -->
                <div class="px-5 py-4 border-t border-[#CBD5E1] bg-[#F8FAFC] flex items-center justify-end gap-2.5">
                    <template x-if="selectedRow?.metode_bayar === 'QRIS'">
                        <form :action="selectedRow?.reject_url" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="px-4 py-2 rounded-xl border border-red-300 bg-white hover:bg-red-50 text-xs sm:text-sm font-semibold text-red-700 transition-colors cursor-pointer"
                            >
                                &times; Tolak
                            </button>
                        </form>
                    </template>

                    <template x-if="selectedRow?.metode_bayar === 'Cash' && selectedRow?.status_pembayaran !== 'Lunas'">
                        <form :action="selectedRow?.confirm_cash_url" method="POST">
                            @csrf
                            <button
                                type="submit"
                                class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-xs sm:text-sm font-semibold text-white transition-colors cursor-pointer"
                            >
                                Konfirmasi Bayar Cash
                            </button>
                        </form>
                    </template>

                    <template x-if="selectedRow?.metode_bayar !== 'Cash' || selectedRow?.status_pembayaran === 'Lunas'">
                        <form :action="selectedRow?.verify_url" method="POST">
                            @csrf
                            <input type="hidden" name="confirm_reschedule" :value="confirmReschedule ? '1' : '0'">
                            <button
                                type="submit"
                                :disabled="isEarlyCheckIn(selectedRow) && !confirmReschedule"
                                :class="isEarlyCheckIn(selectedRow) && !confirmReschedule ? 'opacity-50 cursor-not-allowed' : 'hover:bg-blue-700 cursor-pointer'"
                                class="px-4 py-2 rounded-xl bg-[#2563EB] text-xs sm:text-sm font-semibold text-white transition-colors"
                                x-text="isEarlyCheckIn(selectedRow) ? 'Majukan & Check-in' : (selectedRow?.metode_bayar === 'Cash' ? 'Check-in' : 'Verifikasi & Cetak Nota')"
                            ></button>
                        </form>
                    </template>
                </div>
            </div>
        </div>

        <!-- Lightbox for QRIS Proof -->
        <div
            x-show="lightboxOpen"
            x-cloak
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/80 p-4"
            @click="lightboxOpen = false"
        >
            <img :src="lightboxUrl" alt="Pratinjau Bukti QRIS" class="max-w-full max-h-[85vh] rounded-xl shadow-2xl border border-white/20">
        </div>

        <!-- Modal UI-10: Cetak Nota (Hanya Status Lunas) -->
        <div
            x-show="notaModalOpen && activeNota && activeNota.status_pembayaran === 'Lunas'"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @keydown.escape.window="notaModalOpen = false"
        >
            <div class="bg-white border border-[#CBD5E1] rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.outside="notaModalOpen = false">
                <div class="px-5 py-4 border-b border-[#CBD5E1] flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-xs font-bold">&#10003;</span>
                        <h2 class="text-base font-bold text-[#0F172A]">Cetak Nota</h2>
                    </div>
                    <button type="button" @click="notaModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] flex items-center justify-center text-slate-500 hover:bg-slate-50 cursor-pointer">&times;</button>
                </div>

                <div class="p-5">
                    <div id="nota-print-area" class="border border-dashed border-[#CBD5E1] rounded-xl p-5 space-y-3 text-sm bg-white">
                        <div class="text-center pb-3 border-b border-dashed border-[#CBD5E1]">
                            <p class="text-base font-extrabold tracking-wide text-[#0F172A]">RENTAL PS MPOK</p>
                            <p class="text-xs text-slate-500">Duri Kosambi, Cengkareng</p>
                        </div>

                        <div class="space-y-2 text-xs sm:text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-500">No. Nota</span>
                                <span class="font-mono font-bold text-[#0F172A]" x-text="activeNota?.no_nota"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Tanggal</span>
                                <span class="font-semibold text-[#0F172A]" x-text="activeNota?.tanggal_bayar_label"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Kasir</span>
                                <span class="font-semibold text-[#0F172A]" x-text="activeNota?.kasir_nama"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Pelanggan</span>
                                <span class="font-semibold text-[#0F172A]" x-text="activeNota?.nama_pelanggan"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Layanan</span>
                                <span class="font-semibold text-[#0F172A]" x-text="activeNota?.layanan"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Metode</span>
                                <span class="font-semibold text-[#0F172A]" x-text="activeNota?.metode_bayar"></span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-slate-500">Status</span>
                                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold text-xs uppercase">LUNAS</span>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-dashed border-[#CBD5E1] flex items-center justify-between">
                            <span class="font-bold text-[#0F172A]">TOTAL BAYAR:</span>
                            <span class="text-lg font-extrabold text-[#0F172A]" x-text="formatRupiah(activeNota?.jumlah_bayar)"></span>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-4 border-t border-[#CBD5E1] bg-[#F8FAFC] flex items-center justify-end gap-2.5">
                    <a
                        :href="activeNota?.nota_pdf_url"
                        class="px-4 py-2 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs sm:text-sm font-semibold text-[#0F172A] transition-colors"
                    >
                        Simpan PDF
                    </a>
                    <button
                        type="button"
                        onclick="window.print()"
                        class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs sm:text-sm font-semibold text-white transition-colors cursor-pointer"
                    >
                        Cetak Nota
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
