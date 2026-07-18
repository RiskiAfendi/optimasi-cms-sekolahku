# Laporan Implementasi Penyempurnaan F-10 — Production Grade

Tanggal implementasi dan verifikasi: **16 Juli 2026**

## 1. Status akhir

F-10 telah diselesaikan. Gambar yang ditanam melalui TinyMCE sekarang mengikuti kontrak yang sama dengan gambar lain:

1. WebP diprioritaskan hanya bila file WebP benar-benar tersedia;
2. JPG, JPEG, PNG, GIF, dan WebP tetap dapat diunggah dan ditampilkan;
3. format asli tidak dihapus dan tetap menjadi fallback;
4. HTML lama tidak dimutasi di database;
5. atribut Lighthouse dan atribut buatan admin tidak dihapus;
6. implementasi berlaku konsisten pada `blue_sky`, `green_land`, dan `sky_light`;
7. file atau folder bernama `old` tidak dibaca ataupun diubah dalam implementasi ini.

## 2. Arsitektur yang diterapkan

### 2.1 Pipeline upload TinyMCE

`application/libraries/Image_asset.php:143-196` menambahkan `create_webp_sibling()`.

- File sumber divalidasi melalui decoder gambar yang sama dengan pipeline utama.
- Sumber asli tidak ditulis ulang. Pengujian hash memastikan byte fallback tetap identik.
- WebP ditulis ke staging file lalu diaktifkan dengan commit atomik dan mekanisme backup yang sudah ada.
- Upload WebP langsung cukup divalidasi dan tidak menghasilkan file duplikat.
- GIF statis mendapat WebP sibling.
- `application/libraries/Image_asset.php:421-474` mendeteksi jumlah frame GIF. GIF animasi tetap disajikan sebagai GIF karena GD hanya dapat menghasilkan WebP dari frame pertama; ini mencegah animasi berubah menjadi gambar diam.

### 2.2 Transformer HTML saat render

`application/helpers/image_helper.php:89-311` menambahkan transformer `content_image_markup()` berbasis `DOMDocument`, bukan regex untuk struktur HTML.

Transformer menjalankan kebijakan berikut:

- hanya path lokal di bawah `media_library/` yang boleh dipetakan ke filesystem;
- host eksternal, `data:`, `blob:`, dan skema non-HTTP tidak pernah diperlakukan sebagai file lokal;
- pasangan WebP diperiksa dengan `FCPATH` dan `is_file()` sebelum `<source type="image/webp">` dibuat;
- `<img src="format-asli">` tetap berada di dalam `<picture>` sebagai fallback;
- bila original hilang tetapi WebP terverifikasi masih ada, `src` diperbaiki ke WebP agar tidak menjadi gambar rusak;
- gambar WebP langsung tidak dibungkus `<picture>` duplikat;
- `<picture>` yang sudah ada dikenali dan tidak dibungkus ulang;
- transformasi bersifat idempoten: hasil yang diproses kembali tidak menambah wrapper/source kedua;
- HTML disempurnakan saat response dibuat, tetapi isi `post_content` di database tidak diubah.

### 2.3 `srcset` responsif

`application/helpers/image_helper.php:154-175` memproses `srcset` secara konservatif.

- Jika seluruh kandidat memiliki WebP terverifikasi, `<source>` memperoleh kandidat WebP dengan descriptor `w`/`x` yang sama.
- Atribut `sizes` diteruskan ke `<source>`.
- Jika kandidat bercampur dengan URL eksternal, file hilang, atau descriptor tidak valid, transformer tidak membuat source WebP parsial. `img srcset` asli tetap bekerja tanpa kehilangan perilaku responsif.

### 2.4 Perlindungan Lighthouse dan tampilan

`application/helpers/image_helper.php:178-311` menjaga stabilitas visual dan aksesibilitas:

- `loading="lazy"` hanya ditambah bila atribut belum ada;
- `decoding="async"` hanya ditambah bila atribut belum ada;
- `alt` buatan admin dipertahankan; nilai hilang/kosong mendapat fallback kontekstual;
- `width` dan `height` yang sudah ada tidak ditimpa;
- dimensi yang hilang dilengkapi dari rasio file lokal terverifikasi;
- `class`, `style`, `data-*`, `aria-*`, `fetchpriority`, `srcset`, dan `sizes` tetap dipertahankan;
- wrapper `content-image-picture` diberi ukuran berdasarkan lebar gambar agar aturan CSS `picture img { width:100% }` tidak memperbesar gambar editor dan mengubah tata letak;
- bila ekstensi DOM tidak tersedia, fallback aman hanya menambah atribut performa/alt dan tidak mengiklankan WebP yang tidak dapat diverifikasi secara struktural.

## 3. Perubahan per file

### Core

- `application/libraries/Image_asset.php:143-196` — generator WebP sibling atomik tanpa menulis ulang fallback.
- `application/libraries/Image_asset.php:421-474` — parser frame GIF untuk mempertahankan GIF animasi.
- `application/helpers/image_helper.php:89-311` — transformer konten, resolver URL lokal, dimensi, idempotensi picture, srcset WebP, dan fallback DOM.

### Endpoint editor

- `application/controllers/blog/Posts.php:284-310` — upload isi Tulisan menerima JPG/JPEG/PNG/GIF/WebP, membuat sibling, dan menghapus hasil parsial bila gagal.
- `application/controllers/blog/Pages.php:168-194` — kebijakan yang sama untuk Halaman.
- `application/controllers/blog/Opening_speech.php:92-118` — kebijakan yang sama untuk Sambutan Kepala Sekolah.
- `views/blog/pages_create.php:44` — editor Halaman menggunakan endpoint `blog/pages/images_upload_handler`, bukan bergantung pada controller Tulisan.

### Tiga theme aktif

- `views/themes/blue_sky/single-post.php:60-65`
- `views/themes/green_land/single-post.php:60-65`
- `views/themes/sky_light/single-post.php:63-68`

Ketiganya memanggil `content_image_markup()` untuk isi post/page dan memberikan fallback alt berdasarkan judul.

- `views/themes/blue_sky/opening-speech.php:5-11`
- `views/themes/green_land/opening-speech.php:5-11`
- `views/themes/sky_light/opening-speech.php:5-11`

Ketiganya memanggil transformer yang sama dengan fallback alt `Sambutan Kepala Sekolah`. Manipulasi `str_replace()`/`preg_replace()` lama di enam template tersebut telah dihapus.

### Pengujian

- `tests/WebpCriticalTest.php:60-78` — original tidak berubah, WebP sibling, WebP langsung, GIF statis, dan GIF animasi.
- `tests/WebpCriticalTest.php:142-189` — picture terverifikasi, fallback asli, atribut Lighthouse/ARIA, dimensi, ukuran visual, idempotensi, srcset, external URL, direct WebP, file hilang, WebP-only recovery, dan instalasi subdirektori.
- `tests/WebpCriticalTest.php:269-280` — fixture GIF animasi dua frame.

## 4. Matriks perilaku akhir

| Kondisi | Output browser |
|---|---|
| Original JPG/JPEG/PNG/GIF statis + WebP sibling | `<picture><source type="image/webp">...<img src="original"></picture>` |
| Original ada, WebP tidak ada | `<img src="original">` tanpa source palsu |
| Upload WebP langsung | `<img src="file.webp">` |
| Original hilang, WebP ada | `img src` diperbaiki ke WebP |
| Original dan WebP hilang | URL konten dibiarkan, tanpa membuat source palsu |
| GIF animasi | GIF asli dipertahankan agar seluruh frame tetap tampil |
| URL eksternal/data/blob | Tidak dipetakan ke filesystem dan tidak dibungkus WebP lokal |
| Existing `<picture>` | Tidak dibungkus atau diduplikasi |
| `srcset` lokal lengkap | Source WebP ekuivalen dengan descriptor dan sizes yang sama |
| `srcset` campuran/tidak lengkap | Srcset asli dipertahankan tanpa source WebP parsial |

## 5. Bukti verifikasi

### Otomatis

- `php tests/WebpCriticalTest.php` → **PASS: 106 assertions**.
- PHP lint pada controller, helper, `Image_asset`, tiga theme aktif, dan tests → **PASS: 170 file aktif**.
- Enam template theme aktif menggunakan `content_image_markup()`.
- Tiga endpoint TinyMCE menggunakan `create_webp_sibling()`.
- Regex manipulasi gambar konten lama pada theme aktif → **0 temuan**.
- Seluruh endpoint editor mencantumkan `jpg|png|jpeg|gif|webp`.

### Runtime browser

- Halaman utama localhost berhasil dimuat dengan status DOM `complete`.
- Sepuluh halaman artikel berhasil dinavigasi tanpa error halaman.
- Halaman `read/10/stuktur-sekolah` yang memiliki gambar isi lama tetap mempertahankan URL fallback, `alt`, `loading="lazy"`, `decoding="async"`, serta dimensi `669 × 335`.
- Logo tetap memiliki rasio benar: ukuran alami `97 × 120`, ukuran render `70 × 86,59`; tidak gepeng.

## 6. Batas aman yang disengaja

- Request halaman tidak melakukan konversi massal aset lama. Aset lama tanpa WebP tetap tampil memakai format asli; re-upload atau backfill terkontrol dapat menambahkan sibling kemudian.
- HTML database tidak dimigrasi otomatis, sehingga rollback theme tidak bergantung pada perubahan data.
- Gambar eksternal tetap menjadi tanggung jawab host asal dan tidak dipalsukan sebagai aset lokal.
- GIF animasi sengaja tidak diprioritaskan ke WebP statis karena mempertahankan animasi lebih benar daripada sekadar mengganti ekstensi modern.

## 7. Kesimpulan

F-10 sekarang berstatus **selesai**. Kebijakan WebP-first/fallback berlaku pada upload baru dan render konten lama tanpa menghapus optimasi Lighthouse, tanpa memaksa file yang tidak ada, tanpa mutasi database, dan tanpa mengubah file `old`.
