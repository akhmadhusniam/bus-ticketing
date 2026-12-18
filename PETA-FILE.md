# Peta File

Ringkasan cepat letak fitur dan berkas yang paling sering disentuh. Struktur Laravel sengaja tidak digabung agar tetap mengikuti konvensi.

## Alur utama

| Langkah | URL | Controller | View |
|---|---|---|---|
| Beranda / pencarian | `/`, `/cari` | `HomeController`, `SearchResultsController` | `home.blade.php`, `search/results.blade.php` |
| Detail perjalanan | `/trip/{trip}` | `TripDetailController` | `trips/show.blade.php` |
| Pilih kursi & penumpang | `/booking/{trip}` | `BookingController` | `trips/booking.blade.php`, `trips/_passenger-card.blade.php` |
| Pembayaran simulasi (+ email e-tiket) | `/pembayaran/{code}` | `PaymentController` (+ `Notifications/BookingConfirmedNotification`) | `tickets/payment.blade.php` |
| E-tiket | `/tiket/{code}` | `TicketLookupController` | `tickets/show.blade.php` |
| Cek tiket | `/cek-tiket` | `TicketLookupController` | `tickets/lookup.blade.php` |
| Masuk / daftar / keluar | `/masuk`, `/daftar`, `/keluar` | `AuthController` | `auth/login.blade.php`, `auth/register.blade.php` |
| Lupa kata sandi | `/lupa-sandi`, `/atur-ulang-sandi/{token}` | `PasswordResetController` (+ `Notifications/ResetPasswordNotification`) | `auth/forgot-password.blade.php`, `auth/reset-password.blade.php` |
| Tiket saya (riwayat akun + pembatalan mandiri) | `/akun/tiket`, `/akun/tiket/{code}/batal` | `AccountController` | `account/bookings.blade.php` |
| Profil & kata sandi | `/akun/profil`, `/akun/kata-sandi` | `AccountController` | `account/profile.blade.php` |
| Halaman rute (SEO) | `/rute/{origin}/{destination}` | `RouteLandingController` | `routes/landing.blade.php` |
| Panel admin (khusus `super_admin`) | `/admin`, `/admin/laporan`, `/admin/pemesanan`, `/admin/jadwal`, `/admin/rute`, `/admin/armada`, `/admin/denah`, `/admin/kota`, `/admin/operator`, `/admin/pengguna` | `Admin\DashboardController`, `Admin\ReportController`, `Admin\BookingController`, `Admin\TripController`, `Admin\RouteController`, `Admin\BusController`, `Admin\BusLayoutController`, `Admin\CityController`, `Admin\OperatorController`, `Admin\UserController` | `admin/*` |

## Backend penting

| Berkas | Fungsi |
|---|---|
| `app/Http/Controllers/BookingController.php` | Validasi kursi/penumpang/stop, hitung ringkasan, panggil `reserve()`, dan menyiapkan view model denah kursi. |
| `app/Support/SeatMap.php` | View model denah skematis: grouping dek/baris, lokasi gang, status tekstual, simbol, rentang harga, kapasitas, dan jumlah kursi templat. |
| `app/Support/Vehicle.php` | Helper tunggal label identitas armada: `Merek Model · Tahun`, atau cukup `vehicle_model` untuk data generik. |
| `app/Support/QrCode.php` | Generator QR lokal (versi 1-3, level L, mask 0, mode byte) untuk e-tiket tanpa API/library eksternal. |
| `app/Http/Controllers/PaymentController.php` | Halaman bayar, simulasi `Payment`, konfirmasi kursi. |
| `app/Http/Controllers/TicketLookupController.php` | Cari tiket dengan kode + email, tampilkan e-tiket (tautan butuh email pemesan, pemilik akun, atau admin lewat `Booking::isAccessibleBy()`; halaman pembayaran memakai cek yang sama). |
| `app/Http/Controllers/SearchResultsController.php` | Filter moda (`bus`/`shuttle`), operator, waktu, tipe bus, fasilitas, titik naik/turun, rating, sorting. |
| `app/Services/Booking/SeatLockService.php` | `reserve`, `confirm`, `cancel`, `refund`, `releaseExpired` dengan lock database. |
| `app/Support/Schedule.php` | Konversi waktu jadwal ke timezone kota titik. |
| `app/Models/` | Model Eloquent + relasi (`Booking`, `BookingPassenger`, `Payment`, `TripSeat`, dll). |
| `routes/web.php` | Semua route web, termasuk alias rute dan sitemap. |

## Database (SQL murni, tanpa migration)

| Berkas | Fungsi |
|---|---|
| `database/schema.sql` | Satu sumber kebenaran skema tabel, termasuk `buses.service_mode`. |
| `database/upgrade-service-mode.sql` | SQL idempoten untuk menambah kolom/index `service_mode` pada DB yang sudah ada (tanpa `migrate`). |
| `database/upgrade-fleet-model.sql` | SQL idempoten untuk menambah `manufacturer`, `vehicle_model`, dan `model_year` pada `buses` (tanpa `migrate`). |
| `database/upgrade-refund-amount.sql` | SQL idempoten untuk menambah `bookings.refund_amount` (jumlah refund nyata; refund lama diisi penuh). |
| `database/seed.sql` | Data demo: layout 40/24/14 kursi, bus + shuttle dengan identitas generik, trip 1-6, `trip_seats` sesuai kapasitas, dan booking `DEMO2026`. Jadwal trip diperbarui otomatis saat seed diimpor ulang. |
| `docs/skema-database.md` | Penjelasan hubungan tabel. |

## Frontend

| Berkas | Fungsi |
|---|---|
| `resources/views/layouts/app.blade.php` | Header, switcher Bus/Shuttle, footer, meta/JSON-LD, skeleton navigasi, dan toast global. |
| `resources/views/home.blade.php` | Hero tinta + papan keberangkatan (data `departures` dari `HomeController`, disaring per moda), pita kota (marquee), bento rute,  search bar ringkas (tanggal pulang opsional lewat toggle), promo voucher, trust band, testimoni, FAQ. |
| `resources/views/search/results.blade.php` | Daftar hasil (label moda + kapasitas/sisa kursi) + panel filter kiri (drawer bottom-sheet di mobile) + chip filter aktif. |
| `resources/views/routes/show.blade.php` | Halaman rute dengan jadwal bus/shuttle, kapasitas, dan tautan detail yang membawa `mode`. |
| `resources/views/trips/show.blade.php` | Detail trip dengan badge moda, kapasitas, dan kursi tersedia. |
| `resources/views/trips/booking.blade.php` | Denah skematis sesuai kapasitas (depan/belakang, gang, dek/baris), checkbox `seats[]` sebagai source of truth, data pemesan (+ "Saya juga penumpang"), satu kartu penumpang per kursi terpilih (JS; `passenger[i][seat]` dipasangkan per label di server, fallback `<noscript>` per urutan), titik naik/turun. |
| `resources/views/trips/_passenger-card.blade.php` | Markup satu kartu penumpang, dipakai server, `<template>` JS, dan fallback `<noscript>`. |
| `resources/views/components/flow-stepper.blade.php` | Komponen stepper 5 langkah bersama (Cari → Detail → Kursi → Pembayaran → E-tiket), lengkap dengan `aria-current` dan state teks. |
| `resources/views/tickets/payment.blade.php` | Metode bayar, countdown 15 menit, dan stepper langkah 4. |
| `resources/views/tickets/show.blade.php` | E-tiket berbentuk boarding pass (rute, jam, kursi, sobekan berisi kode + QR), siap cetak; stepper langkah 5 (atau 4 bila belum lunas). |
| `resources/views/trips/show.blade.php` | Detail trip dengan strip perjalanan (jam besar, garis rute, durasi/jarak, sisa kursi) dan garis halte transit. |
| `resources/views/errors/` | Halaman 403/404/419/429/500/503 bergaya papan peron; layout mandiri tanpa sesi/DB agar tetap tampil saat aplikasi bermasalah. |
| `public/favicon.svg`, `public/images/og-tiketku.png` | Ikon tab dan gambar pratinjau tautan (Open Graph 1200×630) yang dipasang di `layouts/app.blade.php`. |
| `DESIGN.md` | Spesifikasi visual "Papan Terminal": token warna, font (Barlow Condensed + Plus Jakarta Sans), komponen, gerak L2, do/don't, responsif. Rujukan utama sebelum mengubah tampilan. |
| `public/js/app.js` | Lapisan gerak vanilla: judul split-flap, papan keberangkatan (ubin jam + rotasi 6 detik), scramble, reveal saat scroll, header mengecil, angka statistik, sorotan kartu rute, stempel salin kode e-tiket, bus di footer. Menghormati `prefers-reduced-motion`. |
| `public/css/app.css` | Satu-satunya sumber token desain (`:root`, termasuk `--seat-tracks`) dan komponen CSS: `.btn`, `.card`, `.badge`, `.status`, `.seat-*`, `.bus-map`, `.bus-front`, `.bus-aisle`, `.bus-rear`, `.flow-steps`, `.payment-*`, `.booking-layout`, `.page-skeleton`, `.toast`. |

## Test

| Berkas | Fungsi |
|---|---|
| `tests/Feature/BookingFlowTest.php` | Halaman booking (denah, legenda, counter, `seats[]`), penumpang dipasangkan per label kursi, pending booking, pembayaran, konflik kursi. |
| `tests/Unit/SeatMapTest.php` | Grouping dek/baris, gang, status/simbol, fallback kursi, kapasitas 40/24/14, dan rentang harga. |
| `tests/Feature/AccountTest.php` | Daftar, masuk/keluar, redirect tamu, booking tersimpan ke `user_id` dan hanya terlihat pemiliknya. |
| `tests/Feature/ModeFilterTest.php` | Pencarian `mode=bus` vs `mode=shuttle` beserta kapasitas yang tampil. |
| `tests/Feature/SeatReservationTest.php` | Validasi reservation, stop order, batal/refund. |
| `tests/Feature/SeatExpiryTest.php` | Kedaluwarsa kursi dan idempotensi. |
| `tests/Feature/SearchFilterTest.php` | Filter dan sorting hasil pencarian. |
| `tests/Feature/SearchValidationTest.php` | Validasi tanggal berdasarkan timezone kota asal. |
| `tests/Feature/TripDetailTest.php` | Detail trip dan 404. |
| `tests/Feature/TicketLookupTest.php` | Cek tiket dengan kode + email; tautan e-tiket hanya untuk email pemesan, pemilik akun, atau admin. |
| `tests/Feature/LandingPageTest.php`, `RouteLandingTest.php`, `ExampleTest.php` | Smoke test beranda, SEO rute, root. |

## Pengetahuan penting

- `APP_TIMEZONE=UTC` untuk penyimpanan; `APP_DISPLAY_TIMEZONE=Asia/Jakarta` untuk tampilan.
- Jangan menjalankan `php artisan migrate`.
- Test memakai `bus_ticketing_test` dan `DatabaseTransactions`.
- Invariansi kapasitas: `bus_layouts.total_seats` = jumlah `seat_map.seats` = jumlah `trip_seats` per trip (40/24/14 untuk data demo).
- Identitas armada memakai satu helper `Vehicle::label()`, tampil di pencarian, rute, detail, booking, bayar, dan e-tiket.
- UI/UX memakai vanilla JS + satu stylesheet; merah hanya untuk danger/countdown, QR e-tiket dibuat lokal oleh `QrCode`.
- `mode` pada pencarian menyaring `buses.service_mode`; switcher kini bukan sekadar label.
- `SeatLockService`, rute booking, dan format `seats[]` tidak berubah saat denah/kapasitas diperbarui.
- `http://localhost/bus-ticketing` adalah alamat kanonik; `http://localhost/` tetap aktif.