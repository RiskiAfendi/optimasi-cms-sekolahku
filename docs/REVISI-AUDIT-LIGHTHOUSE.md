# Revisi Hasil Audit Optimasi Lighthouse (Item #8, #21, #22, #29 + Regresi Pasca-Revisi)

**Tanggal revisi:** 2026-07-01
**Konteks:** Dokumen ini adalah tindak lanjut dari audit read-only terhadap 32 klaim optimasi performa/aksesibilitas pada CMS Sekolahku (CodeIgniter 3) di tiga tema aktif: `sky_light`, `blue_sky`, `green_land`. Audit menemukan 28 item FULL, 4 item PARSIAL (#8, #21, #22, #29), dan 0 item tidak ditemukan. Dokumen ini mencatat perbaikan yang diterapkan untuk keempat item parsial tersebut, lengkap dengan kode sebelum/sesudah, alasan teknis, dan file yang tersentuh — supaya bisa dijadikan bahan revisi bab metodologi/hasil di skripsi. Sesi lanjutan menemukan dan memperbaiki 3 bug regresi tambahan (lihat bagian "Temuan Regresi Tambahan (Pasca-Revisi)") yang muncul SETELAH audit 32-item, di luar cakupan checklist aslinya.

> **Catatan koreksi konteks skripsi:** Framework yang dipakai adalah **CodeIgniter 3** (struktur `application/` + `system/`), bukan CodeIgniter 4 seperti kemungkinan disebut di draf skripsi. File helper cache bernama **`blog_helper.php`** (tunggal), bukan `blog_helpers.php`.

---

## Ringkasan Perubahan

| # | Item | Status Sebelum | Status Sesudah | File Disentuh |
|---|------|----------------|-----------------|----------------|
| 8 | `aspect-ratio:16/9` slider mobile | Parsial (CSS ada, class tidak dipasang di 2 tema) | **Full** — 3 tema | `blue_sky/index.php`, `green_land/index.php` |
| 21 | Kontras warna `.quote-title` | Parsial (hanya sky_light `#000`) | **Full** — 3 tema `#000` | `blue_sky/style.css`, `green_land/style.css` |
| 22 | Skip-link (`class="skip-link"`) | Parsial (CSS hanya di sky_light; HTML pakai `sr-only`, bukan `skip-link`) | **Full** — 3 tema | `blue_sky/style.css`, `green_land/style.css`, `sky_light/index.php`, `blue_sky/index.php`, `green_land/index.php` |
| 29 | NIS dikomentari di `loop-students.php` | Parsial (NIS tidak tampil tapi masih bocor di JSON API + tidak ada jejak komentar) | **Full** — 3 tema + fix keamanan di controller | `Student_directory.php` (controller), `sky_light/loop-students.php`, `blue_sky/loop-students.php`, `green_land/loop-students.php` |
| — | *(Regresi pasca-revisi, di luar 32 item — lihat section terpisah di bawah)* | | | |
| 5 | Regresi warna dropdown `.sm-clean` | Rusak (biru pudar plugin, bukan warna tema) | **Diperbaiki** — 3 tema | `sky_light/style.css`, `blue_sky/style.css`, `green_land/style.css` |
| 6 | Regresi warna toast `toastr` | Rusak (warna default plugin, bukan warna sekolah) | **Diperbaiki** — 3 tema | `sky_light/style.css`, `blue_sky/style.css`, `green_land/style.css` |
| 7 | Layout kartu berita `blue_sky` rusak | Rusak (div tidak tertutup benar) | **Diperbaiki** — blue_sky (+ konsistensi kosmetik green_land) | `blue_sky/home.php`, `green_land/home.php` |

---

## 1. Item #8 — `aspect-ratio: 16/9` Slider Mobile

### Temuan Audit
Rule CSS `.main-slider-img { aspect-ratio: 16/9; }` sudah ada di ketiga file `style.css` (untuk mencegah *Cumulative Layout Shift*/CLS pada slider saat mode mobile, `@media max-width: 768px`). Namun class `main-slider-img` **hanya dipasang** pada tag `<img>` slider di `views/themes/sky_light/index.php`. Pada `blue_sky` dan `green_land`, tag `<img>` slider hanya memakai `class="img-fluid w-100"` — sehingga rule CSS tersebut tidak pernah aktif (dead CSS) dan slider di dua tema itu tidak mendapat proteksi anti-CLS di mobile.

### Perbaikan
Menambahkan class `main-slider-img` ke tag `<img>` slider di kedua tema, menyamakan dengan `sky_light`.

**`views/themes/blue_sky/index.php` (baris ~210) dan `views/themes/green_land/index.php` (baris ~209):**

```diff
- <img src="<?= $img_src ?>" class="img-fluid w-100" width="1920" height="600"
+ <img src="<?= $img_src ?>" class="img-fluid w-100 main-slider-img" width="1920" height="600"
    alt="<?= $alt_text ?>" <?= $is_first ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
```

### Dampak
Ketiga tema kini konsisten menerapkan `aspect-ratio: 16/9` pada slider di breakpoint mobile (`max-width: 768px`), mencegah pergeseran layout (CLS) saat gambar slider dimuat — sejalan dengan metrik Core Web Vitals yang diklaim dioptimasi di skripsi.

---

## 2. Item #21 — Kontras Warna `.quote-title`

### Temuan Audit
`sky_light/style.css` sudah memperbaiki warna teks `.quote-title` menjadi `#000` (hitam) di atas latar `background-color` cerah. Namun `blue_sky` dan `green_land` **masih memakai `color: #FFF`**, di atas latar:
- `blue_sky`: `background-color: #ff5a2c` (oranye)
- `green_land`: `background-color: #fbbc05` (kuning)

### Analisis Kontras WCAG 2.1 (dihitung manual, relative luminance formula)

| Tema | Background | Rasio kontras putih (`#FFF`) | Rasio kontras hitam (`#000`) | Ambang WCAG AA* |
|------|-----------|-------------------------------|-------------------------------|-------------------|
| green_land | `#fbbc05` | **1.71 : 1** ❌ gagal total | 12.31 : 1 ✅ | 4.5 : 1 |
| blue_sky | `#ff5a2c` | **3.11 : 1** ❌ gagal | 6.75 : 1 ✅ | 4.5 : 1 |

\* `.quote-title` berukuran `font-size: 14px; font-weight: bold;`. Menurut WCAG, teks dianggap "large text" (ambang longgar 3:1) hanya jika ≥ 18.66px saat bold. Karena 14px bold **tidak memenuhi ambang large text**, ambang yang berlaku adalah **4.5:1 (normal text)**. Kedua tema gagal pada versi putih.

Kasus `green_land` (putih di atas kuning) adalah pelanggaran paling parah — rasio 1.71:1 jauh di bawah minimum, nyaris tidak terbaca. Ini persis kasus yang disebutkan dalam klaim skripsi ("bukan #FFF di atas background kuning"), namun ternyata belum diperbaiki di tema ini. `blue_sky` juga gagal ambang AA meski tidak sedramatis `green_land`.

### Perbaikan
Menyamakan pola dengan `sky_light`: nilai lama dikomentari (bukan dihapus, untuk jejak audit), diganti `#000`.

**`views/themes/blue_sky/style.css` dan `views/themes/green_land/style.css`:**

```diff
  .quote-title {
     font-size: 14px;
     font-weight: bold;
     text-transform: uppercase;
     display: inline-block;
     padding: 15px 15px;
-    color: #FFF;
+    /*color: #FFF;*/
+    color: #000;
     float: left;
     background-color: #ff5a2c;  /* atau #fbbc05 di green_land */
```

### Dampak
Ketiga tema kini memenuhi kontras WCAG AA (≥ 4.5:1) untuk teks `.quote-title`, menyelesaikan isu aksesibilitas *color contrast* yang biasanya ditandai Lighthouse Accessibility audit.

---

## 3. Item #22 — Skip Link

### Temuan Audit
Ketiga tema **secara fungsional** sudah punya tautan "Lewati ke konten" (`<a href="#main-content">`) yang tersembunyi visual dan muncul saat fokus keyboard — namun implementasinya memakai utility class Bootstrap `sr-only sr-only-focusable`, **bukan** `class="skip-link"` seperti yang diklaim skripsi. Sementara itu, rule CSS `.skip-link { ... }` custom hanya ada di `sky_light/style.css` dan **tidak pernah dipakai** di HTML manapun (dead CSS) — bahkan di `sky_light` sendiri.

### Perbaikan
1. Menambahkan blok CSS `.skip-link` + `.skip-link:focus` (disalin dari `sky_light`) ke `blue_sky/style.css` dan `green_land/style.css`, diletakkan setelah blok Youtube Facade dan sebelum blok Google Maps.
2. Mengubah class anchor skip-link di **ketiga** `index.php` dari `sr-only sr-only-focusable` menjadi `skip-link`.

**CSS ditambahkan (`blue_sky/style.css`, `green_land/style.css`):**
```css
/* ===============================
   SKIP LINK & SCREEN READER ONLY
   =============================== */
/*Skip Link*/
.skip-link {
  position: absolute;
  left: -999px;
  top: auto;
  width: 1px;
  height: 1px;
  overflow: hidden;
}
.skip-link:focus {
  left: 10px;
  top: 10px;
  width: auto;
  height: auto;
  background: #000;
  color: #fff;
  padding: 8px 12px;
  z-index: 100000;
}
```

**HTML diubah di `sky_light/index.php`, `blue_sky/index.php`, `green_land/index.php` (baris ~96):**
```diff
- <a href="#main-content" class="sr-only sr-only-focusable">Lewati ke konten</a>
+ <a href="#main-content" class="skip-link">Lewati ke konten</a>
```

### Dampak
Implementasi skip-link sekarang benar-benar dijalankan lewat class dan rule CSS custom `skip-link` seperti yang diklaim, konsisten di ketiga tema, dan CSS-nya tidak lagi mati (dead code).

---

## 4. Item #29 — Privasi NIS di `loop-students.php`

### Temuan Audit (lebih dalam dari audit awal)
Audit awal hanya menyimpulkan "NIS tidak tampil di HTML, tapi tidak ada baris komentar seperti pola di `loop-employees.php`/`loop-alumni.php`". Investigasi lanjutan pada sesi ini menemukan sesuatu yang **lebih penting dari sekadar gap dokumentasi**:

- `application/controllers/public/Student_directory.php::get_students()` (endpoint AJAX yang dipanggil `loop-students.php`) **masih mengirim field `identity_number` (NIS) di response JSON** ke browser:
  ```php
  $rows[] = [
      'identity_number' => $row->identity_number,   // <- NIS tetap terkirim!
      'full_name' => $row->full_name,
      ...
  ];
  ```
- View `loop-students.php` memang tidak me-render field ini ke DOM, **tapi data mentahnya tetap ada di response API** dan bisa dilihat siapa pun lewat tab Network DevTools browser — celah privasi nyata, bukan sekadar isu gaya kode.
- Ditemukan pula file backup mati `loop-students[old].php` (tidak direferensikan controller manapun) yang **masih menyimpan pola komentar** `//str += '<dd class="col-sm-7">' + row.identity_number + '</dd>';` — bukti bahwa pola dokumentasi ini pernah ada sebelum file utama ditulis ulang total, lalu hilang.

### Perbaikan
1. **Perbaikan keamanan di sumber data** — mengomentari field `identity_number` di controller agar NIS **tidak lagi dikirim sama sekali** ke client, bukan hanya disembunyikan di tampilan:

   **`application/controllers/public/Student_directory.php` (baris ~64):**
   ```diff
     $rows[] = [
   -     'identity_number' => $row->identity_number,
   +     // 'identity_number' => $row->identity_number, // NIS sengaja tidak dikirim ke client (privasi data siswa)
         'full_name' => $row->full_name,
         'gender' => $row->gender,
         'birth_place' => $row->birth_place,
         'birth_date' => indo_date($row->birth_date),
         'photo' => base_url('media_library/students/'.$photo)
     ];
   ```

2. **Konsistensi jejak dokumentasi** — menambahkan baris komentar eksplisit di blok JS `loop-students.php` pada ketiga tema, menyamakan pola dengan `loop-employees.php`/`loop-alumni.php`:

   **`sky_light/loop-students.php`, `blue_sky/loop-students.php`, `green_land/loop-students.php` (baris ~122):**
   ```diff
     str += '<dt class="col-sm-5">Nama Lengkap</dt><dd class="col-sm-7">' + row.full_name + '</dd>';
   + //str += '<dt class="col-sm-5">NIS</dt>';
   + //str += '<dd class="col-sm-7">' + row.identity_number + '</dd>';
     str += '<dt class="col-sm-5">Jenis Kelamin</dt><dd class="col-sm-7">' + row.gender + '</dd>';
   ```

### Dampak
- **Sebelum:** NIS siswa tidak tampak di halaman, tapi tetap bisa diakses siapa pun via `Network > Response` di DevTools browser saat memuat direktori siswa — pelanggaran privasi data pribadi (NIS tergolong data pribadi spesifik dalam konteks UU PDP).
- **Sesudah:** NIS tidak lagi ada di response API sama sekali (defense-in-depth di layer backend, bukan hanya layer tampilan), dan kode di ketiga tema kini punya jejak dokumentasi yang konsisten dan eksplisit menyatakan NIS sengaja disembunyikan.

---

## Temuan Regresi Tambahan (Pasca-Revisi)

**Tanggal:** 2026-07-01 (sesi lanjutan, setelah revisi 4 item di atas)
**Konteks:** Setelah 4 perbaikan di atas diterapkan, user melaporkan 2 bug visual baru saat pengujian manual lintas-tema. Investigasi menemukan 1 bug ketiga tambahan yang belum dilaporkan. Ketiganya **BUKAN bagian dari 32 item checklist audit awal** — diberi penomoran terpisah (5, 6, 7) agar status "32/32 Full" di atas tetap merepresentasikan hasil audit aslinya secara akurat.

### 5. Regresi Warna Dropdown Submenu Navigasi (`.sm-clean`)

**Temuan:** Dropdown submenu navigasi (klik item seperti "PROFIL") menampilkan biru pudar generik (`#386fa6`) di ketiga tema, alih-alih warna khas tema masing-masing.

**Root cause:** Selector `.sm-clean` / `.sm-clean ul` / `.sm-clean ul a` didefinisikan di DUA tempat dengan spesifisitas CSS identik (2 class selector) — di `style.css` tema (warna tema) dan di `assets/plugins/jquery.smartmenus/sm-clean.css` (warna default plugin). Saat spesifisitas sama, cascade order menentukan pemenang. Dikonfirmasi via perbandingan terhadap backup asli (`D:\Proposal Dan Skripsi\WEB SEKOLAH SMAN 4 BENGKALIS\sma4bengkalis.sch.id`): pada backup, `style.css` tema dimuat PALING TERAKHIR di `<head>` (setelah smartmenus CSS) sehingga tema menang. Pada versi kerja saat ini, sebagai bagian optimasi Lighthouse "eliminate render-blocking resources", `style.css` tema dipindah ke AWAL `<head>` sementara smartmenus CSS (dan plugin lain: font-awesome, toastr, datetimepicker, magnific-popup) digeser ke dekat `</body>` — akibatnya plugin yang dimuat terakhir sekarang menang cascade. Isi `sm-clean.css` sendiri tidak berubah (dikonfirmasi diff), murni soal urutan muat.

**Perbaikan:** Menaikkan spesifisitas selector tema dengan mengualifikasinya memakai `#main-menu` (ID yang sudah melekat pada `<ul id="main-menu" class="sm sm-clean">` di ketiga `index.php`) — **BUKAN** membalik urutan `<link>`, supaya optimasi render-blocking yang sudah diaudit Lighthouse tetap 100% utuh.

**`views/themes/{sky_light,blue_sky,green_land}/style.css` (baris ~44-57):**
```diff
- .sm-clean {
-    background: <warna-topbar-tema>;
- }
- .sm-clean ul {
-    background: <warna-submenu-tema>;
- }
- .sm-clean ul a {
-    color: #fff;
- }
- .sm-clean ul a:hover, .sm-clean ul a:focus, .sm-clean ul a:active, .sm-clean ul a.highlighted {
-    background: <warna-hover-tema>;
-    color: #fff;
- }
+ #main-menu.sm-clean {
+    background: <warna-topbar-tema>;
+ }
+ #main-menu.sm-clean ul {
+    background: <warna-submenu-tema>;
+ }
+ #main-menu.sm-clean ul a {
+    color: #fff;
+ }
+ #main-menu.sm-clean ul a:hover, #main-menu.sm-clean ul a:focus, #main-menu.sm-clean ul a:active, #main-menu.sm-clean ul a.highlighted {
+    background: <warna-hover-tema>;
+    color: #fff;
+ }
```
Nilai warna: sky_light (`#0f6fc7`/`#014585`/`#0f6fc7`), blue_sky (`#ff5a2c`/`#111b51`/`#ff5a2c`), green_land (`#224820`/`#32642d`/`#224820`) — topbar/submenu/hover.

**Dampak:** ID selector (bobot 100) selalu mengalahkan class (bobot 10), tidak peduli urutan pemuatan — fix ini *immune* terhadap urutan `<link>` dan **nol risiko terhadap skor Lighthouse** (tidak ada resource dipindah, tidak ada request baru).

### 6. Regresi Warna Toast Notification (`toastr`)

**Temuan:** Bug dengan mekanisme identik ke item #5, ditemukan saat investigasi (belum dilaporkan user sebelum diinfokan). Notifikasi pop-up (sukses/error/info/warning) kehilangan warna kustom sekolah (`#00cb18`/`#ef5137`/`#4b8df8`/`#ffb848`), kalah cascade oleh warna default plugin toastr (`#51a351` dkk di `assets/plugins/toastr/toastr.css`), karena `.toast-success` dkk berspesifisitas sama (1 class) di kedua sisi, dan `toastr.css` juga ikut digeser ke bawah `</body>`.

**Perbaikan:** Pola sama — kualifikasi dengan `#toast-container` (ID yang dibuat otomatis oleh library toastr.js, dikonfirmasi via `containerId:"toast-container"` di `assets/js/frontend.min.js`).

**`views/themes/{sky_light,blue_sky,green_land}/style.css` (sky_light baris 342-361, blue_sky/green_land baris 338-357; warna identik di ketiga tema):**
```diff
- .toast { background-color: #030303; }
- .toast-success { background-color: #00cb18; }
- .toast-error { background-color: #ef5137; }
- .toast-info { background-color: #4b8df8; }
- .toast-warning { background-color: #ffb848; }
+ #toast-container .toast { background-color: #030303; }
+ #toast-container .toast-success { background-color: #00cb18; }
+ #toast-container .toast-error { background-color: #ef5137; }
+ #toast-container .toast-info { background-color: #4b8df8; }
+ #toast-container .toast-warning { background-color: #ffb848; }
```
(`.toast-title, .toast-message` tidak diubah — tidak ada bentrok properti dengan plugin.)

**Dampak:** Sama seperti #5 — nol risiko Lighthouse, fix permanen terlepas urutan loading.

### 7. Bug Kritis: Layout Kartu Berita `blue_sky` Rusak (Tag `<div>` Tidak Ditutup Benar)

**Temuan:** User melaporkan tampilan tema `blue_sky` "hancur"/"melebar kemana-mana" — dikonfirmasi via screenshot: kartu "Tulisan Terbaru" di beranda menampilkan foto menyusut kecil & center dengan ruang kosong besar di kiri-kanan, teks di bawahnya melebar penuh (seharusnya foto-kiri + teks-kanan sejajar, seperti `sky_light`).

**Root cause:** `views/themes/blue_sky/home.php` baris 10 — `<div class="col-md-5 post-thumb">` ditutup dengan `</div>` PERSIS setelah dibuka (div kosong), sehingga blok `<picture>...</picture>` (foto berita) jatuh menjadi anak langsung dari `.row`, bukan di dalam kolom Bootstrap `.col-md-5`. Elemen `<picture>` tanpa class `col-*` tidak ikut sistem grid, hanya jadi flex-item polos yang menyusut mengikuti ukuran kontennya. Closing tag `</div>` yang sudah ada di baris 19 (dimaksudkan untuk `.col-md-5`) jadi yatim/tidak berpasangan.

Dikonfirmasi **BUKAN** bug sistemik maupun akibat sesi revisi manapun (`home.php` tidak pernah tersentuh edit sebelum sesi ini):
- `views/themes/green_land/home.php` baris 10 — struktur BENAR (identik `sky_light`). Bug spesifik hanya di `blue_sky`.
- `views/themes/blue_sky/loop-posts.php` (dipakai halaman kategori/tag) — struktur BENAR, tidak kena bug ini.
- Section "Video Terbaru" di halaman yang sama (grid `.row > .col-md-6`, tanpa nesting `.card`) tampil normal — membuktikan sistem grid Bootstrap sendiri sehat; ini murni typo HTML manual di satu file.

**Perbaikan:**

**`views/themes/blue_sky/home.php` (baris 10):**
```diff
- <div class="col-md-5 post-thumb"></div>
+ <div class="col-md-5 post-thumb">
```
(div sekarang tetap terbuka, otomatis ditutup oleh `</div>` yang sudah ada di baris 19)

**Sekaligus, konsistensi kosmetik minor** (baris 16, ditemukan saat investigasi: `blue_sky` dan `green_land` sama-sama kehilangan class `card-img` yang ada di `sky_light` — tidak menyebabkan bug layout karena CSS custom `picture img{width:100%}` sudah menutupinya, tapi dirapikan untuk konsistensi penuh dengan template acuan):
```diff
- <img src="..." class="rounded-0" alt="..." loading="lazy" decoding="async">
+ <img src="..." class="card-img rounded-0" alt="..." loading="lazy" decoding="async">
```
Diterapkan di `views/themes/blue_sky/home.php` dan `views/themes/green_land/home.php`.

**Dampak:** Kartu berita "Tulisan Terbaru" di beranda `blue_sky` kembali menampilkan layout foto-kiri/teks-kanan yang benar, sejajar dengan `sky_light` dan `green_land`.

### 8. Tombol Search/Download: Ikon Terpisah dari Latar Tombol (`</a>` menutup terlalu awal)

**Temuan:** User melaporkan tombol search (ikon kaca pembesar) pada kartu berita di `green_land` & `blue_sky` tampil dengan latar warna (kotak) TERPISAH dari ikonnya.

**Root cause:** Tag `<a class="btn action-button">` ditutup `</a>` sebelum `<i class="fa fa-search">`, sehingga tombol (latar warna) jadi kosong dan ikon jatuh di LUAR tombol, plus ada `</a>` liar (stray). Contoh malformed vs `sky_light` yang benar:
```diff
- <a ... aria-label="..."></a>
- <i class="fa fa-search"></i></a>     (ikon di luar tombol + </a> liar)
+ <a ... aria-label="...">
+ <i class="fa fa-search"></i></a>     (ikon di dalam tombol — sama seperti sky_light)
```
Ditemukan di: `green_land/home.php`, `blue_sky/home.php`, `green_land/opening-speech.php`, `blue_sky/opening-speech.php`, dan (tombol download) `green_land/loop-files.php`. Versi `sky_light` semuanya sudah benar (ikon di dalam `<a>`). Versi AJAX/JS (`loop-posts.php`) sudah benar di semua tema.

**Dampak:** Ikon kembali menyatu di dalam tombol berlatar warna, sama seperti `sky_light`.

### 9. Footer Berantakan — AKAR MASALAH SEBENARNYA: Tag `<a>` Banner Iklan Tidak Ditutup di `sidebar.php`

> **Catatan proses (jujur untuk skripsi):** Diagnosis PERTAMA untuk bug ini KELIRU. Sempat diduga penyebabnya CSS `.page-title:after` yang tidak ter-anchor (lihat "Diagnosis keliru" di bawah). Setelah perbaikan CSS itu ternyata footer TETAP berantakan, dilakukan **inspeksi DOM langsung di browser** (render nyata via PHP built-in server + DevTools) yang mengungkap penyebab sesungguhnya. Ini contoh bagus untuk bab pembahasan: analisis statis (baca kode) tidak selalu cukup — verifikasi render nyata kadang wajib.

**Temuan:** Footer `green_land` & `blue_sky` tampil berantakan: kolom "Ikuti Kami" turun ke baris bawah (jadi 2 kolom + 1 kolom), dan muncul "kotak kosong" di area Tags. `sky_light` normal (3 kolom sejajar). Yang membingungkan: HTML `<footer>` dan CSS footer **identik byte-per-byte** di ketiga tema (dibuktikan via `diff`).

**Root cause (dibuktikan via inspeksi DOM browser):** Saat merender footer, anak PERTAMA dari `.row` footer ternyata adalah tag `<a href="https://www.ruangguru.com/" title="Ruang Guru">` yang **membungkus kolom footer pertama** (lebar 672px, mendorong kolom lain wrap). Anchor ini berasal dari **banner "Iklan" di `sidebar.php` yang tag `<a>`-nya TIDAK DITUTUP** (`</a>` hilang):

```php
// green_land/sidebar.php & blue_sky/sidebar.php — SEBELUM (SALAH):
<a href="<?=$row->link_url?>" title="<?=$row->link_title?>">
    <picture> ... <img ...> </picture>
    <!--End Code baru untuk format webp-->
<?php } ?>   // ← </a> TIDAK ADA di sini
```

Karena `<a>` (elemen *formatting*) tidak ditutup, parser HTML5 browser menjalankan *adoption agency algorithm*: anchor yang menggantung "di-rekonstruksi" di blok-blok berikutnya sampai ke `<footer>`, membungkus konten footer dan merusak grid. `sky_light/sidebar.php` PUNYA `</a>`-nya (baris 142), makanya footer sky_light normal. Ini murni **bug HTML (tag tidak seimbang) di `sidebar.php`**, bukan CSS — itulah mengapa semua perbaikan CSS sebelumnya tidak berpengaruh.

**Perbaikan:** tambahkan `</a>` yang hilang setelah `</picture>` banner, di dalam loop `foreach` (agar tiap banner tertutup rapi), menyamakan `sky_light`:
```diff
                 </picture>
                 <!--End Code baru untuk format webp-->
+                </a>
         <?php } ?>
```
Diterapkan di `views/themes/green_land/sidebar.php` & `views/themes/blue_sky/sidebar.php`.

**Verifikasi (render nyata):** setelah fix, `footer .row` berisi tepat 3 anak `div.col-md-4` (masing-masing 380px, semua di baris/`y` sama) — anchor liar hilang, layout 3 kolom pulih. Anchor `<a>`/`</a>` di kedua `sidebar.php` kini seimbang (6/6).

**Diagnosis keliru (didokumentasikan untuk transparansi, TETAP dipertahankan sebagai perbaikan minor terpisah):** `.page-title` di `green_land`/`blue_sky` tidak punya `position: relative` dan `.page-title:after` tidak punya `left: 0` (sky_light punya). Ditambahkan agar konsisten dengan sky_light — ini merapikan *anchoring* garis-bawah dekoratif judul, tapi **BUKAN** penyebab footer berantakan. Perubahan ini tidak berbahaya dan dipertahankan.
```diff
  .page-title { ...
+    position: relative; /* anchor untuk :after (konsistensi dgn sky_light) */
  }
  .page-title:after { ... position: absolute;
+    left: 0;
  }
```

### 10. Nesting Social Icon Footer Terbalik (`<a><i></a></i>`)

**Temuan (belum terlihat, future-proofing):** Ikon media sosial di footer `green_land`/`blue_sky` memakai nesting terbalik `<a href><i ...></a></i>` (tag `</a>` menutup sebelum `</i>`), berbeda dari `sky_light` yang benar `<a href><i ...></i></a>`.

**Catatan:** Saat ini TIDAK terlihat karena link medsos sekolah masih kosong (blok PHP `if(__session('facebook'))` dst tidak render). Namun bila sekolah mengisi link medsos nanti, nesting terbalik ini bisa memicu *adoption agency algorithm* browser dan merusak layout footer. Diperbaiki preventif (4 ikon × 2 tema) agar konsisten dengan `sky_light`.

### 11. Cursor Zoom Muncul di Banner "Iklan" (semua tema)

**Temuan:** Saat kursor diarahkan ke banner "Iklan" (sidebar), muncul cursor `zoom-in` seolah gambar bisa diperbesar — padahal banner dibungkus `<a href>` (link), yang oleh JS lightbox memang DIKECUALIKAN dari klik-zoom (`!target.closest('a')`). Jadi cursor menyesatkan.

**Root cause:** Aturan `.content img { cursor: zoom-in }` berlaku ke SEMUA gambar dalam `.content`, termasuk banner (yang ada di sidebar, masih dalam `.content`). Logo sudah dikecualikan (`header img`, `.navbar-brand img` → default), tapi banner belum.

**Perbaikan (ketiga tema):** menambah aturan yang menyelaraskan cursor dengan perilaku klik — gambar di dalam link tidak menampilkan cursor zoom:
```css
.content a img {
    cursor: pointer !important;   /* banner = link, bukan untuk zoom */
}
```
Album cover di "Foto Terbaru"/galeri TIDAK terpengaruh (tidak dibungkus `<a>`, tetap bisa zoom).

### 12. "Foto tidak ditemukan" saat klik Search di "Foto Terbaru"/"Galeri Foto" — BUKAN Bug Kode (Masalah Data)

**Temuan:** Klik tombol search pada album memunculkan popup "Photo tidak ditemukan", padahal cover album terlihat.

**Investigasi (bukan bug kode — jangan diperbaiki di kode):**
- Tombol memanggil `photo_preview(id)` → AJAX ke `public/gallery_photos/preview` → `M_photos::get_photos(album_id)` → jika `count == 0` tampilkan "Photo tidak ditemukan".
- Diuji langsung: `POST /public/gallery_photos/preview` untuk album id 1 & 2 → `{"count":0,"items":[]}`.
- Query database: tabel `photos` **KOSONG (0 baris)**. Folder `media_library/albums/large|medium|thumbnail` juga kosong; yang ada hanya 2 file **cover** album di root `media_library/albums/`.
- Artinya: album hanya punya COVER (`albums.album_cover`), belum ada FOTO isi album (`photos`). Cover yang terlihat di homepage bisa di-zoom lewat lightbox (gambar tunggal), tapi galeri isinya memang kosong.

**Kesimpulan:** Perilaku "Photo tidak ditemukan" **sudah benar** — kode tidak salah. Ini masalah konten: admin perlu meng-upload foto ke dalam album via panel admin (menu Galeri/Album → tambah foto). Tidak ada perubahan kode yang dilakukan untuk poin ini.

> Catatan minor lain (tidak diubah, informasi saja): `index.php` punya satu `</div>` berlebih di blok slider yang **sudah ada sejak template asli dan identik di ketiga tema** (`sky_light` pun demikian, dan tetap tampil normal). Karena bukan pembeda antar-tema dan berpotensi berefek samping bila diutak-atik, dibiarkan apa adanya.

---

## Daftar Lengkap File yang Diubah

| File | Perubahan |
|------|-----------|
| `views/themes/blue_sky/index.php` | + class `main-slider-img` (#8); class skip-link (#22) |
| `views/themes/green_land/index.php` | + class `main-slider-img` (#8); class skip-link (#22) |
| `views/themes/sky_light/index.php` | class skip-link (#22) |
| `views/themes/blue_sky/style.css` | `.quote-title` color #000 (#21); + blok `.skip-link` (#22) |
| `views/themes/green_land/style.css` | `.quote-title` color #000 (#21); + blok `.skip-link` (#22) |
| `application/controllers/public/Student_directory.php` | comment `identity_number` di response JSON (#29) |
| `views/themes/sky_light/loop-students.php` | + komentar dokumentasi NIS (#29) |
| `views/themes/blue_sky/loop-students.php` | + komentar dokumentasi NIS (#29) |
| `views/themes/green_land/loop-students.php` | + komentar dokumentasi NIS (#29) |
| `views/themes/sky_light/style.css` | kualifikasi `#main-menu`/`#toast-container` (#5, #6) |
| `views/themes/blue_sky/style.css` | kualifikasi `#main-menu`/`#toast-container` (#5, #6) *(sudah disentuh #21/#22 di atas)* |
| `views/themes/green_land/style.css` | kualifikasi `#main-menu`/`#toast-container` (#5, #6) *(sudah disentuh #21/#22 di atas)* |
| `views/themes/blue_sky/home.php` | fix div tidak tertutup + `card-img` (#7); fix tombol search (#8) |
| `views/themes/green_land/home.php` | + `card-img` konsistensi (#7); fix tombol search (#8) |
| `views/themes/blue_sky/opening-speech.php` | fix tombol search (#8) |
| `views/themes/green_land/opening-speech.php` | fix tombol search (#8) |
| `views/themes/green_land/loop-files.php` | fix tombol download (#8) |
| `views/themes/blue_sky/style.css` | `.page-title` position relative + `:after` left:0 (#9); `.content a img` cursor (#11) |
| `views/themes/green_land/style.css` | `.page-title` position relative + `:after` left:0 (#9); `.content a img` cursor (#11) |
| `views/themes/blue_sky/index.php` | fix nesting social icon footer (#10) |
| `views/themes/green_land/index.php` | fix nesting social icon footer (#10) |
| `views/themes/sky_light/style.css` | `.content a img` cursor (#11) |
| `views/themes/blue_sky/sidebar.php` | **tambah `</a>` banner yang hilang — AKAR footer berantakan (#9)** |
| `views/themes/green_land/sidebar.php` | **tambah `</a>` banner yang hilang — AKAR footer berantakan (#9)** |

**Total: 9 file untuk item #8-#29, + tambahan untuk regresi #5-#12. 0 file baru dibuat, 0 fitur dihapus. Endpoint/controller galeri (#12) TIDAK diubah — itu masalah data, bukan kode.**

---

## Bahan untuk Revisi Bab Skripsi

Poin-poin berikut layak ditambahkan/dikoreksi di bab metodologi, hasil, atau pembahasan skripsi:

1. **Koreksi versi framework**: sebutkan CodeIgniter 3 (bukan 4) — cek penamaan di bab profil sistem/objek penelitian.
2. **Temuan konsistensi lintas tema sebagai bagian dari metodologi QA**: skripsi bisa menonjolkan bahwa optimasi *tidak cukup* diverifikasi di satu tema saja — audit lintas-tema (3 tema aktif) menemukan 4 dari 32 klaim optimasi (12,5%) hanya diterapkan parsial. Ini bisa jadi poin diskusi soal pentingnya *regression testing* saat sistem memiliki multi-tema.
3. **Studi kasus kontras warna (#21)** cocok dimasukkan sebagai contoh konkret temuan Lighthouse Accessibility audit dengan perhitungan rasio kontras WCAG (angka 1.71:1 vs syarat 4.5:1 adalah contoh yang kuat secara kuantitatif untuk bab hasil).
4. **Temuan keamanan/privasi di #29 lebih signifikan dari klaim awal**: ini bagus untuk memperkaya bab pembahasan — bahwa "data tidak tampil di UI" tidak sama dengan "data tidak bocor", karena response API AJAX tetap bisa diinspeksi. Ini contoh baik untuk membahas *defense in depth* / prinsip *least data exposure* di konteks keamanan aplikasi web sekolah yang menangani data pribadi siswa (relevan dengan UU PDP No. 27/2022).
5. **Item #8 dan #22** adalah contoh *dead CSS* (rule ditulis tapi class tidak pernah dipasang di HTML) — bisa jadi poin pembahasan soal pentingnya cross-check CSS-HTML saat menerapkan optimasi ke banyak file/tema secara manual tanpa build tool/linter otomatis.
6. Jika skripsi menyertakan tabel "32 item checklist", tabel tersebut sebaiknya diperbarui menjadi **32/32 Full** pasca revisi ini, dengan catatan kaki bahwa 4 item sempat parsial dan diperbaiki pada [tanggal revisi], merujuk dokumen ini sebagai lampiran.
7. **Studi kasus regresi #5/#6 (dropdown & toastr) sangat kuat untuk bab pembahasan**: membuktikan optimasi Lighthouse (memindah resource CSS agar tidak render-blocking) bisa punya efek samping tak terduga pada CSS cascade/specificity jika tidak diverifikasi visual lintas-tema — dan solusinya (menaikkan spesifisitas via ID selector, bukan membalik urutan loading) adalah trade-off yang mempertahankan skor performa sambil memperbaiki regresi visual. Cocok untuk mengilustrasikan bahwa "audit Lighthouse lolos" tidak otomatis berarti "tidak ada regresi visual" — perlu QA manual pelengkap.
8. **Regresi #7 (bug HTML `blue_sky/home.php`) adalah pengingat metodologis penting**: bug ini murni human-error tag HTML yang tertutup di posisi salah, TIDAK terdeteksi oleh Lighthouse maupun analisis statis apa pun (dua agent analisis CSS/brace-counting independen sempat tidak menemukan apa-apa sebelum akhirnya ditemukan lewat perbandingan HTML manual). Bagus untuk menekankan di bab keterbatasan/saran: audit otomatis (Lighthouse) mengukur performa & aksesibilitas, bukan korektnesa struktural HTML — verifikasi visual manual lintas-tema tetap wajib sebagai pelengkap.

---

## Status Akhir (Pasca Revisi)

| Kategori | Jumlah |
|----------|--------|
| ✅ Full (konsisten di 3 tema, dari 32 item checklist audit awal) | **32 / 32** |
| ⚠️ Parsial (dari 32 item checklist audit awal) | 0 |
| ❌ Tidak ditemukan (dari 32 item checklist audit awal) | 0 |
| 🐛 Regresi/bug ditemukan & diperbaiki pasca-revisi (di luar 32 item) | 7 (#5 dropdown, #6 toastr, #7 layout blue_sky, #8 tombol search/download, #9 footer page-title, #10 nesting social icon, #11 cursor banner) |
| 📋 Temuan non-kode (masalah data, tidak diperbaiki di kode) | 1 (#12 galeri kosong — tabel `photos` tidak berisi foto) |

Seluruh 32 item klaim optimasi awal terverifikasi diterapkan penuh dan konsisten di ketiga tema (`sky_light`, `blue_sky`, `green_land`). Tujuh regresi/bug tampilan tambahan yang ditemukan setelah revisi 32-item juga sudah diperbaiki per tanggal dokumen ini. Satu temuan (#12) adalah masalah konten/data (album belum berisi foto), bukan bug kode.
