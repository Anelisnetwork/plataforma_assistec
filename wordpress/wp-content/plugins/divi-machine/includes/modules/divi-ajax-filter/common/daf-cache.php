<?php
/**
 * Connect timeout in seconds for Redis/Memcached.
 * Prevents filter/loadmore from blocking 30+ seconds on hosts without Redis.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ) {
    define( 'DAF_CACHE_CONNECT_TIMEOUT', 2 );
}

if (!function_exists('daf_store_cache')) {
    function daf_store_cache($cache_key, $cache_value, $cache_time = 3600) {
        $daf_cache_data = get_option('daf_cache_settings', []);
        if(!empty($daf_cache_data)){
            $cache_type = $daf_cache_data['cache_server'];
        }
        else{
            $cache_type = daf_is_cache_available();
        }
        // Skip external cache when Redis/transients disabled (avoids hang on hosts without Redis).
        if ( ( $cache_type === 'redis' || $cache_type === 'memcached' ) && ( ( defined( 'WP_REDIS_DISABLED' ) && WP_REDIS_DISABLED ) || ( defined( 'DISABLE_TRANSIENTS' ) && DISABLE_TRANSIENTS ) ) ) {
            return false;
        }
        if ($cache_type === 'redis') {
            if (!class_exists('Redis') || !extension_loaded('redis')) {
                return false;
            }
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $redis = new Redis();
                $timeout = defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ? (float) DAF_CACHE_CONNECT_TIMEOUT : 2.0;
                $redis->connect($host, (int) $port, $timeout);
                $redis->setex($cache_key, $cache_time, json_encode($cache_value));
                return true;
            } catch (Exception $e) {
                return false;
            }
        }
        elseif ($cache_type === 'memcached') {
            if (!class_exists('Memcached') || !extension_loaded('memcached')) {
                return false;
            }
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $memcached = new Memcached();
                $timeout_ms = ( defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ? (int) DAF_CACHE_CONNECT_TIMEOUT : 2 ) * 1000;
                $memcached->setOption(Memcached::OPT_CONNECT_TIMEOUT, $timeout_ms);
                $memcached->addServer($host, (int) $port);
                $memcached->set($cache_key, json_encode($cache_value), $cache_time);
                return true;
            } catch (Exception $e) {
                return false;
            }
        }
        elseif (function_exists('set_transient') && defined('WP_CACHE') && WP_CACHE && $cache_type === 'database') {
            set_transient($cache_key, $cache_value, $cache_time);
        }

        return false;
    }
}
if (!function_exists('daf_is_cache_available')) {
    /**
     * Detects and validates the available cache backend for transient caching.
     *
     * Checks for Redis, Memcached, or WordPress database cache support, attempting to connect to the configured or default cache server based on plugin settings. Updates the cache settings option with detected cache server information.
     *
     * @return string|false Returns 'redis', 'memcached', or 'database' if a cache backend is available and connection is successful; returns false if no supported cache backend is found.
     */
    function daf_is_cache_available() {
        $daf_divi = get_option('et_divi');        
        $daf_cache_data['daf_cache'] = isset($daf_divi['daf_cache']) ? $daf_divi['daf_cache'] : 'off';
        $daf_cache_data['daf_cache_expiry'] = isset($daf_divi['daf_cache_expiry']) ? $daf_divi['daf_cache_expiry'] : 3600;
        $daf_cache_data['daf_cache_type'] = isset($daf_divi['daf_cache_type']) ? $daf_divi
        ['daf_cache_type'] : '';
        $daf_cache_data['daf_cache_ip'] = isset($daf_divi['daf_cache_ip']) ? esc_url_raw($daf_divi
        ['daf_cache_ip']) : '';
        $daf_cache_data['daf_cache_port'] = isset($daf_divi['daf_cache_port']) ? (int) $daf_divi
        ['daf_cache_port'] : '';

        // Skip Redis/Memcached when disabled (avoids hang on hosts without Redis - SUP-23152).
        $skip_external = ( defined( 'WP_REDIS_DISABLED' ) && WP_REDIS_DISABLED ) || ( defined( 'DISABLE_TRANSIENTS' ) && DISABLE_TRANSIENTS );
        $redis_timeout = defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ? (float) DAF_CACHE_CONNECT_TIMEOUT : 2.0;
        
        if ( ! $skip_external && $daf_cache_data['daf_cache_type'] == 'Redis' && class_exists('Redis') && extension_loaded('redis')) {
            if( $daf_cache_data['daf_cache_type'] == "Redis" ){
                $ip_address =  $daf_cache_data['daf_cache_ip'].":".$daf_cache_data['daf_cache_port'];
                $redis_servers = array(
                    $ip_address 
                );

            }else{
                $redis_servers = array(
                    '127.0.0.1:6379',
                    '127.0.0.1:6380',
                    '127.0.0.1:6381',
                    '127.0.0.1:6382',
                    '127.0.0.1:7000',
                    '127.0.0.1:7001',
                    '127.0.0.1:7002',
                    '127.0.0.1:26379',
                    '/home/ajumafge/.redis/redis.sock:0'
                );
            }

            $found_server = '';
            foreach ($redis_servers as $server) {
                list($host, $port) = explode(':', $server);
                $redis = new Redis();
                try {
                    if ($redis->connect($host, (int) $port, $redis_timeout)) {
                        $daf_cache_data['cache_server'] = 'redis';
                        $daf_cache_data['cache_server_connection'] = $server;
                        update_option('daf_cache_settings', $daf_cache_data);
            
                        $found_server = $server;
                        return 'redis';
                        break;
                    }
                } catch (RedisException $e) {
                    return false;
                    continue;
                }
            }
        }
        elseif ( ! $skip_external && $daf_cache_data['daf_cache_type'] == 'Memcached' && class_exists('Memcached') && extension_loaded('memcached')) {
            if( $daf_cache_data['daf_cache_type'] == "Memcached" ){
                $ip_address =  $daf_cache_data['daf_cache_ip'].":".$daf_cache_data['daf_cache_port'];

                $memcached_servers = array(
                    $ip_address 
                );
            }else{
                $memcached_servers =  array(
                    '127.0.0.1:11211',
                    '127.0.0.1:11212',
                    '127.0.0.1:11213',
                    '127.0.0.1:20000',
                    '127.0.0.1:20001'
                );
            }
            $memcached_timeout_ms = ( defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ? (int) DAF_CACHE_CONNECT_TIMEOUT : 2 ) * 1000;
            $found_server = '';
            foreach ($memcached_servers as $server) {
                $temp_Memcached = new Memcached();
                $temp_Memcached->setOption(Memcached::OPT_CONNECT_TIMEOUT, $memcached_timeout_ms);
                
                $server = preg_replace('#^https?://#', '', trim($server));
                preg_match('/^([\d\.]*)(?::(\d+))?$/', $server, $matches);
                $hode = !empty($matches[1]) ? $matches[1] : '127.0.0.1';
                $port = isset($matches[2]) ? (int) $matches[2] : 11211;

                //list($hode, $port) = explode(':', $server);
                $temp_Memcached->addServer($hode, $port);
                try {
                    //Checks server
                    $temp_Memcached->getVersion();
                    if ($temp_Memcached->getResultCode() === 0) {
                        $daf_cache_data['cache_server'] = 'memcached';
                        $daf_cache_data['cache_server_connection'] = $server;
                        // Store in the options table
                        update_option('daf_cache_settings', $daf_cache_data);

                        $found_server =  $server;
                        return 'memcached';
                        break;
                    }
                } catch (Exception $e) {
                    return false;
                    continue;
                }
            }
        }
        elseif ($daf_cache_data['daf_cache_type'] == 'WordPress DB Cache' && function_exists('get_transient') && defined('WP_CACHE') && WP_CACHE) {
            $daf_cache_data['cache_server'] = 'database';
            update_option('daf_cache_settings', $daf_cache_data);
            return 'database';
        }
        return false;
    }
}
if (!function_exists('daf_get_cache')) {
    function daf_get_cache($cache_key) {
        $daf_cache_data = get_option('daf_cache_settings', []);
        if(!empty($daf_cache_data)){
            $cache_type = $daf_cache_data['cache_server'];
        }
        else{
            $cache_type = daf_is_cache_available();
        }
        // Skip external cache when Redis/transients disabled (avoids hang on hosts without Redis).
        if ( ( $cache_type === 'redis' || $cache_type === 'memcached' ) && ( ( defined( 'WP_REDIS_DISABLED' ) && WP_REDIS_DISABLED ) || ( defined( 'DISABLE_TRANSIENTS' ) && DISABLE_TRANSIENTS ) ) ) {
            return false;
        }
        if ($cache_type === 'redis') {
            if (!class_exists('Redis') || !extension_loaded('redis')) {
                return false;
            }
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $redis = new Redis();
                $timeout = defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ? (float) DAF_CACHE_CONNECT_TIMEOUT : 2.0;
                $redis->connect($host, (int) $port, $timeout);
                $cached_data = $redis->get($cache_key);
                return $cached_data ? json_decode($cached_data, true) : false;
            } catch (Exception $e) {
                return false;
            }
        }
        elseif ($cache_type === 'memcached') {
            if (!class_exists('Memcached') || !extension_loaded('memcached')) {
                return false;
            }
            try {
                $server = preg_replace('#^https?://#', '', trim($daf_cache_data['cache_server_connection']));
                preg_match('/^([\d\.]*)(?::(\d+))?$/', $server, $matches);
                $host = !empty($matches[1]) ? $matches[1] : '127.0.0.1';
                $port = isset($matches[2]) ? (int) $matches[2] : 11211;

                $memcached = new Memcached();
                $timeout_ms = ( defined( 'DAF_CACHE_CONNECT_TIMEOUT' ) ? (int) DAF_CACHE_CONNECT_TIMEOUT : 2 ) * 1000;
                $memcached->setOption(Memcached::OPT_CONNECT_TIMEOUT, $timeout_ms);
                $memcached->addServer($host, $port);
                $cached_data = $memcached->get($cache_key);
                return $cached_data ? json_decode($cached_data, true) : false;
            } catch (Exception $e) {
                return false;
            }
        }
        elseif (function_exists('get_transient') && defined('WP_CACHE') && WP_CACHE && $cache_type === 'database') {
            return get_transient($cache_key);
        }

        return false;
    }
}