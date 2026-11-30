<?php
if( !defined( 'ABSPATH' ) ) exit; // exit if accessed directly

class DEDMACH_INIT{

    protected static $required_item = array();
    public static $product_layout_id = '0';
    public static $page_layout 	= false;
    public static $product_builder_used = 'divi_library';
    public $layout_type = false;
    public static $plugin_settings = false;
    public static $notices = '';

    public static $divi_layouts = array();

    public static $acf_fields = array();
    protected static $acf_missing_post_ids = array();
    protected static $acf_parent_posts_cache = array();

    protected static function get_cached_parent_post( $post_id ) {
        $post_id = absint( $post_id );
        if ( ! $post_id ) {
            return null;
        }

        if ( isset( self::$acf_parent_posts_cache[ $post_id ] ) ) {
            return self::$acf_parent_posts_cache[ $post_id ];
        }

        $global_missing = wp_cache_get( $post_id, 'de_dm_missing_parent_posts' );
        if ( false !== $global_missing ) {
            self::$acf_missing_post_ids[ $post_id ] = true;
            return null;
        }

        if ( isset( self::$acf_missing_post_ids[ $post_id ] ) ) {
            return null;
        }

        $post_obj = get_post( $post_id );
        if ( $post_obj ) {
            self::$acf_parent_posts_cache[ $post_id ] = $post_obj;
            return $post_obj;
        }

        self::$acf_missing_post_ids[ $post_id ] = true;
        wp_cache_set( $post_id, 1, 'de_dm_missing_parent_posts' );
        return null;
    }

    public function __construct(){

        // enqueue scripts
        add_action( 'wp_enqueue_scripts', array( $this, 'load_scripts' ), 99 );
        add_action( 'admin_enqueue_scripts', array( $this, 'admin_load_scripts' ) );

    }

    // load front end scripts
    public function load_scripts(){
        wp_enqueue_script( 'dmach-carousel-js',  DE_DMACH_PATH_URL . '/js/carousel.min.js', array(), DE_DMACH_VERSION, true );
        wp_enqueue_style( 'dmach-carousel-css', DE_DMACH_PATH_URL . '/css/carousel.min.css', array(), DE_DMACH_VERSION );
        wp_enqueue_script( 'divi-machine-general-js', DE_DMACH_PATH_URL . '/js/frontend-general.min.js', array( 'jquery' ), DE_DMACH_VERSION, true );
        $ajax_nonce = wp_create_nonce('filter_object');
        wp_add_inline_script( 'divi-machine-general-js', 'var filter_ajax_object = ' . json_encode( array(
                'ajax_url' => admin_url( 'admin-ajax.php' ),
                'ajax_pagination' => true,
                'security'			=> $ajax_nonce
            ) ) );
    }

    // load back end scripts
    public function admin_load_scripts(){
        // wp_enqueue_script( 'woo-pro-divi-admin-js', DE_DMACH_PATH_URL . '/includes/assets/admin/main.admin.js', array( 'jquery' ), null, true );
        // wp_register_style( 'divi-machine-admin-css', DE_DMACH_PATH_URL . '/styles/admin-style.css', false, DE_DMACH_VERSION );
        // wp_enqueue_style( 'divi-machine-admin-css' );

    }

    // render ET font icons content css property
    public static function et_icon_css_content( $font_icon ){
        $icon = preg_replace( '/(&amp;#x)|;/', '', et_pb_process_font_icon( $font_icon ) );
        $icon = preg_replace( '/(&amp#x)|;/', '', $icon );
        $icon = preg_replace( '/(&#x)|;/', '', $icon );

        return '\\' . $icon;
    }

    public static function get_acf_field_group( ) {

        $result = array();

        if ( function_exists( 'acf_get_field_groups' ) ) {
            $field_groups = acf_get_field_groups();

            if ( !empty( $field_groups ) ) {
                foreach ( $field_groups as $group ) {
                $result[$group['key']] = $group['title'];
            }
            }
        }

        return $result;
    }

    public static function search_acf_group_default() {
        $result = array();

        if ( function_exists( 'acf_get_field_groups' ) ) {
            $field_groups = acf_get_field_groups();

            if ( !empty( $field_groups ) ) {
                foreach ( $field_groups as $group ) {
                $result[$group['key']] = "on";
            }
            }
        }

        return $result;	
    }

    public static function get_acf_fields(  ){

        static $request_cache = null;
        if ( $request_cache !== null ) {
            return $request_cache;
        }

        /**
         * Temporary debug: set in wp-config.php to confirm this method is the bottleneck.
         * define( 'DE_DMACH_BYPASS_GET_ACF_FIELDS', true );
         */
        if ( defined( 'DE_DMACH_BYPASS_GET_ACF_FIELDS' ) && DE_DMACH_BYPASS_GET_ACF_FIELDS ) {
            $request_cache = array(
                'none'               => esc_html__( 'Please select an ACF field', 'divi-machine' ),
                'custom_acf_name_de' => esc_html__( 'Custom ID (you specify)', 'divi-machine' ),
            );
            return $request_cache;
        }

        $theme_version = de_get_theme_version();

        if (version_compare($theme_version, '5', '>=')) {

            $out = [];

            if ( function_exists('acf_get_field_groups') ) {
                // base options
                $groups = [
                    "none"             => esc_html__('Please select an ACF field', 'divi-machine'),
                    "custom_acf_name_de" => esc_html__('Custom ID (you specify)', 'divi-machine'),
                ];

                // build grouped list first
                $fields_all = get_posts([
                    'posts_per_page' => -1,
                    'post_type'      => 'acf-field',
                    'orderby'        => 'name',
                    'order'          => 'ASC',
                    'post_status'    => 'publish',
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                ]);

                if ( $fields_all ) {
                    foreach ( $fields_all as $field ) {
                        if ( $field->post_parent ) {
                            $parent = self::get_cached_parent_post( $field->post_parent );
                            if ( $parent ) {
                                $group   = $parent->post_title;
                                $grand   = wp_get_post_parent_id($parent);
                                if ( $grand ) {
                                    $gpost = self::get_cached_parent_post( $grand );
                                    if ( $gpost ) $group = $gpost->post_title;
                                }
                                // collect under group
                                $groups[$group][$field->post_name] =
                                    ($parent->post_parent ? $parent->post_title.' - ' : '') . $field->post_title;
                            }
                        }
                    }
                }

                // sort each group’s items
                foreach ($groups as $k => $v) {
                    if (is_array($v)) { asort($groups[$k]); }
                }

                // FLATTEN to value => label for Divi select
                $out['none']               = $groups['none'];
                $out['custom_acf_name_de'] = $groups['custom_acf_name_de'];

                foreach ($groups as $groupLabel => $items) {
                    if (!is_array($items)) continue;
                    foreach ($items as $value => $label) {
                        // keep group name in label so users can find things
                        $out[$value] = sprintf('%s - %s', $groupLabel, $label);
                    }
                }
            }

            $request_cache = $out;
            return $request_cache;

        } else {

            if ( function_exists( 'acf_get_field_groups' ) && empty( self::$acf_fields ) ) {

                self::$acf_fields = array(
                    "none" => esc_html__('Please select an ACF field', 'divi-machine'),
                    "custom_acf_name_de" => esc_html__('Custom ID (you specify)', 'divi-machine')
                );

                $fields_all = get_posts(array(
                    'posts_per_page'   => -1,
                    'post_type'        => 'acf-field',
                    'orderby'          => 'name',
                    'order'            => 'ASC',
                    'post_status'       => 'publish',
                    'update_post_meta_cache' => false,
                    'update_post_term_cache' => false,
                ));

                if ( !empty( $fields_all ) ) {
                    foreach ( $fields_all as $field ) {

                        $post_parent = $field->post_parent;
                        if ( $post_parent ) {
                            $post_parent_obj = self::get_cached_parent_post( $post_parent );
                            if ( $post_parent_obj ) {
                                $post_parent_name = $post_parent_obj->post_title;
                                $grandparent = wp_get_post_parent_id($post_parent);
                                if ( $grandparent ) {
                                    $grandparent_obj = self::get_cached_parent_post( $grandparent );
                                    if ( ! empty( $grandparent_obj ) ) {
                                        $grandparent_name = $grandparent_obj->post_title;
                                        self::$acf_fields[ $grandparent_name ][ $field->post_name ] = $post_parent_name . ' - ' . $field->post_title;
                                    }
                                } else {
                                    self::$acf_fields[ $post_parent_name ][ $field->post_name ] = $field->post_title;
                                }
                            }
                        }
                    }
                }

                foreach( self::$acf_fields as $key => $value ){
                    if ( is_array( $value ) ) {
                        asort( self::$acf_fields[$key] );	
                    }			
                }
            }

            $request_cache = self::$acf_fields;
            return $request_cache;

        }
    }

    public static function get_divi_layouts(  ){

        if ( empty( self::$divi_layouts ) ) {
            $layout_query = array(
                'post_type'=>'et_pb_layout'
                , 'posts_per_page'=>-1
                , 'meta_query' => array(
                        array(
                                'key' => '_et_pb_predefined_layout',
                                'compare' => 'NOT EXISTS',
                        ),
                )
            );

            self::$divi_layouts['none'] = 'No Layout (please choose one)';
            if ($layouts = get_posts($layout_query)) {
                foreach ($layouts as $layout) {
                    self::$divi_layouts[$layout->ID] = $layout->post_title;
                }
            }
        }
        return self::$divi_layouts;		
    }

    public static function get_vb_post_type(  ){

        $get_dmach_args = array(
      'post_type' => 'dmach_post',
      'post_status' => 'publish',
      'posts_per_page' => '1',
        'orderby' => 'ID',
        'order' => 'ASC',
  );

  query_posts( $get_dmach_args );

  $first = true;

  if ( have_posts() ) {
    while ( have_posts() ) {
      the_post();
      // setup_postdata( $post );

    if ( $first )  {

            global $post;
            $post_slug = $post->post_name;
$first = false;
        } else {
}
    }
} else {
$post_slug = 'post';
}

        if ( isset( $post_slug ) ) {
            $post_slug = str_replace('-', '_', $post_slug);
        }
return $post_slug;
    }

    public static function get_divi_post_types(  ){

        // if (!is_admin()) {
        // 	return;
        // }

        $options_posttype = array();

        $args_posttype = array(
            'public'   => true,
        );

        $output = 'names'; // names or objects, note names is the default
        $operator = 'and'; // 'and' or 'or'

        $post_types = get_post_types( $args_posttype, $output, $operator );

        foreach ( $post_types  as $post_type ) {
            if ($post_type == "attachment") {} else {
            $options_posttype[$post_type] = $post_type;
            }
        }

        return $options_posttype;
    }

}

new DEDMACH_INIT();