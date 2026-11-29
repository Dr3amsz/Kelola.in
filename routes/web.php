<?php

use App\Http\Controllers\Admin\RoleAccessController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ProfileController;
use App\Models\Pemasukan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Kelola.in (Sistem Informasi Toko Sembako)
|--------------------------------------------------------------------------
*/

// Halaman utama: jika belum login arahkan ke login, jika sudah login arahkan sesuai role
Route::get('/', function () {
    if (! Auth::check()) {
        return redirect()->route('login');
    }

    $roleSlug = Auth::user()->role?->slug;

    return match ($roleSlug) {
        'admin' => redirect()->route('admin.dashboard'),
        'pemilik_toko' => redirect()->route('pemilik.dashboard'),
        'karyawan' => redirect()->route('karyawan.dashboard'),
        default => redirect()->route('login'),
    };
});

// 1. Modul Autentikasi & Hak Akses (Fadilah)
require __DIR__.'/modules/auth.php';

// 2. Rute Terproteksi Sesi (Harus Login)
Route::middleware(['auth'])->group(function () {

    // Modul Profil Pengguna (Dapat diakses oleh Admin, Pemilik Toko, dan Karyawan)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // -------------------------------------------------------------
    // RUTE KHUSUS ROLE ADMIN (Manajemen Pengguna, Otorisasi, & Sistem)
    // -------------------------------------------------------------
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', function () {
            $totalUsers = User::count();
            $activeUsers = User::where('is_active', true)->count();
            $inactiveUsers = User::where('is_active', false)->count();

            // Ringkasan sistem: jumlah user per peran (Admin, Pemilik Toko, Karyawan)
            $roleCounts = [
                'admin' => User::whereHas('role', fn ($q) => $q->where('slug', 'admin'))->count(),
                'pemilik_toko' => User::whereHas('role', fn ($q) => $q->where('slug', 'pemilik_toko'))->count(),
                'karyawan' => User::whereHas('role', fn ($q) => $q->where('slug', 'karyawan'))->count(),
            ];

            // Aktivitas terbaru: 5 user yang terakhir dibuat
            $recentUsers = User::with('role')->latest()->take(5)->get();

            return view('dashboard.admin', compact(
                'totalUsers',
                'activeUsers',
                'inactiveUsers',
                'roleCounts',
                'recentUsers'
            ));
        })->name('dashboard');

        // Modul 1: Kelola Data Pengguna (CRUD & Toggle Status)
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::resource('users', UserController::class);

        // Modul 2: Kelola Hak Akses Pengguna (Role Assignment)
        Route::get('/hak-akses', [RoleAccessController::class, 'index'])->name('hak-akses.index');
        Route::get('/hak-akses/{user}/edit', [RoleAccessController::class, 'edit'])->name('hak-akses.edit');
        Route::put('/hak-akses/{user}', [RoleAccessController::class, 'update'])->name('hak-akses.update');
    });

    // Rute Pemilik Toko
    Route::middleware(['role:pemilik_toko'])->prefix('pemilik')->name('pemilik.')->group(function () {
        Route::get('/dashboard', function () {
            $pemasukanHariIni = Pemasukan::whereDate('tanggal', today())->sum('nominal');
            $totalPemasukanHariIni = Pemasukan::whereDate('tanggal', today())->count();

            $statusAggregates = Pemasukan::selectRaw('status, COUNT(*) as jumlah, COALESCE(SUM(nominal), 0) as total')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            $ringkasanStatus = collect(Pemasukan::daftarStatus())
                ->map(function (string $label, string $status) use ($statusAggregates): array {
                    $row = $statusAggregates->get($status);

                    return [
                        'status' => $status,
                        'label' => $label,
                        'jumlah' => (int) ($row->jumlah ?? 0),
                        'total' => (float) ($row->total ?? 0),
                    ];
                })
                ->all();

            $riwayatPemasukan = Pemasukan::with('user')
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->take(5)
                ->get();

            $notifikasiTerbaru = Auth::user()->notifications()->latest()->take(5)->get();

            return view('dashboard.pemilik', compact(
                'pemasukanHariIni',
                'totalPemasukanHariIni',
                'ringkasanStatus',
                'riwayatPemasukan',
                'notifikasiTerbaru'
            ));
        })->name('dashboard');

        // Modul RORIS (Nadrina)
        require __DIR__.'/modules/roris.php';
    });

    // Modul Pemasukan Harian — Immanuel (Pemilik Toko & Karyawan)
    Route::middleware(['role:pemilik_toko,karyawan'])
        ->prefix('pemasukan')
        ->name('pemasukan.')
        ->group(function () {
            require __DIR__.'/modules/pemasukan.php';
        });

    // Rute Karyawan
    Route::middleware(['role:karyawan'])->prefix('karyawan')->name('karyawan.')->group(function () {
        Route::get('/dashboard', function () {
            $userId = Auth::id();

            $pemasukanHariIni = Pemasukan::where('user_id', $userId)
                ->whereDate('tanggal', today())
                ->sum('nominal');
            $jumlahPemasukanHariIni = Pemasukan::where('user_id', $userId)
                ->whereDate('tanggal', today())
                ->count();

            $statusAggregates = Pemasukan::where('user_id', $userId)
                ->selectRaw('status, COUNT(*) as jumlah, COALESCE(SUM(nominal), 0) as total')
                ->groupBy('status')
                ->get()
                ->keyBy('status');

            $ringkasanStatus = collect(Pemasukan::daftarStatus())
                ->map(function (string $label, string $status) use ($statusAggregates): array {
                    $row = $statusAggregates->get($status);

                    return [
                        'status' => $status,
                        'label' => $label,
                        'jumlah' => (int) ($row->jumlah ?? 0),
                        'total' => (float) ($row->total ?? 0),
                    ];
                })
                ->all();

            $notifikasiTerbaru = Auth::user()->notifications()->latest()->take(5)->get();

            return view('dashboard.karyawan', compact(
                'pemasukanHariIni',
                'jumlahPemasukanHariIni',
                'ringkasanStatus',
                'notifikasiTerbaru'
            ));
        })->name('dashboard');
    });

    require __DIR__.'/modules/barang.php';

});
