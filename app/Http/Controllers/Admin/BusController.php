<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bus;
use App\Models\BusLayout;
use App\Models\Operator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BusController extends Controller
{
    public function index()
    {
        $buses = Bus::with(['operator', 'layout'])
            ->withCount(['trips as upcoming_count' => fn ($query) => $query->upcoming()])
            ->orderByDesc('is_active')
            ->orderBy('operator_id')
            ->paginate(20);

        return view('admin.buses.index', ['buses' => $buses]);
    }

    public function create()
    {
        return $this->form(new Bus(['is_active' => true, 'service_mode' => 'bus', 'amenities' => ['ac']]));
    }

    public function store(Request $request)
    {
        Bus::create($this->validated($request));

        return redirect()->route('admin.buses.index')->with('status', 'Armada ditambahkan.');
    }

    public function edit(Bus $bus)
    {
        return $this->form($bus);
    }

    public function update(Request $request, Bus $bus)
    {
        $data = $this->validated($request, $bus);

        // Kursi jadwal mendatang sudah dibuat dari layout dan operator lama.
        $locked = (int) $data['operator_id'] !== (int) $bus->operator_id
            || (int) $data['bus_layout_id'] !== (int) $bus->bus_layout_id;

        if ($locked && $bus->trips()->upcoming()->exists()) {
            return back()->withInput()->withErrors([
                'bus_layout_id' => 'Operator dan layout tidak bisa diubah selama armada masih punya jadwal mendatang.',
            ]);
        }

        $bus->update($data);

        return redirect()->route('admin.buses.index')->with('status', 'Armada '.$bus->plate_number.' diperbarui.');
    }

    private function form(Bus $bus)
    {
        return view('admin.buses.form', [
            'bus'       => $bus,
            'operators' => Operator::orderBy('name')->get(),
            'layouts'   => BusLayout::orderBy('name')->get(),
            'hasTrips'  => $bus->exists && $bus->trips()->upcoming()->exists(),
        ]);
    }

    private function validated(Request $request, ?Bus $bus = null): array
    {
        $data = $request->validate([
            'operator_id'   => ['required', 'integer', 'exists:operators,id'],
            'bus_layout_id' => ['required', 'integer', 'exists:bus_layouts,id'],
            'plate_number'  => ['required', 'string', 'max:20', Rule::unique('buses')->ignore($bus)],
            'manufacturer'  => ['nullable', 'string', 'max:80'],
            'vehicle_model' => ['nullable', 'string', 'max:120'],
            'model_year'    => ['nullable', 'integer', 'min:1980', 'max:'.(now()->year + 1)],
            'bus_type'      => ['required', Rule::in(array_keys(Bus::TYPES))],
            'service_mode'  => ['required', Rule::in(array_keys(Bus::MODES))],
            'amenities'     => ['nullable', 'array'],
            'amenities.*'   => [Rule::in(array_keys(Bus::AMENITIES))],
        ], [
            'operator_id.*'       => 'Pilih operator.',
            'bus_layout_id.*'     => 'Pilih layout kursi.',
            'plate_number.unique' => 'Nomor polisi sudah dipakai armada lain.',
            'model_year.*'        => 'Tahun armada tidak valid.',
        ], [
            'plate_number' => 'Nomor polisi',
        ]);

        $data['amenities'] = array_values($data['amenities'] ?? []);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
