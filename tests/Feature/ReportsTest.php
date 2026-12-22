<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_and_transaction_reports_rbac_aggregation_and_csv_export(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $staff = User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $owner = User::create([
            'nama_user' => 'Bapak Wahidin',
            'username' => 'owner',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $unit = UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Tersedia',
        ]);

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Andi Wijaya',
            'no_whatsapp' => '081234567890',
        ]);

        $res1 = Reservasi::create([
            'kode_reservasi' => 'RSV-RPT-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->setTime(10, 0),
            'durasi_jam' => 2,
            'status_reservasi' => 'Sudah Check-in',
            'waktu_checkin' => $now->copy()->setTime(10, 5),
        ]);

        $res2 = Reservasi::create([
            'kode_reservasi' => 'RSV-RPT-002',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->setTime(12, 0),
            'durasi_jam' => 1,
            'status_reservasi' => 'Batal Otomatis',
        ]);

        // Paid Cash
        Pembayaran::create([
            'kode_pembayaran' => 'PAY-RPT-001',
            'no_nota' => 'NOTA-RPT-001',
            'id_reservasi' => $res1->id_reservasi,
            'id_user' => $staff->id_user,
            'tanggal_bayar' => $now,
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 10000,
            'status_pembayaran' => 'Lunas',
        ]);

        // Paid QRIS Walk-in
        $sesi = SesiSewa::create([
            'id_unit' => $unit->id_unit,
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_user' => $staff->id_user,
            'waktu_mulai_aktual' => $now,
            'durasi_menit' => 60,
            'sisa_menit' => 0,
            'status_sesi' => 'Selesai',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => 'PAY-RPT-002',
            'no_nota' => 'NOTA-RPT-002',
            'id_sesi' => $sesi->id_sesi,
            'id_user' => $staff->id_user,
            'tanggal_bayar' => $now,
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Lunas',
        ]);

        // Unpaid / Pending -> MUST be excluded from transaction report
        Pembayaran::create([
            'kode_pembayaran' => 'PAY-RPT-003',
            'id_reservasi' => $res2->id_reservasi,
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        // Staff can view Booking Report & export CSV
        $this->actingAs($staff)->get('/dashboard/laporan-booking')
            ->assertStatus(200)
            ->assertSee('RSV-RPT-001')
            ->assertSee('RSV-RPT-002')
            ->assertSee('50%');

        $csvBooking = $this->actingAs($staff)->get('/dashboard/laporan-booking/csv');
        $csvBooking->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvBooking->headers->get('content-type'));

        // Staff MUST get 403 on Transaction Report & CSV
        $this->actingAs($staff)->get('/dashboard/laporan-transaksi')->assertStatus(403);
        $this->actingAs($staff)->get('/dashboard/laporan-transaksi/csv')->assertStatus(403);

        // Owner can view Transaction Report & export CSV (only Lunas = Rp 15.000)
        $this->actingAs($owner)->get('/dashboard/laporan-transaksi')
            ->assertStatus(200)
            ->assertSee('Rp 15.000')
            ->assertSee('Rp 10.000')
            ->assertSee('Rp 5.000')
            ->assertSee('PAY-RPT-001')
            ->assertSee('PAY-RPT-002')
            ->assertDontSee('PAY-RPT-003');

        $csvTransaksi = $this->actingAs($owner)->get('/dashboard/laporan-transaksi/csv');
        $csvTransaksi->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvTransaksi->headers->get('content-type'));

        // Empty state disables export/print buttons
        $futureDate = $now->copy()->addDays(10)->toDateString();
        $this->actingAs($owner)->get("/dashboard/laporan-transaksi?periode=custom&tanggal_mulai={$futureDate}&tanggal_akhir={$futureDate}")
            ->assertStatus(200)
            ->assertSee('Tidak Ada Transaksi Lunas')
            ->assertSee('disabled', false);

        // Invalid date range validation
        $this->actingAs($owner)->from('/dashboard/laporan-booking')
            ->get("/dashboard/laporan-booking?periode=custom&tanggal_mulai={$futureDate}&tanggal_akhir={$now->toDateString()}")
            ->assertSessionHasErrors('tanggal_akhir');
    }
}
