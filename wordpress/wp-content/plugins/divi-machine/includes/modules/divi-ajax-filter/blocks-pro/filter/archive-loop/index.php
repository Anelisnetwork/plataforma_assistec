<?php
if (! defined('ABSPATH')) exit;


// Add offset to query args
add_filter('daf_postloop_query_args_offset', 'postLoopQueryArgsOffsetFn', 10, 2);
function postLoopQueryArgsOffsetFn($args, $post_offset)
{
    if (!empty($post_offset)) {
        $args['offset'] = $post_offset;
    }
    return $args;
}

// Add brand filter to data attributes
add_filter('daf_archiveloop_render_data_attributes_brand_filter', 'archiveLoopRenderDataAttributesBrandFilterFn', 10, 2);
function archiveLoopRenderDataAttributesBrandFilterFn($data_attributes, $brand_filter)
{
    if (!empty($brand_filter)) {
        if (is_array($brand_filter)) {
            $data_attributes['brand-filter'] = esc_attr(implode(',', $brand_filter));
        } else {
            $data_attributes['brand-filter'] = esc_attr($brand_filter);
        }
    }
    return $data_attributes;
}

// Add offset to data attributes
add_filter('daf_archiveloop_render_data_attributes_post_offset', 'archiveLoopRenderDataAttributesFn', 10, 2);
function archiveLoopRenderDataAttributesFn($data_attributes, $post_offset)
{
    $data_attributes['offset'] = esc_attr($post_offset);
    return $data_attributes;
}

// Add sticky posts behavior to data attributes
add_filter('daf_archiveloop_render_data_attributes_sticky_posts_behavior', 'archiveLoopRenderDataAttributesStickyPostsBehaviorFn', 10, 2);
function archiveLoopRenderDataAttributesStickyPostsBehaviorFn($data_attributes, $sticky_posts_behavior)
{
    $data_attributes['sticky-posts-behavior'] = esc_attr($sticky_posts_behavior);
    return $data_attributes;
}

// Add featured products to data attributes
add_filter('daf_archiveloop_render_data_attributes_featured_products', 'archiveLoopRenderDataAttributesFeaturedProductsFn', 10, 2);
function archiveLoopRenderDataAttributesFeaturedProductsFn($data_attributes, $featured_products_only)
{
    $data_attributes['featured-products-only'] = esc_attr($featured_products_only);
    return $data_attributes;
}

// Add sticky posts behavior to query args
add_filter('daf_postloop_query_sticky_posts_behavior', 'postLoopQueryStickyPostsBehaviorFn', 10, 5);
function postLoopQueryStickyPostsBehaviorFn($args, $sticky_posts_behavior, $disable_sticky_posts, $include_sticky_posts, $include_sticky_posts_only)
{
    if (!empty($sticky_posts_behavior)) {
        switch ($sticky_posts_behavior) {
            case 'include_normally':
                $args['ignore_sticky_posts'] = 0;
                break;
                
            case 'include_no_pin':
                $args['ignore_sticky_posts'] = 1;
                break;
                
            case 'exclude_completely':
                $args['ignore_sticky_posts'] = 1;
                $sticky_ids = get_option('sticky_posts');
                if (!empty($sticky_ids)) {
                    if (isset($args['post__not_in'])) {
                        $args['post__not_in'] = array_merge($args['post__not_in'], $sticky_ids);
                    } else {
                        $args['post__not_in'] = $sticky_ids;
                    }
                }
                break;
                
            case 'only_sticky':
                $args['ignore_sticky_posts'] = 0;
                $sticky_ids = get_option('sticky_posts');
                if (!empty($sticky_ids)) {
                    $args['post__in'] = $sticky_ids;
                }
                break;
        }
        
        return $args;
    }

    if ($disable_sticky_posts == "on") {
        $args['ignore_sticky_posts'] = 1;
        $args['post__not_in'] = get_option( 'sticky_posts' );
    }

    if ($include_sticky_posts == "off") {
        if (isset($args['post__not_in'])) {
            $post__not_in = $args['post__not_in'];
            $post__not_in = array_merge($post__not_in, get_option("sticky_posts"));
            $args['post__not_in'] = $post__not_in;
        } else {
            $args['post__not_in'] = get_option("sticky_posts");
        }
    } else {
        if ($include_sticky_posts_only == "on") {
            $args['post__in'] = get_option("sticky_posts");
        }
    }

    return $args;
}


// Add author filter to data attributes
add_filter('daf_archiveloop_render_data_attributes_author_filter', 'archiveLoopRenderDataAttributesAuthorFilterFn', 10, 2);
function archiveLoopRenderDataAttributesAuthorFilterFn($data_attributes, $author_filter)
{
    $data_attributes['author-filter'] = esc_attr(json_encode($author_filter));
    return $data_attributes;
}

// Add author filter to query args
add_filter('daf_postloop_query_author_filter', 'postLoopQueryAuthorFilterFn', 10, 2);
function postLoopQueryAuthorFilterFn($args, $author_filter)
{
    if (!empty($author_filter)) {
        if (is_string($author_filter)) {
            $author_filter = json_decode($author_filter, true);
        }
        if (is_array($author_filter) && count($author_filter) > 0) {
            $args['author__in'] = array_map('intval', $author_filter);
        }
    }
    return $args;
}

// Add on sale toggle to data attributes
add_filter('daf_archiveloop_render_data_attributes_on_sale', 'archiveLoopRenderDataAttributesOnSaleFn', 10, 2);
function archiveLoopRenderDataAttributesOnSaleFn($data_attributes, $on_sale_toggle)
{
    $data_attributes['on-sale-toggle'] = esc_attr($on_sale_toggle);
    return $data_attributes;
}

// Add on sale toggle to query args
add_filter('daf_postloop_query_on_sale', 'postLoopQueryOnSaleFn', 10, 2);
function postLoopQueryOnSaleFn($args, $on_sale_toggle)
{
    if (filter_var($on_sale_toggle, FILTER_VALIDATE_BOOLEAN)) {
        if (function_exists('wc_get_product_ids_on_sale')) {
            $on_sale_ids = wc_get_product_ids_on_sale();
            if (!empty($on_sale_ids)) {
                if (isset($args['post__in']) && !empty($args['post__in'])) {
                    $args['post__in'] = array_intersect($args['post__in'], $on_sale_ids);
                } else {
                    $args['post__in'] = $on_sale_ids;
                }
            } else {
                $args['post__in'] = array(0);
            }
        }
    }
    return $args;
}

// Add featured products to query args
add_filter('daf_postloop_query_featured_products', 'postLoopQueryFeaturedProductsFn', 10, 2);
function postLoopQueryFeaturedProductsFn($args, $featured_products_only)
{
    if (filter_var($featured_products_only, FILTER_VALIDATE_BOOLEAN)) {
        if (!isset($args['tax_query'])) {
            $args['tax_query'] = array();
        }
        $args['tax_query'][] = array(
            'taxonomy' => 'product_visibility',
            'field'    => 'name',
            'terms'    => 'featured',
            'operator' => 'IN',
        );
    }
    return $args;
}

// Add group posts args to query args
add_filter('daf_postloop_query_grouping_posts_args', 'postLoopQueryGroupingPostsArgsFn', 10, 2);
function postLoopQueryGroupingPostsArgsFn($args, $groupping_taxonomy)
{
    // Don't call grouping_posts if taxonomy is empty or 'none'
    if (empty($groupping_taxonomy) || $groupping_taxonomy === 'none') {
        return $args;
    }
    
    $grouping_posts = grouping_posts($groupping_taxonomy);
    $args = array_merge($args, $grouping_posts);
    return $args;
}

// check if grouping post is enabled
add_filter('daf_postloop_query_grouping_post_object_filter', 'postLoopQueryGroupingPostObjectFilterFn', 10, 2);
function postLoopQueryGroupingPostObjectFilterFn($default, $groupping_post_object)
{
    return isset($groupping_post_object) && $groupping_post_object == 'on';
}

// check if show empty on load is enabled
add_filter('daf_archiveloop_render_group_posts', 'archiveLoopRenderGroupPostsFilterFn', 10, 2);
function archiveLoopRenderGroupPostsFilterFn($default, $group_posts)
{
    return isset($group_posts) && $group_posts == 'on';
}


// check if show empty on load is enabled
add_filter('daf_archiveloop_render_show_empty_on_load', 'archiveLoopRenderShowEmptyOnLoadFilterFn', 10, 2);
function archiveLoopRenderShowEmptyOnLoadFilterFn($default, $show_empty_onload)
{
    return isset($show_empty_onload) && $show_empty_onload == 'on';
}

// load animation filter value
add_filter('daf_archiveloop_render_filter_update_animation', 'archiveLoopRenderFilterUpdateAnimationFn', 10, 2);
function archiveLoopRenderFilterUpdateAnimationFn($default, $filter_update_animation)
{
    return $filter_update_animation;
}

// add link whole grid external to data attributes
add_filter('daf_archiveloop_render_data_attributes_link_whole_grid_external', 'archiveLoopDataAttributesLinkWholeGridExternalFilterFn', 10, 3);
function archiveLoopDataAttributesLinkWholeGridExternalFilterFn($data_attributes, $link_whole_grid_external, $external_acf)
{
    $data_attributes['wholegrid-external'] = esc_attr($link_whole_grid_external);
    $data_attributes['wholegrid-external_acf'] = esc_attr($external_acf);
    return $data_attributes;
}

// check if link whole grid external is enabled
add_filter('daf_archiveloop_render_link_whole_grid_external', 'archiveLoopRenderLinkWholeGridExternalFilterFn', 10, 2);
function archiveLoopRenderLinkWholeGridExternalFilterFn($default, $link_whole_grid_external)
{
    return isset($link_whole_grid_external) && $link_whole_grid_external == 'on';
}

// get external acf value
add_filter('daf_archiveloop_render_external_acf_value', 'archiveLoopRenderExternalAcfValueFilterFn', 10, 2);
function archiveLoopRenderExternalAcfValueFilterFn($default, $external_acf)
{
    $acf_get = get_field_object($external_acf);
    if ($acf_get['value'] != "") {
        return $acf_get['value'];
    } else {
        return $default;
    }
}

// get grid style
add_filter('daf_archiveloop_render_grid_style', 'archiveLoopRenderGridStyleFilterFn', 10, 2);
function archiveLoopRenderGridStyleFilterFn($default, $gridStyle)
{
    return $gridStyle;
}

// get grid style data attributes for masonry
add_filter('daf_archiveloop_render_data_attributes_grid_style_masonry', 'archiveLoopDataAttributesGridStyleMasonryFilterFn', 10, 6);
function archiveLoopDataAttributesGridStyleMasonryFilterFn($data_attributes, $customGutter, $customGutterGap, $columns, $columns_tablet, $columns_mobile)
{
    $data_attributes['masonry-row-column'] = esc_attr($customGutter);
    $data_attributes['masonry-row-gap'] = esc_attr($customGutterGap);
    $data_attributes['masonry-columns-desktop'] = esc_attr($columns);
    $data_attributes['masonry-columns-tablet'] = esc_attr($columns_tablet);
    $data_attributes['masonry-columns-mobile'] = esc_attr($columns_mobile);
    return $data_attributes;
}

// grid list switcher
add_action('daf_archiveloop_render_grid_style_grid_list', 'archiveLoopGridStyleGridListActionFn', 10, 5);
function archiveLoopGridStyleGridListActionFn($grid_list_cookie_time, $grid_class, $list_class, $gridViewIcon, $listViewIcon)
{
    $get_grid_list_switcher = grid_list_switcher($grid_list_cookie_time, $grid_class, $list_class, true, $gridViewIcon, $listViewIcon);
    echo $get_grid_list_switcher; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

// check if align last module is enabled
add_filter('daf_archiveloop_render_align_last_module', 'archiveLoopRenderAlignLastModuleFilterFn', 10, 2);
function archiveLoopRenderAlignLastModuleFilterFn($default, $alignLastModule)
{
    return isset($alignLastModule) && $alignLastModule == 'on';
}

// get enable load more
add_filter('daf_archiveloop_render_enable_load_more', 'archiveLoopRenderEnableLoadMoreFilterFn', 10, 2);
function archiveLoopRenderEnableLoadMoreFilterFn($default, $enableLoadMore)
{
    return $enableLoadMore;
}

add_filter('daf_archiveloop_render_data_attributes_enable_load_more', 'archiveLoopDataAttributesEnableLoadMoreFilterFn', 10, 2);
function archiveLoopDataAttributesEnableLoadMoreFilterFn($data_attributes, $enable_loadmore)
{
    $data_attributes['loadmore'] = esc_attr($enable_loadmore);
    return $data_attributes;
}

// Output JS for load more button when the action is called
add_action('daf_archiveloop_render_loadmore_js', function ($buttonLoadMoreVideoSources, $buttonLoadMoreIcon, $buttonLoadMoreIconPlacement) {
	$loadmore_js_fallback = 'Load More';
	if ( function_exists( 'de_daf_wpml_register_and_translate' ) ) {
		$loadmore_js_fallback = de_daf_wpml_register_and_translate(
			'Divi Machine - Archive Loop',
			'blocks_pro|gutenberg|loadmore_video_bg_js_fallback',
			$loadmore_js_fallback
		);
	}
	$loadmore_js_fallback_json = wp_json_encode( $loadmore_js_fallback );
?>
    <script>
        jQuery(document).ready(function($) {
            const videoSources = <?php echo json_encode($buttonLoadMoreVideoSources); ?>;
            const buttonLoadMoreIcon = <?php echo json_encode($buttonLoadMoreIcon); ?>;
            const buttonLoadMoreIconPlacement = <?php echo json_encode($buttonLoadMoreIconPlacement ?? 'right'); ?>;

            function addLoadMoreVideoBackground(videoSources, iconHtml, placement = 'right') {
                $('.dmach-loadmore').each(function() {
                    const $item = $(this);
                    $item.css('position', 'relative');

                    if (Array.isArray(videoSources) && videoSources.length > 0) {
                        const sourceTags = videoSources.map(source => {
                            return `<source src="${source.src}" type="${source.type}">`;
                        }).join('');

                        const videoElement = `
                            <video autoplay muted loop playsinline class="daf-background-video">
                                ${sourceTags}
                            </video>
                        `;

                        if ($item.find('video.filter-video-bg').length === 0) {
                            $item.append(videoElement);
                        }
                    }

                    const buttonText = $item.data('btntext') || <?php echo $loadmore_js_fallback_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;

                    let buttonContent = '';
                    if (placement === 'left') {
                        $item.prepend(iconHtml);
                    } else {
                        $item.append(iconHtml);
                    }
                });
            }

            $(document).ajaxComplete(function(event, xhr, settings) {
                if (settings.url === loadmore_ajax_object.restUrl + 'loadmore') {
                    addLoadMoreVideoBackground(videoSources, buttonLoadMoreIcon, buttonLoadMoreIconPlacement);
                }
            });
        });
    </script>
    <?php
}, 10, 3);

// Output HTML for load more button when the action is called
add_action('daf_archiveloop_render_loadmore_button', function ($position_class, $loadmore_text, $buttonLoadMoreIcon, $buttonLoadMoreIconPlacement, $buttonLoadMoreVideoSources) {
    $backVideo = '';
    if (!empty($buttonLoadMoreVideoSources)) {
        $backVideo = '<video autoplay muted loop playsinline class="daf-background-video">';
        foreach ($buttonLoadMoreVideoSources as $source) :
            $backVideo .= '<source src="' . esc_url($source['src']) . '" type="' . esc_attr($source['type']) . '">';
        endforeach;
        $backVideo .= '</video>';
    }
    if (!empty($buttonLoadMoreIcon)) {
        if ($buttonLoadMoreIconPlacement == 'right') {
    ?>
            <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" role="region" aria-labelledby="dmach-loadmore">
                <?php echo esc_attr($loadmore_text); ?>
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $buttonLoadMoreIcon;
                ?>
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $backVideo;
                ?>
            </div>
        <?php
        } else if ($buttonLoadMoreIconPlacement == 'left') {
        ?>
            <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" role="region" aria-labelledby="dmach-loadmore">
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $buttonLoadMoreIcon;
                ?>
                <?php echo esc_attr($loadmore_text); ?>
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $backVideo;
                ?>
            </div>
        <?php
        } else {
        ?>
            <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" role="region" aria-labelledby="dmach-loadmore">
                <?php echo esc_attr($loadmore_text); ?>
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $buttonLoadMoreIcon;
                ?>
                <?php
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                echo $backVideo;
                ?>
            </div>
        <?php
        }
    } else {
        ?>
        <div class="dmach-loadmore et_pb_button <?php echo esc_attr($position_class); ?>" role="region" aria-labelledby="dmach-loadmore">
            <?php echo esc_attr($loadmore_text); ?>
            <?php
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo $backVideo;
            ?>
        </div>
    <?php
    }
}, 10, 5);

// Filter for load more button text
add_filter('daf_archiveloop_render_load_more_text', function ($default, $loadmore_text) {
    // You can modify $loadmore_text here or return a custom string
    return $loadmore_text;
}, 10, 2);
// Filter for load more button text
add_filter('daf_archiveloop_render_load_more_text_loading', function ($default, $loadmore_text_loading) {
    // You can modify $loadmore_text here or return a custom string
    return $loadmore_text_loading;
}, 10, 2);

// Add pagination top both

add_filter('daf_archiveloop_render_pagination_position', 'archiveLoopRenderPaginationPositionFilterFn', 10, 2);
function archiveLoopRenderPaginationPositionFilterFn($default, $pagination_position)
{
    return $pagination_position;
}

add_action(
    'daf_archiveloop_render_pagination_top_both',
    function (
        $enable_loadmore,
        $pagination_position,
        $position_class,
        $paged_var,
        $base_url,
        $paged,
        $wp_query,
        $show_empty_onload,
        $columns,
        $columns_tablet,
        $columns_mobile
    ) {
        if (!apply_filters('daf_archiveloop_render_show_empty_on_load', false, $show_empty_onload) || isset($_GET['filter'])) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended 
            $base = add_query_arg($paged_var, '%#%', $base_url);
            $page_links = paginate_links(array(
                'base' => $base,
                'format' => '',
                'current' => $paged,
                'total' => $wp_query->max_num_pages,
                'type' => 'array',
                // Preserve existing query args like filter=true
                'add_args' => array_filter($_GET, function ($key) use ($paged_var) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
                    return !in_array($key, array('page', 'paged', $paged_var));
                }, ARRAY_FILTER_USE_KEY),
            ));
            $pagination_str = '';
            if (is_array($page_links) && !empty($page_links)) {
                foreach ($page_links as $inx => $page_link) {
                    // if $page_link has prev class add rel="prev" to it 
                    if (strpos($page_link, 'prev') !== false) {
                        $page_link = str_replace('<a', '<a rel="prev"', $page_link);
                        $page_links[$inx] = $page_link;
                    }

                    // if $page_link has next class add rel="next" to it 
                    if (strpos($page_link, 'next') !== false) {
                        $page_link = str_replace('<a', '<a rel="next"', $page_link);
                        $page_links[$inx] = $page_link;
                    }
                }

                $pagination_str = "<ul class='page-numbers'>\n\t<li>" . implode("</li>\n\t<li>", $page_links) . "</li>\n</ul>\n";
            }
    ?>
        <div class="divi-filter-pagination <?php echo esc_attr($position_class); ?>" style="margin-bottom: 20px;" role="navigation" data-paginationpage="<?php echo esc_attr($paged_var) ?>" aria-label="<?php esc_attr_e('Pagination Navigation', 'divi-machine'); ?>"><?php echo wp_kses_post($pagination_str); ?></div>
<?php
        }
    },
    10,
    11
);

// Add secondary sort order filter
add_filter('daf_archiveloop_render_post_secondary_sort_order', 'archiveLoopRenderPostSecondarySortOrderFilterFn', 10, 2);
function archiveLoopRenderPostSecondarySortOrderFilterFn($default, $secondarySortOrder)
{
    return $secondarySortOrder;
}

// Add secondary sort order ACF filter
add_filter('daf_archiveloop_render_post_secondary_sort_order_acf', 'archiveLoopRenderPostSecondarySortOrderACFFilterFn', 10, 2);
function archiveLoopRenderPostSecondarySortOrderACFFilterFn($default, $secondarySortOrderACF)
{
    return $secondarySortOrderACF;
}

// Add secondary sort order ACF type filter
add_filter('daf_archiveloop_render_post_secondary_sort_order_acf_type', 'archiveLoopRenderPostSecondarySortOrderACFTypeFilterFn', 10, 2);
function archiveLoopRenderPostSecondarySortOrderACFTypeFilterFn($default, $secondarySortOrderACFType)
{
    return $secondarySortOrderACFType;
}

// Add secondary sort order date picker filter
add_filter('daf_archiveloop_render_post_secondary_sort_order_date_picker', 'archiveLoopRenderPostSecondarySortOrderDatePickerFilterFn', 10, 2);
function archiveLoopRenderPostSecondarySortOrderDatePickerFilterFn($default, $secondarySortOrderDatePicker)
{
    return $secondarySortOrderDatePicker;
}

// Add secondary order by filter
add_filter('daf_archiveloop_render_post_secondary_order_by', 'archiveLoopRenderPostSecondaryOrderByFilterFn', 10, 2);
function archiveLoopRenderPostSecondaryOrderByFilterFn($default, $secondaryOrderBy)
{
    return $secondaryOrderBy;
}

// Add data attributes for secondary sort order
add_filter('daf_archiveloop_render_data_attributes_secondary_sortorder_related', 'archiveLoopDataAttributesSecondarySortorderRelatedFilterFn', 10, 6);
function archiveLoopDataAttributesSecondarySortorderRelatedFilterFn(
    $data,
    $secondarySortOrderDatePicker,
    $secondarySortOrderACF,
    $secondarySortOrderACFType
) {
    $data['secondarySortOrderDatePicker'] = esc_attr($secondarySortOrderDatePicker);
    $data['secondarySortOrderACF'] = esc_attr($secondarySortOrderACF);
    $data['secondarySortOrderACFType'] = esc_attr($secondarySortOrderACFType);
    return $data;
}

// Filter for include ACF name
add_filter('daf_archiveloop_render_post_include_acf_name', function ($default, $includeACFName) {
    return $includeACFName;
}, 10, 2);

// Filter for include ACF value
add_filter('daf_archiveloop_render_post_include_acf_value', function ($default, $includeACFValue) {
    return $includeACFValue;
}, 10, 2);

// PRO: Allow override of ACF meta_query logic for post include ACF value
add_filter('daf_al_post_include_acf_value_meta_query_full', function ($default, $acf_name, $acf_value) {
    $acf_name_get = get_field_object($acf_name);

    $parent_object = get_post($acf_name_get['parent']);

    $acf_name_arg = $acf_name_get['name'];

    if ($parent_object->post_type == 'acf-field') {
        $acf_parent = get_field_object($parent_object->post_name);
        if ($acf_parent['type'] == 'group') {
            $acf_name_arg = $acf_parent['name'] . '_' . $acf_name_get['name'];
        }
    }


    if ($acf_name_get['type'] == "radio" || $acf_name_get['type'] == "checkbox") {
        $val_array = explode(',', $acf_value);
        if (is_array($val_array) && count($val_array) > 1) {
            $query_arr = array('relation' => 'OR');
            foreach ($val_array as $meta_val) {
                if (isset($acf_name_get['multiple']) && $acf_name_get['multiple'] == 1) {
                    $query_arr[] = array(
                        'key'       => $acf_name_arg,
                        'value'     => '"' . $meta_val . '"',
                        'compare'   => 'LIKE',
                    );
                } else {
                    if ($acf_name_get['type'] == "checkbox") {
                        $query_arr[] = array(
                            'key'       => $acf_name_arg,
                            'value'     => '"' . $meta_val . '"',
                            'compare'   => 'LIKE',
                        );
                    } else {
                        $query_arr[] = array(
                            'key'       => $acf_name_arg,
                            'value'     => $meta_val,
                        );
                    }
                }
            }
            $meta_query[] = $query_arr;
        } else {
            if (isset($acf_name_get['multiple']) && $acf_name_get['multiple'] == 1) {
                $meta_query[] = array(
                    'key' => $acf_name_arg,
                    'value' => '"' . $acf_value . '"',
                    'compare' => 'LIKE'
                );
            } else {
                if ($acf_name_get['type'] == 'checkbox') {
                    $meta_query[] = array(
                        'key' => $acf_name_arg,
                        'value' => '"' . $acf_value . '"',
                        'compare' => 'LIKE',
                    );
                } else {
                    $meta_query[] = array(
                        'key' => $acf_name_arg,
                        'value' => $acf_value,
                    );
                }
            }
        }
    } else if (isset($acf_name_get['type']) && $acf_name_get['type'] == "range") {

        $price_value = (explode(";", $acf_value));

        if (count($price_value) == 1) {
            $meta_query[] = array(
                'key' => $acf_name_arg,
                'value' => $price_value[0],
                'type' => 'NUMERIC',
                'compare' => '<='
            );
        } else {
            $meta_query[] = array(
                'key' => $acf_name_arg,
                'value' => $price_value,
                'compare' => 'BETWEEN',
                'type' => 'NUMERIC'
            );
        }
    } else if (isset($acf_name_get['type']) && $acf_name_get['type'] == "text") {
        $meta_query[] = array(
            'key'   => $acf_name_arg,
            'value' => $acf_value
        );
    } else {
        if (isset($acf_name_get['multiple']) && $acf_name_get['multiple'] == true) {
            $meta_query[] = array(
                'key' => $acf_name_arg,
                'value' => $acf_value,
                'compare' => 'LIKE'
            );
        } else {
            $meta_query[] = array(
                'key' => $acf_name_arg,
                'value' => $acf_value,
            );
        }
    }

    return $meta_query;
}, 10, 3);

// PRO: Allow override of ACF meta_query logic for post include ACF empty value
add_filter('daf_al_post_include_acf_empty_value_meta_query', function ($default, $acf_name) {
    // Default logic for building the meta_query for ACF empty value include
    $acf_name_get = get_field_object($acf_name);

    $parent_object = get_post($acf_name_get['parent']);

    $acf_name_arg = $acf_name_get['name'];

    if ($parent_object->post_type == 'acf-field') {
        $acf_parent = get_field_object($parent_object->post_name);
        if ($acf_parent['type'] == 'group') {
            $acf_name_arg = $acf_parent['name'] . '_' . $acf_name_get['name'];
        }
    }

    if ($acf_name_get) {
        $meta_query[] = array(
            'key' => $acf_name_arg,
            'value' => '',
            'compare' => '!='
        );

        return $meta_query;
    } else {
        return $default;
    }
}, 10, 2);

// PRO: Allow override of related post ACF meta_query logic
add_filter('daf_al_related_post_include_acf_meta_query', function ($include_acf, $acf_name, $acf_value) {
    // By default, just return the daf_include_acf_query result
    return daf_include_acf_query($acf_name, $acf_value);
}, 10, 3);

// PRO: Allow override of linked post query args logic
add_filter('daf_al_linked_post_query_args', function($args, $acf_linked_acf, $current_post_type, $include_cats, $post_type_choose, $cpt_taxonomies, $acf_name, $acf_value, $show_current_post, $post, $post_id, $exclude_cats, $include_tags, $exclude_tags, $include_taxonomy, $custom_tax_choose, $include_taxonomy_term, $exclude_products, $onload_cats, $onload_tags, $onload_taxomony, $onload_tax_choose) {
    
    if ( is_singular() ) {
        $current_post = get_queried_object();
        $current_post_id = $current_post->ID;
        $current_post_type = $current_post->post_type;
    } else {
        $current_post = $post;
        $current_post_id = $post_id;
        $current_post_type = $current_post_type;
    }

    $linked_post_args = include_linked_post_query($acf_linked_acf, $current_post_type, $args, $include_cats, $post_type_choose, $cpt_taxonomies, $acf_name, $acf_value, $show_current_post, $current_post, $current_post_id);
        $args = array_merge($args, $linked_post_args);
        
        if ((is_string($exclude_cats) && $exclude_cats !== "") || (is_array($exclude_cats) && !empty($exclude_cats))) {
            $exclude_categories = exclude_category_query($post_type_choose, $cpt_taxonomies, $exclude_cats);
            if (!empty($exclude_categories)) {
                foreach($exclude_categories as $ec_key => $exclude_category){
                    if($ec_key != 'relation'){
                        $args['tax_query'][] = $exclude_category;
                    }
                    else if($ec_key == 'relation'){
                        $args['tax_query']['relation'] = $exclude_category;
                    }
                }
            }
        }

        if ((is_string($include_tags) && $include_tags !== "") || (is_array($include_tags) && !empty($include_tags))) {
            $include_tags = include_tag_query($post_type_choose, $include_tags);
            if (!empty($include_tags)) {
                foreach($include_tags as $it_key => $include_tag){
                    if($it_key != 'relation'){
                        $args['tax_query'][] = $include_tag;
                    }
                    else if($it_key == 'relation'){
                        $args['tax_query']['relation'] = $include_tag;
                    }
                }
            }
        }
        
        if ((is_string($exclude_tags) && $exclude_tags !== "") || (is_array($exclude_tags) && !empty($exclude_tags))) {
            $exclude_tags = exclude_tag_query($post_type_choose, $exclude_tags);
            if (!empty($exclude_tags)) {
                foreach($exclude_tags as $et_key => $exclude_tag){
                    if($et_key != 'relation'){
                        $args['tax_query'][] = $exclude_tag;
                    }
                    else if($et_key == 'relation'){
                        $args['tax_query']['relation'] = $exclude_tag;
                    }
                }
            }
        }

        if (!empty($include_taxonomy || $include_taxonomy !== "") && $custom_tax_choose != "none") {
            $include_taxonomies = include_taxonomy_query($custom_tax_choose, $include_taxonomy_term);
            $args['tax_query'][] = $include_taxonomies;
        }

        if(!empty($exclude_products)){
            if (!is_array($exclude_products)) {
                $exclude_products = explode(',', $exclude_products);
            }

            $args['post__not_in'] = array_merge($args['post__not_in'] ?? [], $exclude_products);
        }

        if ($onload_cats != ""  && !empty($onload_cats)) {
            $onload_categories = onload_categories_query($post_type_choose, $cpt_taxonomies, $onload_cats);
            if (!empty($onload_categories)) {
                foreach($onload_categories as $oc_key => $onload_category){
                    if($oc_key != 'relation'){
                        $args['tax_query'][] = $onload_category;
                    }
                    else if($oc_key == 'relation'){
                        $args['tax_query']['relation'] = $onload_category;
                    }
                }
            }
        }

        if ($onload_tags != "" && !empty($onload_tags)) {
            $onload_tags = onload_tags_query($post_type_choose, $onload_tags);
            if (!empty($onload_tags)) {
                foreach($onload_tags as $ot_key => $onload_tag){
                    if($ot_key != 'relation'){
                        $args['tax_query'][] = $onload_tag;
                    }
                    else if($ot_key == 'relation'){
                        $args['tax_query']['relation'] = $onload_tag;
                    }
                }
            }
        }

        if ( $onload_taxomony != "" && (!isset($_GET['filter']) || !isset( $_GET[$onload_tax_choose] ) ) ) {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ($onload_tax_choose != "none") {
                $onload_taxonomies = onload_taxonomy_query($onload_tax_choose, $onload_taxomony);
                $args['tax_query'][] = $onload_taxonomies;
            }
        }
    
    return $args;
}, 10, 23);

// add sort order filter
add_filter('daf_archiveloop_render_sort_order', 'archiveLoopRenderPostSortOrderFilterFn', 10, 2);
function archiveLoopRenderPostSortOrderFilterFn($default, $sortOrder)
{
    return $sortOrder;
}

add_filter('daf_archiveloop_render_sort_order_acf', 'archiveLoopRenderPostSortOrderACFFilterFn', 10, 2);
function archiveLoopRenderPostSortOrderACFFilterFn($default, $sortOrderACF)
{
    return $sortOrderACF;
}

add_filter('daf_archiveloop_render_sort_order_acf_type', 'archiveLoopRenderPostSortOrderACFTypeFilterFn', 10, 2);
function archiveLoopRenderPostSortOrderACFTypeFilterFn($default, $sortOrderACFType)
{
    return $sortOrderACFType;
}

add_filter('daf_archiveloop_render_sort_order_date_picker', 'archiveLoopRenderPostSortOrderDatePickerFilterFn', 10, 2);
function archiveLoopRenderPostSortOrderDatePickerFilterFn($default, $sortOrderDatePicker)
{
    return $sortOrderDatePicker;
}

add_filter('daf_archiveloop_render_sort_order_date_picker_method', 'archiveLoopRenderPostSortOrderDatePickerMethodFilterFn', 10, 2);
function archiveLoopRenderPostSortOrderDatePickerMethodFilterFn($default, $sortOrderDatePickerMethod)
{
    return $sortOrderDatePickerMethod;
}

add_filter('daf_archiveloop_render_sort_order_date_picker_custom_day', 'archiveLoopRenderPostSortOrderDatePickerCustomDayFilterFn', 10, 2);
function archiveLoopRenderPostSortOrderDatePickerCustomDayFilterFn($default, $sortOrderDatePickerCustomDay)
{
    return $sortOrderDatePickerCustomDay;
}

// Add data attributes for sort order
add_filter('daf_archiveloop_render_data_attributes_sortorder_related', 'archiveLoopDataAttributesSortorderRelatedFilterFn', 10, 6);
function archiveLoopDataAttributesSortorderRelatedFilterFn(
    $data,
    $sortOrderDatePicker,
    $sortOrderDatePickerMethod,
    $sortOrderDatePickerCustomDay,
    $sortOrderACF,
    $sortOrderACFType
) {
    $data['sortOrderDatePicker'] = esc_attr($sortOrderDatePicker);
    $data['sortOrderACF'] = esc_attr($sortOrderACF);
    $data['sortOrderACFType'] = esc_attr($sortOrderACFType);
    $data['sortOrderDatePickerMethod'] = esc_attr($sortOrderDatePickerMethod);
    $data['sortOrderDatePickerCustomDay'] = esc_attr($sortOrderDatePickerCustomDay);
    return $data;
}

// Add filter for ACF Date Picker sorting
add_filter('daf_postloop_query_sorting_acf_date_picker', function ($args, $acf_date_picker_field, $acf_date_picker_method, $acf_date_picker_custom_day, $order_asc_desc) {
    $sort_date_picker = function_exists('sorting_acf_date_picker')
        ? sorting_acf_date_picker($acf_date_picker_field, $acf_date_picker_method, $acf_date_picker_custom_day, $order_asc_desc)
        : [];
    return array_merge($args, $sort_date_picker);
}, 10, 5);

// Add filter for ACF Field sorting
add_filter('daf_postloop_query_sorting_acf_field', function ($args, $acf_sort_field, $acf_sort_type, $order_asc_desc) {
    $sort_acf_field = function_exists('sorting_acf_field')
        ? sorting_acf_field($acf_sort_field, $acf_sort_type, $order_asc_desc)
        : [];
    return array_merge($args, $sort_acf_field);
}, 10, 4);

// add display type filter
add_filter('daf_archiveloop_render_display_type', 'archiveLoopRenderDisplayTypeFilterFn', 10, 2);
function archiveLoopRenderDisplayTypeFilterFn($default, $displayType)
{
    return $displayType;
}

// check if display type is users posts
add_filter('daf_archiveloop_render_display_type_condition', 'archiveLoopRenderDisplayTypeConditionUFilterFn', 10, 2);
function archiveLoopRenderDisplayTypeConditionUFilterFn($default, $displayType)
{
    return isset($displayType) && $displayType == 'users_posts';
}

// add related post content filter
add_filter('daf_archiveloop_render_related_post_content', 'archiveLoopRenderRelatedPostContentFilterFn', 10, 2);
function archiveLoopRenderRelatedPostContentFilterFn($default, $relatedPostContent)
{
    return $relatedPostContent;
}

// add related post categories filter
add_filter('daf_archiveloop_render_related_post_categories', 'archiveLoopRenderRelatedPostCategoriesFilterFn', 10, 2);
function archiveLoopRenderRelatedPostCategoriesFilterFn($default, $relatedPostCategories)
{
    return $relatedPostCategories;
}

// add related content tags filter
add_filter('daf_archiveloop_render_related_content_tags', 'archiveLoopRenderRelatedContentTagsFilterFn', 10, 2);
function archiveLoopRenderRelatedContentTagsFilterFn($default, $relatedContentTags)
{
    return $relatedContentTags;
}

add_filter('daf_archiveloop_render_related_taxonomy', 'archiveLoopRenderRelatedTaxonomyFilterFn', 10, 2);
function archiveLoopRenderRelatedTaxonomyFilterFn($default, $relatedTaxonomy)
{
    return $relatedTaxonomy;
}

add_filter('daf_archiveloop_render_related_post_objects', 'archiveLoopRenderRelatedPostObjectsFilterFn', 10, 2);
function archiveLoopRenderRelatedPostObjectsFilterFn($default, $relatedPostObjects)
{
    return $relatedPostObjects;
}

add_filter('daf_archiveloop_render_specific_post_object', 'archiveLoopRenderSpecificPostObjectFilterFn', 10, 2);
function archiveLoopRenderSpecificPostObjectFilterFn($default, $specificPostObject)
{
    return $specificPostObject;
}

add_filter('daf_archiveloop_render_related_acf', 'archiveLoopRenderRelatedACFFilterFn', 10, 2);
function archiveLoopRenderRelatedACFFilterFn($default, $relatedACF)
{
    return $relatedACF;
}

add_filter('daf_archiveloop_render_linked_post_acf', 'archiveLoopRenderLinkedPostACFFilterFn', 10, 2);
function archiveLoopRenderLinkedPostACFFilterFn($default, $linkedPostACF)
{
    return $linkedPostACF;
}

add_filter('daf_archiveloop_render_data_attributes_displaytype_related', 'archiveLoopDataAttributesDisplayTypeRelatedFilterFn', 10, 8);
function archiveLoopDataAttributesDisplayTypeRelatedFilterFn($data,
    $relatedPostContent,
    $relatedPostCategories,
    $relatedTaxonomy,
    $relatedPostObject,
    $specificPostObject,
    $relatedACF,
    $linkedPostACF)
{
    $data['relatedPostContent'] = esc_attr($relatedPostContent);
    $data['relatedPostCategories'] = esc_attr($relatedPostCategories);
    $data['includeTaxonomy'] = esc_attr($relatedTaxonomy);
    $data['relatedPostObject'] = esc_attr($relatedPostObject);
    $data['specificPostObject'] = esc_attr($specificPostObject);
    $data['relatedACF'] = esc_attr($relatedACF);
    $data['linkedPostACF'] = esc_attr($linkedPostACF);
    return $data;
}

// PRO: Allow override of related post query args logic
add_filter('daf_al_related_post_query_args', function($args, $post, $related_exclude_cats, $related_exclude_tags, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $include_taxonomy, $related_acf_field, $acf_name, $acf_value, $show_current_post, $post_id, $related_content_categories, $include_cats, $exclude_cats, $include_tags, $exclude_tags, $custom_tax_choose, $include_taxonomy_term, $exclude_products, $onload_cats, $onload_tags, $onload_tax_choose, $onload_taxomony, $cpt_taxonomies) {
    
    if ( is_singular() ) {
        $current_post = get_queried_object();
        $current_post_id = $current_post->ID;
    } else {
        $current_post = $post;
        $current_post_id = $post_id;
    }

    $related_post_args = include_related_post_query($current_post, $args, $related_exclude_cats, $related_exclude_tags, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $include_taxonomy, $related_acf_field, $acf_name, $acf_value, $show_current_post,$current_post_id,$related_content_categories);
        $args = array_merge($args, $related_post_args);

        if ((is_string($include_cats) && $include_cats !== "") || (is_array($include_cats) && !empty($include_cats))) {
            $include_categories = include_category_query($post_type_choose, $cpt_taxonomies, $include_cats);
            if (!empty($include_categories)) {
                foreach($include_categories as $ic_key => $include_category){
                    if($ic_key != 'relation'){
                        $args['tax_query'][] = $include_category;
                    }
                    else if($ic_key == 'relation'){
                        $args['tax_query']['relation'] = $include_category;
                    }
                }
            }
        }

        if ((is_string($exclude_cats) && $exclude_cats !== "") || (is_array($exclude_cats) && !empty($exclude_cats))) {
            $exclude_categories = exclude_category_query($post_type_choose, $cpt_taxonomies, $exclude_cats);
            if (!empty($exclude_categories)) {
                foreach($exclude_categories as $ec_key => $exclude_category){
                    if($ec_key != 'relation'){
                        $args['tax_query'][] = $exclude_category;
                    }
                    else if($ec_key == 'relation'){
                        $args['tax_query']['relation'] = $exclude_category;
                    }
                }
            }
        }

        if ((is_string($include_tags) && $include_tags !== "") || (is_array($include_tags) && !empty($include_tags))) {
            $include_tags = include_tag_query($post_type_choose, $include_tags);
            if (!empty($include_tags)) {
                foreach($include_tags as $it_key => $include_tag){
                    if($it_key != 'relation'){
                        $args['tax_query'][] = $include_tag;
                    }
                    else if($it_key == 'relation'){
                        $args['tax_query']['relation'] = $include_tag;
                    }
                }
            }
        }

        if ((is_string($exclude_tags) && $exclude_tags !== "") || (is_array($exclude_tags) && !empty($exclude_tags))) {
            $exclude_tags = exclude_tag_query($post_type_choose, $exclude_tags);
            if (!empty($exclude_tags)) {
                foreach($exclude_tags as $et_key => $exclude_tag){
                    if($et_key != 'relation'){
                        $args['tax_query'][] = $exclude_tag;
                    }
                    else if($et_key == 'relation'){
                        $args['tax_query']['relation'] = $exclude_tag;
                    }
                }
            }
        }

        if (!empty($include_taxonomy || $include_taxonomy != "") && $custom_tax_choose != "none") {
            $include_taxonomies = include_taxonomy_query($custom_tax_choose, $include_taxonomy_term);
            $args['tax_query'][] = $include_taxonomies;
        }

        if(!empty($exclude_products)){
            if (!is_array($exclude_products)) {
                $exclude_products = explode(',', $exclude_products);
            }

            $args['post__not_in'] = array_merge($args['post__not_in'] ?? [], $exclude_products);
        }

        if ($onload_cats != "" && !empty($onload_cats)) {
            $onload_categories = onload_categories_query($post_type_choose, $cpt_taxonomies, $onload_cats);
            if (!empty($onload_categories)) {
                foreach($onload_categories as $oc_key => $onload_category){
                    if($oc_key != 'relation'){
                        $args['tax_query'][] = $onload_category;
                    }
                    else if($oc_key == 'relation'){
                        $args['tax_query']['relation'] = $onload_category;
                    }
                }
            }
        }

        if ($onload_tags != "" && !empty($onload_tags)) {
            $onload_tags = onload_tags_query($post_type_choose, $onload_tags);
            if (!empty($onload_tags)) {
                foreach($onload_tags as $ot_key => $onload_tag){
                    if($ot_key != 'relation'){
                        $args['tax_query'][] = $onload_tag;
                    }
                    else if($ot_key == 'relation'){
                        $args['tax_query']['relation'] = $onload_tag;
                    }
                }
            }
        }

        if ( $onload_taxomony != "" && (!isset($_GET['filter']) || !isset( $_GET[$onload_tax_choose] ) ) ) {// phpcs:ignore WordPress.Security.NonceVerification.Recommended
            if ($onload_tax_choose != "none") {
                $onload_taxonomies = onload_taxonomy_query($onload_tax_choose, $onload_taxomony);
                $args['tax_query'][] = $onload_taxonomies;
            }
        }

    return $args;
}, 10, 27);


// PRO: Allow override of users_posts query args logic
add_filter('daf_postloop_query_users_posts_args', function($args) {
    global $current_user;
    $args['author__in'] = array($current_user->ID);
    return $args;
}, 10, 1);

// PRO: Add terms AND/OR logic data attributes
add_filter('daf_archiveloop_render_data_attributes_terms_and_logic', 'archiveLoopRenderDataAttributesTermsAndLogicFn', 10, 3);
function archiveLoopRenderDataAttributesTermsAndLogicFn($data_attributes, $include_logic, $exclude_logic)
{
    $data_attributes['include-terms-and-logic'] = esc_attr($include_logic);
    $data_attributes['exclude-terms-and-logic'] = esc_attr($exclude_logic);
    return $data_attributes;
}

// PRO: Add published date method to data attributes
add_filter('daf_archiveloop_render_data_attributes_published_date_method', 'archiveLoopRenderDataAttributesPublishedDateMethodFn', 10, 3);
function archiveLoopRenderDataAttributesPublishedDateMethodFn($data_attributes, $method, $custom_day)
{
    $data_attributes['published-date-method'] = esc_attr($method);
    $data_attributes['published-date-custom-day'] = esc_attr($custom_day);
    return $data_attributes;
}

add_filter('daf_postloop_query_published_date_method', 'postLoopQueryPublishedDateMethodFn', 10, 3);
function postLoopQueryPublishedDateMethodFn($args, $method, $custom_day)
{
    
    if (!empty($method) && $method !== 'default') {
        $current_time = current_time('timestamp');
        $today_start = strtotime('today', $current_time);
        $today_end = strtotime('tomorrow', $current_time) - 1;
        
        $date_query = array();
        
        switch ($method) {
            case 'today':
                $date_query = array(
                    'after' => date('Y-m-d 00:00:00', $today_start),
                    'before' => date('Y-m-d 23:59:59', $today_end),
                    'inclusive' => true,
                );
                break;
                
            case 'today_future':
                $date_query = array(
                    'after' => date('Y-m-d 00:00:00', $today_start),
                    'inclusive' => true,
                );
                break;
                
            case 'today_30':
                $past_30_start = strtotime('-30 days', $today_start);
                $date_query = array(
                    'after' => date('Y-m-d 00:00:00', $past_30_start),
                    'before' => date('Y-m-d 23:59:59', $today_end),
                    'inclusive' => true,
                );
                break;
                
            case 'before_today':
                $date_query = array(
                    'before' => date('Y-m-d 00:00:00', $today_start),
                    'inclusive' => false,
                );
                break;
                
            case 'last_week':
                $last_week_start = strtotime('-7 days', $today_start);
                $date_query = array(
                    'after' => date('Y-m-d 00:00:00', $last_week_start),
                    'before' => date('Y-m-d 23:59:59', $today_end),
                    'inclusive' => true,
                );
                break;
                
            case 'past_30':
                $past_30_start = strtotime('-30 days', $today_start);
                $date_query = array(
                    'after' => date('Y-m-d 00:00:00', $past_30_start),
                    'before' => date('Y-m-d 23:59:59', $today_end),
                    'inclusive' => true,
                );
                break;
                
            case 'custom_days':
                $custom_day = intval($custom_day);
                if ($custom_day > 0) {
                    $custom_start = strtotime("-{$custom_day} days", $today_start);
                    $date_query = array(
                        'after' => date('Y-m-d 00:00:00', $custom_start),
                        'before' => date('Y-m-d 23:59:59', $today_end),
                        'inclusive' => true,
                    );
                }
                break;
        }
        
        if (!empty($date_query)) {
            $args['date_query'] = array($date_query);
        }
    }
    return $args;
}

// PRO: Allow 'custom_field' as primary sort order (bypass validation)
add_filter('daf_archiveloop_render_sort_order', 'archiveLoopRenderSortOrderCustomFieldFn', 10, 2);
function archiveLoopRenderSortOrderCustomFieldFn($validated, $raw)
{
    return $raw === 'custom_field' ? 'custom_field' : $validated;
}

// PRO: Allow 'custom_field' as secondary sort order (bypass validation)
add_filter('daf_archiveloop_render_post_secondary_sort_order', 'archiveLoopRenderSecondarySortOrderCustomFieldFn', 10, 2);
function archiveLoopRenderSecondarySortOrderCustomFieldFn($default, $raw)
{
    return $raw === 'custom_field' ? 'custom_field' : $default;
}

// PRO: Add custom field sorting to data attributes
add_filter('daf_archiveloop_render_data_attributes_custom_field_sorting', 'archiveLoopRenderDataAttributesCustomFieldSortingFn', 10, 3);
function archiveLoopRenderDataAttributesCustomFieldSortingFn($data_attributes, $custom_field_meta_key, $custom_field_sort_type)
{
    $data_attributes['custom-field-meta-key'] = esc_attr($custom_field_meta_key);
    $data_attributes['custom-field-sort-type'] = esc_attr($custom_field_sort_type);
    return $data_attributes;
}

// PRO: Add custom field sorting to query args
add_filter('daf_postloop_query_custom_field_sorting', 'postLoopQueryCustomFieldSortingFn', 10, 3);
function postLoopQueryCustomFieldSortingFn($args, $custom_field_meta_key, $custom_field_sort_type)
{
    if (!empty($custom_field_meta_key)) {
        $args['meta_key'] = sanitize_key($custom_field_meta_key);
        
        if ($custom_field_sort_type === 'numeric') {
            $args['orderby'] = 'meta_value_num';
        } else {
            $args['orderby'] = 'meta_value';
        }
    }
    return $args;
}

// Add rating_min to data attributes
add_filter('daf_archiveloop_render_data_attributes_rating_min', 'archiveLoopRenderDataAttributesRatingMinFn', 10, 2);
function archiveLoopRenderDataAttributesRatingMinFn($data_attributes, $rating_min)
{
    $data_attributes['rating-min'] = esc_attr($rating_min);
    return $data_attributes;
}

// Add rating_min filtering to query args
add_filter('daf_postloop_query_rating_min', 'postLoopQueryRatingMinFn', 10, 2);
function postLoopQueryRatingMinFn($args, $rating_min)
{
    if (!empty($rating_min) && $rating_min !== 'all') {
        $rating_min = floatval($rating_min);
        if (!isset($args['meta_query'])) {
            $args['meta_query'] = [];
        }
        $args['meta_query'][] = [
            'key'     => '_wc_average_rating',
            'value'   => $rating_min,
            'compare' => '>=',
            'type'    => 'DECIMAL',
        ];
    }
    return $args;
}

// Add price_range to data attributes
add_filter('daf_archiveloop_render_data_attributes_price_range', 'archiveLoopRenderDataAttributesPriceRangeFn', 10, 3);
function archiveLoopRenderDataAttributesPriceRangeFn($data_attributes, $price_range_min, $price_range_max)
{
    $data_attributes['price-range-min'] = esc_attr($price_range_min);
    $data_attributes['price-range-max'] = esc_attr($price_range_max);
    return $data_attributes;
}

// Add recently_purchased to data attributes
add_filter('daf_archiveloop_render_data_attributes_recently_purchased', 'archiveLoopRenderDataAttributesRecentlyPurchasedFn', 10, 2);
function archiveLoopRenderDataAttributesRecentlyPurchasedFn($data_attributes, $recently_purchased)
{
    $data_attributes['recently-purchased'] = esc_attr($recently_purchased);
    return $data_attributes;
}

// Add recently_purchased_days to data attributes
add_filter('daf_archiveloop_render_data_attributes_recently_purchased_days', 'archiveLoopRenderDataAttributesRecentlyPurchasedDaysFn', 10, 2);
function archiveLoopRenderDataAttributesRecentlyPurchasedDaysFn($data_attributes, $recently_purchased_days)
{
    $data_attributes['recently-purchased-days'] = esc_attr($recently_purchased_days);
    return $data_attributes;
}

// Add recently_purchased filtering to query args
add_filter('daf_postloop_query_recently_purchased', 'postLoopQueryRecentlyPurchasedFn', 10, 4);
function postLoopQueryRecentlyPurchasedFn($args, $recently_purchased, $recently_purchased_days, $post_type_choose)
{
    if (isset($args['_recently_purchased_applied']) && $args['_recently_purchased_applied']) {
        return $args;
    }
    
    if (!empty($recently_purchased) && filter_var($recently_purchased, FILTER_VALIDATE_BOOLEAN)) {
        $is_product_loop = false;
        if (is_array($post_type_choose)) {
            $is_product_loop = in_array('product', $post_type_choose) || in_array('product_variation', $post_type_choose);
        } elseif (is_string($post_type_choose)) {
            $is_product_loop = ($post_type_choose === 'product' || $post_type_choose === 'product_variation');
        }
        
        if (!$is_product_loop) {
            return $args;
        }
        
        if (!class_exists('WooCommerce')) {
            return $args;
        }
        
        $days = absint($recently_purchased_days);
        if ($days <= 0) {
            $days = 30;
        }
        
        $date_after = gmdate('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
        
        $order_args = array(
            'limit'        => -1,
            'status'       => array('wc-completed', 'wc-processing'),
            'date_created' => '>' . $date_after,
            'return'       => 'ids',
        );
        
        $orders = wc_get_orders($order_args);
        
        $product_ids = array();
        
        if (!empty($orders)) {
            $include_variations = is_array($post_type_choose) && in_array('product_variation', $post_type_choose);
            $include_products = is_array($post_type_choose) && in_array('product', $post_type_choose);
            
            foreach ($orders as $order_id) {
                $order = wc_get_order($order_id);
                if (!$order) {
                    continue;
                }
                
                foreach ($order->get_items() as $item) {
                    if ($include_products) {
                        $product_id = $item->get_product_id();
                        if ($product_id) {
                            $product_ids[] = $product_id;
                        }
                    }
                    
                    if ($include_variations) {
                        $variation_id = $item->get_variation_id();
                        if ($variation_id) {
                            $product_ids[] = $variation_id;
                        }
                    }
                }
            }
        }
        
        $product_ids = array_unique($product_ids);
        
        if (empty($product_ids)) {
            $args['post__in'] = array(0);
        } else {
            if (isset($args['post__in']) && !empty($args['post__in'])) {
                $args['post__in'] = array_values(array_intersect($args['post__in'], $product_ids));
            } else {
                $args['post__in'] = $product_ids;
            }
        }
    }
    return $args;
}
