<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginPerPeranTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pemilik;

    private User $karyawan;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $pemilikRole = Role::firstOrCreate(['slug' => 'pemilik_toko'], ['name' => 'Pemilik Toko']);
        $karyawanRole = Role::firstOrCreate(['slug' => 'karyawan'], ['name' => 'Karyawan']);

        $this->admin = User::create([
            'name' => 'Admin Test',
            'username' => 'admin_login',
            'email' => 'admin_login@test.local',
            'password' => Hash::make('rahasia123'),
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->pemilik = User::create([
            'name' => 'Pemilik Test',
            'username' => 'pemilik_login',
            'email' => 'pemilik_login@test.local',
            'password' => Hash::make('rahasia123'),
            'role_id' => $pemilikRole->id,
            'is_active' => true,
        ]);

        $this->karyawan = User::create([
            'name' => 'Karyawan Test',
            'username' => 'karyawan_login',
            'email' => 'karyawan_login@test.local',
            'password' => Hash::make('rahasia123'),
            'role_id' => $karyawanRole->id,
            'is_active' => true,
        ]);
    }

    public function test_login_berhasil_diarahkan_ke_dashboard_sesuai_peran(): void
    {
        $this->post(route('login.attempt'), [
            'username' => 'admin_login',
            'password' => 'rahasia123',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
        $this->post(route('logout'));

        $this->post(route('login.attempt'), [
            'username' => 'pemilik_login',
            'password' => 'rahasia123',
        ])->assertRedirect(route('pemilik.dashboard'));
        $this->assertAuthenticatedAs($this->pemilik);
        $this->post(route('logout'));

        $this->post(route('login.attempt'), [
            'username' => 'karyawan_login',
            'password' => 'rahasia123',
        ])->assertRedirect(route('karyawan.dashboard'));
        $this->assertAuthenticatedAs($this->karyawan);
    }

    public function test_login_gagal_dengan_kata_sandi_salah(): void
    {
        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'username' => 'pemilik_login',
                'password' => 'salah_banget',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak_saat_login(): void
    {
        $this->karyawan->update(['is_active' => false]);

        $this->from(route('login'))
            ->post(route('login.attempt'), [
                'username' => 'karyawan_login',
                'password' => 'rahasia123',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_logout_berhasil_mengeluarkan_pengguna(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_halaman_terproteksi(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('pemilik.dashboard'))->assertRedirect(route('login'));
        $this->get(route('karyawan.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->get(route('pemasukan.riwayat'))->assertRedirect(route('login'));
    }

    public function test_setiap_peran_ditolak_saat_membuka_halaman_bukan_haknya(): void
    {
        // Karyawan ditolak ke halaman kelola pengguna & dashboard Admin/Pemilik
        $this->actingAs($this->karyawan)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->karyawan)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->karyawan)->get(route('pemilik.dashboard'))->assertForbidden();

        // Admin ditolak ke modul pemasukan & dashboard Pemilik/Karyawan
        $this->actingAs($this->admin)->get(route('pemasukan.riwayat'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemilik.dashboard'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('karyawan.dashboard'))->assertForbidden();

        // Pemilik ditolak ke halaman kelola pengguna & dashboard Admin/Karyawan
        $this->actingAs($this->pemilik)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->pemilik)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->pemilik)->get(route('karyawan.dashboard'))->assertForbidden();
    }
}
