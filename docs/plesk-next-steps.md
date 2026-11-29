# Deployment Plesk — Laravel Toolkit

Domain: https://lk.usergw.web.id
Repository: https://github.com/fachry2204/robot-lambe-kumis
Branch: main

## Status repository
Repository disusun sebagai satu aplikasi Laravel 11 dengan Vue 3 + Vite terintegrasi. File utama Laravel (composer.json, artisan, bootstrap/app.php, routes/, config/, public/) berada di root repository. Komponen dashboard Vue tetap berada di src/ dan dipanggil melalui resources/js/app.js.

## Deployment hanya melalui Laravel Toolkit
1. Buka Plesk → Domains → lk.usergw.web.id → Laravel.
2. Pada Laravel Toolkit, gunakan repository remote yang sudah dipilih: https://github.com/fachry2204/robot-lambe-kumis.git, branch main.
3. Jalankan ulang deploy/clone dari Laravel Toolkit setelah mengambil commit terbaru. Application root tetap folder domain yang sama; jangan membuat proyek Laravel kedua di subfolder.
4. Pilih PHP 8.3 pada domain/Laravel Toolkit. Laravel 11 membutuhkan PHP 8.2 atau lebih baru.
5. Laravel Toolkit sekarang akan menemukan composer.json di root repository dan dapat menjalankan instalasi Composer.
6. Pastikan document root domain menunjuk ke folder public di dalam application root. Jangan expose root repository.
7. Buat database MySQL dan user database di Plesk.
8. Buat .env dari .env.example pada server, lalu isi DB_DATABASE, DB_USERNAME, DB_PASSWORD, dan APP_URL. Jangan commit .env ke Git.
9. Jalankan php artisan key:generate dan php artisan migrate --force setelah kredensial database benar.
10. Build asset Vue dengan Node.js Plesk: npm install && npm run build. Package frontend memakai Vite 4 agar kompatibel dengan Node 16.20.2 yang tersedia di server.

## Catatan
- Laravel Toolkit menjadi jalur utama clone/deploy dan Composer. Tidak perlu membuat proyek Laravel kedua atau meng-clone repository ke folder lain.
- Frontend dan backend berada dalam satu aplikasi Laravel.
- Buffer publishing tetap memerlukan persetujuan manusia secara eksplisit.
- Repository sudah disiapkan untuk Laravel Toolkit, tetapi proses Composer, build, database migration, dan akses domain belum diuji pada server setelah perubahan ini.
