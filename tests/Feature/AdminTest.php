<?php

namespace Tests\Feature;

use App\Models\Bus;
use App\Models\BusLayout;
use App\Models\City;
use App\Models\Operator;
use App\Models\Route;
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

    public function test_admin_menambah_dan_mengubah_armada(): void
    {
        $bus = $this->makeTrip()['trip']->bus;
        $fields = [
            'operator_id'   => $bus->operator_id,
            'bus_layout_id' => $bus->bus_layout_id,
            'bus_type'      => 'semi_sleeper',
            'service_mode'  => 'shuttle',
            'amenities'     => ['ac', 'wifi'],
            'is_active'     => '1',
        ];

        $this->actingAs($this->admin());
        $this->get(route('admin.buses.index'))->assertOk()->assertSee($bus->plate_number);
        $this->get(route('admin.buses.create'))->assertOk();

        $this->post(route('admin.buses.store'), $fields + ['plate_number' => 'B 9999 UJI'])
            ->assertRedirect(route('admin.buses.index'));
        $created = Bus::where('plate_number', 'B 9999 UJI')->firstOrFail();
        $this->assertSame(['ac', 'wifi'], $created->amenities);
        $this->assertSame('shuttle', $created->service_mode);

        $this->post(route('admin.buses.store'), $fields + ['plate_number' => 'B 9999 UJI'])
            ->assertSessionHasErrors('plate_number');

        // Armada dengan jadwal mendatang tidak boleh ganti layout, tapi boleh dinonaktifkan.
        $this->get(route('admin.buses.edit', $bus))->assertOk()->assertSee('tidak bisa diubah dulu');
        $otherLayout = BusLayout::create(['name' => 'Layout lain', 'decks' => 1, 'total_seats' => 1, 'seat_map' => ['seats' => [['label' => '1A']]]]);
        $this->put(route('admin.buses.update', $bus), ['bus_layout_id' => $otherLayout->id, 'plate_number' => $bus->plate_number] + $fields)
            ->assertSessionHasErrors('bus_layout_id');
        $this->assertSame($bus->bus_layout_id, $bus->fresh()->bus_layout_id);

        $this->put(route('admin.buses.update', $bus), ['plate_number' => $bus->plate_number, 'is_active' => null] + $fields)
            ->assertRedirect(route('admin.buses.index'));
        $this->assertFalse($bus->fresh()->is_active);
    }

    public function test_admin_membuat_dan_mengubah_rute_dengan_titik(): void
    {
        $fixture = $this->makeTrip();
        $route = $fixture['trip']->route;
        $fields = [
            'operator_id'         => $route->operator_id,
            'origin_city_id'      => $route->origin_city_id,
            'destination_city_id' => $route->destination_city_id,
            'duration_minutes'    => 180,
            'is_active'           => '1',
        ];
        $stops = [
            ['bus_stop_id' => $fixture['boarding']->id, 'offset_minutes' => 0, 'is_boarding' => '1'],
            ['bus_stop_id' => '', 'offset_minutes' => ''],
            ['bus_stop_id' => $fixture['dropping']->id, 'offset_minutes' => 170, 'is_dropping' => '1'],
        ];

        $this->actingAs($this->admin());
        $this->get(route('admin.routes.index'))->assertOk();
        $this->get(route('admin.routes.create'))->assertOk();

        $this->post(route('admin.routes.store'), $fields + ['stops' => $stops])->assertRedirect(route('admin.routes.index'));
        $created = Route::latest('id')->firstOrFail();
        $this->assertNotSame($route->id, $created->id);
        $this->assertSame([[1, 0, true, false], [2, 170, false, true]], $created->stops->map(
            fn ($stop) => [$stop->stop_order, $stop->offset_minutes, $stop->is_boarding, $stop->is_dropping]
        )->all());

        // Titik terbalik (mulai di kota tujuan) ditolak.
        $this->post(route('admin.routes.store'), $fields + ['stops' => array_reverse($stops)])->assertSessionHasErrors('stops');
        // Menit melebihi durasi ditolak.
        $this->post(route('admin.routes.store'), ['duration_minutes' => 100] + $fields + ['stops' => $stops])->assertSessionHasErrors('stops');

        // Rute yang sudah punya jadwal: kota terkunci, titik terkunci selama ada pemesanan aktif.
        $this->get(route('admin.routes.edit', $route))->assertOk()->assertSee($fixture['boarding']->name);
        $this->put(route('admin.routes.update', $route), ['origin_city_id' => $created->destination_city_id, 'destination_city_id' => $created->origin_city_id] + $fields + ['stops' => $stops])
            ->assertSessionHasErrors('operator_id');

        $booking = $this->makeBookingWithLockedSeat($fixture, expired: false);
        $this->put(route('admin.routes.update', $route), $fields + ['stops' => $stops])->assertSessionHasErrors('stops');

        $booking->update(['status' => 'cancelled']);
        $this->put(route('admin.routes.update', $route), $fields + ['stops' => $stops])->assertRedirect(route('admin.routes.index'));
        $this->assertSame(180, $route->fresh()->duration_minutes);
        $this->assertSame(170, $route->stops()->get()->last()->offset_minutes);
    }

    public function test_admin_mengelola_kota_terminal_dan_operator(): void
    {
        $fixture = $this->makeTrip();
        $city = $fixture['boarding']->city;
        $country = $city->country_id;

        $this->actingAs($this->admin());
        $this->get(route('admin.cities.index'))->assertOk();
        $this->get(route('admin.cities.create'))->assertOk();

        $this->post(route('admin.cities.store'), [
            'name' => 'Kota Uji Baru', 'country_id' => $country, 'timezone' => 'Asia/Makassar', 'is_popular' => '1',
            'stops' => [['name' => 'Terminal Uji', 'address' => 'Jl. Uji 1'], ['name' => '', 'address' => '']],
        ])->assertRedirect(route('admin.cities.index'));
        $created = City::where('name', 'Kota Uji Baru')->firstOrFail();
        $this->assertSame('kota-uji-baru', $created->slug);
        $this->assertSame(['Terminal Uji'], $created->busStops()->pluck('name')->all());

        // Nama sama → slug unik; zona waktu di luar daftar ditolak.
        $this->post(route('admin.cities.store'), ['name' => 'Kota Uji Baru', 'country_id' => $country, 'timezone' => 'Asia/Jakarta']);
        $this->assertTrue(City::where('slug', 'kota-uji-baru-2')->exists());
        $this->post(route('admin.cities.store'), ['name' => 'X', 'country_id' => $country, 'timezone' => 'Mars/Base'])->assertSessionHasErrors('timezone');

        // Ubah kota: terminal lama diganti nama di tempat, terminal baru ditambah, slug tetap.
        $this->get(route('admin.cities.edit', $city))->assertOk()->assertSee($fixture['boarding']->name);
        $this->put(route('admin.cities.update', $city), [
            'name' => 'Asal Diganti', 'country_id' => $country, 'timezone' => 'Asia/Jakarta',
            'stops' => [['id' => $fixture['boarding']->id, 'name' => 'Terminal Asal Baru'], ['name' => 'Agen Kedua']],
        ])->assertRedirect(route('admin.cities.index'));
        $this->assertSame($city->slug, $city->fresh()->slug);
        $this->assertSame('Terminal Asal Baru', $fixture['boarding']->fresh()->name);
        $this->assertSame(2, $city->busStops()->count());

        // Terminal kota lain tidak bisa diubah lewat form kota ini; nama terminal lama tidak boleh dikosongkan.
        $this->put(route('admin.cities.update', $city), [
            'name' => 'Asal Diganti', 'country_id' => $country, 'timezone' => 'Asia/Jakarta',
            'stops' => [['id' => $fixture['dropping']->id, 'name' => 'Bajakan']],
        ])->assertSessionHasErrors('stops.0.id');
        $this->put(route('admin.cities.update', $city), [
            'name' => 'Asal Diganti', 'country_id' => $country, 'timezone' => 'Asia/Jakarta',
            'stops' => [['id' => $fixture['boarding']->id, 'name' => '']],
        ])->assertSessionHasErrors('stops.0.name');
        $this->assertSame('Terminal Tujuan', $fixture['dropping']->fresh()->name);

        // Operator.
        $operator = $fixture['trip']->route->operator;
        $this->get(route('admin.operators.index'))->assertOk()->assertSee($operator->name);
        $this->get(route('admin.operators.create'))->assertOk();
        $this->post(route('admin.operators.store'), ['name' => 'PO Uji Baru', 'contact_email' => 'po@example.com', 'is_active' => '1'])
            ->assertRedirect(route('admin.operators.index'));
        $this->assertTrue(Operator::where('slug', 'po-uji-baru')->where('is_active', true)->exists());
        $this->post(route('admin.operators.store'), ['name' => 'PO', 'contact_email' => 'bukan-email'])->assertSessionHasErrors('contact_email');

        $this->get(route('admin.operators.edit', $operator))->assertOk();
        $this->put(route('admin.operators.update', $operator), ['name' => 'Operator Diganti'])->assertRedirect(route('admin.operators.index'));
        $this->assertFalse($operator->fresh()->is_active);
        $this->assertSame('Operator Diganti', $operator->fresh()->name);
    }

    public function test_admin_membuat_dan_menyusun_ulang_denah_kursi(): void
    {
        $this->actingAs($this->admin());
        $grid = ['name' => 'Denah Uji 2-1', 'decks' => 1, 'rows' => 3, 'cols' => 3, 'aisle_after' => 2, 'seat_type' => 'semi_sleeper'];

        $this->get(route('admin.layouts.create'))->assertOk();
        $this->post(route('admin.layouts.store'), $grid + ['skip' => '3c'])->assertSessionHasNoErrors();
        $layout = BusLayout::where('name', 'Denah Uji 2-1')->firstOrFail();
        $this->assertSame(8, $layout->total_seats);
        $this->assertCount(8, $layout->seat_map['seats']);
        $this->assertNotContains('3C', array_column($layout->seat_map['seats'], 'label'));
        $this->get(route('admin.layouts.edit', $layout))->assertOk()->assertSee('Pratinjau')->assertSee('2B');

        $this->post(route('admin.layouts.store'), $grid + ['skip' => '9Z'])->assertSessionHasErrors('skip');
        $this->post(route('admin.layouts.store'), ['aisle_after' => 3] + $grid)->assertSessionHasErrors('aisle_after');

        // Dua dek: label diawali L/U agar unik per trip.
        $this->put(route('admin.layouts.update', $layout), ['rebuild' => '1', 'decks' => 2] + $grid)->assertSessionHasNoErrors();
        $labels = array_column($layout->fresh()->seat_map['seats'], 'label');
        $this->assertSame(18, $layout->fresh()->total_seats);
        $this->assertContains('L1A', $labels);
        $this->assertContains('U3C', $labels);

        // Tanpa centang "susun ulang" hanya nama yang berubah.
        $this->put(route('admin.layouts.update', $layout), ['name' => 'Denah Baru', 'rows' => 1] + $grid)->assertSessionHasNoErrors();
        $this->assertSame('Denah Baru', $layout->fresh()->name);
        $this->assertSame(18, $layout->fresh()->total_seats);

        // Denah armada yang punya jadwal mendatang terkunci.
        $used = $this->makeTrip()['trip']->bus->layout;
        $this->put(route('admin.layouts.update', $used), ['rebuild' => '1'] + $grid)->assertSessionHasErrors('rebuild');
        $this->assertSame(4, $used->fresh()->total_seats);
        $this->get(route('admin.layouts.index'))->assertOk()->assertSee($used->name);
    }

    public function test_laporan_penjualan_menghitung_booking_lunas_per_rute(): void
    {
        $this->actingAs($this->admin());
        $today = now(env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta'))->toDateString();
        $report = fn () => $this->get(route('admin.reports.index', ['from' => $today, 'to' => $today]))->assertOk();
        $before = $report()->viewData('totals');

        $fixture = $this->makeTrip();
        $paid = $this->makeBookingWithLockedSeat($fixture, false);
        $paid->update(['status' => 'paid', 'total_amount' => 150000]);
        $paid->passengers()->create(['trip_seat_id' => $fixture['seat']->id, 'name' => 'Penumpang Laporan']);
        $this->makeBookingWithLockedSeat($fixture, false)->update(['status' => 'refunded']);
        $this->makeBookingWithLockedSeat($fixture, false); // pending: tidak dihitung

        $response = $report();
        $after = $response->viewData('totals');
        $this->assertSame(150000, (int) $after->revenue - (int) $before->revenue);
        $this->assertSame(1, (int) $after->bookings - (int) $before->bookings);
        $this->assertSame(1, (int) $after->seats - (int) $before->seats);

        $row = $response->viewData('byRoute')->firstWhere('route_id', $fixture['trip']->route_id);
        $this->assertSame(150000, (int) $row->revenue);
        $this->assertSame((int) $after->revenue, (int) $response->viewData('byDay')->sum('revenue'));
        $response->assertSee($fixture['trip']->route->origin->name);

        $this->get(route('admin.reports.index', ['from' => $today, 'to' => '2000-01-01']))->assertSessionHasErrors('to');

        $paid->update(['contact_email' => '=HYPERLINK("x")@example.com']);
        $csv = $this->get(route('admin.reports.index', ['from' => $today, 'to' => $today, 'format' => 'csv']))
            ->assertOk()->assertDownload('penjualan-'.$today.'-sd-'.$today.'.csv')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBFKode,", $csv);
        $this->assertStringContainsString($paid->code.',', $csv);
        $this->assertStringContainsString(',1,150000,', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertSame((int) $after->bookings + 1, substr_count(trim($csv), "\n") + 1);
    }

    public function test_admin_mengangkat_dan_mencabut_admin(): void
    {
        $admin = $this->admin();
        $admin->save();
        $customer = User::create(['name' => 'Calon Admin', 'email' => 'calon.admin@example.com', 'password' => 'rahasia123']);

        $this->actingAs($admin);
        $this->get(route('admin.users.index', ['q' => 'calon.admin']))->assertOk()->assertSee('Calon Admin');

        $this->post(route('admin.users.role', $customer), ['role' => 'super_admin'])->assertSessionHasNoErrors();
        $this->assertTrue($customer->fresh()->isAdmin());

        $this->post(route('admin.users.role', $customer), ['role' => 'operator_admin'])->assertSessionHasErrors('role');

        $this->post(route('admin.users.role', $customer), ['role' => 'customer']);
        $this->assertFalse($customer->fresh()->isAdmin());

        $this->post(route('admin.users.role', $admin), ['role' => 'customer'])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
    }
}
