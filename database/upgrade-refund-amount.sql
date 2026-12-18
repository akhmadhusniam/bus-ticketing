-- Upgrade database yang sudah ada tanpa php artisan migrate.
-- Jalankan pada bus_ticketing dan bus_ticketing_test. Aman dijalankan ulang.

ALTER TABLE bookings ADD COLUMN IF NOT EXISTS refund_amount BIGINT UNSIGNED NULL AFTER total_amount;

-- Refund lama (sebelum kolom ini ada) selalu penuh.
UPDATE bookings SET refund_amount = total_amount WHERE status = 'refunded' AND refund_amount IS NULL;
