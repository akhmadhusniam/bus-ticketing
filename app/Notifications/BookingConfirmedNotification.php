<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification
{
    public function __construct(public Booking $booking)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['trip.route.origin', 'trip.route.destination', 'trip.bus.operator', 'boardingStop', 'passengers.seat']);
        $trip = $booking->trip;
        $timezone = $trip->route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
        $departure = $trip->departure_at->copy()->setTimezone($timezone);

        $message = (new MailMessage)
            ->subject('E-tiket '.$booking->code.' · '.$trip->route->origin->name.' → '.$trip->route->destination->name)
            ->greeting('Halo '.$booking->contact_name.',')
            ->line('Pembayaran Anda sudah kami terima. Simpan kode booking ini untuk naik bus.')
            ->line('**Kode booking: '.$booking->code.'**')
            ->line('Rute: '.$trip->route->origin->name.' → '.$trip->route->destination->name.' ('.$trip->bus->operator->name.')')
            ->line('Berangkat: '.$departure->translatedFormat('l, d F Y H:i').' ('.$departure->format('T').')');

        if ($booking->boardingStop) {
            $message->line('Titik naik: '.$booking->boardingStop->name);
        }

        foreach ($booking->passengers as $passenger) {
            $message->line('Kursi '.($passenger->seat?->seat_label ?? '—').' · '.$passenger->name);
        }

        return $message
            ->action('Lihat e-tiket', route('ticket.show', ['code' => $booking->code, 'email' => $booking->contact_email]))
            ->line('Tunjukkan e-tiket atau kode booking kepada petugas saat naik.');
    }
}
