# Robot Lambe Kumis

Aplikasi editorial dan produksi konten Lambe Kumis, dibangun sebagai **satu aplikasi Laravel 11** dengan Vue 3 + Vite di dalamnya.

## Stack
- Laravel 11 (PHP 8.2+)
- Vue 3 + Vite terintegrasi melalui Laravel Vite Plugin
- MySQL
- Laravel Queue (default database; Redis dapat diaktifkan kemudian)
- Buffer API dan OpenAI API melalui environment variables

## Struktur
- `app/`, `bootstrap/`, `config/`, `routes/`: aplikasi Laravel utama.
- `resources/views/app.blade.php`: entry halaman Laravel.
- `resources/js/app.js`: entry Vue 3.
- `src/`: komponen dashboard Vue dan stylesheet.
- `database/migrations/`: skema database.

## Deploy melalui Plesk Laravel Toolkit
1. Repository Git remote: `https://github.com/fachry2204/robot-lambe-kumis.git`, branch `main`.
2. Application root adalah folder repository.
3. Document root domain harus menunjuk ke folder `public`.
4. Pilih PHP 8.3.
5. Jalankan Composer install melalui Laravel Toolkit.
6. Buat environment dari `.env.example`, lalu isi kredensial MySQL di Plesk.
7. Jalankan `php artisan key:generate` dan `php artisan migrate --force`.
8. Build frontend: `npm install && npm run build` (Node 16+ didukung oleh Vite 4).

Jangan arahkan document root ke root repository. Web server hanya boleh mengekspos folder `public`.

## Dashboard API
- Endpoint health: `/api/health`.
- Ringkasan dashboard: `/api/v1/dashboard`.
- Kartu ringkasan dashboard mengambil jumlah artikel, proyek carousel, approval pending, dan publikasi dari database melalui API Laravel. Jika API belum tersedia, UI menampilkan status koneksi dan tidak mengarang angka.

## Pengujian
- Feature test dasar tersedia di `tests/Feature/HealthCheckTest.php`.
- Jalankan `php artisan test` setelah Composer install selesai.

## Keamanan
- Jangan commit file `.env` atau token API.
- Publikasi konten wajib melalui persetujuan manusia secara eksplisit.
- Endpoint health tersedia di `/api/health`.
- Dashboard API tersedia di `/api/v1/dashboard`.
