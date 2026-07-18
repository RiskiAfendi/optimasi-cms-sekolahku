<?php

define('BASEPATH', __DIR__.DIRECTORY_SEPARATOR);

$encoding = 'utf-8';
$stylesheet_url = 'https://school.test/assets/feed.xsl';
$feed_name = 'SMAN 4 & Unggul';
$feed_url = 'https://school.test/feed';
$rss_url = 'https://school.test/feed?format=rss';
$home_url = 'https://school.test/';
$page_description = 'Informasi sekolah <resmi> & terpercaya';
$page_language = 'id-ID';
$creator_email = 'sekolah@school.test';
$last_build_date = 'Wed, 23 Jul 2025 15:53:47 +0700';
$items = [
	[
		'title' => 'Prestasi & Inovasi',
		'url' => 'https://school.test/read/1/prestasi-inovasi',
		'description' => 'Prestasi & inovasi <terbaik> untuk sekolah.',
		'pub_date' => 'Wed, 23 Jul 2025 15:53:47 +0700',
		'published_at' => '2025-07-23T15:53:47+07:00'
	],
	[
		'title' => 'Kegiatan Sekolah',
		'url' => 'https://school.test/read/2/kegiatan-sekolah',
		'description' => '',
		'pub_date' => 'Tue, 22 Jul 2025 09:30:00 +0700',
		'published_at' => '2025-07-22T09:30:00+07:00'
	]
];

$assertions = 0;

ob_start();
require dirname(__DIR__).DIRECTORY_SEPARATOR.'views'.DIRECTORY_SEPARATOR.'feed.php';
$xml = ob_get_clean();

assertTrue(strpos($xml, '<?xml version="1.0"') === 0, 'Deklarasi XML harus menjadi byte pertama response');
assertTrue(strpos($xml, '<?xml-stylesheet type="text/xsl" href="https://school.test/assets/feed.xsl"?>') !== FALSE, 'Feed harus menghubungkan stylesheet XSL');

$document = new DOMDocument();
assertTrue($document->loadXML($xml), 'Output feed harus berupa XML valid');
$xpath = new DOMXPath($document);
$xpath->registerNamespace('atom', 'http://www.w3.org/2005/Atom');

assertSame('2.0', $document->documentElement->getAttribute('version'), 'Versi RSS');
assertSame('SMAN 4 & Unggul', nodeValue($xpath, '/rss/channel/title'), 'Judul feed harus aman dan terbaca');
assertSame('https://school.test/', nodeValue($xpath, '/rss/channel/link'), 'Channel link harus menuju homepage');
assertSame('id-ID', nodeValue($xpath, '/rss/channel/language'), 'Bahasa feed');
assertSame($last_build_date, nodeValue($xpath, '/rss/channel/lastBuildDate'), 'Last build date');
assertSame('https://school.test/feed', $xpath->evaluate('string(/rss/channel/atom:link/@href)'), 'Atom self URL');
assertSame('application/rss+xml', $xpath->evaluate('string(/rss/channel/atom:link/@type)'), 'Atom self MIME');
assertSame('15', nodeValue($xpath, '/rss/channel/ttl'), 'TTL cache feed');
assertSame('sekolah@school.test (SMAN 4 & Unggul)', nodeValue($xpath, '/rss/channel/managingEditor'), 'Managing editor');
assertSame(2, (int) $xpath->evaluate('count(/rss/channel/item)'), 'Jumlah item');
assertSame('Prestasi & Inovasi', nodeValue($xpath, '/rss/channel/item[1]/title'), 'Judul item di-escape dengan benar');
assertSame('Prestasi & inovasi <terbaik> untuk sekolah.', nodeValue($xpath, '/rss/channel/item[1]/description'), 'Deskripsi plain text di-escape dengan benar');
assertSame('true', $xpath->evaluate('string(/rss/channel/item[1]/guid/@isPermaLink)'), 'GUID permalink eksplisit');
assertTrue((bool) preg_match('/^[A-Z][a-z]{2}, \d{2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} [+-]\d{4}$/', nodeValue($xpath, '/rss/channel/item[1]/pubDate')), 'pubDate harus berformat RFC 822/RSS');

$xslPath = dirname(__DIR__).DIRECTORY_SEPARATOR.'assets'.DIRECTORY_SEPARATOR.'feed.xsl';
assertTrue(is_file($xslPath), 'File stylesheet harus tersedia');
$xslDocument = new DOMDocument();
assertTrue($xslDocument->load($xslPath), 'Stylesheet harus berupa XML valid');

if (class_exists('XSLTProcessor')) {
	$processor = new XSLTProcessor();
	assertTrue($processor->importStylesheet($xslDocument), 'Stylesheet harus dapat dikompilasi');
	$html = $processor->transformToXML($document);
	assertTrue(is_string($html) && strpos($html, 'RSS Feed Resmi') !== FALSE, 'Hasil transformasi harus menampilkan identitas RSS');
	assertTrue(strpos($html, 'Prestasi &amp; Inovasi') !== FALSE, 'Hasil transformasi harus menampilkan artikel');
}

ob_start();
require dirname(__DIR__).DIRECTORY_SEPARATOR.'views'.DIRECTORY_SEPARATOR.'feed_browser.php';
$browserHtml = ob_get_clean();

$browserDocument = new DOMDocument();
assertTrue(@$browserDocument->loadHTML($browserHtml), 'Tampilan browser harus berupa HTML valid');
$browserXpath = new DOMXPath($browserDocument);
assertSame('id', $browserDocument->documentElement->getAttribute('lang'), 'Bahasa tampilan browser');
assertSame('Prestasi & Inovasi', nodeValue($browserXpath, '//main/section/article[1]/h2/a'), 'Judul artikel tampil aman pada HTML');
assertSame(2, (int) $browserXpath->evaluate('count(//main/section/article)'), 'Semua artikel tampil pada HTML');
assertSame($rss_url, $browserXpath->evaluate('string(//link[@rel="alternate"]/@href)'), 'HTML mengiklankan URL RSS eksplisit');
assertSame($rss_url, $browserXpath->evaluate('string(//aside//a/@href)'), 'Petunjuk berlangganan menuju XML RSS');
assertSame('2025-07-23T15:53:47+07:00', $browserXpath->evaluate('string(//article[1]/time/@datetime)'), 'Datetime HTML memakai ISO 8601');
assertSame('noindex, follow', $browserXpath->evaluate('string(//meta[@name="robots"]/@content)'), 'Tampilan HTML tidak bersaing dengan artikel di indeks pencarian');

echo "PASS: {$assertions} assertions\n";

function nodeValue($xpath, $expression) {
	return $xpath->evaluate('string('.$expression.')');
}

function assertTrue($condition, $message) {
	global $assertions;
	$assertions++;
	if ( ! $condition) throw new RuntimeException($message);
}

function assertSame($expected, $actual, $message) {
	assertTrue($expected === $actual, $message.'; expected='.var_export($expected, TRUE).'; actual='.var_export($actual, TRUE));
}
