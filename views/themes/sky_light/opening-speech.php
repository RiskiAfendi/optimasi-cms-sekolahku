<!-- CONTENT -->
<div class="col-lg-8 col-md-8 col-sm-12 ">
	<h5 class="page-title mb-3">SAMBUTAN <?= strtoupper(__session('_headmaster')) ?></h5>
	<div class="card rounded-0 border border-secondary mb-3">
		<!--Penambahan Lazy Load & Auto Alt-->
		<div class="card-body pb-0 pt-0">
			<div class="card-text">
				<?php
				$speech = get_opening_speech();

				// 1. Inject Lazy Load ke semua gambar di sambutan
				$speech = str_replace('<img ', '<img loading="lazy" decoding="async" ', $speech);

				// 2. Inject Alt Text default jika kosong (Penting untuk Accessibility)
				$speech = preg_replace('/(<img\s(?![^>]*\balt=)[^>]*?)(\/?>)/i', '$1 alt="Sambutan Kepala Sekolah" $2', $speech);

				echo $speech;
				?>
			</div>
		</div>
		<!--End Penambahan Lazy Load & Auto Alt-->
	</div>
	<!-- Get Random Posts -->
	<?php $query = get_random_posts(5);
	if ($query->num_rows() > 0) { ?>
		<h5 class="page-title mt-3 mb-3">Baca Juga</h5>
		<?php foreach ($query->result() as $row) { ?>
			<div class="card rounded-0 border border-secondary mb-3">
				<div class="card-body p-3">
					<h5 class="card-title"><a
							href="<?= site_url('read/' . $row->id . '/' . $row->post_slug) ?>"><?= $row->post_title ?></a></h5>
					<p class="card-text mb-0"><?= substr(strip_tags($row->post_content), 0, 185) ?></p>
					<!--Penambahan Aria Label & Kontras-->
					<div class="d-flex justify-content-between align-items-center mt-1">
						<small class="text-muted" style="color: #595959;"><?= date('d/m/Y H:i', strtotime($row->created_at)) ?>
							- Oleh
							<?= $row->post_author ?> - Dilihat <?= $row->post_counter ?> kali</small>
						<a href="<?= site_url('read/' . $row->id . '/' . $row->post_slug) ?>"
							class="btn btn-sm action-button rounded-0"
							aria-label="Baca artikel <?= htmlspecialchars($row->post_title, ENT_QUOTES) ?>">
							<i class="fa fa-search"> </i></a>
					</div>
					<!--End Penambahan Aria Label & Kontras-->
				</div>
			</div>
		<?php } ?>
	<?php } ?>
</div>
<?php $this->load->view('themes/sky_light/sidebar') ?>