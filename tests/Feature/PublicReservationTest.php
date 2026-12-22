<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\UnitPs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservation_form_renders_and_preselects_unit(): void
    {
        $unit = UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Tersedia',
        ]);

        $response = $this->get('/reservasi?unit_id=' . $unit->id_unit);

        $response->assertStatus(200);
        $response->assertSee('Buat Reservasi Unit');
        $response->assertSee('Ringkasan Pemesanan');
        $response->assertSee('Unit PS 1');
    }

    public function test_cash_reservation_creates_records_updates_unit_and_shows_receipt_and_pdf(): void
    {
        $unit = UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Tersedia',
        ]);

        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $response = $this->post('/reservasi', [
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $today,
            'jadwal_mulai' => '13:00',
            'durasi_jam' => 2,
            'nama_pelanggan' => 'Andi Wijaya',
            'no_whatsapp' => '081234567890',
            'metode_bayar' => 'Cash',
        ]);

        $reservasi = Reservasi::first();
        $this->assertNotNull($reservasi);
        $this->assertSame('Menunggu Check-in', $reservasi->status_reservasi);

        $pembayaran = Pembayaran::first();
        $this->assertNotNull($pembayaran);
        $this->assertSame('Belum Bayar', $pembayaran->status_pembayaran);
        $this->assertEquals(10000, (float) $pembayaran->jumlah_bayar);

        $this->assertSame('Dipesan', $unit->fresh()->status_unit);

        $response->assertRedirect(route('bukti-pembayaran.show', ['kode_reservasi' => $reservasi->kode_reservasi]));

        $receiptResponse = $this->get('/bukti-pembayaran/' . $reservasi->kode_reservasi);
        $receiptResponse->assertStatus(200)
            ->assertSee($reservasi->kode_reservasi)
            ->assertSee('Andi Wijaya')
            ->assertSee('13:20 WIB')
            ->assertSee('Grace Period Cash');

        $pdfResponse = $this->get('/bukti-pembayaran/' . $reservasi->kode_reservasi . '/pdf');
        $pdfResponse->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('content-type'));
    }

    public function test_qris_reservation_uploads_proof_and_prevents_double_booking(): void
    {
        Storage::fake('public');

        $unit = UnitPs::create([
            'nama_unit' => 'Unit PS 2',
            'jenis_unit' => 'PS3 Super Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Tersedia',
        ]);

        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();

        $response = $this->post('/reservasi', [
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $tomorrow,
            'jadwal_mulai' => '10:00',
            'durasi_jam' => 2,
            'nama_pelanggan' => 'Budi Santoso',
            'no_whatsapp' => '082198765432',
            'metode_bayar' => 'QRIS',
            'bukti_bayar' => UploadedFile::fake()->image('qris.png'),
        ]);

        $reservasi = Reservasi::first();
        $this->assertNotNull($reservasi);
        $this->assertSame('Siap Check-in', $reservasi->status_reservasi);

        $pembayaran = Pembayaran::first();
        $this->assertSame('Menunggu Verifikasi', $pembayaran->status_pembayaran);
        $this->assertNotNull($pembayaran->bukti_bayar);
        Storage::disk('public')->assertExists($pembayaran->bukti_bayar);

        $response->assertRedirect(route('bukti-pembayaran.show', ['kode_reservasi' => $reservasi->kode_reservasi]));

        $qrisReceipt = $this->get('/bukti-pembayaran/' . $reservasi->kode_reservasi);
        $qrisReceipt->assertStatus(200)
            ->assertSee('Pembayaran QRIS diterima')
            ->assertSee('Menunggu verifikasi petugas saat check-in di lokasi')
            ->assertDontSee('Grace Period Cash');

        // Submitting QRIS without bukti_bayar must fail validation
        $missingProofResponse = $this->from('/reservasi')->post('/reservasi', [
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $tomorrow,
            'jadwal_mulai' => '14:00',
            'durasi_jam' => 1,
            'nama_pelanggan' => 'Dina',
            'no_whatsapp' => '085511223344',
            'metode_bayar' => 'QRIS',
        ]);
        $missingProofResponse->assertSessionHasErrors('bukti_bayar');

        // Attempt overlapping booking (11:00 - 13:00 overlaps 10:00 - 12:00)
        $conflictResponse = $this->from('/reservasi')->post('/reservasi', [
            'id_unit' => $unit->id_unit,
            'tanggal_booking' => $tomorrow,
            'jadwal_mulai' => '11:00',
            'durasi_jam' => 2,
            'nama_pelanggan' => 'Citra',
            'no_whatsapp' => '085511223344',
            'metode_bayar' => 'Cash',
        ]);

        $conflictResponse->assertRedirect('/reservasi');
        $conflictResponse->assertSessionHasErrors('jadwal_mulai');
        $this->assertSame(1, Reservasi::count());
    }

    public function test_invalid_receipt_code_shows_error_message_and_disables_buttons(): void
    {
        $response = $this->get('/bukti-pembayaran/RSV-TIDAK-ADA');

        $response->assertStatus(200)
            ->assertSee('Kode Reservasi Tidak Ditemukan')
            ->assertSee('disabled', false);
    }
}
