# Laporan Audit WebP dan Fallback Gambar pada `views/themes`

Tanggal audit: 16 Juli 2026
Ruang lingkup utama: `views/themes/blue_sky`, `views/themes/green_land`, dan `views/themes/sky_light`
Ruang lingkup pendukung: controller upload, konfigurasi MIME, library resize, API direktori, database aktif, dan isi `media_library`

## 1. Kesimpulan Eksekutif

Status keseluruhan: **belum memenuhi kebutuhan**.

Kebutuhan yang diharapkan adalah:

1. WebP dipakai terlebih dahulu jika file WebP benar-benar tersedia.
2. Jika WebP tidak tersedia, JPG/JPEG/PNG/GIF asli tetap tampil.
3. File WebP yang diunggah melalui dashboard dapat diterima, diproses, dan tampil di seluruh halaman.

Kode saat ini belum menjamin ketiga hal tersebut. Penyebab utamanya:

- Semua tema membentuk URL WebP hanya dengan mengganti ekstensi file menjadi `.webp`, tanpa memeriksa keberadaan file.
- Pada elemen `<picture>`, browser yang mendukung WebP akan memilih `<source type="image/webp">`. Jika URL tersebut 404/rusak, browser tidak dijamin kembali mencoba `src` pada `<img>`. Inilah penyebab kuat mengapa gambar asli selain WebP dapat tampak tidak tampil.
- Semua endpoint upload gambar yang diaudit masih menolak ekstensi WebP.
- `application/config/mimes.php` belum mendefinisikan MIME `image/webp`.
- Tidak ditemukan proses aplikasi yang otomatis membuat pasangan WebP setelah upload JPG/JPEG/PNG/GIF.
- Library resize CodeIgniter yang digunakan hanya mempunyai cabang GIF, JPEG, dan PNG. Menambahkan `webp` ke `allowed_types` saja belum cukup dan dapat menyebabkan kegagalan pemrosesan.

Kondisi file saat audit memang terlihat baik, tetapi bersifat rapuh:

- Terdapat 208 file WebP dan 208 file asli JPG/JPEG/PNG pada `media_library`.
- Semua file asli yang diperiksa saat audit memiliki pasangan WebP dengan basename yang sama.
- Sebanyak 82 referensi gambar aktif dari database yang diperiksa memiliki file asli dan pasangan WebP.
- Database aktif masih menyimpan nama JPG/JPEG/PNG sebagai sumber utama; pasangan WebP tampaknya dibuat di luar alur upload aplikasi.

Artinya, data lama saat ini lengkap, tetapi upload baru tidak dijamin memperoleh pasangan WebP. Begitu satu gambar JPG/PNG baru tidak mempunyai pasangan `.webp`, markup tema berpotensi meminta WebP yang tidak ada dan menampilkan gambar rusak.

Tema aktif di database saat audit adalah `sky_light`, tetapi pola masalah yang sama terdapat pada ketiga tema.

## 2. Cara Audit dan Batasan

Audit dilakukan tanpa mengubah kode aplikasi atau data database. Pemeriksaan yang dilakukan:

- pencarian seluruh `<picture>`, `<source>`, `<img>`, `srcset`, `onerror`, `preg_replace`, dan `pathinfo` pada tiga tema;
- pemeriksaan endpoint upload serta resize yang memasok gambar ke tema;
- pemeriksaan dukungan MIME dan library gambar;
- pemeriksaan pasangan basename file asli dan WebP pada seluruh `media_library`;
- pemeriksaan read-only terhadap referensi gambar aktif di database;
- lint PHP terhadap 168 file PHP tema/controller/config terkait, dengan hasil 168 lulus dan 0 gagal sintaks.

Pengujian render browser end-to-end tidak dilakukan karena web server lokal tidak aktif saat audit. Kesimpulan mengenai `<picture>` didasarkan pada struktur markup yang dihasilkan dan aturan pemilihan sumber gambar oleh browser. Setelah perbaikan, pengujian browser tetap wajib dilakukan.

## 3. Matriks Perilaku Saat Ini

| Skenario | Perilaku kode saat ini | Status |
|---|---|---|
| Database berisi `foto.jpg`, dan `foto.webp` tersedia | `<source>` mengarah ke WebP; `<img>` mengarah ke JPG | Umumnya berhasil |
| Database berisi `foto.jpg`, tetapi `foto.webp` tidak tersedia | Browser pendukung WebP memilih URL WebP yang tidak ada; fallback `<img>` tidak dapat diandalkan setelah error jaringan | **Gagal/berisiko tinggi** |
| Admin mengunggah `foto.webp` | Ditolak oleh `allowed_types`; MIME WebP juga tidak terdaftar | **Gagal** |
| Nama file di database sudah `foto.webp` (misalnya dimasukkan manual) | Regex membiarkannya sebagai `.webp`; `<source>` dan `<img>` mengarah ke file yang sama | Tampil jika file ada, tetapi redundan |
| Admin mengunggah `foto.gif` | Upload beberapa modul menerima GIF, tetapi regex tema tidak mengubahnya ke `.webp`; URL GIF diberi deklarasi `type="image/webp"` | **Tidak valid/tidak konsisten** |
| JPG/PNG baru diunggah melalui dashboard | Resize menghasilkan file dengan ekstensi asli; tidak ada generator WebP | Gambar asli ada, pasangan WebP tidak dijamin |
| WebP diizinkan tanpa memperbaiki resize | Library `Image_lib` tidak memiliki handler WebP; hasil resize tidak diperiksa | **Berpotensi kehilangan gambar** |

Hasil uji langsung terhadap regex yang digunakan:

```text
sample.jpg  => sample.webp
sample.jpeg => sample.webp
sample.png  => sample.webp
sample.webp => sample.webp
sample.gif  => sample.gif
sample.avif => sample.avif
sample.JPG  => sample.webp
```

## 4. Temuan Terperinci

### F-01 — Kritis: dashboard tidak menerima upload WebP

Semua jalur upload gambar yang diperiksa tidak memasukkan `webp` ke `allowed_types`. Contoh utama:

- `application/controllers/blog/Posts.php:199-205` — gambar utama tulisan hanya `jpg|png|jpeg|gif`.
- `application/controllers/blog/Image_sliders.php:118-130` — slider hanya `jpg|png|jpeg`.
- `application/controllers/media/Albums.php:170-181` dan `231-240` — cover dan galeri hanya `jpg|png|jpeg|gif`.
- `application/controllers/plugins/Banners.php:129-134` — banner hanya `jpg|png|jpeg|gif`.
- `application/controllers/settings/General.php:118-129` — logo/favicon/header hanya `jpg|png|jpeg|gif`.
- `application/controllers/settings/School_profile.php:122-127` — foto kepala sekolah hanya `jpg|png|jpeg|gif`.
- `application/controllers/employees/Employees.php:224-229`, `academic/Students.php:272-277`, dan `academic/Alumni.php:213-218` — foto direktori tidak menerima WebP.
- Upload publik alumni/pendaftaran bahkan hanya menerima JPG/JPEG.

Selain itu, `application/config/mimes.php:76-88` mempunyai GIF/JPEG/JPG/PNG, tetapi tidak mempunyai entri `webp => image/webp`.

**Dampak:** pernyataan “admin memasukkan gambar format WebP melalui dashboard” belum dapat dipenuhi oleh backend saat ini, walaupun file WebP yang dimasukkan secara manual ke filesystem dapat ditampilkan oleh sebagian view.

### F-02 — Kritis: `<source>` WebP dibuat tanpa pemeriksaan file

Pola berikut digunakan berulang kali:

```php
$webp = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $img);
```

atau:

```php
pathinfo($file, PATHINFO_FILENAME) . '.webp'
```

Kemudian URL tersebut selalu dicetak:

```html
<picture>
    <source srcset="...file.webp" type="image/webp">
    <img src="...file.jpg" alt="...">
</picture>
```

Tidak terdapat `file_exists()` untuk kandidat WebP sebelum `<source>` dicetak. `<img>` hanya menjadi fallback ketika tidak ada `<source>` yang cocok terhadap kemampuan/aturan browser, bukan mekanisme pemulihan yang andal ketika kandidat terpilih ternyata 404.

Lokasi yang terdampak pada setiap tema:

| Area/halaman | File dan pola baris representatif |
|---|---|
| Logo header | `index.php:108-118` |
| Slider utama | `index.php:198-212` |
| Tulisan terbaru di beranda | `home.php:9-20` (`sky_light`: sekitar baris 12-23) |
| Album terbaru di beranda | `home.php:47-57` (`sky_light`: sekitar baris 60-69) |
| Daftar kategori/tag/arsip, hasil awal | `loop-posts.php:94-102` |
| Daftar kategori/tag/arsip, “muat lagi” AJAX | `loop-posts.php:49-58` |
| Daftar album, hasil awal | `loop-albums.php:66-77` |
| Daftar album, “muat lagi” AJAX | `loop-albums.php:29-39` |
| Gambar utama detail tulisan | `single-post.php:47-56` |
| Foto kepala sekolah pada sidebar | `sidebar.php:7-15` |
| Banner sidebar | `sidebar.php:115-124` (`sky_light`: sekitar baris 132-140) |
| Direktori pegawai, data AJAX | `loop-employees.php:32-39` |
| Direktori alumni, data AJAX | `loop-alumni.php:32-40` |
| Direktori siswa, data AJAX | `loop-students.php:105-116` |

Setiap tema memiliki 14 blok `<picture>/<source>` aktif dengan pola yang sama. Totalnya 42 blok pada tiga tema, belum termasuk file lama `loop-students[old].php`.

**Dampak:** JPG/JPEG/PNG asli dapat ada dan URL `<img>` benar, tetapi tetap tidak tampil pada browser pendukung WebP jika kandidat `.webp` tidak ada atau rusak.

### F-03 — Kritis: tidak ada generator dan lifecycle WebP di alur upload

Pencarian seluruh kode aplikasi tidak menemukan penggunaan `imagewebp()`, `imagecreatefromwebp()`, `cwebp`, helper konversi WebP, atau hook generator WebP.

Contoh pada tulisan:

- `application/controllers/blog/Posts.php:237-268` membuat ukuran thumbnail, medium, dan large dengan ekstensi asli.
- `application/controllers/blog/Posts.php:269-270` lalu menghapus file sumber.
- Tidak ada langkah yang membuat `basename.webp` untuk ketiga ukuran.

Modul album, slider, banner, logo, foto kepala sekolah, pegawai, siswa, dan alumni juga hanya menjalankan resize berformat sumber.

Pasangan WebP yang lengkap di filesystem saat ini berarti kemungkinan pernah dilakukan konversi batch/manual. Tidak ada mekanisme yang memastikan pasangan tersebut dibuat untuk upload berikutnya, diperbarui ketika gambar diganti, atau dihapus ketika sumber dihapus.

**Dampak tambahan:** controller penggantian gambar hanya menghapus nama file asli lama. Pasangan `.webp` lama tidak ikut dihapus, sehingga akan muncul file yatim, penggunaan disk bertambah, dan lifecycle asli/WebP tidak sinkron.

### F-04 — Kritis: library resize yang digunakan tidak mendukung WebP

Runtime PHP CLI saat audit mempunyai dukungan GD WebP (`WebP Support: true`). Namun library CodeIgniter di aplikasi belum memakainya:

- `system/libraries/Image_lib.php:1449-1477` hanya membuat resource untuk tipe 1/GIF, 2/JPEG, dan 3/PNG.
- `system/libraries/Image_lib.php:1494-1537` hanya menyimpan GIF/JPEG/PNG.
- Tidak ada cabang untuk tipe WebP (`IMAGETYPE_WEBP`) atau `imagecreatefromwebp()`/`imagewebp()`.

Lebih berbahaya lagi, mayoritas controller tidak memeriksa nilai balik `$this->image_lib->resize()`.

Pada gambar tulisan, file sumber dihapus secara tidak bersyarat di `application/controllers/blog/Posts.php:269-270`, walaupun salah satu/semua proses resize gagal. Jika WebP hanya ditambahkan ke `allowed_types`, skenario berikut dapat terjadi:

1. upload WebP lolos;
2. resize WebP gagal karena library tidak mengenal tipe tersebut;
3. controller tetap menganggap upload berhasil;
4. file sumber dihapus;
5. database menyimpan nama file yang tidak memiliki hasil medium/large/thumbnail.

Alur galeri album mempunyai risiko serupa karena file sumber dihapus di `application/controllers/media/Albums.php:254-257` setelah resize yang hasilnya tidak diperiksa.

**Kesimpulan:** jangan memperbaiki masalah hanya dengan menambahkan string `webp` pada `allowed_types`. Pipeline decode, resize, save, error handling, dan rollback harus diperbaiki sebagai satu kesatuan.

### F-05 — Tinggi: metadata dan favicon memaksa WebP tanpa fallback

Ketiga `index.php` selalu menghasilkan:

- schema/itemprop image dari nama logo yang dipaksa menjadi `.webp` (`index.php:42-46`);
- `og:image` dari nama gambar tulisan yang dipaksa menjadi `.webp` (`index.php:55-59`);
- favicon dengan `type="image/webp"` dan URL yang dipaksa menjadi `.webp` (`index.php:63-67`).

Metadata tersebut bukan `<picture>` dan hanya mempunyai satu URL. Jika file WebP tidak ada, crawler atau browser menerima URL rusak tanpa alternatif. Jika ekstensi sumber GIF/AVIF, regex tidak mengubah URL tetapi MIME tetap diumumkan sebagai WebP pada favicon.

**Dampak:** preview tautan, metadata gambar, dan favicon dapat hilang walaupun file asli tersedia.

### F-06 — Tinggi: GIF diterima backend tetapi tidak ditangani benar oleh tema

Beberapa upload menerima GIF, sedangkan regex WebP hanya menangani JPG/JPEG/PNG. Untuk `foto.gif`, tema menghasilkan:

```html
<source srcset="foto.gif" type="image/webp">
<img src="foto.gif">
```

Ini adalah deklarasi format yang tidak sesuai isi file. Selain itu, jika `foto.webp` tersedia, tema tidak akan memprioritaskannya karena ekstensi GIF tidak diganti.

**Dampak:** perilaku bergantung pada toleransi browser, semantik format salah, dan aturan “WebP diprioritaskan jika ada” tidak terpenuhi untuk GIF.

### F-07 — Tinggi: logika gambar terduplikasi di PHP, JavaScript, dan tiga tema

Pola konversi ekstensi disalin ke banyak file PHP dan JavaScript. Perbaikan parsial akan mudah menghasilkan perilaku berbeda antara:

- halaman pertama dan data “muat lagi”;
- beranda dan halaman daftar;
- satu tema dan tema lainnya;
- gambar utama, slider, sidebar, serta direktori.

Contoh nyata: data awal pegawai/alumni menggunakan `<img>` asli biasa, sedangkan data AJAX berikutnya menggunakan `<picture>` dengan WebP asumtif. Akibatnya halaman pertama dapat tampil benar, tetapi halaman berikutnya rusak untuk file yang sama jenisnya.

### F-08 — Sedang: pemeriksaan file direktori memakai `DOCUMENT_ROOT`

Direktori pegawai/siswa/alumni menggunakan:

```php
file_exists($_SERVER['DOCUMENT_ROOT'] . '/media_library/...')
```

Lokasi antara lain:

- `views/themes/*/loop-employees.php:80-87`;
- `views/themes/*/loop-alumni.php:89-96`;
- `application/controllers/public/Employee_directory.php:59-69`;
- `application/controllers/public/Student_directory.php:59-69`;
- `application/controllers/public/Alumni_directory.php:59-71`.

Konfigurasi aplikasi secara eksplisit mendukung pemasangan pada subfolder `/sma4bengkalis.sch.id/` ketika diakses melalui IP (`application/config/config.php:52-54`). Dalam mode tersebut, `DOCUMENT_ROOT/media_library` dapat menunjuk ke folder yang salah. `FCPATH . 'media_library/...'` lebih konsisten dengan root aplikasi.

**Dampak:** foto yang sebenarnya ada dapat dianggap hilang dan diganti `no-image.png`, khususnya pada deployment subfolder/IP.

### F-09 — Tinggi, jalur penulis non-admin: method upload tidak tersedia

Controller `application/controllers/Posts.php` digunakan oleh menu tulisan pegawai/siswa (`views/backend/sidebar.php:20-30` dan `34-53`). Method `save()` memanggil `$this->upload_image($id)` di `application/controllers/Posts.php:125-130`, tetapi class tersebut tidak mendefinisikan `upload_image()`, dan tidak ditemukan definisi warisan/global yang sesuai. Definisi yang ada bersifat `private` pada controller lain, `application/controllers/blog/Posts.php`, sehingga tidak dapat dipakai class ini.

**Dampak:** unggah gambar oleh akun pegawai/siswa melalui jalur `/posts` berpotensi fatal sebelum masalah WebP/fallback sekalipun. Jalur administrator `/blog/posts` mempunyai method upload, tetapi tetap terkena F-01 sampai F-04.

### F-10 — Catatan: gambar di isi editor dan lightbox memakai sumber asli

Gambar yang ditanam di isi TinyMCE pada `single-post.php` hanya diberi atribut lazy/alt; tidak dibungkus `<picture>`. Lightbox galeri juga menerima URL asli dari API. Area ini umumnya tetap dapat menampilkan JPG/JPEG/PNG yang valid, tetapi belum memprioritaskan WebP.

Ini bukan penyebab utama gambar asli hilang, tetapi perlu dimasukkan bila target akhirnya adalah kebijakan WebP konsisten di seluruh halaman.

## 5. Rekomendasi Perbaikan

### Prioritas 1 — tetapkan satu kontrak sumber gambar

Buat helper/service terpusat yang menerima path relatif file asli dan mengembalikan sekurang-kurangnya:

- URL asli;
- MIME asli yang benar;
- status keberadaan file asli;
- URL WebP hanya jika file WebP benar-benar ada;
- URL placeholder bila keduanya tidak ada.

Gunakan `FCPATH` untuk pemeriksaan filesystem, bukan `DOCUMENT_ROOT`. Basename dan ekstensi harus diproses dengan `pathinfo()`, bukan hanya regex yang tersebar.

Aturan render yang disarankan:

1. Jika file tersimpan memang WebP dan ada, gunakan WebP sebagai `<img src>`; `<source>` identik tidak perlu.
2. Jika sumber JPG/JPEG/PNG/GIF dan pasangan WebP ada, cetak `<source type="image/webp">`, lalu `<img src="sumber-asli">`.
3. Jika pasangan WebP tidak ada, **jangan cetak `<source>` WebP**; langsung cetak `<img>` asli.
4. Jika file asli tidak ada, gunakan placeholder yang keberadaannya juga diverifikasi.

Contoh bentuk target (ilustrasi, bukan perubahan yang sudah diterapkan):

```php
<?php if ($image['webp_exists']): ?>
<picture>
    <source srcset="<?= $image['webp_url'] ?>" type="image/webp">
    <img src="<?= $image['original_url'] ?>" alt="...">
</picture>
<?php else: ?>
<img src="<?= $image['original_url_or_placeholder'] ?>" alt="...">
<?php endif; ?>
```

Untuk hasil AJAX, browser tidak boleh disuruh menebak keberadaan file. API sebaiknya mengirim `original_url` dan `webp_url` yang nullable, atau langsung mengirim HTML melalui komponen/helper yang sama. Dengan demikian PHP dan JavaScript tidak lagi mempunyai regex ekstensi sendiri-sendiri.

### Prioritas 2 — perbaiki pipeline upload dan resize sebagai transaksi

Definisikan format yang benar-benar didukung secara eksplisit. Minimum sesuai kebutuhan saat ini: JPG, JPEG, PNG, GIF, dan WebP. Jangan mengklaim “semua format gambar” tanpa daftar karena dukungan browser/library berbeda.

Pipeline aman yang disarankan:

1. Validasi ekstensi, MIME hasil deteksi konten, dan apakah file benar-benar dapat didekode.
2. Tambahkan MIME WebP ke `application/config/mimes.php` dan `webp` ke endpoint yang memang siap memproses WebP.
3. Gunakan pemroses yang mendukung `imagecreatefromwebp()` dan `imagewebp()`, atau upgrade/ganti library gambar yang mendukung WebP secara resmi.
4. Untuk JPG/JPEG/PNG/GIF: simpan versi fallback asli/hasil resize dan buat pasangan WebP untuk setiap ukuran yang dipakai tema.
5. Untuk input WebP: buat semua ukuran WebP yang dibutuhkan. Jika kompatibilitas browser lama menjadi target, buat pula fallback JPG/PNG secara eksplisit.
6. Periksa setiap nilai balik proses resize/convert dan `is_file()` hasil akhir.
7. Update database hanya setelah seluruh file wajib berhasil dibuat.
8. Jangan hapus sumber sebelum seluruh derivative berhasil. Jika gagal, rollback file baru dan pertahankan data/file lama.
9. Catat error pemrosesan; jangan menutup error dengan `@` tanpa logging.

Khusus post dan galeri, pastikan pasangan berikut dibuat secara atomik:

- `posts/thumbnail/nama.ext` dan `posts/thumbnail/nama.webp`;
- `posts/medium/nama.ext` dan `posts/medium/nama.webp`;
- `posts/large/nama.ext` dan `posts/large/nama.webp`;
- `albums/thumbnail`, `albums/medium`, dan `albums/large` untuk foto galeri;
- cover album di `albums/`.

### Prioritas 3 — benahi metadata dan favicon

- `og:image` dan itemprop harus menunjuk ke satu file yang sudah diverifikasi ada; jangan mengarang URL `.webp`.
- Tentukan kebijakan format metadata terpisah dari `<picture>` sesuai kompatibilitas crawler yang ditargetkan.
- Favicon harus memakai MIME sesuai file sebenarnya. Bila menyediakan beberapa format, cetak beberapa `<link rel="icon">` yang semuanya valid, bukan satu URL WebP asumtif.

### Prioritas 4 — satukan lifecycle file

Ketika gambar diganti/dihapus, hapus semua derivative milik basename tersebut: asli, WebP, thumbnail, medium, dan large. Operasi harus berhati-hati agar tidak menghapus file yang masih direferensikan record lain.

Sediakan perintah audit/backfill yang dapat:

- membaca referensi dari database;
- melaporkan original yang hilang;
- melaporkan WebP yang hilang;
- membuat WebP yang belum ada;
- melaporkan file yatim;
- memvalidasi MIME sebenarnya dan dimensi hasil.

### Prioritas 5 — perbaiki konsistensi direktori dan jalur penulis

- Ganti pemeriksaan `DOCUMENT_ROOT` menjadi path berbasis `FCPATH`.
- Gunakan helper gambar yang sama untuk data awal dan hasil AJAX pegawai/siswa/alumni.
- Pulihkan/implementasikan `upload_image()` pada `application/controllers/Posts.php` melalui service bersama, bukan menyalin private method controller administrator.

## 6. Urutan Implementasi yang Disarankan

1. Buat service/helper resolusi gambar dan terapkan conditional `<source>` pada satu tema sebagai proof-of-concept.
2. Terapkan helper yang sama ke seluruh blok gambar pada ketiga tema dan API AJAX.
3. Bangun pipeline upload/resize WebP yang aman dan memeriksa hasil; baru setelah itu aktifkan WebP di MIME/`allowed_types`.
4. Benahi metadata, favicon, placeholder, dan path `FCPATH`.
5. Jalankan backfill/audit pasangan WebP untuk data lama.
6. Terapkan lifecycle delete/replace untuk semua derivative.
7. Tambahkan pengujian otomatis dan uji browser lintas halaman.

Urutan ini penting: mengaktifkan upload WebP sebelum resize mendukung WebP dapat memperburuk masalah dan menghilangkan file hasil upload.

## 7. Acceptance Criteria yang Disarankan

Perbaikan dinyatakan selesai hanya bila semua skenario berikut lulus pada `blue_sky`, `green_land`, dan `sky_light`:

1. Upload WebP dari dashboard berhasil, seluruh ukuran wajib terbentuk, database menunjuk file valid, dan gambar tampil.
2. Upload JPG, JPEG, PNG, dan GIF yang didukung berhasil; fallback asli tampil walaupun pasangan WebP sengaja tidak ada.
3. Jika pasangan WebP ada, Network/DOM membuktikan browser mengambil WebP terlebih dahulu.
4. Jika URL WebP sengaja dibuat 404, gambar asli tetap tampil karena `<source>` yang tidak valid tidak dicetak atau error ditangani eksplisit.
5. Penggantian gambar tidak menghapus gambar lama sebelum hasil baru lengkap.
6. Penghapusan record membersihkan derivative terkait tanpa meninggalkan file yatim.
7. Beranda, slider, detail tulisan, kategori/tag/arsip, album, sidebar, serta direktori pegawai/siswa/alumni lulus untuk hasil awal dan AJAX “muat lagi”.
8. Logo, favicon, schema image, dan `og:image` selalu menunjuk file yang ada dengan MIME yang benar.
9. Deployment virtual-host dan subfolder/IP menghasilkan pemeriksaan file yang sama benar.
10. Jalur administrator `/blog/posts` dan jalur penulis pegawai/siswa `/posts` sama-sama dapat mengunggah gambar.

Matriks tes minimum per area:

| Kasus | File asli | Pasangan WebP | Hasil yang wajib |
|---|---:|---:|---|
| A | JPG ada | WebP ada | WebP dipakai, JPG tetap fallback |
| B | JPG ada | WebP tidak ada | JPG tampil, tanpa request WebP 404 |
| C | PNG ada | WebP ada | WebP dipakai, PNG tetap fallback |
| D | PNG ada | WebP tidak ada | PNG tampil |
| E | GIF ada | WebP tidak ada | GIF tampil dengan MIME benar |
| F | GIF ada | WebP ada | WebP diprioritaskan, GIF fallback |
| G | WebP sebagai sumber utama | Ada | WebP tampil dan resize berhasil |
| H | File database tidak ada | Tidak ada | Placeholder tampil dan error tercatat |

## 8. Ringkasan Prioritas Temuan

| ID | Prioritas | Ringkasan |
|---|---|---|
| F-01 | Kritis | Dashboard dan konfigurasi MIME menolak WebP |
| F-02 | Kritis | Semua tema mencetak `<source>` WebP tanpa mengecek file |
| F-03 | Kritis | Upload/resize tidak membuat atau mengelola pasangan WebP |
| F-04 | Kritis | Library resize tidak mendukung WebP dan hasil resize diabaikan |
| F-05 | Tinggi | Metadata dan favicon memaksa URL WebP tanpa fallback |
| F-06 | Tinggi | GIF diterima tetapi salah dideklarasikan sebagai WebP |
| F-07 | Tinggi | Logika terduplikasi dan berbeda antara hasil awal/AJAX |
| F-08 | Sedang | `DOCUMENT_ROOT` berisiko salah pada deployment subfolder |
| F-09 | Tinggi | Jalur upload tulisan pegawai/siswa memanggil method yang tidak ada |
| F-10 | Catatan | Isi editor/lightbox menampilkan asli tetapi belum memprioritaskan WebP |

## 9. Pernyataan Akhir

Masalah utama bukan bahwa `<img src="format-asli">` tidak tersedia. Masalahnya adalah `<source type="image/webp">` selalu dicetak seolah-olah file WebP pasti ada. Kondisi media saat ini lengkap karena seluruh sumber mempunyai pasangan WebP, tetapi kode tidak menjaga kondisi tersebut untuk upload baru.

Perbaikan yang benar harus menyentuh dua sisi sekaligus:

- **rendering:** hanya prioritaskan WebP jika file benar-benar ada, dan selalu sediakan sumber asli/placeholder yang valid;
- **ingestion:** terima dan proses WebP dengan library yang mendukungnya, serta buat/manage pasangan WebP secara atomik untuk format lain.

Tidak ada file aplikasi yang diedit dalam audit ini. File ini adalah satu-satunya artefak yang dibuat.
