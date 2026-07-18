# Laporan Implementasi Perbaikan dan Penyempurnaan Feed

Tanggal implementasi dan verifikasi: **16 Juli 2026**

## 1. Ringkasan

Endpoint `/feed` sebelumnya menghasilkan XML yang valid, tetapi browser menampilkan kode XML mentah. Implementasi awal perbaikan menggunakan transformasi XSL di browser. Pengujian pengguna kemudian membuktikan bahwa Chrome yang digunakan tidak menerapkan XSL tersebut.

Kondisi ini sejalan dengan penghentian bertahap XSLT oleh Chromium. Chrome telah mendepresiasi XSLT sejak versi 143, beberapa kanal pengujian mulai menonaktifkannya sejak versi 145, dan penghapusan pada kanal Stable direncanakan untuk versi 158. Rujukan resmi: [Removing XSLT for a more secure browser](https://developer.chrome.com/docs/web-platform/deprecating-xslt).

Solusi final tidak lagi bergantung pada XSLT untuk tampilan pengguna. Endpoint `/feed` memakai content negotiation:

- navigasi browser menerima HTML yang sudah dirender server;
- aplikasi RSS tetap menerima XML RSS 2.0;
- parameter `/feed?format=rss` menyediakan XML secara eksplisit.

Perubahan feed berada di luar theme utama. Tidak ada atribut atau kode Lighthouse pada halaman utama yang dihapus, dan tidak ada file/folder bernama `old` yang diubah.

## 2. Masalah yang ditemukan

Audit dan pengujian menemukan kondisi berikut:

1. response awal XML tidak memiliki tampilan untuk browser;
2. MIME type awal masih `text/xml`, bukan `application/rss+xml`;
3. judul channel memakai nilai `website`, bukan nama sekolah;
4. bahasa ditulis `en-en`, walaupun konten berbahasa Indonesia;
5. `<channel><link>` menunjuk ke `/feed`, bukan homepage;
6. `pubDate` memakai format database, bukan RFC 822/RSS;
7. belum ada atom self link, `lastBuildDate`, TTL, dan GUID permalink eksplisit;
8. metadata belum di-escape secara konsisten;
9. deskripsi memakai CDATA mentah;
10. belum ada pengujian khusus struktur RSS;
11. XSLT sisi klien tidak dapat menjadi solusi jangka panjang karena dukungannya sedang dihentikan browser utama.

## 3. Perubahan per file

### 3.1 Controller feed

File: `application/controllers/public/Feed.php`

- Judul feed menggunakan `school_name`, dengan `website` sebagai fallback.
- URL feed menggunakan `site_url('feed')` dan homepage menggunakan `base_url()`.
- Bahasa diubah menjadi `id-ID`.
- Email editor hanya diterbitkan bila valid.
- Data post dinormalisasi menjadi struktur item khusus feed.
- `pubDate` dan `lastBuildDate` menggunakan `DATE_RSS`.
- Nilai ISO 8601 disediakan untuk atribut HTML `<time datetime>`.
- Isi artikel dibersihkan menjadi plain text dan dibatasi 240 karakter.
- Karakter yang tidak valid menurut XML 1.0 dibuang.
- XML menggunakan `application/rss+xml; charset=utf-8`.
- Cache ditetapkan `public, max-age=900`.
- Permintaan dengan `Accept: text/html` menerima view HTML.
- Permintaan dengan `Accept: application/rss+xml`, `application/xml`, atau tanpa preferensi HTML tetap menerima XML.
- `?format=rss` dan `?format=xml` memaksa XML; `?format=html` memaksa HTML.
- Kedua representasi mengirim `Vary: Accept` agar cache/proxy tidak mencampur HTML dan XML.
- Respons HTML mengirim HTTP `Link` menuju URL RSS eksplisit.

### 3.2 Template RSS

File: `views/feed.php`

- Deklarasi XML berada pada byte pertama response.
- Semua nilai dinamis menggunakan escaping XML.
- Namespace hanya mempertahankan `atom` dan `dc` yang digunakan.
- Channel memiliki homepage link, atom self link, bahasa, `lastBuildDate`, copyright, generator, TTL, dan managing editor tervalidasi.
- GUID item memiliki `isPermaLink="true"`.
- Deskripsi item menggunakan XML text aman, bukan CDATA mentah.
- Deklarasi XSL tetap tersedia hanya sebagai progressive enhancement untuk browser lama.

### 3.3 Tampilan HTML browser

File baru: `views/feed_browser.php`

- Dirender di server sehingga tidak bergantung pada XSLT, JavaScript, extension, flag, atau versi browser.
- Menampilkan identitas sekolah, deskripsi, homepage, petunjuk RSS, URL XML, daftar artikel, tanggal, dan ringkasan.
- Menggunakan HTML semantik `header`, `main`, `aside`, `section`, `article`, `time`, dan `footer`.
- Memiliki skip link, focus indicator, warna berkontras, viewport responsif, dan dukungan `prefers-reduced-motion`.
- Semua konten dinamis di-escape dengan `ENT_QUOTES | ENT_HTML5`.
- Elemen `<time>` menggunakan ISO 8601 pada atribut `datetime`.
- Metadata `noindex, follow` mencegah halaman daftar feed bersaing dengan artikel pada indeks pencarian.
- Tidak menggunakan gambar, JavaScript, font eksternal, atau dependency pihak ketiga.

### 3.4 Stylesheet XSL kompatibilitas lama

File: `assets/feed.xsl`

- Tetap tersedia untuk browser lama yang masih mendukung XSLT.
- Tidak lagi menjadi ketergantungan tampilan utama `/feed`.
- RSS reader tetap membaca XML dan mengabaikan presentasi XSL.

### 3.5 Pengujian otomatis

File: `tests/FeedTest.php`

Pengujian mencakup:

- XML declaration pada byte pertama;
- XML well-formed dan RSS 2.0;
- escaping metadata dan isi artikel;
- homepage, bahasa, tanggal, atom self URL, MIME, TTL, dan GUID;
- keberadaan, validitas, dan kompilasi XSL;
- validitas view HTML server-side;
- escaping serta jumlah artikel pada HTML;
- URL alternate RSS dan petunjuk berlangganan;
- ISO 8601 pada elemen `<time>`;
- metadata robot pada tampilan browser.

## 4. Struktur hasil akhir

```text
/feed
  Accept: text/html
    -> HTML responsif dari server

  Accept: application/rss+xml atau non-HTML
    -> XML RSS 2.0

/feed?format=rss
  -> XML RSS 2.0 secara eksplisit

/assets/feed.xsl
  -> progressive enhancement untuk browser lama
```

## 5. Bukti verifikasi

### Pengujian otomatis

- `php tests/FeedTest.php` -> **PASS: 30 assertions**.
- `php tests/WebpCriticalTest.php` -> **PASS: 106 assertions**.
- PHP lint untuk controller, kedua view, dan test feed -> **PASS**.
- XSL tetap valid dan dapat dikompilasi oleh processor yang mendukungnya.
- View HTML dapat diparsing sebagai DOM dan seluruh artikel terdeteksi.

### Response aktual localhost

- `/feed` dengan header browser -> HTTP **200**, `text/html; charset=utf-8`.
- `/feed` dengan header RSS -> HTTP **200**, `application/rss+xml; charset=utf-8`.
- `/feed?format=rss` dengan header browser -> HTTP **200**, `application/rss+xml; charset=utf-8`.
- Kedua representasi -> `Cache-Control: public, max-age=900` dan `Vary: Accept`.
- Respons HTML -> memiliki HTTP `Link` alternate menuju `/feed?format=rss`.
- XML declaration berada pada karakter pertama.
- XML well-formed dan memiliki 10 item artikel.
- Judul feed `SMAN 4 Bengkalis` dan bahasa `id-ID`.
- Contoh `pubDate`: `Wed, 23 Jul 2025 15:53:47 +0700`.

Browser pengujian bawaan Codex memblokir domain lokal `.test` dengan `ERR_BLOCKED_BY_CLIENT`. Karena itu, verifikasi dua representasi dilakukan melalui request HTTP aktual dengan simulasi header `Accept` browser dan RSS reader, ditambah parsing DOM otomatis untuk HTML dan XML. Screenshot pengguna menjadi bukti bahwa XSLT sisi klien tidak dapat diandalkan; kondisi tersebut kini tidak memengaruhi tampilan karena HTML dirender server.

## 6. Dampak terhadap Lighthouse dan halaman utama

- Tidak ada file theme yang diubah pada penyempurnaan fallback ini.
- Tidak ada perubahan pada `alt`, `aria-label`, `loading`, `decoding`, `fetchpriority`, dimensi gambar, facade video, atau resource halaman utama.
- Halaman utama tidak memuat CSS feed; style hanya terdapat pada response HTML `/feed`.
- Feed tidak memuat JavaScript, gambar, font, atau resource eksternal.
- Cache 15 menit mengurangi query dan rendering berulang.
- Content negotiation hanya dijalankan ketika endpoint `/feed` diminta.

Dengan demikian, perubahan ini tidak menambah beban pada halaman yang menjadi objek pengujian Lighthouse dalam skripsi.

## 7. Kesimpulan

Bagian feed telah diperbaiki dengan solusi yang tidak bergantung pada XSLT browser. Navigasi manusia memperoleh HTML yang rapi, sedangkan RSS reader tetap memperoleh XML standar. Struktur feed lebih aman terhadap karakter XML, responsif, aksesibel, tahan perubahan dukungan browser, dan dilindungi pengujian otomatis.
