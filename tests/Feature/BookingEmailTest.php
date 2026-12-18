<?php

namespace Tests\Feature;

use App\Models\BookingPassenger;
use App\Notifications\BookingConfirmedNotification;
use App\Services\Booking\SeatLockService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesBusFixtures;
use Tests\TestCase;

class BookingEmailTest extends TestCase
{
    use DatabaseTransactions;
    use MakesBusFixtures;

    public function test_etiket_dikirim_sekali_ke_email_pemesan_setelah_bayar(): void
    {
        Notification::fake();
        $fixture = $this->makeTrip();
        $booking = $this->makeBookingWithLockedSeat($fixture, expired: false);
        BookingPassenger::create(['booking_id' => $booking->id, 'trip_seat_id' => $fixture['seat']->id, 'name' => 'Penumpang Uji']);

        $payUrl = route('payment.pay', ['code' => $booking->code, 'email' => $booking->contact_email]);
        $this->post($payUrl, ['method' => 'qris'])->assertRedirect();
        $this->post($payUrl, ['method' => 'qris'])->assertRedirect();

        Notification::assertSentOnDemandTimes(BookingConfirmedNotification::class, 1);
        Notification::assertSentOnDemand(BookingConfirmedNotification::class, function ($notification, $channels, AnonymousNotifiable $notifiable) use ($booking, $fixture) {
            $mail = $notification->toMail($notifiable);
            $body = implode("\n", $mail->introLines);

            return $notifiable->routes['mail'] === $booking->contact_email
                && str_contains($mail->subject, $booking->code)
                && str_contains($body, 'Kursi '.$fixture['seat']->seat_label.' · Penumpang Uji')
                && str_contains($mail->actionUrl, $booking->code);
        });

        // Konfirmasi ulang (mis. webhook ganda) tidak dihitung sebagai pembayaran baru.
        $this->assertFalse(app(SeatLockService::class)->confirm($booking->fresh()));
    }
}
