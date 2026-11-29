<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class CustomerEmailPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_accepts_optional_email_and_sends_verification_when_provided(): void
    {
        Notification::fake();

        $this->post(route('pelanggan.register.post'), [
            'nama' => 'Pelanggan Baru',
            'no_hp' => '08123456789',
            'email' => 'baru@example.test',
            'password' => 'kopisenja123',
            'password_confirmation' => 'kopisenja123',
        ])->assertRedirect(route('pelanggan.menu'));

        $customer = User::where('no_hp', '08123456789')->firstOrFail();

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'email' => 'baru@example.test',
            'email_verified_at' => null,
        ]);
        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_customer_can_add_email_and_verify_it_with_a_signed_link(): void
    {
        $this->freezeTime();
        Notification::fake();
        $customer = $this->makeCustomer('08123456789');

        $this->actingAs($customer)
            ->from(route('pelanggan.akun'))
            ->put(route('pelanggan.akun.email'), [
                'email' => 'pelanggan@example.test',
            ])
            ->assertRedirect(route('pelanggan.akun'))
            ->assertSessionHas('success');

        $customer->refresh();
        Notification::assertSentTo($customer, VerifyEmail::class);

        $this->post(route('logout'));

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $customer->id_user,
                'hash' => sha1($customer->email),
            ],
        );

        $this->get($verificationUrl)
            ->assertRedirect(route('pelanggan.login'))
            ->assertSessionHas('status', 'Email berhasil diverifikasi.');

        $this->assertNotNull($customer->fresh()->email_verified_at);
    }

    public function test_customer_email_is_saved_and_verification_notification_is_sent_with_smtp_mailer(): void
    {
        Notification::fake();
        Config::set('mail.default', 'smtp');
        $customer = $this->makeCustomer('08123456789');

        $this->actingAs($customer)
            ->from(route('pelanggan.akun'))
            ->put(route('pelanggan.akun.email'), [
                'email' => 'pelanggan@example.test',
            ])
            ->assertRedirect(route('pelanggan.akun'))
            ->assertSessionHas(
                'success',
                'Tautan verifikasi email dikirim. Verifikasi diperlukan untuk reset password.',
            );

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'email' => 'pelanggan@example.test',
            'email_verified_at' => null,
        ]);
        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_cashier_can_add_a_customer_email_without_enabling_reset_before_verification(): void
    {
        Notification::fake();
        $cashier = $this->makeUser('Kasir', 'kasir01');
        $customer = $this->makeCustomer('08123456789');

        $this->actingAs($cashier)
            ->put(route('kasir.reset-password.email', $customer->id_user), [
                'email' => 'pelanggan@example.test',
            ])
            ->assertRedirect(route('kasir.reset-password', ['no_hp' => $customer->no_hp]))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertSame('pelanggan@example.test', $customer->email);
        $this->assertNull($customer->email_verified_at);
        Notification::assertSentTo($customer, VerifyEmail::class);
    }

    public function test_customer_cannot_claim_an_email_already_used_by_another_account(): void
    {
        Notification::fake();
        $customerWithEmail = $this->makeCustomer('08123456789', 'used@example.test');
        $customerWithoutEmail = $this->makeCustomer('08123456788');

        $this->actingAs($customerWithoutEmail)
            ->from(route('pelanggan.akun'))
            ->put(route('pelanggan.akun.email'), [
                'email' => $customerWithEmail->email,
            ])
            ->assertRedirect(route('pelanggan.akun'))
            ->assertSessionHasErrors([
                'email' => 'Email sudah digunakan akun lain',
            ]);

        $this->assertNull($customerWithoutEmail->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_customer_without_email_cannot_request_a_reset_link(): void
    {
        Notification::fake();
        $customer = $this->makeCustomer('08123456789');

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => ''])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        Notification::assertNotSentTo($customer, ResetPassword::class);
    }

    public function test_only_verified_customer_email_receives_a_password_reset_link(): void
    {
        Notification::fake();
        $verifiedCustomer = $this->makeCustomer('08123456789', 'verified@example.test', true);
        $unverifiedCustomer = $this->makeCustomer('08123456788', 'unverified@example.test');
        $staff = $this->makeUser('Kasir', 'kasir01', 'staff@example.test', true);

        foreach ([$verifiedCustomer, $unverifiedCustomer, $staff] as $user) {
            $this->from(route('password.request'))
                ->post(route('password.email'), ['email' => $user->email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHas(
                    'status',
                    'Jika email pelanggan terdaftar dan terverifikasi, tautan reset akan dikirim.',
                );
        }

        Notification::assertSentTo($verifiedCustomer, ResetPassword::class);
        Notification::assertNotSentTo($unverifiedCustomer, ResetPassword::class);
        Notification::assertNotSentTo($staff, ResetPassword::class);
    }

    public function test_valid_reset_token_changes_password_and_clears_required_change_flag(): void
    {
        $customer = $this->makeCustomer('08123456789', 'verified@example.test', true);
        $customer->update(['wajib_ganti_password' => true]);
        $token = Password::createToken($customer);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $customer->email,
            'password' => 'passwordBaru123',
            'password_confirmation' => 'passwordBaru123',
        ])->assertRedirect(route('pelanggan.login'))
            ->assertSessionHas('success');

        $customer->refresh();
        $this->assertTrue(Hash::check('passwordBaru123', $customer->password));
        $this->assertFalse($customer->wajib_ganti_password);
    }

    private function makeCustomer(string $noHp, ?string $email = null, bool $verified = false): User
    {
        $customer = User::create([
            'nama' => 'Pelanggan Pengujian',
            'no_hp' => $noHp,
            'email' => $email,
            'password' => 'passwordAwal123',
            'role' => 'Pelanggan',
        ]);

        if ($verified) {
            $customer->forceFill(['email_verified_at' => now()])->save();
        }

        return $customer;
    }

    private function makeUser(
        string $role,
        string $username,
        ?string $email = null,
        bool $verified = false,
    ): User {
        $user = User::create([
            'nama' => "{$role} Pengujian",
            'username' => $username,
            'email' => $email,
            'password' => 'passwordAwal123',
            'role' => $role,
        ]);

        if ($verified) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return $user;
    }
}
