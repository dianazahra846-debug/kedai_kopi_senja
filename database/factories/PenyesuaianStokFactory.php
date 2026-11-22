<?php

namespace Database\Factories;

use App\Models\Bahan;
use App\Models\PenyesuaianStok;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<PenyesuaianStok>
 */
class PenyesuaianStokFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Membuat catatan penyesuaian acak beserta relasi bahan dan akun Manajer.
        return [
            'id_bahan' => Bahan::factory(),
            'id_user' => fn (): int => User::query()->where('role', 'Manajer')->value('id_user')
                ?? User::create([
                    'nama' => fake()->name(),
                    'username' => fake()->unique()->userName(),
                    'password' => Hash::make(fake()->password()),
                    'role' => 'Manajer',
                ])->id_user,
            'jenis' => 'Opname',
            'perubahan' => fake()->randomElement([-1, 1]) * fake()->randomFloat(2, 0.01, 10),
            'alasan' => fake()->sentence(),
        ];
    }
}
