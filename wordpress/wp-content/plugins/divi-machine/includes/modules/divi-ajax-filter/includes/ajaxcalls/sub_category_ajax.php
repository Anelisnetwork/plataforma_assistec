<?php
if (!defined('ABSPATH')) exit;

function divi_filter_get_sub_category_handler() {

    if (!check_ajax_referer('filter_object', 'security')) {
        wp_send_json_error('Nonce verification failed');
    }

    // Generate a unique cache key based on query parameters
    $all_post_data = [];

    foreach ( $_POST as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
        if ( in_array( $key, ['security', 'action','filter_item_id'], true ) ) {
            continue; // Exclude nonce and action
        }

        // Handle arrays or JSON strings safely
        if ( is_array( $value ) ) {
            $all_post_data[ $key ] = array_map( 'sanitize_text_field', wp_unslash( $value ) );
        } else {
            $all_post_data[ $key ] = sanitize_text_field( wp_unslash( $value ) );
        }
    }
    $cache_key = 'daf_cache_key_filter_get_sub_category_' . md5( json_encode( $all_post_data ) );
    $daf_cache_setting = get_option('daf_cache_settings', false);
    $daf_cache = isset($daf_cache_setting['daf_cache']) ? $daf_cache_setting['daf_cache'] : 'true';
    if($daf_cache === 'on' || $daf_cache === 'true'){
        // Try to retrieve cached data
        $cached_result = daf_get_cache($cache_key);
        if ($cached_result !== false) {
            echo wp_kses_post($cached_result);
            exit;
        }
    }
    
    $top_cat = isset($_POST['top_category']) ? sanitize_text_field($_POST['top_category']) : '0'; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $cat_key = isset($_POST['tax_key'])?sanitize_text_field($_POST['tax_key']):''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $field_type = isset($_POST['field_type']) ? sanitize_text_field($_POST['field_type']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $child_mode = isset($_POST['child_mode']) ? sanitize_text_field($_POST['child_mode']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $post_type = isset($_POST['post_type']) ? sanitize_text_field($_POST['post_type']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $cat_tag_hide_empty_dis = isset($_POST['hide_empty']) ? sanitize_text_field($_POST['hide_empty']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $select_placeholder = isset($_POST['select_placeholder']) ? sanitize_text_field($_POST['select_placeholder']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $cat_sub_prefix = isset($_POST['sub_prefix']) ? sanitize_text_field($_POST['sub_prefix']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $only_show_avail = isset($_POST['show_available']) ? sanitize_text_field($_POST['show_available']) : 'off'; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $radio_all_hide = isset($_POST['radio_all_hide']) ? sanitize_text_field($_POST['radio_all_hide']) : 'off'; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $radio_select = isset($_POST['radio_select']) ? sanitize_text_field($_POST['radio_select']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $radio_style = isset($_POST['radio_style']) ? sanitize_text_field($_POST['radio_style']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
    $radio_all_text = isset($_POST['radio_all_text']) ? sanitize_text_field($_POST['radio_all_text']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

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
        getListTaxonomies($cat_args, $get_categories);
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
            $filter_count = isset($_POST['filter_count']) ? sanitize_text_field($_POST['filter_count']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
            $query = '';
            if ($filter_count == 'on') {
                $query = isset($_POST['query']) ? sanitize_text_field($_POST['query']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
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

                $option_query = new WP_Query($args);
                $all_count = $option_query->found_posts;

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

                    $option_query = new WP_Query($args);
                    $count = $option_query->found_posts;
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

    echo divi_ajax_filter_esc_previously($result); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    exit;
}

function getListTaxonomies($args, &$new_categories = array()) {

    $categories = get_terms($args);

    if ($categories) {
        foreach ($categories as $category) {
            $new_categories[] = $category;
            $args['parent'] = $category->term_id;
            getListTaxonomies($args, $new_categories);
        }
    }
}

add_action( 'wp_ajax_divi_filter_get_sub_category_handler', 'divi_filter_get_sub_category_handler' );
add_action( 'wp_ajax_nopriv_divi_filter_get_sub_category_handler', 'divi_filter_get_sub_category_handler' );
