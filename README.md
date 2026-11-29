# Robot Lambe Kumis

Platform internal untuk mengelola alur produksi konten Lambe Kumis: pemantauan berita, editorial, desain carousel, pustaka media, persetujuan, dan publikasi Instagram.

## Rencana teknologi

- Backend: Laravel 11
- Frontend: Vue 3 + Vite
- Database: MySQL
- Queue/cache: Redis + Laravel Queue
- Pengolahan gambar: Python Pillow
- Media: penyimpanan lokal server dengan HTTPS
- Publishing: Buffer API

## Prinsip

- Semua konten harus melewati pemeriksaan editorial.
- Publikasi hanya dilakukan setelah persetujuan eksplisit.
- Kredensial API disimpan di environment server, tidak di repository.
- Media disimpan di server sendiri dan URL publik harus dapat diakses Buffer.

## Status

Repository awal dibuat. Tahap berikutnya adalah implementasi fondasi aplikasi dan dashboard.


## Struktur implementasi

- `src/`: dashboard Vue 3 + Vite (prototype UI).
- `backend/`: file awal untuk dipasang ke instalasi Laravel 11 yang dibuat dengan Composer.
- `docs/plesk-next-steps.md`: urutan persiapan deployment pada Plesk.
- `docs/architecture.md`: batas modul dan alur editorial.

## Status implementasi terkini

Fondasi repository dan dashboard prototype sudah tersedia. Blueprint awal API dashboard, migration editorial, dan panduan Plesk sudah ditambahkan. Backend belum menjadi instalasi Laravel lengkap dan belum terhubung ke database atau server. Fitur autentikasi, CRUD editorial, rendering carousel, media delivery, Buffer, OpenAI, queue, serta approval UI masih dalam tahap implementasi.

Jalankan dashboard prototype secara lokal:

```bash
npm install
npm run dev
```

Lihat `docs/plesk-next-steps.md` sebelum menyiapkan backend di server.
