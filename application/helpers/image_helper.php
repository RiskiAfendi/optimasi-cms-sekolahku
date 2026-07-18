<?php defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('image_source_set')) {
	/**
	 * Resolve an original image and an optional, verified WebP sibling.
	 */
	function image_source_set($relative_path, $placeholder_relative = NULL) {
		$relative_path = image_normalize_relative_path($relative_path);
		$placeholder_relative = image_normalize_relative_path($placeholder_relative);

		if ($relative_path === '') {
			return image_source_fallback($relative_path, $placeholder_relative);
		}

		$original_absolute = image_absolute_path($relative_path);
		$original_exists = $original_absolute !== '' && is_file($original_absolute);
		$webp_relative = image_webp_relative_path($relative_path);
		$webp_absolute = image_absolute_path($webp_relative);
		$webp_exists = $webp_absolute !== '' && is_file($webp_absolute);

		if ( ! $original_exists && ! $webp_exists) {
			return image_source_fallback($relative_path, $placeholder_relative);
		}

		$fallback_relative = $original_exists ? $relative_path : $webp_relative;
		$distinct_webp = $webp_exists && $original_exists && strcasecmp($webp_relative, $relative_path) !== 0;
		$preferred_relative = $webp_exists ? $webp_relative : $fallback_relative;
		$preferred_absolute = $webp_exists ? $webp_absolute : $original_absolute;

		return array(
			'requested_relative' => $relative_path,
			'original_relative' => $fallback_relative,
			'original_url' => base_url($fallback_relative),
			'original_exists' => $original_exists,
			'webp_relative' => $webp_exists ? $webp_relative : NULL,
			'webp_url' => $webp_exists ? base_url($webp_relative) : NULL,
			'has_distinct_webp' => $distinct_webp,
			'preferred_relative' => $preferred_relative,
			'preferred_url' => base_url($preferred_relative),
			'preferred_mime' => $webp_exists ? 'image/webp' : image_file_mime($preferred_absolute),
			'used_placeholder' => FALSE,
			'exists' => TRUE
		);
	}
}

if ( ! function_exists('responsive_image_tag')) {
	/**
	 * Render WebP-first markup only when the WebP file really exists.
	 */
	function responsive_image_tag($relative_path, $alt = '', array $attributes = array(), $placeholder_relative = NULL) {
		$image = image_source_set($relative_path, $placeholder_relative);
		if ( ! $image['exists']) return '';

		// Complete a missing dimension from the verified file ratio. This keeps
		// responsive CSS (height:auto) accurate without sacrificing CLS hints.
		$has_width = isset($attributes['width']) && (int) $attributes['width'] > 0;
		$has_height = isset($attributes['height']) && (int) $attributes['height'] > 0;
		if ($has_width xor $has_height) {
			$absolute = image_absolute_path($image['original_relative']);
			$info = $absolute !== '' ? @getimagesize($absolute) : FALSE;
			if (is_array($info) && ! empty($info[0]) && ! empty($info[1])) {
				if ($has_width) {
					$attributes['height'] = max(1, (int) round(((int) $attributes['width'] * $info[1]) / $info[0]));
				} else {
					$attributes['width'] = max(1, (int) round(((int) $attributes['height'] * $info[0]) / $info[1]));
				}
			}
		}
		$attributes['src'] = $image['original_url'];
		$attributes['alt'] = $alt;

		$img = '<img'.image_attribute_string($attributes).'>';
		if ( ! $image['has_distinct_webp']) return $img;

		return '<picture><source srcset="'.htmlspecialchars($image['webp_url'], ENT_QUOTES, 'UTF-8').'" type="image/webp">'.$img.'</picture>';
	}
}

if ( ! function_exists('content_image_markup')) {
	/**
	 * Enhance images inside trusted CMS HTML without mutating stored content.
	 *
	 * Local media images prefer a verified WebP sibling through <picture>.
	 * The original src and every author-supplied attribute remain the fallback.
	 * Images already inside <picture>, remote URLs, data URLs, and missing local
	 * files are never rewritten into an unverified source.
	 */
	function content_image_markup($html, $default_alt = '') {
		if ( ! is_string($html) || $html === '' || stripos($html, '<img') === FALSE) return $html;
		if ( ! class_exists('DOMDocument')) return content_image_fallback_attributes($html, $default_alt);

		$document = new DOMDocument('1.0', 'UTF-8');
		$root_id = 'content-image-root-'.str_replace('.', '-', uniqid('', TRUE));
		$source = '<?xml encoding="UTF-8"><!DOCTYPE html><html><body><div id="'.$root_id.'">'.$html.'</div></body></html>';
		$previous_errors = libxml_use_internal_errors(TRUE);
		$loaded = $document->loadHTML($source, LIBXML_HTML_NODEFDTD);
		libxml_clear_errors();
		libxml_use_internal_errors($previous_errors);
		if ( ! $loaded) return content_image_fallback_attributes($html, $default_alt);

		$root = $document->getElementById($root_id);
		if ( ! $root) return content_image_fallback_attributes($html, $default_alt);

		$images = array();
		foreach ($root->getElementsByTagName('img') as $image_node) $images[] = $image_node;
		foreach ($images as $image_node) {
			content_image_apply_attributes($image_node, $default_alt);

			$relative_path = content_image_relative_path($image_node->getAttribute('src'));
			if ($relative_path === '') continue;
			$image = image_source_set($relative_path);
			if ( ! $image['exists']) continue;

			// If only the verified WebP remains, repair the otherwise broken fallback.
			if ( ! $image['original_exists'] && $image['webp_url']) {
				$image_node->setAttribute('src', $image['webp_url']);
			}

			content_image_apply_dimensions($image_node, $image);
			if ( ! $image['has_distinct_webp']) continue;
			$webp_srcset = content_image_webp_srcset($image_node, $image['webp_url']);
			if ($webp_srcset === NULL) continue;

			$parent = $image_node->parentNode;
			$picture_parent = content_image_picture_parent($image_node, $root);
			if ($picture_parent) {
				// DOMDocument's HTML4 parser may treat <source> as a container.
				// Move the img back beside it so repeated rendering stays valid.
				if ($parent instanceof DOMElement && strtolower($parent->tagName) === 'source' && $parent->parentNode === $picture_parent) {
					if ($parent->nextSibling) $picture_parent->insertBefore($image_node, $parent->nextSibling);
					else $picture_parent->appendChild($image_node);
				}
				if ( ! content_picture_has_webp_source($picture_parent)) {
					$picture_parent->insertBefore(content_image_source_node($document, $webp_srcset, $image_node), $picture_parent->firstChild);
				}
				continue;
			}

			if ( ! $parent) continue;
			$picture = content_image_picture_node($document, $image_node);
			$parent->replaceChild($picture, $image_node);
			$picture->appendChild(content_image_source_node($document, $webp_srcset, $image_node));
			$picture->appendChild($image_node);
		}

		$output = '';
		foreach ($root->childNodes as $child) $output .= $document->saveHTML($child);
		return $output;
	}
}

if ( ! function_exists('content_image_webp_srcset')) {
	function content_image_webp_srcset($image_node, $default_webp_url) {
		$srcset = trim($image_node->getAttribute('srcset'));
		if ($srcset === '') return $default_webp_url;
		if (stripos($srcset, 'data:') !== FALSE) return NULL;

		$webp_candidates = array();
		foreach (explode(',', $srcset) as $candidate) {
			$candidate = trim($candidate);
			if ($candidate === '' || ! preg_match('/^(\S+)(?:\s+(\S+))?$/', $candidate, $matches)) return NULL;
			$descriptor = isset($matches[2]) ? $matches[2] : '';
			if ($descriptor !== '' && ! preg_match('/^(?:\d+w|(?:\d+(?:\.\d+)?)x)$/', $descriptor)) return NULL;

			$relative = content_image_relative_path($matches[1]);
			if ($relative === '') return NULL;
			$candidate_image = image_source_set($relative);
			if ( ! $candidate_image['exists'] || $candidate_image['preferred_mime'] !== 'image/webp') return NULL;
			$webp_candidates[] = $candidate_image['preferred_url'].($descriptor === '' ? '' : ' '.$descriptor);
		}

		return empty($webp_candidates) ? NULL : implode(', ', $webp_candidates);
	}
}

if ( ! function_exists('content_image_picture_node')) {
	function content_image_picture_node($document, $image_node) {
		$picture = $document->createElement('picture');
		$picture->setAttribute('class', 'content-image-picture');

		$class_name = ' '.$image_node->getAttribute('class').' ';
		$inline_style = $image_node->getAttribute('style');
		$width = trim($image_node->getAttribute('width'));
		if (preg_match('/(^|\s)w-100(\s|$)/i', trim($class_name)) || preg_match('/(^|;)\s*width\s*:/i', $inline_style)) {
			$picture->setAttribute('style', 'width:100%;max-width:100%');
		} elseif (ctype_digit($width) && (int) $width > 0) {
			$picture->setAttribute('style', 'width:'.(int) $width.'px;max-width:100%');
		} else {
			$picture->setAttribute('style', 'max-width:100%');
		}

		return $picture;
	}
}

if ( ! function_exists('content_image_picture_parent')) {
	function content_image_picture_parent($image_node, $root) {
		$parent = $image_node->parentNode;
		while ($parent && $parent !== $root) {
			if ($parent instanceof DOMElement && strtolower($parent->tagName) === 'picture') return $parent;
			$parent = $parent->parentNode;
		}
		return NULL;
	}
}

if ( ! function_exists('content_image_apply_attributes')) {
	function content_image_apply_attributes($image_node, $default_alt) {
		if ( ! $image_node->hasAttribute('loading')) $image_node->setAttribute('loading', 'lazy');
		if ( ! $image_node->hasAttribute('decoding')) $image_node->setAttribute('decoding', 'async');
		if ( ! $image_node->hasAttribute('alt') || trim($image_node->getAttribute('alt')) === '') {
			$image_node->setAttribute('alt', (string) $default_alt);
		}
	}
}

if ( ! function_exists('content_image_apply_dimensions')) {
	function content_image_apply_dimensions($image_node, array $image) {
		$has_width = $image_node->hasAttribute('width') && trim($image_node->getAttribute('width')) !== '';
		$has_height = $image_node->hasAttribute('height') && trim($image_node->getAttribute('height')) !== '';
		if ($has_width && $has_height) return;

		$absolute = image_absolute_path($image['preferred_relative']);
		$info = $absolute !== '' ? @getimagesize($absolute) : FALSE;
		if ( ! is_array($info) || empty($info[0]) || empty($info[1])) return;
		$natural_width = (int) $info[0];
		$natural_height = (int) $info[1];

		if ( ! $has_width && ! $has_height) {
			$image_node->setAttribute('width', (string) $natural_width);
			$image_node->setAttribute('height', (string) $natural_height);
			return;
		}

		if ($has_width && ! $has_height && ctype_digit($image_node->getAttribute('width')) && (int) $image_node->getAttribute('width') > 0) {
			$height = max(1, (int) round(((int) $image_node->getAttribute('width') * $natural_height) / $natural_width));
			$image_node->setAttribute('height', (string) $height);
		}
		if ($has_height && ! $has_width && ctype_digit($image_node->getAttribute('height')) && (int) $image_node->getAttribute('height') > 0) {
			$width = max(1, (int) round(((int) $image_node->getAttribute('height') * $natural_width) / $natural_height));
			$image_node->setAttribute('width', (string) $width);
		}
	}
}

if ( ! function_exists('content_image_relative_path')) {
	function content_image_relative_path($src) {
		if ( ! is_string($src) || trim($src) === '') return '';
		$src = html_entity_decode(trim($src), ENT_QUOTES, 'UTF-8');
		$parts = @parse_url($src);
		if ($parts === FALSE) return '';

		$scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
		if ($scheme !== '' && $scheme !== 'http' && $scheme !== 'https') return '';
		$base_parts = @parse_url(base_url());
		if (isset($parts['host'])) {
			if ( ! is_array($base_parts) || ! isset($base_parts['host']) || strcasecmp($parts['host'], $base_parts['host']) !== 0) return '';
			if (isset($parts['port']) && isset($base_parts['port']) && (int) $parts['port'] !== (int) $base_parts['port']) return '';
		}

		$path = isset($parts['path']) ? rawurldecode($parts['path']) : '';
		$base_path = is_array($base_parts) && isset($base_parts['path']) ? trim($base_parts['path'], '/') : '';
		$path = ltrim(str_replace('\\', '/', $path), '/');
		if ($base_path !== '' && ($path === $base_path || strpos($path, $base_path.'/') === 0)) {
			$path = ltrim(substr($path, strlen($base_path)), '/');
		}
		if (strpos($path, 'media_library/') !== 0) return '';
		return image_normalize_relative_path($path);
	}
}

if ( ! function_exists('content_picture_has_webp_source')) {
	function content_picture_has_webp_source($picture) {
		foreach ($picture->childNodes as $child) {
			if ( ! ($child instanceof DOMElement) || strtolower($child->tagName) !== 'source') continue;
			if (strtolower(trim($child->getAttribute('type'))) === 'image/webp') return TRUE;
		}
		return FALSE;
	}
}

if ( ! function_exists('content_image_source_node')) {
	function content_image_source_node($document, $webp_srcset, $image_node = NULL) {
		$source = $document->createElement('source');
		$source->setAttribute('srcset', $webp_srcset);
		$source->setAttribute('type', 'image/webp');
		if ($image_node && $image_node->hasAttribute('sizes')) $source->setAttribute('sizes', $image_node->getAttribute('sizes'));
		return $source;
	}
}

if ( ! function_exists('content_image_fallback_attributes')) {
	function content_image_fallback_attributes($html, $default_alt) {
		return preg_replace_callback('/<img\b[^>]*>/i', function ($matches) use ($default_alt) {
			$tag = $matches[0];
			$attributes = '';
			if ( ! preg_match('/\sloading\s*=/i', $tag)) $attributes .= ' loading="lazy"';
			if ( ! preg_match('/\sdecoding\s*=/i', $tag)) $attributes .= ' decoding="async"';
			if ( ! preg_match('/\salt\s*=\s*(["\'])([^"\']*)\1/i', $tag, $alt) || trim($alt[2]) === '') {
				$escaped = htmlspecialchars((string) $default_alt, ENT_QUOTES, 'UTF-8');
				if (preg_match('/\salt\s*=/i', $tag)) {
					$tag = preg_replace('/\salt\s*=\s*(["\'])[^"\']*\1/i', ' alt="'.$escaped.'"', $tag, 1);
				} else {
					$attributes .= ' alt="'.$escaped.'"';
				}
			}
			return preg_replace('/\s*\/?>$/', $attributes.(substr(rtrim($tag), -2) === '/>' ? ' />' : '>'), $tag, 1);
		}, $html);
	}
}

if ( ! function_exists('image_source_fallback')) {
	function image_source_fallback($requested_relative, $placeholder_relative) {
		if ($placeholder_relative !== '' && $placeholder_relative !== $requested_relative) {
			$fallback = image_source_set($placeholder_relative, NULL);
			$fallback['requested_relative'] = $requested_relative;
			$fallback['used_placeholder'] = TRUE;
			return $fallback;
		}

		return array(
			'requested_relative' => $requested_relative,
			'original_relative' => $requested_relative,
			'original_url' => $requested_relative === '' ? '' : base_url($requested_relative),
			'original_exists' => FALSE,
			'webp_relative' => NULL,
			'webp_url' => NULL,
			'has_distinct_webp' => FALSE,
			'preferred_relative' => $requested_relative,
			'preferred_url' => $requested_relative === '' ? '' : base_url($requested_relative),
			'preferred_mime' => NULL,
			'used_placeholder' => FALSE,
			'exists' => FALSE
		);
	}
}

if ( ! function_exists('image_file_mime')) {
	function image_file_mime($absolute_path) {
		if ( ! is_string($absolute_path) || ! is_file($absolute_path)) return NULL;
		$info = @getimagesize($absolute_path);
		return is_array($info) && ! empty($info['mime']) ? strtolower($info['mime']) : NULL;
	}
}

if ( ! function_exists('image_normalize_relative_path')) {
	function image_normalize_relative_path($path) {
		if ( ! is_string($path)) return '';
		$path = ltrim(str_replace('\\', '/', trim($path)), '/');
		if ($path === '' || strpos($path, "\0") !== FALSE || preg_match('#(^|/)\.\.(/|$)#', $path)) return '';
		if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) return '';
		return preg_replace('#/+#', '/', $path);
	}
}

if ( ! function_exists('image_absolute_path')) {
	function image_absolute_path($relative_path) {
		$relative_path = image_normalize_relative_path($relative_path);
		if ($relative_path === '') return '';
		return rtrim(FCPATH, '/\\').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative_path);
	}
}

if ( ! function_exists('image_webp_relative_path')) {
	function image_webp_relative_path($relative_path) {
		$relative_path = image_normalize_relative_path($relative_path);
		if ($relative_path === '') return '';
		$directory = pathinfo($relative_path, PATHINFO_DIRNAME);
		$filename = pathinfo($relative_path, PATHINFO_FILENAME).'.webp';
		return ($directory === '.' ? '' : $directory.'/').$filename;
	}
}

if ( ! function_exists('image_attribute_string')) {
	function image_attribute_string(array $attributes) {
		$output = '';
		foreach ($attributes as $name => $value) {
			if ( ! preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:.-]*$/', $name)) continue;
			if ($value === FALSE || $value === NULL) continue;
			if ($value === TRUE) {
				$output .= ' '.htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
				continue;
			}
			$output .= ' '.htmlspecialchars($name, ENT_QUOTES, 'UTF-8').'="'.htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8').'"';
		}
		return $output;
	}
}
