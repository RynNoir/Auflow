<?php

namespace Database\Factories;

use App\Models\Cabang;
use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default: pengeluaran hari ini yang dicatat Admin Cabang dari cabang yang sama.
 *
 * @extends Factory<Pengeluaran>
 */
class PengeluaranFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cabang_id' => Cabang::factory(),
            'user_id' => fn (array $attributes) => User::factory()->adminCabang()->state([
                'cabang_id' => $attributes['cabang_id'],
            ]),
            'kategori' => 'listrik_air',
            'jumlah' => fake()->numberBetween(1, 50) * 10000,
            'tanggal' => now()->toDateString(),
            'keterangan' => null,
        ];
    }
}
