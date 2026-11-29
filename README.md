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
