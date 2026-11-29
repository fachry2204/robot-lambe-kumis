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


## LK Media Library

The Media Library stores Lambe Kumis carousel images and other image assets on the application's own Laravel public disk. Public media URLs are direct file URLs intended for Buffer to download; upload/list/delete API operations remain protected by a dedicated token.

### API configuration

Add a strong random value to the server `.env` (do not commit it):

```dotenv
LK_MEDIA_API_TOKEN=replace-with-a-long-random-secret
```

Then clear cached configuration:

```bash
php artisan config:clear
php artisan storage:link
```

Run the additive migration:

```bash
php artisan migrate --force
```

Ensure the web server can write to `storage/app/public` and that the Laravel public storage symlink exists. The application's `APP_URL` must be `https://lk.usergw.web.id` so returned asset URLs use the correct host. For multiple image uploads, PHP's `upload_max_filesize` should be at least `16M` and `post_max_size` should be sized for the total batch (for example, `100M`).

### Protected endpoints

All endpoints below require header `X-LK-Media-Token: <LK_MEDIA_API_TOKEN>`.

- `GET /api/v1/media?collection=lambe-kumis&per_page=30` — list stored media.
- `POST /api/v1/media` — multipart upload with `file` (JPG/JPEG/PNG/WEBP, max 15 MB), optional `collection`, `alt_text`, and `metadata`.
- `GET /api/v1/media/{publicId}` — get one media record.
- `DELETE /api/v1/media/{publicId}` — delete a media record and its file.

Upload responses include a `url` field such as `https://lk.usergw.web.id/storage/lambe-kumis/2026/11/collection/<uuid>.jpg`. This URL is public and can be passed to Buffer as an image asset URL. Never pass the API token to Buffer or expose it in public page source.

### Publishing workflow

1. Upload every approved carousel slide to Media Library in slide order.
2. Copy each returned public `url`.
3. Create the Instagram carousel in Buffer using those URLs in the same order and the approved caption.
4. Publishing still requires explicit human approval; uploads alone never publish content.
