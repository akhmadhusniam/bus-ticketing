# Skema Database

## 1. Relasi antar tabel

```
countries 1─* cities 1─* bus_stops
operators 1─* buses *─1 bus_layouts
operators 1─* routes (origin_city, destination_city) 1─* route_stops *─1 bus_stops
routes 1─* trips *─1 buses
trips 1─* trip_seats
users 1─* bookings *─1 trips
bookings 1─* booking_passengers *─1 trip_seats
bookings 1─* payments
```

## 2. Keputusan desain penting

| Isu | Keputusan |
|---|---|
| Uang | Disimpan sebagai integer satuan terkecil + kolom `currency` (hindari float; siap multi-mata uang). |
| Waktu | `departure_at` / `arrival_at` disimpan UTC. `cities.timezone` dipakai saat menampilkan. |
| Kursi | `bus_layouts.seat_map` = templat; `trip_seats` = status nyata per perjalanan (dibuat saat trip dibuat). Invariannya: `total_seats` = jumlah entri `seat_map.seats` = jumlah `trip_seats` per trip. |
| Moda | `buses.service_mode` (`bus`/`shuttle`) menentukan hasil pencarian. `bus_type` (`seater`/`semi_sleeper`/`sleeper`) tetap dipakai sebagai filter tipe armada. |
| Identitas armada | `buses.manufacturer`, `vehicle_model`, dan `model_year` bersifat opsional. Label tampil lewat `App\Support\Vehicle::label()`: `Merek Model · Tahun`; untuk demo generik cukup `vehicle_model` (misalnya `Shuttle 14`). |
| Dobel booking | `unique(trip_id, seat_label)` + `lockForUpdate()` di `SeatLockService::reserve()`. |
| Kursi tertahan | Status `locked` + `locked_until` (15 menit); command per menit melepas yang kedaluwarsa. |
| Guest checkout | `bookings.user_id` nullable; kontak disimpan langsung di booking. |
| Audit pembayaran | `payments.payload` menyimpan respons/webhook mentah penyedia. |
| Idempoten webhook | `UNIQUE (provider, provider_ref)` mencegah pembayaran ganda; `SeatLockService::confirm()` mengunci booking dan aman dipanggil ulang. |
| Zona waktu | `app.timezone = UTC`, sehingga `now()` menghasilkan UTC sesuai format `DATETIME` di skema. Form memakai `APP_DISPLAY_TIMEZONE` (default `Asia/Jakarta`), sedangkan validasi tanggal memakai `cities.timezone` kota asal. |
| Transisi booking | `confirm()` pending→paid; `releaseExpired()` pending→expired; `cancel()` →cancelled; `refund($amount)` paid→refunded sekaligus menandai payment `paid` menjadi `refunded` dan mengisi `bookings.refund_amount` (penuh bila `$amount` kosong; pelanggan 75%). Semua lepas/mengunci kursi di dalam transaksi + `lockForUpdate()`. |

## 3. Contoh format `bus_layouts.seat_map`

```json
{
  "rows": 10,
  "cols": 4,
  "aisle_after": 2,
  "seats": [
    {"label": "1A", "row": 1, "col": 1, "deck": 1, "type": "regular"},
    {"label": "1B", "row": 1, "col": 2, "deck": 1, "type": "regular"},
    {"label": "1C", "row": 1, "col": 3, "deck": 1, "type": "regular"},
    {"label": "1D", "row": 1, "col": 4, "deck": 1, "type": "premium"}
  ]
}
```
`aisle_after` menentukan gang setelah kolom tersebut; bila tidak diisi, frontend memakai `ceil(cols / 2)`.
Opsional: `fixtures` berisi perabot non-kursi yang ikut digambar di denah, misalnya `{"kind": "driver", "row": 0, "col": 4, "deck": 1}` (`driver`, `door`, `toilet`, `stairs`). Toilet mengikuti `buses.amenities`: disembunyikan bila bus tidak punya `toilet`, dan bila bus punya tetapi templat tidak menaruhnya, toilet otomatis diletakkan di pojok kanan belakang dek bawah. Baris boleh 0 untuk area depan. Kursi atau perabot dengan `"aisle": true` diletakkan di jalur lorong (contoh: jok belakang shuttle). `deck_labels` (`{"1": "Kabin bawah"}`) mengganti nama dek. `total_seats` pada baris `bus_layouts` harus sama dengan jumlah entri `seats`.

## 4. Catatan implementasi SQL

- Kolom status memakai `ENUM` (misalnya `trip_seats.status`: `available`, `locked`, `booked`, `blocked`).
  Menambah nilai baru butuh `ALTER TABLE`.
- `trip_seats.locked_booking_id` berelasi ke `bookings` (`ON DELETE SET NULL`).
- `booking_passengers.trip_seat_id` sengaja **tidak** unik. Kursi yang booking-nya kedaluwarsa bisa dipesan
  lagi, dan baris penumpang lama tetap tersimpan sebagai riwayat. Keunikan kursi dijaga oleh
  `UNIQUE (trip_id, seat_label)` pada `trip_seats` dan penguncian di `SeatLockService`.
- `CHECK` mencegah rute dengan kota asal = tujuan dan trip dengan waktu tiba sebelum berangkat
  (ditegakkan di MySQL 8.0.16+ dan MariaDB 10.2+).
