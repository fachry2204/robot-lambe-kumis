# Deployment — Plesk AlmaLinux 9

## Target
- Application URL: https://lk.usergw.web.id
- Repository: https://github.com/fachry2204/robot-lambe-kumis
- Branch: main
- Application root: root repository
- Document root: public/ di dalam application root

## Runtime
- Laravel 11
- PHP 8.3 (Laravel 11 memerlukan PHP 8.2+)
- Composer melalui Plesk Laravel Toolkit
- Vue 3 + Vite 4 melalui Laravel Vite Plugin
- Node.js 16+ untuk build frontend
- MySQL

## Deployment flow
1. Gunakan remote Git repository pada Plesk Laravel Toolkit untuk mengambil branch main.
2. Jalankan Composer install melalui Laravel Toolkit.
3. Pastikan document root mengarah ke public/, bukan root repository.
4. Buat .env pada server berdasarkan .env.example dan isi kredensial database.
5. Jalankan php artisan key:generate dan php artisan migrate --force.
6. Jalankan npm install && npm run build melalui Node.js yang tersedia di Plesk.
7. Pastikan folder storage dan bootstrap/cache dapat ditulis oleh subscription user.

Jangan commit .env, token Buffer, atau API key. Jangan expose root repository, vendor/, maupun storage/.

## Status
Repository sudah memiliki fondasi Laravel 11 dan integrasi entry Vue. Integrasi autentikasi, CRUD editorial lengkap, rendering carousel, media delivery, Buffer, OpenAI, queue worker, dan approval UI masih perlu dilanjutkan dan diuji. Deployment server belum diverifikasi setelah perubahan repository.

## Media security
- Store originals outside the public web root.
- Serve only approved publication assets through controlled HTTPS routes.
- Validate MIME type, file size, and generated filenames.
- Never execute uploaded files.
- Do not publish content to Buffer until an explicit approval record exists.
