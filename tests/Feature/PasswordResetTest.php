<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
        $response->assertSee('Lupa Password?');
    }

    public function test_reset_password_link_can_be_requested_for_existing_user(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'pelanggan@groomify.com',
        ]);

        $response = $this->post('/forgot-password', [
            'email' => 'pelanggan@groomify.com',
        ]);

        $response->assertSessionHas('status', 'Kami telah mengirimkan tautan reset password ke email Anda.');

        Notification::assertSentTo(
            [$user],
            ResetPasswordNotification::class
        );
    }

    public function test_reset_password_link_returns_error_for_non_existent_user(): void
    {
        Notification::fake();

        $response = $this->post('/forgot-password', [
            'email' => 'tidakada@groomify.com',
        ]);

        $response->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    public function test_reset_password_screen_can_be_rendered_with_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $response = $this->get('/reset-password/' . $token . '?email=' . urlencode($user->email));

        $response->assertStatus(200);
        $response->assertSee('Buat Password Baru');
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'budi@groomify.com',
            'password' => Hash::make('password123'),
        ]);

        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'budi@groomify.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', 'Password berhasil diubah. Silakan masuk menggunakan password baru.');

        $this->assertTrue(Hash::check('newpassword123', $user->fresh()->password));
    }

    public function test_password_cannot_be_reset_with_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@groomify.com',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->post('/reset-password', [
            'token' => 'invalid-token-12345',
            'email' => 'budi@groomify.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password123', $user->fresh()->password));
    }
}
