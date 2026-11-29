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


### Buffer carousel drafts

The Media Library can send a selected set of 2–10 stored images to the connected Instagram channel as a **Buffer draft**. Images are attached in the order selected in the UI. The endpoint never queues, schedules, or publishes content: it always sends `saveToDraft: true`, so a person must review and schedule the draft in Buffer.

Configure these server-only values in `.env`:

```dotenv
BUFFER_ACCESS_TOKEN=your_buffer_api_key
BUFFER_CHANNEL_ID=your_instagram_channel_id
```

Create the API key in Buffer under Settings → API. The API key must have permission to create posts. The channel ID is the connected Instagram channel ID in the Buffer organization. Never put either value in frontend code or commit them to Git. After changing `.env`, clear Laravel's config cache.

In Media Library, select 2–10 images in the intended slide order, enter the approved caption, and choose **Kirim sebagai Draft Buffer**. The server resolves the selected public IDs to stored media URLs and calls Buffer's GraphQL API server-side. The LK Media token protects this action; the Buffer API key is never sent to the browser.

If Buffer returns an error, the UI displays the response message. A successful response includes the Buffer post ID. Verify the draft in Buffer before scheduling it.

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

### Batch carousel upload

For production tools that already hold the approved slide files, use the protected batch endpoint to upload up to 10 slides in one multipart request:

- `POST /api/v1/media/batch`
- Header: `X-LK-Media-Token: <LK_MEDIA_API_TOKEN>`
- Multipart fields: repeated `files[]` (JPG/JPEG/PNG/WEBP, max 15 MB each), optional `collection`, and optional indexed `alt_texts[0]`, `alt_texts[1]`, etc.
- The response returns `data[]` in upload order, including each media `id` and public `url`, plus `meta.uploaded_count`.

The batch operation validates every image and writes the media records in a database transaction. If any image fails, uploaded files from that batch are deleted and the request fails; no partial success is reported. Ensure PHP `post_max_size` and web-server request limits allow the combined payload (e.g. 100 MB). The endpoint does not create a Buffer post or publish anything.

This endpoint is the server-side upload primitive for a future authenticated assistant/MCP connector. Merely setting `LK_MEDIA_API_TOKEN` in this application's `.env` does not grant ChatGPT access; the connector must be separately deployed and configured with a server-side secret. Never expose the token in browser JavaScript, prompts, Git, or chat.
