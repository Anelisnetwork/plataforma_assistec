<?php
namespace Elicus\Modules\BlogExtras\BlogExtrasTraits;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}

use Elicus\Modules\BlogExtras\BlogExtras;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\IconLibrary\IconFont\Utils;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Layout\Components\DynamicData\DynamicData;

trait RenderCallbackTrait {
    public static function render_callback( $attrs, $content, $block, $elements ) {
        
        $args = array_merge(
            array(
                'layout'                                => $attrs['module']['advanced']['layout']['desktop']['value'] ?? 'grid_extended',
                'block_extended_overlay'                => $attrs['module']['advanced']['blockExtendedOverlay']['desktop']['value'] ?? '',
                'image_position'                        => $attrs['module']['advanced']['imagePosition']['desktop']['value'] ?? 'top',
                'masonry_layout'                        => $attrs['module']['advanced']['masonryLayout']['desktop']['value'] ?? 'vertical_grid',
                'masonry_block_extended_image_position' => $attrs['module']['advanced']['masonryBlockExtendedImagePosition']['desktop']['value'] ?? 'top',
                'slider_layout'                         => $attrs['module']['advanced']['sliderLayout']['desktop']['value'] ?? 'background_cover',
                'slider_block_extended_image_position'  => $attrs['module']['advanced']['sliderBlockExtendedImagePosition']['desktop']['value'] ?? 'top',
                'scroll_top_animation'                  => $attrs['module']['advanced']['scrollTopAnimation']['desktop']['value'] ?? ["ajax_load_more","numbered_pagination","filterable_categories"],
                'single_post_animation'                 => $attrs['module']['advanced']['singlePostAnimation']['desktop']['value'] ?? 'off',
                'use_current_loop'                      => $attrs['posts']['advanced']['useCurrentLoop']['desktop']['value'] ?? '-1',
                'taxonomies_relation'                   => $attrs['posts']['advanced']['taxonomiesRelation']['desktop']['value'] ?? 'OR',
                'show_related_posts'                    => $attrs['posts']['advanced']['showRelatedPosts']['desktop']['value'] ?? 'off',
                'related_posts_taxonomies_relation'     => $attrs['posts']['advanced']['relatedPostsTaxonomiesRelation']['desktop']['value'] ?? 'OR',
                'post_type'                             => $attrs['posts']['advanced']['postType']['desktop']['value'] ?? 'post',
                'posts_number'                          => $attrs['posts']['advanced']['postsNumber']['desktop']['value'] ?? '10',
                'offset'                                => $attrs['posts']['advanced']['offset']['desktop']['value'] ?? '0',
                'posts_order'                           => $attrs['posts']['advanced']['order']['desktop']['value'] ?? 'DESC',
                'posts_order_by'                        => $attrs['posts']['advanced']['orderBy']['desktop']['value'] ?? 'date',
                'include_posts'                         => $attrs['posts']['advanced']['includePosts']['desktop']['value'] ?? '',
                'exclude_posts'                         => $attrs['posts']['advanced']['excludePosts']['desktop']['value'] ?? '',
                'date_format'                           => $attrs['posts']['advanced']['dateFormat']['desktop']['value'] ?? 'M j, Y',
                'ignore_sticky_posts'                   => $attrs['posts']['advanced']['ignoreStickyPosts']['desktop']['value'] ?? 'off',
                'show_featured_image'                   => $attrs['posts']['advanced']['showFeaturedImage']['desktop']['value'] ?? 'on',
                'featured_image_size'                   => $attrs['posts']['advanced']['featuredImageSize']['desktop']['value'] ?? 'large',
                'show_social_icons'                     => $attrs['posts']['advanced']['showSocialIcons']['desktop']['value'] ?? '',
                'show_content'                          => $attrs['posts']['advanced']['showContent']['desktop']['value'] ?? 'off',
                'use_manual_excerpt'                    => $attrs['posts']['advanced']['useManualExcerpt']['desktop']['value'] ?? 'on',
                'excerpt_length'                        => $attrs['posts']['advanced']['excerptLength']['desktop']['value'] ?? '',
                'show_author'                           => $attrs['posts']['advanced']['showAuthor']['desktop']['value'] ?? 'on',
                'show_date'                             => $attrs['posts']['advanced']['showDate']['desktop']['value'] ?? 'on',
                'show_categories'                       => $attrs['posts']['advanced']['showCategories']['desktop']['value'] ?? 'on',
                'show_comments'                         => $attrs['posts']['advanced']['showComments']['desktop']['value'] ?? 'on',
                'show_read_time'                        => $attrs['posts']['advanced']['showReadTime']['desktop']['value'] ?? 'off',
                'read_time_text'                        => $attrs['posts']['advanced']['readTimeText']['desktop']['value'] ?? 'min read',
                'no_result_text'                        => $attrs['posts']['advanced']['noResultText']['desktop']['value'] ?? '',
                'post_link_target'                      => $attrs['posts']['advanced']['linkTarget']['desktop']['value'] ?? 'off',
                'category_color_from_terms'             => $attrs['category']['advanced']['colorFromTerms']['desktop']['value'] ?? 'off',
                'category_background_color'             => $attrs['category']['advanced']['color']['desktop']['value']['backgroundColor'] ?? '',
                'use_filterable_blog'                   => $attrs['filterableCategory']['advanced']['useFilterableBlog']['desktop']['value'] ?? 'off',
                'filterable_category_order_by'          => $attrs['filterableCategory']['advanced']['orderBy']['desktop']['value'] ?? 'date',
                'filterable_category_order'             => $attrs['filterableCategory']['advanced']['order']['desktop']['value'] ?? 'ASC',
                'active_category'                       => $attrs['filterableCategory']['advanced']['activeCategory']['desktop']['value'] ?? 'all',
                'use_hamburger_category_filter'         => $attrs['filterableCategory']['advanced']['useHamburgerCategoryFilter']['desktop']['value'] ?? 'on',
                'show_all_posts_link'                   => $attrs['filterableCategory']['advanced']['showAllPostsLink']['desktop']['value'] ?? 'off',
                'all_posts_text'                        => $attrs['filterableCategory']['advanced']['allPostsText']['desktop']['value'] ?? '',
                'show_read_more'                        => $attrs['readMore']['advanced']['show']['desktop']['value'] ?? 'on',
                'use_read_more_button'                  => $attrs['readMore']['advanced']['useReadMoreButton']['desktop']['value'] ?? 'off',
                'read_more_text'                        => $attrs['readMore']['advanced']['text']['desktop']['value'] ?? '',
                'enable_overlay'                        => $attrs['overlay']['advanced']['enable']['desktop']['value'] ?? 'off',
                'overlay_icon'                          => $attrs['overlay']['advanced']['overlayIcon']['desktop']['value'] ?? '',
                'show_pagination'                       => $attrs['pagination']['advanced']['show']['desktop']['value'] ?? 'off',
                'pagination_type'                       => $attrs['pagination']['advanced']['type']['desktop']['value'] ?? 'on',
                'load_more_text'                        => $attrs['pagination']['advanced']['loadMoreText']['desktop']['value'] ?? '',
                'show_less_text'                        => $attrs['pagination']['advanced']['showLessText']['desktop']['value'] ?? '',
                'use_wp_page_navi'                      => $attrs['pagination']['advanced']['useWPPageNavi']['desktop']['value'] ?? '',
                'next_text'                             => $attrs['pagination']['advanced']['nextText']['desktop']['value'] ?? '',
                'prev_text'                             => $attrs['pagination']['advanced']['prevText']['desktop']['value'] ?? '',
                'slide_effect'                          => $attrs['slider']['advanced']['slideEffect']['desktop']['value'] ?? 'slide',
                'slides_per_view'                       => $attrs['slider']['advanced']['slidesPerView']['desktop']['value'] ?? '2',
                'slides_per_group'                      => $attrs['slider']['advanced']['slidesPerGroup']['desktop']['value'] ?? '1',
                'space_between_slides'                  => $attrs['slider']['advanced']['spaceBetweenSlides']['desktop']['value'] ?? '20px',
                'enable_coverflow_shadow'               => $attrs['slider']['advanced']['enableCoverflowShadow']['desktop']['value'] ?? 'off',
                'coverflow_shadow_color'                => $attrs['slider']['advanced']['coverflowShadowColor']['desktop']['value'] ?? '#ccc',
                'coverflow_rotate'                      => $attrs['slider']['advanced']['coverflowRotate']['desktop']['value'] ?? '40',
                'coverflow_depth'                       => $attrs['slider']['advanced']['coverflowDepth']['desktop']['value'] ?? '100',
                'equalize_slides_height'                => $attrs['slider']['advanced']['equalizeSlidesHeight']['desktop']['value'] ?? 'off',
                'loop'                                  => $attrs['slider']['advanced']['loop']['desktop']['value'] ?? 'off',
                'autoplay'                              => $attrs['slider']['advanced']['autoplay']['desktop']['value'] ?? 'on',
                'autoplay_speed'                        => $attrs['slider']['advanced']['autoplaySpeed']['desktop']['value'] ?? '3000',
                'pause_on_hover'                        => $attrs['slider']['advanced']['pauseOnHover']['desktop']['value'] ?? 'on',
                'transition_duration'                   => $attrs['slider']['advanced']['transitionDuration']['desktop']['value'] ?? '1000',
                'show_arrows'                           => $attrs['arrows']['advanced']['show']['desktop']['value'] ?? 'off',
                'show_dots'                             => $attrs['dots']['advanced']['show']['desktop']['value'] ?? 'off',
                'dots_style'                            => $attrs['dots']['advanced']['style']['desktop']['value'] ?? 'solid_dot',
                'title_header_level'                    => $attrs['title']['decoration']['font']['font']['desktop']['value']['headingLevel'] ?? 'h2',
            ),
            self::get_custom_taxonomies( $attrs )
        );

        $read_more_desktop      = $attrs['readMore']['decoration']['button']['desktop']['value'] ?? [];
        $read_more_tablet       = $attrs['readMore']['decoration']['button']['tablet']['value'] ?? [];
        $read_more_phone        = $attrs['readMore']['decoration']['button']['phone']['value'] ?? [];
        $read_more_icon         = ! empty( $read_more_desktop['icon']['settings'] ) ? Utils::process_font_icon( $read_more_desktop['icon']['settings'] ) : '';
        $read_more_icon_tablet  = ! empty( $read_more_tablet['icon']['settings'] ) ? Utils::process_font_icon( $read_more_tablet['icon']['settings'] ) : '';
        $read_more_icon_phone   = ! empty( $read_more_phone['icon']['settings'] ) ? Utils::process_font_icon( $read_more_phone['icon']['settings'] ) : '';

        $load_more_desktop      = $attrs['loadMore']['decoration']['button']['desktop']['value'] ?? [];
        $load_more_tablet       = $attrs['loadMore']['decoration']['button']['tablet']['value'] ?? [];
        $load_more_phone        = $attrs['loadMore']['decoration']['button']['phone']['value'] ?? [];
        $load_more_icon         = ! empty( $load_more_desktop['icon']['settings'] ) ? Utils::process_font_icon( $load_more_desktop['icon']['settings'] ) : '';
        $load_more_icon_tablet  = ! empty( $load_more_tablet['icon']['settings'] ) ? Utils::process_font_icon( $load_more_tablet['icon']['settings'] ) : '';
        $load_more_icon_phone   = ! empty( $load_more_phone['icon']['settings'] ) ? Utils::process_font_icon( $load_more_phone['icon']['settings'] ) : '';

        $args['custom_read_more']       = $attrs['readMore']['decoration']['button']['desktop']['value']['enable'] ?? 'off';
        $args['read_more_icon']         = $read_more_icon;
        $args['read_more_icon_tablet']  = $read_more_icon_tablet;
        $args['read_more_icon_phone']   = $read_more_icon_phone;

        $args['custom_load_more']       = $attrs['loadMore']['decoration']['button']['desktop']['value']['enable'] ?? 'off';
        $args['load_more_icon']         = $load_more_icon;
        $args['load_more_icon_tablet']  = $load_more_icon_tablet;
        $args['load_more_icon_phone']   = $load_more_icon_phone;

        $args['overlay_icon'] = Utils::process_font_icon( $args['overlay_icon'] );
        $response = BlogExtras::render_content( $args, $elements );

        if ( 'slider' === $args['layout'] ) {
            $slider_attrs = self::get_slider_data_attrs( $attrs );
        } else {
            $slider_attrs = array('');
        }

        $scroll_top_animation = array(
            'data-scroll_top_animation' => implode(',', $args['scroll_top_animation'] )
        );

        $output = HTMLUtility::render( [
            'tag'               => 'div',
            'attributes'        => array_merge( [
                'class' => 'et_pb_posts et_pb_bg_layout_light',
            ], $slider_attrs, $scroll_top_animation ),
            'children'          => $response['posts'],
            'childrenSanitizer' => 'et_core_esc_previously',
        ] );

        $parent = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );

        return Module::render(
            [
                // FE only.
                'orderIndex'          => $block->parsed_block['orderIndex'],
                'storeInstance'       => $block->parsed_block['storeInstance'],

                // VB equivalent.
                'attrs'               => $attrs,
                'elements'            => $elements,
                'id'                  => $block->parsed_block['id'],
                'moduleClassName'     => '',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => [ BlogExtras::class, 'module_classnames' ],
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => [ BlogExtras::class, 'module_styles' ],
                'scriptDataComponent' => [ BlogExtras::class, 'module_script_data' ],
                'parentAttrs'         => $parent->attrs ?? [],
                'parentId'            => $parent->id ?? '',
                'parentName'          => $parent->blockName ?? '',
                'children'            => $elements->style_components(
                    [
                        'attrName' => 'module',
                    ]
                ) . $output,
            ]
        );
    }

    public static function get_slider_data_attrs( $attrs ) {
        $args = array(
            'slides_per_view' => array(
                'desktop' => $attrs['slider']['advanced']['slidesPerView']['desktop']['value'] ?? '2',
                'tablet'  => $attrs['slider']['advanced']['slidesPerView']['tablet']['value'] ?? '',
                'phone'   => $attrs['slider']['advanced']['slidesPerView']['phone']['value'] ?? '',
            ),
            'slides_per_group' => array(
                'desktop' => $attrs['slider']['advanced']['slidesPerGroup']['desktop']['value'] ?? '1',
                'tablet'  => $attrs['slider']['advanced']['slidesPerGroup']['tablet']['value'] ?? '',
                'phone'   => $attrs['slider']['advanced']['slidesPerGroup']['phone']['value'] ?? '',
            ),
            'space_between_slides' => array(
                'desktop' => $attrs['slider']['advanced']['spaceBetweenSlides']['desktop']['value'] ?? '20px',
                'tablet'  => $attrs['slider']['advanced']['spaceBetweenSlides']['tablet']['value'] ?? '',
                'phone'   => $attrs['slider']['advanced']['spaceBetweenSlides']['phone']['value'] ?? '',
            ),
            'slide_effect'            => $attrs['slider']['advanced']['slideEffect']['desktop']['value'] ?? 'slide',
            'enable_coverflow_shadow' => $attrs['slider']['advanced']['enableCoverflowShadow']['desktop']['value'] ?? 'off',
            'coverflow_shadow_color'  => $attrs['slider']['advanced']['coverflowShadowColor']['desktop']['value'] ?? '#ccc',
            'coverflow_rotate'        => $attrs['slider']['advanced']['coverflowRotate']['desktop']['value'] ?? '40',
            'coverflow_depth'         => $attrs['slider']['advanced']['coverflowDepth']['desktop']['value'] ?? '100',
            'equalize_slides_height'  => $attrs['slider']['advanced']['equalizeSlidesHeight']['desktop']['value'] ?? 'off',
            'loop'                    => $attrs['slider']['advanced']['loop']['desktop']['value'] ?? 'off',
            'autoplay'                => $attrs['slider']['advanced']['autoplay']['desktop']['value'] ?? 'on',
            'autoplay_speed'          => $attrs['slider']['advanced']['autoplaySpeed']['desktop']['value'] ?? '3000',
            'pause_on_hover'          => $attrs['slider']['advanced']['pauseOnHover']['desktop']['value'] ?? 'on',
            'transition_duration'     => $attrs['slider']['advanced']['transitionDuration']['desktop']['value'] ?? '1000',
            'show_arrows'             => $attrs['arrows']['advanced']['show']['desktop']['value'] ?? 'off',
            'show_dots'               => $attrs['dots']['advanced']['show']['desktop']['value'] ?? 'off',
            'dots_style'              => $attrs['dots']['advanced']['style']['desktop']['value'] ?? 'solid_dot',
        );

        $per_view_desktop = $args['slides_per_view']['desktop'];
        $per_view_tablet  = ! empty( $args['slides_per_view']['tablet'] )
            ? $args['slides_per_view']['tablet']
            : $per_view_desktop;
        $per_view_phone   = ! empty( $args['slides_per_view']['phone'] )
            ? $args['slides_per_view']['phone']
            : $per_view_tablet;

        $per_group_desktop = $args['slides_per_group']['desktop'];
        $per_group_tablet  = ! empty( $args['slides_per_group']['tablet'] )
            ? $args['slides_per_group']['tablet']
            : $per_group_desktop;
        $per_group_phone   = ! empty( $args['slides_per_group']['phone'] )
            ? $args['slides_per_group']['phone']
            : $per_group_tablet;

        $space_desktop = $args['space_between_slides']['desktop'];
        $space_tablet  = ! empty( $args['space_between_slides']['tablet'] )
            ? $args['space_between_slides']['tablet']
            : $space_desktop;
        $space_phone   = ! empty( $args['space_between_slides']['phone'] )
            ? $args['space_between_slides']['phone']
            : $space_tablet;

        return array(
            'data-slide_effect'            => $args['slide_effect'],
            'data-enable_coverflow_shadow' => $args['enable_coverflow_shadow'],
            'data-coverflow_shadow_color'  => $args['coverflow_shadow_color'],
            'data-coverflow_rotate'        => $args['coverflow_rotate'],
            'data-coverflow_depth'         => $args['coverflow_depth'],
            'data-equalize_slides_height'  => $args['equalize_slides_height'],

            'data-show_arrow'              => $args['show_arrows'],
            'data-show_control_dot'        => $args['show_dots'],
            'data-dots_style'              => $args['dots_style'],

            'data-slider_loop'             => $args['loop'],
            'data-autoplay'                => $args['autoplay'],
            'data-autoplay_speed'          => $args['autoplay_speed'],
            'data-transition_duration'     => $args['transition_duration'],
            'data-pause_on_hover'          => $args['pause_on_hover'],

            'data-per_view'                    => $per_view_desktop,
            'data-per_view_tablet'             => $per_view_tablet,
            'data-per_view_phone'              => $per_view_phone,

            'data-per_group'                   => $per_group_desktop,
            'data-per_group_tablet'            => $per_group_tablet,
            'data-per_group_phone'             => $per_group_phone,

            'data-space_between_slides'        => $space_desktop,
            'data-space_between_slides_tablet' => $space_tablet,
            'data-space_between_slides_phone'  => $space_phone,
        );
    }

    public static function get_custom_taxonomies( $attrs ) {
        $custom_taxonomies = get_taxonomies(
            array(
                'public'   => true,
                '_builtin' => false,
            )
        );

        $include_category   = isset( $attrs['posts']['advanced']['includeTaxCategory']['desktop']['value'] ) ? $attrs['posts']['advanced']['includeTaxCategory']['desktop']['value'] : '';
        $include_post_tag   = isset( $attrs['posts']['advanced']['includeTaxPostTag']['desktop']['value'] ) ? $attrs['posts']['advanced']['includeTaxPostTag']['desktop']['value'] : '';
        $taxonomies = array(
            'include_category' => is_array( $include_category ) ? implode(',', $include_category ) : '',
            'include_post_tag' => is_array( $include_post_tag ) ? implode(',', $include_post_tag ) : '',
        );

        $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );

        foreach( $custom_taxonomies as $slug ) {
            if ( ! in_array( $slug, $filtered_taxonomies, true ) ) {
                $final_slug = 'include_' . str_replace( '-', '_', $slug );
                $tax_string = 'include_tax_' . str_replace( '-', '_', $slug );
                $attr       = lcfirst( str_replace(' ', '', ucwords( str_replace( '_', ' ', $tax_string) ) ) );
                $attr_value = isset( $attrs['posts']['advanced'][$attr]['desktop']['value'] ) ? $attrs['posts']['advanced'][$attr]['desktop']['value'] : 'does_not_exist';
                if ( 'does_not_exist' !== $attr_value ) {
                    $taxonomies[$final_slug] = is_array( $attr_value ) ? implode(',', $attr_value ) : '';
                }
            }
        }

        return $taxonomies;
    }
}
