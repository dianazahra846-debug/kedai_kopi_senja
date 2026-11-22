<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\PenyesuaianStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokPenyesuaianTest extends TestCase
{
    use RefreshDatabase;

    // Alasan wajib agar setiap perubahan stok dapat ditelusuri.
    public function test_manager_must_provide_a_reason_for_stock_adjustments(): void
    {
        $manajer = $this->makeUser('Manajer');
        $bahan = $this->makeBahan();

        $this->actingAs($manajer)
            ->post(route('manajer.stok-masuk.penyesuaian'), [
                'id_bahan' => $bahan->id_bahan,
                'jenis' => 'Rusak',
                'jumlah' => 1,
            ])
            ->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('penyesuaian_stoks', 0);
        $this->assertSame(10.0, (float) $bahan->fresh()->stok);
    }

    // Memastikan bahan rusak mengurangi stok dan opname dapat menambah stok dengan audit.
    public function test_manager_can_record_damaged_stock_and_stocktake_adjustments(): void
    {
        $manajer = $this->makeUser('Manajer');
        $bahan = $this->makeBahan();

        $this->actingAs($manajer)
            ->get(route('manajer.stok-masuk.index'))
            ->assertOk()
            ->assertSeeText('Penyesuaian Stok')
            ->assertSee('name="alasan"', false);

        $this->post(route('manajer.stok-masuk.penyesuaian'), [
            'id_bahan' => $bahan->id_bahan,
            'jenis' => 'Rusak',
            'jumlah' => 2,
            'alasan' => 'Kemasan bocor',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(8.0, (float) $bahan->fresh()->stok);
        $this->assertDatabaseHas('penyesuaian_stoks', [
            'id_bahan' => $bahan->id_bahan,
            'id_user' => $manajer->id_user,
            'jenis' => 'Rusak',
            'perubahan' => '-2.00',
            'alasan' => 'Kemasan bocor',
        ]);

        $this->post(route('manajer.stok-masuk.penyesuaian'), [
            'id_bahan' => $bahan->id_bahan,
            'jenis' => 'Opname',
            'arah' => 'Tambah',
            'jumlah' => 3,
            'alasan' => 'Hasil hitung fisik lebih banyak',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame(11.0, (float) $bahan->fresh()->stok);
        $this->assertDatabaseHas('penyesuaian_stoks', [
            'id_bahan' => $bahan->id_bahan,
            'jenis' => 'Opname',
            'perubahan' => '3.00',
            'alasan' => 'Hasil hitung fisik lebih banyak',
        ]);
        $this->assertSame(2, PenyesuaianStok::count());
    }

    // Pengurangan yang melebihi stok ditolak dan tidak membuat catatan audit.
    public function test_stock_adjustment_cannot_reduce_stock_below_zero(): void
    {
        $manajer = $this->makeUser('Manajer');
        $bahan = $this->makeBahan();

        $this->actingAs($manajer)
            ->from(route('manajer.stok-masuk.index'))
            ->post(route('manajer.stok-masuk.penyesuaian'), [
                'id_bahan' => $bahan->id_bahan,
                'jenis' => 'Opname',
                'arah' => 'Kurang',
                'jumlah' => 11,
                'alasan' => 'Koreksi hasil opname',
            ])
            ->assertRedirect(route('manajer.stok-masuk.index'))
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(10.0, (float) $bahan->fresh()->stok);
        $this->assertDatabaseCount('penyesuaian_stoks', 0);
    }

    // Akses stok dibatasi sehingga Kasir tidak dapat mencatat penyesuaian.
    public function test_cashier_cannot_adjust_inventory(): void
    {
        $kasir = $this->makeUser('Kasir');
        $bahan = $this->makeBahan();

        $this->actingAs($kasir)
            ->post(route('manajer.stok-masuk.penyesuaian'), [
                'id_bahan' => $bahan->id_bahan,
                'jenis' => 'Rusak',
                'jumlah' => 1,
                'alasan' => 'Percobaan tanpa izin',
            ])
            ->assertForbidden();

        $this->assertSame(10.0, (float) $bahan->fresh()->stok);
        $this->assertDatabaseCount('penyesuaian_stoks', 0);
    }

    private function makeUser(string $role): User
    {
        // Membuat pengguna dengan role yang dibutuhkan skenario.
        return User::create([
            'nama' => "{$role} Pengujian",
            'username' => strtolower($role).'-'.fake()->unique()->numerify('####'),
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function makeBahan(): Bahan
    {
        // Membuat bahan uji dengan saldo awal yang diketahui.
        return Bahan::factory()->create([
            'nama_bahan' => 'Susu Pengujian',
            'satuan_dasar' => 'ml',
            'stok' => 10,
            'batas_minimum' => 1,
        ]);
    }
}
