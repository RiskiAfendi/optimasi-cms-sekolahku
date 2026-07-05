<?php defined('BASEPATH') OR exit('No direct script access allowed');?>
<script type="text/javascript">
	var page = 1;
	var total_page = "<?=$total_page;?>";
	$(document).ready(function() {
		if (parseInt(total_page) == page || parseInt(total_page) == 0) {
			$('.more-albums').remove();
		}
	});
	function get_albums() {
		page++;
		var data = {
			page_number: page
		};
		if ( page <= parseInt(total_page) ) {
			_H.Loading( true );
			$.post( _BASE_URL + 'public/gallery_photos/get_albums', data, function( response ) {
				_H.Loading( false );
				var res = _H.StrToObject( response );
				var rows = res.rows;
				var str = '';
				for (var z in rows) {
					var row = rows[ z ];
					str += '<div class="col-md-4 mb-4 albums">';
					str += '<div class="card h-100 shadow border border-secondary rounded-0">';
					//str += '<img src="' + _BASE_URL + 'media_library/albums/' + row.album_cover + '" class="card-img-top rounded-0">';
					//<!--Penambahan alt,lazyload, dan async pada gambar-->			
					//<!--Code AJAX baru untuk format webp-->	
					var img = row.album_cover;
					var webp = img.replace(/\.(jpg|jpeg|png)$/i, '.webp');
					str += '<picture>';
					str += '<source srcset="' + _BASE_URL + 'media_library/albums/' + webp + '" type="image/webp">';
					str += '<img '
						+ 'src="' + _BASE_URL + 'media_library/albums/' + img + '" '
						+ 'class="card-img-top rounded-0" '
						+ 'width="600" height="400" '
						+ 'alt="' + row.album_title.replace(/"/g, '&quot;') + '" '
						+ 'loading="lazy" decoding="async">';
					str += '</picture>';
					//<!--End Code AJAX baru untuk format webp-->
					str += '<div class="card-body">';
					str += '<h5 class="card-title">' + row.album_title + '</h5>';
					str += '<p class="card-text">' + row.album_description + '</p>';
					str += '<div class="d-flex justify-content-between align-items-center">';
					str += '<button type="button" onclick="photo_preview(' + row.id + ')" class="btn action-button rounded-0"><i class="fa fa-search"></i></button>';
					str += '</div>';
					str += '</div>';
					str += '</div>';
					str += '</div>';
				}
				var elementId = $("div.albums:last");
				$( str ).insertAfter( elementId );
				if (page == parseInt(total_page)) $('.more-albums').remove();
			});
		}
	}
</script>
<div class="col-lg-12 col-md-12 col-sm-12 ">
	<h5 class="page-title mb-3"><?=strtoupper($page_title)?></h5>
	<div class="row">
		<?php foreach($query->result() as $row) { ?>
			<div class="col-md-4 mb-4 albums">
				<div class="card h-100 shadow border border-secondary rounded-0">
					<!--Penambahan alt,lazyload, dan async pada gambar-->
					<!--Code baru untuk format webp-->
					<?php
					$img = $row->album_cover;
					$webp = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $img);
					?>
					<picture>
						<source srcset="<?= base_url('media_library/albums/' . $webp) ?>" type="image/webp">
						<img src="<?= base_url('media_library/albums/' . $img) ?>" 
							class="card-img rounded-0 img-fluid p-2"
							width="600" height="400"
							alt="<?= htmlspecialchars($row->album_title, ENT_QUOTES) ?>" 
							loading="lazy" decoding="async">
					</picture>

					<div class="card-body pb-2">
						<h5 class="card-title"><?=$row->album_title?></h5>
						<p class="card-text text-justify"><?=$row->album_description?></p>
					</div>
					<div class="card-footer">
						<!--Penambahan label icon search-->
						<button type="button" onclick="photo_preview(<?=$row->id?>)" 
							class="btn action-button rounded-0 float-right"
							aria-label="Lihat album foto <?= htmlspecialchars($row->album_title, ENT_QUOTES) ?>">
							<i class="fa fa-search"></i></button>
					</div>
				</div>
			</div>
		<?php } ?>
	</div>
	<div class="justify-content-between align-items-center float-right mb-3 w-100 more-albums">
		<!--Penambahan label icon refresh-->
		<button type="button" onclick="get_albums(); return false;" 
			class="btn action-button rounded-0 float-right"
			aria-label="Muat album foto berikutnya">
			<i class="fa fa-refresh"></i> Tampilkan Lebih Banyak</button>
	</div>
</div>
