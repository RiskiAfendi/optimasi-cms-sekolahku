<?php defined('BASEPATH') OR exit('No direct script access allowed');
$html_escape = function ($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
};
?><!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, follow">
	<title><?= $html_escape($feed_name) ?> - RSS Feed</title>
	<link rel="alternate" type="application/rss+xml" title="<?= $html_escape($feed_name) ?> Feed" href="<?= $html_escape($rss_url) ?>">
	<style>
		:root{color-scheme:light;--blue:#174a84;--blue-dark:#0d315a;--yellow:#f4b41a;--ink:#172033;--muted:#556174;--line:#dce3ec;--surface:#fff;--page:#f4f7fb}
		*{box-sizing:border-box}
		html{scroll-behavior:smooth}
		body{margin:0;background:var(--page);color:var(--ink);font:16px/1.65 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
		a{color:var(--blue);text-underline-offset:3px}
		a:hover{color:var(--blue-dark)}
		a:focus-visible{outline:3px solid var(--yellow);outline-offset:3px;border-radius:2px}
		.skip-link{position:absolute;left:1rem;top:-5rem;z-index:10;padding:.65rem 1rem;background:#fff;color:var(--blue-dark);font-weight:700}
		.skip-link:focus{top:1rem}
		.feed-header{background:linear-gradient(135deg,var(--blue-dark),var(--blue));border-bottom:5px solid var(--yellow);color:#fff}
		.container{width:min(920px,calc(100% - 2rem));margin-inline:auto}
		.feed-header .container{padding-block:2.5rem}
		.eyebrow{margin:0 0 .35rem;color:#ffe7a7;font-size:.82rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
		h1{margin:0;font-size:clamp(1.8rem,5vw,3rem);line-height:1.15}
		.feed-header p{max-width:720px;margin:.8rem 0 0;color:#eaf3ff}
		.feed-header a{color:#fff;font-weight:700}
		main{padding-block:1.5rem 3rem}
		.feed-note{margin-bottom:1.25rem;padding:1rem 1.1rem;border:1px solid #bfd2e8;border-left:5px solid var(--blue);border-radius:8px;background:#edf5ff}
		.feed-note p{margin:0}
		.feed-address{overflow-wrap:anywhere;font-weight:700}
		.feed-list{display:grid;gap:1rem}
		.feed-item{padding:clamp(1rem,3vw,1.5rem);border:1px solid var(--line);border-radius:10px;background:var(--surface);box-shadow:0 7px 22px rgba(22,48,82,.06)}
		.feed-item h2{margin:0;font-size:clamp(1.15rem,3vw,1.45rem);line-height:1.35}
		.feed-item h2 a{text-decoration-thickness:1px}
		.feed-item time{display:block;margin-top:.45rem;color:var(--muted);font-size:.9rem}
		.feed-item p{margin:.8rem 0 0}
		.feed-footer{padding:1.25rem 0 2.5rem;border-top:1px solid var(--line);color:var(--muted);text-align:center}
		.feed-footer p{margin:0}
		@media(max-width:520px){.container{width:min(100% - 1.25rem,920px)}.feed-header .container{padding-block:1.75rem}main{padding-top:1rem}}
		@media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
	</style>
</head>
<body>
	<a class="skip-link" href="#feed-items">Lewati ke daftar artikel</a>
	<header class="feed-header">
		<div class="container">
			<p class="eyebrow">RSS Feed Resmi</p>
			<h1><?= $html_escape($feed_name) ?></h1>
			<p><?= $html_escape($page_description) ?></p>
			<p><a href="<?= $html_escape($home_url) ?>">Kembali ke halaman utama</a></p>
		</div>
	</header>
	<main class="container" id="feed-items">
		<aside class="feed-note" aria-label="Cara berlangganan feed">
			<p>Ini adalah tampilan RSS untuk browser. Gunakan alamat <a class="feed-address" href="<?= $html_escape($rss_url) ?>"><?= $html_escape($rss_url) ?></a> pada aplikasi pembaca RSS.</p>
		</aside>
		<section class="feed-list" aria-label="Daftar artikel terbaru">
			<?php foreach ($items as $item) { ?>
			<article class="feed-item">
				<h2><a href="<?= $html_escape($item['url']) ?>"><?= $html_escape($item['title']) ?></a></h2>
				<time datetime="<?= $html_escape($item['published_at']) ?>"><?= $html_escape($item['pub_date']) ?></time>
				<?php if ($item['description'] !== '') { ?><p><?= $html_escape($item['description']) ?></p><?php } ?>
			</article>
			<?php } ?>
		</section>
	</main>
	<footer class="feed-footer">
		<div class="container"><p>Feed diperbarui: <?= $html_escape($last_build_date) ?></p></div>
	</footer>
</body>
</html>
