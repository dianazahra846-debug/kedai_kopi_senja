<?php

namespace Tests\Feature;

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Pesanan;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PelangganAccountAndOrderingTest extends TestCase
{
    use RefreshDatabase;

    // Nomor HP harus unik dan 10-15 digit; akun yang valid dapat masuk setelah pendaftaran.
    public function test_customer_registration_requires_a_unique_10_to_15_digit_phone_number(): void
    {
        $registration = [
            'nama' => 'Pelanggan Baru',
            'password' => 'kopisenja123',
            'password_confirmation' => 'kopisenja123',
        ];

        $this->post(route('pelanggan.login.post'), [
            'no_hp' => '08123abc789',
            'password' => 'kopisenja123',
        ])->assertSessionHasErrors([
            'no_hp' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka tanpa spasi atau tanda baca',
        ]);
        $this->post(route('pelanggan.login.post'), [
            'no_hp' => '081234567',
            'password' => 'kopisenja123',
        ])->assertSessionHasErrors('no_hp');

        $this->post(route('pelanggan.register.post'), $registration + ['no_hp' => '08123abc789'])
            ->assertSessionHasErrors([
                'no_hp' => 'Nomor HP harus terdiri dari 10 sampai 15 digit angka tanpa spasi atau tanda baca',
            ]);
        $this->post(route('pelanggan.register.post'), $registration + ['no_hp' => '081234567'])
            ->assertSessionHasErrors('no_hp');
        $this->post(route('pelanggan.register.post'), $registration + ['no_hp' => '0812345678901234'])
            ->assertSessionHasErrors('no_hp');
        $this->post(route('pelanggan.register.post'), array_merge($registration, [
            'no_hp' => '08123456789',
            'password' => 'pendek7',
            'password_confirmation' => 'pendek7',
        ]))->assertSessionHasErrors('password');

        $this->post(route('pelanggan.register.post'), $registration + ['no_hp' => '08123456789'])
            ->assertRedirect(route('pelanggan.menu'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', [
            'no_hp' => '08123456789',
            'role' => 'Pelanggan',
        ]);

        $this->post(route('logout'));
        $this->post(route('pelanggan.login.post'), [
            'no_hp' => '08123456789',
            'password' => 'kopisenja123',
        ])->assertRedirect(route('pelanggan.menu'));
        $this->post(route('logout'));

        $this->post(route('pelanggan.register.post'), $registration + ['no_hp' => '08123456789'])
            ->assertSessionHasErrors('no_hp');
    }

    // Reset oleh Kasir menghasilkan sandi sementara dan membatasi akses sampai sandi diganti.
    public function test_reset_password_requires_a_password_change_before_accessing_customer_pages(): void
    {
        $kasir = $this->makeUser('Kasir', 'kasir01');
        $pelanggan = $this->makeUser('Pelanggan', '08123456789');

        $response = $this->actingAs($kasir)
            ->post(route('kasir.reset-password.proses', $pelanggan->id_user))
            ->assertRedirect(route('kasir.reset-password'))
            ->assertSessionHas('password_sementara');

        $passwordSementara = $response->getSession()->get('password_sementara');
        $this->assertIsString($passwordSementara);
        $this->assertSame(8, strlen($passwordSementara));
        $this->assertTrue($pelanggan->fresh()->wajib_ganti_password);
        $this->assertTrue(Hash::check($passwordSementara, $pelanggan->fresh()->password));

        $this->post(route('logout'));
        $this->post(route('pelanggan.login.post'), [
            'no_hp' => $pelanggan->no_hp,
            'password' => $passwordSementara,
        ])->assertRedirect(route('pelanggan.ganti-password'));

        $this->get(route('pelanggan.pesanan.index'))
            ->assertRedirect(route('pelanggan.ganti-password'));

        $this->post(route('pelanggan.ganti-password.update'), [
            'password_lama' => $passwordSementara,
            'password_baru' => 'passwordBaru123',
            'password_baru_confirmation' => 'passwordBaru123',
        ])->assertRedirect(route('pelanggan.menu'));

        $this->assertFalse($pelanggan->fresh()->wajib_ganti_password);
    }

    // Pelanggan hanya boleh memiliki satu pesanan Baru dan hanya melihat struk miliknya.
    public function test_customer_can_only_have_one_new_order_and_cannot_open_another_customers_receipt(): void
    {
        $pelanggan = $this->makeUser('Pelanggan', '08123456789');
        $bahan = Bahan::create([
            'nama_bahan' => 'Biji kopi',
            'satuan_dasar' => 'g',
            'stok' => 100,
            'batas_minimum' => 0,
            'harga_per_satuan' => 100,
        ]);
        $menu = Menu::create([
            'nama_menu' => 'Kopi Senja',
            'kategori' => 'Kopi',
            'harga_jual' => 15000,
            'is_aktif' => true,
        ]);
        Resep::create([
            'id_menu' => $menu->id_menu,
            'id_bahan' => $bahan->id_bahan,
            'takaran' => 10,
        ]);

        $pesananData = [
            'no_meja' => 11,
            'metode_bayar' => 'Tunai',
            'items' => [['id_menu' => $menu->id_menu, 'jumlah' => 1]],
        ];

        $this->actingAs($pelanggan)
            ->post(route('pelanggan.pesanan.store'), $pesananData)
            ->assertSessionHasErrors('no_meja');
        $this->assertDatabaseCount('pesanans', 0);

        $pesananData['no_meja'] = 0;
        $this->post(route('pelanggan.pesanan.store'), $pesananData)
            ->assertSessionHasErrors('no_meja');
        $this->assertDatabaseCount('pesanans', 0);

        $pesananData['no_meja'] = 1;
        $this->post(route('pelanggan.pesanan.store'), $pesananData)
            ->assertRedirect();
        $pesananPelanggan = Pesanan::firstOrFail();

        $this->post(route('pelanggan.pesanan.store'), $pesananData)
            ->assertSessionHasErrors('pesanan');
        $this->assertDatabaseCount('pesanans', 1);
        $this->assertSame(90.0, (float) $bahan->fresh()->stok);

        $this->post("/pelanggan/pesanan/{$pesananPelanggan->id_pesanan}/batalkan")
            ->assertNotFound();
        $this->get(route('pelanggan.pesanan.show', $pesananPelanggan->id_pesanan))
            ->assertOk()
            ->assertSee($pesananPelanggan->kode_pesanan)
            ->assertSee('Baru');

        $pesananPelanggan->update(['status' => 'Diproses']);
        $pesananData['metode_bayar'] = 'QRIS';
        $this->post(route('pelanggan.pesanan.store'), $pesananData)
            ->assertRedirect();
        $this->assertDatabaseHas('pesanans', [
            'id_user' => $pelanggan->id_user,
            'metode_bayar' => 'QRIS',
            'status' => 'Baru',
        ]);

        $pelangganLain = $this->makeUser('Pelanggan', '08123456788');
        $pesananOrangLain = Pesanan::create([
            'id_user' => $pelangganLain->id_user,
            'no_meja' => 2,
            'metode_bayar' => 'QRIS',
            'status' => 'Selesai',
            'subtotal' => 15000,
            'service' => 750,
            'pajak' => 1575,
            'total' => 17325,
        ]);

        $this->get(route('pelanggan.pesanan.show', $pesananOrangLain->id_pesanan))
            ->assertNotFound();
        $this->get(route('pelanggan.pesanan.index'))
            ->assertSee($pesananPelanggan->kode_pesanan)
            ->assertDontSee($pesananOrangLain->kode_pesanan);
    }

    private function makeUser(string $role, string $identity): User
    {
        // Membuat akun test dengan identitas sesuai cara login tiap peran.
        return User::create([
            'nama' => $role === 'Kasir' ? 'Kasir Senja' : 'Pelanggan Senja',
            'username' => $role === 'Kasir' ? $identity : null,
            'no_hp' => $role === 'Pelanggan' ? $identity : null,
            'password' => Hash::make('passwordAwal123'),
            'role' => $role,
        ]);
    }
}
