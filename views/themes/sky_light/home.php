<!-- CONTENT -->
<div class="col-lg-8 col-md-8 col-sm-12 ">
	<!-- TULISAN POPULER -->
	<?php $query = get_latest_posts(5);
	if ($query->num_rows() > 0) { ?>
		<h5 class="page-title mb-3">Tulisan Terbaru</h5>
		<?php foreach ($query->result() as $row) { ?>

			<div class="card rounded-0 border border-secondary mb-3">
				<div class="row">
					<!--Penambahan alt,lazyload, dan async pada gambar-->
					<!--Code baru untuk format webp-->
					<div class="col-md-5 post-thumb">
					<picture>
						<source
							srcset="<?= base_url('media_library/posts/medium/' . pathinfo($row->post_image, PATHINFO_FILENAME) . '.webp') ?>"
							type="image/webp">

						<img src="<?= base_url('media_library/posts/medium/' . $row->post_image) ?>" class="card-img rounded-0"
							alt="<?= htmlspecialchars($row->post_title, ENT_QUOTES) ?>" loading="lazy" decoding="async">
					</picture>
					</div>
					<!--End Code baru untuk format webp-->

					<!-- penambahan Label pada Tombol Baca Artikel-->
					<div class="col-md-7">
						<div class="card-body p-3">
							<h5 class="card-title"><a
									href="<?= site_url('read/' . $row->id . '/' . $row->post_slug) ?>"><?= $row->post_title ?></a>
							</h5>
							<p class="card-text mb-0"><?= substr(strip_tags($row->post_content), 0, 165) ?></p>
							<div class="d-flex justify-content-between align-items-center mt-1">
								<small class="text-muted"><?= date('d/m/Y H:i', strtotime($row->created_at)) ?> - Oleh
									<?= $row->post_author ?> - Dilihat <?= $row->post_counter ?> kali </small>
								<a href="<?= site_url('read/' . $row->id . '/' . $row->post_slug) ?>"
									class="btn btn-sm action-button rounded-0"
									aria-label="Baca artikel <?= htmlspecialchars($row->post_title, ENT_QUOTES) ?>">
									<i class="fa fa-search"></i></a>
							</div>
						</div>
					</div>


				</div>
			</div>
		<?php } ?>

	<?php } ?>

	<!-- Photo Terbaru -->
	<?php $query = get_albums(4);
	if ($query->num_rows() > 0) { ?>
		<h5 class="page-title mt-3 mb-3">Foto Terbaru</h5>
		<div class="row">
			<?php foreach ($query->result() as $row) { ?>
				<div class="col-md-6 mb-3">
					<div class="card h-100 shadow-sm border border-secondary rounded-0">
						<!--Penambahan alt,lazyload, dan async pada gambar-->
						<!--Code baru untuk format webp-->						
						<picture>
							<source
								srcset="<?= base_url('media_library/albums/' . pathinfo($row->album_cover, PATHINFO_FILENAME) . '.webp') ?>"
								type="image/webp">

							<img src="<?= base_url('media_library/albums/' . $row->album_cover) ?>"
								class="card-img rounded-0 img-fluid p-2"
								alt="<?= htmlspecialchars($row->album_title, ENT_QUOTES) ?>" loading="lazy" decoding="async">
						</picture>
						<!--End Code baru untuk format webp-->
						<div class="card-body pb-2">
							<h5 class="card-title"><?= $row->album_title ?></h5>
							<p class="card-text"><?= $row->album_description ?></p>
						</div>
						<!--Penambahan label pada gambar-->
						<div class="card-footer">
							<button type="button" onclick="photo_preview(<?= $row->id ?>)"
								class="btn action-button rounded-0 float-right"
								aria-label="Lihat foto album <?= htmlspecialchars($row->album_title, ENT_QUOTES) ?>">
								<i class="fa fa-search"></i></button>
						</div>
					</div>
				</div>
			<?php } ?>
		</div>
	<?php } ?>

	<!-- Video Terbaru -->
	<?php $query = get_videos(2);
	if ($query->num_rows() > 0) { ?>
		<h5 class="page-title mt-3 mb-3">Video Terbaru</h5>
		<div class="row">
			<?php foreach ($query->result() as $row):
				$vid = trim($row->post_content);
				?>
				<div class="col-md-6 mb-3">
					<div class="embed-responsive embed-responsive-16by9 youtube-wrapper">
						<div class="youtube-facade embed-responsive-item"
							data-video-id="<?= htmlspecialchars($vid, ENT_QUOTES) ?>">
							<img src="https://i.ytimg.com/vi_webp/<?= $vid ?>/hqdefault.webp"
								onerror="this.onerror=null;this.src='https://img.youtube.com/vi/<?= $vid ?>/hqdefault.jpg';"
								alt="Video Profil SMA Negeri 4 Bengkalis" width="480" height="270" loading="lazy"
								class="img-fluid" style="object-fit:cover;">

							<span class="youtube-play-btn">
								▶
							</span>

						</div>

					</div>

				</div>
			<?php endforeach; ?>
		</div>
	<?php } ?>
</div>

<?php $this->load->view('themes/sky_light/sidebar') ?>