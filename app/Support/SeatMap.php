<?php

namespace App\Support;

use Illuminate\Support\Collection;

class SeatMap
{
    private Collection $seatsByLabel;

    /** @param array<int, string> $amenities fasilitas bus; toilet hanya digambar bila ada "toilet". */
    public function __construct(private mixed $layout, private Collection $seats, private array $amenities = [])
    {
        $this->seatsByLabel = $seats->keyBy('seat_label');
    }

    public static function from(mixed $layout, mixed $seats, ?array $amenities = []): self
    {
        return new self(
            $layout,
            $seats instanceof Collection ? $seats : collect($seats),
            $amenities ?? [],
        );
    }

    public function capacity(): int
    {
        return max(0, (int) data_get($this->layout, 'total_seats', 0));
    }

    public function seatCount(): int
    {
        return $this->meta()->count();
    }

    public function columns(): int
    {
        return max(1, (int) data_get($this->layout, 'seat_map.cols', 2));
    }

    public function aisleAfter(): int
    {
        $columns = $this->columns();

        if ($columns < 2) {
            return 0;
        }

        $configured = (int) data_get($this->layout, 'seat_map.aisle_after', 0);

        if ($configured > 0 && $configured < $columns) {
            return $configured;
        }

        return (int) ceil($columns / 2);
    }

    /** CSS grid-template-columns: kolom kursi + satu jalur lorong (lebar penuh bila ada kursi di lorong). */
    public function gridTracks(): string
    {
        $seat = 'minmax(44px, 58px)';
        $columns = $this->columns();
        $aisleAfter = $this->aisleAfter();

        if ($aisleAfter === 0) {
            return 'repeat('.$columns.', '.$seat.')';
        }

        $aisle = $this->meta()->contains('aisle', true) ? $seat : '22px';

        return 'repeat('.$aisleAfter.', '.$seat.') '.$aisle.' repeat('.($columns - $aisleAfter).', '.$seat.')';
    }

    /** Jumlah baris grid, sama untuk semua dek agar dek atas & bawah sejajar. */
    public function gridRows(): int
    {
        return max(1, (int) $this->placed()->max('grid_row'));
    }

    /**
     * Setiap baris memuat "items" (kursi + perabot seperti sopir/pintu, urut kolom)
     * dan "seats" (hanya kursi).
     *
     * @return array<int, array{
     *     number: int,
     *     label: string,
     *     rows: array<int, array{number: int, items: array<int, array<string, mixed>>, seats: array<int, array<string, mixed>>}>
     * }>
     */
    public function decks(): array
    {
        return $this->placed()
            ->groupBy('deck')
            ->sortKeys(SORT_NATURAL)
            ->map(function (Collection $items, $deck) {
                return [
                    'number' => (int) $deck,
                    'label'  => $this->deckLabel((int) $deck),
                    'rows'   => $items
                        ->groupBy('row')
                        ->sortKeys(SORT_NATURAL)
                        ->map(fn (Collection $row) => [
                            'number' => (int) $row->first()['row'],
                            'items'  => $row->sortBy('grid_col')->values()->all(),
                            'seats'  => $row->where('kind', 'seat')->sortBy('col')->values()->all(),
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    private function placed(): Collection
    {
        $items = $this->decorated()->concat($this->fixtures());
        $firstRow = (int) $items->min('row');
        $aisleAfter = $this->aisleAfter();

        return $items->map(fn (array $item) => array_merge($item, [
            'grid_row' => $item['row'] - $firstRow + 1,
            'grid_col' => $aisleAfter > 0 && $item['aisle']
                ? $aisleAfter + 1
                : $item['col'] + ($aisleAfter > 0 && $item['col'] > $aisleAfter ? 1 : 0),
        ]));
    }

    private function fixtures(): Collection
    {
        $fixtures = collect((array) data_get($this->layout, 'seat_map.fixtures', []))
            ->map(fn ($fixture) => [
                'kind'  => (string) ($fixture['kind'] ?? 'fixture'),
                'row'   => (int) ($fixture['row'] ?? 0),
                'col'   => (int) ($fixture['col'] ?? 1),
                'deck'  => (int) ($fixture['deck'] ?? 1),
                'aisle' => (bool) ($fixture['aisle'] ?? false),
            ]);

        // Toilet mengikuti fasilitas bus: posisi dari templat bila ada, selain itu pojok kanan belakang dek bawah.
        if (! in_array('toilet', $this->amenities, true)) {
            return $fixtures->reject(fn (array $fixture) => $fixture['kind'] === 'toilet')->values();
        }

        if ($fixtures->contains('kind', 'toilet')) {
            return $fixtures;
        }

        $lastRow = (int) $this->meta()->concat($fixtures)->where('deck', 1)->max('row');

        return $fixtures->push([
            'kind'  => 'toilet',
            'row'   => $lastRow + 1,
            'col'   => $this->columns(),
            'deck'  => 1,
            'aisle' => false,
        ]);
    }

    private function position(array $item): string
    {
        $aisleAfter = $this->aisleAfter();

        if ($item['aisle']) {
            return 'aisle';
        }

        if ($item['col'] === 1 || $item['col'] === $this->columns()) {
            return 'window';
        }

        return $aisleAfter > 0 && in_array($item['col'], [$aisleAfter, $aisleAfter + 1], true) ? 'aisle' : 'middle';
    }

    /** @return array{min: int, max: int}|null */
    public function priceRange(): ?array
    {
        $prices = $this->decorated()
            ->where('selectable', true)
            ->pluck('price')
            ->filter(fn ($price) => $price > 0)
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($prices === []) {
            return null;
        }

        return [
            'min' => (int) $prices[0],
            'max' => (int) $prices[count($prices) - 1],
        ];
    }

    private function decorated(): Collection
    {
        return $this->meta()->map(function (array $item) {
            $seat = $this->seatsByLabel->get($item['label']);
            $status = (string) ($seat?->status ?? 'blocked');

            return array_merge($item, [
                'seat'        => $seat,
                'status'      => $status,
                'selectable'  => $status === 'available',
                'state_label' => $this->stateLabel($status),
                'symbol'      => $status === 'available' ? '○' : '×',
                'price'       => (int) ($seat?->price ?? 0),
                'position'    => $this->position($item),
            ]);
        });
    }

    private function meta(): Collection
    {
        $layoutSeats = collect((array) data_get($this->layout, 'seat_map.seats', []));

        if ($layoutSeats->isNotEmpty()) {
            return $layoutSeats->map(fn ($seat) => [
                'label' => (string) ($seat['label'] ?? ''),
                'row'   => (int) ($seat['row'] ?? 1),
                'col'   => (int) ($seat['col'] ?? 1),
                'deck'  => (int) ($seat['deck'] ?? 1),
                'type'  => (string) ($seat['type'] ?? 'regular'),
                'kind'  => 'seat',
                'aisle' => (bool) ($seat['aisle'] ?? false),
            ]);
        }

        $columns = $this->columns();

        return $this->seats->values()->map(fn ($seat, $index) => [
            'label' => (string) $seat->seat_label,
            'row'   => intdiv($index, $columns) + 1,
            'col'   => ($index % $columns) + 1,
            'deck'  => (int) $seat->deck,
            'type'  => 'regular',
            'kind'  => 'seat',
            'aisle' => false,
        ]);
    }

    private function deckLabel(int $deck): string
    {
        $labels = (array) data_get($this->layout, 'seat_map.deck_labels', []);

        if (isset($labels[$deck]) && is_string($labels[$deck]) && $labels[$deck] !== '') {
            return $labels[$deck];
        }

        $deckCount = max(1, (int) data_get($this->layout, 'decks', 1));

        if ($deckCount > 1 && $deck <= 2) {
            return $deck === 1 ? 'Dek bawah' : 'Dek atas';
        }

        return 'Dek '.$deck;
    }

    private function stateLabel(string $status): string
    {
        return match ($status) {
            'available' => 'Tersedia',
            'locked'    => 'Sedang dikunci',
            'booked'    => 'Sudah dibooked',
            default     => 'Tidak tersedia',
        };
    }
}
