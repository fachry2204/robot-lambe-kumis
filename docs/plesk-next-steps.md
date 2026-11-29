# Deployment Plesk — Laravel Toolkit

Domain: https://lk.usergw.web.id
Repository: https://github.com/fachry2204/robot-lambe-kumis
Branch: main

## Status repository
Repository sudah disusun sebagai satu aplikasi Laravel 11 dengan Vue 3 + Vite terintegrasi. File utama Laravel (composer.json, artisan, bootstrap/app.php, routes/, config/, public/) berada di root repository. Komponen dashboard Vue tetap berada di src/ dan dipanggil melalui resources/js/app.js.

## Langkah di Plesk
1. Buka Websites & Domains → lk.usergw.web.id → Git.
2. Repository remote: https://github.com/fachry2204/robot-lambe-kumis.git, branch main.
3. Gunakan Pull Updates untuk mengambil struktur Laravel terbaru.
4. Buka Laravel Toolkit dan pilih aplikasi pada direktori repository (application root).
5. Atur PHP ke 8.3. Laravel 11 membutuhkan PHP 8.2 atau lebih baru.
6. Jalankan instalasi Composer melalui Laravel Toolkit. File composer.json sekarang tersedia di root repository.
7. Pastikan document root domain menunjuk ke folder public di dalam application root. Jangan expose root repository.
8. Buat database MySQL dan user database di Plesk.
9. Salin .env.example menjadi .env pada server, lalu isi DB_DATABASE, DB_USERNAME, DB_PASSWORD, dan APP_URL. Jangan unggah .env ke Git.
10. Jalankan php artisan key:generate, kemudian php artisan migrate --force setelah kredensial database benar.
11. Build asset Vue menggunakan Node.js Plesk: npm install && npm run build. Package frontend menggunakan Vite 4 agar kompatibel dengan Node 16.20.2 yang tersedia di server.

## Catatan
- Composer dijalankan melalui Laravel Toolkit; tidak perlu membuat proyek Laravel kedua.
- Tidak perlu memakai Laravel Toolkit untuk meng-clone ulang ke folder berbeda. Gunakan Git extension Plesk untuk Pull Updates, lalu Laravel Toolkit untuk Composer dan pengelolaan Laravel.
- Frontend dan backend berada dalam satu aplikasi Laravel.
- Buffer publishing harus tetap memerlukan persetujuan manusia secara eksplisit.
- Dokumen ini menjelaskan konfigurasi yang disiapkan di repository, bukan klaim bahwa deployment server sudah selesai atau diuji.
