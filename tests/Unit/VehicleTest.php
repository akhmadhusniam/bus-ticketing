<?php

namespace Tests\Unit;

use App\Models\Bus;
use App\Support\Vehicle;
use PHPUnit\Framework\TestCase;

class VehicleTest extends TestCase
{
    public function test_generic_model_is_used_as_the_complete_label(): void
    {
        $this->assertSame('Shuttle 14', Vehicle::label(null, 'Shuttle 14', null));
    }

    public function test_real_manufacturer_model_and_year_are_combined(): void
    {
        $this->assertSame('Mercedes-Benz OH 1621 · 2019', Vehicle::label('Mercedes-Benz', 'OH 1621', 2019));
    }

    public function test_year_only_and_empty_values_are_handled(): void
    {
        $this->assertSame('2019', Vehicle::label(null, null, '2019'));
        $this->assertSame('', Vehicle::label(null, null, null));
    }

    public function test_bus_model_delegates_to_the_vehicle_label_helper(): void
    {
        $bus = new Bus([
            'manufacturer'  => 'Bus',
            'vehicle_model' => 'Sleeper 24',
            'model_year'    => '2021',
        ]);

        $this->assertSame('Bus Sleeper 24 · 2021', $bus->vehicleLabel());
        $this->assertSame(2021, $bus->model_year);
    }
}
