<?php

use App\Http\Controllers\Pemilik\PemasukanController;
use Illuminate\Support\Facades\Route;

// Modul Pemasukan Harian — Immanuel
// Middleware role:pemilik_toko,karyawan, prefix 'pemasukan', nama 'pemasukan.*'

Route::get('/', [PemasukanController::class, 'index'])->name('index');
Route::get('/riwayat', [PemasukanController::class, 'riwayat'])->name('riwayat');
Route::get('/tambah', [PemasukanController::class, 'create'])->name('create');
Route::post('/', [PemasukanController::class, 'store'])->name('store');
Route::get('/{pemasukan}', [PemasukanController::class, 'show'])->name('show');
Route::get('/{pemasukan}/edit', [PemasukanController::class, 'edit'])->name('edit');
Route::put('/{pemasukan}', [PemasukanController::class, 'update'])->name('update');
Route::patch('/{pemasukan}/status', [PemasukanController::class, 'updateStatus'])
    ->middleware('role:pemilik_toko')
    ->name('status');
