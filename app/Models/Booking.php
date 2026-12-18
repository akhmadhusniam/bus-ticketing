<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    public const STATUS_LABELS = [
        'pending'   => 'Menunggu pembayaran',
        'paid'      => 'Lunas',
        'expired'   => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
        'refunded'  => 'Dikembalikan',
    ];

    /** Kebijakan pembatalan oleh pelanggan. */
    public const CANCEL_CUTOFF_HOURS = 24;
    public const CUSTOMER_REFUND_PERCENT = 75;

    protected $fillable = [
        'code',
        'user_id',
        'trip_id',
        'boarding_stop_id',
        'dropping_stop_id',
        'contact_name',
        'contact_email',
        'contact_phone',
        'total_amount',
        'refund_amount',
        'currency',
        'status',
        'expires_at',
    ];

    protected $casts = ['expires_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function boardingStop(): BelongsTo
    {
        return $this->belongsTo(BusStop::class, 'boarding_stop_id');
    }

    public function droppingStop(): BelongsTo
    {
        return $this->belongsTo(BusStop::class, 'dropping_stop_id');
    }

    public function passengers(): HasMany
    {
        return $this->hasMany(BookingPassenger::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** Email pemesan yang cocok, pemilik akun, atau admin. */
    public function isAccessibleBy(?User $user, mixed $email = null): bool
    {
        return (is_string($email) && strcasecmp($email, (string) $this->contact_email) === 0)
            || ($user && ($user->isAdmin() || (int) $this->user_id === (int) $user->id));
    }

    /** Lunas dan keberangkatan masih minimal CANCEL_CUTOFF_HOURS lagi. */
    public function isCancellableByCustomer(): bool
    {
        return $this->status === 'paid'
            && $this->trip->status !== 'cancelled'
            && $this->trip->departure_at->greaterThanOrEqualTo(now()->addHours(self::CANCEL_CUTOFF_HOURS));
    }

    /** Dibulatkan ke bawah ke rupiah penuh. */
    public function customerRefundAmount(): int
    {
        return intdiv((int) $this->total_amount * self::CUSTOMER_REFUND_PERCENT, 100);
    }
}
