<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PenambahanWaktu;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DurasiSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_walkin_extend_conflict_and_finish_flows(): void
    {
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
            'status_unit' => 'Tersedia',
        ]);

        // Reject invalid durasi <= 0
        $this->actingAs($staff)->post(route('dashboard.durasi.walk-in'), [
            'id_unit' => $unit1->id_unit,
            'nama_pelanggan' => 'Budi',
            'durasi_jam' => 0,
            'metode_bayar' => 'Cash',
        ])->assertSessionHasErrors('durasi_jam');

        // Start Walk-in
        $walkInRes = $this->actingAs($staff)->post(route('dashboard.durasi.walk-in'), [
            'id_unit' => $unit1->id_unit,
            'nama_pelanggan' => 'Dimas Setiawan',
            'no_whatsapp' => '',
            'durasi_jam' => 1,
            'metode_bayar' => 'Cash',
        ]);

        $sesi = SesiSewa::first();
        $this->assertNotNull($sesi);
        $this->assertSame('Berjalan', $sesi->status_sesi);
        $this->assertSame($staff->id_user, $sesi->id_user);
        $this->assertSame('Sedang Digunakan', $unit1->fresh()->status_unit);

        $pay1 = Pembayaran::first();
        $this->assertSame('Lunas', $pay1->status_pembayaran);
        $this->assertNotNull($pay1->no_nota);
        $walkInRes->assertSessionHas('open_nota_id', $pay1->id_pembayaran);

        // Create a reservation starting 30 minutes after sesi ends to test conflict check on extend
        $now = Carbon::now('Asia/Jakarta');
        $pelanggan2 = Pelanggan::create([
            'nama_pelanggan' => 'Andi',
            'no_whatsapp' => '081234567890',
        ]);
        $sesiEnd = $sesi->waktu_mulai_aktual->copy()->addMinutes($sesi->durasi_menit);
        Reservasi::create([
            'kode_reservasi' => 'RSV-CNF-001',
            'id_pelanggan' => $pelanggan2->id_pelanggan,
            'id_unit' => $unit1->id_unit,
            'tanggal_booking' => $sesiEnd->toDateString(),
            'jadwal_mulai' => $sesiEnd->copy()->addMinutes(30),
            'durasi_jam' => 1,
            'status_reservasi' => 'Menunggu Check-in',
        ]);

        // Extending by 60 minutes conflicts with reservation at +30 mins -> must reject!
        $conflictExtend = $this->actingAs($staff)->post(route('dashboard.durasi.extend', $sesi->id_sesi), [
            'tambahan_menit' => 60,
            'metode_bayar' => 'Cash',
        ]);
        $conflictExtend->assertSessionHas('error');
        $this->assertSame(60, $sesi->fresh()->durasi_menit);

        // Extending by 30 minutes fits cleanly before reservation -> succeeds!
        $okExtend = $this->actingAs($staff)->post(route('dashboard.durasi.extend', $sesi->id_sesi), [
            'tambahan_menit' => 30,
            'metode_bayar' => 'QRIS',
        ]);
        $this->assertSame(90, $sesi->fresh()->durasi_menit);
        $this->assertSame(1, PenambahanWaktu::count());
        $this->assertSame(2, Pembayaran::count());
        $latestPay = Pembayaran::latest('id_pembayaran')->first();
        $this->assertSame('Lunas', $latestPay->status_pembayaran);
        $this->assertNotNull($latestPay->id_penambahan);
        $okExtend->assertSessionHas('open_nota_id', $latestPay->id_pembayaran);

        // Stop Awal
        $this->actingAs($staff)->post(route('dashboard.durasi.stop-early', $sesi->id_sesi))
            ->assertRedirect(route('dashboard.durasi'));
        $this->assertSame('Berhenti Awal', $sesi->fresh()->status_sesi);
        $this->assertSame('Tersedia', $unit1->fresh()->status_unit);

        // Start another walk-in and finish normally
        $this->actingAs($staff)->post(route('dashboard.durasi.walk-in'), [
            'id_unit' => $unit1->id_unit,
            'nama_pelanggan' => 'Reza',
            'durasi_jam' => 1,
            'metode_bayar' => 'QRIS',
        ]);
        $sesi2 = SesiSewa::latest('id_sesi')->first();
        $this->actingAs($staff)->post(route('dashboard.durasi.finish', $sesi2->id_sesi))
            ->assertRedirect(route('dashboard.durasi'));
        $this->assertSame('Selesai', $sesi2->fresh()->status_sesi);
        $this->assertSame(0, $sesi2->fresh()->sisa_menit);
        $this->assertSame('Tersedia', $unit1->fresh()->status_unit);
    }
}
