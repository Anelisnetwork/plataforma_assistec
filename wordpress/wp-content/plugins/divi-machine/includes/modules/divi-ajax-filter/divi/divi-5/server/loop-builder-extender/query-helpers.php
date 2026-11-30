<?php
/**
 * Loop Builder Query Helpers
 * Duplicated relationship query functions for standalone Loop Builder operation
 *
 * @package Divi Ajax Filter
 */

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main entry point for related post queries
 * Handles categories, tags, taxonomy, post_object, and acf_field relationships
 */
if ( ! function_exists( 'lb_include_related_post_query' ) ) {
	function lb_include_related_post_query( $post, $args, $related_exclude_cats, $related_exclude_tags, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $acf_name, $acf_value, $show_current_post, $post_id, $related_content_categories ) {
	
	$tax_array                = array();
	$related_exclude_cats_arr = $related_exclude_cats;
	$related_exclude_tags_arr = $related_exclude_tags;

	// if we are on the single page, then we need to get the related posts
	if ( isset( $post->ID ) ) {
		
		// if we have cpt post
		if ( in_array( 'post', $post_type_choose, true ) ) {
			
			$related_cpt_post = lb_related_cpt_post( $post, $args, $related_exclude_cats_arr, $related_exclude_tags_arr, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $post_id, $related_content_categories );
			$args             = array_merge( $args, $related_cpt_post );

		} else {

			$realted_cpt_all = lb_related_cpt_all( $post, $args, $related_exclude_cats_arr, $related_exclude_tags_arr, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $post_id, $related_content_categories );
			$args            = array_merge( $args, $realted_cpt_all );

		}

	}

	$meta_query = array();
	
	if ( $acf_name !== 'none' ) {
		$args['meta_query'][] = apply_filters(
			'daf_al_related_post_include_acf_meta_query',
			isset( $args['meta_query'] ) ? $args['meta_query'] : array(),
			$acf_name,
			$acf_value
		);
	}

	if ( $show_current_post === 'off' && isset( $post->ID ) ) {
		$args['post__not_in'] = array( $post->ID );
		if ( ! empty( $args['post__in'] ) ) {
			if ( in_array( $post->ID, $args['post__in'], true ) ) {
				$args['post__in'] = array_diff( $args['post__in'], array( $post->ID ) );
				unset( $args['post__not_in'] );
			}
		}
	}

	return $args;
	}
}

/**
 * Handle related posts for 'post' post type
 */
if ( ! function_exists( 'lb_related_cpt_post' ) ) {
	function lb_related_cpt_post( $post, $args, $related_exclude_cats_arr, $related_exclude_tags_arr, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $post_id, $related_content_categories ) {

	$cpt = 'post';
			
	$args['meta_query'] = array(
		'relation' => 'AND',
	);
	
	$tax_array = array();

	if ( $related_content === 'categories' ) {
		if ( ! is_array( $related_exclude_cats_arr ) ) {
			$related_exclude_cats_arr = array();
		}
		
		$cats = wp_get_post_terms( $post->ID, 'category' );
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $cat ) {
				if ( ! in_array( $cat->term_id, $related_exclude_cats_arr, true ) ) {
					$tax_array[] = $cat->term_id;
				}
			}

			$args['cat'] = $tax_array;
		}
	} elseif ( $related_content === 'tags' ) {
		
		if ( ! is_array( $related_exclude_tags_arr ) ) {
			$related_exclude_tags_arr = array_filter( array_map( 'intval', explode( ',', $related_exclude_tags_arr ) ) );
		}

		$cats = wp_get_post_terms( $post->ID, 'post_tag' );
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $cat ) {
				if ( ! in_array( $cat->term_id, $related_exclude_tags_arr, true ) ) {
					$tax_array[] = $cat->term_id;
				}
			}

			if (
				( is_array( $post_type_choose ) && in_array( 'post', $post_type_choose, true ) ) ||
				( ! is_array( $post_type_choose ) && $post_type_choose === 'post' )
			) {
				$args['tag__in'] = $tax_array;
			} else {
				$args['tag'] = $tax_array;
			}
		}
		
	} elseif ( $related_content === 'post_object' ) {

		$related_post_object_args = lb_include_related_post_object_query( $post, $args, $related_exclude_cats_arr, $related_exclude_tags_arr, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $cpt );
		$args                     = array_merge( $args, $related_post_object_args );

	} elseif ( $related_content === 'taxonomy' ) {

		$pt_raw  = is_array( $post_type_choose ) ? $post_type_choose : array( $post_type_choose );
		$pt_norm = array();
		foreach ( $pt_raw as $pt ) {
			if ( ! is_string( $pt ) ) {
				continue;
			}
			$pt = strtolower( trim( $pt ) );
			if ( $pt === '' || $pt === 'auto-detect' ) {
				continue;
			}
			if ( post_type_exists( $pt ) ) {
				$pt_norm[] = $pt;
			}
		}
		$pt_norm = array_values( array_unique( $pt_norm ) );
		if ( empty( $pt_norm ) ) {
			$pt_norm = array( 'post' );
		}
		$args['post_type'] = $pt_norm;

		$tax_name_related = array_values(
			array_unique(
				array_filter(
					(array) $tax_name_related,
					static function ( $t ) {
						return is_string( $t ) && strlen( $t ) > 1 && $t !== 'none';
					}
				)
			)
		);

		$valid_taxes = array();
		foreach ( $tax_name_related as $tx ) {
			if ( ! taxonomy_exists( $tx ) ) {
				continue;
			}
			foreach ( $pt_norm as $pt ) {
				$attached = get_object_taxonomies( $pt, 'names' );
				if ( in_array( $tx, $attached, true ) ) {
					$valid_taxes[] = $tx;
					break;
				}
			}
		}
		$valid_taxes = array_values( array_unique( $valid_taxes ) );
		if ( empty( $valid_taxes ) ) {
		} else {
			$terms_by_tax = array();
			foreach ( $valid_taxes as $tx ) {
				$ids = wp_get_post_terms( $post->ID, $tx, array( 'fields' => 'ids' ) );
				if ( ! is_wp_error( $ids ) && ! empty( $ids ) ) {
					$ids = array_values( array_unique( array_map( 'intval', $ids ) ) );
					if ( ! empty( $ids ) ) {
						$terms_by_tax[ $tx ] = $ids;
					}
				}
			}

			if ( ! empty( $terms_by_tax ) ) {
				if ( empty( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
					$args['tax_query'] = array();
				}
				if ( ! isset( $args['tax_query']['relation'] ) ) {
					$args['tax_query']['relation'] = 'AND';
				}

				$group = array( 'relation' => 'OR' );
				foreach ( $terms_by_tax as $tx => $ids ) {
					$group[] = array(
						'taxonomy' => $tx,
						'field'    => 'term_id',
						'terms'    => $ids,
						'operator' => 'IN',
					);
				}
				$args['tax_query'][] = $group;

			}
		}

	} elseif ( $related_content === 'acf_field' && ( $related_acf_field !== '' ) ) {
		
		$related_post_acf_args = lb_include_related_post_acf_query( $post_id, $args, $related_acf_field );
		$args                  = array_merge( $args, $related_post_acf_args );

	}

	return $args;
	}
}

/**
 * Handle related posts for non-'post' post types
 */
if ( ! function_exists( 'lb_related_cpt_all' ) ) {
	function lb_related_cpt_all( $post, $args, $related_exclude_cats_arr, $related_exclude_tags_arr, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $post_id, $related_content_categories ) {

	$cpt       = 'all';
	$tax_array = array();
	if ( $related_content === 'categories' ) {
		$tax_query = array( 'relation' => 'OR' );
		foreach ( $post_type_choose as $key => $type ) {
			if ( $related_content_categories === 'post_cats' ) {
				$category_name = 'category';
			} else {
				$category_name = $type . '_category';

				if ( $category_name === 'product_category' ) {
					$category_name = 'product_cat';
				}
			}

			$cats = wp_get_post_terms( $post->ID, $category_name );

			if ( ! empty( $related_exclude_cats_arr ) ) {
				$term_ids = array();

				foreach ( $cats as $cat ) {
					if ( $cat->term_id !== 0 && ! in_array( $cat->term_id, $related_exclude_cats_arr, true ) ) {
						$term_ids[] = $cat->term_id;
					}
				}

				if ( ! empty( $term_ids ) ) {
					$tax_query[] = array(
						'taxonomy' => $category_name,
						'field'    => 'id',
						'terms'    => $term_ids,
					);
				}
			}
		}

		$args['tax_query'] = array(
			'relation' => 'AND',
			...$tax_query,
		);

	} elseif ( $related_content === 'tags' ) {

		$tax_query = array( 'relation' => 'OR' );
		foreach ( $post_type_choose as $key => $type ) {
			$category_name = $type . '_tag';

			$tags = wp_get_post_terms( $post->ID, $category_name );

			$term_ids = array();

			foreach ( $tags as $tag ) {
				if ( $tag->term_id !== 0 && ! in_array( $tag->term_id, $related_exclude_tags_arr, true ) ) {
					$term_ids[] = $tag->term_id;
				}
			}

			if ( ! empty( $term_ids ) ) {
				$tax_query[] = array(
					'taxonomy' => $category_name,
					'field'    => 'id',
					'terms'    => $term_ids,
				);
			}
		}
		if ( count( $tax_query ) > 1 ) {
			$args['tax_query'] = array(
				'relation' => 'AND',
				...$tax_query,
			);
		}
		
	} elseif ( $related_content === 'post_object' ) {

		$related_post_object_args = lb_include_related_post_object_query( $post, $args, $related_exclude_cats_arr, $related_exclude_tags_arr, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $cpt );
		$args                     = array_merge( $args, $related_post_object_args );

	} elseif ( $related_content === 'taxonomy' ) {
		if ( is_array( $tax_name_related ) && isset( $tax_name_related[0] ) ) {
			$tax_name_related = $tax_name_related[0];
		}

		$terms = wp_get_post_terms( $post->ID, $tax_name_related );

		$tax_array = array();
		foreach ( $terms as $term ) {
			if ( ! empty( $term->term_id ) ) {
				$tax_array[] = $term->term_id;
			}
		}

		if ( ! empty( $tax_array ) ) {
			if ( ! isset( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
				$args['tax_query'] = array();
			}

			if ( ! isset( $args['tax_query']['relation'] ) ) {
				$args['tax_query']['relation'] = 'AND';
			}

			$args['tax_query'][] = array(
				'taxonomy' => $tax_name_related,
				'field'    => 'id',
				'terms'    => $tax_array,
			);
		}
		
	} elseif ( $related_content === 'acf_field' && ( $related_acf_field !== '' ) ) {
		
		$related_post_acf_args = lb_include_related_post_acf_query( $post_id, $args, $related_acf_field );
		$args                  = array_merge( $args, $related_post_acf_args );

	}
	
	return $args;
	}
}

/**
 * Handle ACF post object / relationship field queries
 */
if ( ! function_exists( 'lb_include_related_post_object_query' ) ) {
	function lb_include_related_post_object_query( $post, $args, $related_exclude_cats, $related_exclude_tags, $post_type_choose, $related_content, $acf_name_related, $specific_post_objects, $tax_name_related, $related_acf_field, $cpt ) {

	// Ensure post_type_choose is always an array.
	if ( empty( $post_type_choose ) || ! is_array( $post_type_choose ) ) {
		$post_type_choose = is_string( $post_type_choose ) && ! empty( $post_type_choose )
			? array( $post_type_choose )
			: array( 'post' );
	}

	// Ensure post is valid before accessing properties.
	if ( ! is_object( $post ) || ! isset( $post->ID ) ) {
		return $args;
	}

	$post_objects = get_field_object( $acf_name_related, $post->ID );
	if ( ! empty( $post_objects ) ) {
		$is_specific_mode = in_array(
			$specific_post_objects,
			array( 'on', 'specific', '1', 1, true ),
			true
		);

		$acf_post_types = array();
		if ( isset( $post_objects['post_type'] ) ) {
			$acf_post_types = is_array( $post_objects['post_type'] )
				? $post_objects['post_type']
				: ( ! empty( $post_objects['post_type'] ) ? array( $post_objects['post_type'] ) : array() );
		}

		if ( $cpt === 'post' ) {
			$post_type_in_acf = false;
			foreach ( $post_type_choose as $key => $type ) {
				if ( in_array( $type, $acf_post_types, true ) ) {
					$post_type_in_acf = true;
					break;
				}
			}
		} else {
			if ( isset( $post_objects['parent'] ) && ! empty( $post_objects['parent'] ) ) {
				$parent_obj     = get_post( $post_objects['parent'] );
				$parent_acf_obj = get_field_object( $parent_obj->post_name, $post->ID );
				if ( $parent_obj->post_type === 'acf-field' && isset( $parent_acf_obj['type'] ) && $parent_acf_obj['type'] === 'repeater' ) {
					$post_objects = get_sub_field_object( $acf_name_related, $post->ID );
				}
			}

			$acf_post_types = array();
			if ( isset( $post_objects['post_type'] ) ) {
				$acf_post_types = is_array( $post_objects['post_type'] )
					? $post_objects['post_type']
					: ( ! empty( $post_objects['post_type'] ) ? array( $post_objects['post_type'] ) : array() );
			}

			$post_type_in_acf = false;
			foreach ( $post_type_choose as $key => $type ) {
				if ( in_array( $type, $acf_post_types, true ) ) {
					$post_type_in_acf = true;
					break;
				}
			}
		}

		$meta_query = array();

		if ( ( $post_objects['type'] === 'post_object' || $post_objects['type'] === 'relationship' ) && ! $post_type_in_acf ) {

			$linked_post_id = '';

			if ( ( isset( $post_objects['multiple'] ) && ( $post_objects['multiple'] === true || $post_objects['multiple'] === 1 ) ) || $post_objects['type'] === 'relationship' ) {

				$get_value_arrs = $post_objects['value'];
				if ( ! is_array( $get_value_arrs ) ) {
					$get_value_arrs = empty( $get_value_arrs ) ? array() : array( $get_value_arrs );
				}

				if ( $is_specific_mode ) {
					$posts_in_array = array();
					foreach ( $get_value_arrs as $get_value_arr ) {
						if ( $post_objects['return_format'] === 'object' ) {
							if ( is_object( $get_value_arr ) && isset( $get_value_arr->ID ) ) {
								$posts_in_array[] = $get_value_arr->ID;
							}
						} else {
							$posts_in_array[] = $get_value_arr;
						}
					}
					$posts_in_array = array_values( array_unique( array_filter( array_map( 'absint', $posts_in_array ) ) ) );

					if ( ! $posts_in_array ) {
						$args['post__in'] = array( -1 );
					} else {
						$args['post__in'] = $posts_in_array;
					}

				} else {
					if ( ! empty( $get_value_arrs ) ) {
						$meta_query = array(
							'relation' => 'OR',
						);

						foreach ( $get_value_arrs as $get_value_arr ) {

							if ( $post_objects['return_format'] === 'object' ) {
								$meta_query[] = array(
									'key'     => $post_objects['name'],
									'value'   => '"' . $get_value_arr->ID . '"',
									'compare' => 'LIKE',
								);
							} else {
								$meta_query[] = array(
									'key'     => $post_objects['name'],
									'value'   => '"' . $get_value_arr . '"',
									'compare' => 'LIKE',
								);
							}
						}
					} else {
						$args['post__in'] = array( -1 );
					}
				}

			} else {

				$get_value = $post_objects['value'];

				if ( $post_objects['return_format'] === 'object' ) {
					$linked_post_id = $get_value->ID;
				} else {
					$linked_post_id = $get_value;
				}

			if ( $is_specific_mode ) {
				if ( ! $linked_post_id ) {
					$args['post__in'] = array( -1 );
				} else {
					$args['post__in'] = array( absint( $linked_post_id ) );
				}
			} else {
					if ( $cpt === 'post' ) {
						$meta_query[] = array(
							'key'     => $post_objects['name'],
							'value'   => $linked_post_id,
							'compare' => 'LIKE',
						);
					} else {
						$meta_query[] = array(
							'key'   => $post_objects['name'],
							'value' => $linked_post_id,
						);
					}
				}
			}

			if ( ! empty( $meta_query ) ) {
				$args['meta_query'][] = $meta_query;
			}

		} elseif ( ( $post_objects['type'] === 'post_object' || $post_objects['type'] === 'relationship' ) && $post_type_in_acf ) {

			$related_post_ids = array();
			if ( $post_objects['return_format'] === 'object' ) {
				if ( ! empty( $post_objects['value'] ) ) {
					if ( is_array( $post_objects['value'] ) ) {
						foreach ( $post_objects['value'] as $post_ind => $post_obj ) {
							$related_post_ids[] = $post_obj->ID;
						}
					} else {
						$related_post_ids[] = $post_objects['value']->ID;
					}
				}
			} elseif ( $post_objects['return_format'] === 'id' ) {
				$related_post_ids = is_array( $post_objects['value'] ) ? $post_objects['value'] : array( $post_objects['value'] );
			}

			if ( ! $related_post_ids ) {
				$args['post__in'] = array( -1 );
			} else {
				$args['post__in'] = $related_post_ids;
			}
			
		}
	}
	return $args;
	}
}

/**
 * Handle ACF field matching queries
 */
if ( ! function_exists( 'lb_include_related_post_acf_query' ) ) {
	function lb_include_related_post_acf_query( $post_id, $args, $related_acf_field ) {

	$acf_object  = get_field_object( $related_acf_field, $post_id );
	$is_multiple = false;
	$args['meta_query'] = array(
		'relation' => 'AND',
	);

	if ( ! empty( $acf_object ) ) {
		if ( in_array( $acf_object['type'], array( 'select', 'post_object' ), true ) && ( $acf_object['multiple'] === '1' ) ) {
			$is_multiple = true;
		} elseif ( $acf_object['type'] === 'checkbox' || $acf_object['type'] === 'relationship' ) {
			$is_multiple = true;
		}

		if ( $is_multiple ) {
			$current_acf_values = maybe_unserialize( get_post_meta( $post_id, $acf_object['name'], true ) );
			if ( ! is_array( $current_acf_values ) ) {
				$current_acf_values = array( $current_acf_values );
			}

			if ( ! empty( $current_acf_values ) ) {
				$meta_query = array(
					'relation' => 'OR',
				);
				foreach ( $current_acf_values as $cur_val ) {
					$meta_query[] = array(
						'key'     => $acf_object['name'],
						'value'   => '"' . $cur_val . '"',
						'compare' => 'LIKE',
					);
				}
				$args['meta_query'][] = $meta_query;
			}
		} else {
			$current_acf_value      = get_post_meta( $post_id, $acf_object['name'], true );
			$args['meta_query'][] = array(
				'key'   => $acf_object['name'],
				'value' => $current_acf_value,
			);
		}
	}
	
	return $args;
	}
}

/**
 * Handle reverse/linked post queries (posts that link TO the current post)
 */
if ( ! function_exists( 'lb_include_linked_post_query' ) ) {
	function lb_include_linked_post_query( $post, $args, $acf_linked_acf, $post_type_choose ) {

	$acf_linked_acf_get = is_array( get_sub_field_object( $acf_linked_acf, $post->ID ) )
		? get_sub_field_object( $acf_linked_acf, $post->ID )
		: get_field_object( $acf_linked_acf, $post->ID );

	$post_id = isset( $post->ID ) ? $post->ID : 0;

	$current_post_type = get_post_type( $post_id );
	$curr_types        = is_array( $current_post_type ) ? $current_post_type : array( $current_post_type );
	$curr_types        = array_values(
		array_filter(
			array_map(
				static function ( $t ) {
					return is_string( $t ) ? strtolower( trim( $t ) ) : '';
				},
				$curr_types
			),
			static function ( $t ) {
				return $t !== '' && post_type_exists( $t );
			}
		)
	);

	$pt_choose = is_array( $post_type_choose ) ? $post_type_choose : array( $post_type_choose );
	$pt_choose = array_values(
		array_unique(
			array_filter(
				array_map(
					static function ( $t ) {
						return is_string( $t ) ? strtolower( trim( $t ) ) : '';
					},
					$pt_choose
				),
				static function ( $t ) {
					return $t !== '' && post_type_exists( $t );
				}
			)
		)
	);
	if ( empty( $pt_choose ) ) {
		$pt_choose = array( 'post' );
	}
	$args['post_type'] = $pt_choose;

	$acf_post_types = isset( $acf_linked_acf_get['post_type'] ) ? (array) $acf_linked_acf_get['post_type'] : array();
	$acf_post_types = array_values(
		array_filter(
			array_map(
				static function ( $t ) {
					return is_string( $t ) ? strtolower( trim( $t ) ) : '';
				},
				$acf_post_types
			),
			static function ( $t ) {
				return $t !== '' && post_type_exists( $t );
			}
		)
	);
	$acf_accepts_any = empty( $acf_post_types );

	$matches_current = $acf_accepts_any ? true : ( count( array_intersect( $curr_types, $acf_post_types ) ) > 0 );

	if ( ! empty( $acf_linked_acf_get ) && ( $acf_linked_acf_get['type'] === 'post_object' || $acf_linked_acf_get['type'] === 'relationship' ) ) {

		if ( $matches_current ) {
			$args['post_type'] = get_post_types( array( 'public' => true ), 'names' );
			
			if ( ( ! empty( $acf_linked_acf_get['multiple'] ) && $acf_linked_acf_get['multiple'] ) || $acf_linked_acf_get['type'] === 'relationship' ) {
				$args['meta_query'] = array(
					array(
						'key'     => $acf_linked_acf_get['name'],
						'value'   => '"' . (int) $post_id . '"',
						'compare' => 'LIKE',
					),
				);
			} else {
				$args['meta_query'] = array(
					array(
						'key'   => $acf_linked_acf_get['name'],
						'value' => (int) $post_id,
					),
				);
			}
		} else {
			$post_type_in_acf = $acf_accepts_any
				? ! empty( $pt_choose )
				: ( count( array_intersect( $pt_choose, $acf_post_types ) ) > 0 );

			if ( $post_type_in_acf ) {
				$linked_post_ids = array();

				if ( $acf_linked_acf_get['return_format'] === 'object' ) {
					if ( ! empty( $acf_linked_acf_get['value'] ) ) {
						if ( is_array( $acf_linked_acf_get['value'] ) ) {
							foreach ( $acf_linked_acf_get['value'] as $linked_post ) {
								if ( is_object( $linked_post ) && isset( $linked_post->ID ) ) {
									$linked_post_ids[] = (int) $linked_post->ID;
								}
							}
						} elseif ( is_object( $acf_linked_acf_get['value'] ) && isset( $acf_linked_acf_get['value']->ID ) ) {
							$linked_post_ids[] = (int) $acf_linked_acf_get['value']->ID;
						}
					}
				} else {
					if ( isset( $acf_linked_acf_get['value'] ) ) {
						$linked_posts    = $acf_linked_acf_get['value'];
						$linked_post_ids = is_array( $linked_posts ) ? array_map( 'intval', $linked_posts ) : array( (int) $linked_posts );
					}
				}

				if ( empty( $linked_post_ids ) ) {
					$linked_post_ids = array( -1 );
				}

				$args['post__in'] = $linked_post_ids;
			}
		}

	} elseif ( ! empty( $acf_linked_acf_get ) && $acf_linked_acf_get['type'] === 'taxonomy' ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => $acf_linked_acf_get['taxonomy'],
				'field'    => 'term_id',
				'terms'    => (array) $acf_linked_acf_get['value'],
				'operator' => 'IN',
			),
		);
	}

	if ( ! empty( $post ) ) {
		$args['post__not_in'] = array( (int) $post->ID );

		if ( ! empty( $args['post__in'] ) ) {
			$result = array_intersect( $args['post__in'], $args['post__not_in'] );
			if ( ! empty( $result ) ) {
				$args['post__in'] = array_values( array_diff( $args['post__in'], $result ) );
				if ( empty( $args['post__in'] ) ) {
					$args['post__in'] = array( 0 );
				}
			}
		}
	}

	return $args;
	}
}

/**
 * Get the parent loop's post ID from a nested loop.
 *
 * This function can be used in your module's render callback to get the post ID
 * from the parent loop when working with nested loops.
 *
 * @param array    $attrs  Module attributes (from render callback).
 * @param WP_Block $block  Block object (from render callback).
 *
 * @return int|null Parent loop post ID, or null if not found.
 */
if ( ! function_exists( 'get_parent_loop_post_id' ) ) {
	function get_parent_loop_post_id( $attrs, $block ) {
		// Check if required classes exist
		if ( ! class_exists( 'ET\Builder\FrontEnd\BlockParser\BlockParserStore' ) ) {
			return null;
		}
		
		if ( ! class_exists( 'ET\Builder\Packages\ModuleLibrary\LoopQueryRegistry' ) ) {
			return null;
		}

		// Get the current block's store instance.
		$store_instance = $block->parsed_block['storeInstance'] ?? null;
		$current_id     = $block->parsed_block['id'] ?? null;

		if ( ! $current_id || ! $store_instance ) {
			return null;
		}

		// Traverse up the block tree to find parent with loop enabled.
		$parent_block = \ET\Builder\FrontEnd\BlockParser\BlockParserStore::get_parent( $current_id, $store_instance );

		while ( $parent_block ) {
			$parent_attrs = $parent_block->attrs ?? [];

			// Check if parent has loop enabled.
			$is_loop_enabled = isset( $parent_attrs['module']['advanced']['loop']['desktop']['value']['enable'] )
				&& 'on' === $parent_attrs['module']['advanced']['loop']['desktop']['value']['enable'];

			if ( $is_loop_enabled ) {
				// Get parent's loop iteration.
				$parent_iteration = $parent_attrs['__loop_iteration'] ?? 0;

				// Get parent's loop ID - check both possible locations
				// loop_pagination_id is used in duplicated blocks during iteration
				// loopId is used in the original module configuration
				$parent_loop_id = $parent_attrs['module']['advanced']['loop']['loop_pagination_id'] 
					?? $parent_attrs['module']['advanced']['loop']['desktop']['value']['loopId'] 
					?? '';

				if ( ! empty( $parent_loop_id ) ) {
					// Get parent's query from registry.
					$parent_query = \ET\Builder\Packages\ModuleLibrary\LoopQueryRegistry::get_query( $parent_loop_id, $store_instance );

					if ( $parent_query ) {
						// Extract post ID based on query type.
						// For WP_Query (post_types).
						if ( $parent_query instanceof \WP_Query ) {
							if ( isset( $parent_query->posts[ $parent_iteration ] ) ) {
								$parent_post = $parent_query->posts[ $parent_iteration ];
								return $parent_post->ID;
							}
						}
						// For WP_Term_Query (terms).
						elseif ( $parent_query instanceof \WP_Term_Query ) {
							$terms = $parent_query->get_terms();
							if ( isset( $terms[ $parent_iteration ] ) ) {
								return $terms[ $parent_iteration ]->term_id;
							}
						}
						// For WP_User_Query (users).
						elseif ( $parent_query instanceof \WP_User_Query ) {
							$users = $parent_query->get_results();
							if ( isset( $users[ $parent_iteration ] ) ) {
								return $users[ $parent_iteration ]->ID;
							}
						}
					}
				}
			}

			// Continue up the tree.
			$parent_block = \ET\Builder\FrontEnd\BlockParser\BlockParserStore::get_parent( $parent_block->id, $store_instance );
		}

		return null;
	}
}
