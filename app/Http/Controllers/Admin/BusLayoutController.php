<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusLayout;
use App\Support\SeatMap;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BusLayoutController extends Controller
{
    public const SEAT_TYPES = ['regular' => 'Reguler', 'semi_sleeper' => 'Semi sleeper', 'sleeper' => 'Sleeper'];

    public function index()
    {
        $layouts = BusLayout::withCount('buses')->orderBy('name')->paginate(30);

        return view('admin.layouts.index', ['layouts' => $layouts]);
    }

    public function create()
    {
        return $this->form(new BusLayout(['decks' => 1, 'seat_map' => ['rows' => 10, 'cols' => 4, 'aisle_after' => 2]]));
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), $this->messages());
        $layout = BusLayout::create(['name' => $data['name']] + $this->build($data));

        return redirect()->route('admin.layouts.edit', $layout)->with('status', 'Denah '.$layout->name.' dibuat dengan '.$layout->total_seats.' kursi.');
    }

    public function edit(BusLayout $layout)
    {
        return $this->form($layout);
    }

    public function update(Request $request, BusLayout $layout)
    {
        if (! $request->boolean('rebuild')) {
            $layout->update($request->validate(['name' => $this->rules()['name']], $this->messages()));

            return redirect()->route('admin.layouts.edit', $layout)->with('status', 'Denah '.$layout->name.' diperbarui.');
        }

        $data = $request->validate($this->rules(), $this->messages());

        // trip_seats of upcoming trips were copied from the current labels.
        if ($layout->buses()->whereHas('trips', fn ($query) => $query->upcoming())->exists()) {
            throw ValidationException::withMessages([
                'rebuild' => 'Denah tidak bisa disusun ulang selama armada yang memakainya masih punya jadwal mendatang.',
            ]);
        }

        $layout->update(['name' => $data['name']] + $this->build($data));

        return redirect()->route('admin.layouts.edit', $layout)->with('status', 'Denah '.$layout->name.' disusun ulang: '.$layout->total_seats.' kursi.');
    }

    private function form(BusLayout $layout)
    {
        $seats = collect((array) data_get($layout->seat_map, 'seats', []));

        return view('admin.layouts.form', [
            'layout'    => $layout,
            'seatTypes' => self::SEAT_TYPES,
            'grid'      => [
                'rows'        => (int) ($seats->max('row') ?: data_get($layout->seat_map, 'rows', 10)),
                'cols'        => (int) data_get($layout->seat_map, 'cols', 4),
                'aisle_after' => (int) data_get($layout->seat_map, 'aisle_after', 0),
                'seat_type'   => (string) ($seats->first()['type'] ?? 'regular'),
            ],
            'preview'   => $seats->isEmpty() ? null : SeatMap::from($layout, collect()),
            'inUse'     => $layout->exists && $layout->buses()->whereHas('trips', fn ($query) => $query->upcoming())->exists(),
        ]);
    }

    private function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'decks'       => ['required', 'integer', 'in:1,2'],
            'rows'        => ['required', 'integer', 'min:1', 'max:20'],
            'cols'        => ['required', 'integer', 'min:2', 'max:5'],
            'aisle_after' => ['required', 'integer', 'min:0', 'lt:cols'],
            'seat_type'   => ['required', Rule::in(array_keys(self::SEAT_TYPES))],
            'skip'        => ['nullable', 'string', 'max:500'],
        ];
    }

    private function messages(): array
    {
        return [
            'name.required'  => 'Nama denah wajib diisi.',
            'rows.*'         => 'Jumlah baris harus 1–20.',
            'cols.*'         => 'Jumlah kolom harus 2–5.',
            'aisle_after.*'  => 'Posisi lorong harus lebih kecil dari jumlah kolom.',
            'decks.*'        => 'Jumlah dek harus 1 atau 2.',
            'seat_type.*'    => 'Tipe kursi tidak valid.',
        ];
    }

    /** Grid kursi rapi: label "{baris}{huruf kolom}", diawali L/U bila dua dek. */
    private function build(array $data): array
    {
        $decks = (int) $data['decks'];
        $cols = (int) $data['cols'];
        $skip = collect(preg_split('/[\s,;]+/', strtoupper((string) ($data['skip'] ?? '')), -1, PREG_SPLIT_NO_EMPTY))->unique();

        $seats = [];
        for ($deck = 1; $deck <= $decks; $deck++) {
            $prefix = $decks === 2 ? ($deck === 1 ? 'L' : 'U') : '';
            for ($row = 1; $row <= (int) $data['rows']; $row++) {
                for ($col = 1; $col <= $cols; $col++) {
                    $seats[] = ['label' => $prefix.$row.chr(64 + $col), 'row' => $row, 'col' => $col, 'deck' => $deck, 'type' => $data['seat_type']];
                }
            }
        }

        $unknown = $skip->diff(array_column($seats, 'label'));
        if ($unknown->isNotEmpty()) {
            throw ValidationException::withMessages(['skip' => 'Kursi '.$unknown->implode(', ').' tidak ada di grid ini.']);
        }

        $seats = array_values(array_filter($seats, fn ($seat) => ! $skip->contains($seat['label'])));
        if ($seats === []) {
            throw ValidationException::withMessages(['skip' => 'Denah harus punya minimal satu kursi.']);
        }

        return [
            'decks'       => $decks,
            'total_seats' => count($seats),
            'seat_map'    => [
                'rows'        => (int) $data['rows'],
                'cols'        => $cols,
                'aisle_after' => (int) $data['aisle_after'],
                'seats'       => $seats,
                'fixtures'    => [
                    ['kind' => 'door', 'row' => 0, 'col' => 1, 'deck' => 1],
                    ['kind' => 'driver', 'row' => 0, 'col' => $cols, 'deck' => 1],
                ],
            ],
        ];
    }
}
