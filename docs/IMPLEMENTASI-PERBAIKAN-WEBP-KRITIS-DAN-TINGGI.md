# Implementasi Perbaikan WebP Kritis dan Tinggi

Tanggal implementasi: 16 Juli 2026
Ruang lingkup: pipeline upload gambar, resolver WebP/fallback, tiga tema aktif, API AJAX, metadata gambar, dan jalur tulisan non-admin.

## 1. Dasar dan batas perubahan

Implementasi dilakukan setelah membaca bagian optimasi gambar dan hasil post-test Lighthouse pada `docs/SKRIPSI.md`, khususnya penjelasan konversi CLI `cwebp`, markup `<picture>`, lazy loading, dimensi gambar, `fetchpriority`, serta tabel hasil Lighthouse. Sasaran perubahan ini bukan mengganti optimasi skripsi, tetapi menutup celah ketika pasangan WebP tidak tersedia dan ketika admin mengunggah WebP secara langsung.

File yang nama/path-nya mengandung `old` dikecualikan dari pembacaan lanjutan, pencarian, pengujian lint, dan perubahan. Tidak ada file lama tersebut yang diubah.

Format yang didukung end-to-end ditetapkan secara eksplisit: **JPG, JPEG, PNG, GIF, dan WebP**. Istilah “semua format” dalam konteks implementasi ini mengacu pada lima format tersebut.

## 2. Kontrak perilaku akhir

| Kondisi aset | Hasil render |
|---|---|
| File yang diunggah adalah WebP | WebP dipakai langsung sebagai `<img src>`; tidak membuat `<source>` duplikat |
| File asli JPG/JPEG/PNG/GIF dan pasangan WebP ada | `<source type="image/webp">` memakai WebP, `<img>` tetap memakai format asli sebagai fallback |
| File asli ada, pasangan WebP tidak ada | Hanya `<img>` format asli; tidak ada URL WebP rekaan |
| File asli hilang, WebP ada | WebP yang terverifikasi dipakai langsung |
| Keduanya hilang, placeholder tersedia | Placeholder yang juga terverifikasi dipakai |
| Keduanya hilang tanpa placeholder | Tidak mencetak `<img src="">` |

Untuk upload baru, file non-WebP menghasilkan fallback dalam format upload dan pasangan `.webp` kualitas 80. Upload WebP menghasilkan varian WebP tanpa duplikasi nama. Database baru diperbarui setelah seluruh varian wajib berhasil dibuat.

## 3. Perbaikan temuan kritis

### F-01 — Upload WebP dan MIME

- `application/config/mimes.php:89` menambahkan MIME `image/webp`.
- `application/config/autoload.php:92` memuat helper gambar secara global.
- Seluruh endpoint upload gambar aktif kini memasukkan `webp` pada `allowed_types`: tulisan admin dan non-admin, slider, album/galeri, banner, logo/favicon/profil sekolah, pegawai, siswa, alumni, registran, formulir publik, dan upload editor.

### F-02 — `<source>` hanya untuk file yang benar-benar ada

- `application/helpers/image_helper.php:7-44` menyediakan `image_source_set()` yang memeriksa file memakai `FCPATH`, `pathinfo()`, dan `is_file()`.
- `application/helpers/image_helper.php:51-61` menyediakan `responsive_image_tag()`. `<source>` hanya dicetak jika pasangan WebP yang berbeda benar-benar ada.
- Path traversal, URL berskema, NUL byte, dan nama atribut HTML tidak valid ditolak/disaring.
- Semua gambar lokal dinamis pada tiga tema dialihkan ke helper yang sama. AJAX menerima URL asli dan URL WebP nullable dari server, sehingga JavaScript tidak lagi menebak nama file dengan regex.

### F-03 — Generator dan lifecycle WebP

- `application/libraries/Image_asset.php:10-158` menambahkan pemroses terpusat untuk varian asli dan WebP.
- `application/libraries/Image_asset.php:136-153` menghapus file utama beserta pasangan WebP-nya saat aset diganti atau rollback dilakukan.
- Penggantian aset menggunakan urutan aman: upload → validasi/decode → buat semua varian → update database → hapus aset lama.
- Jika resize, penulisan, atau database gagal, hasil baru dibersihkan dan referensi/file lama tetap dipertahankan.

### F-04 — Resize WebP dan error handling

- `application/libraries/Image_asset.php:162-221` mendeteksi MIME dari isi file dan mendecode JPEG, PNG, GIF, serta WebP melalui GD.
- `application/libraries/Image_asset.php:223-270` menangani resize proporsional maupun ukuran pasti, termasuk transparansi.
- `application/libraries/Image_asset.php:272-306` menulis JPG/JPEG, PNG, GIF, dan WebP serta memverifikasi file staging tidak kosong.
- `application/libraries/Image_asset.php:308-357` melakukan commit dengan backup dan rollback. Tidak ada lagi penghapusan file sumber bila pembuatan salah satu varian gagal.
- Library bawaan `system/libraries/Image_lib.php` tidak diubah, sehingga update framework tidak menimpa perbaikan ini.

## 4. Perbaikan temuan tinggi

### F-05 — Metadata dan favicon

- `application/helpers/image_helper.php:27-40` menghasilkan `preferred_url` dan `preferred_mime`: WebP diprioritaskan hanya jika ada; selain itu memakai file asli.
- `views/themes/blue_sky/index.php:42-58`, `green_land/index.php:42-58`, dan `sky_light/index.php:42-58` memakai hasil tersebut untuk itemprop image, `og:image`, dan favicon.
- MIME favicon tidak lagi selalu diklaim `image/webp`; nilainya mengikuti MIME file terverifikasi.

### F-06 dan F-07 — GIF serta konsistensi tema/AJAX

- Pasangan WebP kini dibuat juga untuk GIF statis dan dipilih dengan `pathinfo()`, bukan regex JPG/PNG.
- Halaman awal dan “muat lagi” menggunakan kontrak URL yang sama. Field AJAX utama adalah `post_image_url`, `post_image_webp_url`, `album_cover_url`, `album_cover_webp_url`, `photo`, dan `photo_webp`.
- Tiga tema (`blue_sky`, `green_land`, `sky_light`) memakai pola identik untuk header, slider, beranda, daftar tulisan, album, halaman detail, sidebar, pegawai, siswa, dan alumni.

### F-08 — Root aplikasi

- Pemeriksaan `$_SERVER['DOCUMENT_ROOT']` pada direktori pegawai/siswa/alumni diganti resolver berbasis `FCPATH`. Ini aman saat aplikasi dipasang pada subfolder.

### F-09 — Tulisan pegawai/siswa

- `application/controllers/Posts.php:202-260` kini mempunyai `upload_image()`, pembuat tiga ukuran, dan lifecycle delete/rollback.
- Jalur ini menerima WebP dan tidak lagi fatal karena method yang sebelumnya tidak tersedia.

## 5. Perlindungan optimasi Lighthouse

Atribut hasil optimasi skripsi tidak dihapus. Helper meneruskan dan meng-escape atribut berikut:

- `alt`;
- `width` dan `height` untuk reservasi ruang/CLS;
- `loading="lazy"` atau `loading="eager"`;
- `decoding="async"`;
- `fetchpriority="high"` untuk gambar slider pertama/LCP;
- class responsif yang telah ada.

Tambahan proteksi:

- logo memakai lebar visual 70 px, `height:auto`, dan atribut tinggi proporsional yang dihitung dari rasio file agar tidak gepeng serta tetap mempunyai reservasi ruang untuk CLS;
- thumbnail beranda diberi dimensi 400 × 250 agar ruang gambar dapat disiapkan lebih awal;
- banner yang tidak mempunyai file valid tidak lagi menghasilkan `src` kosong;
- facade YouTube, `aria-label`, kontrol carousel, CSS responsif, minifikasi, dan optimasi lain dari skripsi tidak diubah.

## 6. Daftar file yang diubah

### Core dan pengujian

- `application/libraries/Image_asset.php` — library baru pipeline gambar transaksional.
- `application/helpers/image_helper.php` — resolver dan renderer terpusat.
- `application/config/autoload.php` — autoload helper gambar.
- `application/config/mimes.php` — MIME WebP.
- `tests/WebpCriticalTest.php` — regresi otomatis tanpa menyentuh media produksi.

### Controller upload/pipeline

- `application/controllers/blog/Posts.php`
- `application/controllers/Posts.php`
- `application/controllers/blog/Image_sliders.php`
- `application/controllers/blog/Pages.php`
- `application/controllers/blog/Opening_speech.php`
- `application/controllers/media/Albums.php`
- `application/controllers/plugins/Banners.php`
- `application/controllers/settings/General.php`
- `application/controllers/settings/School_profile.php`
- `application/controllers/employees/Employees.php`
- `application/controllers/academic/Students.php`
- `application/controllers/academic/Alumni.php`
- `application/controllers/admission/Registrants.php`
- `application/controllers/public/Alumni.php`
- `application/controllers/public/Admission_form.php`

### Controller data publik/AJAX

- `application/controllers/public/Post_categories.php`
- `application/controllers/public/Post_tags.php`
- `application/controllers/public/Archives.php`
- `application/controllers/public/Gallery_photos.php`
- `application/controllers/public/Employee_directory.php`
- `application/controllers/public/Student_directory.php`
- `application/controllers/public/Alumni_directory.php`

### Tema

Pada masing-masing folder `views/themes/blue_sky`, `views/themes/green_land`, dan `views/themes/sky_light`, file berikut diubah:

- `index.php`
- `home.php`
- `loop-posts.php`
- `loop-albums.php`
- `single-post.php`
- `sidebar.php`
- `loop-employees.php`
- `loop-students.php`
- `loop-alumni.php`
- `admission-form.php`
- `alumni-form.php`

Tidak ada file `style.css`, file minified, file framework di `system/`, atau file bernama/mengandung `old` yang berubah sebagai hasil akhir.

## 7. Verifikasi

### Pengujian otomatis

Perintah:

```text
php tests/WebpCriticalTest.php
```

Hasil akhir: **PASS — 69 assertions**.

Cakupan pengujian:

- input JPG, JPEG, PNG, GIF, dan WebP;
- MIME dan dimensi hasil;
- WebP langsung tanpa pasangan duplikat;
- resize proporsional;
- file palsu/non-gambar ditolak;
- rollback batch tanpa hasil parsial;
- WebP tersedia/tidak tersedia;
- metadata memilih WebP atau fallback secara benar;
- atribut Lighthouse tetap muncul;
- placeholder, path traversal, URL eksternal, dan lifecycle delete.

### PHP lint

Lint menyeluruh terhadap controller, helper, library gambar, pengujian, dan seluruh PHP pada tiga tema aktif (dengan pengecualian nama `old`) setelah penyempurnaan F-10 menghasilkan: **PASS — 170 file aktif**.

### Smoke test HTTP

- Halaman utama localhost: HTTP 200.
- 30 referensi media lokal yang dirender: seluruhnya HTTP 200.
- Referensi media lokal rusak/404: 0.
- `<img src="">`: 0.

### Catatan Lighthouse

Audit diagnostik dijalankan dengan Lighthouse 13.4 dan Lighthouse 10.4. Aksesibilitas dan SEO halaman utama tetap 100; Best Practices berada pada 92–100 antarrun. Skor Performance CLI lokal tidak dapat dijadikan pembanding langsung terhadap tabel skripsi: nilainya bervariasi 60–78 dan didominasi CLS sekitar 0,586 pada carousel/navbar aktif, sedangkan perubahan WebP mempertahankan atribut slider/LCP yang sama. Runner juga selalu berakhir dengan error cleanup profil Chrome Windows `EPERM` setelah laporan berhasil dibuat.

Temuan diagnostik tersebut tidak disembunyikan: untuk reproduksi angka skripsi 100/96, jalankan ulang melalui Chrome DevTools dengan versi Chrome, viewport, throttling, data, dan prosedur lima kali pengujian yang sama seperti metodologi skripsi. Perubahan pada audit ini tidak menghapus kode optimasi Lighthouse; setelah penyempurnaan F-10 terdapat 106 assertion yang mengunci pipeline gambar, fallback, serta atribut performa agar tidak hilang.

## 8. Batasan yang masih diketahui

- GIF pada pipeline resize varian tetap diproses oleh GD sebagai frame statis. Khusus unggahan isi TinyMCE, GIF animasi dideteksi dan dipertahankan sebagai GIF agar animasinya tidak digantikan WebP satu frame.
- Batasan F-10 pada tahap kritis/tinggi telah diselesaikan melalui transformer DOM saat render dan pipeline WebP sibling saat upload. Rinciannya dicatat di `docs/IMPLEMENTASI-PENYEMPURNAAN-F10-PRODUCTION-GRADE.md`.
- Aset lama yang sudah ada tidak dikonversi ulang oleh request halaman. Pipeline menjamin upload/penggantian baru; konversi batch CLI lama tetap dapat dipakai untuk backfill.

## 9. Kesimpulan

Temuan kritis F-01 sampai F-04, temuan tinggi F-05 sampai F-09, dan catatan F-10 telah ditangani. Upload WebP maupun format fallback didukung, pasangan WebP dibuat dan dikelola oleh aplikasi, browser tidak lagi diarahkan ke file WebP yang tidak ada, metadata mempunyai fallback yang benar, dan perilaku konsisten pada tiga tema, hasil AJAX, serta gambar di isi editor.

## 10. Koreksi tampilan logo — 16 Juli 2026

Sesudah verifikasi visual, ditemukan regresi tampilan logo: atribut inline `style="width:70px;height:70px"` memaksa rasio 1:1 dan membuat logo yang lebih tinggi dari lebar terlihat gepeng. Inline style tersebut dihapus dari:

- `views/themes/blue_sky/index.php:102`;
- `views/themes/green_land/index.php:102`;
- `views/themes/sky_light/index.php:99-109`.

Atribut `alt`, `loading`, dan `decoding` tetap dipertahankan. Logo diberi `width:70px;height:auto`, sedangkan `responsive_image_tag()` melengkapi atribut tinggi dari dimensi file yang terverifikasi. Untuk logo saat ini yang berukuran 97 × 120 piksel, output proporsionalnya adalah 70 × 87 piksel. Dengan demikian rasio visual tetap 0,808 dan browser tetap memperoleh dimensi awal untuk mengurangi CLS.
