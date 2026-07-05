<!--blue_sky-->
<!DOCTYPE html>
<html lang="en">

<head>
	<title><?= isset($page_title) ? $page_title . ' | ' : '' ?><?= __session('school_name') ?></title>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="keywords" content="<?= __session('meta_keywords'); ?>" />
	<meta name="description" content="<?= __session('meta_description'); ?>" />
	<meta name="subject" content="Situs Pendidikan">
	<meta name="copyright" content="<?= __session('school_name') ?>">
	<meta name="language" content="Indonesia">
	<meta name="robots" content="index,follow" />
	<meta name="revised" content="Sunday, July 18th, 2010, 5:15 pm" />
	<meta name="Classification" content="Education">
	<meta name="author" content="Anton Sofyan, 4ntonsofyan@gmail.com">
	<meta name="designer" content="Anton Sofyan, 4ntonsofyan@gmail.com">
	<meta name="reply-to" content="4ntonsofyan@gmail.com">
	<meta name="owner" content="Anton Sofyan">
	<meta name="url" content="https://www.sekolahku.web.id">
	<meta name="identifier-URL" content="https://www.sekolahku.web.id">
	<meta name="category" content="Admission, Education">
	<meta name="coverage" content="Worldwide">
	<meta name="distribution" content="Global">
	<meta name="rating" content="General">
	<meta name="revisit-after" content="7 days">
	<meta http-equiv="Expires" content="0">
	<meta http-equiv="Pragma" content="no-cache">
	<meta http-equiv="Cache-Control" content="no-cache">
	<meta http-equiv="Copyright" content="<?= __session('school_name'); ?>" />
	<meta http-equiv="imagetoolbar" content="no" />
	<meta name="revisit-after" content="7" />
	<meta name="webcrawlers" content="all" />
	<meta name="rating" content="general" />
	<meta name="spiders" content="all" />
	<meta itemprop="name" content="<?= __session('school_name'); ?>" />
	<meta itemprop="description" content="<?= __session('meta_description'); ?>" />

	<?php
	$logo = __session('logo');
	$logo_webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $logo);
	?>
	<meta itemprop="image" content="<?= base_url('media_library/images/' . $logo_webp); ?>" />

	<meta name="csrf-token" content="<?= __session('csrf_token') ?>">
	<?php if (isset($post_type) && $post_type == 'post') { ?>
		<meta property="og:url" content="<?= current_url() ?>" />
		<meta property="og:type" content="article" />
		<meta property="og:title" content="<?= $query->post_title ?>" />
		<meta property="og:description" content="<?= word_limiter(strip_tags($query->post_content), 30) ?>" />

		<?php
		$post_img = $query->post_image;
		$post_img_webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $post_img);
		?>
		<meta property="og:image" content="<?= base_url('media_library/posts/large/' . $post_img_webp) ?>" />

	<?php } ?>

	<?php
	$favicon = __session('favicon');
	$favicon_webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $favicon);
	?>
	<link rel="icon" type="image/webp" href="<?= base_url('media_library/images/' . $favicon_webp); ?>">

	<link rel="alternate" type="application/rss+xml" title="<?= __session('school_name'); ?> Feed"
		href="<?= base_url('feed') ?>" />
		
	<?= link_tag('assets/plugins/bootstrap-4/bootstrap.min.css') ?>
	<?= link_tag('assets/css/loading.css') ?>
	<?= link_tag('views/themes/blue_sky/style.css') ?>

	<script type="text/javascript">
		const _BASE_URL = '<?= base_url(); ?>';
		const _CURRENT_URL = '<?= current_url(); ?>';
		const _SCHOOL_LEVEL = '<?= __session('school_level'); ?>';
		const _ACADEMIC_YEAR = '<?= __session('_academic_year'); ?>';
		const _STUDENT = '<?= __session('_student'); ?>';
		const _IDENTITY_NUMBER = '<?= __session('_identity_number'); ?>';
		const _EMPLOYEE = '<?= __session('_employee'); ?>';
		const _HEADMASTER = '<?= __session('_headmaster'); ?>';
		const _MAJOR = '<?= __session('_major'); ?>';
		const _SUBJECT = '<?= __session('_subject'); ?>';
		const _RECAPTCHA_STATUS = '<?= (NULL !== __session('recaptcha_status') && __session('recaptcha_status') == 'enable') ? 'true' : 'false'; ?>' == 'true';
	</script>
	<?php if (NULL !== __session('recaptcha_status') && __session('recaptcha_status') == 'enable') { ?>
		<script src="https://www.google.com/recaptcha/api.js?hl=id" async defer></script>
	<?php } ?>	
</head>

<body>
	<!--Penambahan Main Conten-->
	<a href="#main-content" class="skip-link">Lewati ke konten</a>
	<noscript>
		You need to enable javaScript to run this app.
	</noscript>
	<header>
		<div class="container-fluid top-bar">
			<div class="container">
				<div class="row align-items-center">
					<div class="col-md-5 col-sm-12 col-xs-12">
						<div class="top-header">
							<!--Penambahan alt, lazyload, dan async pada gambar-->
							<!--Penambahan code baru untuk format webp-->
							<?php
							$logo = __session('logo');
							$logo_webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $logo);
							?>
							<picture>
								<source srcset="<?= base_url('media_library/images/' . $logo_webp) ?>"
									type="image/webp">
								<img src="<?= base_url('media_library/images/' . $logo) ?>" width="70" height="70"
									class="mt-2 mr-4 mb-3" alt="Logo <?= __session('school_name') ?>" loading="lazy"
									decoding="async">
							</picture>
							<!--End Code baru untuk format webp-->
							<ul class="list-unstyled top-left">
								<li>
									<h5 class="font-weight-bold brand"><?= strtoupper(__session('school_name')) ?></h5>
								</li>
								<li><small><?= __session('tagline') ?></small></li>
							</ul>
						</div>
					</div>
					<div class="col-md-7 col-sm-12 col-xs-12">
						<ul class="list-inline float-right top-right">
							<li class="list-inline-item pl-3 pr-0"><i class="fa fa-envelope"></i> </i>
								<?= __session('email'); ?></li>
							<li class="list-inline-item pl-3 pr-0"><i class="fa fa-phone"></i>
								<?= __session('phone'); ?>
							</li>
							<li class="list-inline-item pl-3 pr-0"><a href="<?= site_url('feed') ?>"><i
										class="fa fa-rss"></i> RSS</a></li>
							<li class="list-inline-item pl-3 pr-0"><a href="#search_form"><i class="fa fa-search"></i>
									Pencarian</a></li>
						</ul>
					</div>
				</div>
			</div>
		</div>
		<!--  NAVIGATION MENU -->
		<div class="container-fluid menu-bar mb-3" data-toggle="sticky-menu">
			<div class="container">
				<nav class="navbar navbar-expand-lg p-0">
					<!-- Penambahan Label pada Logo Brand-->
					<a class="navbar-brand" href="<?= base_url() ?>"
						aria-label="Beranda <?= __session('school_name') ?>">
					</a>
					<!--Penambahan label pada Tombol Navbar Toggle (Mobile)-->
					<button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNavDropdown"
						aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
						<span class="fa fa-align-justify text-white"></span>
					</button>
					<!--Penambahan label pada Menu-->
					<div class="collapse navbar-collapse" id="navbarNavDropdown">
						<ul id="main-menu" class="sm sm-clean">
							<li><a href="<?= base_url() ?>" aria-label="Beranda"><i class="fa fa-home"></i></a></li>
							<?php
							$menus = get_menus();
							foreach ($menus as $menu) {
								echo '<li>';
								$url = $menu['menu_url'] == '#' ? $menu['menu_url'] : base_url() . $menu['menu_url'];
								if ($menu['menu_type'] == 'links')
									$url = $menu['menu_url'];
								echo '<a href="' . $url . '" target="' . $menu['menu_target'] . '">' . strtoupper($menu['menu_title']) . '</a>';
								$sub_nav = recursive_list($menu['children']);
								if ($sub_nav)
									echo '<ul>' . $sub_nav . '</ul>';
								echo '</li>';
							} ?>
						</ul>
					</div>
				</nav>
			</div>
		</div>

		<!--  /NAVIGATION MENU -->
		<?php if (!$this->uri->segment(1)) { ?>
			<!-- IMAGE SLIDERS -->
			<?php $query = get_image_sliders();
			if ($query->num_rows() > 0) { ?>
				<div class="container <?php $quotes = get_quotes();
				echo $quotes->num_rows() == 0 ? 'mb-3' : '' ?>">
					<!-- START: Carousel (optimised for LCP & CLS) -->
					<div id="slide-indicators" class="carousel slide" data-ride="carousel">
						<ol class="carousel-indicators mt-3 mb-3">
							<?php $idx = 0;
							foreach ($query->result() as $row) { ?>
								<li data-target="#slide-indicators" data-slide-to="<?= $idx ?>" <?= $idx == 0 ? 'class="active"' : '' ?>></li>
								<?php $idx++;
							} ?>
						</ol>
						<!--Penambahan alt, lazyload, dan async pada gambar SLIDERS-->
						<div class="carousel-inner pt-0">
							<?php $idx = 0;
							foreach ($query->result() as $row) {
								$is_first = ($idx == 0);
								$img_src = base_url('media_library/image_sliders/' . $row->image);
								// Pastikan caption/alt aman untuk atribut HTML:
								$alt_text = htmlspecialchars($row->caption ?? 'Slider image', ENT_QUOTES);
								?>
								<div class="carousel-item <?= $is_first ? 'active' : '' ?>">
									<!--code baru untuk optimasi gambar-->
									<picture>
										<source srcset="<?= preg_replace('/\.(jpe?g|png)$/i', '.webp', $img_src) ?>"
											type="image/webp">
										<img src="<?= $img_src ?>" class="img-fluid w-100 main-slider-img" width="1920" height="600"
											alt="<?= $alt_text ?>" <?= $is_first ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"' ?> decoding="async">
									</picture>
									<!--end code baru-->
									<?php if (!empty($row->caption)): ?>
										<div class="carousel-caption d-none d-md-block">
											<p class="text-center mb-3"><?= $row->caption ?></p>
										</div>
									<?php endif; ?>

								</div>
								<?php $idx++;
							} ?>
						</div>

						<!-- controls (jika ada) -->
						<a class="carousel-control-prev" href="#slide-indicators" role="button" data-slide="prev">
							<span class="carousel-control-prev-icon" aria-hidden="true"></span>
							<span class="sr-only">Sebelumnya</span>
						</a>
						<a class="carousel-control-next" href="#slide-indicators" role="button" data-slide="next">
							<span class="carousel-control-next-icon" aria-hidden="true"></span>
							<span class="sr-only">Berikutnya</span>
						</a>
					</div>
					<!-- END: Carousel -->


				</div>
				</div>
			<?php } ?>
			<!-- /IMAGE SLIDERS -->

			<!-- QUOTE -->
			<?php $query = get_quotes();
			if ($query->num_rows() > 0) { ?>
				<div class="container mb-3">
					<div class="quote">
						<div class="quote-title"><i class="fa fa-comments"></i> KUTIPAN</div>
						<ul id="quote" class="quote">
							<?php foreach ($query->result() as $row) { ?>
								<li><?= $row->quote ?>. <span class="font-weight-bold"><?= $row->quote_by ?></span></li>
							<?php } ?>
						</ul>
					</div>
				</div>
			<?php } ?>
			<!--  /QUOTE -->
		<?php } ?>

	</header>
	<!-- MAIN CONTENT UPDATE -->
	<main id="main-content" class="content" role="main">
		<div class="container">
			<div class="row">
				<?php $this->load->view($content) ?>
			</div>
		</div>
	</main>
	<footer>
		<div class="container-fluid primary-footer">
			<div class="container">
				<div class="row">
					<div class="col-md-4 col-xs-12 text-md-left mb-2 mt-2">
						<h6 class="page-title">Hubungi Kami</h6>
						<p><?= __session('school_name') ?> &sdot; <?= __session('tagline') ?></p>
						<dl class="row">
							<dt class="col-lg-4 col-md-4 col-sm-12"><span class="fa fa-map-marker"></span> Alamat</dt>
							<dd class="col-lg-8 col-md-8 col-sm-12"><?= __session('street_address') ?></dd>
							<dt class="col-lg-4 col-md-4 col-sm-12"><span class="fa fa-phone"></span> Telepon</dt>
							<dd class="col-lg-8 col-md-8 col-sm-12"><?= __session('phone') ?></dd>
							<dt class="col-lg-4 col-md-4 col-sm-12"><span class="fa fa-envelope"></span> Email</dt>
							<dd class="col-lg-8 col-md-8 col-sm-12"><?= __session('email') ?></dd>
						</dl>
					</div>
					<div class="col-md-4 col-xs-12 text-md-left mb-2 mt-2">
						<h6 class="page-title">Tags</h6>
						<div class="tag-content-block tag">
							<?php $query = get_tags(10);
							if ($query->num_rows() > 0) { ?>
								<?php foreach ($query->result() as $row) { ?>
									<a href="<?= site_url('tag/' . $row->slug) ?>"><?= $row->tag ?></a>
								<?php } ?>
							<?php } ?>
						</div>
					</div>
					<div class="col-md-4 col-xs-12 text-md-left mb-2 mt-2">
						<h6 class="page-title">Ikuti Kami</h6>
						<ul class="list-unstyled">
							<?php if (NULL !== __session('facebook') && __session('facebook')) { ?>
								<li class="float-left"><a href="<?= __session('facebook') ?>" title="Facebook"><i
											class="fa fa-facebook social-icon facebook" aria-hidden="true"></i></a></li>
							<?php } ?>
							<?php if (NULL !== __session('twitter') && __session('twitter')) { ?>
								<li class="float-left"><a href="<?= __session('twitter') ?>" title="Twitter"><i
											class="fa fa-twitter social-icon twitter" aria-hidden="true"></i></a></li>
							<?php } ?>
							<?php if (NULL !== __session('instagram') && __session('instagram')) { ?>
								<li class="float-left"><a href="<?= __session('instagram') ?>" title="Instagram"><i
											class="fa fa-instagram social-icon instagram" aria-hidden="true"></i></a></li>
							<?php } ?>
							<?php if (NULL !== __session('youtube') && __session('youtube')) { ?>
								<li class="float-left"><a href="<?= __session('youtube') ?>" title="Instagram"><i
											class="fa fa-youtube social-icon youtube" aria-hidden="true"></i></a></li>
							<?php } ?>
						</ul>
					</div>
				</div>
			</div>
		</div>
		<div class="container-fluid secondary-footer">
			<div class="container copyright">
				<div class="row pt-1 pb-1">
					<div class="col-md-6 col-xs-12 text-md-left text-center">
						<?= copyright(2020, base_url(), __session('school_name')) ?>
					</div>
					<div class="col-md-6 col-xs-12 text-md-right text-center">
						Powered by <a href="http://sekolahku.web.id">sekolahku.web.id</a>
					</div>
				</div>
			</div>
		</div>
	</footer>
	<!--Penambahan label-->
	<div id="search_form">
		<form action="<?= site_url('hasil-pencarian') ?>" method="POST">
			<input type="search_form" name="keyword" autocomplete="off" placeholder="Masukan kata kunci pencarian" />
			<button type="submit" class="btn btn-lg btn btn-outline-light rounded-0"
				aria-label="Baca artikel <?= htmlspecialchars($row->post_title, ENT_QUOTES) ?>">
				<i class="fa fa-search"></i> CARI</button>
		</form>
	</div>
	<!--Penambahan label-->
	<a href="javascript:" id="return-to-top" class="rounded-lg" aria-label="Kembali ke atas halaman">
		<i class="fa fa-angle-double-up"></i></a>
	
	<link rel="stylesheet" href="<?= base_url('assets/css/font-awesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/toastr/toastr.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/datetimepicker/datetimepicker.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/jquery.smartmenus/jquery.smartmenus.bootstrap-4.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/jquery.smartmenus/sm-core.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/jquery.smartmenus/sm-clean.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/magnific-popup/magnific-popup.css') ?>">

	<!-- JAVASCRIPT FILES -->
	<!--Pemindahan js fronted dari head kebagian bawah-->
	<script src="<?= base_url('assets/js/frontend.min.js') ?>"></script>
	
	<!-- pemasangan youtube-facade.js untuk pratinjau video YouTube -->
	<script src="<?= base_url('assets/js/youtube-facade.js') ?>" defer></script>


	<? /* pemasangan fitur Lightbox (Zoom Foto) */ ?>

	<div id="my-lightbox" class="lightbox"
		style="display:none; position:fixed; z-index:99999; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.9);">
		<span class="lightbox-close"
			style="position:absolute; top:20px; right:30px; color:#f1f1f1; font-size:40px; font-weight:bold; cursor:pointer; z-index:100000;">&times;</span>
		<img class="lightbox-content" id="img-full"
			style="margin:auto; display:block; max-width:90%; max-height:85vh; border:2px solid white; box-shadow:0 0 20px rgba(255,255,255,0.2); margin-top: 60px;">
		<div id="caption"
			style="margin: auto; display: block; width: 80%; max-width: 700px; text-align: center; color: #ccc; padding: 10px 0; height: 150px;">
		</div>
	</div>

	<script>
		document.addEventListener("DOMContentLoaded", function () {
			var modal = document.getElementById("my-lightbox");
			var modalImg = document.getElementById("img-full");
			var captionText = document.getElementById("caption");
			var span = document.getElementsByClassName("lightbox-close")[0];

			// TEKNIK: Event Delegation        
			document.body.addEventListener('click', function (e) {
				var target = e.target; // Elemen apa yang diklik?

				// Cek 1: Apakah yang diklik adalah tag IMG?
				// Cek 2: Apakah IMG tersebut berada di dalam kolom konten (Bootstrap col-)?
				if (
					target.tagName === 'IMG' &&
					target.closest('div[class*="col-"]') &&
					!target.closest('a')   // kecuali jika gambar berada di dalam link (a)
				) {
					// Cek 3: Cek ukuran saat itu juga (Real-time check)
					// Jika lebar asli gambar lebih dari 150px, jalankan Zoom
					if (target.naturalWidth > 150) {
						modal.style.display = "flex";
						modal.style.flexDirection = "column";
						modal.style.justifyContent = "center";
						modal.style.alignItems = "center";

						modalImg.src = target.src;

						if (target.alt) {
							captionText.innerHTML = target.alt;
						} else {
							captionText.innerHTML = "";
						}
					}
				}
			});

			// FUNGSI TUTUP
			span.onclick = function () { modal.style.display = "none"; }
			modal.onclick = function (e) {
				if (e.target !== modalImg) { modal.style.display = "none"; }
			}
		});
	</script>


	<? /* akhir pemasangan fitur Lightbox (Zoom Foto) */ ?>

</body>

</html>