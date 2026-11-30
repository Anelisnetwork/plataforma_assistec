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
	 * Normalize Divi loop query type values.
	 *
	 * @param string $query_type Raw query type.
	 * @return string
	 */
	private static function normalize_query_type( $query_type ) {
		$query_type = is_string( $query_type ) ? strtolower( trim( $query_type ) ) : '';
		switch ( $query_type ) {
			case 'post_type':
			case 'post_types':
				return 'post_types';
			case 'post_taxonomy':
			case 'post_taxonomies':
			case 'term':
			case 'terms':
				return 'post_taxonomies';
			case 'user':
			case 'users':
			case 'user_role':
			case 'user_roles':
				return 'user_roles';
			case 'menu':
			case 'menus':
				return 'menus';
			default:
				return $query_type;
		}
	}

	/**
	 * Get normalized loop query type from module attrs.
	 *
	 * @param array $loop Loop settings array.
	 * @return string
	 */
	private static function get_loop_query_type( $loop ) {
		$query_type = '';
		if ( isset( $loop['queryType'] ) ) {
			$query_type = $loop['queryType'];
		} elseif ( isset( $loop['query_type'] ) ) {
			$query_type = $loop['query_type'];
		}

		return self::normalize_query_type( $query_type );
	}

	/**
	 * Determine whether current loop args target terms.
	 *
	 * @param array $loop Loop settings array.
	 * @param array $args Query args.
	 * @return bool
	 */
	private static function is_terms_query( $loop, $args ) {
		if ( self::get_loop_query_type( $loop ) === 'post_taxonomies' ) {
			return true;
		}

		if ( isset( $args['taxonomy'] ) || isset( $args['object_ids'] ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Apply term relationship constraints using current context post ID.
	 *
	 * @param array        $args Query args.
	 * @param int          $context_post_id Context post ID.
	 * @param string|array $taxonomy Taxonomy or list of taxonomies.
	 * @return array
	 */
	private static function apply_term_relationship_constraints( $args, $context_post_id, $taxonomy ) {
		$taxonomy_list = is_array( $taxonomy ) ? $taxonomy : array( $taxonomy );
		$taxonomy_list = array_values(
			array_filter(
				array_map(
					static function ( $tx ) {
						return is_string( $tx ) ? sanitize_key( $tx ) : '';
					},
					$taxonomy_list
				),
				static function ( $tx ) {
					return ! empty( $tx ) && taxonomy_exists( $tx );
				}
			)
		);

		if ( empty( $taxonomy_list ) ) {
			return $args;
		}

		if ( $context_post_id <= 0 ) {
			$args['include'] = array( 0 );
			return $args;
		}

		$args['taxonomy'] = count( $taxonomy_list ) === 1 ? $taxonomy_list[0] : $taxonomy_list;
		$args['object_ids'] = array( $context_post_id );

		return $args;
	}

	/**
	 * When sorting terms by term meta, WordPress uses an INNER JOIN on termmeta, which drops
	 * terms that have no row for the sort key. Switch that join to LEFT + key in ON so all
	 * terms remain and empty meta sorts as NULL.
	 *
	 * Only runs when {@see deaf_include_empty_term_meta_sort} is set and there is no meta_query
	 * (value filters must keep excluding non-matching terms).
	 *
	 * @param string[] $clauses    Clauses for the terms query.
	 * @param string[] $taxonomies Taxonomies being queried.
	 * @param array    $args       Query arguments.
	 * @return string[]
	 */
	public static function filter_terms_clauses_include_missing_meta_for_sort( $clauses, $taxonomies, $args ) {
		if ( empty( $args['deaf_include_empty_term_meta_sort'] ) || empty( $args['meta_key'] ) ) {
			return $clauses;
		}

		if ( ! empty( $args['meta_query'] ) ) {
			return $clauses;
		}

		$orderby = isset( $args['orderby'] ) ? $args['orderby'] : '';
		if ( ! in_array( $orderby, array( 'meta_value', 'meta_value_num' ), true ) ) {
			return $clauses;
		}

		$meta_key = $args['meta_key'];
		if ( ! is_string( $meta_key ) || '' === $meta_key ) {
			return $clauses;
		}

		global $wpdb;
		$table       = $wpdb->termmeta;
		$table_esc   = preg_quote( $table, '/' );
		$meta_key_sql = esc_sql( $meta_key );
		$key_esc     = preg_quote( $meta_key_sql, '/' );
		$join        = $clauses['join'];
		$alias       = '';
		$updated     = false;

		// INNER JOIN wp_termmeta AS mt1 ON ( t.term_id = mt1.term_id )
		$pattern_aliased = '/INNER JOIN\s+' . $table_esc . '\s+AS\s+([a-zA-Z0-9_]+)\s+ON\s*\(\s*t\.term_id\s*=\s*\1\.term_id\s*\)/';
		if ( preg_match( $pattern_aliased, $join, $m ) ) {
			$alias = $m[1];
			$new   = preg_replace(
				$pattern_aliased,
				'LEFT JOIN ' . $table . ' AS ' . $alias . " ON ( t.term_id = {$alias}.term_id AND {$alias}.meta_key = '{$meta_key_sql}' )",
				$join,
				1
			);
			if ( is_string( $new ) && $new !== $join ) {
				$join    = $new;
				$updated = true;
			}
		}

		// INNER JOIN wp_termmeta ON ( t.term_id = wp_termmeta.term_id ) — first alias is full table name.
		if ( ! $updated ) {
			$pattern_bare = '/INNER JOIN\s+(' . $table_esc . ')\s+ON\s*\(\s*t\.term_id\s*=\s*\1\.term_id\s*\)/';
			if ( preg_match( $pattern_bare, $join, $m ) ) {
				$alias = $m[1];
				$new   = preg_replace(
					$pattern_bare,
					'LEFT JOIN ' . $table . " ON ( t.term_id = {$table}.term_id AND {$table}.meta_key = '{$meta_key_sql}' )",
					$join,
					1
				);
				if ( is_string( $new ) && $new !== $join ) {
					$join    = $new;
					$updated = true;
				}
			}
		}

		if ( ! $updated || '' === $alias ) {
			return $clauses;
		}

		$clauses['join']  = $join;
		$clauses['where'] = isset( $clauses['where'] ) ? $clauses['where'] : '';
		$alias_esc        = preg_quote( $alias, '/' );

		$strip_patterns = array(
			'/\s+AND\s*\(\s*\(\s*' . $alias_esc . '\.meta_key\s*=\s*\'' . $key_esc . '\'\s*\)\s*\)/',
			'/\s+AND\s*\(\s*' . $alias_esc . '\.meta_key\s*=\s*\'' . $key_esc . '\'\s*\)/',
			'/\(\s*' . $alias_esc . '\.meta_key\s*=\s*\'' . $key_esc . '\'\s*\)\s+AND\s*/',
		);

		foreach ( $strip_patterns as $pattern ) {
			$clauses['where'] = preg_replace( $pattern, '', $clauses['where'] );
		}

		$clauses['where'] = preg_replace( '/\s+AND\s+AND/', ' AND', $clauses['where'] );
		$clauses['where'] = trim( preg_replace( '/^\s*AND\s+/', '', $clauses['where'] ) );

		return $clauses;
	}

	/**
	 * Process custom post status for Loop Builder
	 *
	 * @param array $loop_data The loop data containing query args
	 * @param array $attrs The block attributes
	 * @param array $block The block data
	 * @return array Modified loop data
	 */
	public static function process_loop_post_status( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		// Do not default to publish: unset means leave Divi/core query defaults intact.
		// Attachments use status "inherit", not "publish"; forcing publish yields zero results.
		$post_status = isset( $loop['postStatus'] ) ? sanitize_key( $loop['postStatus'] ) : '';

		if ( '' === $post_status ) {
			return $loop_data;
		}

		$allowed_statuses = array( 'publish', 'pending', 'draft', 'private', 'future', 'any' );

		if ( ! in_array( $post_status, $allowed_statuses, true ) ) {
			return $loop_data;
		}

		$args       = &$loop_data['query_args'];
		$post_type  = isset( $args['post_type'] ) ? $args['post_type'] : '';
		$post_types = is_array( $post_type ) ? $post_type : array( $post_type );
		$post_types = array_values(
			array_filter(
				array_map(
					static function ( $pt ) {
						return is_string( $pt ) ? sanitize_key( $pt ) : '';
					},
					$post_types
				)
			)
		);
		$attachment_only = array( 'attachment' ) === $post_types;

		// Media library items are not "publish"; map the common UI default to inherit.
		if ( $attachment_only && 'publish' === $post_status ) {
			$args['post_status'] = 'inherit';
			return $loop_data;
		}

		$args['post_status'] = $post_status;

		return $loop_data;
	}

	/**
	 * Process exclude current post for Loop Builder.
	 *
	 * @param array $loop_data The loop data containing query args.
	 * @param array $attrs The block attributes.
	 * @param array $block The block data.
	 * @return array Modified loop data.
	 */
	public static function process_loop_exclude_current_post( $loop_data, $attrs, $block ) {
		if ( ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$loop = isset( $attrs['module']['advanced']['loop']['desktop']['value'] )
			? $attrs['module']['advanced']['loop']['desktop']['value']
			: array();

		$exclude_current_post = isset( $loop['excludeCurrentPost'] )
			? sanitize_key( $loop['excludeCurrentPost'] )
			: 'off';

		if ( $exclude_current_post !== 'on' || ! is_singular() ) {
			return $loop_data;
		}

		$current_post = get_queried_object();
		if ( ! is_object( $current_post ) || ! isset( $current_post->ID ) ) {
			return $loop_data;
		}

		$current_post_id = (int) $current_post->ID;
		if ( $current_post_id <= 0 ) {
			return $loop_data;
		}

		$args      = &$loop_data['query_args'];
		$post__not = isset( $args['post__not_in'] ) && is_array( $args['post__not_in'] ) ? $args['post__not_in'] : array();
		$post__not[]          = $current_post_id;
		$args['post__not_in'] = array_values( array_unique( array_map( 'intval', $post__not ) ) );

		if ( isset( $args['post__in'] ) && is_array( $args['post__in'] ) ) {
			$args['post__in'] = array_values(
				array_filter(
					array_map( 'intval', $args['post__in'] ),
					static function ( $id ) use ( $current_post_id ) {
						return $id > 0 && $id !== $current_post_id;
					}
				)
			);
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
		$exclude_current_post = isset( $loop['excludeCurrentPost'] )
			? sanitize_key( $loop['excludeCurrentPost'] )
			: 'off';
		$show_current_post = ( 'on' === $exclude_current_post ) ? 'off' : 'on';

		if ( $display_type === 'default' || ! isset( $loop_data['query_args'] ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		$is_terms_query = self::is_terms_query( $loop, $args );

		// Ensure post_type is set with a valid default to prevent undefined array key errors.
		if ( ! $is_terms_query ) {
			if ( ! isset( $args['post_type'] ) || empty( $args['post_type'] ) ) {
				$args['post_type'] = array( 'post' );
			} elseif ( ! is_array( $args['post_type'] ) ) {
				$args['post_type'] = array( $args['post_type'] );
			}
		}
		
		// Resolve loop context post for nested loops.
		// 1) Prefer explicit parent/loop attrs passed by LoopUtils.
		// 2) Fall back to runtime parent detection when available.
		// 3) Finally fall back to queried object for non-nested usage.
		$context_post_id = 0;
		if ( isset( $attrs['__parent_loop_post_id'] ) && absint( $attrs['__parent_loop_post_id'] ) > 0 ) {
			$context_post_id = absint( $attrs['__parent_loop_post_id'] );
		} elseif ( isset( $attrs['__loop_post_id'] ) && absint( $attrs['__loop_post_id'] ) > 0 ) {
			$context_post_id = absint( $attrs['__loop_post_id'] );
		} elseif ( class_exists( '\ET\Builder\Packages\Module\Options\Loop\LoopContext' ) ) {
			// Compatibility fallback for Divi builds that do not pass __parent_loop_post_id.
			// When nested loop query args are built, parent LoopContext is still available.
			$loop_context = \ET\Builder\Packages\Module\Options\Loop\LoopContext::get();
			if ( $loop_context && method_exists( $loop_context, 'get_result_for_position' ) ) {
				$context_item = $loop_context->get_result_for_position( 0 );
				if ( is_object( $context_item ) && isset( $context_item->ID ) ) {
					$context_post_id = absint( $context_item->ID );
				}
			}
		} elseif ( function_exists( 'get_parent_loop_post_id' ) && isset( $block ) && is_object( $block ) ) {
			$context_post_id = absint( get_parent_loop_post_id( $attrs, $block ) );
		}

		$current_post = $context_post_id > 0 ? get_post( $context_post_id ) : null;
		if ( ! $current_post && is_singular() ) {
			$current_post = get_queried_object();
		}
		$current_post_id = ( $current_post && isset( $current_post->ID ) ) ? absint( $current_post->ID ) : 0;

		switch ( $display_type ) {
			case 'categories':
				if ( $is_terms_query ) {
					$args = self::apply_term_relationship_constraints( $args, $current_post_id, 'category' );
					break;
				}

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
						$show_current_post,
						$current_post_id,
						'default'
					);
					$args = array_merge( $args, $related_args );
				}
				break;

			case 'tags':
				if ( $is_terms_query ) {
					$args = self::apply_term_relationship_constraints( $args, $current_post_id, 'post_tag' );
					break;
				}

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
						$show_current_post,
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

				if ( $is_terms_query ) {
					$args = self::apply_term_relationship_constraints( $args, $current_post_id, $taxonomy_name );
					break;
				}
				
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
						$show_current_post,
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
							$show_current_post,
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
						$show_current_post,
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

		$is_terms_query = self::is_terms_query( $loop, $args );
		if ( $is_terms_query && 'default' === $acf_date_picker_method && empty( $meta_query )
			&& ! empty( $args['meta_key'] ) && isset( $args['orderby'] )
			&& in_array( $args['orderby'], array( 'meta_value', 'meta_value_num' ), true ) ) {
			$args['deaf_include_empty_term_meta_sort'] = true;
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
		$is_terms_query = self::is_terms_query( $loop, $args );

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
				unset( $args['meta_type'] );
			}

			// Keep term sorting compatible with WP_Term_Query by using term meta orderby.
			if ( $is_terms_query && ! isset( $args['order'] ) ) {
				$args['order'] = 'ASC';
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
			if ( $is_terms_query && ! isset( $args['order'] ) ) {
				$args['order'] = 'ASC';
			}
		}

		if ( $is_terms_query && ! empty( $args['meta_key'] ) && isset( $args['orderby'] )
			&& in_array( $args['orderby'], array( 'meta_value', 'meta_value_num' ), true )
			&& empty( $args['meta_query'] ) ) {
			$args['deaf_include_empty_term_meta_sort'] = true;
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
		$is_terms_query = self::is_terms_query( $loop, $args );
		$orderby_array = array();
		$meta_query = isset( $args['meta_query'] ) ? $args['meta_query'] : array();

		if ( $is_terms_query ) {
			$term_field_map = array(
				'ID' => 'term_id',
				'id' => 'term_id',
				'name' => 'name',
				'slug' => 'slug',
				'description' => 'description',
				'count' => 'count',
				'parent' => 'parent',
				'term_id' => 'term_id',
				'term_order' => 'term_order',
				'none' => 'none',
			);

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

				if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
					$order = 'DESC';
				}

				if ( $field === 'acf_field' && ! empty( $acf_field_name ) && function_exists( 'get_field_object' ) ) {
					$acf_field_obj = get_field_object( $acf_field_name );
					if ( $acf_field_obj && isset( $acf_field_obj['name'] ) ) {
						$args['meta_key'] = $acf_field_obj['name'];
						$args['orderby'] = 'meta_value';
						$args['order'] = $order;
						if ( empty( $args['meta_query'] ) ) {
							$args['deaf_include_empty_term_meta_sort'] = true;
						}
						return $loop_data;
					}
					continue;
				}

				if ( in_array( $field, array( 'meta_value', 'meta_value_num' ), true ) && ! empty( $meta_key ) ) {
					$args['meta_key'] = $meta_key;
					$args['orderby'] = $field;
					$args['order'] = $order;
					if ( $field === 'meta_value_num' ) {
						$args['meta_type'] = 'NUMERIC';
					} else {
						unset( $args['meta_type'] );
					}
					if ( empty( $args['meta_query'] ) ) {
						$args['deaf_include_empty_term_meta_sort'] = true;
					}
					return $loop_data;
				}

				if ( isset( $term_field_map[ $field ] ) ) {
					$args['orderby'] = $term_field_map[ $field ];
					$args['order'] = $order;
					unset( $args['meta_key'] );
					unset( $args['meta_type'] );
					return $loop_data;
				}
			}

			return $loop_data;
		}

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
		$is_terms_query = self::is_terms_query( $loop, $args );
		$args['meta_key'] = $meta_key;

		if ( $sort_type === 'numerical' ) {
			$args['orderby'] = 'meta_value_num';
			$args['meta_type'] = 'NUMERIC';
		} else {
			$args['orderby'] = 'meta_value';
			unset( $args['meta_type'] );
		}

		if ( $is_terms_query && ! isset( $args['order'] ) ) {
			$args['order'] = 'ASC';
		}

		if ( $is_terms_query && ! empty( $args['meta_key'] ) && isset( $args['orderby'] )
			&& in_array( $args['orderby'], array( 'meta_value', 'meta_value_num' ), true )
			&& empty( $args['meta_query'] ) ) {
			$args['deaf_include_empty_term_meta_sort'] = true;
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
			'woo_price',
			'woo_discount_percent',
		);

		if ( ! in_array( $orderby, $woo_orderby_values, true ) ) {
			return $loop_data;
		}

		$args = &$loop_data['query_args'];
		
		$order = isset( $args['order'] ) ? strtoupper( sanitize_key( $args['order'] ) ) : 'DESC';
		if ( ! in_array( $order, array( 'ASC', 'DESC' ), true ) ) {
			$order = 'DESC';
		}

		switch ( $orderby ) {
			case 'woo_newest':
				$args['orderby'] = 'date';
				break;

			case 'woo_best_selling':
				$args['meta_key'] = 'total_sales';
				$args['orderby'] = 'meta_value_num';
				break;

			case 'woo_highest_rated':
				$args['meta_key'] = '_wc_average_rating';
				$args['orderby'] = 'meta_value_num';
				break;

			case 'woo_most_reviewed':
				$args['meta_key'] = '_wc_review_count';
				$args['orderby'] = 'meta_value_num';
				break;

			case 'woo_price':
				$args['meta_key'] = '_price';
				$args['orderby'] = 'meta_value_num';
				break;

			case 'woo_discount_percent':
				add_filter( 'posts_clauses', array( __CLASS__, 'add_discount_percent_sorting_clauses' ), 10, 2 );
				$args['orderby'] = 'woo_discount_percent';
				break;
		}

		$args['order'] = $order;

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
