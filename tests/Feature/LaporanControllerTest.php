<?php

namespace Tests\Feature;

use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaporanControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_sees_hourly_order_counts_for_selected_dates_without_cancelled_orders(): void
    {
        $manager = $this->makeUser('Manajer');
        $customer = $this->makeUser('Pelanggan');

        $this->makeOrder($customer, '2026-11-20 08:10:00', 'Baru');
        $this->makeOrder($customer, '2026-11-20 08:45:00', 'Selesai');
        $this->makeOrder($customer, '2026-11-20 08:50:00', 'Dibatalkan');
        $this->makeOrder($customer, '2026-11-21 17:15:00', 'Diproses');
        $this->makeOrder($customer, '2026-11-22 08:00:00', 'Baru');

        $this->actingAs($manager)
            ->get(route('manajer.laporan.jam-ramai', [
                'dari' => '2026-11-20',
                'sampai' => '2026-11-21',
            ]))
            ->assertOk()
            ->assertViewHas('laporans', function ($laporans): bool {
                return $laporans->count() === 24
                    && (int) $laporans->firstWhere('jam', 8)->jumlah_pesanan === 2
                    && (int) $laporans->firstWhere('jam', 17)->jumlah_pesanan === 1
                    && (int) $laporans->firstWhere('jam', 9)->jumlah_pesanan === 0;
            });
    }

    public function test_cashier_cannot_view_hourly_order_report(): void
    {
        $cashier = $this->makeUser('Kasir');

        $this->actingAs($cashier)
            ->get(route('manajer.laporan.jam-ramai'))
            ->assertForbidden();
    }

    public function test_hourly_report_rejects_a_reversed_date_range(): void
    {
        $manager = $this->makeUser('Manajer');

        $this->actingAs($manager)
            ->from(route('manajer.laporan.jam-ramai'))
            ->get(route('manajer.laporan.jam-ramai', [
                'dari' => '2026-11-21',
                'sampai' => '2026-11-20',
            ]))
            ->assertRedirect(route('manajer.laporan.jam-ramai'))
            ->assertSessionHasErrors('sampai');
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'nama' => "{$role} Pengujian",
            'username' => strtolower($role).'-'.fake()->unique()->numerify('####'),
            'no_hp' => $role === 'Pelanggan' ? fake()->unique()->numerify('08##########') : null,
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    private function makeOrder(User $user, string $createdAt, string $status): void
    {
        $order = Pesanan::create([
            'id_user' => $user->id_user,
            'no_meja' => 1,
            'metode_bayar' => 'Tunai',
            'status' => $status,
            'subtotal' => 10000,
            'diskon' => 0,
            'service' => 500,
            'pajak' => 1050,
            'total' => 11550,
        ]);

        DB::table('pesanans')
            ->where('id_pesanan', $order->id_pesanan)
            ->update(['created_at' => $createdAt]);
    }
}
