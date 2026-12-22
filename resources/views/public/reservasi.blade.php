@extends('layouts.public')

@section('title', 'Buat Reservasi Unit — Rental PS Mpok')

@section('content')
    @php
        $unitsJson = $units->map(fn ($u) => [
            'id_unit' => $u->id_unit,
            'nama_unit' => $u->nama_unit,
            'jenis_unit' => $u->jenis_unit,
            'tarif_per_jam' => (float) $u->tarif_per_jam,
            'status_unit' => $u->status_unit,
        ])->values();
    @endphp

    <div
        x-data="{
            units: @js($unitsJson),
            today: @js($today),
            currentHour: {{ (int) $currentHour }},
            unitId: {{ (int) old('id_unit', $selectedUnitId) }},
            tanggal: @js(old('tanggal_booking', $selectedDate)),
            jadwalMulai: @js(old('jadwal_mulai', $selectedTime)),
            durasiJam: {{ (int) old('durasi_jam', 2) }},
            metodeBayar: @js(old('metode_bayar', 'Cash')),
            fileName: '',
            isPastHour(hourStr) {
                if (this.tanggal !== this.today) return false;
                const h = parseInt(hourStr.split(':')[0], 10);
                return h <= this.currentHour;
            },
            get selectedUnit() {
                return this.units.find(u => Number(u.id_unit) === Number(this.unitId)) || this.units[0] || {
                    nama_unit: '-',
                    jenis_unit: '-',
                    tarif_per_jam: 5000,
                    status_unit: 'Tersedia'
                };
            },
            get startHour() {
                return parseInt((this.jadwalMulai || '09:00').split(':')[0], 10);
            },
            get maxDurasi() {
                return Math.max(1, 17 - this.startHour);
            },
            get endTimeLabel() {
                const end = Math.min(17, this.startHour + Number(this.durasiJam));
                return String(end).padStart(2, '0') + ':00 WIB';
            },
            get totalBiaya() {
                return Number(this.durasiJam) * Number(this.selectedUnit.tarif_per_jam);
            },
            formatRupiah(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value || 0);
            },
            formatTanggal(dateStr) {
                if (!dateStr) return '-';
                const d = new Date(dateStr + 'T00:00:00');
                return new Intl.DateTimeFormat('id-ID', {
                    day: 'numeric',
                    month: 'long',
                    year: 'numeric'
                }).format(d);
            },
            clampDurasi() {
                if (this.durasiJam > this.maxDurasi) {
                    this.durasiJam = this.maxDurasi;
                }
                if (this.durasiJam < 1) {
                    this.durasiJam = 1;
                }
            }
        }"
        class="max-w-5xl mx-auto px-4 sm:px-6 py-8 sm:py-10 space-y-6"
    >
        <!-- Back Link -->
        <div>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-medium text-slate-600 hover:text-[#2563EB] transition-colors">
                <span>&larr;</span>
                <span>Kembali ke Ketersediaan Unit</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-800" role="alert">
                <p class="font-bold">Periksa Kembali Data Pemesanan</p>
                <ul class="mt-1 list-disc list-inside text-xs sm:text-sm space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('reservasi.store') }}"
            enctype="multipart/form-data"
            class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
        >
            @csrf

            <!-- Left Column: Form -->
            <div class="lg:col-span-7 bg-white border border-[#CBD5E1] rounded-2xl p-6 sm:p-8 shadow-xs space-y-5">
                <div>
                    <h1 class="text-2xl font-bold text-[#0F172A]">Buat Reservasi Unit</h1>
                    <p class="text-sm text-slate-500 mt-1">Lengkapi data pemesanan di bawah ini tanpa perlu login.</p>
                </div>

                <!-- Unit PS3 Terpilih -->
                <div>
                    <label for="id_unit" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                        Unit PS3 Terpilih <span class="text-red-500">*</span>
                    </label>
                    <select
                        id="id_unit"
                        name="id_unit"
                        x-model="unitId"
                        class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm font-medium text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                    >
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id_unit }}">
                                {{ $unit->nama_unit }} &mdash; {{ $unit->jenis_unit }} ({{ $unit->status_unit }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Tanggal, Jadwal Mulai, Durasi -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="tanggal_booking" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Tanggal Booking <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="tanggal_booking"
                            name="tanggal_booking"
                            type="date"
                            min="{{ $today }}"
                            x-model="tanggal"
                            required
                            class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3 py-2.5 text-sm text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>

                    <div>
                        <label for="jadwal_mulai" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Jadwal Mulai <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="jadwal_mulai"
                            name="jadwal_mulai"
                            x-model="jadwalMulai"
                            @change="clampDurasi()"
                            class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3 py-2.5 text-sm font-medium text-[#0F172A] focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                            @foreach ($validHours as $hour)
                                <option value="{{ $hour }}" :disabled="isPastHour('{{ $hour }}')">{{ $hour }} WIB</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Durasi (Jam) <span class="text-red-500">*</span>
                        </label>
                        <input type="hidden" name="durasi_jam" :value="durasiJam">
                        <div class="flex items-center justify-between rounded-xl border border-[#CBD5E1] bg-white px-2 py-1.5">
                            <button
                                type="button"
                                @click="if (durasiJam > 1) durasiJam--"
                                class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#0F172A] font-bold flex items-center justify-center cursor-pointer"
                                aria-label="Kurangi durasi"
                            >
                                &minus;
                            </button>
                            <span class="text-sm font-bold text-[#0F172A]" x-text="durasiJam + ' Jam'"></span>
                            <button
                                type="button"
                                @click="if (durasiJam < maxDurasi) durasiJam++"
                                class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#0F172A] font-bold flex items-center justify-center cursor-pointer"
                                aria-label="Tambah durasi"
                            >
                                +
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">Maks. selesai 17:00 WIB</p>
                    </div>
                </div>

                <!-- Nama & WhatsApp -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_pelanggan" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Nama Pelanggan <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="nama_pelanggan"
                            name="nama_pelanggan"
                            type="text"
                            value="{{ old('nama_pelanggan') }}"
                            required
                            placeholder="Nama panggilan / lengkap"
                            class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>

                    <div>
                        <label for="no_whatsapp" class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">
                            Nomor WhatsApp <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="no_whatsapp"
                            name="no_whatsapp"
                            type="tel"
                            value="{{ old('no_whatsapp') }}"
                            required
                            placeholder="Contoh: 081234567890"
                            class="w-full rounded-xl border border-[#CBD5E1] bg-white px-3.5 py-2.5 text-sm text-[#0F172A] placeholder-slate-400 focus:border-[#2563EB] focus:outline-none focus:ring-2 focus:ring-blue-500/20"
                        >
                    </div>
                </div>

                <!-- Metode Pembayaran -->
                <div class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600">
                        Metode Pembayaran <span class="text-red-500">*</span>
                    </p>

                    <label
                        class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-colors"
                        :class="metodeBayar === 'Cash' ? 'border-[#2563EB] bg-blue-50/40' : 'border-[#CBD5E1] bg-white hover:bg-slate-50'"
                    >
                        <input
                            type="radio"
                            name="metode_bayar"
                            value="Cash"
                            x-model="metodeBayar"
                            class="mt-1 text-[#2563EB] focus:ring-[#2563EB]"
                        >
                        <div>
                            <p class="text-sm font-bold text-[#0F172A]">Cash (Bayar di Kasir)</p>
                            <p class="text-xs text-slate-600 mt-0.5">Bayar tunai di lokasi saat check-in. Grace period booking 20 menit.</p>
                        </div>
                    </label>

                    <label
                        class="flex items-start gap-3 p-4 rounded-xl border cursor-pointer transition-colors"
                        :class="metodeBayar === 'QRIS' ? 'border-[#2563EB] bg-blue-50/40' : 'border-[#CBD5E1] bg-white hover:bg-slate-50'"
                    >
                        <input
                            type="radio"
                            name="metode_bayar"
                            value="QRIS"
                            x-model="metodeBayar"
                            class="mt-1 text-[#2563EB] focus:ring-[#2563EB]"
                        >
                        <div>
                            <p class="text-sm font-bold text-[#0F172A]">QRIS</p>
                            <p class="text-xs text-slate-600 mt-0.5">Scan QRIS Rental PS Mpok &amp; unggah bukti transfer sekarang.</p>
                        </div>
                    </label>

                    <!-- Panel QRIS & Upload Bukti -->
                    <div
                        x-show="metodeBayar === 'QRIS'"
                        x-cloak
                        class="rounded-2xl border border-blue-200 bg-blue-50/50 p-4 sm:p-5 space-y-4"
                    >
                        <div class="flex flex-col sm:flex-row items-center gap-4">
                            <div class="bg-white p-3 rounded-xl border border-[#CBD5E1] shrink-0 text-center">
                                <svg class="w-28 h-28 text-[#0F172A]" viewBox="0 0 100 100" fill="currentColor" aria-label="QRIS Rental PS Mpok">
                                    <rect x="6" y="6" width="26" height="26" fill="none" stroke="currentColor" stroke-width="6"/>
                                    <rect x="14" y="14" width="10" height="10"/>
                                    <rect x="68" y="6" width="26" height="26" fill="none" stroke="currentColor" stroke-width="6"/>
                                    <rect x="76" y="14" width="10" height="10"/>
                                    <rect x="6" y="68" width="26" height="26" fill="none" stroke="currentColor" stroke-width="6"/>
                                    <rect x="14" y="76" width="10" height="10"/>
                                    <rect x="42" y="8" width="8" height="8"/>
                                    <rect x="52" y="18" width="8" height="8"/>
                                    <rect x="40" y="34" width="10" height="10"/>
                                    <rect x="56" y="42" width="10" height="10"/>
                                    <rect x="12" y="44" width="12" height="8"/>
                                    <rect x="72" y="44" width="14" height="8"/>
                                    <rect x="44" y="64" width="12" height="12"/>
                                    <rect x="66" y="68" width="10" height="10"/>
                                    <rect x="80" y="76" width="12" height="12"/>
                                </svg>
                                <p class="text-[10px] font-bold tracking-wider text-slate-600 mt-1">QRIS RENTAL PS MPOK</p>
                            </div>

                            <div class="space-y-1.5 text-center sm:text-left">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#2563EB]">Scan &amp; Transfer Sesuai Nominal</p>
                                <p class="text-xl font-extrabold text-[#0F172A]" x-text="formatRupiah(totalBiaya)"></p>
                                <p class="text-xs text-slate-600">
                                    Mendukung GoPay, OVO, DANA, ShopeePay, dan Mobile Banking. Setelah transfer, unggah bukti di bawah ini.
                                </p>
                            </div>
                        </div>

                        <div>
                            <label for="bukti_bayar" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                                Unggah Bukti Transfer QRIS (JPG/PNG/WEBP, maks. 2MB) <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="bukti_bayar"
                                name="bukti_bayar"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp"
                                :required="metodeBayar === 'QRIS'"
                                @change="fileName = $event.target.files[0]?.name || ''"
                                class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#2563EB] file:text-white hover:file:bg-blue-700 bg-white border border-[#CBD5E1] rounded-xl cursor-pointer"
                            >
                            <p x-show="fileName" class="text-xs text-emerald-700 font-medium mt-1.5" x-text="'File dipilih: ' + fileName"></p>
                        </div>
                    </div>
                </div>

                <!-- Submit Desktop -->
                <div class="pt-2">
                    <button
                        type="submit"
                        class="w-full rounded-xl bg-[#2563EB] hover:bg-blue-700 active:bg-blue-800 px-5 py-3 text-sm font-semibold text-white shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <span>Konfirmasi Reservasi</span>
                        <span>&rarr;</span>
                    </button>
                </div>
            </div>

            <!-- Right Column: Ringkasan Pemesanan -->
            <aside class="lg:col-span-5 bg-white border border-[#CBD5E1] border-t-4 border-t-[#2563EB] rounded-2xl p-6 shadow-xs space-y-4 lg:sticky lg:top-24">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-bold text-[#0F172A]">Ringkasan Pemesanan</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#2563EB]">Estimasi</span>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2">
                        <span class="text-slate-500">Unit PS</span>
                        <span class="font-bold text-[#0F172A] text-right" x-text="selectedUnit.nama_unit"></span>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-slate-500">Tanggal Booking</span>
                        <span class="font-semibold text-[#0F172A]" x-text="formatTanggal(tanggal)"></span>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-slate-500">Jadwal Main</span>
                        <span class="font-semibold text-[#0F172A]" x-text="jadwalMulai + ' – ' + endTimeLabel"></span>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-slate-500">Durasi Sewa</span>
                        <span class="font-semibold text-[#0F172A]" x-text="durasiJam + ' Jam'"></span>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-slate-500">Tarif per Jam</span>
                        <span class="font-semibold text-[#0F172A]" x-text="formatRupiah(selectedUnit.tarif_per_jam)"></span>
                    </div>

                    <div class="flex items-center justify-between px-1">
                        <span class="text-slate-500">Metode Bayar</span>
                        <span
                            class="font-semibold text-[#2563EB]"
                            x-text="metodeBayar === 'Cash' ? 'Cash (Di Lokasi)' : 'QRIS (Upload Bukti)'"
                        ></span>
                    </div>
                </div>

                <div class="bg-[#F8FAFC] border border-[#CBD5E1] rounded-xl p-4 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Biaya Sewa</p>
                        <p class="text-[11px] text-[#2563EB]">Sudah termasuk 2 stick DS3</p>
                    </div>
                    <p class="text-2xl font-extrabold text-[#2563EB]" x-text="formatRupiah(totalBiaya)"></p>
                </div>

                <div class="rounded-xl bg-blue-50/70 border border-blue-200 p-3.5 text-xs text-slate-700 leading-relaxed">
                    Simpan kode reservasi yang muncul setelah konfirmasi untuk ditunjukkan kepada kasir saat kedatangan check-in.
                </div>
            </aside>
        </form>
    </div>
@endsection
