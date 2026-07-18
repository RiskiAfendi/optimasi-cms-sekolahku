<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Transactional image derivative generator with first-class WebP support.
 *
 * The stock CodeIgniter 3.1.11 Image_lib bundled with this application only
 * handles GIF/JPEG/PNG. This library deliberately works beside Image_lib so
 * application updates do not require patching files inside system/.
 */
class Image_asset {

	private $last_error = '';
	private $webp_quality = 80;
	private $jpeg_quality = 90;
	private $png_compression = 6;
	private $max_pixels = 50000000;

	/**
	 * Formats supported end-to-end by the upload and derivative pipeline.
	 */
	public function allowed_types() {
		return 'jpg|jpeg|png|gif|webp';
	}

	public function last_error() {
		return $this->last_error;
	}

	/**
	 * Create all requested derivatives and their WebP siblings as one unit.
	 *
	 * Each variant requires: path, width, height, maintain_ratio.
	 * Existing destination files are restored if any commit step fails.
	 *
	 * @param string $source_path
	 * @param array  $variants
	 * @return bool
	 */
	public function process($source_path, array $variants) {
		$this->last_error = '';

		if (empty($variants)) {
			return $this->fail('Tidak ada varian gambar yang diminta.');
		}

		$source = $this->load_source($source_path);
		if ($source === FALSE) {
			return FALSE;
		}

		$staged = array();
		$destinations = array();

		foreach ($variants as $variant) {
			$destination = isset($variant['path']) ? $variant['path'] : '';
			$width = isset($variant['width']) ? (int) $variant['width'] : 0;
			$height = isset($variant['height']) ? (int) $variant['height'] : 0;
			$maintain_ratio = ! empty($variant['maintain_ratio']);

			if ($destination === '' || ($width <= 0 && $height <= 0)) {
				$this->destroy($source['resource']);
				$this->cleanup_staged($staged);
				return $this->fail('Konfigurasi varian gambar tidak valid.');
			}

			$destination_key = $this->path_key($destination);
			if (isset($destinations[$destination_key])) {
				$this->destroy($source['resource']);
				$this->cleanup_staged($staged);
				return $this->fail('Tujuan varian gambar terduplikasi: '.$destination);
			}
			$destinations[$destination_key] = TRUE;

			$resized = $this->resize_resource(
				$source['resource'],
				$source['width'],
				$source['height'],
				$width,
				$height,
				$maintain_ratio
			);

			if ($resized === FALSE) {
				$this->destroy($source['resource']);
				$this->cleanup_staged($staged);
				return FALSE;
			}

			$extension = strtolower(pathinfo($destination, PATHINFO_EXTENSION));
			$original_stage = $this->stage_resource($resized, $destination, $extension);
			if ($original_stage === FALSE) {
				$this->destroy($resized);
				$this->destroy($source['resource']);
				$this->cleanup_staged($staged);
				return FALSE;
			}
			$staged[] = $original_stage;

			if ($extension !== 'webp') {
				$webp_path = $this->webp_path($destination);
				$webp_key = $this->path_key($webp_path);
				if (isset($destinations[$webp_key])) {
					$this->destroy($resized);
					$this->destroy($source['resource']);
					$this->cleanup_staged($staged);
					return $this->fail('Tujuan WebP terduplikasi: '.$webp_path);
				}
				$destinations[$webp_key] = TRUE;

				$webp_stage = $this->stage_resource($resized, $webp_path, 'webp');
				if ($webp_stage === FALSE) {
					$this->destroy($resized);
					$this->destroy($source['resource']);
					$this->cleanup_staged($staged);
					return FALSE;
				}
				$staged[] = $webp_stage;
			}

			$this->destroy($resized);
		}

		$this->destroy($source['resource']);

		if ( ! $this->commit_staged($staged)) {
			$this->cleanup_staged($staged);
			return FALSE;
		}

		return TRUE;
	}

	/**
	 * Create or atomically replace a WebP sibling without rewriting the source.
	 *
	 * TinyMCE stores the uploaded source URL in article HTML, so the original
	 * must remain available as the browser fallback. A direct WebP upload is
	 * validated but does not need a duplicate derivative.
	 *
	 * @param string $source_path
	 * @return bool
	 */
	public function create_webp_sibling($source_path) {
		$this->last_error = '';
		$source = $this->load_source($source_path);
		if ($source === FALSE) return FALSE;

		if (strtolower(pathinfo($source_path, PATHINFO_EXTENSION)) === 'webp') {
			$this->destroy($source['resource']);
			return TRUE;
		}

		// GD only decodes the first GIF frame. Prefer the animated original over
		// a misleading static WebP derivative when true animation is detected.
		if ($source['mime'] === 'image/gif' && $this->gif_has_multiple_frames($source_path)) {
			$this->destroy($source['resource']);
			$webp_path = $this->webp_path($source_path);
			if (is_file($webp_path) && ! @unlink($webp_path)) {
				return $this->fail('WebP statis lama untuk GIF animasi tidak dapat dihapus: '.$webp_path);
			}
			return TRUE;
		}

		$webp_resource = $this->resize_resource(
			$source['resource'],
			$source['width'],
			$source['height'],
			$source['width'],
			$source['height'],
			FALSE
		);
		$this->destroy($source['resource']);
		if ($webp_resource === FALSE) return FALSE;

		$staged = array();
		$webp_stage = $this->stage_resource($webp_resource, $this->webp_path($source_path), 'webp');
		$this->destroy($webp_resource);
		if ($webp_stage === FALSE) return FALSE;

		$staged[] = $webp_stage;
		if ( ! $this->commit_staged($staged)) {
			$this->cleanup_staged($staged);
			return FALSE;
		}

		return TRUE;
	}

	/**
	 * Remove originals and generated WebP siblings for the supplied paths.
	 */
	public function delete(array $paths) {
		$targets = array();
		foreach ($paths as $path) {
			if ( ! is_string($path) || $path === '') continue;
			$targets[$this->path_key($path)] = $path;
			$webp = $this->webp_path($path);
			$targets[$this->path_key($webp)] = $webp;
		}

		$success = TRUE;
		foreach ($targets as $path) {
			if (is_file($path) && ! @unlink($path)) {
				$success = FALSE;
				$this->log('Tidak dapat menghapus aset gambar: '.$path);
			}
		}
		return $success;
	}

	public function webp_path($path) {
		$directory = dirname($path);
		$filename = pathinfo($path, PATHINFO_FILENAME).'.webp';
		return ($directory === '.' ? '' : $directory.DIRECTORY_SEPARATOR).$filename;
	}

	private function load_source($path) {
		if ( ! is_file($path) || ! is_readable($path)) {
			$this->fail('File sumber gambar tidak ditemukan atau tidak dapat dibaca: '.$path);
			return FALSE;
		}

		$info = @getimagesize($path);
		if ($info === FALSE || empty($info[0]) || empty($info[1]) || empty($info['mime'])) {
			$this->fail('File upload bukan gambar valid: '.$path);
			return FALSE;
		}

		if (((int) $info[0] * (int) $info[1]) > $this->max_pixels) {
			$this->fail('Resolusi gambar melebihi batas aman 50 megapiksel.');
			return FALSE;
		}

		$resource = $this->create_resource($path, strtolower($info['mime']));
		if ($resource === FALSE) return FALSE;

		$width = imagesx($resource);
		$height = imagesy($resource);

		if (strtolower($info['mime']) === 'image/jpeg') {
			$oriented = $this->apply_exif_orientation($resource, $path);
			if ($oriented !== $resource) {
				$this->destroy($resource);
				$resource = $oriented;
				$width = imagesx($resource);
				$height = imagesy($resource);
			}
		}

		return array(
			'resource' => $resource,
			'width' => $width,
			'height' => $height,
			'mime' => strtolower($info['mime'])
		);
	}

	private function create_resource($path, $mime) {
		switch ($mime) {
			case 'image/jpeg':
				if (function_exists('imagecreatefromjpeg')) return @imagecreatefromjpeg($path);
			break;
			case 'image/png':
				if (function_exists('imagecreatefrompng')) return @imagecreatefrompng($path);
			break;
			case 'image/gif':
				if (function_exists('imagecreatefromgif')) return @imagecreatefromgif($path);
			break;
			case 'image/webp':
				if (function_exists('imagecreatefromwebp')) return @imagecreatefromwebp($path);
			break;
		}

		$this->fail('Format atau decoder gambar tidak didukung oleh server: '.$mime);
		return FALSE;
	}

	private function resize_resource($source, $source_width, $source_height, $width, $height, $maintain_ratio) {
		if ($maintain_ratio) {
			if ($width <= 0) $width = (int) round($source_width * ($height / $source_height));
			if ($height <= 0) $height = (int) round($source_height * ($width / $source_width));
			$ratio = min($width / $source_width, $height / $source_height);
			$target_width = max(1, (int) round($source_width * $ratio));
			$target_height = max(1, (int) round($source_height * $ratio));
		} else {
			$target_width = $width > 0 ? $width : $source_width;
			$target_height = $height > 0 ? $height : $source_height;
		}

		$destination = @imagecreatetruecolor($target_width, $target_height);
		if ($destination === FALSE) {
			$this->fail('Gagal mengalokasikan memori untuk resize gambar.');
			return FALSE;
		}

		imagealphablending($destination, FALSE);
		imagesavealpha($destination, TRUE);
		$transparent = imagecolorallocatealpha($destination, 0, 0, 0, 127);
		imagefilledrectangle($destination, 0, 0, $target_width, $target_height, $transparent);

		if ( ! @imagecopyresampled(
			$destination,
			$source,
			0,
			0,
			0,
			0,
			$target_width,
			$target_height,
			$source_width,
			$source_height
		)) {
			$this->destroy($destination);
			$this->fail('Proses resize gambar gagal.');
			return FALSE;
		}

		return $destination;
	}

	private function stage_resource($resource, $destination, $extension) {
		$directory = dirname($destination);
		if ( ! is_dir($directory) && ! @mkdir($directory, 0755, TRUE)) {
			$this->fail('Folder tujuan gambar tidak dapat dibuat: '.$directory);
			return FALSE;
		}

		if ( ! is_writable($directory)) {
			$this->fail('Folder tujuan gambar tidak dapat ditulis: '.$directory);
			return FALSE;
		}

		$temp = @tempnam($directory, '.image-stage-');
		if ($temp === FALSE) {
			$this->fail('Gagal membuat file sementara di: '.$directory);
			return FALSE;
		}

		$written = FALSE;
		switch ($extension) {
			case 'jpg':
			case 'jpeg':
				$written = function_exists('imagejpeg') && @imagejpeg($resource, $temp, $this->jpeg_quality);
			break;
			case 'png':
				$written = function_exists('imagepng') && @imagepng($resource, $temp, $this->png_compression);
			break;
			case 'gif':
				$written = function_exists('imagegif') && @imagegif($resource, $temp);
			break;
			case 'webp':
				$written = function_exists('imagewebp') && @imagewebp($resource, $temp, $this->webp_quality);
			break;
		}

		if ( ! $written || ! is_file($temp) || filesize($temp) <= 0) {
			@unlink($temp);
			$this->fail('Gagal menulis gambar format '.strtoupper($extension).' ke '.$destination);
			return FALSE;
		}

		return array('temp' => $temp, 'destination' => $destination);
	}

	private function commit_staged(array &$staged) {
		$backups = array();
		$committed = array();

		foreach ($staged as $item) {
			$destination = $item['destination'];
			if (is_file($destination)) {
				$backup = @tempnam(dirname($destination), '.image-backup-');
				if ($backup === FALSE) {
					$this->restore_commit($committed, $backups);
					return $this->fail('Gagal menyiapkan backup gambar: '.$destination);
				}
				@unlink($backup);
				if ( ! @rename($destination, $backup)) {
					$this->restore_commit($committed, $backups);
					return $this->fail('Gagal memindahkan gambar lama ke backup: '.$destination);
				}
				$backups[$this->path_key($destination)] = array('destination' => $destination, 'backup' => $backup);
			}
		}

		foreach ($staged as &$item) {
			if ( ! @rename($item['temp'], $item['destination'])) {
				$this->restore_commit($committed, $backups);
				return $this->fail('Gagal mengaktifkan hasil gambar: '.$item['destination']);
			}
			$item['temp'] = '';
			@chmod($item['destination'], 0644);
			$committed[] = $item['destination'];
		}
		unset($item);

		foreach ($backups as $backup) @unlink($backup['backup']);
		return TRUE;
	}

	private function restore_commit(array $committed, array $backups) {
		foreach ($committed as $path) @unlink($path);
		foreach ($backups as $backup) {
			if (is_file($backup['backup'])) @rename($backup['backup'], $backup['destination']);
		}
	}

	private function apply_exif_orientation($resource, $path) {
		if ( ! function_exists('exif_read_data')) return $resource;
		$exif = @exif_read_data($path);
		$orientation = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
		$rotated = FALSE;

		if ($orientation === 3) $rotated = @imagerotate($resource, 180, 0);
		if ($orientation === 6) $rotated = @imagerotate($resource, -90, 0);
		if ($orientation === 8) $rotated = @imagerotate($resource, 90, 0);

		return $rotated === FALSE ? $resource : $rotated;
	}

	private function gif_has_multiple_frames($path) {
		$handle = @fopen($path, 'rb');
		if ($handle === FALSE) return FALSE;

		$header = fread($handle, 13);
		if (strlen($header) !== 13 || (substr($header, 0, 6) !== 'GIF87a' && substr($header, 0, 6) !== 'GIF89a')) {
			fclose($handle);
			return FALSE;
		}

		$packed = ord($header[10]);
		if (($packed & 0x80) !== 0) fseek($handle, 3 * (2 << ($packed & 0x07)), SEEK_CUR);
		$frames = 0;

		while ( ! feof($handle)) {
			$byte = fread($handle, 1);
			if ($byte === '' || $byte === "\x3B") break;

			if ($byte === "\x21") {
				if (fread($handle, 1) === '') break;
				$this->skip_gif_sub_blocks($handle);
				continue;
			}

			if ($byte !== "\x2C") break;
			$descriptor = fread($handle, 9);
			if (strlen($descriptor) !== 9) break;
			$frames++;
			if ($frames > 1) {
				fclose($handle);
				return TRUE;
			}

			$local_packed = ord($descriptor[8]);
			if (($local_packed & 0x80) !== 0) fseek($handle, 3 * (2 << ($local_packed & 0x07)), SEEK_CUR);
			if (fread($handle, 1) === '') break;
			$this->skip_gif_sub_blocks($handle);
		}

		fclose($handle);
		return FALSE;
	}

	private function skip_gif_sub_blocks($handle) {
		while ( ! feof($handle)) {
			$size_byte = fread($handle, 1);
			if ($size_byte === '') return;
			$size = ord($size_byte);
			if ($size === 0) return;
			fseek($handle, $size, SEEK_CUR);
		}
	}

	private function cleanup_staged(array $staged) {
		foreach ($staged as $item) {
			if ( ! empty($item['temp']) && is_file($item['temp'])) @unlink($item['temp']);
		}
	}

	private function destroy($resource) {
		if (is_resource($resource) || (is_object($resource) && get_class($resource) === 'GdImage')) {
			@imagedestroy($resource);
		}
	}

	private function path_key($path) {
		return strtolower(str_replace('\\', '/', $path));
	}

	private function fail($message) {
		$this->last_error = $message;
		$this->log($message);
		return FALSE;
	}

	private function log($message) {
		if (function_exists('log_message')) log_message('error', '[Image_asset] '.$message);
	}
}
