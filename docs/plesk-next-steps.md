# Persiapan deployment Plesk

Domain target: https://lk.usergw.web.id

## Status yang sudah disiapkan di repository
- Dashboard Vue/Vite berada di root repository.
- Konfigurasi contoh environment tersedia di `.env.example`.
- Blueprint route API, controller dashboard, dan migration editorial tersedia di folder `backend/`.

## Penting: backend Laravel belum menjadi instalasi Laravel lengkap
Folder `backend/` saat ini berisi file aplikasi yang akan disalin ke instalasi Laravel 11. Jangan arahkan document root domain ke folder repository atau folder backend; untuk Laravel, document root wajib ke folder `public/` milik instalasi Laravel.

## Langkah instalasi pada server
1. Di Plesk, pastikan subdomain `lk.usergw.web.id` memakai PHP 8.2 atau versi yang didukung Laravel 11, ekstensi PHP umum Laravel, dan SSL aktif.
2. Buat database MySQL serta user khusus aplikasi dengan hak akses hanya pada database tersebut.
3. SSH ke server dan jalankan Composer untuk membuat proyek Laravel 11 di direktori aplikasi, misalnya:

```bash
composer create-project laravel/laravel:^11.0 robot-lambe-kumis-backend
cd robot-lambe-kumis-backend
php artisan install:api
```

4. Salin isi folder repository `backend/` ke instalasi Laravel sesuai struktur foldernya. File `routes/api.php` hasil scaffold dapat diganti dengan versi repository.
5. Atur `.env` pada server: `APP_URL=https://lk.usergw.web.id`, koneksi MySQL, session, cache, dan queue. Buat `APP_KEY` dengan `php artisan key:generate`.
6. Jalankan migration setelah memeriksa konfigurasi database:

```bash
php artisan migrate --force
```

7. Atur document root subdomain ke direktori `public/` Laravel. Jangan expose file `.env`, `vendor/`, `storage/`, atau source repository.
8. Build frontend Vue dari root repository dengan `npm ci && npm run build`. Atur hasil `dist/` sesuai strategi frontend/API yang dipilih.

## Keamanan sebelum produksi
- Jangan commit file `.env` atau token API.
- Jangan mengaktifkan publikasi Buffer sebelum approval flow diuji.
- Simpan token Buffer dan OpenAI hanya di environment server atau secret manager.
- Aktifkan backup database dan media sebelum menerima konten produksi.

## Batas implementasi saat ini
Dokumen ini adalah panduan persiapan, bukan bukti bahwa aplikasi sudah dipasang atau diuji di server. Integrasi autentikasi, Buffer, OpenAI, media delivery, queue worker, dan frontend-to-API masih perlu diselesaikan.


## Deployment method: pull langsung dari Plesk

Deployment dilakukan dari Plesk ke GitHub (pull), bukan GitHub Actions yang mengirim file ke server.

1. Di Plesk, buka **Websites & Domains → lk.usergw.web.id → Git**.
2. Tambahkan repository remote: `https://github.com/fachry2204/robot-lambe-kumis.git` (repository saat ini public).
3. Pilih branch `main`.
4. Tentukan direktori repository di dalam subscription. Jangan jadikan root repository sebagai document root.
5. Gunakan tombol **Pull Updates** saat ingin mengambil commit terbaru.
6. Setelah pull, jalankan build frontend dari direktori repository melalui terminal Plesk:

```bash
npm install
npm run build
```

7. Arahkan document root subdomain ke folder hasil build `dist` jika hanya menjalankan dashboard prototype Vue.

Catatan: backend Laravel belum berupa instalasi Laravel lengkap. Jangan menjalankan `php artisan` dari folder repository ini sampai instalasi Laravel 11 dibuat secara terpisah dan file backend dipasang ke dalamnya. Untuk produksi Laravel, document root harus menunjuk ke folder `public/` milik instalasi Laravel, bukan ke `dist` atau root repository.
