<?php
/**
 *
 * @package Elicus\Modules\BlogExtras;
 */
namespace Elicus\Modules\BlogExtras;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\Controllers\RESTController;
use ET\Builder\Framework\UserRole\UserRole;
use Elicus\Modules\BlogExtras\BlogExtras;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Class BlogExtrasController
 *
 * @package Elicus\Modules\BlogExtras
 */
class BlogExtrasController extends RESTController {

	/**
	 * Return data for the Instagram Module.
	 *
	 * @param WP_REST_Request $request REST request object.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function index( WP_REST_Request $request ): WP_REST_Response {

		$args = array(	
			'layout'                               => $request->get_param('layout'),
			'image_position'                       => $request->get_param('imagePosition'),
			'masonry_layout'                       => $request->get_param('masonryLayout'),
			'masonry_block_extended_image_position'=> $request->get_param('masonryBlockExtendedImagePosition'),
			'slider_layout'                        => $request->get_param('sliderLayout'),
			'slider_block_extended_image_position' => $request->get_param('sliderBlockExtendedImagePosition'),
			'scroll_top_animation'                 => $request->get_param('scrollTopAnimation'),
			'single_post_animation'                => $request->get_param('singlePostAnimation'),
			'use_current_loop'                     => $request->get_param('useCurrentLoop'),
			'taxonomies_relation'                  => $request->get_param('taxonomiesRelation'),
			'show_related_posts'                   => $request->get_param('showRelatedPosts'),
			'related_posts_taxonomies_relation'    => $request->get_param('relatedPostsTaxonomiesRelation'),
			'post_type'                            => $request->get_param('postType'),
			'posts_number'                         => $request->get_param('postsNumber'),
			'offset'                               => $request->get_param('offset'),
			'posts_order'                          => $request->get_param('postsOrder'),
			'posts_order_by'                       => $request->get_param('postsOrderBy'),
			'include_posts'                        => $request->get_param('includePosts'),
			'exclude_posts'                        => $request->get_param('excludePosts'),
			'date_format'                          => $request->get_param('dateFormat'),
			'ignore_sticky_posts'                  => $request->get_param('ignoreStickyPosts'),
			'show_featured_image'                  => $request->get_param('showFeaturedImage'),
			'featured_image_size'                  => $request->get_param('featuredImageSize'),
			'show_social_icons'                    => $request->get_param('showSocialIcons'),
			'show_content'                         => $request->get_param('showContent'),
			'use_manual_excerpt'                   => $request->get_param('useManualExcerpt'),
			'excerpt_length'                       => $request->get_param('excerptLength'),
			'show_author'                          => $request->get_param('showAuthor'),
			'show_date'                            => $request->get_param('showDate'),
			'show_categories'                      => $request->get_param('showCategories'),
			'show_comments'                        => $request->get_param('showComments'),
			'show_read_time'                       => $request->get_param('showReadTime'),
			'read_time_text'                       => $request->get_param('readTimeText'),
			'no_result_text'                       => $request->get_param('noResultText'),
			'category_color_from_terms'            => $request->get_param('categoryColorFromTerms'),
			'category_background_color'			   => $request->get_param('categoryBackgroundColor'),
			'use_filterable_blog'                  => $request->get_param('useFilterableBlog'),
			'filterable_category_order_by'         => $request->get_param('filterableCategoryOrderBy'),
			'filterable_category_order'            => $request->get_param('filterableCategoryOrder'),
			'active_category'                      => $request->get_param('activeCategory'),
			'use_hamburger_category_filter'        => $request->get_param('useHamburgerCategoryFilter'),
			'show_all_posts_link'                  => $request->get_param('showAllPostsLink'),
			'all_posts_text'                       => $request->get_param('allPostsText'),
			'show_read_more'                       => $request->get_param('showReadMore'),
			'use_read_more_button'                 => $request->get_param('useReadMoreButton'),
			'read_more_text'                       => $request->get_param('readMoreText'),
			'post_link_target'					   => $request->get_param('postLinkTarget'),
			'enable_overlay'                       => $request->get_param('enableOverlay'),
			'overlay_icon'                         => $request->get_param('overlayIcon'),
			'show_pagination'                      => $request->get_param('showPagination'),
			'pagination_type'                      => $request->get_param('paginationType'),
			'load_more_text'                       => $request->get_param('loadMoreText'),
			'show_less_text'                       => $request->get_param('showLessText'),
			'use_wp_page_navi'                     => $request->get_param('useWPPageNavi'),
			'next_text'                            => $request->get_param('nextText'),
			'prev_text'                            => $request->get_param('prevText'),
			'slide_effect'                         => $request->get_param('slideEffect'),
			'slides_per_view'                      => $request->get_param('slidesPerView'),
			'slides_per_group'                     => $request->get_param('slidesPerGroup'),
			'space_between_slides'                 => $request->get_param('spaceBetweenSlides'),
			'enable_coverflow_shadow'              => $request->get_param('enableCoverflowShadow'),
			'coverflow_shadow_color'               => $request->get_param('coverflowShadowColor'),
			'coverflow_rotate'                     => $request->get_param('coverflowRotate'),
			'coverflow_depth'                      => $request->get_param('coverflowDepth'),
			'equalize_slides_height'               => $request->get_param('equalizeSlidesHeight'),
			'loop'                                 => $request->get_param('loop'),
			'autoplay'                             => $request->get_param('autoplay'),
			'autoplay_speed'                       => $request->get_param('autoplaySpeed'),
			'pause_on_hover'                       => $request->get_param('pauseOnHover'),
			'transition_duration'                  => $request->get_param('transitionDuration'),
			'show_arrows'                          => $request->get_param('showArrows'),
			'show_dots'                            => $request->get_param('showDots'),
			'dots_style'                           => $request->get_param('dotsStyle'),
			'title_header_level'				   => $request->get_param('titleHeaderLevel'),
			'custom_read_more' 			   		   => $request->get_param('readMoreButtonCustom'),
			'read_more_icon' 			   		   => $request->get_param('readMoreButtonIconDesktop'),
			'read_more_icon_tablet'				   => $request->get_param('readMoreButtonIconTablet'),
            'read_more_icon_phone'				   => $request->get_param('readMoreButtonIconPhone'),
            'custom_load_more' 			   		   => $request->get_param('loadMoreButtonCustom'),
            'load_more_icon' 			   		   => $request->get_param('loadMoreButtonIconDesktop'),
			'load_more_icon_tablet'				   => $request->get_param('loadMoreButtonIconTablet'),
            'load_more_icon_phone'				   => $request->get_param('loadMoreButtonIconPhone'),
		);

		$taxonomies = self::get_taxonomies( $request, 'processed_attrs' );
		$args 		= array_merge( $args, $taxonomies );
		$data 		= BlogExtras::render_content( $args );

		$response = [
			'data' => $data,
		];

		return self::response_success( $response );
	}

	/**
	 * Index action arguments.
	 *
	 * Endpoint arguments as used in `register_rest_route()`.
	 *
	 * @return array
	 */
	public static function index_args(): array {
		$args = array_merge(
			[
				'layout' => [
				    'type'              => 'string',
				    'default'           => 'grid_extended',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'imagePosition' => [
				    'type'              => 'string',
				    'default'           => 'top',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'masonryLayout' => [
				    'type'              => 'string',
				    'default'           => 'vertical_grid',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'masonryBlockExtendedImagePosition' => [
				    'type'              => 'string',
				    'default'           => 'top',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'sliderLayout' => [
				    'type'              => 'string',
				    'default'           => 'background_cover',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'sliderBlockExtendedImagePosition' => [
				    'type'              => 'string',
				    'default'           => 'top',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'scrollTopAnimation' => [
				    'type'              => 'string',
				    'default'           => 'on|on|on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'singlePostAnimation' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'useCurrentLoop' => [
				    'type'              => 'string',
				    'default'           => '-1',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'taxonomiesRelation' => [
				    'type'              => 'string',
				    'default'           => 'OR',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showRelatedPosts' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'relatedPostsTaxonomiesRelation' => [
				    'type'              => 'string',
				    'default'           => 'OR',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'postType' => [
				    'type'              => 'string',
				    'default'           => 'post',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'postsNumber' => [
				    'type'              => 'string',
				    'default'           => '10',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'offset' => [
				    'type'              => 'string',
				    'default'           => '0',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'postsOrder' => [
				    'type'              => 'string',
				    'default'           => 'DESC',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'postsOrderBy' => [
				    'type'              => 'string',
				    'default'           => 'date',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'includePosts' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'excludePosts' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'dateFormat' => [
				    'type'              => 'string',
				    'default'           => 'M j, Y',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'ignoreStickyPosts' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showFeaturedImage' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'featuredImageSize' => [
				    'type'              => 'string',
				    'default'           => 'large',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showSocialIcons' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showContent' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'useManualExcerpt' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'excerptLength' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showAuthor' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showDate' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showCategories' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showComments' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showReadTime' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'readTimeText' => [
				    'type'              => 'string',
				    'default'           => 'min read',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'noResultText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'postLinkTarget' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'categoryColorFromTerms' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'categoryBackgroundColor' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'useFilterableBlog' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'filterableCategoryOrderBy' => [
				    'type'              => 'string',
				    'default'           => 'date',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'filterableCategoryOrder' => [
				    'type'              => 'string',
				    'default'           => 'ASC',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'activeCategory' => [
				    'type'              => 'string',
				    'default'           => 'all',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'useHamburgerCategoryFilter' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showAllPostsLink' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'allPostsText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showReadMore' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'useReadMoreButton' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'readMoreText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'enableOverlay' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'overlayIcon' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showPagination' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'paginationType' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'loadMoreText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showLessText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'useWPPageNavi' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'nextText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'prevText' => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'slideEffect' => [
				    'type'              => 'string',
				    'default'           => 'slide',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'slidesPerView' => [
				    'type'              => 'string',
				    'default'           => '4',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'slidesPerGroup' => [
				    'type'              => 'string',
				    'default'           => '1',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'spaceBetweenSlides' => [
				    'type'              => 'string',
				    'default'           => '20px',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'enableCoverflowShadow' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'coverflowShadowColor' => [
				    'type'              => 'string',
				    'default'           => '#ccc',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'coverflowRotate' => [
				    'type'              => 'string',
				    'default'           => '40',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'coverflowDepth' => [
				    'type'              => 'string',
				    'default'           => '100',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'equalizeSlidesHeight' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'loop' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'autoplay' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'autoplaySpeed' => [
				    'type'              => 'string',
				    'default'           => '3000',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'pauseOnHover' => [
				    'type'              => 'string',
				    'default'           => 'on',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'transitionDuration' => [
				    'type'              => 'string',
				    'default'           => '1000',
				    'sanitize_callback' => function( $value ) {
				        return intval( $value );
				    },
				],
				'showArrows' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'showDots' => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				'dotsStyle' => [
				    'type'              => 'string',
				    'default'           => 'solid_dot',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"titleHeaderLevel" => [
				    'type'              => 'string',
				    'default'           => 'h2',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"readMoreButtonCustom" => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"readMoreButtonIconDesktop" => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"readMoreButtonIconTablet" => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"readMoreButtonIconPhone" => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"loadMoreButtonCustom" => [
				    'type'              => 'string',
				    'default'           => 'off',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"loadMoreButtonIconDesktop" => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"loadMoreButtonIconTablet" => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
				"loadMoreButtonIconPhone" => [
				    'type'              => 'string',
				    'default'           => '',
				    'sanitize_callback' => function( $value ) {
				        return sanitize_text_field( $value );
				    },
				],
			],
			self::get_taxonomies( null, 'attrs_schema' )
		);

		return $args;
	}

	/**
	 * Index action permission.
	 *
	 * Endpoint permission callback as used in `register_rest_route()`.
	 *
	 * @return bool
	 */
	public static function index_permission(): bool {
		return true;
	}


	public static function get_taxonomies( $request = null, $return = 'processed_attrs' ) {
		$custom_taxonomies = get_taxonomies(
	        array(
	            'public'   => true,
	            '_builtin' => false,
	        )
	    );

	    $taxonomies = array(
	        'include_category' => 'includeTaxCategory',
	        'include_post_tag' => 'includeTaxPostTag',
	    );

	    $filtered_taxonomies = json_decode( ELICUS_BLOG_FILTERED_TAXONOMIES );

	    foreach( $custom_taxonomies as $slug ) {
	        if ( ! in_array( $slug, $filtered_taxonomies, true ) ) {
		        $camel 						= self::slug_to_camel_case( $slug );
		        $final_key 					= 'includeTax' . ucfirst( $camel );
		        $final_slug 				= 'include_' . str_replace( '-', '_', $slug );
		        $taxonomies[$final_slug] 	= $final_key;
	        }
	    }

	    if ( 'processed_attrs' === $return && $request ) {
	    	return array_combine(
			    array_keys($taxonomies), // original taxonomy slugs as keys
			    array_map(function($param_key) use ($request) {
			        return $request->get_param($param_key);
			    }, array_values($taxonomies)) // attr names as values
			);
	    }

	    if ( 'attrs_schema' === $return ) {
	    	return array_reduce(
			    $taxonomies,
			    function( $carry, $param_key ) {
			        $carry[ $param_key ] = [
			            'type'              => 'string',
			            'default'           => '',
			            'sanitize_callback' => function( $value, $request, $param ) {
			                return sanitize_text_field( $value );
			            },
			        ];
			        return $carry;
			    },
			    []
			);
	    }

	    return $taxonomies;
	}

	public static function slug_to_camel_case( $string ) {
	    return lcfirst( str_replace(' ', '', ucwords( str_replace( ['-', '_'], ' ', $string) ) ) );
	}
}
