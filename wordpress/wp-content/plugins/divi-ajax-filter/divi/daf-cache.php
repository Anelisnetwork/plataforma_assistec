<?php

if (!function_exists('daf_store_cache')) {
    function daf_store_cache($cache_key, $cache_value, $cache_time = 3600) {
        $daf_cache_data = get_option('daf_cache_settings', []);
        if(!empty($daf_cache_data)){
            $cache_type = $daf_cache_data['cache_server'];
        }
        else{
            $cache_type = daf_is_cache_available();
        }
        if ($cache_type === 'redis') {
            if (!class_exists('Redis') || !extension_loaded('redis')) {
                error_log('Redis class or extension not available');
                return false;
            }
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $redis = new Redis();
                $redis->connect($host, $port);
                $redis->setex($cache_key, $cache_time, json_encode($cache_value));
                return true;
            } catch (Exception $e) {
                error_log('Redis Error: ' . $e->getMessage());
            }
        }
        elseif ($cache_type === 'memcached') {
            if (!class_exists('Memcached') || !extension_loaded('memcached')) {
                error_log('Memcached class or extension not available');
                return false;
            }
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $memcached = new Memcached();
                $memcached->addServer($host, $port);
                $memcached->set($cache_key, json_encode($cache_value), $cache_time);
                return true;
            } catch (Exception $e) {
                error_log('Memcached Error: ' . $e->getMessage());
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
        
        if ($daf_cache_data['daf_cache_type'] == 'Redis' && class_exists('Redis') && extension_loaded('redis')) {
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
                    if ($redis->connect($host, (int) $port, 1.0)) {
                        $daf_cache_data['cache_server'] = 'redis';
                        $daf_cache_data['cache_server_connection'] = $server;
                        update_option('daf_cache_settings', $daf_cache_data);
            
                        $found_server = $server;
                        return 'redis';
                        break;
                    }
                } catch (RedisException $e) {
                    error_log("Redis connection failed on $server: " . $e->getMessage());
                    continue;
                }
            }
        }
        elseif ($daf_cache_data['daf_cache_type'] == 'Memcached' && class_exists('Memcached') && extension_loaded('memcached')) {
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
            $found_server = '';
            foreach ($memcached_servers as $server) {
                $temp_Memcached = new Memcached();
                $temp_Memcached->setOption(Memcached::OPT_CONNECT_TIMEOUT, 1000);
                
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
                    error_log("Memcached connection failed for $server: " . $e->getMessage());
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
        if ($cache_type === 'redis') {
            if (!class_exists('Redis') || !extension_loaded('redis')) {
                error_log('Redis class or extension not available');
                return false;
            }
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $redis = new Redis();
                $redis->connect($host, $port);
                $cached_data = $redis->get($cache_key);
                return $cached_data ? json_decode($cached_data, true) : false;
            } catch (Exception $e) {
                error_log('Redis Error: ' . $e->getMessage());
            }
        }
        elseif ($cache_type === 'memcached') {
            if (!class_exists('Memcached') || !extension_loaded('memcached')) {
                error_log('Memcached class or extension not available');
                return false;
            }
            try {
                $server = preg_replace('#^https?://#', '', trim($daf_cache_data['cache_server_connection']));
                preg_match('/^([\d\.]*)(?::(\d+))?$/', $server, $matches);
                $host = !empty($matches[1]) ? $matches[1] : '127.0.0.1';
                $port = isset($matches[2]) ? (int) $matches[2] : 11211;

                //list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $memcached = new Memcached();
                $memcached->addServer($host, $port);
                $cached_data = $memcached->get($cache_key);
                return $cached_data ? json_decode($cached_data, true) : false;
            } catch (Exception $e) {
                error_log('Memcached Error: ' . $e->getMessage());
            }
        }
        elseif (function_exists('get_transient') && defined('WP_CACHE') && WP_CACHE && $cache_type === 'database') {
            return get_transient($cache_key);
        }

        return false;
    }
}