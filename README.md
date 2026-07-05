# Optimasi CMS Sekolahku

<p>
  <img alt="CodeIgniter 3" src="https://img.shields.io/badge/CodeIgniter-3-EF4223?style=for-the-badge&logo=codeigniter&logoColor=white">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Google Lighthouse" src="https://img.shields.io/badge/Lighthouse-Audit-F44B21?style=for-the-badge&logo=lighthouse&logoColor=white">
  <img alt="License MIT" src="https://img.shields.io/badge/License-MIT-111827?style=for-the-badge">
</p>

Blueprint optimasi performa, aksesibilitas, SEO, dan privasi data untuk website sekolah berbasis **CMS Sekolahku**. Studi kasus ini berasal dari website SMAN 4 Bengkalis dan disusun agar dapat direplikasi oleh sekolah lain yang memakai template CMS serupa.

**English summary:** This repository documents a focused optimization blueprint for Sekolahku CMS websites, covering Lighthouse-based performance improvements, accessibility fixes, safer public directories, and reusable theme-level changes.

## Hasil Utama

| Mode Mobile | Sebelum | Sesudah | Dampak |
|---|---:|---:|---|
| Performance | 78,7 | 98,1 | Halaman utama dan media jauh lebih cepat |
| Accessibility | 78,6 | 98,3 | Label, kontras, dan navigasi keyboard diperbaiki |
| SEO | 85,5 | 100 | Metadata dan struktur halaman lebih konsisten |

<p>
  <a href="https://riskiafendi.github.io/optimasi-cms-sekolahku/"><strong>Lihat dashboard grafik interaktif</strong></a>
</p>

## Bukti Audit Lighthouse

Klik gambar untuk membuka file asli di browser. Untuk hasil paling tajam, gunakan screenshot Lighthouse asli dengan lebar minimal 1200 px.

<table>
  <tr>
    <th width="50%">Pre-Test Desktop</th>
    <th width="50%">Pre-Test Mobile</th>
  </tr>
  <tr>
    <td><a href="https://raw.githubusercontent.com/RiskiAfendi/optimasi-cms-sekolahku/main/docs/assets/lighthouse/pretest-home-desktop.png"><img width="100%" src="docs/assets/lighthouse/pretest-home-desktop.png" alt="Hasil Audit Pre-Test Halaman Utama Desktop"></a></td>
    <td><a href="https://raw.githubusercontent.com/RiskiAfendi/optimasi-cms-sekolahku/main/docs/assets/lighthouse/pretest-home-mobile.png"><img width="100%" src="docs/assets/lighthouse/pretest-home-mobile.png" alt="Hasil Audit Pre-Test Halaman Utama Mobile"></a></td>
  </tr>
  <tr>
    <th width="50%">Post-Test Desktop</th>
    <th width="50%">Post-Test Mobile</th>
  </tr>
  <tr>
    <td><a href="https://raw.githubusercontent.com/RiskiAfendi/optimasi-cms-sekolahku/main/docs/assets/lighthouse/posttest-home-desktop.png"><img width="100%" src="docs/assets/lighthouse/posttest-home-desktop.png" alt="Hasil Audit Post-Test Halaman Utama Desktop"></a></td>
    <td><a href="https://raw.githubusercontent.com/RiskiAfendi/optimasi-cms-sekolahku/main/docs/assets/lighthouse/posttest-home-mobile.png"><img width="100%" src="docs/assets/lighthouse/posttest-home-mobile.png" alt="Hasil Audit Post-Test Halaman Utama Mobile"></a></td>
  </tr>
</table>

## Ruang Lingkup Blueprint

Repository ini bukan full dump website sekolah. Isi repo difokuskan pada file yang menunjukkan perubahan optimasi agar aman, ringan, dan mudah dipelajari.

| Area | Folder/File | Peran |
|---|---|---|
| Tema frontend | `views/themes/sky_light/`, `views/themes/blue_sky/`, `views/themes/green_land/` | WebP, lazy loading, aksesibilitas, tabel responsif, peta responsif, lightbox, dan perbaikan regresi visual |
| Video facade | `assets/js/youtube-facade.js` | Menunda iframe YouTube sampai pengguna menekan thumbnail |
| Privasi siswa | `application/controllers/public/Student_directory.php` | Menghentikan pengiriman NIS ke response JSON publik |
| Helper query | `application/helpers/blog_helper.php` | Contoh cache query untuk menu dan slider |
| Konfigurasi contoh | `application/config/config-optimization-example.php` | Cuplikan konfigurasi aman untuk base URL dan kompresi output |
| Catatan audit | `docs/REVISI-AUDIT-LIGHTHOUSE.md` | Dokumentasi revisi 32 item audit dan regresi pasca-revisi |

## Teknik Optimasi Yang Diterapkan

- **Optimasi gambar:** menggunakan `<picture>`, fallback WebP, `loading="lazy"`, `decoding="async"`, ukuran eksplisit, dan prioritas gambar utama.
- **Critical rendering path:** gambar slider pertama diberi `fetchpriority="high"`, sedangkan slide lanjutan diload secara lazy.
- **YouTube facade:** iframe YouTube tidak dimuat di awal, diganti thumbnail ringan sampai pengguna berinteraksi.
- **Aksesibilitas:** penambahan `aria-label`, skip link, perbaikan kontras, semantic table `scope`, dan label tombol ikon.
- **Responsivitas:** tabel konten dibuat scrollable di mobile, peta menggunakan rasio 16:9, dan gambar besar dibuat tetap proporsional.
- **Privasi data:** NIK/NIS tidak ditampilkan pada direktori publik; NIS siswa juga tidak lagi dikirim oleh endpoint AJAX.
- **Stabilitas visual:** width/height dan aspect ratio dipakai untuk mengurangi Cumulative Layout Shift.

## Cara Menerapkan Pada CMS Sekolahku

1. Backup website dan database produksi terlebih dahulu.
2. Kerjakan perubahan di localhost atau staging, bukan langsung di server sekolah aktif.
3. Bandingkan struktur tema yang dipakai dengan folder `views/themes/*` pada repo ini.
4. Terapkan perubahan secara bertahap: gambar dan slider, modul daftar konten, video facade, aksesibilitas, lalu privasi direktori.
5. Konversi aset gambar yang dibutuhkan ke WebP dan simpan berdampingan dengan file asli.
6. Jalankan audit Lighthouse pre-test dan post-test pada halaman yang sama.
7. Lakukan pengecekan manual di mobile untuk tabel, peta, footer, tombol ikon, dan direktori.

## Keamanan Dan Privasi

Repo ini sengaja tidak menyertakan:

- dump database (`*.sql`);
- `application/logs/` dan `application/cache/`;
- folder `media_library/` milik sekolah;
- file backup yang mengandung kata `old`;
- dokumen skripsi penuh yang berisi gambar base64 panjang.

Jika ingin memakai blueprint ini untuk sekolah lain, pastikan data pribadi siswa, guru, alumni, konfigurasi server, dan kredensial database tidak ikut dipublikasikan.

## Lisensi

Kode dan dokumentasi blueprint ini dirilis dengan lisensi [MIT](LICENSE). Silakan dipakai dan disesuaikan dengan tetap mencantumkan atribusi.
