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

class CheckInAndAutoCancelTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_cancel_only_cancels_expired_cash_and_never_qris(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $unit1 = UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $unit2 = UnitPs::create([
            'nama_unit' => 'Unit PS 2',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Andi',
            'no_whatsapp' => '081234567890',
        ]);

        // Expired Cash (25 mins past jadwal_mulai)
        $expiredCash = Reservasi::create([
            'kode_reservasi' => 'RSV-EXP-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit1->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->subMinutes(25),
            'durasi_jam' => 1,
            'status_reservasi' => 'Menunggu Check-in',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => 'PAY-EXP-001',
            'id_reservasi' => $expiredCash->id_reservasi,
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        // Past 25 mins but QRIS -> MUST NOT auto-cancel
        $qrisBooking = Reservasi::create([
            'kode_reservasi' => 'RSV-QRIS-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit2->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->subMinutes(25),
            'durasi_jam' => 1,
            'status_reservasi' => 'Siap Check-in',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => 'PAY-QRIS-001',
            'id_reservasi' => $qrisBooking->id_reservasi,
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Menunggu Verifikasi',
        ]);

        // Past 25 mins but Sudah Check-in -> MUST NOT auto-cancel
        $checkedInBooking = Reservasi::create([
            'kode_reservasi' => 'RSV-CHK-DONE',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit2->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->subMinutes(25),
            'durasi_jam' => 1,
            'status_reservasi' => 'Sudah Check-in',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => 'PAY-CHK-DONE',
            'no_nota' => 'NOTA-CHK-DONE',
            'id_reservasi' => $checkedInBooking->id_reservasi,
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Lunas',
        ]);

        $this->artisan('reservasi:auto-cancel')->assertSuccessful();

        $this->assertSame('Batal Otomatis', $expiredCash->fresh()->status_reservasi);
        $this->assertSame('Tersedia', $unit1->fresh()->status_unit);

        $this->assertSame('Siap Check-in', $qrisBooking->fresh()->status_reservasi);
        $this->assertSame('Dipesan', $unit2->fresh()->status_unit);

        $this->assertSame('Sudah Check-in', $checkedInBooking->fresh()->status_reservasi);
    }

    public function test_staff_can_verify_checkin_and_print_nota_and_reject_or_cancel(): void
    {
        $now = Carbon::create(2026, 12, 26, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $staff = User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $unit1 = UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $unit2 = UnitPs::create([
            'nama_unit' => 'Unit PS 2',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Fajar Ramadhan',
            'no_whatsapp' => '085711223344',
        ]);

        $resQris = Reservasi::create([
            'kode_reservasi' => 'RSV-CHK-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit1->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy(),
            'durasi_jam' => 2,
            'status_reservasi' => 'Siap Check-in',
        ]);

        $payQris = Pembayaran::create([
            'kode_pembayaran' => 'PAY-CHK-001',
            'id_reservasi' => $resQris->id_reservasi,
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 10000,
            'status_pembayaran' => 'Menunggu Verifikasi',
        ]);

        // Unpaid nota PDF must be forbidden (403)
        $this->actingAs($staff)->get(route('dashboard.nota.pdf', $payQris->id_pembayaran))
            ->assertStatus(403);

        // Reject QRIS
        $this->actingAs($staff)->post(route('dashboard.check-in.reject', $resQris->id_reservasi))
            ->assertRedirect();
        $this->assertSame('Ditolak', $payQris->fresh()->status_pembayaran);
        $this->assertSame(0, SesiSewa::count());

        // Verify & Check-in (re-verified after customer pays)
        $verifyResponse = $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resQris->id_reservasi));
        $verifyResponse->assertRedirect(route('dashboard.check-in'));
        $verifyResponse->assertSessionHas('open_nota_id', $payQris->id_pembayaran);

        $this->assertSame('Lunas', $payQris->fresh()->status_pembayaran);
        $this->assertNotNull($payQris->fresh()->no_nota);
        $this->assertSame('Sudah Check-in', $resQris->fresh()->status_reservasi);
        $this->assertSame('Sedang Digunakan', $unit1->fresh()->status_unit);
        $this->assertSame(1, SesiSewa::where('status_sesi', 'Berjalan')->count());

        // Paid nota PDF succeeds
        $pdfRes = $this->actingAs($staff)->get(route('dashboard.nota.pdf', $payQris->id_pembayaran));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Manual cancel on second reservation
        $resCancel = Reservasi::create([
            'kode_reservasi' => 'RSV-CHK-002',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit2->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->addMinutes(30),
            'durasi_jam' => 1,
            'status_reservasi' => 'Menunggu Check-in',
        ]);

        $this->actingAs($staff)->post(route('dashboard.check-in.cancel', $resCancel->id_reservasi))
            ->assertRedirect();
        $this->assertSame('Dibatalkan', $resCancel->fresh()->status_reservasi);
        $this->assertSame('Tersedia', $unit2->fresh()->status_unit);

        Carbon::setTestNow();
    }

    public function test_cash_reservation_requires_payment_confirmation_before_checkin(): void
    {
        $now = Carbon::create(2026, 12, 26, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $staff = User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff-cash',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $unit = UnitPs::create([
            'nama_unit' => 'Unit PS 3',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Budi Santoso',
            'no_whatsapp' => '081299887766',
        ]);

        $resCash = Reservasi::create([
            'kode_reservasi' => 'RSV-CASH-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy(),
            'durasi_jam' => 1,
            'status_reservasi' => 'Menunggu Check-in',
        ]);

        $payCash = Pembayaran::create([
            'kode_pembayaran' => 'PAY-CASH-001',
            'id_reservasi' => $resCash->id_reservasi,
            'metode_bayar' => 'Cash',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Belum Bayar',
        ]);

        // Cannot check-in before Cash payment is confirmed
        $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resCash->id_reservasi))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('Menunggu Check-in', $resCash->fresh()->status_reservasi);
        $this->assertSame('Belum Bayar', $payCash->fresh()->status_pembayaran);
        $this->assertSame(0, SesiSewa::count());

        // Step 1: Confirm Cash payment
        $this->actingAs($staff)->post(route('dashboard.check-in.confirm-cash', $resCash->id_reservasi))
            ->assertRedirect(route('dashboard.check-in'))
            ->assertSessionHas('success');

        $this->assertSame('Lunas', $payCash->fresh()->status_pembayaran);
        $this->assertNotNull($payCash->fresh()->no_nota);
        $this->assertSame('Siap Check-in', $resCash->fresh()->status_reservasi);
        $this->assertSame(0, SesiSewa::count());

        // Step 2: Now staff can check-in
        $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resCash->id_reservasi))
            ->assertRedirect(route('dashboard.check-in'))
            ->assertSessionHas('open_nota_id', $payCash->id_pembayaran);

        $this->assertSame('Sudah Check-in', $resCash->fresh()->status_reservasi);
        $this->assertSame('Sedang Digunakan', $unit->fresh()->status_unit);
        $this->assertSame(1, SesiSewa::where('status_sesi', 'Berjalan')->count());

        Carbon::setTestNow();
    }

    public function test_early_checkin_requires_confirmation_and_validates_conflicts_and_closing_hours(): void
    {
        $now = Carbon::create(2026, 12, 26, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($now);

        $staff = User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff-early',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $unit = UnitPs::create([
            'nama_unit' => 'Unit PS 4',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Siti Aminah',
            'no_whatsapp' => '081344556677',
        ]);

        // Booking at 13:00 (3 hours later)
        $resEarly = Reservasi::create([
            'kode_reservasi' => 'RSV-EARLY-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->setTime(13, 0),
            'durasi_jam' => 1,
            'status_reservasi' => 'Siap Check-in',
        ]);

        Pembayaran::create([
            'kode_pembayaran' => 'PAY-EARLY-001',
            'id_reservasi' => $resEarly->id_reservasi,
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 5000,
            'status_pembayaran' => 'Menunggu Verifikasi',
        ]);

        // 1. Without confirm_reschedule -> rejected
        $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resEarly->id_reservasi))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('Siap Check-in', $resEarly->fresh()->status_reservasi);

        // 2. Conflicting booking at 10:00-11:00 -> rejected even with confirm_reschedule
        $resConflict = Reservasi::create([
            'kode_reservasi' => 'RSV-CONF-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->setTime(10, 0),
            'durasi_jam' => 1,
            'status_reservasi' => 'Menunggu Check-in',
        ]);

        $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resEarly->id_reservasi), [
            'confirm_reschedule' => '1',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame('Siap Check-in', $resEarly->fresh()->status_reservasi);

        // Cancel conflicting booking, now early check-in with confirm_reschedule succeeds
        $resConflict->update(['status_reservasi' => 'Dibatalkan']);
        $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resEarly->id_reservasi), [
            'confirm_reschedule' => '1',
        ])->assertRedirect(route('dashboard.check-in'))->assertSessionHas('success');

        $this->assertSame('Sudah Check-in', $resEarly->fresh()->status_reservasi);
        $this->assertSame('10:00', $resEarly->fresh()->jadwal_mulai->format('H:i'));

        // 3. Outside operating hours (17:05) -> rejected
        Carbon::setTestNow(Carbon::create(2026, 12, 26, 17, 5, 0, 'Asia/Jakarta'));
        $resClosed = Reservasi::create([
            'kode_reservasi' => 'RSV-CLOSED-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->setTime(16, 0),
            'durasi_jam' => 2,
            'status_reservasi' => 'Siap Check-in',
        ]);
        Pembayaran::create([
            'kode_pembayaran' => 'PAY-CLOSED-001',
            'id_reservasi' => $resClosed->id_reservasi,
            'metode_bayar' => 'QRIS',
            'jumlah_bayar' => 10000,
            'status_pembayaran' => 'Menunggu Verifikasi',
        ]);

        $this->actingAs($staff)->post(route('dashboard.check-in.verify', $resClosed->id_reservasi))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('Siap Check-in', $resClosed->fresh()->status_reservasi);

        Carbon::setTestNow();
    }
}
