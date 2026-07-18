<?php

$testRoot = rtrim(sys_get_temp_dir(), '/\\').DIRECTORY_SEPARATOR.'sma4-webp-critical-'.getmypid();
if (is_dir($testRoot)) removeTree($testRoot);
mkdir($testRoot, 0755, TRUE);

define('BASEPATH', __DIR__.DIRECTORY_SEPARATOR);
define('APPPATH', dirname(__DIR__).DIRECTORY_SEPARATOR.'application'.DIRECTORY_SEPARATOR);
define('FCPATH', $testRoot.DIRECTORY_SEPARATOR);

$testBaseUrl = 'https://test.local/';
function log_message($level, $message) {}
function base_url($path = '') {
	global $testBaseUrl;
	return rtrim($testBaseUrl, '/').'/'.ltrim($path, '/');
}

require APPPATH.'libraries'.DIRECTORY_SEPARATOR.'Image_asset.php';
require APPPATH.'helpers'.DIRECTORY_SEPARATOR.'image_helper.php';

$assertions = 0;
$asset = new Image_asset();

try {
	assertSame('jpg|jpeg|png|gif|webp', $asset->allowed_types(), 'Daftar tipe upload');

	$formats = array('jpg', 'jpeg', 'png', 'gif', 'webp');
	foreach ($formats as $format) {
		$source = $testRoot.DIRECTORY_SEPARATOR.'source-'.$format.'.'.$format;
		createFixture($source, $format);
		$destination = $testRoot.DIRECTORY_SEPARATOR.'output'.DIRECTORY_SEPARATOR.'image-'.$format.'.'.$format;

		$ok = $asset->process($source, array(array(
			'path' => $destination,
			'width' => 80,
			'height' => 40,
			'maintain_ratio' => FALSE
		)));

		assertTrue($ok, 'Proses format '.$format.' harus berhasil: '.$asset->last_error());
		assertImage($destination, 80, 40, 'Hasil utama '.$format);

		$webp = $asset->webp_path($destination);
		assertTrue(is_file($webp), 'WebP hasil '.$format.' harus tersedia');
		assertSame('image/webp', getimagesize($webp)['mime'], 'MIME WebP hasil '.$format);
		if ($format === 'webp') assertSame($destination, $webp, 'Input WebP tidak membuat nama duplikat');
	}

	$ratioSource = $testRoot.DIRECTORY_SEPARATOR.'ratio.png';
	createFixture($ratioSource, 'png', 200, 100);
	$ratioDestination = $testRoot.DIRECTORY_SEPARATOR.'ratio-output.png';
	assertTrue($asset->process($ratioSource, array(array(
		'path' => $ratioDestination,
		'width' => 100,
		'height' => 100,
		'maintain_ratio' => TRUE
	))), 'Resize maintain_ratio harus berhasil');
	assertImage($ratioDestination, 100, 50, 'Rasio gambar harus dipertahankan');

	$editorSource = $testRoot.DIRECTORY_SEPARATOR.'editor-source.jpg';
	createFixture($editorSource, 'jpg', 240, 135);
	$editorSourceHash = hash_file('sha256', $editorSource);
	assertTrue($asset->create_webp_sibling($editorSource), 'WebP sibling TinyMCE harus berhasil dibuat');
	assertSame($editorSourceHash, hash_file('sha256', $editorSource), 'Pembuatan WebP TinyMCE tidak boleh menulis ulang fallback asli');
	assertImage($asset->webp_path($editorSource), 240, 135, 'WebP sibling TinyMCE');
	$editorDirectWebp = $testRoot.DIRECTORY_SEPARATOR.'editor-direct.webp';
	createFixture($editorDirectWebp, 'webp', 90, 60);
	assertTrue($asset->create_webp_sibling($editorDirectWebp), 'Upload WebP TinyMCE langsung harus tervalidasi');
	assertSame($editorDirectWebp, $asset->webp_path($editorDirectWebp), 'Upload WebP langsung tidak boleh membuat nama turunan');
	$editorStaticGif = $testRoot.DIRECTORY_SEPARATOR.'editor-static.gif';
	createFixture($editorStaticGif, 'gif', 40, 30);
	assertTrue($asset->create_webp_sibling($editorStaticGif), 'GIF statis TinyMCE harus mendapat WebP sibling: '.$asset->last_error());
	assertTrue(is_file($asset->webp_path($editorStaticGif)), 'WebP untuk GIF statis harus tersedia');
	$editorAnimatedGif = $testRoot.DIRECTORY_SEPARATOR.'editor-animated.gif';
	createAnimatedGifFixture($editorAnimatedGif);
	assertTrue($asset->create_webp_sibling($editorAnimatedGif), 'GIF animasi TinyMCE harus tetap diterima');
	assertFalse(is_file($asset->webp_path($editorAnimatedGif)), 'GIF animasi tidak boleh diganti WebP statis yang kehilangan frame');

	$invalid = $testRoot.DIRECTORY_SEPARATOR.'invalid.jpg';
	file_put_contents($invalid, 'not-an-image');
	$invalidDestination = $testRoot.DIRECTORY_SEPARATOR.'invalid-output.jpg';
	assertFalse($asset->process($invalid, array(array(
		'path' => $invalidDestination,
		'width' => 10,
		'height' => 10,
		'maintain_ratio' => FALSE
	))), 'File non-gambar harus ditolak');
	assertFalse(is_file($invalidDestination), 'File gagal tidak boleh dikomit');

	$atomicSource = $testRoot.DIRECTORY_SEPARATOR.'atomic.png';
	createFixture($atomicSource, 'png');
	$atomicFirst = $testRoot.DIRECTORY_SEPARATOR.'atomic-first.png';
	$atomicInvalid = $testRoot.DIRECTORY_SEPARATOR.'atomic-invalid.bmp';
	assertFalse($asset->process($atomicSource, array(
		array('path' => $atomicFirst, 'width' => 20, 'height' => 20, 'maintain_ratio' => FALSE),
		array('path' => $atomicInvalid, 'width' => 20, 'height' => 20, 'maintain_ratio' => FALSE)
	)), 'Kegagalan salah satu varian harus menggagalkan seluruh batch');
	assertFalse(is_file($atomicFirst), 'Varian sebelum error tidak boleh dikomit sebagian');
	assertFalse(is_file($asset->webp_path($atomicFirst)), 'WebP sebelum error tidak boleh dikomit sebagian');

	$helperOriginal = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'posts'.DIRECTORY_SEPARATOR.'sample.jpg';
	mkdir(dirname($helperOriginal), 0755, TRUE);
	createFixture($helperOriginal, 'jpg');
	$withoutWebp = image_source_set('media_library/posts/sample.jpg');
	assertFalse($withoutWebp['has_distinct_webp'], 'Helper tidak boleh mengiklankan WebP yang tidak ada');
	assertSame('https://test.local/media_library/posts/sample.jpg', $withoutWebp['original_url'], 'Fallback asli harus dipertahankan');
	assertSame($withoutWebp['original_url'], $withoutWebp['preferred_url'], 'Metadata harus memakai sumber asli bila WebP tidak ada');
	assertSame('image/jpeg', $withoutWebp['preferred_mime'], 'MIME metadata fallback harus sesuai isi file');

	$helperWebp = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'posts'.DIRECTORY_SEPARATOR.'sample.webp';
	createFixture($helperWebp, 'webp');
	$helperSmall = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'posts'.DIRECTORY_SEPARATOR.'sample-small.jpg';
	$helperSmallWebp = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'posts'.DIRECTORY_SEPARATOR.'sample-small.webp';
	createFixture($helperSmall, 'jpg', 80, 45);
	createFixture($helperSmallWebp, 'webp', 80, 45);
	$withWebp = image_source_set('media_library/posts/sample.jpg');
	assertTrue($withWebp['has_distinct_webp'], 'Helper harus memprioritaskan WebP yang ada');
	assertSame('https://test.local/media_library/posts/sample.webp', $withWebp['preferred_url'], 'Metadata harus memprioritaskan WebP yang terverifikasi');
	assertSame('image/webp', $withWebp['preferred_mime'], 'MIME metadata WebP harus benar');
	$markup = responsive_image_tag('media_library/posts/sample.jpg', 'Contoh & aman', array(
		'class' => 'card-img w-100',
		'width' => 800,
		'height' => 400,
		'loading' => 'lazy',
		'decoding' => 'async',
		'fetchpriority' => 'high'
	));
	assertTrue(strpos($markup, '<picture>') !== FALSE, 'Markup harus memakai picture ketika pasangan WebP ada');
	assertTrue(strpos($markup, 'sample.webp') !== FALSE, 'Markup harus memuat URL WebP valid');
	assertTrue(strpos($markup, 'alt="Contoh &amp; aman"') !== FALSE, 'Alt harus aman dan tidak hilang');
	assertTrue(strpos($markup, 'class="card-img w-100"') !== FALSE, 'Class optimasi layout harus dipertahankan');
	assertTrue(strpos($markup, 'width="800"') !== FALSE && strpos($markup, 'height="400"') !== FALSE, 'Dimensi pencegah CLS harus dipertahankan');
	assertTrue(strpos($markup, 'loading="lazy"') !== FALSE, 'Lazy loading harus dipertahankan');
	assertTrue(strpos($markup, 'decoding="async"') !== FALSE, 'Async decoding harus dipertahankan');
	assertTrue(strpos($markup, 'fetchpriority="high"') !== FALSE, 'Fetch priority LCP harus dipertahankan');
	$autoDimensionMarkup = responsive_image_tag('media_library/posts/sample.jpg', 'Dimensi otomatis', array('width' => 80, 'style' => 'width:80px;height:auto'));
	assertTrue(strpos($autoDimensionMarkup, 'width="80"') !== FALSE, 'Lebar eksplisit harus dipertahankan');
	assertTrue(strpos($autoDimensionMarkup, 'height="45"') !== FALSE, 'Tinggi harus dihitung dari rasio intrinsik 160:90');

	$content = '<p>Konten sekolah &amp; prestasi</p><a href="/detail"><img src="https://test.local/media_library/posts/sample.jpg" class="editor-image" style="max-width:100%" data-image-id="17" alt="" width="80" fetchpriority="low"></a>'
		.'<img src="https://cdn.example.test/media_library/posts/sample.jpg" alt="Remote" loading="eager">';
	$contentMarkup = content_image_markup($content, 'Ilustrasi Prestasi');
	assertSame(1, substr_count($contentMarkup, '<picture'), 'Hanya gambar lokal terverifikasi yang boleh dibungkus picture');
	assertSame(1, substr_count($contentMarkup, 'type="image/webp"'), 'Source WebP konten tidak boleh duplikat');
	assertTrue(strpos($contentMarkup, 'srcset="https://test.local/media_library/posts/sample.webp"') !== FALSE, 'Konten harus memprioritaskan WebP sibling terverifikasi');
	assertTrue(strpos($contentMarkup, 'src="https://test.local/media_library/posts/sample.jpg"') !== FALSE, 'URL asli konten harus tetap menjadi fallback');
	assertTrue(strpos($contentMarkup, 'class="editor-image"') !== FALSE && strpos($contentMarkup, 'style="max-width:100%"') !== FALSE, 'Class dan style TinyMCE harus dipertahankan');
	assertTrue(strpos($contentMarkup, 'data-image-id="17"') !== FALSE && strpos($contentMarkup, 'fetchpriority="low"') !== FALSE, 'Data attribute dan fetchpriority harus dipertahankan');
	assertTrue(strpos($contentMarkup, 'alt="Ilustrasi Prestasi"') !== FALSE, 'Alt kosong harus mendapat fallback aksesibel');
	assertTrue(strpos($contentMarkup, 'loading="lazy"') !== FALSE && strpos($contentMarkup, 'decoding="async"') !== FALSE, 'Atribut performa gambar konten harus tersedia');
	assertTrue(strpos($contentMarkup, 'width="80"') !== FALSE && strpos($contentMarkup, 'height="45"') !== FALSE, 'Dimensi yang hilang harus dilengkapi proporsional untuk mencegah CLS');
	assertTrue(strpos($contentMarkup, 'class="content-image-picture"') !== FALSE && strpos($contentMarkup, 'style="width:80px;max-width:100%"') !== FALSE, 'Wrapper picture harus mempertahankan lebar tampil gambar editor');
	assertTrue(strpos($contentMarkup, 'loading="eager"') !== FALSE && strpos($contentMarkup, 'alt="Remote"') !== FALSE, 'Atribut eksplisit gambar eksternal tidak boleh ditimpa');
	assertSame($contentMarkup, content_image_markup($contentMarkup, 'Ilustrasi Prestasi'), 'Transformasi konten harus idempoten');
	$responsiveContent = content_image_markup(
		'<img src="media_library/posts/sample.jpg" srcset="media_library/posts/sample-small.jpg 320w, media_library/posts/sample.jpg 800w" sizes="(max-width: 600px) 320px, 800px" alt="Responsif">',
		'Default'
	);
	assertTrue(strpos($responsiveContent, 'sample-small.webp 320w, https://test.local/media_library/posts/sample.webp 800w') !== FALSE, 'Srcset responsif harus mendapat kandidat WebP yang sepadan');
	assertTrue(strpos($responsiveContent, 'sizes="(max-width: 600px) 320px, 800px"') !== FALSE, 'Atribut sizes harus diteruskan ke source WebP');
	$mixedSrcset = content_image_markup(
		'<img src="media_library/posts/sample.jpg" srcset="https://cdn.example.test/sample.jpg 320w, media_library/posts/sample.jpg 800w" alt="Campuran">',
		'Default'
	);
	assertFalse(strpos($mixedSrcset, '<picture') !== FALSE, 'Srcset campuran tidak boleh diganti source WebP yang tidak ekuivalen');

	$existingPicture = '<picture><source srcset="https://test.local/media_library/posts/sample.webp" type="image/webp"><img src="/media_library/posts/sample.jpg" alt="Ada"></picture>';
	$existingPictureMarkup = content_image_markup($existingPicture, 'Default');
	assertSame(1, substr_count($existingPictureMarkup, 'type="image/webp"'), 'Picture yang sudah benar tidak boleh mendapat source WebP kedua');
	assertSame(1, substr_count($existingPictureMarkup, '<picture'), 'Picture yang sudah ada tidak boleh dibungkus ulang');

	$directContentMarkup = content_image_markup('<img src="media_library/posts/sample.webp" alt="WebP">', 'Default');
	assertFalse(strpos($directContentMarkup, '<picture') !== FALSE, 'WebP langsung dalam isi editor tidak memerlukan picture duplikat');
	assertTrue(strpos($directContentMarkup, 'width="160"') !== FALSE && strpos($directContentMarkup, 'height="90"') !== FALSE, 'WebP langsung harus memperoleh dimensi intrinsik');

	$missingContentMarkup = content_image_markup('<img src="media_library/posts/missing.jpg" aria-label="Tetap">', 'Gambar hilang');
	assertFalse(strpos($missingContentMarkup, '<picture') !== FALSE, 'Gambar lokal hilang tidak boleh mengiklankan WebP palsu');
	assertTrue(strpos($missingContentMarkup, 'aria-label="Tetap"') !== FALSE, 'Atribut ARIA pada konten harus dipertahankan');

	$orphanWebp = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'posts'.DIRECTORY_SEPARATOR.'orphan.webp';
	createFixture($orphanWebp, 'webp', 70, 50);
	$orphanMarkup = content_image_markup('<img src="media_library/posts/orphan.jpg">', 'Fallback WebP');
	assertTrue(strpos($orphanMarkup, 'src="https://test.local/media_library/posts/orphan.webp"') !== FALSE, 'WebP terverifikasi harus memperbaiki src asli yang hilang');
	assertFalse(strpos($orphanMarkup, '<source') !== FALSE, 'Fallback WebP tunggal tidak memerlukan source duplikat');

	$testBaseUrl = 'https://test.local/sekolah/';
	$subdirectoryMarkup = content_image_markup('<img src="https://test.local/sekolah/media_library/posts/sample.jpg">', 'Subdirektori');
	assertTrue(strpos($subdirectoryMarkup, 'srcset="https://test.local/sekolah/media_library/posts/sample.webp"') !== FALSE, 'URL instalasi dalam subdirektori harus dipetakan ke file lokal yang benar');
	$testBaseUrl = 'https://test.local/';

	@unlink($helperWebp);
	$markupWithoutWebp = responsive_image_tag('media_library/posts/sample.jpg', 'Contoh');
	assertFalse(strpos($markupWithoutWebp, '<source') !== FALSE, 'Markup tanpa WebP tidak boleh mencetak source WebP');

	$directWebp = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'posts'.DIRECTORY_SEPARATOR.'direct.webp';
	createFixture($directWebp, 'webp');
	$direct = image_source_set('media_library/posts/direct.webp');
	assertTrue($direct['exists'], 'WebP langsung harus ditemukan');
	assertFalse($direct['has_distinct_webp'], 'WebP langsung tidak memerlukan source duplikat');
	$directMarkup = responsive_image_tag('media_library/posts/direct.webp', 'WebP langsung');
	assertFalse(strpos($directMarkup, '<picture>') !== FALSE, 'WebP langsung cukup dirender sebagai img');
	assertTrue(strpos($directMarkup, 'direct.webp') !== FALSE, 'WebP upload langsung harus tampil');

	assertFalse(image_source_set('../outside.jpg')['exists'], 'Traversal path harus ditolak');
	assertFalse(image_source_set('https://example.test/image.jpg')['exists'], 'URL eksternal tidak boleh diperlakukan sebagai file lokal');

	$placeholder = $testRoot.DIRECTORY_SEPARATOR.'media_library'.DIRECTORY_SEPARATOR.'students'.DIRECTORY_SEPARATOR.'no-image.png';
	mkdir(dirname($placeholder), 0755, TRUE);
	createFixture($placeholder, 'png');
	$placeholderSet = image_source_set('media_library/students/missing.jpg', 'media_library/students/no-image.png');
	assertTrue($placeholderSet['used_placeholder'], 'File hilang harus memakai placeholder valid');
	assertTrue($placeholderSet['exists'], 'Placeholder harus terverifikasi ada');
	assertSame('', responsive_image_tag('media_library/missing/banner.jpg', 'Tidak ada'), 'File hilang tanpa placeholder tidak boleh menghasilkan img src kosong');

	$deleteOriginal = $testRoot.DIRECTORY_SEPARATOR.'delete.png';
	createFixture($deleteOriginal, 'png');
	$deleteWebp = $asset->webp_path($deleteOriginal);
	createFixture($deleteWebp, 'webp');
	assertTrue($asset->delete(array($deleteOriginal)), 'Delete lifecycle harus berhasil');
	assertFalse(is_file($deleteOriginal), 'Original harus terhapus');
	assertFalse(is_file($deleteWebp), 'WebP sibling harus terhapus');

	echo "PASS: {$assertions} assertions\n";
} finally {
	removeTree($testRoot);
}

function assertTrue($condition, $message) {
	global $assertions;
	$assertions++;
	if ( ! $condition) throw new RuntimeException($message);
}

function assertFalse($condition, $message) {
	assertTrue( ! $condition, $message);
}

function assertSame($expected, $actual, $message) {
	assertTrue($expected === $actual, $message.'; expected='.var_export($expected, TRUE).'; actual='.var_export($actual, TRUE));
}

function assertImage($path, $width, $height, $message) {
	assertTrue(is_file($path), $message.' tidak ditemukan');
	$info = getimagesize($path);
	assertSame($width, $info[0], $message.' lebar');
	assertSame($height, $info[1], $message.' tinggi');
}

function createFixture($path, $format, $width = 160, $height = 90) {
	$directory = dirname($path);
	if ( ! is_dir($directory)) mkdir($directory, 0755, TRUE);
	$image = imagecreatetruecolor($width, $height);
	imagealphablending($image, FALSE);
	imagesavealpha($image, TRUE);
	$background = imagecolorallocatealpha($image, 30, 120, 210, 20);
	imagefilledrectangle($image, 0, 0, $width, $height, $background);

	switch ($format) {
		case 'jpg':
		case 'jpeg': imagejpeg($image, $path, 90); break;
		case 'png': imagepng($image, $path, 6); break;
		case 'gif': imagegif($image, $path); break;
		case 'webp': imagewebp($image, $path, 80); break;
		default: throw new RuntimeException('Fixture format tidak didukung: '.$format);
	}
	imagedestroy($image);
}

function createAnimatedGifFixture($path) {
	$temporary = $path.'.frame.gif';
	createFixture($temporary, 'gif', 2, 2);
	$data = file_get_contents($temporary);
	@unlink($temporary);
	$descriptor = strpos($data, "\x2C");
	if ($descriptor === FALSE) throw new RuntimeException('Fixture GIF tidak memiliki image descriptor');
	$prefix = substr($data, 0, $descriptor);
	$frame = substr($data, $descriptor, -1);
	$graphicControl = "\x21\xF9\x04\x00\x00\x00\x00\x00";
	file_put_contents($path, $prefix.$graphicControl.$frame.$graphicControl.$frame."\x3B");
}

function removeTree($path) {
	if ( ! is_dir($path)) return;
	$iterator = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
		RecursiveIteratorIterator::CHILD_FIRST
	);
	foreach ($iterator as $item) {
		if ($item->isDir()) rmdir($item->getPathname());
		else unlink($item->getPathname());
	}
	rmdir($path);
}
