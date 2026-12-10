<?php

namespace Tests\Feature;

use App\Models\Trip;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\MakesBusFixtures;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use DatabaseTransactions;
    use MakesBusFixtures;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin.uji@example.com', 'password' => 'rahasia123'])
            ->forceFill(['role' => 'super_admin']);
    }

    public function test_hanya_super_admin_yang_bisa_masuk(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $customer = User::create(['name' => 'Pelanggan', 'email' => 'pelanggan.uji@example.com', 'password' => 'rahasia123']);
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.trips.create'))->assertForbidden();

        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->assertSee('Panel Admin');
    }

    public function test_admin_melihat_dan_membatalkan_pemesanan(): void
    {
        $fixture = $this->makeTrip();
        $booking = $this->makeBookingWithLockedSeat($fixture, expired: false);

        $this->actingAs($this->admin());
        $this->get(route('admin.bookings.index', ['q' => $booking->code]))->assertOk()->assertSee($booking->code);
        $this->get(route('admin.bookings.show', $booking))->assertOk()->assertSee('Batalkan pemesanan');

        $this->post(route('admin.bookings.refund', $booking))->assertSessionHasErrors('booking');

        $this->post(route('admin.bookings.cancel', $booking))->assertRedirect(route('admin.bookings.show', $booking));
        $this->assertSame('cancelled', $booking->fresh()->status);
        $this->assertSame('available', $fixture['seat']->fresh()->status);
    }

    public function test_admin_membuat_jadwal_dengan_kursi_dari_denah(): void
    {
        $fixture = $this->makeTrip();
        $existing = $fixture['trip'];
        $departure = now('Asia/Jakarta')->addDays(3)->setTime(8, 30);

        $this->actingAs($this->admin())->get(route('admin.trips.create'))->assertOk();

        $this->post(route('admin.trips.store'), [
            'route_id'     => $existing->route_id,
            'bus_id'       => $existing->bus_id,
            'departure_at' => $departure->format('Y-m-d\TH:i'),
            'base_price'   => 125000,
        ])->assertRedirect(route('admin.trips.index'));

        $trip = Trip::where('bus_id', $existing->bus_id)->latest('id')->firstOrFail();
        $this->assertNotSame($existing->id, $trip->id);
        $this->assertTrue($trip->departure_at->equalTo($departure->copy()->utc()));
        $this->assertSame(120, (int) $trip->departure_at->diffInMinutes($trip->arrival_at));
        $this->assertSame(['1A', '1B', '2A', '2B'], $trip->seats()->orderBy('seat_label')->pluck('seat_label')->all());
        $this->assertSame(4, $trip->seats()->where('price', 125000)->where('status', 'available')->count());
        $this->get(route('admin.trips.index'))->assertOk()->assertSee('#'.$trip->id);
        $this->get(route('admin.trips.index', ['lalu' => 1]))->assertOk();

        // Bus yang sama di jam yang bertabrakan ditolak.
        $this->post(route('admin.trips.store'), [
            'route_id'     => $existing->route_id,
            'bus_id'       => $existing->bus_id,
            'departure_at' => $departure->copy()->addHour()->format('Y-m-d\TH:i'),
            'base_price'   => 125000,
        ])->assertSessionHasErrors('bus_id');
    }

    public function test_jadwal_dengan_pemesanan_aktif_tidak_bisa_dibatalkan(): void
    {
        $fixture = $this->makeTrip();
        $booking = $this->makeBookingWithLockedSeat($fixture, expired: false);

        $this->actingAs($this->admin());
        $this->post(route('admin.trips.cancel', $fixture['trip']))->assertSessionHasErrors('trip');
        $this->assertSame('scheduled', $fixture['trip']->fresh()->status);

        $this->post(route('admin.bookings.cancel', $booking));
        $this->post(route('admin.trips.cancel', $fixture['trip']))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $fixture['trip']->fresh()->status);
    }
}
