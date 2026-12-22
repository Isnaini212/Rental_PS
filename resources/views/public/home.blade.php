@extends('layouts.public')

@section('title', 'Lihat Ketersediaan Unit — Rental PS Mpok')

@section('content')
    <div
        x-data="{
            data: @js($initialData),
            selectedDate: @js($initialData['tanggal']),
            hasError: false,
            isLoading: false,
            openMobileUnit: @js($initialData['units'][0]['id_unit'] ?? null),
            timer: null,
            init() {
                this.timer = setInterval(() => this.fetchStatus(), 2000);
            },
            async fetchStatus() {
                try {
                    const url = new URL(@js(route('api.public.units-status')), window.location.origin);
                    if (this.selectedDate) {
                        url.searchParams.set('tanggal', this.selectedDate);
                    }
                    const response = await fetch(url.toString(), {
                        headers: { 'Accept': 'application/json' },
                        cache: 'no-store'
                    });
                    if (!response.ok) {
                        throw new Error('HTTP ' + response.status);
                    }
                    this.data = await response.json();
                    this.hasError = false;
                } catch (e) {
                    this.hasError = true;
                } finally {
                    this.isLoading = false;
                }
            },
            manualReload() {
                this.isLoading = true;
                this.fetchStatus();
            },
            changeDate() {
                this.isLoading = true;
                this.fetchStatus();
            }
        }"
        class="space-y-14 pb-8"
    >
        <!-- Error Banner when polling fails -->
        <div x-show="hasError" x-cloak class="bg-red-50 border-b border-red-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3 text-sm text-red-800">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span>Koneksi ke server terputus. Pembaruan otomatis tertunda.</span>
                </div>
                <button
                    type="button"
                    @click="manualReload()"
                    class="px-3.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold transition-colors cursor-pointer"
                >
                    Muat Ulang
                </button>
            </div>
        </div>

        <!-- Hero Section -->
        <section class="pt-10 sm:pt-14 px-4 sm:px-6">
            <div class="max-w-4xl mx-auto text-center space-y-5">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold tracking-wide uppercase">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>LIVE REAL-TIME</span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-[#0F172A]">
                    Rental &amp; Booking PS3 <span class="text-[#2563EB]">Tanpa Antre</span>
                </h1>

                <p class="text-sm sm:text-base text-slate-600 max-w-2xl mx-auto">
                    Cek unit kosong secara real-time, klik unit yang tersedia, dan booking langsung tanpa perlu login.
                </p>

                <!-- Info Bar -->
                <div class="pt-2 flex justify-center">
                    <div class="inline-flex flex-col sm:flex-row items-stretch sm:items-center divide-y sm:divide-y-0 sm:divide-x divide-[#CBD5E1] bg-white border border-[#CBD5E1] rounded-2xl shadow-xs text-xs sm:text-sm font-medium text-[#0F172A]">
                        <div class="px-4 py-3 flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.5 9.5h11a3.5 3.5 0 013.45 4.07l-.55 3.3A2.5 2.5 0 0117.93 19a2.5 2.5 0 01-2.06-1.08l-.92-1.32a1 1 0 00-.82-.43h-4.26a1 1 0 00-.82.43l-.92 1.32A2.5 2.5 0 016.07 19a2.5 2.5 0 01-2.47-2.13l-.55-3.3A3.5 3.5 0 016.5 9.5z" />
                            </svg>
                            <span><span x-text="data.available_units"></span>/<span x-text="data.total_units"></span> Unit PS3 Tersedia</span>
                        </div>
                        <div class="px-4 py-3 flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Tarif Rp 5.000 / Jam</span>
                        </div>
                        <div class="px-4 py-3 flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#2563EB] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>09.00 &ndash; 17.00 WIB &bull; Cash &amp; QRIS</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section: Lihat Ketersediaan Unit -->
        <section id="ketersediaan-unit" class="px-4 sm:px-6 scroll-mt-20">
            <div class="max-w-6xl mx-auto space-y-6">
                <div class="text-center space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#2563EB]">Status Unit Real-Time</p>
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A]">Lihat Ketersediaan Unit</h2>
                    <p class="text-sm text-slate-600">
                        Klik kartu unit yang kosong untuk langsung mengisi formulir pemesanan.
                        <span class="text-xs text-slate-400 block sm:inline sm:ml-1">(Diperbarui: <span x-text="data.updated_at"></span>)</span>
                    </p>
                </div>

                <!-- Alternate Flow Banner: Semua Unit Penuh -->
                <div
                    x-show="data.all_full"
                    x-cloak
                    class="bg-amber-50 border border-amber-300 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3"
                >
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-amber-900">Semua Unit Sedang Penuh</p>
                            <p class="text-xs sm:text-sm text-amber-800 mt-0.5">
                                Seluruh unit PS3 sedang digunakan atau dipesan.
                                <template x-if="data.earliest_available_time">
                                    <span>Estimasi unit tersedia paling cepat pukul <strong x-text="data.earliest_available_time"></strong>.</span>
                                </template>
                                Silakan cek jadwal slot berikutnya di bawah.
                            </p>
                        </div>
                    </div>
                    <a
                        href="#jadwal-harian"
                        class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shrink-0 transition-colors"
                    >
                        Lihat Slot Kosong
                    </a>
                </div>

                <!-- Grid Kartu Unit PS -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <template x-for="unit in data.units" :key="unit.id_unit">
                        <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 shadow-xs flex flex-col justify-between gap-4 hover:border-slate-400 transition-colors">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-lg font-bold text-[#0F172A]" x-text="unit.nama_unit"></h3>
                                    <p class="text-xs text-slate-500 mt-0.5" x-text="unit.jenis_unit"></p>
                                </div>

                                <!-- Status Badge -->
                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border shrink-0"
                                    :class="{
                                        'bg-emerald-50 text-emerald-700 border-emerald-200': unit.status_unit === 'Tersedia',
                                        'bg-amber-50 text-amber-700 border-amber-200': unit.status_unit === 'Dipesan',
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

                            <!-- Info Row -->
                            <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs sm:text-sm">
                                <span class="text-slate-600 font-medium" x-text="unit.status_detail"></span>
                                <span class="font-bold text-[#0F172A] shrink-0" x-text="unit.tarif_label"></span>
                            </div>

                            <!-- Action Button -->
                            <div>
                                <template x-if="unit.status_unit === 'Tersedia'">
                                    <a
                                        :href="unit.booking_url"
                                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#2563EB] hover:bg-blue-700 text-sm font-semibold text-white transition-colors"
                                    >
                                        <span x-text="'Booking ' + unit.nama_unit"></span>
                                        <span>&rarr;</span>
                                    </a>
                                </template>
                                <template x-if="unit.status_unit === 'Dipesan'">
                                    <button
                                        type="button"
                                        disabled
                                        class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-sm font-semibold cursor-not-allowed"
                                    >
                                        Terjadwal (Menunggu Tamu)
                                    </button>
                                </template>
                                <template x-if="unit.status_unit === 'Sedang Digunakan'">
                                    <button
                                        type="button"
                                        disabled
                                        class="w-full inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-sm font-semibold cursor-not-allowed"
                                    >
                                        Sedang Dimainkan
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </section>

        <!-- Section: Jadwal Real-Time Hari Ini -->
        <section id="jadwal-harian" class="px-4 sm:px-6 scroll-mt-20">
            <div class="max-w-6xl mx-auto space-y-6">
                <div class="text-center space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#2563EB]">Jadwal Harian</p>
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A]">Jadwal Real-Time Hari Ini</h2>
                    <p class="text-sm text-slate-600">Pantau ketersediaan jam main setiap unit PS3 secara langsung. Klik slot kosong untuk booking.</p>
                </div>

                <div class="bg-white border border-[#CBD5E1] rounded-2xl p-4 sm:p-6 shadow-xs space-y-5">
                    <!-- Filter Date & Legend -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-center gap-2.5">
                            <label for="jadwal_tanggal" class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Tanggal:</label>
                            <input
                                id="jadwal_tanggal"
                                type="date"
                                x-model="selectedDate"
                                @change="changeDate()"
                                class="rounded-xl border border-[#CBD5E1] bg-white px-3 py-2 text-sm font-medium text-[#0F172A] focus:border-[#2563EB] focus:outline-none"
                            >
                            <span class="hidden sm:inline text-xs text-slate-500" x-text="data.tanggal_label"></span>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-xs font-medium text-slate-600">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>Tersedia</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>Dipesan</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-red-500"></span>Sedang Main</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-slate-400"></span>Lewat / mulai</span>
                        </div>
                    </div>

                    <!-- Desktop Table -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-[#CBD5E1] text-left text-xs font-semibold text-slate-500">
                                    <th class="py-3 pr-4 w-32">Jam</th>
                                    <template x-for="unit in data.units" :key="'th-' + unit.id_unit">
                                        <th class="py-3 px-2 text-center font-bold text-[#0F172A]" x-text="unit.nama_unit"></th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="slot in data.slots" :key="slot.hour">
                                    <tr>
                                        <td class="py-2.5 pr-4 font-semibold text-[#0F172A] whitespace-nowrap" x-text="slot.label"></td>
                                        <template x-for="cell in slot.units" :key="slot.hour + '-' + cell.id_unit">
                                            <td class="py-2 px-1.5 text-center">
                                                <template x-if="cell.booking_url">
                                                    <a
                                                        :href="cell.booking_url"
                                                        class="block w-full py-1.5 px-2 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition-colors"
                                                        x-text="cell.status"
                                                    ></a>
                                                </template>
                                                <template x-if="!cell.booking_url">
                                                    <span
                                                        class="block w-full py-1.5 px-2 rounded-lg text-xs font-semibold border"
                                                        :class="{
                                                            'bg-amber-50 text-amber-700 border-amber-200': cell.tone === 'yellow',
                                                            'bg-red-50 text-red-700 border-red-200': cell.tone === 'red',
                                                            'bg-slate-100 text-slate-500 border-slate-200': cell.tone === 'slate',
                                                        }"
                                                        x-text="cell.status"
                                                    ></span>
                                                </template>
                                            </td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Accordion Slots per Unit -->
                    <div class="md:hidden space-y-3">
                        <template x-for="unit in data.units" :key="'mob-' + unit.id_unit">
                            <div class="border border-[#CBD5E1] rounded-xl overflow-hidden">
                                <button
                                    type="button"
                                    @click="openMobileUnit = (openMobileUnit === unit.id_unit ? null : unit.id_unit)"
                                    class="w-full px-4 py-3 bg-[#F8FAFC] flex items-center justify-between text-left"
                                >
                                    <div>
                                        <p class="text-sm font-bold text-[#0F172A]" x-text="unit.nama_unit"></p>
                                        <p class="text-xs text-slate-500" x-text="unit.status_unit + ' • ' + unit.status_detail"></p>
                                    </div>
                                    <span class="text-xs font-semibold text-[#2563EB]" x-text="openMobileUnit === unit.id_unit ? 'Tutup −' : 'Lihat +'"></span>
                                </button>

                                <div x-show="openMobileUnit === unit.id_unit" class="p-3 grid grid-cols-2 gap-2 bg-white">
                                    <template x-for="slot in data.slots" :key="'mob-slot-' + unit.id_unit + '-' + slot.hour">
                                        <template x-for="cell in slot.units.filter(c => c.id_unit === unit.id_unit)" :key="'mob-cell-' + unit.id_unit + '-' + slot.hour">
                                            <div>
                                                <template x-if="cell.booking_url">
                                                    <a
                                                        :href="cell.booking_url"
                                                        class="block p-2.5 rounded-xl border bg-emerald-50 border-emerald-200 text-emerald-800"
                                                    >
                                                        <p class="text-xs font-bold" x-text="slot.label"></p>
                                                        <p class="text-[11px] font-medium" x-text="cell.status"></p>
                                                    </a>
                                                </template>
                                                <template x-if="!cell.booking_url">
                                                    <div
                                                        class="p-2.5 rounded-xl border"
                                                        :class="{
                                                            'bg-amber-50 border-amber-200 text-amber-800': cell.tone === 'yellow',
                                                            'bg-red-50 border-red-200 text-red-800': cell.tone === 'red',
                                                            'bg-slate-50 border-slate-200 text-slate-500': cell.tone === 'slate',
                                                        }"
                                                    >
                                                        <p class="text-xs font-bold" x-text="slot.label"></p>
                                                        <p class="text-[11px] font-medium" x-text="cell.status"></p>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p class="text-xs text-slate-500">
                        Jam operasional 09.00&ndash;17.00 WIB &bull; Slot yang sudah lewat atau sedang berlangsung tidak dapat dipesan.
                    </p>
                </div>
            </div>
        </section>

        <!-- Section: Cara Booking Cepat -->
        <section id="cara-booking" class="px-4 sm:px-6 scroll-mt-20">
            <div class="max-w-6xl mx-auto space-y-6">
                <div class="text-center">
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A]">Cara Booking Cepat</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 flex items-start gap-3 shadow-xs">
                        <span class="text-sm font-extrabold text-[#2563EB]">01</span>
                        <p class="text-sm font-semibold text-[#0F172A]">Pilih Unit Kosong &amp; status 'Tersedia'</p>
                    </div>
                    <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 flex items-start gap-3 shadow-xs">
                        <span class="text-sm font-extrabold text-[#2563EB]">02</span>
                        <p class="text-sm font-semibold text-[#0F172A]">Isi Nama Panggilan &amp; No. WhatsApp</p>
                    </div>
                    <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 flex items-start gap-3 shadow-xs">
                        <span class="text-sm font-extrabold text-[#2563EB]">03</span>
                        <p class="text-sm font-semibold text-[#0F172A]">Pilih Bayar Cash di Lokasi atau QRIS</p>
                    </div>
                    <div class="bg-white border border-[#CBD5E1] rounded-2xl p-5 flex items-start gap-3 shadow-xs">
                        <span class="text-sm font-extrabold text-[#2563EB]">04</span>
                        <p class="text-sm font-semibold text-[#0F172A]">Datang &amp; Langsung Main Tanpa Antre</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section: Lokasi & Peta Rental -->
        <section id="lokasi" class="px-4 sm:px-6 scroll-mt-20">
            <div class="max-w-3xl mx-auto space-y-6">
                <div class="text-center space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#2563EB]">Tempat Kami</p>
                    <h2 class="text-2xl sm:text-3xl font-bold text-[#0F172A]">Lokasi &amp; Peta Rental</h2>
                </div>

                <div class="bg-white border border-[#CBD5E1] rounded-2xl p-6 shadow-xs space-y-4">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-[#2563EB] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-bold text-[#0F172A]">Alamat Lengkap</p>
                            <p class="text-sm text-slate-600">Jl. Raya Swadana No.147, RT.15/RW.1, Duri Kosambi, Cengkareng, Jakarta Barat 11750</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-[#2563EB] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="text-sm font-bold text-[#0F172A]">Jam Operasional</p>
                            <p class="text-sm text-slate-600">Setiap Hari &bull; 09.00 &ndash; 17.00 WIB</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-[#2563EB] shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                        <div>
                            <p class="text-sm font-bold text-[#0F172A]">Fasilitas Parkir &amp; Warung</p>
                            <p class="text-sm text-slate-600">Parkir motor aman &amp; tersedia minuman dingin serta camilan</p>
                        </div>
                    </div>

                    <div class="pt-2 flex flex-wrap gap-3">
                        <a
                            href="https://maps.google.com/?q=Jl.+Raya+Swadana+No.147,+Duri+Kosambi,+Cengkareng,+Jakarta+Barat+11750"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-[#2563EB] hover:underline"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5" />
                            </svg>
                            <span>Buka di Google Maps</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
