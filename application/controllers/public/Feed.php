<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * CMS Sekolahku | CMS (Content Management System) dan PPDB/PMB Online GRATIS
 * untuk sekolah SD/Sederajat, SMP/Sederajat, SMA/Sederajat, dan Perguruan Tinggi
 * @version    2.4.11
 * @author     Anton Sofyan | https://facebook.com/antonsofyan | 4ntonsofyan@gmail.com | 0857 5988 8922
 * @copyright  (c) 2014-2021
 * @link       https://sekolahku.web.id
 *
 * PERINGATAN :
 * 1. TIDAK DIPERKENANKAN MENGGUNAKAN CMS INI TANPA SEIZIN DARI PIHAK PENGEMBANG APLIKASI.
 * 2. TIDAK DIPERKENANKAN MEMPERJUALBELIKAN APLIKASI INI TANPA SEIZIN DARI PIHAK PENGEMBANG APLIKASI.
 * 3. TIDAK DIPERKENANKAN MENGHAPUS KODE SUMBER APLIKASI.
 */

class Feed extends Public_Controller {

	/**
	 * Class Constructor
	 *
	 * @return Void
	 */
	public function __construct() {
		parent::__construct();
		$this->load->model('public/m_posts');
		$this->load->helper(['xml', 'text']);
	}

	/**
	 * Index
	 * @return Void
	 */
	public function index() {
		$query = $this->m_posts->feed();
		$items = [];
		$last_build_timestamp = 0;

		foreach ($query->result() as $row) {
			$timestamp = strtotime($row->created_at);
			if ($timestamp === FALSE) $timestamp = time();
			if ($timestamp > $last_build_timestamp) $last_build_timestamp = $timestamp;
			$items[] = [
				'title' => $this->xml_safe_text($row->post_title),
				'url' => site_url('read/'.$row->id.'/'.$row->post_slug),
				'description' => $this->feed_excerpt($row->post_content),
				'pub_date' => date(DATE_RSS, $timestamp),
				'published_at' => date(DATE_ATOM, $timestamp)
			];
		}

		$this->vars['feed_name'] = $this->xml_safe_text(__session('school_name') ?: __session('website'));
		$this->vars['encoding'] = 'utf-8';
		$this->vars['feed_url'] = site_url('feed');
		$this->vars['rss_url'] = site_url('feed').'?format=rss';
		$this->vars['home_url'] = base_url();
		$this->vars['stylesheet_url'] = base_url('assets/feed.xsl');
		$this->vars['page_description'] = $this->xml_safe_text(__session('meta_description'));
		$this->vars['page_language'] = 'id-ID';
		$this->vars['creator_email'] = filter_var(__session('email'), FILTER_VALIDATE_EMAIL) ? __session('email') : '';
		$this->vars['last_build_date'] = date(DATE_RSS, $last_build_timestamp > 0 ? $last_build_timestamp : time());
		$this->vars['items'] = $items;

		if ($this->wants_browser_view()) {
			$html = $this->load->view('feed_browser', $this->vars, TRUE);
			$this->output
				->set_content_type('text/html', 'utf-8')
				->set_header('Cache-Control: public, max-age=900')
				->set_header('Vary: Accept')
				->set_header('Link: <'.$this->vars['rss_url'].'>; rel="alternate"; type="application/rss+xml"')
				->set_output($html);
			return;
		}

		$xml = $this->load->view('feed', $this->vars, TRUE);
		$this->output
			->set_content_type('application/rss+xml', 'utf-8')
			->set_header('Cache-Control: public, max-age=900')
			->set_header('Vary: Accept')
			->set_output($xml);
	}

	private function wants_browser_view() {
		$format = strtolower((string) $this->input->get('format', TRUE));
		if (in_array($format, ['rss', 'xml'], TRUE)) return FALSE;
		if ($format === 'html') return TRUE;

		$accept = strtolower((string) $this->input->server('HTTP_ACCEPT', TRUE));
		return strpos($accept, 'text/html') !== FALSE;
	}

	private function feed_excerpt($html, $limit = 240) {
		$text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$text = $this->xml_safe_text($text);
		$text = preg_replace('/\s+/u', ' ', $text);
		$text = trim($text === NULL ? '' : $text);
		if ($text === '') return '';

		if (function_exists('mb_strlen') && function_exists('mb_substr')) {
			return mb_strlen($text, 'UTF-8') > $limit ? rtrim(mb_substr($text, 0, $limit, 'UTF-8')).'…' : $text;
		}
		if (function_exists('iconv_strlen') && function_exists('iconv_substr')) {
			return iconv_strlen($text, 'UTF-8') > $limit ? rtrim(iconv_substr($text, 0, $limit, 'UTF-8')).'…' : $text;
		}
		return $text;
	}

	private function xml_safe_text($value) {
		$value = (string) $value;
		if ( ! preg_match('//u', $value)) {
			$value = function_exists('iconv') ? @iconv('UTF-8', 'UTF-8//IGNORE', $value) : '';
			if ($value === FALSE) return '';
		}
		$clean = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
		return $clean === NULL ? '' : $clean;
	}
}
