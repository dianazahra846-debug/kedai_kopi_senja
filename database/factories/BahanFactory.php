<?php

namespace Database\Factories;

use App\Models\Bahan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bahan>
 */
class BahanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Membuat bahan contoh dengan stok dan harga awal untuk pengujian/factory.
        return [
            'nama_bahan' => fake()->unique()->words(2, true),
            'satuan_dasar' => fake()->randomElement(['g', 'ml', 'pcs']),
            'stok' => 100,
            'batas_minimum' => 10,
            'harga_per_satuan' => 100,
        ];
    }
}
