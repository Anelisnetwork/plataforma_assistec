<?php
namespace Elicus\Modules\BlogExtras\BlogExtrasTraits;

if ( ! defined( 'ABSPATH' ) ) {
  die( 'Direct access forbidden.' );
}

use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Framework\Utility\Conditions;
use \WP_Query;

trait RenderContentTrait {

	public static function render_content( $attrs = array(), $elements = array() ) {

        $defaults = array_merge(
        	array(
	        	'layout'                               => 'grid_extended',
	        	'image_position'                       => 'top',
	        	'block_extended_overlay'               => '',
	        	'masonry_layout'                       => 'vertical_grid',
	        	'masonry_block_extended_image_position'=> 'top',
	        	'slider_layout'                        => 'background_cover',
	        	'slider_block_extended_image_position' => 'top',
	        	'scroll_top_animation'                 => ["ajax_load_more","numbered_pagination","filterable_categories"],
	        	'single_post_animation'                => 'off',
	        	'use_current_loop'                     => '-1',
	        	'taxonomies_relation'                  => 'OR',
	        	'show_related_posts'                   => 'off',
	        	'related_posts_taxonomies_relation'    => 'OR',
	        	'post_type'                            => 'post',
	        	'posts_number'                         => '10',
	        	'offset'                               => '0',
	        	'posts_order'                          => 'DESC',
	        	'posts_order_by'                       => 'date',
	        	'include_posts'                        => '',
	        	'exclude_posts'                        => '',
	        	'date_format'                          => 'M j, Y',
	        	'ignore_sticky_posts'                  => 'off',
	        	'show_featured_image'                  => 'on',
	        	'featured_image_size'                  => 'large',
	        	'show_social_icons'                    => '',
	        	'show_content'                         => 'off',
	        	'use_manual_excerpt'                   => 'on',
	        	'excerpt_length'                       => '',
	        	'show_author'                          => 'on',
	        	'show_date'                            => 'on',
	        	'show_categories'                      => 'on',
	        	'show_comments'                        => 'on',
	        	'show_read_time'                       => 'off',
	        	'read_time_text'                       => 'min read',
	        	'no_result_text'                       => '',
	        	'post_link_target'					   => 'off',
	        	'category_color_from_terms'            => 'off',
	        	'category_background_color'			   => '',
	        	'use_filterable_blog'                  => 'off',
	        	'filterable_category_orderby'          => 'date',
	        	'filterable_category_order'            => 'ASC',
	        	'active_category'                      => 'all',
	        	'use_hamburger_category_filter'        => 'on',
	        	'show_all_posts_link'                  => 'off',
	        	'all_posts_text'                       => '',
	        	'show_read_more'                       => 'on',
	        	'use_read_more_button'                 => 'off',
	        	'read_more_text'                       => '',
	        	'enable_overlay'                       => 'off',
	        	'overlay_icon'                         => '',
	        	'show_pagination'                      => 'off',
	        	'pagination_type'                      => 'on',
	        	'load_more_text'                       => '',
	        	'show_less_text'                       => '',
	        	'use_wp_page_navi'                     => '',
	        	'next_text'                            => '',
	        	'prev_text'                            => '',
	        	'slide_effect'                         => 'slide',
	        	'slides_per_view'                      => '2',
	        	'slides_per_group'                     => '1',
	        	'space_between_slides'                 => '20px',
	        	'enable_coverflow_shadow'              => 'off',
	        	'coverflow_shadow_color'               => '#ccc',
	        	'coverflow_rotate'                     => '40',
	        	'coverflow_depth'                      => '100',
	        	'equalize_slides_height'               => 'off',
	        	'loop'                                 => 'off',
	        	'autoplay'                             => 'on',
	        	'autoplay_speed'                       => '3000',
	        	'pause_on_hover'                       => 'on',
	        	'transition_duration'                  => '1000',
	        	'show_arrows'                          => 'off',
	        	'show_dots'                            => 'off',
	        	'dots_style'                           => 'solid_dot',
	        	'title_header_level'				   => 'h2',
	        	'custom_read_more'					   => 'off',
	        	'read_more_icon'			   		   => '',
	        	'read_more_icon_tablet'			   	   => '',
	        	'read_more_icon_phone'			   	   => '',
	        	'custom_load_more'					   => 'off',
	        	'load_more_icon'			   		   => '',
	        	'load_more_icon_tablet'			   	   => '',
	        	'load_more_icon_phone'			   	   => '',
			),
			self::get_taxonomies_default_values()
		);

		$attrs = wp_parse_args( $attrs, $defaults );
		
		foreach ( $defaults as $key => $default ) {
			${$key} = sanitize_text_field( et_()->array_get( $attrs, $key, $default ) );
		}

		$processed_header_level = et_pb_process_header_level( $title_header_level, 'h2' );
		$processed_header_level = esc_html( $processed_header_level );
		$animation = 'off';
		

		$masonry 		= false;
		$masonry_class	= '';
		$is_slider 		= false;

		if ( 'masonry' === $layout ) {
			$masonry 		= true;
			$layout 		= $masonry_layout;
			$masonry_class	= 'el-masonry';
		} else if ( 'slider' === $layout ) {
			$is_slider 	= true;
			$layout 	= $slider_layout;
		}

		if ( $masonry && 'block_extended' === $layout ) {
			$image_position = $masonry_block_extended_image_position;
		}

		if ( $is_slider && 'block_extended' === $layout ) {
			$image_position = $slider_block_extended_image_position;
		}

		if ( 'on' === $enable_overlay ) {
			$data_icon = '' !== $overlay_icon
				? sprintf(
					' data-icon="%1$s"',
					esc_attr( et_pb_process_font_icon( $overlay_icon ) )
				)
				: '';

			$overlay_output = sprintf(
				'<span class="et_overlay%1$s"%2$s></span>',
				( '' !== $overlay_icon ? ' et_pb_inline_icon' : '' ),
				$data_icon
			);
		}

		if ( 'on' !== $show_content ) {
			if ( 'classic' === $layout ) {
				$excerpt_length = ( '' === $excerpt_length ) ? 600 : intval( $excerpt_length );
			} else {
				$excerpt_length = ( '' === $excerpt_length ) ? 270 : intval( $excerpt_length );
			}
		}

		if ( 'on' === $show_read_more ) {
			$read_more_text = ( ! isset( $read_more_text ) || '' === $read_more_text ) ?
			esc_html__( 'Read More', 'divi-blog-extras' ) :
			sprintf(
				esc_html__( '%s', 'divi-blog-extras' ),
				esc_html( $read_more_text )
			);
		}

		if ( 'on' === $show_pagination && 'on' === $pagination_type && ! $is_slider ) {
			$load_more_text = '' === $load_more_text ?
			esc_html__( 'Load More', 'divi-blog-extras' ) :
			sprintf(
				esc_html__( '%s', 'divi-blog-extras' ),
				esc_html( $load_more_text )
			);

			$show_less_text = '' === $show_less_text ?
			esc_html__( 'Show Few', 'divi-blog-extras' ) :
			sprintf(
				esc_html__( '%s', 'divi-blog-extras' ),
				esc_html( $show_less_text )
			);
		}

		if ( 'on' === $show_pagination && 'off' === $pagination_type && ! $is_slider ) {
			$prev_text = '' === $prev_text ?
			esc_html__( '« Previous', 'divi-blog-extras' ) :
			sprintf(
				esc_html__( '%s', 'divi-blog-extras' ),
				esc_html( $prev_text )
			);

			$next_text = '' === $next_text ?
			esc_html__( 'Next »', 'divi-blog-extras' ) :
			sprintf(
				esc_html__( '%s', 'divi-blog-extras' ),
				esc_html( $next_text )
			);
		}

		if ( 'on' === $show_read_time ) {
			$read_time_text = '' === $read_time_text ?
			esc_html__( 'min read', 'divi-blog-extras' ) :
			sprintf(
				esc_html__( '%s', 'divi-blog-extras' ),
				esc_html( $read_time_text )
			);
		}

		if ( 'on' === $show_all_posts_link ) {
            $all_posts_text = '' === $all_posts_text ?
            esc_html__( 'All', 'divi-blog-extras' ) :
            sprintf(
                esc_html__( '%s', 'divi-blog-extras' ),
                esc_html( $all_posts_text )
            );
        } else {
        	$all_posts_text = '';
        }

		$overlay_class = 'on' === $enable_overlay ? ' et_pb_has_overlay' : '';

		$posts_number = 0 === intval( $posts_number ) ? 10 : intval( $posts_number );

		$args = array(
			'post_type'      => sanitize_text_field( $post_type ),
			'posts_per_page' => intval( $posts_number ),
			'post_status'    => 'publish',
			'offset'         => intval( $offset ),
			'orderby'        => sanitize_text_field( $posts_order_by ),
			'order'          => sanitize_text_field( $posts_order ),
		);

		if ( is_user_logged_in() ) {
			$args['post_status'] = array( 'publish', 'private' );
		}

		if ( 'on' === $ignore_sticky_posts ) {
			$args['ignore_sticky_posts'] = true;
		}

		if ( ( is_category() || is_tax() ) && in_array( $use_current_loop, array( '-1', 'on' ), true ) ) {
			$object = get_queried_object();
			if ( isset( $object->taxonomy ) ) {
			    $taxonomy   = $object->taxonomy;
			    $post_types = get_taxonomy( $taxonomy )->object_type;
			    $post_types = array_map( 'sanitize_text_field', $post_types );
			}
			$post_types        = $post_types ?? 'post';
			$args['post_type'] = $post_types;
			$args['tax_query'] = array(
				array(
					'taxonomy' => sanitize_text_field( $object->taxonomy ),
					'field'    => 'term_id',
					'terms'    => intval( $object->term_id ),
					'operator' => 'IN',
				),
			);
		} else if ( ! is_search() ) {
			if ( 'off' === $show_related_posts && in_array( $use_current_loop, array( '-1', 'off' ), true ) ) {
				$tax_query      = array();
				$plugin_options = get_option( ELICUS_BLOG_OPTION );
				//if ( isset( $plugin_options['enable-blog-custom-taxonomies'] ) && 'on' === $plugin_options['enable-blog-custom-taxonomies'] ) {
					$post_type_taxonomies = divi_blog_extras_fetch_taxonomies( array( 'object_type' => $post_type ) );
					$post_type_taxonomies = array_keys( $post_type_taxonomies );
					if ( ! empty( $post_type_taxonomies ) ) {
						foreach ( $post_type_taxonomies as $taxonomy_key ) {
							$taxonomy_index = 'include_' . str_replace( '-', '_', $taxonomy_key );
							//$taxonomy_terms = et_()->array_get( $this->props, $taxonomy_index );
							if ( ! empty( ${$taxonomy_index} ) ) {
								array_push(
									$tax_query,
									array(
										'taxonomy' => sanitize_text_field( $taxonomy_key ),
										'field'    => 'term_id',
										'terms'    => array_map( 'intval', explode( ',', ${$taxonomy_index} ) ),
										'operator' => 'IN',
									)
								);
							}
						}
					}
				/*} else {
					if ( isset( $this->props['include_categories'] ) && ! empty( $this->props['include_categories'] ) ) {
						array_push(
							$tax_query,
							array(
								'taxonomy' => 'category',
								'field'    => 'term_id',
								'terms'    => array_map( 'intval', explode( ',', $this->props['include_categories'] ) ),
								'operator' => 'IN',
							)
						);
					}
				}*/

				if ( ! empty( $tax_query ) ) {
					if ( count( $tax_query ) > 1 ) {
						if ( isset( $taxonomies_relation ) ) {
							$tax_query['relation'] = sanitize_text_field( $taxonomies_relation );
						}
					}
					$args['tax_query'] = $tax_query;
				}
			}
		}

		if ( is_author() && in_array( $use_current_loop, array( '-1', 'on' ), true ) ) {
			$args['author'] = intval( get_queried_object_id() );
		}

		if ( is_tag() && in_array( $use_current_loop, array( '-1', 'on' ), true ) ) {
			$args['tag_id'] = intval( get_queried_object_id() );
		}

		if ( is_date() && in_array( $use_current_loop, array( '-1', 'on' ), true ) ) {
			$post_year  = sanitize_text_field( get_query_var( 'year' ) );
			$post_month = sanitize_text_field( get_query_var( 'monthnum' ) );
			$post_day   = sanitize_text_field( get_query_var( 'day' ) );
			if ( $post_year ) {
				$args['year'] = $post_year;
			}
			if ( $post_month ) {
				$args['monthnum'] = $post_month;
			}
			if ( $post_day ) {
				$args['day'] = $post_day;
			}
		}

		if ( '' !== $offset && ! empty( $offset ) ) {
			$args['offset'] = intval( $offset );
		}

		if ( '' !== $args['offset'] && -1 === intval( $args['posts_per_page'] ) ) {
			$count_posts            = wp_count_posts( $post_type, 'readable' );
			$published_posts        = $count_posts->publish;
			$args['posts_per_page'] = intval( $published_posts );
		}

		if ( 'on' === $show_pagination && ! $is_slider ) {
			$page           = ( is_front_page() ) ? intval( get_query_var( 'page' ) ) : intval( get_query_var( 'paged' ) );
			$page           = 1 < intval( get_query_var( 'el_dbe_page' ) ) ? intval( get_query_var( 'el_dbe_page' ) ) : $page;
			$el_dbe_page    = ( isset( $page ) && $page > 0 ) ? $page : 1;
			$args['paged']  = $el_dbe_page;
			$args['offset'] = ( ( intval( $el_dbe_page ) - 1 ) * intval( $posts_number ) ) + $args['offset'];
		}

		if ( isset( $post_order_by ) && '' !== $post_order_by ) {
			$args['orderby'] = sanitize_text_field( $post_order_by );
		}

		if ( isset( $post_order ) && '' !== $post_order ) {
			$args['order'] = sanitize_text_field( $post_order );
		}

		if ( '' !== $include_posts && 'off' === $show_related_posts && in_array( $use_current_loop, array( '-1', 'off' ), true ) ) {
			$include_posts = array_map( 'trim', explode( ',', $include_posts ) );
			$args['post__in'] = array_map( 'intval', $include_posts );
		}

		if ( '' !== $exclude_posts ) {
			$exclude_posts = array_map( 'trim', explode( ',', $exclude_posts ) );
			$args['post__not_in'] = array_map( 'intval', $exclude_posts );
		}

		if ( is_single() ) {
			if ( 'on' === $show_related_posts && in_array( $use_current_loop, array( '-1', 'off' ), true ) ) {
				$object 				= get_queried_object();
				$post_type  			= isset( $object->post_type ) ? sanitize_text_field( $object->post_type ) : 'post';
				$post_type_taxonomies 	= divi_blog_extras_fetch_taxonomies( array( 'object_type' => $post_type ) );
				if ( ! empty( $post_type_taxonomies ) && is_array( $post_type_taxonomies ) ) {
					$post_taxonomies = array_keys( $post_type_taxonomies );	
					$tax_query = array();
					if ( 'AND' === $related_posts_taxonomies_relation ) {
						$operator = 'AND';
					} else {
						$operator = 'IN';
					}
					foreach( $post_taxonomies as $taxonomy_key ) {
						$term_ids = wp_get_post_terms( get_queried_object_id(), $taxonomy_key, array( 'fields' => 'ids' ) );
						array_push(
							$tax_query,
							array(
								'taxonomy' => sanitize_text_field( $taxonomy_key ),
								'field'    => 'term_id',
								'terms'    => array_map( 'intval', $term_ids ),
								'operator' => sanitize_text_field( $operator ),
							)
						);
					}
					if ( ! empty( $tax_query ) ) {
						if ( count( $tax_query ) > 1 ) {
							$tax_query['relation'] = sanitize_text_field( $related_posts_taxonomies_relation );
						}
						$args['tax_query'] = $tax_query;
					}
				}
				$args['post_type'] = $post_type;
			}

			if ( ! isset( $args['post__not_in'] ) ) {
				$args['post__not_in'] = array( intval( get_queried_object_id() ) );
			} else {
				$args['post__not_in'] = array_merge( $args['post__not_in'], array( intval( get_queried_object_id() ) ) );
			}
		}

		if ( is_search() && in_array( $use_current_loop, array( '-1', 'on' ), true ) ) {
			$is_search 			= is_search();
			$args['post_type'] 	= 'any';
			// phpcs:ignore WordPress,GET,POST,REQUEST,NO NONCE.
			if ( isset( $_GET['s'] ) ) {
				// phpcs:ignore WordPress,GET,POST,REQUEST,NO NONCE.
				$args['s'] 		= sanitize_text_field( wp_unslash( $_GET['s'] ) );
			}
		}

		if ( ! is_search() && ! is_archive() && ! $is_slider && 'off' === $show_related_posts && in_array( $use_current_loop, array( '-1', 'off' ), true ) && 'on' === $use_filterable_blog && 'post' === $args['post_type'] && 'all' !== $active_category && ! isset( $_POST['el_dbe_nonce'], $_POST['post_category'] ) ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'category',
					'field'    => 'term_id',
					'terms'    => intval( $active_category ),
					'operator' => 'IN',
				)
			);
		}

		if ( isset( $_POST['el_dbe_nonce'], $_POST['post_category'] ) ) {
			if ( wp_verify_nonce( sanitize_key( wp_unslash( $_POST['el_dbe_nonce'] ) ), 'elicus-blog-nonce' ) ) {
				if (
					! is_search() &&
					! is_archive() &&
					! $is_slider &&
					'off' === $show_related_posts &&
					in_array( $use_current_loop, array( '-1', 'off' ), true ) &&
					'on' === $use_filterable_blog &&
					'post' === $args['post_type'] &&
					0 !== absint( $_POST['post_category'] )
				) {
					$tax_query 				= array();
					$post_type_taxonomies 	= divi_blog_extras_fetch_taxonomies( array( 'object_type' => $args['post_type'] ) );
					if ( ! empty( $post_type_taxonomies ) ) {
						$post_type_taxonomies = array_keys( $post_type_taxonomies );
						foreach ( $post_type_taxonomies as $taxonomy_key ) {
							if ( 'category' !== $taxonomy_key ) {
								$taxonomy_index = 'include_' . str_replace( '-', '_', $taxonomy_key );
								$taxonomy_terms = ${$taxonomy_index};
								if ( ! empty( $taxonomy_terms ) ) {
									array_push(
										$tax_query,
										array(
											'taxonomy' => sanitize_text_field( $taxonomy_key ),
											'field'    => 'term_id',
											'terms'    => array_map( 'intval', explode( ',', $taxonomy_terms ) ),
											'operator' => 'IN',
										)
									);
								}
							}
						}
					}
					if ( '-1' === $_POST['post_category'] ) {
						if ( ! empty( $include_category ) ) {
							array_push(
								$tax_query,
								array(
	                                'taxonomy' => 'category',
	                                'field'    => 'term_id',
	                                'terms'    => array_map( 'intval', explode( ',', $include_category ) ),
	                                'operator' => 'IN'
	                            )
							);
						}
					} else {
						array_push(
							$tax_query,
							array(
                                'taxonomy' => 'category',
                                'field'    => 'term_id',
                                'terms'    => absint( wp_unslash( $_POST['post_category'] ) ),
                                'operator' => 'IN'
                            )
						);
					}
		           	if ( ! empty( $tax_query ) ) {
						if ( count( $tax_query ) > 1 ) {
							if ( isset( $taxonomies_relation ) ) {
								$tax_query['relation'] = sanitize_text_field( $taxonomies_relation );
							}
						}
						$args['tax_query'] = $tax_query;
					}
		        }
			}
	    }

	    if ( isset( $taxonomies_relation ) && 'AND' === $taxonomies_relation && in_array( $use_current_loop, array( '-1', 'off' ), true ) ) {
			$filter_query_args = $args;
			$filter_query_args['posts_per_page'] = '-1';
			$filter_query = new WP_Query( $filter_query_args );
		}

		if ( 'product' === $args['post_type'] ) {
			if ( isset( $args['tax_query'] ) ) {
				$args['tax_query'][] = array(
					'taxonomy'         => 'product_visibility',
					'terms'            => 'exclude-from-catalog',
					'field'            => 'slug',
					'operator'         => 'NOT IN',
				);
			} else {
				$args['tax_query'] = array(
					array(
						'taxonomy'         => 'product_visibility',
						'terms'            => 'exclude-from-catalog',
						'field'            => 'slug',
						'operator'         => 'NOT IN',
					),
				);
			}
		}

		$args = apply_filters( 'divi_blog_extras_query_args', $args );

		$query = new WP_Query( $args );

		if ( '' !== $offset && ! empty( $offset ) ) {
			$total = intval( ceil( ( $query->found_posts - $offset ) / $args['posts_per_page'] ) );
		} else {
			$total = intval( ceil( ( $query->found_posts ) / $args['posts_per_page'] ) );
		}
		
		if ( $query->have_posts() ) {
			$counter = 1;
			$output = '';
		
			if ( ! is_search() && ! is_archive() && ! $is_slider && 'off' === $show_related_posts && in_array( $use_current_loop, array( '-1', 'off' ), true ) && 'on' === $use_filterable_blog && 'post' === $args['post_type'] ) {
				$post_categories = array_filter( array_map( 'absint', explode( ',', $include_category ) ) );
				if ( isset( $taxonomies_relation ) && 'AND' === $taxonomies_relation ) {
					$post_ids 			= wp_list_pluck( $filter_query->posts, 'ID' );
					$post_categories 	= array();
					foreach ( $post_ids as $post_id ) {
						$post_terms = get_the_terms( $post_id, 'category' );
						if ( $post_terms && ! is_wp_error( $post_terms ) ) {
							$categories 		= wp_list_pluck( $post_terms, 'term_id' );
							$post_categories 	= array_merge( $post_categories, $categories );
						}
					}
					$post_categories = array_unique( $post_categories );
				}
				if ( empty( $post_categories ) || '0' == count( $post_categories ) || '1' < count( $post_categories ) ) {
					$post_terms   = get_terms( array(
					    'taxonomy'		=> 'category',
					    'orderby'		=> sanitize_text_field( $filterable_category_orderby ),
					    'order'			=> sanitize_text_field( $filterable_category_order ),
					    'hide_empty' 	=> true,
					    'include' 		=> array_map( 'intval', $post_categories )
					) );
					if ( ! empty( $post_terms ) && ! is_wp_error( $post_terms ) && 1 < count( $post_terms ) ){
						$output .= '<div class="el-dbe-filterable-categories" data-hamburger-filter="'. esc_attr( $use_hamburger_category_filter ) .'">';
							if ( 'on' === $use_hamburger_category_filter ) {
								if ( 0 !== intval( $active_category ) ) {
									$mobile_active_category = get_cat_name( intval( $active_category ) );
								} else {
									$mobile_active_category = $all_posts_text;
								}
								$output .= '<div class="el-dbe-filterable-mobile-categories">';
									$output .= '<span class="el-dbe-mobile-active-category">' . esc_html( $mobile_active_category ) . '</span>';
									$output .= '<span class="el-dbe-category-mobile-menu"></span>';
								$output .= '</div>';
							}
							$output .= '<ul class="el-dbe-post-categories">';
							$obj_id = get_queried_object_id();
							$current_url = get_permalink( $obj_id );
							if ( 'on' === $show_all_posts_link ) {
								$active_category_class = 'all' === $active_category ? 'el-dbe-active-category' : '';
								$output .= '<li><a href="' . esc_url( $current_url ) . '" class="'. esc_attr( $active_category_class ) .'" data-term-id="-1">' . esc_html( $all_posts_text ) . '</a></li>';
							}
							foreach ( $post_terms as $post_term ) {
								$active_category_class = intval( $post_term->term_id ) === intval( $active_category ) ? 'el-dbe-active-category' : '';
						    	$output .= '<li><a href="' . esc_url( $current_url ) . '" class="'. esc_attr( $active_category_class ) .'" data-term-id="' . esc_attr( $post_term->term_id ) . '">' . esc_html( $post_term->name ) . '</a></li>';
							}

							$output .= '</ul>';
						$output .= '</div>';
					}
				}
			}

			$blog_classes = array_map( 'sanitize_html_class', array( $layout, $masonry_class ) );
			$blog_classes = implode( ' ', $blog_classes );
			$blog_classes = $is_slider ? $blog_classes . ' el-dbe-blog-extra-slider ' . sanitize_html_class( $dots_style ) : $blog_classes;

			$output .= '<div class="el-dbe-blog-extra ' . esc_attr( $blog_classes ) . '">';

			if ( $masonry ) {
				$output .= '<div class="el-isotope-container">';
				$output .= '<div class="el-isotope-item-gutter"></div>';
			}

			if ( $is_slider ) {
				wp_enqueue_script( 'swiper' );
				wp_enqueue_style( 'swiper' );

				$output .= '<div class="swiper-container">';
				$output .= '<div class="swiper-wrapper">';
			}

			add_filter( 'wp_kses_allowed_html', array( static::class, 'filter_wp_kses_post_tags' ), 10, 2 );

			while ( $query->have_posts() ) {
				$query->the_post();

				$post_id        = intval( get_the_ID() );
				$thumb          = '';
				$image_class    = '';
				$date_class     = '';
				$thumb          = el_get_post_thumbnail( $post_id, esc_html( $featured_image_size ), 'et_pb_post_main_image no-lazyload skip-lazy' ); 
				$no_thumb_class = ( '' === $thumb || 'off' === $show_featured_image ) ? ' et_pb_no_thumb' : '';
				$layout_class   = ' el_dbe_' . $layout;

				if ( 'on' === $show_pagination && 'on' === $pagination_type ) {
					$animation = ( 'off' === $animation ) && ( 1 < $el_dbe_page ) ? 'bottom' : $animation;
				}

				$animation_class = ' et-waypoint et_pb_animation_' . $animation;

				if ( '' !== $thumb && 'on' === $show_featured_image ) {
					if ( 'block_extended' === $layout ) {
						if ( 'alternate' !== $image_position ) {
							$image_class = ' image-' . $image_position;
						} else {
							if ( 0 !== $counter % 2 ) {
								$image_class = ' image-background';
							} else {
								$image_class = ' image-top';
							}
						}
					}
				}

				if ( 'full_width' === $layout ) {
					if ( 'off' === $show_date ) {
						$date_class = ' no_date';
					}
				}

				if ( 'on' !== $show_content ) {
					if ( 'on' === $show_read_more ) {
						if ( 'on' === $use_read_more_button ) {
							$read_more_button = el_blog_render_button(
								array(
									'button_text'         => et_core_esc_previously( $read_more_text ),
									'button_text_escaped' => true,
									'button_url'          => esc_url( get_permalink( $post_id ) ),
									'button_custom'       => isset( $custom_read_more ) ? $custom_read_more : 'off',
									'custom_icon'         => isset( $read_more_icon ) ? $read_more_icon : '',
									'custom_icon_tablet'  => isset( $read_more_icon_tablet ) ? $read_more_icon_tablet : '',
									'custom_icon_phone'   => isset( $read_more_icon_phone ) ? $read_more_icon_phone : '',
									'has_wrapper'         => false,
									'url_new_window'	  => esc_attr( $post_link_target ),
								)
							);
						}
					}
				}

				$classes = array_map( 'sanitize_html_class', get_post_class( 'et_pb_post et_pb_post_extra et_pb_text_align_left' . $date_class . $animation_class . $layout_class . $no_thumb_class . $overlay_class . $image_class ) );

				$post_class = implode( ' ', $classes );
				$post_class = $is_slider ? $post_class . ' swiper-slide' : $post_class;

				if ( 'on' === $show_pagination || isset( $_POST['el_dbe_nonce'], $_POST['post_category'] ) ) {
					$post_class = $post_class . ' et-animated';
				}

				if ( $masonry ) {
					$output .= '<div class="el-isotope-item">';
				}

				$output .= '<article id="post-' . $post_id . '" class="' . $post_class . '" >';

				if ( file_exists( get_stylesheet_directory() . "/divi-blog-extras/layouts/{$layout}.php" ) ) {
					include get_stylesheet_directory() . "/divi-blog-extras/layouts/{$layout}.php";
				} else if ( file_exists( ELICUS_BLOG_PATH . "divi-5/server/Modules/BlogExtras/layouts/{$layout}.php" ) ) {
					include ELICUS_BLOG_PATH . "divi-5/server/Modules/BlogExtras/layouts/{$layout}.php";
				}

				$output .= '</article> <!-- et_pb_post_extra -->';

				if ( $masonry ) {
					$output .= '</div> <!-- el-isotope-item -->';
				}

				$counter++;
			}

			if ( $masonry ) {
				$output .= '</div> <!-- el-isotope-container -->';
			}

			remove_filter( 'wp_kses_allowed_html', array( static::class, 'filter_wp_kses_post_tags' ), 10, 2 );

			wp_reset_postdata();

			if ( $is_slider ) {
				$output .= '</div> <!-- swiper-wrapper -->';

				if ( 'on' === $show_arrows ) {
					$output .= '<div class="swiper-button-next"></div>';
					$output .= '<div class="swiper-button-prev"></div>';
				}

				$output .= '</div> <!-- swiper-container -->';

				if ( 'on' === $show_dots ) {
					$output .= '<div class="swiper-pagination"></div>';
				}
			}

			if ( 'on' === $show_pagination && ! $is_slider ) {
				add_filter( 'get_pagenum_link', array( static::class, 'filter_pagination_url' ), 10, 2 );
				// Pagination.
				if ( 'on' === $pagination_type ) {
					// Load more Pagination.
					if ( $total > 1 ) {
						$load_more_page = $el_dbe_page < $total ? ( $el_dbe_page + 1 ) : 1;
						$button_text    = $el_dbe_page < $total ? $load_more_text : $show_less_text;
						$button_classes = array(
							'el-pagination-button',
							'el-button',
						);

						if ( $el_dbe_page < $total ) {
							array_push( $button_classes, 'el-load-more' );
						} else {
							array_push( $button_classes, 'el-show-less' );
						}

						$pagenum_link     = get_pagenum_link( $load_more_page );
						$load_more_button = el_blog_render_button(
							array(
								'button_text'         => esc_html( $button_text ),
								'button_text_escaped' => true,
								'button_url'          => esc_url( $pagenum_link ),
								'button_custom'       => isset( $custom_load_more ) ? $custom_load_more : 'off',
								'custom_icon'         => isset( $load_more_icon ) ? $load_more_icon : '',
								'custom_icon_tablet'  => isset( $load_more_icon_tablet ) ? $load_more_icon_tablet : '',
								'custom_icon_phone'   => isset( $load_more_icon_phone ) ? $load_more_icon_phone : '',
								'has_wrapper'         => false,
								'button_classname'    => $button_classes,
							)
						);
						$output          .= '<div class="ajax-pagination">';
						$output          .= et_core_intentionally_unescaped( $load_more_button, 'html' );
						$output          .= '</div>';

						if ( isset( $ajax_pagination_icon ) && $ajax_pagination_icon ) {
							self::set_style(
								$render_slug,
								array(
									'selector'    => '%%order_class%% .el-dbe-blog-extra .el-pagination-button:after',
									'declaration' => 'content: attr(data-icon);',
								)
							);
						}
					}
				} else {
					// Numbered Pagination.
					$output .= '<div class="el-blog-pagination">';

					if ( 'on' === $use_wp_page_navi && function_exists( 'wp_pagenavi' ) ) {
						$output .= et_core_intentionally_unescaped(
							wp_pagenavi(
								array(
									'query' => $query,
									'echo'  => false,
								)
							),
							'html'
						);
					} else {
						$output .= et_core_intentionally_unescaped(
							paginate_links(
								array(
									'type'      => 'list',
									'prev_text' => et_core_esc_previously( $prev_text ),
									'next_text' => et_core_esc_previously( $next_text ),
									'current'   => max( 1, $el_dbe_page ),
									'total'     => intval( $total ),
								)
							),
							'html'
						);
					}

					$output .= '</div>';
				}
				remove_filter( 'get_pagenum_link', array( static::class, 'filter_pagination_url' ), 10, 2 );
			}

			$output .= '</div> <!-- el-dbe-blog-extra -->';

			$result = array(
				'posts' => $output,
			);
		} else {
			if ( '' === trim( $no_result_text ) ) {
				$output = sprintf(
					'<div class="entry">
						<h2>%1$s</h2>
						<p>%2$s</p>
					</div>',
					esc_html__( 'No Results Found', 'divi-blog-extras' ),
					esc_html__( 'The posts you requested could not be found. Try changing your module settings or create some new posts.', 'divi-blog-extras' )
				);
			} else {
				$output = sprintf(
					'<div class="entry">
						%1$s
					</div>',
					esc_html( $no_result_text )
				);
			}

			$result = array(
				'posts' => $output
			);
		}


		return $result;
	}

	public static function filter_wp_kses_post_tags( $tags, $context ) {
		if ( 'post' === $context ) {
			if ( is_array( $tags ) ) {
				$iframe = array(
					'iframe' => array(
						'width' => true,
						'height' => true,
						'src' => true,
						'title' => true,
						'loading' => true,
						'allow' => true,
						'allowfullscreen' => true,
					)
				);
				array_merge( $tags, $iframe );
			}
		}
		return $tags;
	}

	public static function filter_pagination_url( $result, $pagenum ) {
		return add_query_arg( 'el_dbe_page', '', $result );
	}

	public static function get_taxonomies_default_values() {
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
