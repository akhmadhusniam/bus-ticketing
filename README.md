# Bus Ticketing

Aplikasi pemesanan tiket bus berbasis **Laravel 12** dengan skema **SQL murni** (tanpa migration).

Semua yang dibutuhkan ada di folder ini. Tidak ada lagi folder "template" dan "aplikasi" terpisah.

## Menjalankan

Pastikan MySQL/XAMPP aktif, lalu impor skema dan data awal sekali saja:

```powershell
Get-Content database/schema.sql -Raw | mysql -u root -p
Get-Content database/upgrade-service-mode.sql -Raw | mysql -u root bus_ticketing
Get-Content database/upgrade-fleet-model.sql -Raw | mysql -u root bus_ticketing
Get-Content database/upgrade-refund-amount.sql -Raw | mysql -u root bus_ticketing
Get-Content database/seed.sql -Raw | mysql -u root -p
```

Untuk database yang sudah ada, `database/upgrade-service-mode.sql` aman dijalankan ulang untuk menambah kolom/index `buses.service_mode` tanpa `php artisan migrate`.

Buka aplikasi di:

```text
http://localhost/bus-ticketing/
```

Alamat `http://localhost/` juga masih aktif sebagai alias ke aplikasi yang sama.

Jika Apache belum mengarah ke folder ini, jalankan:

```powershell
.\setup-localhost.ps1
```

Script tersebut menambahkan VirtualHost `localhost` ke `public/` dan `Alias /bus-ticketing`, menyetel `APP_URL=http://localhost/bus-ticketing`, lalu me-restart Apache.

Alternatif tanpa VirtualHost (server bawaan Laravel):

```powershell
php artisan serve
# http://127.0.0.1:8000
```

## Konfigurasi `.env`

`.env` sudah disalin dari `.env.example`. Nilai penting:

```dotenv
APP_URL=http://localhost/bus-ticketing
APP_TIMEZONE=UTC
APP_DISPLAY_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bus_ticketing
DB_USERNAME=root
DB_PASSWORD=

APP_LOCALE=id
SESSION_DRIVER=file
CACHE_STORE=file
```

`APP_TIMEZONE=UTC` dipakai untuk penyimpanan `DATETIME`. `APP_DISPLAY_TIMEZONE` dipakai form tanggal, sedangkan validasi tanggal memakai `cities.timezone` kota asal.

**Jangan** menjalankan `php artisan migrate`. Tabel `sessions`, `cache`, dan `jobs` bawaan Laravel tidak dipakai.

## Panel admin

Buka `/admin` dengan akun ber-role `super_admin` untuk melihat laporan penjualan (per rute dan per hari, bisa diunduh CSV per booking), mengelola pemesanan, jadwal, rute (termasuk titik naik/turun), armada, denah kursi, kota & terminal, operator, serta pengguna (angkat/cabut admin di `/admin/pengguna`). Admin pertama tetap diangkat lewat database:

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root bus_ticketing -e "UPDATE users SET role='super_admin' WHERE email='email@anda.com'"
```

## Pembatalan oleh pelanggan

Pelanggan yang masuk bisa membatalkan tiket **lunas** miliknya dari **Tiket Saya** paling lambat 24 jam sebelum berangkat. Dana dikembalikan 75% (dibulatkan ke bawah), kursi dilepas, dan jumlahnya disimpan di `bookings.refund_amount`. Refund dari panel admin tetap penuh. Aturan ada di `Booking::CANCEL_CUTOFF_HOURS` dan `CUSTOMER_REFUND_PERCENT`. Pembayaran masih simulasi, jadi refund hanya dicatat. Pemesanan tamu (tanpa akun) dibatalkan lewat admin.

## Email

Setelah pembayaran berhasil, e-tiket (kode booking, rute, jam berangkat, kursi, dan tautan e-tiket) dikirim ke email pemesan. `/lupa-sandi` mengirim tautan atur ulang kata sandi (berlaku 60 menit). Gagal kirim email tidak membatalkan pembayaran; galatnya dicatat di log.

Tanpa pengaturan `MAIL_*` di `.env`, Laravel memakai mailer `log`, jadi isi email beserta tautannya muncul di `storage/logs/laravel.log`. Untuk email sungguhan, isi `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, dan `MAIL_FROM_ADDRESS`.

## Penjadwalan pelepasan kursi

`routes/console.php` mendaftarkan:

```php
Schedule::command(ReleaseExpiredBookings::class)->everyMinute();
```

Cek dengan:

```powershell
php artisan schedule:list
```

Agar jalan otomatis, daftarkan ke Task Scheduler Windows:

```text
Program: C:\xampp\php\php.exe
Arguments: artisan schedule:run
Start in: C:\xampp\htdocs\bus-ticketing
```

## Test

PHPUnit memakai database terpisah `bus_ticketing_test` agar data utama tidak tersentuh.

```powershell
& 'C:\xampp\mysql\bin\mysql.exe' -u root -e "CREATE DATABASE IF NOT EXISTS bus_ticketing_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
Get-Content database/schema.sql -Raw | & 'C:\xampp\mysql\bin\mysql.exe' -u root bus_ticketing_test
Get-Content database/upgrade-service-mode.sql -Raw | & 'C:\xampp\mysql\bin\mysql.exe' -u root bus_ticketing_test
Get-Content database/upgrade-fleet-model.sql -Raw | & 'C:\xampp\mysql\bin\mysql.exe' -u root bus_ticketing_test
Get-Content database/upgrade-refund-amount.sql -Raw | & 'C:\xampp\mysql\bin\mysql.exe' -u root bus_ticketing_test
Get-Content database/seed.sql -Raw | & 'C:\xampp\mysql\bin\mysql.exe' -u root bus_ticketing_test
php artisan test
php artisan test --filter=SeatExpiryTest
```

| Berkas | Fungsi |
|---|---|
| `tests/Feature/SeatExpiryTest.php` | Expire kursi, idempotensi, pesan ulang, webhook setelah expire, konfirmasi duplikat. |
| `tests/Feature/SeatReservationTest.php` | Validasi kursi/penumpang/stop, batal, refund, selisih jumlah pembayaran. |
| `tests/Feature/SearchValidationTest.php` | Validasi tanggal berdasarkan timezone kota asal. |
| `tests/Feature/ExampleTest.php` | Smoke test halaman utama `/`. |
| `tests/Feature/BookingFlowTest.php` | Alur booking → bayar → e-tiket, konflik kursi, penumpang dipasangkan per label kursi. |
| `tests/Feature/SearchFilterTest.php` | Filter dan sorting hasil pencarian. |
| `tests/Feature/TripDetailTest.php` | Detail trip dan halaman 404. |
| `tests/Feature/TicketLookupTest.php` | Cek tiket dengan kode + email; tautan e-tiket hanya untuk email pemesan, pemilik akun, atau admin. |
| `tests/Feature/AccountTest.php` | Daftar/masuk, Tiket Saya, isolasi booking per akun, ubah profil & kata sandi, pembatalan mandiri (batas 24 jam, refund 75%). |
| `tests/Feature/BookingEmailTest.php` | E-tiket dikirim sekali ke email pemesan setelah bayar. |
| `tests/Feature/PasswordResetTest.php` | Lupa kata sandi: kirim tautan, token salah, sandi baru dipakai masuk. |
| `tests/Feature/AdminTest.php` | Akses admin, laporan penjualan, batal/refund pemesanan, buat & batalkan jadwal, kelola rute (titik naik/turun), armada, denah kursi, kota & terminal, operator, peran pengguna. |
| `tests/Feature/LandingPageTest.php`, `RouteLandingTest.php` | Beranda dan halaman rute/SEO. |

## Peta folder

```text
app/
  Console/Commands/     ReleaseExpiredBookings
  Exceptions/           SeatUnavailableException
  Http/Controllers/     HomeController, SearchController, SearchResultsController,
                        TripDetailController, BookingController, PaymentController,
                        TicketLookupController, RouteLandingController
  Models/               14 model Eloquent + relasi
  Support/              SeatMap, Schedule, Vehicle, QrCode
  Services/Booking/     SeatLockService (inti booking)
bootstrap/              app.php, providers.php, cache/
config/                 konfigurasi Laravel
database/               schema.sql, upgrade-service-mode.sql, upgrade-fleet-model.sql, upgrade-refund-amount.sql, seed.sql
docs/                   skema-database.md
public/                 index.php, .htaccess, css/app.css
resources/              views/, css/
routes/                 web.php, console.php
storage/                logs/ dan framework/ (diabaikan git)
tests/                  Concerns/, Feature/, TestCase.php
vendor/                 dependency Composer (diabaikan git)
.env                    konfigurasi lokal (diabaikan git)
artisan                 entry point CLI
composer.json           dependensi PHP
phpunit.xml             konfigurasi test
setup-localhost.ps1     bantu setup VirtualHost Apache
```

## Catatan arsitektur

- Skema database satu sumber kebenaran: `database/schema.sql`.
- Kapasitas konsisten: `bus_layouts.total_seats` = jumlah `seat_map.seats` = jumlah `trip_seats` per trip. Switcher Bus/Shuttle menyaring `buses.service_mode`.
- Identitas armada (`manufacturer`, `vehicle_model`, `model_year`) tampil lewat satu helper `App\Support\Vehicle::label()` di semua halaman.
- Desain visual "Papan Terminal" didokumentasikan di `DESIGN.md`; warna hanya lewat token `:root` di `public/css/app.css`, gerak di `public/js/app.js`.
- UI/UX: hero + rute cepat + pencarian terakhir, kartu hasil dengan badge/timeline/sisa kursi, seat map dengan penanda jendela/lorong, sticky CTA mobile, timer bayar, dan QR e-tiket lokal.
- `SeatLockService` mengunci booking dan kursi dengan `lockForUpdate()` saat reserve/confirm/release/cancel/refund.
- `payments` memiliki `UNIQUE (provider, provider_ref)` untuk idempotensi webhook.
- Kode booking dibuat dengan retry agar tidak tabrakan.

## Alur pemesanan

1. Cari di `/cari` lalu pilih jadwal.
2. Di `/trip/{trip}`, klik **Lanjut pesan**.
3. Di `/booking/{trip}`, pilih kursi, isi penumpang, titik naik/turun, dan kontak.
4. Kursi dikunci 15 menit; lanjut ke `/pembayaran/{code}` untuk pembayaran simulasi.
5. Setelah bayar, e-tiket langsung tersedia di `/tiket/{code}?email=…`. Tanpa email yang cocok, halaman hanya terbuka untuk pemilik akun booking atau admin (selain itu 404). Halaman pembayaran `/pembayaran/{code}` memakai aturan yang sama, ditambah browser yang baru membuat booking tersebut (kode disimpan di session).

Pemesanan tetap bisa tanpa akun. Bila pelanggan masuk (`/masuk` atau `/daftar`), form kontak terisi otomatis dan pesanan tersimpan ke `bookings.user_id`, lalu tampil di **Tiket Saya** (`/akun/tiket`).

Data demo yang bisa dipakai:

- Trip bus bookable: `id=5`, Jakarta → Bandung, **H+1 15:00 WIB**, kapasitas **40 kursi**, armada `Bus Seater 40`.
- Trip shuttle bookable: `id=6`, Jakarta → Bandung, **H+1 17:00 WIB**, kapasitas **14 kursi**, armada `Shuttle 14` (pilih `mode=shuttle`).
- Booking sudah lunas: `DEMO2026` / `pemesan@example.com` (kursi `L1` pada trip 4).
- Contoh alur: `/trip/5?origin=1&destination=2&date=2026-11-30&passengers=1&mode=bus` (sesuaikan tanggal setelah import seed).

Import ulang `database/seed.sql` kapan saja untuk menggeser jadwal demo ke tanggal depan. Query memakai `ON DUPLICATE KEY UPDATE` pada tabel `trips`, sehingga booking yang sudah ada tidak dihapus.

Peta berkas ringkas ada di `PETA-FILE.md`. Pengaturan VS Code untuk menyembunyikan folder generated ada di `.vscode/settings.json`.
