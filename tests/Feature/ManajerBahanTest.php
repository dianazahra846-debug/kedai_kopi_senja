<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManajerBahanTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_save_stock_and_minimum_and_see_low_stock(): void
    {
        $manager = $this->createManager();
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji Kopi',
            'satuan_dasar' => 'g',
            'stok' => 75,
            'batas_minimum' => 50,
        ]);

        $this->actingAs($manager)
            ->from(route('manajer.bahan.index'))
            ->put(route('manajer.bahan.update', $bahan->id_bahan), [
                'nama_bahan' => 'Biji Kopi',
                'satuan_dasar' => 'g',
                'stok' => '49.99',
                'batas_minimum' => '50',
            ])
            ->assertRedirect(route('manajer.bahan.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bahans', [
            'id_bahan' => $bahan->id_bahan,
            'stok' => '49.99',
            'batas_minimum' => '50',
        ]);

        $this->get(route('manajer.bahan.index'))
            ->assertOk()
            ->assertSeeText('Menipis')
            ->assertSeeText('49,99 g');

        $this->get(route('manajer.laporan.bahan-menipis'))
            ->assertOk()
            ->assertSeeText('Biji Kopi');
    }

    public function test_stock_equal_to_minimum_is_not_reported_as_low(): void
    {
        $manager = $this->createManager();
        Bahan::create([
            'nama_bahan' => 'Gula',
            'satuan_dasar' => 'g',
            'stok' => 50,
            'batas_minimum' => 50,
        ]);

        $this->actingAs($manager)
            ->get(route('manajer.laporan.bahan-menipis'))
            ->assertOk()
            ->assertDontSee('Gula');
    }

    private function createManager(): User
    {
        return User::create([
            'nama' => 'Manajer Pengujian',
            'username' => 'manajer-pengujian',
            'password' => 'password123',
            'role' => 'Manajer',
        ]);
    }
}
