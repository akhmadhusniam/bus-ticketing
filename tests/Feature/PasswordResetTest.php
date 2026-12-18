<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use DatabaseTransactions;

    public function test_pengguna_mengatur_ulang_kata_sandi_lewat_tautan_email(): void
    {
        Notification::fake();
        $user = User::create(['name' => 'Lupa Sandi', 'email' => 'lupa.sandi@example.com', 'password' => 'lama12345']);

        $this->get(route('login'))->assertSee(route('password.request'));
        $this->get(route('password.request'))->assertOk();

        // Email tak terdaftar mendapat pesan yang sama, tanpa kiriman.
        $this->post(route('password.email'), ['email' => 'tidak.ada@example.com'])
            ->assertSessionHas('status');
        Notification::assertNothingSent();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('status');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token, $user) {
            $token = $notification->token;

            return str_contains($notification->toMail($user)->actionUrl, '/atur-ulang-sandi/'.$token);
        });

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()->assertSee($user->email);

        $this->post(route('password.update'), [
            'token' => 'salah', 'email' => $user->email, 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertSessionHasErrors('email');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email, 'password' => 'baru12345', 'password_confirmation' => 'baru12345',
        ])->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'lama12345'])->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => $user->email, 'password' => 'baru12345'])->assertRedirect(route('account.bookings'));
    }
}
