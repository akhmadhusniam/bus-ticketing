@extends('layouts.app')

@php
    $originTimezone = $trip->route->origin?->timezone ?: env('APP_DISPLAY_TIMEZONE', 'Asia/Jakarta');
    $destinationTimezone = $trip->route->destination?->timezone ?: $originTimezone;
    $depart = $trip->departure_at->copy()->setTimezone($originTimezone);
    $arrive = $trip->arrival_at->copy()->setTimezone($destinationTimezone);
    $limit = min(8, max(1, $seatCount));
    $aisleColumn = $seatMap->aisleAfter() > 0 ? $seatMap->aisleAfter() + 1 : null;
@endphp

@section('title', 'Pesan tiket '.$trip->bus->operator->name)
@section('meta_description', 'Pilih kursi dan isi data penumpang untuk perjalanan '.$trip->route->origin->name.' ke '.$trip->route->destination->name.'.')
@section('canonical', route('booking.show', $trip))

@section('content')
<section class="container page">
    @if (session('error'))
        <div class="alert" role="alert" data-toast-source="error">{{ session('error') }}</div>
    @endif

    <p><a href="{{ $backUrl }}">&larr; Kembali ke detail trip</a></p>

    <x-flow-stepper :current="3" />

    <div class="detail-header">
        <div>
            <h1>Pesan tiket</h1>
            <p class="muted">{{ $trip->bus->operator->name }} &middot; {{ $trip->route->origin->name }} &rarr; {{ $trip->route->destination->name }}</p>
        </div>
        <div class="detail-price">
            <div class="price">Mulai Rp {{ number_format($estimate, 0, ',', '.') }}</div>
            <div class="muted small">untuk {{ $passengerCount }} penumpang</div>
        </div>
    </div>

    <div class="card detail-summary">
        <div>
            <span class="muted small">Berangkat</span>
            <strong>{{ $depart->translatedFormat('D, d M Y · H:i') }}</strong>
            <span class="muted small">{{ $originTimezone }}</span>
        </div>
        <div>
            <span class="muted small">Tiba</span>
            <strong>{{ $arrive->translatedFormat('D, d M Y · H:i') }}</strong>
            <span class="muted small">{{ $destinationTimezone }}</span>
        </div>
        <div>
            <span class="muted small">Kursi tersedia</span>
            <strong>{{ $seatCount }} kursi</strong>
        </div>
        <div>
            <span class="muted small">Armada</span>
            <strong>{{ $vehicleLabel }}</strong>
        </div>
        <div>
            <span class="muted small">Layout</span>
            <strong>{{ $trip->bus->layout->name }}</strong>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert" role="alert">
            <strong>Lengkapi data berikut:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('booking.store', $trip) }}" id="booking-form">
        @csrf

        <div class="booking-layout">
            <div>
                <div class="card">
                    <div class="card-heading">
                        <div>
                            <h2 id="seat-map-title">Pilih kursi</h2>
                            <p class="muted small">
                                Kapasitas {{ $capacity }} kursi &middot; maksimal {{ $limit }} kursi per pesanan.
                                @if ($priceRange)
                                    &middot;
                                    @if ($priceRange['min'] === $priceRange['max'])
                                        Rp {{ number_format($priceRange['min'], 0, ',', '.') }} per kursi
                                    @else
                                        Rp {{ number_format($priceRange['min'], 0, ',', '.') }} &ndash;
                                        Rp {{ number_format($priceRange['max'], 0, ',', '.') }} per kursi
                                    @endif
                                @endif
                            </p>
                        </div>
                        <span class="badge" id="seat-counter" aria-live="polite">0 dari {{ $limit }} kursi dipilih</span>
                    </div>

                    @if ($capacity !== $layoutSeatCount)
                        <div class="alert" role="alert">
                            Konfigurasi kursi belum sinkron: kapasitas {{ $capacity }}, templat {{ $layoutSeatCount }} kursi.
                        </div>
                    @endif

                    <div class="seat-legend" aria-labelledby="seat-legend-title">
                        <span class="visually-hidden" id="seat-legend-title">Keterangan status kursi</span>
                        <span><i class="dot dot-available" aria-hidden="true"></i><b class="legend-symbol" aria-hidden="true">○</b> Tersedia</span>
                        <span><i class="dot dot-selected" aria-hidden="true"></i><b class="legend-symbol" aria-hidden="true">✓</b> Dipilih</span>
                        <span><i class="dot dot-taken" aria-hidden="true"></i><b class="legend-symbol" aria-hidden="true">×</b> Dikunci/dibooked</span>
                    </div>
                    <p class="seat-map-note muted small">Denah ilustratif; posisi kursi mengikuti konfigurasi armada.</p>
                    <p class="seat-scroll-hint muted small">Geser denah ke samping untuk melihat semua kursi &rarr;</p>

                    @if ($seatCount === 0)
                        <div class="alert" role="status">Semua kursi pada perjalanan ini sudah tidak tersedia.</div>
                    @else
                        <div class="bus-map" role="group" aria-labelledby="seat-map-title"
                             style="--seat-tracks: {{ $seatMap->gridTracks() }}; --seat-rows: {{ $seatMap->gridRows() }}">
                            @foreach ($seatMap->decks() as $deck)
                                <section class="seat-deck" aria-labelledby="deck-{{ $deck['number'] }}">
                                    <h3 class="seat-deck-label {{ $loop->count === 1 ? 'visually-hidden' : '' }}" id="deck-{{ $deck['number'] }}">{{ $deck['label'] }}</h3>

                                    <div class="coach">
                                        <div class="coach-nose" aria-hidden="true">Depan bus</div>
                                        <div class="coach-grid">
                                            @if ($aisleColumn)
                                                <span class="coach-aisle" style="grid-column: {{ $aisleColumn }}" aria-hidden="true"></span>
                                            @endif

                                            @foreach ($deck['rows'] as $row)
                                                @foreach ($row['items'] as $item)
                                                    @php
                                                        $place = 'grid-row: '.$item['grid_row'].'; grid-column: '.$item['grid_col'];
                                                    @endphp
                                                    @if ($item['kind'] !== 'seat')
                                                        <span class="fixture fixture-{{ $item['kind'] }}" style="{{ $place }}">
                                                            <i aria-hidden="true"></i>
                                                            {{ match ($item['kind']) {
                                                                'driver' => 'Sopir',
                                                                'door'   => 'Pintu',
                                                                'toilet' => 'Toilet',
                                                                'stairs' => 'Tangga',
                                                                default  => ucfirst($item['kind']),
                                                            } }}
                                                        </span>
                                                        @continue
                                                    @endif
                                                    @php
                                                        $label = (string) $item['label'];
                                                        $price = (int) $item['price'];
                                                        $checked = in_array($label, old('seats', []), true);
                                                        $positionLabel = match ($item['position']) {
                                                            'window' => 'Jendela',
                                                            'aisle'  => 'Lorong',
                                                            default  => 'Tengah',
                                                        };
                                                        $description = 'Kursi '.$label.', '.$item['state_label']
                                                            .', Rp '.number_format($price, 0, ',', '.')
                                                            .', '.$positionLabel
                                                            .', baris '.$item['row'].', kolom '.$item['col'];
                                                    @endphp
                                                    <label class="seat seat-{{ $item['selectable'] ? 'available' : 'taken' }} seat-{{ $item['type'] }}"
                                                           style="{{ $place }}"
                                                           data-row="{{ $item['row'] }}" data-col="{{ $item['col'] }}"
                                                           data-deck="{{ $item['deck'] }}" data-type="{{ $item['type'] }}"
                                                           data-position="{{ $item['position'] }}"
                                                           title="{{ $label }} &middot; {{ $item['state_label'] }} &middot; {{ $positionLabel }} &middot; Rp {{ number_format($price, 0, ',', '.') }}">
                                                        <input type="checkbox" name="seats[]" value="{{ $label }}"
                                                               data-price="{{ $price }}" data-label="{{ $label }}"
                                                               data-status="{{ $item['status'] }}"
                                                               aria-label="{{ $description }}"
                                                               @checked($checked) @disabled(! $item['selectable'])>
                                                        <span class="seat-symbol" aria-hidden="true">{{ $item['symbol'] }}</span>
                                                        <span class="seat-label" aria-hidden="true">{{ $label }}</span>
                                                        @if ($item['position'] !== 'middle')
                                                            <span class="seat-tag" aria-hidden="true">{{ $item['position'] === 'window' ? 'J' : 'L' }}</span>
                                                        @endif
                                                    </label>
                                                @endforeach
                                            @endforeach
                                        </div>
                                        <div class="coach-tail" aria-hidden="true">Belakang</div>
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="card">
                    <h2>Data pemesan</h2>
                    <p class="muted small">Kode booking dan e-tiket akan dikirim ke email ini.</p>
                    <div class="form-grid">
                        <label class="field">
                            Nama pemesan
                            <input type="text" name="contact_name" id="contact-name" value="{{ old('contact_name', auth()->user()?->name) }}" maxlength="120" required>
                        </label>
                        <label class="field">
                            Email
                            <input type="email" name="contact_email" value="{{ old('contact_email', auth()->user()?->email) }}" maxlength="150" required>
                        </label>
                        <label class="field">
                            Nomor telepon
                            <input type="tel" name="contact_phone" value="{{ old('contact_phone', auth()->user()?->phone) }}" maxlength="30" required>
                        </label>
                    </div>
                    <label class="check" data-js-only hidden>
                        <input type="checkbox" name="contact_is_passenger" value="1" id="contact-is-passenger" @checked(old('contact_is_passenger'))>
                        Saya juga penumpang (isi nama saya di kursi pertama)
                    </label>
                </div>
                <div class="card">
                    <h2>Data penumpang</h2>
                    <p class="muted small">Satu isian untuk setiap kursi yang dipilih. Isi nama sesuai identitas yang ditunjukkan saat naik.</p>

                    @php
                        // Restore cards after a validation error, keyed by the seat each one belonged to.
                        $oldPassengers = collect(old('passenger', []))->filter(fn ($p) => is_array($p) && ! empty($p['seat']))->keyBy('seat');
                    @endphp
                    <fieldset id="passenger-list" class="passenger-list" data-js-only hidden disabled>
                        <legend class="visually-hidden">Penumpang per kursi</legend>
                        @foreach (array_values(array_filter((array) old('seats', []), 'is_string')) as $i => $label)
                            @include('trips._passenger-card', ['i' => $i, 'seat' => $label, 'values' => $oldPassengers->get($label, [])])
                        @endforeach
                    </fieldset>
                    <p class="muted" id="passenger-empty" data-js-only hidden>Pilih kursi di denah untuk mengisi data penumpang.</p>
                    <template id="passenger-template">
                        @include('trips._passenger-card', ['i' => 0, 'seat' => 'TEMPLATE', 'values' => []])
                    </template>

                    {{-- Tanpa JS: isian per urutan, dipasangkan ke kursi sesuai urutan di denah. --}}
                    <noscript>
                        @for ($i = 0; $i < $passengerCount; $i++)
                            @include('trips._passenger-card', ['i' => $i, 'seat' => '', 'values' => old('passenger.'.$i, [])])
                        @endfor
                    </noscript>
                </div>

                <div class="card">
                    <h2>Titik naik &amp; turun</h2>
                    <div class="form-grid">
                        <label class="field">
                            Naik di
                            <select name="boarding_stop_id" required>
                                <option value="">Pilih titik naik</option>
                                @foreach ($boardingStops as $stop)
                                    <option value="{{ $stop->bus_stop_id }}"
                                        @selected((string) old('boarding_stop_id') === (string) $stop->bus_stop_id)>
                                        {{ \App\Support\Schedule::stopName($stop) }} ·
                                        {{ \App\Support\Schedule::timeAt($trip, $stop)->format('H:i') }}
                                        ({{ \App\Support\Schedule::cityName($stop) }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label class="field">
                            Turun di
                            <select name="dropping_stop_id" required>
                                <option value="">Pilih titik turun</option>
                                @foreach ($droppingStops as $stop)
                                    <option value="{{ $stop->bus_stop_id }}"
                                        @selected((string) old('dropping_stop_id') === (string) $stop->bus_stop_id)>
                                        {{ \App\Support\Schedule::stopName($stop) }} ·
                                        {{ \App\Support\Schedule::timeAt($trip, $stop)->format('H:i') }}
                                        ({{ \App\Support\Schedule::cityName($stop) }})
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </div>

            </div>

            <aside class="sticky-summary">
                <div class="card">
                    <h2>Ringkasan pesanan</h2>
                    <div class="summary-seats" id="selected-seats" aria-live="polite">
                        <span class="muted small">Belum ada kursi dipilih.</span>
                    </div>
                    <dl class="info-list">
                        <dt>Operator</dt><dd>{{ $trip->bus->operator->name }}</dd>
                        <dt>Rute</dt><dd>{{ $trip->route->origin->name }} &rarr; {{ $trip->route->destination->name }}</dd>
                        <dt>Penumpang</dt><dd><span id="passenger-count">{{ count((array) old('seats', [])) }}</span> orang</dd>
                    </dl>
                    <div class="summary-total">
                        <span>Total</span>
                        <strong id="total-amount">Rp {{ number_format($estimate, 0, ',', '.') }}</strong>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit" @disabled($seatCount === 0)>
                        Lanjut ke pembayaran
                    </button>
                    <p class="muted small">Kursi dikunci 15 menit setelah Anda melanjutkan.</p>
                </div>
            </aside>
        </div>

        <div class="mobile-checkout-bar" aria-label="Ringkasan pemesanan">
            <span class="mobile-checkout-copy">
                <span class="muted small" id="mobile-seat-count">0 kursi dipilih</span>
                <strong id="mobile-total">Rp {{ number_format($estimate, 0, ',', '.') }}</strong>
            </span>
            <button class="btn btn-primary" type="submit" id="mobile-submit" @disabled($seatCount === 0)>Lanjut bayar</button>
        </div>
    </form>
</section>
@endsection

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('booking-form');
        if (!form) return;

        const checkboxes = Array.from(form.querySelectorAll('input[name="seats[]"]:not(:disabled)'));
        const counter = document.getElementById('seat-counter');
        const list = document.getElementById('selected-seats');
        const total = document.getElementById('total-amount');
        const mobileCount = document.getElementById('mobile-seat-count');
        const mobileTotal = document.getElementById('mobile-total');
        const mobileSubmit = document.getElementById('mobile-submit');
        const limit = {{ (int) $limit }};

        const money = (value) => 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
        const warn = (message) => {
            if (window.TiketkuToast) {
                window.TiketkuToast.show(message, 'warning');
            }
        };

        const passengerList = document.getElementById('passenger-list');
        const passengerEmpty = document.getElementById('passenger-empty');
        const passengerTemplate = document.getElementById('passenger-template');
        const passengerCount = document.getElementById('passenger-count');
        const contactName = document.getElementById('contact-name');
        const contactIsPassenger = document.getElementById('contact-is-passenger');
        const parked = new Map(); // kartu kursi yang dilepas, agar isiannya kembali saat dipilih lagi
        let contactCard = null;

        form.querySelectorAll('[data-js-only]').forEach((el) => { el.hidden = false; });
        passengerList.disabled = false;

        const applyContact = () => {
            if (!contactIsPassenger || !contactIsPassenger.checked) return;
            if (!contactCard || !passengerList.contains(contactCard)) {
                contactCard = passengerList.querySelector('.passenger-card');
            }
            const input = contactCard?.querySelector('[data-field="name"]');
            if (input) input.value = contactName.value;
        };

        const cardFor = (label) => {
            const card = Array.from(passengerList.querySelectorAll('.passenger-card')).find((item) => item.dataset.seat === label)
                || parked.get(label)
                || passengerTemplate.content.firstElementChild.cloneNode(true);
            parked.delete(label);
            card.dataset.seat = label;
            card.querySelector('[data-field="seat"]').value = label;
            return card;
        };

        // Satu kartu per kursi terpilih, urut seperti di denah; nama field diberi nomor ulang.
        const syncPassengers = (selected) => {
            const labels = selected.map((box) => box.dataset.label);

            passengerList.querySelectorAll('.passenger-card').forEach((card) => {
                if (!labels.includes(card.dataset.seat)) {
                    parked.set(card.dataset.seat, card);
                    card.remove();
                }
            });

            labels.forEach((label, i) => {
                const card = cardFor(label);
                passengerList.appendChild(card);
                card.querySelector('[data-passenger-title]').textContent = 'Kursi ' + label + ' · Penumpang ' + (i + 1);
                card.querySelectorAll('[data-field]').forEach((field) => {
                    field.name = 'passenger[' + i + '][' + field.dataset.field + ']';
                });
            });

            passengerEmpty.hidden = labels.length > 0;
            if (passengerCount) passengerCount.textContent = labels.length;
            applyContact();
        };

        contactIsPassenger?.addEventListener('change', applyContact);
        contactName?.addEventListener('input', applyContact);
        passengerList.addEventListener('input', (event) => {
            // Nama penumpang pertama diubah manual: berhenti menyalin nama pemesan.
            if (contactIsPassenger?.checked && contactCard && contactCard.contains(event.target) && event.target.dataset.field === 'name') {
                contactIsPassenger.checked = false;
            }
        });

        const refresh = () => {
            const selected = checkboxes.filter((box) => box.checked);
            syncPassengers(selected);

            counter.textContent = selected.length + ' dari ' + limit + ' kursi dipilih';
            list.replaceChildren();

            if (selected.length === 0) {
                const empty = document.createElement('span');
                empty.className = 'muted small';
                empty.textContent = 'Belum ada kursi dipilih.';
                list.appendChild(empty);
            } else {
                selected.forEach((box) => {
                    const badge = document.createElement('span');
                    badge.className = 'badge';
                    badge.textContent = box.dataset.label + ' · ' + money(Number(box.dataset.price));
                    list.appendChild(badge);
                });
            }

            const amount = selected.reduce((sum, box) => sum + Number(box.dataset.price), 0);
            total.textContent = money(amount);
            if (mobileCount) mobileCount.textContent = selected.length + ' kursi dipilih';
            if (mobileTotal) mobileTotal.textContent = money(amount);
            if (mobileSubmit) mobileSubmit.disabled = selected.length === 0;

            checkboxes.forEach((box) => {
                const limited = !box.checked && selected.length >= limit;
                box.setAttribute('aria-disabled', limited ? 'true' : 'false');
                box.closest('.seat')?.classList.toggle('is-limited', limited);
            });
        };

        checkboxes.filter((box) => box.checked).slice(limit).forEach((box) => { box.checked = false; });

        checkboxes.forEach((box) => {
            box.setAttribute('aria-disabled', 'false');
            box.addEventListener('change', () => {
                const selected = checkboxes.filter((item) => item.checked);

                if (selected.length > limit) {
                    box.checked = false;
                    warn('Maksimal ' + limit + ' kursi per pesanan.');
                }

                refresh();
            });
        });

        refresh();
    })();
</script>
@endpush
