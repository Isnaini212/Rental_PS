<?php

namespace Database\Seeders;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'nama_user' => 'Administrator',
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::create([
            'nama_user' => 'Bapak Wahidin',
            'username' => 'owner',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $staff = User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $units = [
            [
                'nama_unit' => 'Unit PS 1',
                'jenis_unit' => 'PS3 Slim • TV LED 32"',
                'tarif_per_jam' => 5000,
                'status_unit' => 'Tersedia',
            ],
            [
                'nama_unit' => 'Unit PS 2',
                'jenis_unit' => 'PS3 Slim • TV LED 32"',
                'tarif_per_jam' => 5000,
                'status_unit' => 'Tersedia',
            ],
            [
                'nama_unit' => 'Unit PS 3',
                'jenis_unit' => 'PS3 Slim • TV LED 32"',
                'tarif_per_jam' => 5000,
                'status_unit' => 'Tersedia',
            ],
            [
                'nama_unit' => 'Unit PS 4',
                'jenis_unit' => 'PS3 Super Slim • TV LED 32"',
                'tarif_per_jam' => 5000,
                'status_unit' => 'Tersedia',
            ],
            [
                'nama_unit' => 'Unit PS 5',
                'jenis_unit' => 'PS3 Super Slim • TV LED 32"',
                'tarif_per_jam' => 5000,
                'status_unit' => 'Tersedia',
            ],
        ];

        $unitModels = [];
        foreach ($units as $unitData) {
            $unitModels[] = UnitPs::create($unitData);
        }

        $today = Carbon::now('Asia/Jakarta');
        $datePrefix = $today->format('Ymd');

        $pelanggan1 = Pelanggan::create([
            'nama_pelanggan' => 'Andi Pratama',
            'no_whatsapp' => '081234567890',
        ]);

        $pelanggan2 = Pelanggan::create([
            'nama_pelanggan' => 'Budi Santoso',
            'no_whatsapp' => '082198765432',
        ]);

        $pelanggan3 = Pelanggan::create([
            'nama_pelanggan' => 'Dimas Saputra',
            'no_whatsapp' => '085711223344',
        ]);

        // Dummy 1: Reservasi selesai hari ini + Sesi Sewa Selesai + Pembayaran Cash Lunas
        $reservasi1 = Reservasi::create([
            'kode_reservasi' => "RSV-{$datePrefix}-001",
            'id_pelanggan' => $pelanggan1->id_pelanggan,
            'id_unit' => $unitModels[0]->id_unit,
            'tanggal_booking' => $today->toDateString(),
            'jadwal_mulai' => $today->copy()->setTime(10, 0),
            'durasi_jam' => 2,
            'status_reservasi' => 'Sudah Check-in',
            'waktu_checkin' => $today->copy()->setTime(10, 5),
        ]);

        $sesi1 = SesiSewa::create([
            'id_unit' => $unitModels[0]->id_unit,
            'id_pelanggan' => $pelanggan1->id_pelanggan,
            'id_reservasi' => $reservasi1->id_reservasi,
            'id_user' => $staff->id_user,
            'waktu_mulai_aktual' => $today->copy()->setTime(10, 5),
            'durasi_menit' => 120,
            'sisa_menit' => 0,
            'status_sesi' => 'Selesai',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => "PAY-{$datePrefix}-001",
            'no_nota' => "NOTA-{$datePrefix}-001",
            'id_reservasi' => $reservasi1->id_reservasi,
            'id_sesi' => $sesi1->id_sesi,
            'id_user' => $staff->id_user,
            'tanggal_bayar' => $today->copy()->setTime(10, 5),
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 10000,
            'status_pembayaran' => 'Lunas',
        ]);

        // Dummy 2: Reservasi hari ini menunggu check-in + Pembayaran QRIS Menunggu Verifikasi
        $reservasi2 = Reservasi::create([
            'kode_reservasi' => "RSV-{$datePrefix}-002",
            'id_pelanggan' => $pelanggan2->id_pelanggan,
            'id_unit' => $unitModels[1]->id_unit,
            'tanggal_booking' => $today->toDateString(),
            'jadwal_mulai' => $today->copy()->setTime(15, 0),
            'durasi_jam' => 2,
            'status_reservasi' => 'Menunggu Check-in',
            'waktu_checkin' => null,
        ]);

        Pembayaran::create([
            'kode_pembayaran' => "PAY-{$datePrefix}-002",
            'no_nota' => null,
            'id_reservasi' => $reservasi2->id_reservasi,
            'id_user' => null,
            'tanggal_bayar' => $today->copy()->setTime(13, 30),
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 10000,
            'status_pembayaran' => 'Menunggu Verifikasi',
            'bukti_bayar' => null,
        ]);

        // Dummy 3: Sesi Sewa Walk-in hari ini Selesai + Pembayaran Cash Lunas
        $sesi2 = SesiSewa::create([
            'id_unit' => $unitModels[2]->id_unit,
            'id_pelanggan' => $pelanggan3->id_pelanggan,
            'id_reservasi' => null,
            'id_user' => $admin->id_user,
            'waktu_mulai_aktual' => $today->copy()->setTime(11, 0),
            'durasi_menit' => 60,
            'sisa_menit' => 0,
            'status_sesi' => 'Selesai',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => "PAY-{$datePrefix}-003",
            'no_nota' => "NOTA-{$datePrefix}-002",
            'id_sesi' => $sesi2->id_sesi,
            'id_user' => $admin->id_user,
            'tanggal_bayar' => $today->copy()->setTime(11, 0),
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Lunas',
        ]);
    }
}
