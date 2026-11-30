<?php
/**
 * Loop Builder Callbacks
 * Backend processing functions for Loop Builder extensions
 *
 * @package Divi Ajax Filter
 */

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loop Builder callback functions
 */
if ( ! class_exists( 'DEAF_Loop_Builder_Callbacks' ) ) {
	class DEAF_Loop_Builder_Callbacks {

	/**
	 * Process custom post status for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_loop_post_status( $loop_data, $attrs, $block ) {
		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$post_status = isset( $loop['postStatus'] )
			? sanitize_key( $loop['postStatus'] )
			: 'publish';

		if ( ! empty( $post_status ) && isset( $loop_data['query_args'] ) ) {
			$allowed_statuses = array( 'publish', 'pending', 'draft', 'private', 'future', 'any' );
			
			if ( in_array( $post_status, $allowed_statuses, true ) ) {
				$loop_data['query_args']['post_status'] = $post_status;
			}
		}

		return $loop_data;
	}

	/**
	 * Process relationship type for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_loop_relationship_type( $loop_data, $attrs, $block ) {
		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$display_type = isset( $loop['displayType'] )
			? sanitize_key( $loop['displayType'] )
			: 'default';

		if ( $display_type === 'default' || ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		
		$current_post = is_singular() ? get_queried_object() : null;
		$current_post_id = $current_post ? $current_post->ID : 0;

		switch ( $display_type ) {
			case 'categories':
				if ( $current_post && function_exists( 'lb_include_related_post_query' ) ) {
					$related_args = lb_include_related_post_query(
						$current_post,
						$args,
						'',
						'',
						$args['post_type'],
						'categories',
						'',
						'off',
						'',
						'',
						'',
						'',
						'off',
						$current_post_id,
						'default'
					);
					$args = array_merge( $args, $related_args );
				}
				break;

			case 'tags':
				if ( $current_post && function_exists( 'lb_include_related_post_query' ) ) {
					$related_args = lb_include_related_post_query(
						$current_post,
						$args,
						'',
						'',
						$args['post_type'],
						'tags',
						'',
						'off',
						'',
						'',
						'',
						'',
						'off',
						$current_post_id,
						''
					);
					$args = array_merge( $args, $related_args );
				}
				break;

			case 'custom_taxonomy':
				$taxonomy_name = isset( $loop['relatedTaxonomy'] )
					? sanitize_text_field( $loop['relatedTaxonomy'] )
					: '';
				
				if ( $current_post && ! empty( $taxonomy_name ) && function_exists( 'lb_include_related_post_query' ) ) {
					$related_args = lb_include_related_post_query(
						$current_post,
						$args,
						'',
						'',
						$args['post_type'],
						'taxonomy',
						'',
						'off',
						$taxonomy_name,
						'',
						'',
						'',
						'off',
						$current_post_id,
						''
					);
					$args = array_merge( $args, $related_args );
				}
				break;

			case 'post_object':
				$direction = isset( $loop['relationshipDirection'] )
					? sanitize_key( $loop['relationshipDirection'] )
					: 'forward';
				$acf_field_forward = isset( $loop['relatedPostObject'] )
					? sanitize_text_field( $loop['relatedPostObject'] )
					: '';
				$acf_field_reverse = isset( $loop['linkedPostACF'] )
					? sanitize_text_field( $loop['linkedPostACF'] )
					: '';
				$specific_post_object = isset( $loop['specificPostObject'] )
					? sanitize_key( $loop['specificPostObject'] )
					: 'on';

			if ( $direction === 'reverse' && ! empty( $acf_field_reverse ) && function_exists( 'lb_include_linked_post_query' ) ) {
				$linked_args = lb_include_linked_post_query(
					$current_post,
					$args,
					$acf_field_reverse,
					$args['post_type']
				);
				$args = array_merge( $args, $linked_args );
			} elseif ( $direction === 'forward' && ! empty( $acf_field_forward ) && $current_post && function_exists( 'lb_include_related_post_query' ) ) {
					$related_args = lb_include_related_post_query(
							$current_post,
							$args,
							'',
							'',
							$args['post_type'],
							'post_object',
							$acf_field_forward,
							$specific_post_object,
							'',
							'',
							'',
							'',
							'off',
							$current_post_id,
							''
						);
						$args = array_merge( $args, $related_args );
				}
				break;

			case 'acf_field':
				$acf_field_name = isset( $loop['relatedACF'] )
					? sanitize_text_field( $loop['relatedACF'] )
					: '';
				
				if ( $current_post && ! empty( $acf_field_name ) && function_exists( 'lb_include_related_post_query' ) ) {
					$related_args = lb_include_related_post_query(
						$current_post,
						$args,
						'',
						'',
						$args['post_type'],
						'acf_field',
						'',
						'off',
						'',
						$acf_field_name,
						'',
						'',
						'off',
						$current_post_id,
						''
					);
					$args = array_merge( $args, $related_args );
				}
				break;

			case 'users_posts':
				$args = apply_filters( 'daf_postloop_query_users_posts_args', $args );
				break;
		}

		return $loop_data;
	}

	/**
	 * Process ACF Date Picker sorting for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_loop_acf_date_picker_sorting( $loop_data, $attrs, $block ) {
		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$order_by = isset( $loop['orderBy'] )
			? sanitize_key( $loop['orderBy'] )
			: '';

		if ( $order_by !== 'acf_date_picker' || ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$acf_date_picker_field = isset( $loop['sortOrderDatePicker'] )
			? sanitize_text_field( $loop['sortOrderDatePicker'] )
			: '';
		$acf_date_picker_method = isset( $loop['sortOrderDatePickerMethod'] )
			? sanitize_key( $loop['sortOrderDatePickerMethod'] )
			: 'default';
		$acf_date_picker_custom_day = isset( $loop['sortOrderDatePickerCustomDay'] )
			? absint( $loop['sortOrderDatePickerCustomDay'] )
			: 30;
		$order_asc_desc = isset( $loop['order'] )
			? sanitize_key( $loop['order'] )
			: 'ASC';

		if ( empty( $acf_date_picker_field ) || ! function_exists( 'get_field_object' ) ) {
			return $loop_data;
		}

		$acf_get = get_field_object( $acf_date_picker_field );
		if ( ! $acf_get ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array();
		
		$field_orderby = 'meta_value_num';
		$meta_type = 'DATE';
		if ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_time_picker' ) {
			$field_orderby = 'meta_value';
			$meta_type = 'DATETIME';
		}

		if ( is_array( $meta_query ) && ! empty( $meta_query ) ) {
			foreach ( $meta_query as $key => $query ) {
				if ( is_array( $query ) && isset( $query['key'] ) && $query['key'] === $acf_get['name'] ) {
					unset( $meta_query[ $key ] );
				}
			}
		}

		switch ( $acf_date_picker_method ) {
			case 'today':
				$args['meta_key'] = $acf_get['name'];
				$args['orderby'] = $field_orderby;
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => '=',
					'value' => gmdate( 'Y-m-d' ),
					'type' => 'DATE',
				);
				break;

			case 'today_future':
				$args['meta_key'] = $acf_get['name'];
				$args['orderby'] = $field_orderby;
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => '>=',
					'value' => gmdate( 'Y-m-d' ),
					'type' => $meta_type,
				);
				if ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_time_picker' ) {
					$args['meta_type'] = 'DATETIME';
				}
				break;

			case 'today_30':
				$args['meta_key'] = $acf_get['name'];
				$args['orderby'] = $field_orderby;
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => '>=',
					'value' => gmdate( 'Y-m-d' ),
					'type' => $meta_type,
				);
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => '<=',
					'value' => gmdate( 'Y-m-d', strtotime( '+' . $acf_date_picker_custom_day . ' days' ) ),
					'type' => $meta_type,
				);
				if ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_time_picker' ) {
					$args['meta_type'] = 'DATETIME';
				}
				break;

			case 'before_today':
				$args['meta_key'] = $acf_get['name'];
				$args['orderby'] = $field_orderby;
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => '<',
					'value' => gmdate( 'Y-m-d' ),
					'type' => $meta_type,
				);
				break;

			case 'last_week':
				$args['meta_key'] = $acf_get['name'];
				$args['orderby'] = $field_orderby;
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => 'BETWEEN',
					'value' => array( gmdate( 'Y-m-d', strtotime( '-7 days' ) ), gmdate( 'Y-m-d' ) ),
					'type' => $meta_type,
				);
				if ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_time_picker' ) {
					$args['meta_type'] = 'DATETIME';
				}
				break;

			case 'past_30':
				$args['meta_key'] = $acf_get['name'];
				$args['orderby'] = $field_orderby;
				$meta_query[] = array(
					'key' => $acf_get['name'],
					'compare' => 'BETWEEN',
					'value' => array( gmdate( 'Y-m-d', strtotime( '-' . $acf_date_picker_custom_day . ' days' ) ), gmdate( 'Y-m-d', strtotime( '-1 days' ) ) ),
					'type' => $meta_type,
				);
				if ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_time_picker' ) {
					$args['meta_type'] = 'DATETIME';
				}
				break;

			default:
				if ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_time_picker' ) {
					$args['orderby'] = 'meta_value';
					$args['meta_type'] = 'DATETIME';
				} elseif ( isset( $acf_get['type'] ) && $acf_get['type'] === 'date_picker' ) {
					$args['orderby'] = 'meta_value_num';
				} else {
					$args['orderby'] = 'meta_value';
				}
				$args['meta_key'] = $acf_get['name'];
				break;
		}

		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query;
		}

	return $loop_data;
	}

	/**
	 * Process Published Date sorting for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_loop_published_date_sorting( $loop_data, $attrs, $block ) {
		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$order_by = isset( $loop['orderBy'] )
			? sanitize_key( $loop['orderBy'] )
			: '';

		if ( $order_by !== 'date' || ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$published_date_method = isset( $loop['sortOrderPublishedDateMethod'] )
			? sanitize_key( $loop['sortOrderPublishedDateMethod'] )
			: 'default';
		$published_date_custom_day = isset( $loop['sortOrderPublishedDateCustomDay'] )
			? absint( $loop['sortOrderPublishedDateCustomDay'] )
			: 30;
		$order_asc_desc = isset( $loop['order'] )
			? sanitize_key( $loop['order'] )
			: 'ASC';

		$args = &$loop_data['query_args'];
		
		$args['orderby'] = 'date';

		switch ( $published_date_method ) {
			case 'today':
				$args['date_query'] = array(
					array(
						'year'  => gmdate( 'Y' ),
						'month' => gmdate( 'n' ),
						'day'   => gmdate( 'j' ),
					),
				);
				break;

			case 'today_future':
				$args['date_query'] = array(
					array(
						'after' => gmdate( 'Y-m-d' ),
						'inclusive' => true,
					),
				);
				break;

			case 'today_30':
				$args['date_query'] = array(
					array(
						'after' => gmdate( 'Y-m-d' ),
						'before' => gmdate( 'Y-m-d', strtotime( '+' . $published_date_custom_day . ' days' ) ),
						'inclusive' => true,
					),
				);
				break;

			case 'before_today':
				$args['date_query'] = array(
					array(
						'before' => gmdate( 'Y-m-d' ),
						'inclusive' => false,
					),
				);
				break;

			case 'last_week':
				$args['date_query'] = array(
					array(
						'after' => gmdate( 'Y-m-d', strtotime( '-7 days' ) ),
						'before' => gmdate( 'Y-m-d' ),
						'inclusive' => true,
					),
				);
				break;

			case 'past_30':
				$args['date_query'] = array(
					array(
						'after' => gmdate( 'Y-m-d', strtotime( '-' . $published_date_custom_day . ' days' ) ),
						'before' => gmdate( 'Y-m-d', strtotime( '-1 days' ) ),
						'inclusive' => true,
					),
				);
				break;

			default:
				break;
		}

		return $loop_data;
	}

	public static function process_acf_sorting( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$orderby = isset( $loop_data['query_args']['orderby'] ) 
			? $loop_data['query_args']['orderby'] 
			: '';

		if ( $orderby !== 'acf_sort_field' && $orderby !== 'acf_sort_date' ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$args = &$loop_data['query_args'];

		if ( $orderby === 'acf_sort_field' ) {
			$acf_field_name = isset( $loop['acfSortField'] )
				? sanitize_text_field( $loop['acfSortField'] )
				: '';
			$acf_field_type = isset( $loop['acfSortType'] )
				? sanitize_key( $loop['acfSortType'] )
				: 'string';

			if ( empty( $acf_field_name ) ) {
				return $loop_data;
			}

		if ( ! function_exists( 'get_field_object' ) ) {
			return $loop_data;
		}

		$acf_field = get_field_object( $acf_field_name );
		if ( ! $acf_field || ! isset( $acf_field['name'] ) ) {
			return $loop_data;
		}

		$args['meta_key'] = $acf_field['name'];

			if ( $acf_field_type === 'numeric' ) {
				$args['orderby'] = 'meta_value_num';
				$args['meta_type'] = 'NUMERIC';
			} else {
				$args['orderby'] = 'meta_value';
			}
		}

		if ( $orderby === 'acf_sort_date' ) {
			$acf_date_field = isset( $loop['acfSortDateField'] )
				? sanitize_text_field( $loop['acfSortDateField'] )
				: '';

			if ( empty( $acf_date_field ) ) {
				return $loop_data;
			}

			if ( ! function_exists( 'get_field_object' ) ) {
				return $loop_data;
			}

			$acf_field = get_field_object( $acf_date_field );
			if ( ! $acf_field || ! isset( $acf_field['name'] ) ) {
				return $loop_data;
			}

			$args['meta_key'] = $acf_field['name'];
			$args['orderby'] = 'meta_value';
		}

		return $loop_data;
	}

	/**
	 * Process multiple orderby for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_multiple_orderby( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$orderby = isset( $loop_data['query_args']['orderby'] ) 
			? $loop_data['query_args']['orderby'] 
			: '';

		if ( $orderby !== 'multiple_orderby' ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$args = &$loop_data['query_args'];
		$orderby_array = array();
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array();

		for ( $i = 1; $i <= 5; $i++ ) {
			$field_key = 'multipleOrderByField' . $i;
			$order_key = 'multipleOrderByOrder' . $i;
			$meta_key_name = 'multipleOrderByMeta' . $i;
			$acf_key_name = 'multipleOrderByAcf' . $i;

			$field = isset( $loop[ $field_key ] ) ? sanitize_key( $loop[ $field_key ] ) : '';
			$order = isset( $loop[ $order_key ] ) ? strtoupper( sanitize_key( $loop[ $order_key ] ) ) : 'DESC';
			$meta_key = isset( $loop[ $meta_key_name ] ) ? sanitize_text_field( $loop[ $meta_key_name ] ) : '';
			$acf_field_name = isset( $loop[ $acf_key_name ] ) ? sanitize_text_field( $loop[ $acf_key_name ] ) : '';

			if ( empty( $field ) ) {
				continue;
			}

			if ( 'id' === $field ) {
				$field = 'ID';
			}

			if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
				$order = 'DESC';
			}

			if ( $field === 'acf_field' && ! empty( $acf_field_name ) && function_exists( 'get_field_object' ) ) {
				$acf_field_obj = get_field_object( $acf_field_name );
				if ( $acf_field_obj && isset( $acf_field_obj['name'] ) ) {
					$clause_key = 'acf_clause_' . $i;
					$meta_query[ $clause_key ] = array(
						'key' => $acf_field_obj['name'],
						'compare' => 'EXISTS',
					);
					$orderby_array[ $clause_key ] = $order;
				}
			} elseif ( in_array( $field, array( 'meta_value', 'meta_value_num' ), true ) && ! empty( $meta_key ) ) {
				$clause_key = 'meta_clause_' . $i;
				$meta_query[ $clause_key ] = array(
					'key' => $meta_key,
					'compare' => 'EXISTS',
				);
				$orderby_array[ $clause_key ] = $order;
			} else {
				$orderby_array[ $field ] = $order;
			}
		}

		if ( ! empty( $orderby_array ) ) {
			$args['orderby'] = $orderby_array;
			
			unset( $args['order'] );
			
			if ( ! empty( $meta_query ) ) {
				$args['meta_query'] = $meta_query;
			}
		}

		return $loop_data;
	}

	/**
	 * Process term AND logic for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_term_and_logic( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$include_terms_and_logic = isset( $loop['includeTermsAndLogic'] )
			? sanitize_key( $loop['includeTermsAndLogic'] )
			: 'off';
		$exclude_terms_and_logic = isset( $loop['excludeTermsAndLogic'] )
			? sanitize_key( $loop['excludeTermsAndLogic'] )
			: 'off';

		if ( $include_terms_and_logic === 'off' && $exclude_terms_and_logic === 'off' ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];

		if ( ! isset( $args['tax_query'] ) || ! is_array( $args['tax_query'] ) ) {
			return $loop_data;
		}

		$new_tax_query = array();
		$has_exclude = false;

		foreach ( $args['tax_query'] as $key => $tax_query_clause ) {
			if ( $key === 'relation' ) {
				continue;
			}

			if ( ! is_array( $tax_query_clause ) ) {
				continue;
			}

			if ( isset( $tax_query_clause['operator'] ) && $tax_query_clause['operator'] === 'NOT IN' ) {
				$has_exclude = true;
			}

			if ( isset( $tax_query_clause['operator'] ) && $tax_query_clause['operator'] === 'IN' && $include_terms_and_logic === 'on' ) {
				if ( isset( $tax_query_clause['terms'] ) && is_array( $tax_query_clause['terms'] ) && count( $tax_query_clause['terms'] ) > 1 ) {
					$taxonomy = isset( $tax_query_clause['taxonomy'] ) ? $tax_query_clause['taxonomy'] : '';
					$field = isset( $tax_query_clause['field'] ) ? $tax_query_clause['field'] : 'term_id';
					
					foreach ( $tax_query_clause['terms'] as $term ) {
						$new_tax_query[] = array(
							'taxonomy' => $taxonomy,
							'field'    => $field,
							'terms'    => array( $term ),
							'operator' => 'IN',
						);
					}
				} else {
					$new_tax_query[] = $tax_query_clause;
				}
			} elseif ( isset( $tax_query_clause['operator'] ) && $tax_query_clause['operator'] === 'NOT IN' && $exclude_terms_and_logic === 'on' ) {
				if ( isset( $tax_query_clause['terms'] ) && is_array( $tax_query_clause['terms'] ) && count( $tax_query_clause['terms'] ) > 1 ) {
					$taxonomy = isset( $tax_query_clause['taxonomy'] ) ? $tax_query_clause['taxonomy'] : '';
					$field = isset( $tax_query_clause['field'] ) ? $tax_query_clause['field'] : 'term_id';
					
					foreach ( $tax_query_clause['terms'] as $term ) {
						$new_tax_query[] = array(
							'taxonomy' => $taxonomy,
							'field'    => $field,
							'terms'    => array( $term ),
							'operator' => 'NOT IN',
						);
					}
				} else {
					$new_tax_query[] = $tax_query_clause;
				}
			} else {
				$new_tax_query[] = $tax_query_clause;
			}
		}

		if ( ! empty( $new_tax_query ) ) {
			if ( $include_terms_and_logic === 'on' && ! $has_exclude ) {
				$new_tax_query['relation'] = 'AND';
			} elseif ( $exclude_terms_and_logic === 'on' && $has_exclude ) {
				$new_tax_query['relation'] = 'AND';
			} elseif ( isset( $args['tax_query']['relation'] ) ) {
				$new_tax_query['relation'] = $args['tax_query']['relation'];
			}

			$args['tax_query'] = $new_tax_query;
		}

		return $loop_data;
	}

		/**
	 * Process author filter for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_loop_author_filter( $loop_data, $attrs, $block ) {
		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$author_filter = isset( $loop['authorFilter'] )
			? $loop['authorFilter']
			: array();

		if ( empty( $author_filter ) || ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( is_string( $author_filter ) ) {
			$author_filter = array( $author_filter );
		}

		if ( ! is_array( $author_filter ) ) {
			return $loop_data;
		}

		$author_filter = array_filter( $author_filter, function( $author_id ) {
			return $author_id !== 'none' && ! empty( $author_id );
		} );

		if ( empty( $author_filter ) ) {
			return $loop_data;
		}

		$author_ids = array_map( 'absint', $author_filter );
		$author_ids = array_filter( $author_ids );

		if ( ! empty( $author_ids ) ) {
			$loop_data['query_args']['author__in'] = $author_ids;
		}

		return $loop_data;
	}
	/**
	 * Process custom field sorting for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_custom_field_sorting( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$orderby = isset( $loop_data['query_args']['orderby'] ) 
			? $loop_data['query_args']['orderby'] 
			: '';

		if ( $orderby !== 'custom_field' ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$meta_key = isset( $loop['customFieldMetaKey'] )
			? sanitize_text_field( $loop['customFieldMetaKey'] )
			: '';

		$sort_type = isset( $loop['customFieldSortType'] )
			? sanitize_key( $loop['customFieldSortType'] )
			: 'alphabetical';

		if ( empty( $meta_key ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		$args['meta_key'] = $meta_key;

		if ( $sort_type === 'numerical' ) {
			$args['orderby'] = 'meta_value_num';
			$args['meta_type'] = 'NUMERIC';
		} else {
			$args['orderby'] = 'meta_value';
		}

	return $loop_data;
	}

	/**
	 * Process on sale filter for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function dlex_apply_on_sale_filter( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$on_sale_toggle = isset( $loop['onSaleToggle'] )
			? sanitize_key( $loop['onSaleToggle'] )
			: 'off';

		if ( $on_sale_toggle !== 'on' ) {
			return $loop_data;
		}

		$product_ids_on_sale = wc_get_product_ids_on_sale();

		if ( empty( $product_ids_on_sale ) ) {
			$loop_data['query_args']['post__in'] = array( 0 );
		} else {
			$loop_data['query_args']['post__in'] = $product_ids_on_sale;
		}

		return $loop_data;
	}

	/**
	 * Apply featured products filter for WooCommerce
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_featured_products_filter( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$featured_only = isset( $loop['featuredProductsOnly'] )
			? sanitize_key( $loop['featuredProductsOnly'] )
			: 'off';

		if ( $featured_only !== 'on' ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];

		if ( ! isset( $args['tax_query'] ) ) {
			$args['tax_query'] = array();
		}

		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => 'featured',
			'operator' => 'IN',
		);

		return $loop_data;
	}

	public static function dlex_apply_min_rating_filter( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$rating_min = isset( $loop['ratingMin'] )
			? sanitize_text_field( $loop['ratingMin'] )
			: 'all';

		if ( $rating_min === 'all' || empty( $rating_min ) ) {
			return $loop_data;
		}

		$rating_value = absint( $rating_min );

		if ( $rating_value < 2 || $rating_value > 4 ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array();

		$meta_query[] = array(
			'key'     => '_wc_average_rating',
			'value'   => $rating_value,
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);

		$args['meta_query'] = $meta_query;

		return $loop_data;
	}

	public static function dlex_apply_has_reviews_filter( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$has_reviews = isset( $loop['hasReviews'] )
			? sanitize_key( $loop['hasReviews'] )
			: 'off';

		if ( $has_reviews !== 'on' ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array();

		$meta_query[] = array(
			'key'     => '_wc_review_count',
			'value'   => 1,
			'compare' => '>=',
			'type'    => 'NUMERIC',
		);

		$args['meta_query'] = $meta_query;

		return $loop_data;
	}

	/**
	 * Apply WooCommerce sorting for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function dlex_apply_sort_by( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$orderby = isset( $loop_data['query_args']['orderby'] ) 
			? $loop_data['query_args']['orderby'] 
			: '';

		$woo_orderby_values = array(
			'woo_newest',
			'woo_best_selling',
			'woo_highest_rated',
			'woo_most_reviewed',
			'woo_price_low_high',
			'woo_price_high_low',
			'woo_discount_percent',
		);

		if ( ! in_array( $orderby, $woo_orderby_values, true ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];

		switch ( $orderby ) {
			case 'woo_newest':
				$args['orderby'] = 'date';
				$args['order'] = 'DESC';
				break;

			case 'woo_best_selling':
				$args['meta_key'] = 'total_sales';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'DESC';
				break;

			case 'woo_highest_rated':
				$args['meta_key'] = '_wc_average_rating';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'DESC';
				break;

			case 'woo_most_reviewed':
				$args['meta_key'] = '_wc_review_count';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'DESC';
				break;

			case 'woo_price_low_high':
				$args['meta_key'] = '_price';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'ASC';
				break;

			case 'woo_price_high_low':
				$args['meta_key'] = '_price';
				$args['orderby'] = 'meta_value_num';
				$args['order'] = 'DESC';
				break;

			case 'woo_discount_percent':
				add_filter( 'posts_clauses', array( __CLASS__, 'add_discount_percent_sorting_clauses' ), 10, 2 );
				$args['orderby'] = 'woo_discount_percent';
				$args['order'] = 'DESC';
				break;
		}

		return $loop_data;
	}

	/**
	 * Add SQL clauses for discount percentage sorting
	 *
	 * @param array $clauses The query clauses
	 * @param WP_Query $query The WP_Query instance
	 * @return array Modified clauses
	 */
	public static function add_discount_percent_sorting_clauses( $clauses, $query ) {
		global $wpdb;

		if ( isset( $query->query_vars['orderby'] ) && $query->query_vars['orderby'] === 'woo_discount_percent' ) {
			$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS pm_regular ON ({$wpdb->posts}.ID = pm_regular.post_id AND pm_regular.meta_key = '_regular_price')";
			$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS pm_sale ON ({$wpdb->posts}.ID = pm_sale.post_id AND pm_sale.meta_key = '_sale_price')";

			$clauses['fields'] .= ", CASE 
				WHEN pm_sale.meta_value IS NOT NULL AND pm_sale.meta_value != '' AND pm_regular.meta_value > 0 
				THEN ((pm_regular.meta_value - pm_sale.meta_value) / pm_regular.meta_value * 100) 
				ELSE 0 
			END AS discount_percent_value";

			$order = isset( $query->query_vars['order'] ) && strtoupper( $query->query_vars['order'] ) === 'ASC' ? 'ASC' : 'DESC';
			$clauses['orderby'] = "discount_percent_value {$order}";

			remove_filter( 'posts_clauses', array( __CLASS__, 'add_discount_percent_sorting_clauses' ), 10 );
		}

		return $clauses;
	}

	/**
	 * Exclude out of stock products from Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function dlex_apply_exclude_oos_filter( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$exclude_oos = isset( $loop['excludeOutOfStock'] )
			? sanitize_key( $loop['excludeOutOfStock'] )
			: 'on';

		if ( $exclude_oos !== 'on' ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];

		if ( ! isset( $args['tax_query'] ) ) {
			$args['tax_query'] = array();
		}

		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => 'outofstock',
			'operator' => 'NOT IN',
		);

		return $loop_data;
	}

	/**
	 * Apply price range filter for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function dlex_apply_price_range( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$min_price = isset( $loop['priceRangeMin'] )
			? sanitize_text_field( $loop['priceRangeMin'] )
			: '';

		$max_price = isset( $loop['priceRangeMax'] )
			? sanitize_text_field( $loop['priceRangeMax'] )
			: '';

		if ( empty( $min_price ) && empty( $max_price ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array();

		if ( ! empty( $min_price ) && ! empty( $max_price ) ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => array( floatval( $min_price ), floatval( $max_price ) ),
				'type'    => 'NUMERIC',
				'compare' => 'BETWEEN',
			);
		} elseif ( ! empty( $min_price ) ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => floatval( $min_price ),
				'type'    => 'NUMERIC',
				'compare' => '>=',
			);
		} elseif ( ! empty( $max_price ) ) {
			$meta_query[] = array(
				'key'     => '_price',
				'value'   => floatval( $max_price ),
				'type'    => 'NUMERIC',
				'compare' => '<=',
			);
		}

		if ( ! empty( $meta_query ) ) {
			$args['meta_query'] = $meta_query;
		}

		return $loop_data;
	}

	public static function dlex_apply_product_type( $loop_data, $attrs, $block ) {
		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$product_type = isset( $loop['productType'] )
			? sanitize_key( $loop['productType'] )
			: 'all';

		if ( $product_type === 'all' || ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		
		$taxonomy_types = array( 'simple', 'variable', 'grouped', 'external' );
		$meta_types = array( 'virtual', 'downloadable' );
		
		if ( in_array( $product_type, $taxonomy_types, true ) ) {
			if ( ! isset( $args['tax_query'] ) ) {
				$args['tax_query'] = array();
			}

			$args['tax_query'][] = array(
				'taxonomy' => 'product_type',
				'field'    => 'slug',
				'terms'    => $product_type,
				'operator' => 'IN',
			);
		} elseif ( in_array( $product_type, $meta_types, true ) ) {
			if ( ! isset( $args['meta_query'] ) ) {
				$args['meta_query'] = array();
			}

			$args['meta_query'][] = array(
				'key'     => '_' . $product_type,
				'value'   => 'yes',
				'compare' => '=',
			);
		}

		return $loop_data;
	}

	/**
	 * Process recently purchased filter for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_recently_purchased( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$recently_purchased = isset( $loop['recentlyPurchased'] )
			? sanitize_key( $loop['recentlyPurchased'] )
			: 'off';

		if ( $recently_purchased !== 'on' ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$days = isset( $loop['recentlyPurchasedDays'] )
			? absint( $loop['recentlyPurchasedDays'] )
			: 30;

		if ( $days <= 0 ) {
			$days = 30;
		}

		$args = &$loop_data['query_args'];

		$date_after = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $days . ' days' ) );

		$order_args = array(
			'limit'        => -1,
			'status'       => array( 'wc-completed', 'wc-processing' ),
			'date_created' => '>' . $date_after,
			'return'       => 'ids',
		);

		$orders = wc_get_orders( $order_args );

		$product_ids = array();

		if ( ! empty( $orders ) ) {
			foreach ( $orders as $order_id ) {
				$order = wc_get_order( $order_id );
				if ( ! $order ) {
					continue;
				}

				foreach ( $order->get_items() as $item ) {
					$product_id = $item->get_product_id();
					if ( $product_id ) {
						$product_ids[] = $product_id;
					}
				}
			}
		}

		$product_ids = array_unique( $product_ids );

		if ( empty( $product_ids ) ) {
			$args['post__in'] = array( 0 );
		} else {
			$args['post__in'] = $product_ids;
		}

		return $loop_data;
	}

	public static function dlex_apply_brand_filter( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			return $loop_data;
		}

		$post_type = isset( $loop_data['query_args']['post_type'] )
			? $loop_data['query_args']['post_type']
			: '';

		if ( ! in_array( 'product', (array) $post_type, true ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$brand_filter = isset( $loop['brandFilter'] )
			? $loop['brandFilter']
			: array();

		if ( empty( $brand_filter ) ) {
			return $loop_data;
		}

		if ( is_string( $brand_filter ) ) {
			$brand_filter = array( $brand_filter );
		}

		if ( ! is_array( $brand_filter ) ) {
			return $loop_data;
		}

		$brand_filter = array_filter( $brand_filter, function( $brand_id ) {
			return $brand_id !== 'all' && ! empty( $brand_id );
		} );

		if ( empty( $brand_filter ) ) {
			return $loop_data;
		}

		$brand_ids = array_map( 'absint', $brand_filter );
		$brand_ids = array_filter( $brand_ids );

		if ( empty( $brand_ids ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];

		if ( ! isset( $args['tax_query'] ) ) {
			$args['tax_query'] = array();
		}

		$args['tax_query'][] = array(
			'taxonomy' => 'product_brand',
			'field'    => 'term_id',
			'terms'    => $brand_ids,
			'operator' => 'IN',
		);

		return $loop_data;
	}
	}
}
