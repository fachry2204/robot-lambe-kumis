# Arsitektur Robot Lambe Kumis

## Modul
1. Dashboard: ringkasan berita, konten, antrean, dan status publikasi.
2. News Radar: sumber berita, pencarian, deduplikasi, dan penyimpanan tautan sumber.
3. Editorial Desk: verifikasi klaim, catatan pemeriksaan, angle, headline, dan status review.
4. Content Studio: proyek carousel 5–7 slide, template Kiri/Kanan, caption, hashtag, dan preview.
5. Media Library: file asli dan hasil render disimpan di disk privat; file yang akan diambil Buffer disajikan melalui HTTPS.
6. Approval Center: status draft, review, approved, scheduled, published, rejected.
7. Publishing: integrasi Buffer, retry, webhook/polling status, dan log.
8. Analytics: metrik yang tersedia dari konektor/API.
9. Automation: jadwal pencarian dan produksi; tidak boleh melewati approval.
10. Activity Log: catatan tindakan pengguna dan robot.

## Alur
News discovery -> editorial verification -> content brief -> image generation/render -> preview -> human approval -> Buffer -> publication status -> archive.

## Penyimpanan media
- Original dan arsip: storage lokal privat.
- Public delivery: endpoint HTTPS terbatas untuk aset yang sudah disetujui.
- Jangan membuat direktori arsip dapat dieksekusi.
- Validasi MIME, ukuran, ekstensi, nama file acak, dan otorisasi.
- Simpan checksum dan metadata aset.
- Jangan menghapus aset sebelum status publikasi final dan arsip diverifikasi.

## Keamanan
- API keys hanya di environment server.
- .env tidak boleh masuk Git.
- Gunakan HTTPS, autentikasi, rate limiting, role-based access, audit log.
- Token Buffer dienkripsi saat disimpan.
- Publikasi memerlukan persetujuan eksplisit.
