<?php

namespace Tests\Feature;

use App\Models\LogAktivitas;
use App\Models\Pemasukan;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StatusPemasukanBerubahNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PemasukanTest extends TestCase
{
    use RefreshDatabase;

    private User $pemilik;

    private User $karyawan;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $adminRole = Role::firstOrCreate(['slug' => 'admin'], ['name' => 'Admin']);
        $pemilikRole = Role::firstOrCreate(['slug' => 'pemilik_toko'], ['name' => 'Pemilik Toko']);
        $karyawanRole = Role::firstOrCreate(['slug' => 'karyawan'], ['name' => 'Karyawan']);

        $this->admin = User::create([
            'name' => 'Admin Toko',
            'username' => 'admin_test',
            'email' => 'admin@test.local',
            'password' => Hash::make('password123'),
            'role_id' => $adminRole->id,
            'is_active' => true,
        ]);

        $this->pemilik = User::create([
            'name' => 'Pemilik Toko',
            'username' => 'pemilik_test',
            'email' => 'pemilik@test.local',
            'password' => Hash::make('password123'),
            'role_id' => $pemilikRole->id,
            'is_active' => true,
        ]);

        $this->karyawan = User::create([
            'name' => 'Budi Kasir',
            'username' => 'karyawan_test',
            'email' => 'karyawan@test.local',
            'password' => Hash::make('password123'),
            'role_id' => $karyawanRole->id,
            'is_active' => true,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_modul_pemasukan(): void
    {
        $pemasukan = Pemasukan::factory()->create(['user_id' => $this->pemilik->id]);

        $this->get(route('pemasukan.create'))->assertRedirect(route('login'));
        $this->post(route('pemasukan.store'), [])->assertRedirect(route('login'));
        $this->get(route('pemasukan.riwayat'))->assertRedirect(route('login'));
        $this->get(route('pemasukan.show', $pemasukan))->assertRedirect(route('login'));
        $this->get(route('pemasukan.edit', $pemasukan))->assertRedirect(route('login'));
        $this->put(route('pemasukan.update', $pemasukan), [])->assertRedirect(route('login'));
        $this->patch(route('pemasukan.status', $pemasukan), [])->assertRedirect(route('login'));
    }

    public function test_admin_ditolak_saat_mengakses_modul_pemasukan(): void
    {
        $pemasukan = Pemasukan::factory()->create(['user_id' => $this->pemilik->id]);

        $this->actingAs($this->admin)
            ->get(route('pemasukan.create'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('pemasukan.riwayat'))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('pemasukan.store'), [
                'tanggal' => '2026-11-28',
                'nominal' => 50000,
            ])
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->patch(route('pemasukan.status', $pemasukan), [
                'status' => Pemasukan::STATUS_DIPROSES,
            ])
            ->assertForbidden();
    }

    public function test_pemilik_dan_karyawan_dapat_mengakses_form_dan_riwayat_serta_index_redirect_ke_riwayat(): void
    {
        foreach ([$this->pemilik, $this->karyawan] as $user) {
            $this->actingAs($user)
                ->get(route('pemasukan.index'))
                ->assertRedirect(route('pemasukan.riwayat'));

            $this->actingAs($user)
                ->get(route('pemasukan.create'))
                ->assertOk()
                ->assertSee('Catat Pemasukan Harian');

            $this->actingAs($user)
                ->get(route('pemasukan.riwayat'))
                ->assertOk()
                ->assertSee('Riwayat Pemasukan');
        }
    }

    public function test_pemilik_dan_karyawan_dapat_menyimpan_pemasukan_dengan_status_awal_diajukan(): void
    {
        $this->actingAs($this->pemilik)
            ->post(route('pemasukan.store'), [
                'tanggal' => '2026-11-27',
                'nominal' => 250000,
                'catatan' => 'Setoran penjualan pemilik',
                'status' => Pemasukan::STATUS_SELESAI,
            ])
            ->assertRedirect(route('pemasukan.riwayat'));

        $this->assertDatabaseHas('pemasukan_harian', [
            'user_id' => $this->pemilik->id,
            'nominal' => 250000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => 'Setoran penjualan pemilik',
        ]);

        $this->actingAs($this->karyawan)
            ->post(route('pemasukan.store'), [
                'tanggal' => '2026-11-28',
                'nominal' => 175000,
                'catatan' => 'Penjualan shift pagi',
            ])
            ->assertRedirect(route('pemasukan.riwayat'));

        $this->assertDatabaseHas('pemasukan_harian', [
            'user_id' => $this->karyawan->id,
            'nominal' => 175000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => 'Penjualan shift pagi',
        ]);
    }

    public function test_validasi_gagal_jika_tanggal_kosong_atau_nominal_kosong_nol_atau_negatif(): void
    {
        $this->actingAs($this->karyawan)
            ->from(route('pemasukan.create'))
            ->post(route('pemasukan.store'), [
                'tanggal' => '',
                'nominal' => '',
            ])
            ->assertRedirect(route('pemasukan.create'))
            ->assertSessionHasErrors(['tanggal', 'nominal']);

        $this->actingAs($this->karyawan)
            ->post(route('pemasukan.store'), [
                'tanggal' => '2026-11-28',
                'nominal' => 0,
            ])
            ->assertSessionHasErrors(['nominal']);

        $this->actingAs($this->karyawan)
            ->post(route('pemasukan.store'), [
                'tanggal' => '2026-11-28',
                'nominal' => -10000,
            ])
            ->assertSessionHasErrors(['nominal']);

        $this->assertDatabaseCount('pemasukan_harian', 0);
    }

    public function test_data_berstatus_diajukan_dapat_diubah_dan_ditolak_jika_status_bukan_diajukan(): void
    {
        $pemasukan = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'tanggal' => '2026-11-20',
            'nominal' => 100000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => 'Catatan awal',
        ]);

        $this->actingAs($this->karyawan)
            ->get(route('pemasukan.edit', $pemasukan))
            ->assertOk();

        $this->actingAs($this->karyawan)
            ->put(route('pemasukan.update', $pemasukan), [
                'tanggal' => '2026-11-21',
                'nominal' => 125000,
                'catatan' => 'Catatan diperbarui',
            ])
            ->assertRedirect(route('pemasukan.show', $pemasukan));

        $this->assertDatabaseHas('pemasukan_harian', [
            'id' => $pemasukan->id,
            'nominal' => 125000,
            'catatan' => 'Catatan diperbarui',
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        foreach ([Pemasukan::STATUS_DIPROSES, Pemasukan::STATUS_SELESAI, Pemasukan::STATUS_DITOLAK] as $status) {
            $pemasukan->update(['status' => $status]);

            $this->actingAs($this->pemilik)
                ->get(route('pemasukan.edit', $pemasukan))
                ->assertForbidden();

            $this->actingAs($this->pemilik)
                ->put(route('pemasukan.update', $pemasukan), [
                    'tanggal' => '2026-11-22',
                    'nominal' => 999999,
                    'catatan' => 'Tidak boleh berubah',
                ])
                ->assertForbidden();

            $this->actingAs($this->karyawan)
                ->get(route('pemasukan.show', $pemasukan))
                ->assertOk()
                ->assertDontSee(route('pemasukan.edit', $pemasukan));
        }
    }

    public function test_pemilik_dapat_mengubah_status_sesuai_alur_valid(): void
    {
        $pemasukanA = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        // diajukan -> diproses -> selesai
        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukanA), ['status' => Pemasukan::STATUS_DIPROSES])
            ->assertRedirect(route('pemasukan.show', $pemasukanA));

        $this->assertSame(Pemasukan::STATUS_DIPROSES, $pemasukanA->fresh()->status);

        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukanA), ['status' => Pemasukan::STATUS_SELESAI])
            ->assertRedirect(route('pemasukan.show', $pemasukanA));

        $this->assertSame(Pemasukan::STATUS_SELESAI, $pemasukanA->fresh()->status);

        // diajukan -> ditolak
        $pemasukanB = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukanB), ['status' => Pemasukan::STATUS_DITOLAK])
            ->assertRedirect(route('pemasukan.show', $pemasukanB));

        $this->assertSame(Pemasukan::STATUS_DITOLAK, $pemasukanB->fresh()->status);

        // diproses -> ditolak
        $pemasukanC = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_DIPROSES,
        ]);

        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukanC), ['status' => Pemasukan::STATUS_DITOLAK])
            ->assertRedirect(route('pemasukan.show', $pemasukanC));

        $this->assertSame(Pemasukan::STATUS_DITOLAK, $pemasukanC->fresh()->status);
    }

    public function test_transisi_status_tidak_valid_ditolak_di_server(): void
    {
        // diajukan -> selesai (melompati diproses) harus ditolak
        $diajukan = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($this->pemilik)
            ->from(route('pemasukan.show', $diajukan))
            ->patch(route('pemasukan.status', $diajukan), ['status' => Pemasukan::STATUS_SELESAI])
            ->assertRedirect(route('pemasukan.show', $diajukan))
            ->assertSessionHasErrors('status');

        $this->assertSame(Pemasukan::STATUS_DIAJUKAN, $diajukan->fresh()->status);

        // status final selesai & ditolak tidak bisa diubah lagi
        $selesai = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_SELESAI,
        ]);

        $this->actingAs($this->pemilik)
            ->from(route('pemasukan.show', $selesai))
            ->patch(route('pemasukan.status', $selesai), ['status' => Pemasukan::STATUS_DITOLAK])
            ->assertRedirect(route('pemasukan.show', $selesai))
            ->assertSessionHasErrors('status');

        $this->assertSame(Pemasukan::STATUS_SELESAI, $selesai->fresh()->status);

        $ditolak = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_DITOLAK,
        ]);

        $this->actingAs($this->pemilik)
            ->from(route('pemasukan.show', $ditolak))
            ->patch(route('pemasukan.status', $ditolak), ['status' => Pemasukan::STATUS_DIAJUKAN])
            ->assertRedirect(route('pemasukan.show', $ditolak))
            ->assertSessionHasErrors('status');

        $this->assertSame(Pemasukan::STATUS_DITOLAK, $ditolak->fresh()->status);
    }

    public function test_karyawan_tidak_dapat_mengubah_status_pemasukan(): void
    {
        $pemasukan = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($this->karyawan)
            ->patch(route('pemasukan.status', $pemasukan), ['status' => Pemasukan::STATUS_DIPROSES])
            ->assertForbidden();

        $this->assertSame(Pemasukan::STATUS_DIAJUKAN, $pemasukan->fresh()->status);
    }

    public function test_pencarian_dan_filter_riwayat_mengembalikan_data_yang_sesuai(): void
    {
        Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'tanggal' => '2026-11-05',
            'nominal' => 111000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => 'Penjualan Beras Pandan',
        ]);

        Pemasukan::factory()->create([
            'user_id' => $this->pemilik->id,
            'tanggal' => '2026-11-15',
            'nominal' => 222000,
            'status' => Pemasukan::STATUS_SELESAI,
            'catatan' => 'Setoran Minyak Goreng',
        ]);

        Pemasukan::factory()->create([
            'user_id' => $this->pemilik->id,
            'tanggal' => '2026-11-25',
            'nominal' => 333000,
            'status' => Pemasukan::STATUS_DITOLAK,
            'catatan' => 'Selisih kas sore',
        ]);

        // Filter kata kunci catatan
        $this->actingAs($this->pemilik)
            ->get(route('pemasukan.riwayat', ['search' => 'Beras']))
            ->assertOk()
            ->assertSee('Penjualan Beras Pandan')
            ->assertDontSee('Setoran Minyak Goreng')
            ->assertDontSee('Selisih kas sore');

        // Filter kata kunci nama pencatat
        $this->actingAs($this->pemilik)
            ->get(route('pemasukan.riwayat', ['search' => 'Budi Kasir']))
            ->assertOk()
            ->assertSee('Penjualan Beras Pandan')
            ->assertDontSee('Setoran Minyak Goreng');

        // Filter rentang tanggal
        $this->actingAs($this->pemilik)
            ->get(route('pemasukan.riwayat', ['dari' => '2026-11-10', 'sampai' => '2026-11-20']))
            ->assertOk()
            ->assertSee('Setoran Minyak Goreng')
            ->assertDontSee('Penjualan Beras Pandan')
            ->assertDontSee('Selisih kas sore');

        // Filter status
        $this->actingAs($this->pemilik)
            ->get(route('pemasukan.riwayat', ['status' => Pemasukan::STATUS_DITOLAK]))
            ->assertOk()
            ->assertSee('Selisih kas sore')
            ->assertDontSee('Penjualan Beras Pandan')
            ->assertDontSee('Setoran Minyak Goreng');
    }

    public function test_dashboard_pemilik_dan_karyawan_menampilkan_ringkasan_pemasukan(): void
    {
        Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'tanggal' => now()->toDateString(),
            'nominal' => 150000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => 'Catatan dashboard test',
        ]);

        $this->actingAs($this->pemilik)
            ->get(route('pemilik.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Pemasukan per Status')
            ->assertSee('Riwayat Pemasukan Terbaru')
            ->assertSee('Catatan dashboard test');

        $this->actingAs($this->karyawan)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Ringkasan Pemasukan Saya per Status')
            ->assertSee('Pemasukan Dicatat Hari Ini');
    }

    public function test_notifikasi_terkirim_saat_status_berubah_dan_dapat_ditandai_dibaca(): void
    {
        $pemasukanKaryawan = Pemasukan::factory()->create([
            'user_id' => $this->karyawan->id,
            'tanggal' => '2026-11-28',
            'nominal' => 200000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        // Pemilik mengubah status pemasukan karyawan -> notifikasi terkirim ke karyawan
        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukanKaryawan), [
                'status' => Pemasukan::STATUS_DIPROSES,
            ])
            ->assertRedirect(route('pemasukan.show', $pemasukanKaryawan));

        $this->assertCount(1, $this->karyawan->fresh()->unreadNotifications);

        $notifikasi = $this->karyawan->fresh()->notifications->first();
        $this->assertSame(StatusPemasukanBerubahNotification::class, $notifikasi->type);
        $this->assertSame(Pemasukan::STATUS_DIAJUKAN, $notifikasi->data['status_lama']);
        $this->assertSame(Pemasukan::STATUS_DIPROSES, $notifikasi->data['status_baru']);

        // Tampil di dashboard karyawan dan bisa ditandai sudah dibaca
        $this->actingAs($this->karyawan)
            ->get(route('karyawan.dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi Terbaru')
            ->assertSee('Tandai sudah dibaca');

        $this->actingAs($this->karyawan)
            ->post(route('pemasukan.notifikasi.baca'))
            ->assertRedirect();

        $this->assertCount(0, $this->karyawan->fresh()->unreadNotifications);

        // Jika pencatat sama dengan pengubah status, notifikasi tidak dikirim
        Notification::fake();

        $pemasukanPemilik = Pemasukan::factory()->create([
            'user_id' => $this->pemilik->id,
            'status' => Pemasukan::STATUS_DIAJUKAN,
        ]);

        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukanPemilik), [
                'status' => Pemasukan::STATUS_DIPROSES,
            ]);

        Notification::assertNothingSent();
    }

    public function test_log_aktivitas_tercatat_dan_hanya_dapat_diakses_pemilik(): void
    {
        // 1. Catat pemasukan baru
        $this->actingAs($this->karyawan)
            ->post(route('pemasukan.store'), [
                'tanggal' => '2026-11-28',
                'nominal' => 150000,
                'catatan' => 'Penjualan pagi',
            ])
            ->assertRedirect(route('pemasukan.riwayat'));

        $pemasukan = Pemasukan::firstOrFail();

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->karyawan->id,
            'aksi' => 'Catat Pemasukan',
            'subjek_type' => Pemasukan::class,
            'subjek_id' => $pemasukan->id,
        ]);

        // 2. Ubah data pemasukan
        $this->actingAs($this->karyawan)
            ->put(route('pemasukan.update', $pemasukan), [
                'tanggal' => '2026-11-28',
                'nominal' => 175000,
                'catatan' => 'Penjualan pagi direvisi',
            ])
            ->assertRedirect(route('pemasukan.show', $pemasukan));

        $this->assertDatabaseHas('log_aktivitas', [
            'user_id' => $this->karyawan->id,
            'aksi' => 'Ubah Pemasukan',
            'subjek_id' => $pemasukan->id,
        ]);

        // 3. Ubah status pemasukan (menyertakan status lama & baru)
        $this->actingAs($this->pemilik)
            ->patch(route('pemasukan.status', $pemasukan), [
                'status' => Pemasukan::STATUS_DIPROSES,
            ])
            ->assertRedirect(route('pemasukan.show', $pemasukan));

        $logStatus = LogAktivitas::where('aksi', 'Ubah Status Pemasukan')->first();
        $this->assertNotNull($logStatus);
        $this->assertSame($this->pemilik->id, $logStatus->user_id);
        $this->assertStringContainsString('Diajukan', $logStatus->deskripsi);
        $this->assertStringContainsString('Diproses', $logStatus->deskripsi);

        // Karyawan dan Admin ditolak mengakses halaman log
        $this->actingAs($this->karyawan)->get(route('pemasukan.log'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('pemasukan.log'))->assertForbidden();

        // Pemilik dapat mengakses halaman log
        $this->actingAs($this->pemilik)
            ->get(route('pemasukan.log'))
            ->assertOk()
            ->assertSee('Log Aktivitas')
            ->assertSee('Ubah Status Pemasukan');
    }
}
