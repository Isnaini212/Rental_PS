<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk Sistem Internal');
        $response->assertSee('Portal Manajemen');
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'staff',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_staff_and_admin_redirect_to_durasi_and_owner_to_laporan_transaksi(): void
    {
        $staff = User::create([
            'nama_user' => 'Rafi Fadhillah',
            'username' => 'staff',
            'password' => 'password',
            'role' => 'staff',
        ]);

        $admin = User::create([
            'nama_user' => 'Administrator',
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $owner = User::create([
            'nama_user' => 'Bapak Wahidin',
            'username' => 'owner',
            'password' => 'password',
            'role' => 'owner',
        ]);

        $this->post('/login', ['username' => $staff->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard.durasi'));
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', ['username' => $admin->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard.durasi'));
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', ['username' => $owner->username, 'password' => 'password'])
            ->assertRedirect(route('dashboard.laporan-transaksi'));
    }

    public function test_rbac_access_controls_per_role(): void
    {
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

        $admin = User::create([
            'nama_user' => 'Administrator',
            'username' => 'admin',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // Staff access
        $this->actingAs($staff)->get('/dashboard/durasi')->assertStatus(200);
        $this->actingAs($staff)->get('/dashboard/check-in')->assertStatus(200);
        $this->actingAs($staff)->get('/dashboard/laporan-booking')->assertStatus(200);
        $this->actingAs($staff)->get('/dashboard/verifikasi-pembayaran')->assertStatus(200);
        $this->actingAs($staff)->get('/dashboard/nota/1')->assertStatus(200);
        $this->actingAs($staff)->get('/dashboard/laporan-transaksi')
            ->assertStatus(403)
            ->assertSee('Anda Tidak Memiliki Hak Akses');

        // Owner access
        $this->actingAs($owner)->get('/dashboard/laporan-booking')->assertStatus(200);
        $this->actingAs($owner)->get('/dashboard/laporan-transaksi')->assertStatus(200);
        $this->actingAs($owner)->get('/dashboard/durasi')->assertStatus(403);
        $this->actingAs($owner)->get('/dashboard/check-in')->assertStatus(403);

        // Admin access
        $this->actingAs($admin)->get('/dashboard/durasi')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboard/check-in')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboard/laporan-booking')->assertStatus(200);
        $this->actingAs($admin)->get('/dashboard/laporan-transaksi')->assertStatus(200);
    }
}
