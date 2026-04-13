IPTV PORTABLE - QUICK START

1. Pastikan PHP aktif:
   php -v

2. Jalankan project:
   php -S localhost:8000 -t public

3. Buka browser:
   http://localhost:8000

4. Login default:
   username: admin
   password: iptv123

5. Supaya notifikasi Gmail jalan:
   - install Composer
   - jalankan: composer require phpmailer/phpmailer
   - edit app/config.php:
     MAIL_TO
     SMTP_USERNAME
     SMTP_PASSWORD (App Password Gmail)
     SMTP_FROM

Catatan:
- Database SQLite otomatis dibuat di folder data/iptv.db
- Konten yang melewati tanggal_selesai akan otomatis di-nonaktifkan saat halaman dashboard / semua konten dibuka.
- Pengiriman email expired dijalankan lewat: php app/check_expired.php
- Supaya email berjalan stabil tanpa membuat halaman web loading lama, jalankan file checker itu manual atau via Task Scheduler / cron.
