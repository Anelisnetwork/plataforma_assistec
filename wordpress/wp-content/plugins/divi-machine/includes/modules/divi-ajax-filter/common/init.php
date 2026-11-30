<?php 

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

// Load cache functions early - used by REST API and AJAX handlers
require_once DE_DF_PATH . 'common/daf-cache.php';

// WPML String Translation + language-aware URL helpers (`de_daf_*`).
require_once DE_DF_PATH . 'includes/class-deaf-wpml-string-translator.php';

// WooCommerce Wholesale Prices — REST endpoint detection + role hint for filter/loadmore routes.
require_once DE_DF_PATH . 'includes/restcalls/shared/daf-wwp-rest-compat.php';

require_once DE_DF_PATH . 'common/daf-gutenberg.php';
require_once DE_DF_PATH . 'includes/restcalls/settings/rest-settings.php';
require_once DE_DF_PATH . 'common/Shared/helpers/divi-blocks-renderer.php';

/*
Load the Divi Engine Ajax Handlers
*/
if ( !function_exists('daf_wpml_currency_ajax_actions')) {
  function daf_wpml_currency_ajax_actions( $actions ) {
    $actions[] = 'divi_filter_ajax_handler';
    $actions[] = 'divi_filter_get_post_modal_ajax_handler';
    $actions[] = 'divi_filter_loadmore_ajax_handler';
    $actions[] = 'divi_filter_get_sub_category_handler';
    $actions[] = 'ajax_marker_layout_ajax_handler';

    return $actions;
  }

  add_filter( 'wcml_multi_currency_ajax_actions', 'daf_wpml_currency_ajax_actions', 10, 1 );
}

/*
Load our scripts and styles
*/
if ( !function_exists('divi_filter_enqueue_scripts') ) {
  function divi_filter_enqueue_scripts() {
      wp_register_script( 'divi-filter-rangeSlider-js', plugins_url('/js/ion.rangeSlider.min.js', __DIR__ ), array( 'jquery' ), DE_DF_VERSION, true );
      wp_register_style( 'divi-filter-rangeSlider-css', plugins_url( '/css/ion.rangeSlider.min.css' , __DIR__ ), array(), DE_DF_VERSION, 'all' );

      wp_register_script( 'divi-filter-moment-js', false, array( 'moment' ), DE_DF_VERSION, true );

      wp_register_script( 'divi-filter-daterange-js', plugins_url('/js/daterangepicker.js', __DIR__ ), array( 'jquery', 'moment' ), DE_DF_VERSION, true );
      wp_register_style( 'divi-filter-daterange-css', plugins_url( '/css/daterangepicker.css' , __DIR__ ), array(), DE_DF_VERSION, 'all' );
      
      wp_register_script( 'divi-filter-select2-js', plugins_url('/js/select2.min.js', __DIR__ ), array( 'jquery' ), DE_DF_VERSION );
      wp_register_style( 'divi-filter-select2-css', plugins_url( '/css/select2.min.css' , __DIR__ ), array(), DE_DF_VERSION, 'all' );
  }
  add_action( 'wp_enqueue_scripts', 'divi_filter_enqueue_scripts' );    
}

/*
Get the removed params
*/
if ( !function_exists('Divi_filter_remove_get_params')) {
    add_filter( 'query_vars', 'Divi_filter_remove_get_params', 10, 1 );

    function Divi_filter_remove_get_params( $query ){
        global $divi_filter_removed_param;
        $divi_filter_removed_param = array();
        $is_search_page = false;
        if ( ! empty( $_GET['filter'] ) && sanitize_text_field( wp_unslash( $_GET['filter'] ) ) === 'true' ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $is_geolocation_enabled = false;
            if ( class_exists('WC_Admin_Settings') ) {
                $geolocation_setting = WC_Admin_Settings::get_option( 'woocommerce_default_customer_address', '' );

                if ( $geolocation_setting == 'geolocation_ajax') {
                    $is_geolocation_enabled = true;
                }
            }
            if ( isset( $_GET['is_search'] ) && sanitize_text_field( wp_unslash( $_GET['is_search'] ) ) === 'true' ) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
               $is_search_page = true;
            }
            foreach ( $_GET as $key => $param ) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                $param_val = sanitize_text_field( $param );
                if ( $key != 'filter'){
                    if ( ( $is_search_page == false || ( $is_search_page == true && $key != 's' ) ) && !( $is_geolocation_enabled == true && $key == 'v' ) ){
                        $divi_filter_removed_param[$key] = $param_val;
                        unset($_GET[$key]);  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    }
                }
            }

            $divi_filter_removed_param['filter'] = 'true';
            if ( isset( $_GET['filter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                unset( $_GET['filter'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            }
        }
        return $query;
  }  
}

/*
* Radius Search query
*/
if ( !function_exists('divi_filter_map_search_join') ) {
  function divi_filter_map_search_join( $join, $query ) {

      global $address_filter_var;
      global $wpdb; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching

      if ( isset($address_filter_var['is_filter']) && $address_filter_var['is_filter'] ) {
          $join  .= " LEFT JOIN (
            SELECT
              pm.post_id,
              SUBSTRING_INDEX(
                  SUBSTRING(pm.meta_value, ( INSTR( pm.meta_value, CONCAT( 'lat', '\";' )  ) + 7 ) ),
                ';', 1 ) AS lat,
              SUBSTRING_INDEX(
                  SUBSTRING(pm.meta_value, ( INSTR( pm.meta_value, CONCAT( 'lng', '\";' )  ) + 7 ) ),
                ';', 1 ) AS lng
            FROM {$wpdb->postmeta} pm
            WHERE pm.meta_key = '". $address_filter_var['address_field'] . "'
          ) as latlng ON {$wpdb->posts}.ID = latlng.post_id
          ";
      }

      return $join;
  }
  add_filter( 'posts_join', 'divi_filter_map_search_join', 9, 2 );
}

/*
* Radius Search query
*/
if ( !function_exists('divi_filter_map_search_where') ) {
  function divi_filter_map_search_where( $where, $query ) {

      global $address_filter_var;
      global $wpdb; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching

      if ( isset($address_filter_var['is_filter']) && $address_filter_var['is_filter']) {
        $earth_radius = 3959; //In Miles
        if ( $address_filter_var['radius_unit'] == 'km' ) {
          $earth_radius = 6371;
        }

        if ( strpos( $address_filter_var['radius'], ';' ) ) {
          $radius_val = explode(';', $address_filter_var['radius']);
          $radius_from = $radius_val[0];
          $radius_to = $radius_val[1];

          $where .= $wpdb->prepare(
              ' AND acos(cos(%f * (PI()/180)) *
                     cos(%f * (PI()/180)) *
                     cos(latlng.lat * (PI()/180)) *
                     cos(latlng.lng * (PI()/180))
                     +
                     cos(%f * (PI()/180)) *
                     sin(%f * (PI()/180)) *
                     cos(latlng.lat * (PI()/180)) *
                     sin(latlng.lng * (PI()/180))
                     +
                     sin(%f * (PI()/180)) *
                     sin(latlng.lat * (PI()/180))
                    ) * %d < %d
                AND acos(cos(%f * (PI()/180)) *
                     cos(%f * (PI()/180)) *
                     cos(latlng.lat * (PI()/180)) *
                     cos(latlng.lng * (PI()/180))
                     +
                     cos(%f * (PI()/180)) *
                     sin(%f * (PI()/180)) *
                     cos(latlng.lat * (PI()/180)) *
                     sin(latlng.lng * (PI()/180))
                     +
                     sin(%f * (PI()/180)) *
                     sin(latlng.lat * (PI()/180))
                    ) * %d > %d',
              $address_filter_var['lat'],
              $address_filter_var['lng'],
              $address_filter_var['lat'],
              $address_filter_var['lng'],
              $address_filter_var['lat'],
              $earth_radius,
              $radius_to,
              $address_filter_var['lat'],
              $address_filter_var['lng'],
              $address_filter_var['lat'],
              $address_filter_var['lng'],
              $address_filter_var['lat'],
              $earth_radius,
              $radius_from
          );
        } else {
          $where .= $wpdb->prepare(
              ' AND acos(cos(%f * (PI()/180)) *
                     cos(%f * (PI()/180)) *
                     cos(latlng.lat * (PI()/180)) *
                     cos(latlng.lng * (PI()/180))
                     +
                     cos(%f * (PI()/180)) *
                     sin(%f * (PI()/180)) *
                     cos(latlng.lat * (PI()/180)) *
                     sin(latlng.lng * (PI()/180))
                     +
                     sin(%f * (PI()/180)) *
                     sin(latlng.lat * (PI()/180))
                    ) * %d < %d',
              $address_filter_var['lat'],
              $address_filter_var['lng'],
              $address_filter_var['lat'],
              $address_filter_var['lng'],
              $address_filter_var['lat'],
              $earth_radius,
              $address_filter_var['radius']
          );
        }
      }

      return $where;
  }
  add_filter( 'posts_where', 'divi_filter_map_search_where', 9, 2 );
}

/*
Price Filter Search
*/
if ( !function_exists( 'bodycommerce_product_search_join' ) ) {
    function bodycommerce_product_search_join( $join, $query ) {
    
        global $price_filter_var;
        global $wpdb; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching

        if ( ( is_array( $query->query_vars['post_type'] ) && in_array( 'product', $query->query_vars['post_type'] ) ) || $query->query_vars['post_type'] == 'product') {
            if ( isset($price_filter_var['is_filter']) && $price_filter_var['is_filter'] ) {
                $join  .= " LEFT JOIN {$wpdb->wc_product_meta_lookup} wc_product_meta_lookup ON $wpdb->posts.ID = wc_product_meta_lookup.product_id ";    
            }
        }

        if ( ! $query->is_main_query() || is_admin() || ! is_search() || ( !function_exists('is_woocommerce') || (function_exists('is_woocommerce') && ! is_woocommerce() ) ) ) {
            return $join;
        }

        $join .= " LEFT JOIN {$wpdb->postmeta} iconic_post_meta ON {$wpdb->posts}.ID = iconic_post_meta.post_id ";
        return $join;
    }
    add_filter( 'posts_join', 'bodycommerce_product_search_join', 10, 2 );
}

if ( !function_exists('bodycommerce_product_search_where') ) {
    function bodycommerce_product_search_where( $where, $query ) {

        global $price_filter_var;
        global $wpdb; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching

        if ( ( is_array( $query->query_vars['post_type'] ) && in_array( 'product', $query->query_vars['post_type'] ) ) || $query->query_vars['post_type'] == 'product') {
            if ( isset($price_filter_var['is_filter']) && $price_filter_var['is_filter']) {
                // Include products where price range overlaps with selected range:
                // - Product's max_price >= user's min_price (product not entirely below range)
                // - Product's min_price <= user's max_price (product not entirely above range)
                $min_price = isset($price_filter_var['min_price']) ? $price_filter_var['min_price'] : 0;
                $max_price = isset($price_filter_var['max_price']) ? $price_filter_var['max_price'] : 999999;
                
                $where_clause = $wpdb->prepare(
                    ' AND wc_product_meta_lookup.max_price >= %f AND wc_product_meta_lookup.min_price <= %f ',
                    $min_price,
                    $max_price
                );
                $where .= $where_clause;
                
                // Debug logging - requires admin privileges
                $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
                
                if ($daf_debug) {
                    error_log('[DAF][PRICE-FILTER][SQL] Applied price filter WHERE clause: ' . $where_clause); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log('[DAF][PRICE-FILTER][SQL] Price filter vars: ' . print_r($price_filter_var, true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r
                    error_log('[DAF][PRICE-FILTER][SQL] Post type: ' . print_r($query->query_vars['post_type'], true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r
                }
            } else {
                // Debug logging when filter is NOT applied - requires admin privileges
                $daf_debug = function_exists( 'daf_is_debug_enabled' ) && daf_is_debug_enabled();
                
                if ($daf_debug) {
                    error_log('[DAF][PRICE-FILTER][SQL] Price filter NOT applied. price_filter_var: ' . print_r($price_filter_var, true)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log, WordPress.PHP.DevelopmentFunctions.error_log_print_r
                    error_log('[DAF][PRICE-FILTER][SQL] is_filter check: ' . (isset($price_filter_var['is_filter']) ? ($price_filter_var['is_filter'] ? 'true' : 'false') : 'not set')); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                }
            }
        }

        if ( ! $query->is_main_query() || is_admin() || ! is_search() || ( !function_exists('is_woocommerce') || (function_exists('is_woocommerce') && ! is_woocommerce() ) ) ) {
            return $where;
        }        
        
        $where = preg_replace(
            "/\(\s*{$wpdb->posts}.post_title\s+LIKE\s*(\'[^\']+\')\s*\)/",
            "({$wpdb->posts}.post_title LIKE $1) OR (iconic_post_meta.meta_key = '_sku' AND iconic_post_meta.meta_value LIKE $1)", $where );

        return $where;
    }
    add_filter( 'posts_where', 'bodycommerce_product_search_where', 10, 2 );
}

/*
Allowed HTML tags
*/
if (! function_exists('d5_allowed_html')) {
    function d5_allowed_html() {
        return array(
            'a'      => array(
                'href'  => true,
                'title' => true,
                'class' => true,
                'id'    => true,
                'style' => true,
                'target' => true,
                'rel'   => true,
            ),
            'abbr'   => array( 'title' => true ),
            'b'      => array( 'style' => true ),
            'blockquote' => array( 'cite' => true, 'style' => true ),
            'cite'   => array( 'style' => true ),
            'code'   => array( 'style' => true ),
            'del'    => array( 'datetime' => true, 'style' => true ),
            'div'    => array( 'class' => true, 'id' => true, 'style' => true ),
            'em'     => array( 'style' => true ),
            'i'      => array( 'class' => true, 'style' => true ),
            'img'    => array(
                'src'    => true,
                'alt'    => true,
                'title'  => true,
                'class'  => true,
                'id'     => true,
                'style'  => true,
                'width'  => true,
                'height' => true,
            ),
            'li'     => array( 'class' => true, 'style' => true ),
            'ol'     => array( 'class' => true, 'style' => true ),
            'ul'     => array( 'class' => true, 'style' => true ),
            'p'      => array( 'class' => true, 'id' => true, 'style' => true ),
            'span'   => array( 'class' => true, 'id' => true, 'style' => true ),
            'strong' => array( 'style' => true ),
            'u'      => array( 'style' => true ),
            'br'     => array(),
            'h1'     => array( 'class' => true, 'id' => true, 'style' => true ),
            'h2'     => array( 'class' => true, 'id' => true, 'style' => true ),
            'h3'     => array( 'class' => true, 'id' => true, 'style' => true ),
            'h4'     => array( 'class' => true, 'id' => true, 'style' => true ),
            'h5'     => array( 'class' => true, 'id' => true, 'style' => true ),
            'h6'     => array( 'class' => true, 'id' => true, 'style' => true ),
        );
    }
}

/*
Custom wpkses for the filter
*/
if ( !function_exists('de_custom_wpkses_post_tags')) {
    function de_custom_wpkses_post_tags( $tags, $context ) {
        $allowed_atts = array(
            'align'      => true,
            'class'      => true,
            'type'       => true,
            'id'         => true,
            'dir'        => true,
            'lang'       => true,
            'style'      => true,
            'xml:lang'   => true,
            'src'        => true,
            'alt'        => true,
            'href'       => true,
            'rel'        => true,
            'rev'        => true,
            'target'     => true,
            'novalidate' => true,
            'type'       => true,
            'value'      => true,
            'name'       => true,
            'tabindex'   => true,
            'action'     => true,
            'method'     => true,
            'for'        => true,
            'width'      => true,
            'height'     => true,
            'data'       => true,
            'data-*'     => true,
            'title'      => true,
            'for'        => true,
            'selected'  => true,
            'name'      => true,
            'value'     => true,
            'placeholder' => true,
            'aria-label'  => true,
            'size'        => true,
            'min'        => true,
            'max'        => true,
            'inputmode'  => true,
            'autocomplete' => true
        );

        if ( 'post' === $context ) {
            $tags['form']     = $allowed_atts;
            $tags['label']    = $allowed_atts;
            $tags['select']   = $allowed_atts;
            $tags['option']   = $allowed_atts;
            $tags['input']    = $allowed_atts;
            $tags['textarea'] = $allowed_atts;
            $tags['iframe']   = $allowed_atts;
            $tags['script']   = $allowed_atts;
            $tags['style']    = $allowed_atts;
            $tags['strong']   = $allowed_atts;
            $tags['small']    = $allowed_atts;
            $tags['table']    = $allowed_atts;
            $tags['span']     = $allowed_atts;
            $tags['abbr']     = $allowed_atts;
            $tags['code']     = $allowed_atts;
            $tags['pre']      = $allowed_atts;
            $tags['div']      = $allowed_atts;
            $tags['img']      = $allowed_atts;
            $tags['h1']       = $allowed_atts;
            $tags['h2']       = $allowed_atts;
            $tags['h3']       = $allowed_atts;
            $tags['h4']       = $allowed_atts;
            $tags['h5']       = $allowed_atts;
            $tags['h6']       = $allowed_atts;
            $tags['ol']       = $allowed_atts;
            $tags['ul']       = $allowed_atts;
            $tags['li']       = $allowed_atts;
            $tags['em']       = $allowed_atts;
            $tags['hr']       = $allowed_atts;
            $tags['br']       = $allowed_atts;
            $tags['tr']       = $allowed_atts;
            $tags['td']       = $allowed_atts;
            $tags['p']        = $allowed_atts;
            $tags['a']        = $allowed_atts;
            $tags['b']        = $allowed_atts;
            $tags['i']        = $allowed_atts;

            $svg_args = array(
                'svg'   => array(
                    'class'           => true,
                    'aria-hidden'     => true,
                    'aria-labelledby' => true,
                    'role'            => true,
                    'xmlns'           => true,
                    'width'           => true,
                    'height'          => true,
                    'viewbox'         => true, // <= Must be lower case!
                    'style'           => true
                ),
                'g'     => array( 
                    'fill'            => true,
                    'style'           => true
                ),
                'title' => array( 
                    'title'           => true,
                    'style'           => true
                ),
                'path'  => array( 
                    'd'               => true, 
                    'fill'            => true,
                    'style'           => true
                ),
                'circle' => array(
                    'cx'              => true,
                    'cy'              => true,
                    'r'               => true,
                    'fill'            => true,
                    'style'           => true
                ),
                'rect' => array(
                    'x'               => true,
                    'y'               => true,
                    'width'           => true,
                    'height'          => true,
                    'fill'            => true,
                    'style'           => true
                ),
                'polygon' => array(
                    'points'          => true,
                    'fill'            => true,
                    'style'           => true
                ),
                'polyline' => array(
                    'points'          => true,
                    'fill'            => true,
                    'style'           => true
                ),
                'line' => array(
                    'x1'              => true,
                    'y1'              => true,
                    'x2'              => true,
                    'y2'              => true,
                    'fill'            => true,
                    'style'           => true
                ),
                'ellipse' => array(
                    'cx'              => true,
                    'cy'              => true,
                    'rx'              => true,
                    'ry'              => true,
                    'fill'            => true,
                    'style'           => true
                )
            );

            $tags = array_merge( $tags, $svg_args );

            $audio_args = array(
                'audio' => array(
                    'autoplay'        => true,
                    'controls'        => true,
                    'loop'            => true,
                    'muted'           => true,
                    'preload'         => true,
                    'src'             => true,
                    'style'           => true
                ),
                'source' => array(
                    'src'             => true,
                    'type'            => true,
                    'style'           => true
                )
            );

            $tags = array_merge( $tags, $audio_args );
        }

        return $tags;
    }
    add_filter( 'wp_kses_allowed_html', 'de_custom_wpkses_post_tags', 10, 2 );
}

if ( ! function_exists( 'de_fix_wp_kses_script_inner_entities' ) ) {
	/**
	 * After wp_kses_post(), ampersands inside <script> bodies are HTML-encoded (e.g. && becomes &amp;&amp;),
	 * which breaks inline JavaScript from third-party embeds (Flip Book, etc.). Decode entities only inside
	 * script element text content; attributes on the opening tag are left unchanged.
	 *
	 * @param string $content HTML already filtered with wp_kses_post().
	 * @return string
	 */
	function de_fix_wp_kses_script_inner_entities( $content ) {
		if ( $content === '' || stripos( $content, '<script' ) === false ) {
			return $content;
		}
		$flags = ENT_QUOTES;
		if ( defined( 'ENT_HTML5' ) ) {
			$flags |= ENT_HTML5;
		}
		return preg_replace_callback(
			'/<script\b[^>]*>.*?<\/script>/is',
			static function ( $m ) use ( $flags ) {
				$full = $m[0];
				$gt   = strpos( $full, '>' );
				if ( false === $gt ) {
					return $full;
				}
				$open_end = $gt + 1;
				$close    = stripos( $full, '</script>', $open_end );
				if ( false === $close ) {
					return $full;
				}
				$before = substr( $full, 0, $open_end );
				$body   = substr( $full, $open_end, $close - $open_end );
				$after  = substr( $full, $close );
				return $before . html_entity_decode( $body, $flags, 'UTF-8' ) . $after;
			},
			$content
		);
	}
}

if ( ! function_exists( 'de_kses_loop_layout_html' ) ) {
	/**
	 * Sanitize custom loop layout HTML for archive/filter output, then fix script bodies mangled by kses.
	 *
	 * @param string $content Raw layout HTML (after the_content / builder render).
	 * @return string
	 */
	function de_kses_loop_layout_html( $content ) {
		return de_fix_wp_kses_script_inner_entities( wp_kses_post( $content ) );
	}
}

if (!function_exists('de_safe_output_svg')) {

    function de_safe_output_svg($content) {
        // Bypass wp_kses_post if the content is SVG
        if (strpos($content, '<svg') !== false) {
            return $content; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- SVG content is safe, wp_kses_post renders the SVG wrong so we need to bypass it
        } else {
            return de_kses_loop_layout_html( $content );
        }
    }

}

if ( !function_exists( 'custom_wpkses_style_css' ) ) {
    function custom_wpkses_style_css( $styles ) {
            $styles[] = 'fill';
            $styles[] = 'fill-rule';
            $styles[] = 'stroke';
            $styles[] = 'stroke-width';
            $styles[] = 'display';
            
            return $styles;
    }
    add_filter( 'safe_style_css', 'custom_wpkses_style_css' );
}

/*
Get Divi Engine Option Value
*/
if ( !function_exists( 'de_get_option_value' ) ) {
    function de_get_option_value( $plugin_name, $option_name ) {
        global $deGlobalOptions;

        if ( !isset( $deGlobalOptions[ $plugin_name ] ) ) {
            $deGlobalOptions[ $plugin_name ] = maybe_unserialize( get_option( $plugin_name . '_options' ) );
        }

        return isset( $deGlobalOptions[ $plugin_name ][ $option_name ] )?$deGlobalOptions[ $plugin_name ][ $option_name ]:'';
    }
}

if ( ! function_exists( 'de_daf_is_enabled_bool_option' ) ) {
	/**
	 * Normalize settings values that can be stored as bool/int/string toggles.
	 *
	 * @param string $plugin_name Plugin settings namespace.
	 * @param string $option_name Option key.
	 * @return bool
	 */
	function de_daf_is_enabled_bool_option( $plugin_name, $option_name ) {
		$value = de_get_option_value( $plugin_name, $option_name );

		if ( true === $value || 1 === $value || '1' === $value ) {
			return true;
		}

		if ( is_string( $value ) ) {
			$normalized = strtolower( trim( $value ) );
			return in_array( $normalized, array( 'on', 'true', 'yes' ), true );
		}

		return false;
	}
}

if ( ! function_exists( 'de_daf_get_plugin_options_map' ) ) {
	/**
	 * Get the raw plugin options array so we can detect stored keys.
	 *
	 * @param string $plugin_name Plugin settings namespace.
	 * @return array<string,mixed>
	 */
	function de_daf_get_plugin_options_map( $plugin_name ) {
		static $options_map_cache = array();

		if ( array_key_exists( $plugin_name, $options_map_cache ) ) {
			return $options_map_cache[ $plugin_name ];
		}

		$raw_option = get_option( $plugin_name . '_options', null );
		if ( is_array( $raw_option ) ) {
			$options_map_cache[ $plugin_name ] = $raw_option;
			return $options_map_cache[ $plugin_name ];
		}

		$unserialized = maybe_unserialize( $raw_option );
		$options_map_cache[ $plugin_name ] = is_array( $unserialized ) ? $unserialized : array();

		return $options_map_cache[ $plugin_name ];
	}
}

if ( ! function_exists( 'de_daf_get_layout_rendering_mode' ) ) {
	/**
	 * Resolve layout rendering mode for a plugin with backward compatibility.
	 *
	 * @param string $plugin_name Plugin settings namespace.
	 * @return string "standard" or "compatibility".
	 */
	function de_daf_get_layout_rendering_mode( $plugin_name ) {
		$options_map = de_daf_get_plugin_options_map( $plugin_name );

		if ( array_key_exists( 'daf_layout_rendering_mode', $options_map ) ) {
			$mode = $options_map['daf_layout_rendering_mode'];

			if ( is_string( $mode ) ) {
				$normalized = strtolower( trim( $mode ) );
				if ( in_array( $normalized, array( 'standard', 'compatibility' ), true ) ) {
					return $normalized;
				}
			}

			// Invalid stored mode should never block the fast-path default.
			return 'standard';
		}

		// Backward compatibility: respect explicitly saved legacy toggle values.
		if ( array_key_exists( 'daf_trust_layout_output', $options_map ) ) {
			return de_daf_is_enabled_bool_option( $plugin_name, 'daf_trust_layout_output' ) ? 'standard' : 'compatibility';
		}

		// New installs with no saved options should use fast standard mode by default.
		if ( empty( $options_map ) ) {
			return 'standard';
		}

		// Existing installs with saved options but no rendering key keep stricter behavior.
		return 'compatibility';
	}
}

if ( ! function_exists( 'de_daf_plugin_has_layout_mode_signal' ) ) {
	/**
	 * Check whether a plugin has explicit layout rendering preferences saved.
	 *
	 * @param string $plugin_name Plugin settings namespace.
	 * @return bool
	 */
	function de_daf_plugin_has_layout_mode_signal( $plugin_name ) {
		$options_map = de_daf_get_plugin_options_map( $plugin_name );

		return array_key_exists( 'daf_layout_rendering_mode', $options_map ) || array_key_exists( 'daf_trust_layout_output', $options_map );
	}
}

if ( ! function_exists( 'de_daf_filter_layout_rendering_mode' ) ) {
	/**
	 * Resolve whether standard (fast) layout rendering should be used.
	 *
	 * @param bool       $use_standard_layout Existing rendering decision.
	 * @param string     $context             Render context key.
	 * @param int|string $post_id             Current post ID where available.
	 * @param string     $render_slug         Module render slug where available.
	 * @return bool
	 */
	function de_daf_filter_layout_rendering_mode( $use_standard_layout, $context = '', $post_id = 0, $render_slug = '' ) {
		unset( $context, $post_id, $render_slug );

		$divi_has_signal   = de_daf_plugin_has_layout_mode_signal( 'divi-ajax-filter' );
		$blocks_has_signal = de_daf_plugin_has_layout_mode_signal( 'blocks-ajax-filter' );

		if ( $divi_has_signal ) {
			return 'standard' === de_daf_get_layout_rendering_mode( 'divi-ajax-filter' );
		}

		if ( $blocks_has_signal ) {
			return 'standard' === de_daf_get_layout_rendering_mode( 'blocks-ajax-filter' );
		}

		$divi_options_map   = de_daf_get_plugin_options_map( 'divi-ajax-filter' );
		$blocks_options_map = de_daf_get_plugin_options_map( 'blocks-ajax-filter' );

		// Existing installs with saved settings but no explicit mode keep stricter behavior.
		if ( ! empty( $divi_options_map ) || ! empty( $blocks_options_map ) ) {
			return false;
		}

		// Fresh installs with no settings row use fast standard mode.
		return true;
	}
	add_filter( 'de_daf_use_standard_layout_rendering', 'de_daf_filter_layout_rendering_mode', 20, 4 );
	// Backward compatibility for older integrations/snippets using the legacy filter name.
	add_filter( 'de_daf_trust_layout_output', 'de_daf_filter_layout_rendering_mode', 20, 4 );
}

if ( ! function_exists( 'de_daf_use_standard_layout_rendering' ) ) {
	/**
	 * Public helper to read the active layout rendering mode decision.
	 *
	 * @param string     $context     Render context key.
	 * @param int|string $post_id     Current post ID where available.
	 * @param string     $render_slug Module render slug where available.
	 * @param bool       $default     Default fallback decision.
	 * @return bool
	 */
	function de_daf_use_standard_layout_rendering( $context = '', $post_id = 0, $render_slug = '', $default = false ) {
		$mode_decision = (bool) apply_filters( 'de_daf_use_standard_layout_rendering', (bool) $default, $context, $post_id, $render_slug );
		// Backward compatibility: legacy filter still gets the final say if in use.
		return (bool) apply_filters( 'de_daf_trust_layout_output', $mode_decision, $context, $post_id, $render_slug );
	}
}

if ( !function_exists( 'de_change_locale' ) ) {
    add_filter('determine_locale', 'de_change_locale', 9999, 1);
    function de_change_locale( $locale ) {
        if ( wp_doing_ajax() && isset($_REQUEST['action']) && $_REQUEST['action'] == 'divi_filter_ajax_handler' ) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $locale = get_locale();
        }

        return $locale;
    }
}

/*
DE Loop template shortcode
*/
if ( !function_exists( 'de_loop_template_shortcode' ) ) {
    function de_loop_template_shortcode( $atts ) {
        // ob start
        ob_start();
        
        // get the post ID
        $post_id = get_the_ID();
        // get the post link
        $post_link = get_permalink( $post_id );
        // get the post title
        $post_title = get_the_title( $post_id );
        
        ?>
        <article id="<?php echo esc_html($post_id); ?>" <?php post_class( 'et_pb_post clearfix'); ?>>
        <h2 class="entry-title">
            <a href="<?php echo esc_attr($post_link); ?>"><?php echo esc_html($post_title);?></a>
        </h2>
        </article>
        <?php

        // ob end
        $output = ob_get_clean();
        return $output;
    }
    add_shortcode( 'de_loop_template_shortcode', 'de_loop_template_shortcode' );
}

/*
disable redis 
*/
add_filter( 'split_the_query', '__return_false', 9999999 );


/*
divi_ajax_filter_acf_shortcode_ajax
*/
if (!function_exists('divi_ajax_filter_acf_shortcode_ajax')) {
    add_filter( 'acf/ajax/shortcode_capability', 'divi_ajax_filter_acf_shortcode_ajax' );
    function divi_ajax_filter_acf_shortcode_ajax( $string ){
        return false;
    }
}

// Declare sorting fields of default post
if ( ! function_exists('divi_filter_get_native_sort_fields') ) {
    function divi_filter_get_native_sort_fields() {
        return ['title', 'date', 'ID', 'menu_order', 'name', 'modified'];
    }
}

if ( !function_exists('register_divi_ajax_filter_categories') ) {
    function register_divi_ajax_filter_categories($categories) {
        $categories[] = array(
            'slug'  => 'ajax-filter',
            'title' => 'Ajax Filter'
        );

        return $categories;
    }
}

if ( version_compare( get_bloginfo( 'version' ), '5.8', '>=' ) ) {
    add_filter( 'block_categories_all', 'register_divi_ajax_filter_categories' );
} else {
    add_filter( 'block_categories', 'register_divi_ajax_filter_categories' );
}

if (!function_exists('register_dynamic_paged_vars')) {
    function register_dynamic_paged_vars($vars) {

        if ( function_exists( 'et_setup_theme' ) ) {
            $custom_post_types = et_get_registered_post_type_options(false, false); // Add your types
        } else {
            $args = [
                'public' => true,
                '_builtin' => false,
            ];
            $custom_post_types = get_post_types($args, 'objects');
        }
        foreach ($custom_post_types as $key=>$post_type) {
            $vars[] = $key . '_page';
        }
        return $vars;
    }
    add_filter('query_vars', 'register_dynamic_paged_vars');
}
