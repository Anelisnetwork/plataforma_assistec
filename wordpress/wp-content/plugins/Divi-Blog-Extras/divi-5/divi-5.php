<?php
// Require php files.
require_once ELICUS_BLOG_PATH . 'divi-5/vendor/autoload.php';
require_once ELICUS_BLOG_PATH . 'divi-5/server/Modules/Modules.php';

add_filter( 'separate_core_block_assets', '__return_true' );

/**
 * Enqueue Divi 5 Visual Builder Assets
 *
 * @since 1.0.0
 */
if ( ! function_exists( 'divi_blog_extras_map_conversion_functions' ) ) {
    function el_blog_extras_divi5_enqueue_visual_builder_assets() {
        if ( et_core_is_fb_enabled() && et_builder_d5_enabled() ) {
            \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
                [
                    'name'   => 'divi-blog-extras-divi5-visual-builder',
                    'version' => '3.0.0',
                    'script' => [
                        'src' => ELICUS_BLOG_URL . 'divi-5/visual-builder/build/build.js',
                        'deps'               => [
                            'divi-module-library',
                            'divi-vendor-wp-hooks',
                            'divi-vendor-react',
                            'jquery-core',
                            'divi-rest',
                            'wp-hooks',
                        ],
                        'enqueue_top_window' => false,
                        'enqueue_app_window' => true,
                        'data_app_window' => [
                            'restUrl' => esc_url_raw( rest_url() ),
                        ]
                    ]
                ]
            );
            \ET\Builder\VisualBuilder\Assets\PackageBuildManager::register_package_build(
                [
                    'name'   => 'el-blog-widget-frontend-style',
                    'version' => '3.0.0',
                    'style' => [
                        'src' => ELICUS_BLOG_URL . 'includes/widgets/styles/blog-widget-frontend.min.css',
                        'deps'               => [],
                        'enqueue_top_window' => false,
                        'enqueue_app_window' => true
                    ]
                ]
            );
        }
    }
    add_action( 'divi_visual_builder_assets_before_enqueue_scripts', 'el_blog_extras_divi5_enqueue_visual_builder_assets' );
}

if ( ! function_exists( 'divi_blog_extras_map_conversion_functions' ) ) {
    function divi_blog_extras_map_conversion_functions( $valueExpansionFunctionMapping ) {
        $valueExpansionFunctionMapping['blogExtrasConvertBackgroundStops'] = 'el_blog_extras_convert_background_stops';
        $valueExpansionFunctionMapping['blogExtrasConvertCategories']      = 'el_blog_extras_convert_categories';
        return $valueExpansionFunctionMapping;
    }
    add_filter( 'divi.moduleLibrary.conversion.valueExpansionFunctionMap', 'divi_blog_extras_map_conversion_functions' );
}

if ( ! function_exists( 'el_blog_extras_convert_categories' ) ) {
    function el_blog_extras_convert_categories( $value ) {
        if ( ! is_string( $value ) && empty( $value ) ) {
            return $value;
        }

        return explode( ',', $value );
    }
}

if ( ! function_exists( 'el_blog_extras_convert_background_stops' ) ) {
    function el_blog_extras_convert_background_stops( $value ) {
        if ( ! is_string( $value ) ) {
            return $value;
        }
        if ( empty( $value ) ) {
            return array(
                array( 'position' => '0', 'color' => '' ),
                array( 'position' => '100', 'color' => '' )
            );
        }

        $new_value = array();

        // Explode stops.
        $stops = explode( '|', $value );
        foreach ( $stops as $stop ) {
            // Get values.
            $stop_values = explode( ' ', $stop );
            if ( ! empty( $stop_values[0] ) && ! empty( $stop_values[1] ) ){
                $new_value[] = array(
                    'color'    => $stop_values[0],
                    'position' => intval( $stop_values[1] )
                );
            }
        }

        return $new_value;
    }
}

if ( ! function_exists( 'el_blog_extras_module_conversion_outline' ) ) {
    function el_blog_extras_module_conversion_outline($conversion_outline, $module_name) {
        if ( 'et-pb/blog-extras' !== $module_name ) {
            return $conversion_outline;
        }

        // Ensure module section exists
        if ( ! isset( $conversion_outline['module'] ) ) {
            $conversion_outline['module'] = [];
        }

        $plugin_options = get_option( ELICUS_BLOG_OPTION );
        $custom_posts   = array();
        if ( isset( $plugin_options['enable-blog-custom-posts'] ) && 'on' === $plugin_options['enable-blog-custom-posts'] ) {
            if ( isset( $plugin_options['blog-custom-posts'] ) && ! empty( $plugin_options['blog-custom-posts'] ) ) {
                $custom_posts = array_merge( array( 'post' ), explode( ',', $plugin_options['blog-custom-posts'] ) );
                $custom_posts = array_map( 'sanitize_text_field', $custom_posts );
                $conversion_outline['module']['post_type']  = 'posts.advanced.postType.*';
            }
        }

        $taxonomies_function_map = array();
        if ( isset( $plugin_options['enable-blog-custom-taxonomies'] ) && 'on' === $plugin_options['enable-blog-custom-taxonomies'] ) {
            $post_types           = isset( $custom_posts ) && ! empty( $custom_posts ) ? $custom_posts : array( 'post' );
            $post_type_taxonomies = get_object_taxonomies( $post_types, 'objects' );
            if ( ! empty( $post_type_taxonomies ) ) {
                $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES, false );
                foreach ( $post_type_taxonomies as $taxonomy_key => $post_type_taxonomy ) {
                    if ( ! in_array( $taxonomy_key, $filtered_taxonomies, true ) ) {
                        if ( 'category' === $taxonomy_key ) {
                            continue;
                        }
                        $taxonomy_index = 'include_' . str_replace( '-', '_', $taxonomy_key );
                        $taxonomy_attr  = strtolower($taxonomy_key);
                        $taxonomy_attr  = preg_replace_callback('/[-_]+(.)/', function ($matches) {
                            return strtoupper($matches[1]);
                        }, $taxonomy_attr);
                        $taxonomy_attr  = 'includeTax' . ucfirst($taxonomy_attr);
                        $conversion_outline['module'][$taxonomy_index] = "posts.advanced.$taxonomy_attr.*";
                        $taxonomies_function_map[$taxonomy_index] = 'blogExtrasConvertCategories';
                    }
                }
            }
        }

        // Use `array_merge` to preserve existing functions instead of overriding them.
        // This ensures existing conversion functions are preserved while adding our custom icon converter.
        $conversion_outline['valueExpansionFunctionMap'] = array_merge(
            $conversion_outline['valueExpansionFunctionMap'] ?? [],
            $taxonomies_function_map
        );

        // Return the modified conversion outline.
        return $conversion_outline;

    }
    add_filter('divi.moduleLibrary.conversion.moduleConversionOutline', 'el_blog_extras_module_conversion_outline', 10, 2);
}

if ( ! function_exists( 'divi_blog_extras_rest_api_registration' ) ) {
    function divi_blog_extras_rest_api_registration() {
        register_rest_route( 'elicus/v1', '/types', [
            'methods'  => WP_REST_Server::READABLE,
            'callback' => 'divi_blog_extras_fetch_post_types',
            'permission_callback' => '__return_true',
        ] );

        register_rest_route( 'elicus/v1', '/taxonomies', [
            'methods'  => WP_REST_Server::READABLE,
            'callback' => 'divi_blog_extras_fetch_taxonomies',
            'permission_callback' => '__return_true',
        ] );
    }
    add_action( 'rest_api_init', 'divi_blog_extras_rest_api_registration' );
}

if ( ! function_exists( 'divi_blog_extras_fetch_post_types' ) ) {
    function divi_blog_extras_fetch_post_types () {
        $custom_posts = get_post_types(
            array(
                'public'   => true,
                '_builtin' => false,
            ),
            'objects'
        );

        $posts = array(
            'post' => array(
                'label' => esc_html__( 'Post', 'divi-blog-extras' )
            )
        );

        foreach( $custom_posts as $slug => $post_type_obj ) {
            $posts[$slug] = array(
                'label' => $post_type_obj->label
            );
        }

        return $posts;
    }
}

if ( ! function_exists( 'divi_blog_extras_fetch_taxonomies' ) ) {
    function divi_blog_extras_fetch_taxonomies( $args = array() ) {
        $defaults = array(
            'public'        => true,
            'object_type'   => array()
        );

        $args               = wp_parse_args( $args, $defaults );
        $args['_builtin']   = false;

        $taxonomies             = array(
            'category' => array(
                'label' => esc_html__( 'Category', 'divi-blog-extras' )
            ),
            'post_tag' => array(
                'label' => esc_html__( 'Tag', 'divi-blog-extras' )
            )
        );

        $custom_taxonomies = get_taxonomies(
            $args,
            'objects'
        );

        $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );
        foreach( $custom_taxonomies as $slug => $taxonomy_obj ) {
            if ( ! in_array( $slug, $filtered_taxonomies, true ) ) {
                $taxonomies[$slug] = array(
                    'label' => $taxonomy_obj->label
                );
            }
        }

        return $taxonomies;
    }
}

if ( ! function_exists( 'el_blog_taxonomies_default_values' ) ) {
    function el_blog_taxonomies_default_values() {
        $custom_taxonomies = get_taxonomies(
            array(
                'public'   => true,
                '_builtin' => false,
            )
        );

        $taxonomies = array(
            'include_category' => '',
            'include_post_tag' => '',
        );

        $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );
        foreach( $custom_taxonomies as $slug ) {
            if ( ! in_array( $slug, $filtered_taxonomies, true ) ) {
                $final_slug = 'include_' . str_replace( '-', '_', $slug );
                $taxonomies[$final_slug] = '';
            }
        }

        return $taxonomies;
    }
}