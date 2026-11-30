<?php 

// if accessed directly, exit
if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! function_exists( 'grouping_posts' ) ) {

function grouping_posts($groupping_taxonomy) {
    // Don't process if taxonomy is empty or 'none'
    if (empty($groupping_taxonomy) || $groupping_taxonomy === 'none') {
        return array();
    }
    
    $args = array();
    $args['groupping_taxonomy'] = $groupping_taxonomy;

    /**
     * Order posts by a deterministic "group term" so group headings don't repeat.
     *
     * - Picks ONE term per post deterministically (highest term_id, or parent term_id for hierarchies).
     * - Joins the term name for ordering + rendering
     * - Leaves other queries untouched unless they set `groupping_taxonomy`
     */
    add_filter( 'posts_clauses', function( $clauses, $w_query ) {
        global $wpdb; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching

        $taxonomy = $w_query->query_vars['groupping_taxonomy'] ?? '';
        if ( empty( $taxonomy ) || $taxonomy === 'none' ) {
            return $clauses;
        }

        // Derived table: select ONE grouping term per post (deterministic).
        $subquery = $wpdb->prepare(
            "SELECT tr.object_id,
                    MAX(CASE WHEN tt.parent != 0 THEN tt.parent ELSE tt.term_id END) AS group_term_id
               FROM {$wpdb->term_relationships} tr
               INNER JOIN {$wpdb->term_taxonomy} tt
                       ON tr.term_taxonomy_id = tt.term_taxonomy_id
              WHERE tt.taxonomy = %s
           GROUP BY tr.object_id",
            sanitize_key( $taxonomy )
        );

        $clauses['fields'] .= ", daf_group.group_term_id AS g_term_id, daf_group_terms.name AS g_term_name";
        $clauses['join']   .= " LEFT JOIN ( {$subquery} ) daf_group ON {$wpdb->posts}.ID = daf_group.object_id
                                LEFT JOIN {$wpdb->terms} daf_group_terms ON daf_group.group_term_id = daf_group_terms.term_id";

        // Ensure posts without a group term sort last.
        $orderby = trim( (string) ( $clauses['orderby'] ?? '' ) );
        $prefix  = "daf_group_terms.name IS NULL, daf_group_terms.name ASC";
        $clauses['orderby'] = $orderby ? "{$prefix}, {$orderby}" : $prefix;

        // Prevent this from accidentally applying multiple times in the same query lifecycle.
        unset( $w_query->query_vars['groupping_taxonomy'] );

        return $clauses;
    }, 728, 2 );

    return $args;
}

}

