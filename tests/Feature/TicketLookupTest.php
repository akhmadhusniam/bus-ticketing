<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\MakesBusFixtures;
use Tests\TestCase;

class TicketLookupTest extends TestCase
{
    use DatabaseTransactions;
    use MakesBusFixtures;

    public function test_tautan_etiket_butuh_email_atau_pemilik_akun(): void
    {
        $booking = $this->makeBookingWithLockedSeat($this->makeTrip(), false);
        $url = route('ticket.show', $booking->code);

        $this->get($url)->assertNotFound();
        $this->get(route('ticket.show', ['code' => $booking->code, 'email' => 'orang.lain@example.com']))->assertNotFound();
        $this->get(route('ticket.show', ['code' => $booking->code, 'email' => 'PEMESAN@example.com']))->assertOk();

        $stranger = User::create(['name' => 'Orang Lain', 'email' => 'orang.lain@example.com', 'password' => 'rahasia123']);
        $this->actingAs($stranger)->get($url)->assertNotFound();

        $owner = User::create(['name' => 'Pemilik', 'email' => 'pemilik@example.com', 'password' => 'rahasia123']);
        $booking->update(['user_id' => $owner->id]);
        $this->actingAs($owner)->get($url)->assertOk()->assertSee($booking->code);

        $this->actingAs($stranger->forceFill(['role' => 'super_admin']))->get($url)->assertOk();
    }

    public function test_halaman_pembayaran_tertutup_bagi_orang_lain(): void
    {
        $booking = $this->makeBookingWithLockedSeat($this->makeTrip(), false);

        $this->get(route('payment.show', $booking->code))->assertNotFound();
        $this->post(route('payment.pay', $booking->code), ['method' => 'qris'])->assertNotFound();
        $this->assertSame('pending', $booking->fresh()->status);

        // Tautan dari e-tiket membawa email; form bayar lalu jalan tanpa email di URL.
        $this->get(route('payment.show', ['code' => $booking->code, 'email' => $booking->contact_email]))->assertOk();
        $this->post(route('payment.pay', $booking->code), ['method' => 'qris'])->assertRedirect();
        $this->assertSame('paid', $booking->fresh()->status);
    }

    public function test_pengguna_dapat_melihat_etiket_dengan_kode_dan_email_yang_benar(): void
    {
        $fixture = $this->makeTrip();
        $booking = $this->makeBookingWithLockedSeat($fixture, false);
        $this->paidPayment($booking);

        $booking->update(['status' => 'paid']);
        $fixture['seat']->update(['status' => 'booked']);

        $booking->passengers()->create([
            'trip_seat_id' => $fixture['seat']->id,
            'name'         => 'Penumpang Satu',
            'age'          => 30,
            'gender'       => 'male',
        ]);

        $this->post('/cek-tiket', [
            'code'  => $booking->code,
            'email' => 'pemesan@example.com',
        ])
            ->assertOk()
            ->assertSee($booking->code)
            ->assertSee('Langkah 5 dari 5', false)
            ->assertSee('Lihat jadwal serupa')
            ->assertSee('Bus Uji 4')
            ->assertSee('Penumpang Satu')
            ->assertSee('1A')
            ->assertSee('Lunas');
    }

    public function test_email_salah_menampilkan_error(): void
    {
        $fixture = $this->makeTrip();
        $booking = $this->makeBookingWithLockedSeat($fixture, false);

        $this->post('/cek-tiket', [
            'code'  => $booking->code,
            'email' => 'salah@example.com',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('code');
    }
}
