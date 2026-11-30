<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

if ( ! function_exists( 'daf_rest_clear_cache' ) ) {

add_action( 'rest_api_init', function () {
	$ns = 'de/v1';

	register_rest_route( $ns, '/clear-cache', [
		'methods'             => 'POST',
		'callback'            => 'daf_rest_clear_cache',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
	] );

	register_rest_route( $ns, '/check-connection', [
		'methods'             => 'POST',
		'callback'            => 'daf_rest_check_connection',
		'permission_callback' => function () {
			return current_user_can( 'manage_options' );
		},
		'args' => [
			'daf_cache_type' => [ 'type' => 'string', 'required' => true ],
			'daf_cache_ip'   => [ 'type' => 'string', 'required' => false, 'default' => '' ],
			'daf_cache_port' => [ 'type' => 'integer', 'required' => false, 'default' => 0 ],
		],
	] );
} );

// Clear cache handler
function daf_rest_clear_cache( WP_REST_Request $req ) {

	// Example: delete only DAF transients stored in wp_options
	global $wpdb;
	$like1 = $wpdb->esc_like('_transient_daf_') . '%';
	$like2 = $wpdb->esc_like('_transient_timeout_daf_') . '%';

	$cache_key = 'daf_postloop_cache';
	$cache_group = 'daf_postloop_cache';

	wp_cache_delete( '', $cache_key );

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Cache purge operation; prepared above
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like1, $like2 ) );

	// Also try object cache flush for good measure (safe in admin).
	if ( function_exists( 'wp_cache_flush' ) ) {
		wp_cache_flush();
	}

	return new WP_REST_Response( [
		'success' => true,
		'message' => __( 'Cache cleared successfully.', 'divi-machine' ),
	], 200 );
}

// Check connection handler
function daf_rest_check_connection( WP_REST_Request $req ) {
	$type = sanitize_key( $req->get_param( 'daf_cache_type' ) );
	$ip   = (string) $req->get_param( 'daf_cache_ip' );
	$port = (int) $req->get_param( 'daf_cache_port' );

	switch ( $type ) {
		case 'redis':
			$result = daf_try_connect_redis( $ip, $port );
			break;
		case 'memcached':
			$result = daf_try_connect_memcached( $ip, $port );
			break;
		case 'wordpress-db':
		default:
			// DB cache is “available” if WP DB is reachable.
			$result = [ 'ok' => true, 'message' => __( 'WordPress DB cache is available.', 'divi-machine' ) ];
			break;
	}

	$status = ! empty( $result['ok'] );
	return new WP_REST_Response( [
		'success' => $status,
		'message' => $result['message'] ?? ( $status ? __( 'Connection OK.', 'divi-machine' ) : __( 'Connection failed.', 'divi-machine' ) ),
	], $status ? 200 : 500 );
}

// Helpers
function daf_try_connect_redis( $host, $port ) {
	$host = $host ?: '127.0.0.1';
	$port = $port ?: 6379;

	// Support unix socket path if port == 0 and $host looks like a path
	$is_socket = ( 0 === (int) $port ) && ( str_starts_with( $host, '/' ) );

	try {
		if ( class_exists( 'Redis' ) ) {
			$redis = new Redis();
			$ok    = $is_socket ? @$redis->connect( $host ) : @$redis->connect( $host, (int) $port );
			if ( ! $ok ) {
				return [ 'ok' => false, 'message' => __( 'Could not connect to Redis.', 'divi-machine' ) ];
			}
			$pong = @$redis->ping();
			return [ 'ok' => ( $pong === '+PONG' || $pong === true ), 'message' => __( 'Redis connection successful.', 'divi-machine' ) ];
		}
		return [ 'ok' => false, 'message' => __( 'PHP Redis extension not found.', 'divi-machine' ) ];
	} catch ( Throwable $e ) {
		/* translators: %s: Error message from Redis */
		return [ 'ok' => false, 'message' => sprintf( __( 'Redis error: %s', 'divi-machine' ), $e->getMessage() ) ];
	}
}

function daf_try_connect_memcached( $host, $port ) {
	$host = $host ?: '127.0.0.1';
	$port = $port ?: 11211;

	try {
		if ( class_exists( 'Memcached' ) ) {
			$m = new Memcached();
			$m->addServer( $host, (int) $port );
			$stats = $m->getStats();
			$key   = $host . ':' . (int) $port;
			if ( isset( $stats[ $key ] ) && ! empty( $stats[ $key ]['pid'] ) ) {
				return [ 'ok' => true, 'message' => __( 'Memcached connection successful.', 'divi-machine' ) ];
			}
			return [ 'ok' => false, 'message' => __( 'Could not connect to Memcached.', 'divi-machine' ) ];
		}
		return [ 'ok' => false, 'message' => __( 'PHP Memcached extension not found.', 'divi-machine' ) ];
	} catch ( Throwable $e ) {
		/* translators: %s: Error message from Memcached */
		return [ 'ok' => false, 'message' => sprintf( __( 'Memcached error: %s', 'divi-machine' ), $e->getMessage() ) ];
	}
}

}
