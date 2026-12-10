<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\MakesBusFixtures;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use DatabaseTransactions;
    use MakesBusFixtures;

    public function test_daftar_lalu_masuk_ke_tiket_saya(): void
    {
        $this->post(route('register'), [
            'name'                  => 'Budi Uji',
            'email'                 => 'budi.uji@example.com',
            'password'              => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('account.bookings'));

        $this->assertAuthenticated();
        $this->get(route('account.bookings'))->assertOk()->assertSee('Belum ada pesanan');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->post(route('login'), ['email' => 'budi.uji@example.com', 'password' => 'salah'])
            ->assertSessionHasErrors('email');
        $this->post(route('login'), ['email' => 'budi.uji@example.com', 'password' => 'rahasia123'])
            ->assertRedirect(route('account.bookings'));
        $this->assertAuthenticated();
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('account.bookings'))->assertRedirect(route('login'));
    }

    public function test_booking_saat_masuk_tersimpan_dan_hanya_terlihat_pemiliknya(): void
    {
        $fixture = $this->makeTrip();
        $owner = User::create(['name' => 'Pemilik', 'email' => 'pemilik.uji@example.com', 'password' => 'rahasia123']);
        $other = User::create(['name' => 'Lain', 'email' => 'lain.uji@example.com', 'password' => 'rahasia123']);

        $this->actingAs($owner)
            ->get(route('booking.show', $fixture['trip']))
            ->assertSee('pemilik.uji@example.com');

        $this->post(route('booking.store', $fixture['trip']), [
            'seats'            => ['1A'],
            'passenger'        => [['name' => 'Penumpang Satu']],
            'boarding_stop_id' => $fixture['boarding']->id,
            'dropping_stop_id' => $fixture['dropping']->id,
            'contact_name'     => 'Pemilik',
            'contact_email'    => 'pemilik.uji@example.com',
            'contact_phone'    => '081234567890',
        ]);

        $booking = Booking::where('trip_id', $fixture['trip']->id)->firstOrFail();
        $this->assertSame($owner->id, $booking->user_id);

        $this->get(route('account.bookings'))
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Menunggu pembayaran');

        $this->actingAs($other)
            ->get(route('account.bookings'))
            ->assertDontSee($booking->code);
    }
}
