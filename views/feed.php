<?php defined('BASEPATH') OR exit('No direct script access allowed');
$xml_escape = function ($value) {
	return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};
echo '<?xml version="1.0" encoding="'.$xml_escape($encoding).'"?>'."\n";
echo '<?xml-stylesheet type="text/xsl" href="'.$xml_escape($stylesheet_url).'"?>'."\n";
?><rss version="2.0"
	xmlns:atom="http://www.w3.org/2005/Atom"
	xmlns:dc="http://purl.org/dc/elements/1.1/">
	<channel>
		<title><?= $xml_escape($feed_name) ?></title>
		<link><?= $xml_escape($home_url) ?></link>
		<atom:link href="<?= $xml_escape($feed_url) ?>" rel="self" type="application/rss+xml" />
		<description><?= $xml_escape($page_description) ?></description>
		<language><?= $xml_escape($page_language) ?></language>
		<dc:language><?= $xml_escape($page_language) ?></dc:language>
		<lastBuildDate><?= $xml_escape($last_build_date) ?></lastBuildDate>
		<copyright>Copyright <?= gmdate('Y') ?> <?= $xml_escape($feed_name) ?></copyright>
		<generator>CMS Sekolahku</generator>
		<ttl>15</ttl>
		<?php if ($creator_email !== '') { ?>
		<managingEditor><?= $xml_escape($creator_email) ?> (<?= $xml_escape($feed_name) ?>)</managingEditor>
		<?php } ?>
		<?php foreach ($items as $item) { ?>
		<item>
			<title><?= $xml_escape($item['title']) ?></title>
			<link><?= $xml_escape($item['url']) ?></link>
			<guid isPermaLink="true"><?= $xml_escape($item['url']) ?></guid>
			<description><?= $xml_escape($item['description']) ?></description>
			<pubDate><?= $xml_escape($item['pub_date']) ?></pubDate>
		</item>
		<?php } ?>
	</channel>
</rss>
