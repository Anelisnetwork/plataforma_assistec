<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function grouping_posts($groupping_taxonomy) {
    // Don't process if taxonomy is empty or 'none'
    if (empty($groupping_taxonomy) || $groupping_taxonomy === 'none') {
        return array();
    }
    
    if(isset($args)){
        $args = apply_filters('dmach_archive_post_args', $args);
    }
    $args['groupping_taxonomy'] = $groupping_taxonomy;
    add_filter( 'posts_clauses', function( $clauses, $w_query ) {
        global $wpdb; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching
        
        if (empty($w_query->query_vars['groupping_taxonomy'])) {
          return $clauses; // Avoid warning
        }

        if ( isset( $w_query->query_vars['groupping_taxonomy'] ) ) {
        $groupping_taxonomy = $w_query->query_vars['groupping_taxonomy'];

        $clauses['fields'] = $clauses['fields'] . ", g_term_relation.term_taxonomy_id as g_term_taxonomy_id, g_terms.name as g_term_name";
        $clauses['join'] = $clauses['join'] . " LEFT JOIN {$wpdb->term_relationships} g_term_relation ON {$wpdb->posts}.ID = g_term_relation.object_id 
                    INNER JOIN {$wpdb->term_taxonomy} g_term_taxonomy ON g_term_relation.term_taxonomy_id=g_term_taxonomy.term_taxonomy_id AND g_term_taxonomy.taxonomy='{$groupping_taxonomy}'
                    INNER JOIN {$wpdb->terms} g_terms ON g_term_taxonomy.term_id=g_terms.term_id";
        $clauses['orderby'] = "g_terms.name ASC, " . $clauses['orderby'];
        unset( $w_query->query_vars['groupping_taxonomy'] );
        }
        return $clauses;
    }, 728, 2);

    return $args;
}
