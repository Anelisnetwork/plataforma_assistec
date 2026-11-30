<?php
if ( ! defined( 'ABSPATH' ) ) exit;
/* 
Plugin Name: Divi Ajax Filter 
Plugin URL: https://diviengine.com
Description: Create Ajax Filters for WooCommerce & ACF. Divi Ajax Filter is built into our BodyCommerce and Machine plugins, providing additional options and features without the need for extra installations.
Version: 4.1.15
WC tested up to: 10.4.3
Author: Divi Engine
Author URI: https://diviengine.com
Update URI: https://diviengine.com
License:     GPL2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: divi-ajax-filter
@author      diviengine.com
@copyright   2020 diviengine.com

I pray that you bless the people who interact and who own this website - I pray the blessing to be one that goes beyond worldly treasures but understanding the deep love you have for them.

John 14:6
I am the way, and the truth, and the life. No one comes to the Father except through me.

DE_DF_P: d_e | m_a

*/

defined('DE_DF_VERSION') or define('DE_DF_VERSION', '4.1.15');
defined('DE_DF_PATH') or define('DE_DF_PATH',   plugin_dir_path(__FILE__));
defined('DE_DF_PLUGIN_URL') or define('DE_DF_PLUGIN_URL',   plugin_dir_url(__FILE__));
defined('DE_DF_APP_API_URL') or define('DE_DF_APP_API_URL',      'https://diviengine.com/index.php');
defined('DE_DF_PRODUCT_ID') or define('DE_DF_PRODUCT_ID',           'WP-DE-DF');
defined('DE_DF_PRODUCT_URL') or define('DE_DF_PRODUCT_URL', 'https://diviengine.com/product/divi-ajax-filter/');
defined('DE_DF_INSTANCE') or define('DE_DF_INSTANCE', str_replace(array ("https://" , "http://"), "", home_url()));
defined('DE_DF_AUTHOR') or define('DE_DF_AUTHOR', 'Divi Engine');
defined('DE_DF_URL') or define('DE_DF_URL', 'https://www.diviengine.com');
defined('DE_DF_P') or define('DE_DF_P', 'd_e');

/**
 * Early Redis discovery gatekeeper (runs before any cache code).
 * If Redis is not available, defines WP_REDIS_DISABLED so filter/loadmore never block on Redis.
 * Uses 0.2s timeout per server and caches "unavailable" for 24 hours to avoid repeated probes.
 * Safe for Hostinger and any host without Redis; also safe when Redis is present.
 */
if ( ! defined( 'WP_REDIS_DISABLED' ) ) {
	$daf_redis_unavailable_key = 'daf_redis_unavailable';
	$daf_redis_unavailable     = get_transient( $daf_redis_unavailable_key );
	if ( $daf_redis_unavailable ) {
		define( 'WP_REDIS_DISABLED', true );
	} elseif ( ! extension_loaded( 'redis' ) || ! class_exists( 'Redis' ) ) {
		set_transient( $daf_redis_unavailable_key, 1, DAY_IN_SECONDS );
		define( 'WP_REDIS_DISABLED', true );
	} else {
		$daf_redis_found   = false;
		$daf_redis_servers = array(
			'127.0.0.1:6379',
			'127.0.0.1:6380',
			'127.0.0.1:6381',
			'127.0.0.1:6382',
		);
		foreach ( $daf_redis_servers as $daf_server ) {
			$daf_parts = explode( ':', $daf_server );
			$daf_host  = isset( $daf_parts[0] ) ? $daf_parts[0] : '127.0.0.1';
			$daf_port  = isset( $daf_parts[1] ) ? (int) $daf_parts[1] : 6379;
			try {
				$daf_redis_test = new Redis();
				if ( @$daf_redis_test->connect( $daf_host, $daf_port, 0.2 ) ) {
					$daf_redis_found = true;
					break;
				}
			} catch ( Exception $e ) {
				continue;
			}
		}
		if ( ! $daf_redis_found ) {
			set_transient( $daf_redis_unavailable_key, 1, DAY_IN_SECONDS );
			define( 'WP_REDIS_DISABLED', true );
		}
	}
}

// load Divi Engine Init class
include(DE_DF_PATH . '/divi/init.php');
// load common Init file
include(DE_DF_PATH . '/common/init.php');


// Load the Pro filters and hooks
defined('BAF_PRO_PATH') or define('BAF_PRO_PATH', DE_DF_PATH);
defined('BAF_PRO_VERSION') or define('BAF_PRO_VERSION', DE_DF_VERSION);
defined('BAF_PRO_URL') or define('BAF_PRO_URL', DE_DF_PLUGIN_URL);

// Load the pro blocks hooks and filters
if ( file_exists( __DIR__ . '/blocks-pro/blocks-ajax-filter-pro.php' ) ) {
    include(DE_DF_PATH . '/blocks-pro/init.php');
} else {
    require_once DE_DF_PATH . '/blocks-pro/filter/index.php';
}

if ( file_exists( __DIR__ . '/.dev/.pro-dev-bootstrap.php' ) ) {
    include __DIR__ . '/.dev/.pro-dev-bootstrap.php';
}

/*
Declare compatibility with WooCommerce HPOS
*/
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
    }
} );

/*
If Ajax Filter is standalone, load the class
*/
if (DE_DF_P === 'd_e') {
    if (defined('DE_DB_WOO_VERSION')) {
    } else if (defined('DE_DMACH_VERSION')) {
    } else {
        if (class_exists('DE_DF')) {
            global $DE_DF;
            $DE_DF = new DE_DF();
        }
    }
}

if ( !function_exists('divi_ajax_filter_d5_require_contact_form') ) {
    /**
     * Force load Contact Form module assets for Divi 5.
     *
     * @param array $required_assets Array of required module assets.
     * @param mixed $all_content     All page content.
     *
     * @return array
     */
    function divi_ajax_filter_d5_require_contact_form($required_assets, $all_content) {
        $required_assets[] = 'divi/contact-form';
        return $required_assets;
    }
    add_filter('divi_frontend_assets_dynamic_assets_required_module_assets', 'divi_ajax_filter_d5_require_contact_form', 10, 2);
}

if ( !function_exists('divi_ajax_filter_d5_is_filter_module_present') ) {
    /**
     * Detect whether the Divi 5 Filter Posts module exists on the current page.
     *
     * @return bool
     */
    function divi_ajax_filter_d5_is_filter_module_present() {
        $module_name = 'de-ajax-filter/filter-posts';

        global $post;

        $current_post_id = 0;
        if (is_singular() && isset($post->ID)) {
            $current_post_id = (int) $post->ID;
        } elseif (class_exists('\ET\Builder\FrontEnd\Assets\DynamicAssetsUtils')) {
            $current_post_id = (int) \ET\Builder\FrontEnd\Assets\DynamicAssetsUtils::get_current_post_id();
        }

        if ($current_post_id <= 0) {
            return false;
        }

        $current_post = get_post($current_post_id);
        if (!$current_post) {
            return false;
        }

        $page_content = (string) $current_post->post_content;

        // Prefer Divi content retriever when available (handles full page layout content).
        if (class_exists('\Feature\ContentRetriever\ET_Builder_Content_Retriever')) {
            $content_retriever = \Feature\ContentRetriever\ET_Builder_Content_Retriever::init();
            $retrieved_content = $content_retriever ? $content_retriever->get_entire_page_content($current_post) : '';
            if (!empty($retrieved_content)) {
                $page_content = (string) $retrieved_content;
            }
        }

        return strpos($page_content, $module_name) !== false;
    }
}

if ( !function_exists('divi_ajax_filter_d5_add_contact_form_css_assets') ) {
    /**
     * Add Divi Contact Form CSS assets using Divi 5 dynamic assets.
     *
     * @param array      $global_asset_list       Current dynamic global assets list.
     * @param array      $assets_args             Dynamic assets args.
     * @param null|mixed $dynamic_assets_instance Dynamic assets instance.
     *
     * @return array
     */
    function divi_ajax_filter_d5_add_contact_form_css_assets($global_asset_list, $assets_args = [], $dynamic_assets_instance = null) {
        if (!function_exists('et_builder_d5_enabled') || !et_builder_d5_enabled()) {
            return $global_asset_list;
        }

        if (!divi_ajax_filter_d5_is_filter_module_present()) {
            return $global_asset_list;
        }

        if (!class_exists('\ET\Builder\FrontEnd\Assets\DynamicAssetsUtils')) {
            return $global_asset_list;
        }

        $assets_prefix = $assets_args['assets_prefix'] ?? \ET\Builder\FrontEnd\Assets\DynamicAssetsUtils::get_dynamic_assets_path(true);
        $suffix = $assets_args['cpt_suffix'] ?? '';
        $specialty_suffix = $assets_args['specialty_suffix'] ?? '';

        if (empty($assets_prefix)) {
            return $global_asset_list;
        }

        $global_asset_list['divi/contact-form'] = [
            'css' => [
                "{$assets_prefix}/css/contact_form{$suffix}.css",
                "{$assets_prefix}/css/forms{$suffix}.css",
                "{$assets_prefix}/css/forms{$specialty_suffix}{$suffix}.css",
                "{$assets_prefix}/css/fields{$suffix}.css",
                "{$assets_prefix}/css/buttons{$suffix}.css",
            ],
        ];

        return $global_asset_list;
    }
    add_filter('divi_frontend_assets_dynamic_assets_global_assets_list', 'divi_ajax_filter_d5_add_contact_form_css_assets', 10, 3);
}

if ( ! function_exists( 'divi_ajax_filter_d5_get_entire_page_content_for_asset_scan' ) ) {
	/**
	 * Page + Theme Builder content string used for Divi Dynamic Assets-style scans (matches filter-module detection).
	 *
	 * @return string
	 */
	function divi_ajax_filter_d5_get_entire_page_content_for_asset_scan() {
		global $post;

		$current_post_id = 0;
		if ( is_singular() && isset( $post->ID ) ) {
			$current_post_id = (int) $post->ID;
		} elseif ( class_exists( '\ET\Builder\FrontEnd\Assets\DynamicAssetsUtils' ) ) {
			$current_post_id = (int) \ET\Builder\FrontEnd\Assets\DynamicAssetsUtils::get_current_post_id();
		}

		if ( $current_post_id <= 0 ) {
			return '';
		}

		$current_post = get_post( $current_post_id );
		if ( ! $current_post ) {
			return '';
		}

		$page_content = (string) $current_post->post_content;

		if ( class_exists( '\Feature\ContentRetriever\ET_Builder_Content_Retriever' ) ) {
			$content_retriever = \Feature\ContentRetriever\ET_Builder_Content_Retriever::init();
			$retrieved_content = $content_retriever ? $content_retriever->get_entire_page_content( $current_post ) : '';
			if ( ! empty( $retrieved_content ) ) {
				$page_content = (string) $retrieved_content;
			}
		}

		return $page_content;
	}
}

if ( ! function_exists( 'divi_ajax_filter_d5_read_archive_loop_layout_attr_ids' ) ) {
	/**
	 * Read Divi Library layout post IDs from a de-ajax-filter/archive-loop block attrs array.
	 *
	 * @param array $attrs Parsed block attrs.
	 * @return int[] Layout post IDs.
	 */
	function divi_ajax_filter_d5_read_archive_loop_layout_attr_ids( $attrs ) {
		if ( ! is_array( $attrs ) ) {
			return [];
		}

		$ids   = [];
		$paths = array(
			array( 'loop', 'advanced', 'loopLayout', 'desktop', 'value' ),
			array( 'loop', 'advanced', 'contentSectionLayout', 'desktop', 'value' ),
		);

		foreach ( $paths as $path ) {
			$cur = $attrs;
			$ok  = true;
			foreach ( $path as $key ) {
				if ( ! is_array( $cur ) || ! array_key_exists( $key, $cur ) ) {
					$ok = false;
					break;
				}
				$cur = $cur[ $key ];
			}
			if ( ! $ok ) {
				continue;
			}
			if ( is_string( $cur ) || is_int( $cur ) ) {
				$v = trim( (string) $cur );
				if ( $v !== '' && 'none' !== $v && ctype_digit( $v ) ) {
					$ids[] = (int) $v;
				}
			}
		}

		return $ids;
	}
}

if ( ! function_exists( 'divi_ajax_filter_d5_parse_archive_loop_layout_ids' ) ) {
	/**
	 * Walk parsed blocks and collect Library layout IDs referenced by Archive Loop modules.
	 *
	 * @param string $content Full page content (post + TB layouts when available).
	 * @return int[]
	 */
	function divi_ajax_filter_d5_parse_archive_loop_layout_ids( $content ) {
		if ( $content === '' || ! function_exists( 'parse_blocks' ) ) {
			return [];
		}

		$ids = array();

		$walker = function ( $blocks ) use ( &$walker, &$ids ) {
			foreach ( $blocks as $block ) {
				if ( ! empty( $block['blockName'] ) && 'de-ajax-filter/archive-loop' === $block['blockName'] ) {
					$attrs = ( isset( $block['attrs'] ) && is_array( $block['attrs'] ) ) ? $block['attrs'] : array();
					foreach ( divi_ajax_filter_d5_read_archive_loop_layout_attr_ids( $attrs ) as $lid ) {
						$ids[] = $lid;
					}
				}
				if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
					$walker( $block['innerBlocks'] );
				}
			}
		};

		$walker( parse_blocks( $content ) );

		$ids = array_map( 'absint', $ids );
		$ids = array_filter( $ids );

		return array_values( array_unique( $ids ) );
	}
}

if ( ! function_exists( 'divi_ajax_filter_d5_merge_archive_loop_layout_global_colors' ) ) {
	/**
	 * Ensure Divi 5 Dynamic Assets include global color CSS variables used inside Library layouts
	 * referenced only by Archive Loop (those layouts are not part of get_entire_page_content).
	 *
	 * @param array $global_asset_list Early global asset list from Divi.
	 * @param array $assets_args       Args from Divi.
	 * @param mixed $list_builder      DynamicAssetsListBuilder instance (unused).
	 * @return array
	 */
	function divi_ajax_filter_d5_merge_archive_loop_layout_global_colors( $global_asset_list, $assets_args = array(), $list_builder = null ) {
		if ( ! function_exists( 'et_builder_d5_enabled' ) || ! et_builder_d5_enabled() ) {
			return $global_asset_list;
		}

		if ( ! class_exists( '\ET\Builder\FrontEnd\Module\Style' ) || ! class_exists( '\ET\Builder\FrontEnd\Assets\DetectFeature' ) ) {
			return $global_asset_list;
		}

		$page_content = divi_ajax_filter_d5_get_entire_page_content_for_asset_scan();
		if ( $page_content === '' || strpos( $page_content, 'de-ajax-filter/archive-loop' ) === false ) {
			return $global_asset_list;
		}

		$layout_ids = divi_ajax_filter_d5_parse_archive_loop_layout_ids( $page_content );
		if ( empty( $layout_ids ) ) {
			return $global_asset_list;
		}

		$extra_color_ids = array();

		foreach ( $layout_ids as $layout_id ) {
			$layout_post = get_post( $layout_id );
			if ( ! $layout_post instanceof WP_Post || $layout_post->post_content === '' ) {
				continue;
			}

			$lc                = $layout_post->post_content;
			$extra_color_ids   = array_merge(
				$extra_color_ids,
				\ET\Builder\FrontEnd\Assets\DetectFeature::get_global_color_ids( $lc ),
				\ET\Builder\FrontEnd\Assets\DetectFeature::get_preset_global_color_ids( $lc )
			);
		}

		$extra_color_ids = array_values( array_unique( array_filter( $extra_color_ids ) ) );
		if ( empty( $extra_color_ids ) ) {
			return $global_asset_list;
		}

		$extra_css = \ET\Builder\FrontEnd\Module\Style::get_global_colors_style( $extra_color_ids );
		if ( $extra_css === '' ) {
			return $global_asset_list;
		}

		if ( isset( $global_asset_list['et_early_global_colors']['css'] ) && is_string( $global_asset_list['et_early_global_colors']['css'] ) ) {
			$global_asset_list['et_early_global_colors']['css'] .= $extra_css;
		} else {
			$global_asset_list['et_early_global_colors'] = array(
				'css' => $extra_css,
			);
		}

		return $global_asset_list;
	}
	add_filter( 'divi_frontend_assets_dynamic_assets_global_assets_list', 'divi_ajax_filter_d5_merge_archive_loop_layout_global_colors', 15, 3 );
}