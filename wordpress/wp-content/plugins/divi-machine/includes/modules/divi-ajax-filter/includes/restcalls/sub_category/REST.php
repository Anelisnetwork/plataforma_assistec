<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

// Load shared REST utilities.
require_once DE_DF_PATH . 'includes/restcalls/shared/rest-utilities.php';

/**
 * Remove third-party filters that might interfere with DAF sub-category count queries.
 * Returns saved filters array so they can be restored later.
 * 
 * This prevents plugins like SearchWP from hijacking WP_Query results.
 *
 * @return array Saved filters to be restored after query
 */
if ( ! function_exists( 'daf_remove_interfering_filters_for_subcategory' ) ) {
    function daf_remove_interfering_filters_for_subcategory() {
        global $wp_filter;
        $saved_filters = array();
        
        $filters_to_remove = array(
            'pre_get_posts',
            'posts_pre_query',
            'posts_search', 
            'posts_search_orderby',
            'posts_join',
            'posts_join_paged',
            'posts_where',
            'posts_where_paged',
            'posts_groupby',
            'posts_orderby',
            'posts_distinct',
            'post_limits',
            'posts_fields',
            'posts_clauses',
            'posts_request',
            'posts_results',
            'the_posts',
            'found_posts',
            'found_posts_query',
        );
        
        foreach ( $filters_to_remove as $filter_name ) {
            if ( isset( $wp_filter[ $filter_name ] ) ) {
                $saved_filters[ $filter_name ] = clone $wp_filter[ $filter_name ];
                remove_all_filters( $filter_name );
            }
        }
        
        return $saved_filters;
    }
}

/**
 * Restore previously saved filters after DAF sub-category query.
 *
 * @param array $saved_filters Filters to restore
 */
if ( ! function_exists( 'daf_restore_filters_after_subcategory' ) ) {
    function daf_restore_filters_after_subcategory( $saved_filters ) {
        global $wp_filter;
        
        foreach ( $saved_filters as $filter_name => $filter_hooks ) {
            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Intentionally restoring previously saved filters
            $wp_filter[ $filter_name ] = $filter_hooks;
        }
    }
}

if ( ! function_exists( 'divi_sub_category_rest_callback' ) ) {

add_action( 'rest_api_init', function () {
    register_rest_route( daf_get_rest_namespace() . '/v1', '/sub_category', array(
        'methods' => 'POST',
        'callback' => 'divi_sub_category_rest_callback',
        'permission_callback' => 'daf_rest_public_permission',
    ) );
} );

function divi_sub_category_rest_callback( WP_REST_Request $request ) {

    if ( function_exists( 'daf_rest_bootstrap_wwp_wholesale_context' ) ) {
        daf_rest_bootstrap_wwp_wholesale_context( $request );
    }

    if ( ( null !== $request->get_param( 'query' ) ) && ! empty( $request->get_param( 'query' ) ) ) {
        $query = ( null !== $request->get_param( 'query' ) ) ? sanitize_text_field( wp_unslash( $request->get_param( 'query' ) ) ) : '';
    
        $cache_key = 'daf_cache_key_filter_get_sub_category_' . md5( $query );
    
        $daf_cache_setting = get_option( 'daf_cache_settings', false );
        $daf_cache = isset( $daf_cache_setting['daf_cache'] ) ? $daf_cache_setting['daf_cache'] : 'true';
        
        if($daf_cache === 'on' || $daf_cache === 'true'){
            $cached_result = daf_get_cache( $cache_key );
            if ( $cached_result !== false ) {
                return rest_ensure_response( $cached_result );
            }
        }
    }
    
    $top_cat = ( null !== $request->get_param( 'top_category' ) ) ? sanitize_text_field( $request->get_param( 'top_category' ) ) : '0';
    $cat_key = ( null !== $request->get_param( 'tax_key' ) ) ? sanitize_text_field( $request->get_param( 'tax_key' ) ) : '';
    $field_type = ( null !== $request->get_param( 'field_type' ) ) ? sanitize_text_field( $request->get_param( 'field_type' ) ) : '';
    $child_mode = ( null !== $request->get_param( 'child_mode' ) ) ? sanitize_text_field( $request->get_param( 'child_mode' ) ) : '';
    $post_type = ( null !== $request->get_param( 'post_type' ) ) ? sanitize_text_field( $request->get_param( 'post_type' ) ) : '';
    $cat_tag_hide_empty_dis = ( null !== $request->get_param( 'hide_empty' ) ) ? sanitize_text_field( $request->get_param( 'hide_empty' ) ) : '';
    $select_placeholder = ( null !== $request->get_param( 'select_placeholder' ) ) ? sanitize_text_field( $request->get_param( 'select_placeholder' ) ) : '';
    $cat_sub_prefix = ( null !== $request->get_param( 'sub_prefix' ) ) ? sanitize_text_field( $request->get_param( 'sub_prefix' ) ) : '';
    $only_show_avail = ( null !== $request->get_param( 'show_available' ) ) ? sanitize_text_field( $request->get_param( 'show_available' ) ) : 'off';
    $radio_all_hide = ( null !== $request->get_param( 'radio_all_hide' ) ) ? sanitize_text_field( $request->get_param( 'radio_all_hide' ) ) : 'off';
    $radio_select = ( null !== $request->get_param( 'radio_select' ) ) ? sanitize_text_field( $request->get_param( 'radio_select' ) ) : '';
    $radio_style = ( null !== $request->get_param( 'radio_style' ) ) ? sanitize_text_field( $request->get_param( 'radio_style' ) ) : '';
    $radio_all_text = ( null !== $request->get_param( 'radio_all_text' ) ) ? sanitize_text_field( $request->get_param( 'radio_all_text' ) ) : '';

    $domain_name = '';

    if (defined('DE_DB_WOO_VERSION')) {
        $domain_name = 'divi-bodyshop-woocommerce';
    } else if (defined('DE_DMACH_VERSION')) {
        $domain_name = 'divi-machine';
    } else {
        $domain_name = 'divi-filter';
    }

    if ($cat_tag_hide_empty_dis == "false") {
        $cat_args = array(
            'hide_empty' => false,
        );
    } else {
        $cat_args = array(
            'hide_empty' => true,
        );
    }

    if ( $cat_key == '' ){
        if ($post_type == 'post') {
            $cat_key = 'category';
        } else if ($post_type == 'product' || $post_type == 'product_variation') {
            $cat_key = 'product_cat';
        } else {
            $cpt_taxonomies = get_object_taxonomies($post_type);
    
            if (!empty($cpt_taxonomies) && in_array('category', $cpt_taxonomies)) {
                $cat_key = 'category';
            } else {
                $ending = "_category";
                $cat_key = $post_type . $ending;
            }
        }
    }       

    $cat_args['taxonomy'] = $cat_key;

    $parent_term = get_term_by('slug', $top_cat, $cat_key);
    if ($parent_term) {
        $term_id = $parent_term->term_id;
        $cat_args['parent'] = $term_id;
    }

    if ($child_mode == 'on') {
        $get_categories = get_terms($cat_args);
    } else {
        getTaxonomiesList($cat_args, $get_categories);
    }

    $num = wp_rand(100000, 999999);

    $first_parent_id = ( !empty( $get_categories) && is_array( $get_categories) )?$get_categories[0]->parent:0;
    $cat_depth = array( $first_parent_id => 0 );

    ob_start();

    if (!empty($get_categories)) {

        if ($field_type == 'select') {
?>
    <select id="<?php echo esc_attr($cat_key) . '_' . esc_attr($num); ?>" class="divi-acf et_pb_contact_select" data-filtertype="customcategory" data-field_type="select" name="<?php echo esc_attr($cat_key) . '_' . esc_attr($num); ?>" data-name="<?php echo esc_attr($cat_key); ?>">
      <option value="<?php echo esc_attr($top_cat); ?>"><?php echo esc_html($select_placeholder) ?></option>
<?php
            foreach ($get_categories as $cat):
                $parent_cat_id = $cat->parent;

                $children = get_categories(array(
                    'child_of' => $cat->term_id,
                    'taxonomy' => $cat_key,
                    'hide_empty' => false,
                    'fields' => 'ids',
                ));

                $data_type = '';

                if (!empty($children)) {
                    $data_type = 'has-child';
                }

                $prefix = '';
                if (isset($cat_depth[$parent_cat_id])) {
                    $prefix = str_repeat($cat_sub_prefix, $cat_depth[$parent_cat_id]);
                    $cat_depth[$cat->term_id] = $cat_depth[$parent_cat_id] + 1;
                }
?>
          <option id="<?php echo esc_attr($cat->term_id) . '_' . esc_attr($num); ?>" <?php echo ($data_type != '')?'data-type="' . esc_attr($data_type) . '"':''; ?> value="<?php echo esc_attr($cat->slug); ?>"><?php echo esc_attr($prefix) . esc_attr($cat->name); ?></option>
<?php
            endforeach;
?>
    </select>
<?php
        } else {
            if ($radio_select == "checkbox") {
                $checkboxtype = "divi-checkboxmulti";
            } else {
                $checkboxtype = "divi-checkboxsingle";
            }
            $filter_count = ( null !== $request->get_param('filter_count') ) ? sanitize_text_field( $request->get_param('filter_count') ) : '';
            $query = '';
            if ($filter_count == 'on') {
                $query = ( null !== $request->get_param('query') ) ? sanitize_text_field( $request->get_param('query') ) : '';
                $args = json_decode(stripslashes($query) , true);
                $tax_key = 0;
                if (isset($args['taxonomy']) && $args['taxonomy'] == $cat_key) {
                    unset($args['taxonomy']);
                    unset($args['term']);
                }

                if ($post_type == 'post') {
                    $filter_key = 'cat';
                } else if ($post_type != 'post') {
                    $filter_key = 'tax_query';
                }

                if (isset($args[$filter_key]) && is_array($args[$filter_key])) {
                    $last_key = '';
                    foreach ($args['tax_query'] as $key => $tax_query) {
                        $last_key = $key;
                        if (isset($tax_query['taxonomy']) && $tax_query['taxonomy'] == $cat_key) {
                            $tax_key = $key;
                            $original_val = $tax_query;
                            break;
                        }
                    }
                    if ($last_key != 'relation' && $tax_key == 0) {
                        $tax_key = $last_key + 1;
                    }
                } else {
                    $args['tax_query'] = array(
                        'relation' => 'AND'
                    );
                }

                $args['tax_query'][$tax_key] = array(
                    'taxonomy' => $cat_key,
                    'field' => 'slug',
                    'terms' => $top_cat
                );

                // Remove third-party filters to prevent SearchWP interference
                $saved_filters_subcat = daf_remove_interfering_filters_for_subcategory();
                $option_query = new WP_Query($args);
                $all_count = $option_query->found_posts;
                daf_restore_filters_after_subcategory( $saved_filters_subcat );

            }

            if (count($get_categories) > 0 && ($radio_select != 'checkbox') && ($radio_all_hide != 'on') && $only_show_avail == "off") {
?>
            <span class="et_pb_contact_field_radio">
              <input type="<?php echo esc_attr($radio_select) ?>" id="<?php echo esc_attr($cat_key); ?>_all_<?php echo esc_attr($num); ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr($checkboxtype) ?>" value="<?php echo esc_attr($top_cat); ?>" name="<?php echo esc_attr($cat_key) . '_' . esc_attr($num); ?>" data-name="<?php echo esc_attr($cat_key); ?>" data-required_mark="required" data-field_type="radio" data-original_id="radio">
              <?php if ($radio_style == "tick_box") {
                    echo '<span class="checkmark"></span>';
                } ?>
              <label class="radio-label" data-value="<?php echo esc_attr($top_cat); ?>" for="<?php echo esc_attr($cat_key); ?>_all_<?php echo esc_attr($num); ?>" title="All"><i></i><?php echo esc_html($radio_all_text); ?></label>
<?php
                if ($filter_count == 'on') {
                    echo '<span class="radio-count">' . esc_html($all_count) . '</span>';
                }
?>
            </span>
<?php
            }
            $cat_inx = 0;
            foreach ($get_categories as $cat):
                $parent_cat_id = $cat->parent;
                $prefix = '';
                $collapsible_class = '';
                /*if ( $cat_sub_collapsible == 'on' && ( $cat_inx < count($get_categories) - 1 ) && $cat->term_id == $get_categories[$cat_inx + 1]->parent ) {
                    $collapsible_class = 'is-collapsible';
                }*/
                $cat_inx++;
                if (isset($cat_depth[$parent_cat_id])) {
                    $prefix = str_repeat($cat_sub_prefix, $cat_depth[$parent_cat_id]);
                    $cat_depth[$cat->term_id] = $cat_depth[$parent_cat_id] + 1;
                }

                if ($filter_count == 'on') {
                    if(isset($tax_key)){
$args['tax_query'][$tax_key] = array(
                        'taxonomy' => $cat_key,
                        'field' => 'slug',
                        'terms' => $cat->slug
);
}

                    // Remove third-party filters to prevent SearchWP interference
                    $saved_filters_subcat_loop = daf_remove_interfering_filters_for_subcategory();
                    $option_query = new WP_Query($args);
                    $count = $option_query->found_posts;
                    daf_restore_filters_after_subcategory( $saved_filters_subcat_loop );
                }

                $children = get_categories(array(
                    'child_of' => $cat->term_id,
                    'taxonomy' => $cat_key,
                    'hide_empty' => false,
                    'fields' => 'ids',
                ));

                $data_type = '';

                if (!empty($children)) {
                    $data_type = 'has-child';
                }
?>
            <span class="et_pb_contact_field_radio <?php echo esc_attr($collapsible_class); ?>">
                <input type="<?php echo esc_attr($radio_select) ?>" <?php echo ($data_type != '')?'data-type="' . esc_attr($data_type) . '"':''; ?> id="<?php echo esc_attr($cat->term_id); ?>_<?php echo esc_attr($cat->slug) . '_' . esc_attr($num); ?>" class="divi-acf input" data-filtertype="<?php echo esc_attr($checkboxtype) ?>" value="<?php echo esc_attr($cat->slug) ?>" name="<?php echo esc_attr($cat_key) . '_' . esc_attr($num); ?>" data-name="<?php echo esc_attr($cat_key); ?>" data-required_mark="required" data-field_type="<?php echo esc_attr($radio_select); ?>" data-original_id="radio">
                <?php if ($radio_style == "tick_box") {
                    echo '<span class="checkmark"></span>';
                } else {
                } ?>
                <label class="radio-label" data-value="<?php echo esc_attr($cat->slug) ?>" for="<?php echo esc_attr($cat->term_id); ?>_<?php echo esc_attr($cat->slug) . '_' . esc_attr($num); ?>" title="<?php echo esc_attr($cat->name); ?>"><i></i><?php echo esc_html($prefix) . esc_html($cat->name); ?></label>
<?php
                if ($filter_count == 'on') {
                    echo '<span class="radio-count">' . esc_html($count) . '</span>';
                }
?>
            </span>
<?php
            endforeach;
        }
    }

    $result = ob_get_clean();

    if($daf_cache === 'on' || $daf_cache === 'true'){
        $daf_cache_expiry = isset($daf_cache_setting['daf_cache_expiry']) ? intval($daf_cache_setting['daf_cache_expiry']) : 3600;
        // Store query results in cache
        daf_store_cache($cache_key, $result, $daf_cache_expiry);
    }

    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Content is escaped via et_core_esc_previously
    echo et_core_esc_previously($result);
    exit;
}

}

if ( ! function_exists( 'getTaxonomiesList' ) ) {
function getTaxonomiesList($args, &$new_categories = array()) {

    $categories = get_terms($args);

    if ($categories) {
        foreach ($categories as $category) {
            $new_categories[] = $category;
            $args['parent'] = $category->term_id;
            getTaxonomiesList($args, $new_categories);
        }
    }
}
}
