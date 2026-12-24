@extends('layouts.dashboard')

@section('title', 'Entry Durasi & Sisa Waktu')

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
            data: @js($initialData),
            activeTab: 'Semua',
            nowMs: Date.now(),
            walkInModalOpen: false,
            extendModalOpen: false,
            stopEarlyModalOpen: false,
            resumeModalOpen: false,
            notaModalOpen: {{ $initialNotaJson ? 'true' : 'false' }},
            activeNota: @js($initialNotaJson),
            walkInUnitId: null,
            walkInDurasi: 1,
            walkInMetode: 'Cash',
            extendUnit: null,
            extendMenit: 60,
            extendMetode: 'Cash',
            stopUnit: null,
            resumeSession: null,
            resumeUnitId: null,
            init() {
                setInterval(() => {
                    this.nowMs = Date.now();
                }, 1000);
                setInterval(() => this.pollStatus(), 2000);
            },
            async pollStatus() {
                try {
                    const res = await fetch(@js(route('dashboard.durasi.status')), {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    });
                    if (res.ok) {
                        this.data = await res.json();
                    }
                } catch (e) {
                    // Silent retry on next tick
                }
            },
            get filteredUnits() {
                if (this.activeTab === 'Semua') return this.data.units;
                if (this.activeTab === 'Digunakan') return this.data.units.filter(u => u.status_unit === 'Sedang Digunakan');
                return this.data.units.filter(u => u.status_unit === this.activeTab);
            },
            get availableUnits() {
                return this.data.units.filter(u => u.status_unit === 'Tersedia');
            },
            get selectedWalkInUnit() {
                return this.data.units.find(u => Number(u.id_unit) === Number(this.walkInUnitId)) || this.availableUnits[0] || this.data.units[0];
            },
            formatCountdown(endIso) {
                if (!endIso) return '00:00:00';
                const diffSec = Math.max(0, Math.floor((new Date(endIso).getTime() - this.nowMs) / 1000));
                const hrs = String(Math.floor(diffSec / 3600)).padStart(2, '0');
                const mins = String(Math.floor((diffSec % 3600) / 60)).padStart(2, '0');
                const secs = String(diffSec % 60).padStart(2, '0');
                return hrs + ':' + mins + ':' + secs;
            },
            remainingMinutesLive(endIso) {
                if (!endIso) return 0;
                return Math.max(0, Math.ceil((new Date(endIso).getTime() - this.nowMs) / 60000));
            },
            graceRemaining(iso) {
                if (!iso) return '00:00';
                const diffSec = Math.max(0, Math.floor((new Date(iso).getTime() - this.nowMs) / 1000));
                const mins = String(Math.floor(diffSec / 60)).padStart(2, '0');
                const secs = String(diffSec % 60).padStart(2, '0');
                return mins + ':' + secs;
            },
            openWalkIn(unit = null) {
                this.walkInUnitId = unit ? unit.id_unit : (this.availableUnits[0]?.id_unit || null);
                this.walkInDurasi = 1;
                this.walkInMetode = 'Cash';
                this.walkInModalOpen = true;
            },
            openExtend(unit) {
                this.extendUnit = unit;
                this.extendMenit = 60;
                this.extendMetode = 'Cash';
                this.extendModalOpen = true;
            },
            openStopEarly(unit) {
                this.stopUnit = unit;
                this.stopEarlyModalOpen = true;
            },
            openResume(saved) {
                this.resumeSession = saved;
                this.resumeUnitId = this.availableUnits[0]?.id_unit || null;
                this.resumeModalOpen = true;
            },
            openNota(nota) {
                if (!nota || nota.status_pembayaran !== 'Lunas') return;
                this.activeNota = nota;
                this.notaModalOpen = true;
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
                <h1 class="text-2xl font-bold text-[#0F172A]">Entry Durasi dan Sisa Waktu</h1>
                <p class="text-sm text-slate-600 mt-0.5">Monitoring status stasiun rental PS3, kelola sesi bermain, penambahan durasi, dan penyelesaian sesi secara real-time.</p>
            </div>
            <button
                type="button"
                @click="openWalkIn()"
                :disabled="availableUnits.length === 0"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-sm font-semibold text-white shadow-xs transition-colors cursor-pointer shrink-0"
            >
                <span>+ Mulai Walk-in</span>
            </button>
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
        @if ($errors->any())
            <div class="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- 4 Kartu KPI Dinamis (Tanpa Angka Omzet Keuangan) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Unit Aktif</p>
                <p class="mt-2 text-2xl font-extrabold text-[#2563EB]">
                    <span x-text="data.kpi.aktif"></span>
                    <span class="text-sm font-semibold text-slate-500">/ <span x-text="data.kpi.total_units"></span> Stasiun</span>
                </p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tersedia</p>
                <p class="mt-2 text-2xl font-extrabold text-emerald-600">
                    <span x-text="data.kpi.tersedia"></span>
                    <span class="text-sm font-semibold text-[#0F172A]">Siap Walk-in</span>
                </p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Grace Period</p>
                <p class="mt-2 text-2xl font-extrabold text-amber-600">
                    <span x-text="data.kpi.grace_period"></span>
                    <span class="text-sm font-semibold text-[#0F172A]">Aktif</span>
                </p>
            </div>

            <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-5 shadow-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Booking</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0F172A]">
                    <span x-text="data.kpi.total_booking"></span>
                    <span class="text-sm font-semibold text-slate-500">Hari Ini</span>
                </p>
            </div>
        </div>

        <!-- Tab Filter Status Unit -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="activeTab = 'Semua'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-colors cursor-pointer"
                    :class="activeTab === 'Semua' ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-slate-50'"
                >
                    Semua (<span x-text="data.kpi.total_units"></span>)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'Digunakan'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-colors cursor-pointer"
                    :class="activeTab === 'Digunakan' ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-slate-50'"
                >
                    Digunakan (<span x-text="data.kpi.aktif"></span>)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'Tersedia'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-colors cursor-pointer"
                    :class="activeTab === 'Tersedia' ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-slate-50'"
                >
                    Tersedia (<span x-text="data.kpi.tersedia"></span>)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'Dipesan'"
                    class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold border transition-colors cursor-pointer"
                    :class="activeTab === 'Dipesan' ? 'bg-[#2563EB] text-white border-[#2563EB]' : 'bg-white text-[#0F172A] border-[#CBD5E1] hover:bg-slate-50'"
                >
                    Dipesan (<span x-text="data.kpi.dipesan"></span>)
                </button>
            </div>

            <span class="text-xs text-slate-400">Sinkron otomatis: <span x-text="data.updated_at"></span></span>
        </div>

        <!-- Grid Kartu Monitoring Unit PS -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <template x-for="unit in filteredUnits" :key="unit.id_unit">
                <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-4">
                    <!-- Card Header -->
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-lg font-bold text-[#0F172A]" x-text="unit.nama_unit"></h2>
                                <template x-if="unit.status_unit === 'Dipesan' && unit.booking">
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 border border-[#CBD5E1] font-mono text-[11px] font-bold text-slate-700" x-text="unit.booking.kode_reservasi"></span>
                                </template>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="unit.jenis_unit"></p>
                        </div>

                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border shrink-0"
                            :class="{
                                'bg-emerald-50 text-emerald-700 border-emerald-200': unit.status_unit === 'Tersedia',
                                'bg-amber-50 text-amber-800 border-amber-200': unit.status_unit === 'Dipesan',
                                'bg-red-50 text-red-700 border-red-200': unit.status_unit === 'Sedang Digunakan',
                            }"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full"
                                :class="{
                                    'bg-emerald-500': unit.status_unit === 'Tersedia',
                                    'bg-amber-500': unit.status_unit === 'Dipesan',
                                    'bg-red-500': unit.status_unit === 'Sedang Digunakan',
                                }"
                            ></span>
                            <span x-text="unit.status_unit"></span>
                        </span>
                    </div>

                    <!-- STATE 1: TERSEDIA -->
                    <template x-if="unit.status_unit === 'Tersedia'">
                        <div class="space-y-4">
                            <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-3.5 space-y-2 text-xs sm:text-sm">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Tarif Standar</span>
                                    <span class="font-bold text-[#0F172A]" x-text="unit.tarif_label"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Hardware</span>
                                    <span class="font-semibold text-[#2563EB]">2 Stick Wireless Aktif</span>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="openWalkIn(unit)"
                                class="w-full py-2.5 px-4 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors cursor-pointer"
                            >
                                + Mulai Walk-in
                            </button>
                        </div>
                    </template>

                    <!-- STATE 2: SEDANG DIGUNAKAN -->
                    <template x-if="unit.status_unit === 'Sedang Digunakan' && unit.sesi">
                        <div class="space-y-3.5">
                            <!-- Live Countdown Box -->
                            <div class="bg-blue-50/70 border border-blue-200 rounded-xl p-4 text-center space-y-1">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sisa Waktu Bermain</p>
                                <p class="text-3xl font-extrabold font-mono text-[#2563EB] tracking-tight" x-text="formatCountdown(unit.sesi.end_iso)"></p>
                                <p class="text-xs text-slate-600" x-text="'Mulai ' + unit.sesi.mulai_label + ' • Estimasi selesai ' + unit.sesi.selesai_label"></p>
                            </div>

                            <!-- Session Details -->
                            <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-3 space-y-1.5 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Pelanggan</span>
                                    <span class="font-bold text-[#0F172A]" x-text="unit.sesi.nama_pelanggan"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Durasi Total</span>
                                    <span class="font-semibold text-[#0F172A]" x-text="unit.sesi.durasi_menit + ' menit'"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Pembayaran</span>
                                    <span class="font-bold text-emerald-700" x-text="unit.sesi.pembayaran_label || ('Lunas ' + unit.sesi.metode_bayar)"></span>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    @click="openExtend(unit)"
                                    class="py-2 px-3 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs font-semibold text-white transition-colors cursor-pointer"
                                >
                                    + Tambah Waktu
                                </button>
                                <button
                                    type="button"
                                    @click="openStopEarly(unit)"
                                    class="py-2 px-3 rounded-xl border border-[#CBD5E1] bg-white hover:bg-red-50 hover:border-red-300 hover:text-red-700 text-xs font-semibold text-[#0F172A] transition-colors cursor-pointer"
                                >
                                    Stop Awal
                                </button>

                                <form :action="unit.sesi.finish_url" method="POST">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="w-full py-2 px-3 rounded-xl border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 text-xs font-semibold text-emerald-800 transition-colors cursor-pointer"
                                    >
                                        Selesaikan Sesi
                                    </button>
                                </form>

                                <button
                                    type="button"
                                    x-show="unit.sesi.nota"
                                    @click="openNota(unit.sesi.nota)"
                                    class="py-2 px-3 rounded-xl border border-[#CBD5E1] bg-white hover:bg-slate-50 text-xs font-semibold text-[#0F172A] transition-colors cursor-pointer"
                                >
                                    Cetak Nota
                                </button>
                            </div>
                        </div>
                    </template>

                    <!-- STATE 3: DIPESAN -->
                    <template x-if="unit.status_unit === 'Dipesan' && unit.booking">
                        <div class="space-y-3.5">
                            <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-3 space-y-1.5 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Pemesan</span>
                                    <span class="font-bold text-[#0F172A]" x-text="unit.booking.nama_pelanggan"></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">Jadwal Slot</span>
                                    <span class="font-semibold text-[#0F172A]" x-text="unit.booking.jadwal_label"></span>
                                </div>
                            </div>

                            <!-- Cash Grace Period vs QRIS Badge -->
                            <template x-if="unit.booking.metode_bayar === 'Cash'">
                                <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 flex items-center justify-between text-xs text-amber-900">
                                    <div>
                                        <p class="font-bold">Grace Period: <span x-text="graceRemaining(unit.booking.grace_deadline_iso)"></span></p>
                                        <p class="text-[11px]" x-text="'Batas check-in ' + unit.booking.grace_deadline_label"></p>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-amber-200 text-[10px] font-bold uppercase">Cash</span>
                                </div>
                            </template>

                            <template x-if="unit.booking.metode_bayar === 'QRIS'">
                                <div class="rounded-xl bg-blue-50 border border-blue-200 px-3.5 py-2.5 flex items-center justify-between text-xs text-blue-900">
                                    <span class="font-semibold" x-text="unit.booking.status_pembayaran === 'Ditolak' ? 'QRIS Ditolak' : 'Menunggu Verifikasi QRIS'"></span>
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-blue-200 text-[10px] font-bold uppercase">QRIS</span>
                                </div>
                            </template>

                            <a
                                :href="unit.booking.check_in_url"
                                class="w-full inline-flex items-center justify-center gap-1.5 py-2.5 px-4 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-xs sm:text-sm font-semibold text-white transition-colors"
                            >
                                <span>Check-in Sekarang</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        <!-- Panel Daftar Sisa Waktu Tersimpan (UI-05 / UC-06 4c) -->
        <div class="bg-white border border-[#CBD5E1] rounded-2xl shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-[#CBD5E1] flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-[#F8FAFC]">
                <div>
                    <h2 class="text-base font-bold text-[#0F172A]">Sisa Waktu Tersimpan</h2>
                    <p class="text-xs text-slate-500">Daftar pelanggan yang berhenti lebih awal. Sisa waktu hanya dapat dilanjutkan satu kali pada unit berstatus Tersedia tanpa pembayaran ulang.</p>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#2563EB] border border-blue-200 shrink-0 self-start sm:self-center">
                    <span x-text="data.saved_sessions.length"></span>&nbsp;Tersimpan
                </span>
            </div>

            <template x-if="data.saved_sessions.length === 0">
                <div class="px-5 py-8 text-center text-sm text-slate-500">
                    Belum ada sisa waktu bermain yang tersimpan.
                </div>
            </template>

            <template x-if="data.saved_sessions.length > 0">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-[#F8FAFC] text-[11px] uppercase tracking-wider text-slate-500 border-b border-[#CBD5E1]">
                            <tr>
                                <th class="px-5 py-3 font-bold">Pelanggan</th>
                                <th class="px-5 py-3 font-bold">Unit Asal</th>
                                <th class="px-5 py-3 font-bold">Sisa Waktu</th>
                                <th class="px-5 py-3 font-bold">Berhenti Awal</th>
                                <th class="px-5 py-3 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#CBD5E1]/60">
                            <template x-for="saved in data.saved_sessions" :key="'saved-' + saved.id_sesi">
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-[#0F172A]" x-text="saved.nama_pelanggan"></p>
                                        <p class="text-xs text-slate-500" x-text="saved.no_whatsapp"></p>
                                    </td>
                                    <td class="px-5 py-3.5 text-slate-700 font-medium" x-text="saved.unit_asal"></td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200" x-text="saved.sisa_menit + ' menit'"></span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600" x-text="saved.berhenti_label"></td>
                                    <td class="px-5 py-3.5 text-right">
                                        <button
                                            type="button"
                                            @click="openResume(saved)"
                                            :disabled="availableUnits.length === 0"
                                            class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-xs font-semibold text-white transition-colors cursor-pointer"
                                        >
                                            Lanjutkan Sesi
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>

        <!-- MODAL 1: Mulai Walk-in -->
        <div
            x-show="walkInModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @keydown.escape.window="walkInModalOpen = false"
        >
            <div class="bg-white border border-[#CBD5E1] rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.outside="walkInModalOpen = false">
                <div class="px-5 py-4 border-b border-[#CBD5E1] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#0F172A]">Mulai Sesi Walk-in</h2>
                    <button type="button" @click="walkInModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] text-slate-500 hover:bg-slate-50 cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('dashboard.durasi.walk-in') }}" class="p-5 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Unit PS3 *</label>
                        <select name="id_unit" x-model="walkInUnitId" required class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3 py-2.5 text-sm font-medium text-[#0F172A]">
                            <template x-for="u in availableUnits" :key="'wi-' + u.id_unit">
                                <option :value="u.id_unit" x-text="u.nama_unit + ' (' + u.tarif_label + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Nama Pelanggan *</label>
                        <input type="text" name="nama_pelanggan" required placeholder="Masukkan nama pelanggan" class="w-full rounded-xl border border-[#CBD5E1] px-3.5 py-2.5 text-sm text-[#0F172A]">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">No. WA (Opsional)</label>
                            <input type="tel" name="no_whatsapp" placeholder="0812..." class="w-full rounded-xl border border-[#CBD5E1] px-3 py-2.5 text-sm text-[#0F172A]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Durasi (Jam) *</label>
                            <input type="number" name="durasi_jam" x-model.number="walkInDurasi" min="1" max="12" required class="w-full rounded-xl border border-[#CBD5E1] px-3 py-2.5 text-sm font-bold text-[#0F172A]">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Metode Bayar *</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer" :class="walkInMetode === 'Cash' ? 'border-[#2563EB] bg-blue-50/50' : 'border-[#CBD5E1]'">
                                <input type="radio" name="metode_bayar" value="Cash" x-model="walkInMetode">
                                <span class="text-sm font-semibold">Cash</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer" :class="walkInMetode === 'QRIS' ? 'border-[#2563EB] bg-blue-50/50' : 'border-[#CBD5E1]'">
                                <input type="radio" name="metode_bayar" value="QRIS" x-model="walkInMetode">
                                <span class="text-sm font-semibold">QRIS</span>
                            </label>
                        </div>
                    </div>

                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-3.5 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-slate-500">Total Bayar</span>
                        <span class="text-xl font-extrabold text-[#2563EB]" x-text="formatRupiah((walkInDurasi || 0) * (selectedWalkInUnit?.tarif_per_jam || 5000))"></span>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="walkInModalOpen = false" class="px-4 py-2 rounded-xl border border-[#CBD5E1] text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white cursor-pointer">Mulai &amp; Cetak Nota</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 2: Tambah Waktu -->
        <div
            x-show="extendModalOpen && extendUnit && extendUnit.sesi"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @keydown.escape.window="extendModalOpen = false"
        >
            <div class="bg-white border border-[#CBD5E1] rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.outside="extendModalOpen = false">
                <div class="px-5 py-4 border-b border-[#CBD5E1] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#0F172A]">Tambah Waktu &mdash; <span x-text="extendUnit?.nama_unit"></span></h2>
                    <button type="button" @click="extendModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] text-slate-500 hover:bg-slate-50 cursor-pointer">&times;</button>
                </div>

                <form :action="extendUnit?.sesi?.extend_url" method="POST" class="p-5 space-y-4">
                    @csrf

                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-3 text-xs space-y-1">
                        <p><span class="text-slate-500">Pelanggan:</span> <strong x-text="extendUnit?.sesi?.nama_pelanggan"></strong></p>
                        <p><span class="text-slate-500">Estimasi Selesai Saat Ini:</span> <strong x-text="extendUnit?.sesi?.selesai_label"></strong></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Tambahan Durasi (Menit) *</label>
                        <div class="grid grid-cols-3 gap-2 mb-2">
                            <button type="button" @click="extendMenit = 30" class="py-1.5 rounded-lg border text-xs font-semibold cursor-pointer" :class="extendMenit === 30 ? 'bg-blue-50 border-[#2563EB] text-[#2563EB]' : 'border-[#CBD5E1]'">+30 Menit</button>
                            <button type="button" @click="extendMenit = 60" class="py-1.5 rounded-lg border text-xs font-semibold cursor-pointer" :class="extendMenit === 60 ? 'bg-blue-50 border-[#2563EB] text-[#2563EB]' : 'border-[#CBD5E1]'">+1 Jam (60m)</button>
                            <button type="button" @click="extendMenit = 120" class="py-1.5 rounded-lg border text-xs font-semibold cursor-pointer" :class="extendMenit === 120 ? 'bg-blue-50 border-[#2563EB] text-[#2563EB]' : 'border-[#CBD5E1]'">+2 Jam (120m)</button>
                        </div>
                        <input type="number" name="tambahan_menit" x-model.number="extendMenit" min="1" required class="w-full rounded-xl border border-[#CBD5E1] px-3.5 py-2.5 text-sm font-bold text-[#0F172A]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Metode Bayar *</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer" :class="extendMetode === 'Cash' ? 'border-[#2563EB] bg-blue-50/50' : 'border-[#CBD5E1]'">
                                <input type="radio" name="metode_bayar" value="Cash" x-model="extendMetode">
                                <span class="text-sm font-semibold">Cash</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer" :class="extendMetode === 'QRIS' ? 'border-[#2563EB] bg-blue-50/50' : 'border-[#CBD5E1]'">
                                <input type="radio" name="metode_bayar" value="QRIS" x-model="extendMetode">
                                <span class="text-sm font-semibold">QRIS</span>
                            </label>
                        </div>
                    </div>

                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-3.5 flex items-center justify-between">
                        <span class="text-xs font-bold uppercase text-slate-500">Biaya Tambahan</span>
                        <span class="text-xl font-extrabold text-[#2563EB]" x-text="formatRupiah(Math.round(((extendMenit || 0) / 60) * (extendUnit?.tarif_per_jam || 5000)))"></span>
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="extendModalOpen = false" class="px-4 py-2 rounded-xl border border-[#CBD5E1] text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white cursor-pointer">Tambah &amp; Cetak Nota</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 3: Konfirmasi Stop Awal -->
        <div
            x-show="stopEarlyModalOpen && stopUnit && stopUnit.sesi"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @keydown.escape.window="stopEarlyModalOpen = false"
        >
            <div class="bg-white border border-[#CBD5E1] rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.outside="stopEarlyModalOpen = false">
                <div class="px-5 py-4 border-b border-[#CBD5E1] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#0F172A]">Konfirmasi Stop Awal</h2>
                    <button type="button" @click="stopEarlyModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] text-slate-500 hover:bg-slate-50 cursor-pointer">&times;</button>
                </div>

                <form :action="stopUnit?.sesi?.stop_early_url" method="POST" class="p-5 space-y-4">
                    @csrf
                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Unit PS</span>
                            <span class="font-bold text-[#0F172A]" x-text="stopUnit?.nama_unit"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama Pelanggan</span>
                            <span class="font-bold text-[#0F172A]" x-text="stopUnit?.sesi?.nama_pelanggan"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Estimasi Sisa Waktu</span>
                            <span class="font-bold text-[#2563EB]" x-text="remainingMinutesLive(stopUnit?.sesi?.end_iso) + ' menit'"></span>
                        </div>
                    </div>

                    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-900">
                        <strong>Catatan:</strong> Sisa waktu disimpan tanpa refund. Unit akan langsung dikembalikan ke status <strong>Tersedia</strong>.
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" @click="stopEarlyModalOpen = false" class="px-4 py-2 rounded-xl border border-[#CBD5E1] text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-sm font-semibold text-white cursor-pointer">Ya, Stop Awal</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 5: Lanjutkan Sesi dari Sisa Waktu -->
        <div
            x-show="resumeModalOpen && resumeSession"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4"
            @keydown.escape.window="resumeModalOpen = false"
        >
            <div class="bg-white border border-[#CBD5E1] rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.outside="resumeModalOpen = false">
                <div class="px-5 py-4 border-b border-[#CBD5E1] flex items-center justify-between">
                    <h2 class="text-base font-bold text-[#0F172A]">Lanjutkan Sesi dari Sisa Waktu</h2>
                    <button type="button" @click="resumeModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] text-slate-500 hover:bg-slate-50 cursor-pointer">&times;</button>
                </div>

                <form :action="resumeSession?.resume_url" method="POST" class="p-5 space-y-4">
                    @csrf

                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Nama Pelanggan</span>
                            <span class="font-bold text-[#0F172A]" x-text="resumeSession?.nama_pelanggan"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Unit Asal</span>
                            <span class="font-semibold text-[#0F172A]" x-text="resumeSession?.unit_asal"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Sisa Waktu</span>
                            <span class="font-bold text-[#2563EB]" x-text="(resumeSession?.sisa_menit || 0) + ' menit'"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Pilih Unit PS3 Tujuan *</label>
                        <select name="id_unit" x-model="resumeUnitId" required class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3 py-2.5 text-sm font-medium text-[#0F172A]">
                            <template x-for="u in availableUnits" :key="'rs-' + u.id_unit">
                                <option :value="u.id_unit" x-text="u.nama_unit + ' — Tersedia'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900">
                        <strong>Tanpa Pembayaran Ulang:</strong> Sisa waktu akan langsung digunakan untuk memulai sesi baru dan tidak dapat diklaim ulang.
                    </div>

                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" @click="resumeModalOpen = false" class="px-4 py-2 rounded-xl border border-[#CBD5E1] text-sm font-semibold text-slate-600 cursor-pointer">Batal</button>
                        <button type="submit" :disabled="availableUnits.length === 0" class="px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-blue-700 disabled:bg-slate-300 text-sm font-semibold text-white cursor-pointer">Mulai Lanjutkan Sesi</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL 4: Cetak Nota (UI-10, Hanya Status Lunas) -->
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
                    <button type="button" @click="notaModalOpen = false" class="w-8 h-8 rounded-lg border border-[#CBD5E1] text-slate-500 hover:bg-slate-50 cursor-pointer">&times;</button>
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
