<?php
/**
 * WPML String Translation and language-aware URL helpers for Divi Ajax Filter.
 *
 * Mirrors Divi Form Builder’s `WPMLStringTranslator.php` with the `de_daf_*` prefix.
 *
 * @package Divi_Ajax_Filter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'de_daf_wpml_is_available' ) ) {
	/**
	 * Check whether WPML + String Translation is available.
	 *
	 * @return bool
	 */
	function de_daf_wpml_is_available() {
		return defined( 'ICL_SITEPRESS_VERSION' );
	}
}

if ( ! function_exists( 'de_daf_wpml_original_post_id' ) ) {
	/**
	 * Resolve a post ID to its default-language original.
	 *
	 * WPML gives each translation its own post ID. Using that ID in
	 * string registration keys causes duplicates. This helper returns
	 * the post ID of the default-language version so the key stays
	 * stable across all translations.
	 *
	 * @param int|string $post_id Post ID to resolve.
	 * @return int Original (default-language) post ID, or input unchanged.
	 */
	function de_daf_wpml_original_post_id( $post_id ) {
		if ( ! de_daf_wpml_is_available() || empty( $post_id ) || ! is_numeric( $post_id ) ) {
			return (int) $post_id;
		}

		$default_lang = apply_filters( 'wpml_default_language', null );
		if ( empty( $default_lang ) ) {
			return (int) $post_id;
		}

		$post_type = get_post_type( (int) $post_id );
		if ( empty( $post_type ) ) {
			return (int) $post_id;
		}

		$original_id = apply_filters( 'wpml_object_id', (int) $post_id, $post_type, true, $default_lang );
		return $original_id ? (int) $original_id : (int) $post_id;
	}
}

if ( ! function_exists( 'de_daf_wpml_stable_form_key' ) ) {
	/**
	 * Convert a key segment like "{post_id}-…" to a language-independent version.
	 *
	 * Replaces the leading post ID with the default-language original so
	 * WPML string entries do not duplicate per translated post.
	 *
	 * @param string $form_key Key (e.g. "2785-1").
	 * @return string Stabilised key (e.g. "2442-1").
	 */
	function de_daf_wpml_stable_form_key( $form_key ) {
		if ( ! de_daf_wpml_is_available() || empty( $form_key ) ) {
			return $form_key;
		}

		$parts = explode( '-', $form_key, 2 );
		if ( count( $parts ) !== 2 || ! is_numeric( $parts[0] ) ) {
			return $form_key;
		}

		$original_id = de_daf_wpml_original_post_id( (int) $parts[0] );
		return $original_id . '-' . $parts[1];
	}
}

if ( ! function_exists( 'de_daf_wpml_register_and_translate' ) ) {
	/**
	 * Register a string with WPML and return translated value.
	 *
	 * Registration only happens on the site's default language so that the
	 * original (source) text is stored once under a stable key.
	 *
	 * @param string $context Context/group in WPML.
	 * @param string $name    Unique string key.
	 * @param string $value   Original value.
	 * @return string
	 */
	function de_daf_wpml_register_and_translate( $context, $name, $value ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}

		if ( ! de_daf_wpml_is_available() ) {
			return $value;
		}

		$default_lang = apply_filters( 'wpml_default_language', null );
		$current_lang = apply_filters( 'wpml_current_language', null );

		if ( ! $default_lang || ! $current_lang || $current_lang === $default_lang ) {
			do_action( 'wpml_register_single_string', $context, $name, $value, false, $default_lang );
		}

		$translated = apply_filters( 'wpml_translate_single_string', $value, $context, $name );
		return is_string( $translated ) && '' !== $translated ? $translated : $value;
	}
}

if ( ! function_exists( 'de_daf_wpml_translate_options_json' ) ) {
	/**
	 * Register and translate option-list JSON values (select/checkbox/radio style rows).
	 *
	 * @param string            $context     Context/group in WPML.
	 * @param string            $name_prefix Prefix for per-option keys.
	 * @param string|array|null $options     JSON string or array of option items.
	 * @return string|array|null
	 */
	function de_daf_wpml_translate_options_json( $context, $name_prefix, $options ) {
		if ( ! de_daf_wpml_is_available() || empty( $options ) ) {
			return $options;
		}

		$was_string = is_string( $options );
		$data       = $options;

		if ( $was_string ) {
			$decoded = json_decode( $options, true );
			if ( is_array( $decoded ) ) {
				$data = $decoded;
			} else {
				return $options;
			}
		}

		if ( ! is_array( $data ) ) {
			return $options;
		}

		foreach ( $data as $idx => $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			foreach ( array( 'value', 'label', 'link_text', 'text' ) as $field_key ) {
				if ( isset( $item[ $field_key ] ) && is_string( $item[ $field_key ] ) && '' !== trim( $item[ $field_key ] ) ) {
					$item[ $field_key ] = de_daf_wpml_register_and_translate(
						$context,
						$name_prefix . '.' . $idx . '.' . $field_key,
						$item[ $field_key ]
					);
				}
			}

			$data[ $idx ] = $item;
		}

		return $was_string ? wp_json_encode( $data ) : $data;
	}
}

if ( ! function_exists( 'de_daf_resolve_redirect_url_for_current_language' ) ) {
	/**
	 * Map internal module URLs to the permalink for the current language (WPML or Polylang).
	 *
	 * @param string $url URL from module settings.
	 * @return string
	 */
	function de_daf_resolve_redirect_url_for_current_language( $url ) {
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return $url;
		}

		$original = trim( $url );
		$resolved = $original;

		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$parsed    = wp_parse_url( $original );

		if ( ! empty( $parsed['host'] ) && $site_host && strcasecmp( (string) $parsed['host'], (string) $site_host ) !== 0 ) {
			if ( de_daf_wpml_is_available() ) {
				$current_lang = apply_filters( 'wpml_current_language', null );
				if ( $current_lang ) {
					$converted = apply_filters( 'wpml_permalink', $original, $current_lang, true );
					if ( is_string( $converted ) && '' !== $converted && $converted !== $original ) {
						return apply_filters( 'de_daf_resolve_redirect_url', $converted, $original );
					}
				}
			}
			return apply_filters( 'de_daf_resolve_redirect_url', $resolved, $original );
		}

		$lookup = $original;
		if ( empty( $parsed['host'] ) && ! empty( $parsed['path'] ) && '/' === substr( $original, 0, 1 ) ) {
			$lookup = home_url( $parsed['path'] );
			if ( ! empty( $parsed['query'] ) ) {
				$lookup .= '?' . $parsed['query'];
			}
		}

		$post_id = url_to_postid( $lookup );

		if ( ! $post_id && de_daf_wpml_is_available() ) {
			$current_lang = apply_filters( 'wpml_current_language', null );
			if ( $current_lang ) {
				$converted = apply_filters( 'wpml_permalink', $original, $current_lang, true );
				if ( is_string( $converted ) && '' !== $converted && $converted !== $original ) {
					return apply_filters( 'de_daf_resolve_redirect_url', $converted, $original );
				}
			}
			return apply_filters( 'de_daf_resolve_redirect_url', $resolved, $original );
		}

		if ( ! $post_id ) {
			return apply_filters( 'de_daf_resolve_redirect_url', $resolved, $original );
		}

		$post_type = get_post_type( (int) $post_id );
		if ( ! $post_type ) {
			return apply_filters( 'de_daf_resolve_redirect_url', $resolved, $original );
		}

		$target_id = (int) $post_id;

		if ( de_daf_wpml_is_available() ) {
			$current_lang = apply_filters( 'wpml_current_language', null );
			if ( $current_lang ) {
				$mapped = apply_filters( 'wpml_object_id', (int) $post_id, $post_type, true, $current_lang );
				if ( $mapped ) {
					$target_id = (int) $mapped;
				}
			}
		} elseif ( function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
			$lang = pll_current_language( 'slug' );
			if ( $lang ) {
				$translated = pll_get_post( (int) $post_id, $lang );
				if ( $translated ) {
					$target_id = (int) $translated;
				}
			}
		}

		if ( $target_id === (int) $post_id ) {
			return apply_filters( 'de_daf_resolve_redirect_url', $resolved, $original );
		}

		$new_url = get_permalink( $target_id );
		if ( $new_url && is_string( $new_url ) ) {
			$resolved = $new_url;
		}

		return apply_filters( 'de_daf_resolve_redirect_url', $resolved, $original );
	}
}

if ( ! class_exists( 'DE_DAF_WPML_String_Keys' ) ) {
	/**
	 * Helpers for stable WPML string names (post-ID segments, attribute path segments).
	 *
	 * Use from `DEAF\Modules\*` renderers as `\DE_DAF_WPML_String_Keys`.
	 */
	final class DE_DAF_WPML_String_Keys {

		/**
		 * Post ID segment for keys: default-language ID when WPML is active.
		 *
		 * @param int|string $post_id Post ID from builder context.
		 * @return int
		 */
		public static function stable_post_id( $post_id ) {
			return de_daf_wpml_original_post_id( $post_id );
		}

		/**
		 * Build a string name: `{prefix}|{stabilised_post}|{rest...}`.
		 *
		 * @param string        $prefix  Module or group prefix.
		 * @param int|string|null $post_id Post ID for stabilisation; omit if not applicable.
		 * @param string        ...$path  Additional segments (e.g. attribute path pieces).
		 * @return string
		 */
		public static function name( $prefix, $post_id = null, ...$path ) {
			$parts = array( (string) $prefix );
			if ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) ) {
				$parts[] = (string) self::stable_post_id( $post_id );
			}
			foreach ( $path as $segment ) {
				if ( '' !== $segment && null !== $segment ) {
					$parts[] = (string) $segment;
				}
			}
			return implode( '|', $parts );
		}
	}
}

if ( ! function_exists( 'de_daf_wpml_divi4_block_id' ) ) {
	/**
	 * Stable per-instance segment for WPML keys on Divi 4 modules (mirrors Divi 5 block id).
	 *
	 * @param string               $render_slug Module slug passed to render().
	 * @param array<string, mixed> $props       Module props (fallback: module_id, css_id).
	 * @return string
	 */
	function de_daf_wpml_divi4_block_id( $render_slug, $props = array() ) {
		$segment = '';
		if ( class_exists( 'ET_Builder_Element' ) && is_string( $render_slug ) && $render_slug !== '' ) {
			$order_class = ET_Builder_Element::get_module_order_class( $render_slug );
			if ( is_string( $order_class ) && $order_class !== '' ) {
				$segment = $order_class;
			}
		}
		if ( $segment === '' ) {
			$props = is_array( $props ) ? $props : array();
			if ( ! empty( $props['module_id'] ) && is_string( $props['module_id'] ) ) {
				$segment = $props['module_id'];
			} elseif ( ! empty( $props['css_id'] ) && is_string( $props['css_id'] ) ) {
				$segment = $props['css_id'];
			} else {
				$segment = 'divi4';
			}
		}
		$segment = preg_replace( '/[^a-zA-Z0-9_-]/', '-', (string) $segment );
		$segment = trim( $segment, '-' );
		return $segment !== '' ? $segment : 'divi4';
	}
}

if ( ! function_exists( 'de_daf_wpml_filter_posts_string' ) ) {
	/**
	 * Register/translate a Filter Posts user-visible string (Divi 4 + shared key shape with Divi 5).
	 *
	 * @param string        $value    Raw string.
	 * @param int|null      $post_id  Singular post ID or null.
	 * @param string        $block_id Instance id from de_daf_wpml_divi4_block_id().
	 * @param string        ...$path   Key segments after prefix/post/block.
	 * @return string
	 */
	function de_daf_wpml_filter_posts_string( $value, $post_id, $block_id, ...$path ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}
		$post_for_name = ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) && (int) $post_id > 0 )
			? (int) $post_id
			: null;
		$name = DE_DAF_WPML_String_Keys::name( 'FilterPosts', $post_for_name, $block_id, ...$path );
		return de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts', $name, $value );
	}
}

if ( ! function_exists( 'de_daf_wpml_archive_loop_string' ) ) {
	/**
	 * Register/translate an Archive Loop user-visible string (Divi 4 Machine Loop uses the same prefix/context as D5 Archive Loop).
	 *
	 * @param string        $value    Raw string.
	 * @param int|null      $post_id  Singular post ID or null.
	 * @param string        $block_id Instance id from de_daf_wpml_divi4_block_id().
	 * @param string        ...$path   Key segments.
	 * @return string
	 */
	function de_daf_wpml_archive_loop_string( $value, $post_id, $block_id, ...$path ) {
		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}
		$post_for_name = ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) && (int) $post_id > 0 )
			? (int) $post_id
			: null;
		$name = DE_DAF_WPML_String_Keys::name( 'ArchiveLoop', $post_for_name, $block_id, ...$path );
		return de_daf_wpml_register_and_translate( 'Divi Machine - Archive Loop', $name, $value );
	}
}
