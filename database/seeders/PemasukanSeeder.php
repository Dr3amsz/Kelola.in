<?php

namespace Database\Seeders;

use App\Models\Pemasukan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PemasukanSeeder extends Seeder
{
    /**
     * Seed data contoh pemasukan harian dengan tanggal dan status bervariasi.
     */
    public function run(): void
    {
        $users = User::whereHas('role', function ($query): void {
            $query->whereIn('slug', ['pemilik_toko', 'karyawan']);
        })->get();

        if ($users->isEmpty()) {
            return;
        }

        $statuses = [
            Pemasukan::STATUS_DIAJUKAN,
            Pemasukan::STATUS_DIPROSES,
            Pemasukan::STATUS_SELESAI,
            Pemasukan::STATUS_DITOLAK,
        ];

        $catatanList = [
            'Penjualan harian shift pagi',
            'Penjualan harian shift sore',
            'Setoran penjualan beras dan minyak',
            'Pemasukan penjualan gula dan telur',
            'Pemasukan harian toko sembako',
            'Penjualan kebutuhan pokok harian',
        ];

        for ($i = 0; $i < 30; $i++) {
            $tanggal = $i < 4
                ? now()->toDateString()
                : now()->subDays($i)->toDateString();

            Pemasukan::factory()->create([
                'tanggal' => $tanggal,
                'user_id' => $users[$i % $users->count()]->id,
                'status' => $statuses[$i % count($statuses)],
                'catatan' => $catatanList[$i % count($catatanList)],
            ]);
        }
    }
}
