<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Reservasi;
use App\Models\SesiSewa;
use App\Models\UnitPs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublicAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_home_renders_dynamic_units_without_customer_login_in_navbar(): void
    {
        UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Tersedia',
        ]);

        UnitPs::create([
            'nama_unit' => 'Unit PS 2',
            'jenis_unit' => 'PS3 Super Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Tersedia',
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Rental &amp; Booking PS3', false);
        $response->assertSee('Lihat Ketersediaan Unit');
        $response->assertSee('Jadwal Real-Time Hari Ini');
        $response->assertSee('Portal Petugas');
        $response->assertDontSee('5 Unit');
    }

    public function test_public_status_api_returns_live_unit_statuses_and_all_full_banner_data(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $unit1 = UnitPs::create([
            'nama_unit' => 'Unit PS 1',
            'jenis_unit' => 'PS3 Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Sedang Digunakan',
        ]);

        $unit2 = UnitPs::create([
            'nama_unit' => 'Unit PS 2',
            'jenis_unit' => 'PS3 Super Slim • TV LED 32"',
            'tarif_per_jam' => 5000,
            'status_unit' => 'Dipesan',
        ]);

        $pelanggan = Pelanggan::create([
            'nama_pelanggan' => 'Andi',
            'no_whatsapp' => '08123456789',
        ]);

        SesiSewa::create([
            'id_unit' => $unit1->id_unit,
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'waktu_mulai_aktual' => $now->copy()->subMinutes(15),
            'durasi_menit' => 60,
            'sisa_menit' => 45,
            'status_sesi' => 'Berjalan',
        ]);

        Reservasi::create([
            'kode_reservasi' => 'RSV-TEST-001',
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_unit' => $unit2->id_unit,
            'tanggal_booking' => $now->toDateString(),
            'jadwal_mulai' => $now->copy()->addHour()->startOfHour(),
            'durasi_jam' => 1,
            'status_reservasi' => 'Menunggu Check-in',
        ]);

        $response = $this->getJson('/api/public/units-status');

        $response->assertStatus(200)
            ->assertJsonPath('total_units', 2)
            ->assertJsonPath('available_units', 0)
            ->assertJsonPath('all_full', true)
            ->assertJsonStructure([
                'updated_at',
                'tanggal',
                'tanggal_label',
                'total_units',
                'available_units',
                'all_full',
                'earliest_available_time',
                'units' => [
                    '*' => ['id_unit', 'nama_unit', 'jenis_unit', 'tarif_per_jam', 'tarif_label', 'status_unit', 'status_detail', 'booking_url'],
                ],
                'slots',
            ]);
    }
}
