<?php

namespace Database\Factories;

use App\Models\Pemasukan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pemasukan>
 */
class PemasukanFactory extends Factory
{
    protected $model = Pemasukan::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $catatanList = [
            'Penjualan harian shift pagi',
            'Penjualan harian shift sore',
            'Setoran penjualan beras dan minyak goreng',
            'Pemasukan penjualan gula, telur, dan tepung',
            'Pemasukan warung harian',
            'Setoran penjualan sembako mingguan',
        ];

        return [
            'tanggal' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'user_id' => User::query()->inRandomOrder()->value('id') ?? User::factory(),
            'nominal' => fake()->numberBetween(50, 2500) * 1000,
            'status' => Pemasukan::STATUS_DIAJUKAN,
            'catatan' => fake()->randomElement($catatanList),
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => $status,
        ]);
    }
}
