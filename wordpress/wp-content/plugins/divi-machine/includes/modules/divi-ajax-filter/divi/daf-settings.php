<?php
if(!function_exists('divi_filter_add_menu')){
    add_action( 'admin_menu', 'divi_filter_add_menu' );
    function divi_filter_add_menu(){
        global $menu;
        $menuExist = false;
        foreach($menu as $item) {
            if(strtolower($item[0]) == strtolower('Divi Engine')) {
                $menuExist = true;
            }
        }
        if(!$menuExist) {
        $icon = DE_DF_PLUGIN_URL . 'images/dash-icon.svg';
        $page_title = 'Divi Engine';
        $menu_title = 'Divi Engine';
        $capability = 'edit_pages';
        $menu_slug  = 'divi-engine';
        $icon_url   = $icon;
        $position   = '100';
        add_menu_page(
            $page_title,
            $menu_title,
            $capability,
            $menu_slug,
            'daf_de_page',
            $icon_url,
            $position
        );
        }
    }
}

// Rename the first submenu item from "Divi Engine" to "Dashboard"
if(!function_exists('daf_rename_first_submenu_to_dashboard')){
    add_action( 'admin_menu', 'daf_rename_first_submenu_to_dashboard', 99 );
    function daf_rename_first_submenu_to_dashboard() {
        global $submenu;

        if ( ! isset( $submenu['divi-engine'][0] ) ) {
            return;
        }

        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required to rename submenu to Dashboard
        $submenu['divi-engine'][0][0] = __( 'Dashboard', 'divi-machine' );
    }
}

if(!function_exists('daf_de_page')){
    function daf_de_page() {
        global $menu;
        $menuExist = false;
        foreach($menu as $item) {
            if(strtolower($item[0]) == strtolower('Divi Engine')) {
                $menuExist = true;
            }
        }
        if($menuExist) {
    
          ?>
          <div class="titan-framework-panel-wrap">
          <table class="form-table">
          <tbody>
                    <tr valign="top" class="even first tf-heading">
                <th scope="row" class="first last" colspan="2">
                    <h3 id="welcome-to-divi-engine">Welcome to Divi Engine</h3>
                                </th>
            </tr>
                    <tr valign="top" class="row-1 odd" >
            <th scope="row" class="first">
                <label for="divi-bodyshop-woo_2696610e41262487"></label>
            </th>
            <td class="second tf-note">
            <p class='description'><iframe class="nitro_videos" width="560" height="315" src="https://www.youtube.com/embed/jKio-EA4I0k" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></p>     </td>
            </tr>
                    <tr valign="top" class="even first tf-heading">
                <th scope="row" class="first last" colspan="2">
                    <h3 id="support">Support</h3>
                                </th>
            </tr>
                    <tr valign="top" class="row-2 even" >
            <th scope="row" class="first">
                <label for="divi-bodyshop-woo_6cec1d75697d2af1"></label>
            </th>
            <td class="second tf-note">
            <p class='description'>We know that when building a website things may not always go according to plan. If you experience issues when using our plugins do not worry we are here to help. First take a look at our documentation <a href="https://help.diviengine.com/ " target="_blank">here</a> and if you cannot find a solution, please contact us  <a href="https://diviengine.com/support/" target="_blank">here</a> and we will help you resolve any issues.</p>     </td>
            </tr>
                    <tr valign="top" class="even first tf-heading">
                <th scope="row" class="first last" colspan="2">
                    <h3 id="feedback">Feedback</h3>
                                </th>
            </tr>
                    <tr valign="top" class="row-3 odd" >
            <th scope="row" class="first">
                <label for="divi-bodyshop-woo_cf59399160a5028e"></label>
            </th>
            <td class="second tf-note">
            <p class='description'>We would love to hear from you, good or bad! We would really appreciate it if you could leave a review on our product page so that it helps others!</p>      </td>
            </tr>
                    <tr valign="top" class="even first tf-heading">
                <th scope="row" class="first last" colspan="2">
                    <h3 id="do-you-have-idea?">Do you have idea?</h3>
                                </th>
            </tr>
                    <tr valign="top" class="row-4 even" >
            <th scope="row" class="first">
                <label for="divi-bodyshop-woo_6cb3afd29b1f9cf7"></label>
            </th>
            <td class="second tf-note">
            <p class='description'>If you have an idea for how to improve our plugins, please dont hesitate to contact us <a href="https://diviengine.com/contact/" target="_blank">here</a> as we really want to make them better for everyone!</p>        </td>
            </tr>
                        </tbody>
          </table>
        </div>
          <?php
        }
    }
}

if(!function_exists('daf_de_option_tab')){
    function daf_de_option_tab( $tabs ) {
        $custom_tab = 'Divi Engine';
        $keys = array_keys( $tabs );
        $values = array_values( $tabs );
    
        array_splice( $keys, 7, 0, 'diviengine' );
        array_splice( $values, 7, 0, $custom_tab );
    
        return array_combine( $keys, $values );
    }
    add_filter( 'et_epanel_tab_names', 'daf_de_option_tab' );
}

if(!function_exists('daf_de_options')){
    /****
     * Adds Divi Ajax Filter settings options to the Divi Engine options panel.
     *
     * Extends the options array with configuration fields for Divi Ajax Filter, including variation price filtering, transient caching toggle, cache type selection (Redis, Memcached, DB Cache), cache server IP and port, connection validation, cache expiry, and cache clearing controls.
     *
     * @param array $options Existing options array to extend.
     * @return array Modified options array including Divi Ajax Filter settings.
     */
    function daf_de_options( $options ) {
        $de_options = array(
            array(
                "name" => "wrap-diviengine",
               "type" => "contenttab-wrapstart",
            ),
            array("type" => "subnavtab-start",),
            array(
                "name" => "diviengine-daf",
                "type" => "subnav-tab",
                "desc" => esc_html__( "Divi Ajax Filter", 'divi-machine')
            ),
            array( "type" => "subnavtab-end",),
            array(
                "name" => "diviengine-daf-content",
                "type" => "subcontent-start",
            ),
            array(
                "name" => esc_html__( "Filter individual variation prices for price range filter?", 'divi-machine' ),
                "id" => "price_filter_setting",
                "type" => "checkbox",
                "std" => "off",
                "desc" => esc_html__( "If this is enabled, it will show the product if ANY of the variations are within the price range filter. If you want it so that it only shows the product if ALL of the variations are in the specified price range, disable this.", "divi-machine" )
            ),
            array(
                "name" => esc_html__( "Enhanced Load More", 'divi-machine' ),
                "id" => "daf_loadmore_use_merged_code",
                "type" => "checkbox",
                "std" => "on",
                "desc" => esc_html__( "Use the improved Load More system with better compatibility and ACF support. Disable only if you experience issues with loading posts.", "divi-machine" )
            ),
            array(
                'name'            => esc_html__( '', 'divi-machine' ),
                'id'              => 'daf_cache_desc',
                'type'            => 'callback_function',
                'function_name'   => ('daf_cache_desc' ),
                'desc'            => esc_html__( 'Transient caching makes your website faster by temporarily saving filtered results, so the database does not have to do the same work over and over. When someone uses filters on your site, the plugin stores the results for a short time. If someone else uses the same filters, the cached results load instantly, which means less work for your server and a better experience for your visitors. The cache updates automatically, but you can also clear it anytime in the plugin settings.', 'divi-machine' ),
            ),
            array( "name" => esc_html__( "Transient Cache", 'divi-machine' ),
                "id" => "daf_cache",
                "type" => "checkbox",
                "std" => "off",
                "desc" =>  esc_html__( "Toggle to enable or disable transient caching for improved performance and faster data retrieval.", "divi-machine" ),
            ),
            array(
                'name'            => esc_html__( '', 'divi-machine' ),
                'id'              => 'cache_epanel_notice',
                'type'            => 'callback_function',
                'function_name'   => ('cache_epanel_option_notice' ),
                'desc'            => esc_html__( '', 'divi-machine' ),
            ),
                        array(
                'name'    => esc_html__( 'Cache Type', 'divi-machine' ),
                'id'      => 'daf_cache_type',
                'options' => array( esc_html__( 'Please Select', 'divi-machine' ),esc_html__( 'Redis', 'divi-machine' ), esc_html__( 'Memcached', 'divi-machine' ), esc_html__( 'WordPress DB Cache', 'divi-machine' ) ),
                'type'    => 'select',
                'std'     => 'DB Cache',
                'desc'    => esc_html__( 'Select the type of cache system you want to connect to.', 'divi-machine' ),
            ),
            array(
                'name'            => esc_html__( 'IP', 'divi-machine' ),
                'id'              => 'daf_cache_ip',
                "std"             => '',
                "type" => "text",
                'desc'            => esc_html__( 'Enter the IP address of the cache server. This is the network address used to locate your cache instance (e.g., 192.168.1.100 or a domain like cache.example.com). If connecting via a Unix socket, enter the full file path (e.g., /var/run/redis/redis.sock).', 'divi-machine' ),
            ),
            array(
                'name'            => esc_html__( 'Port', 'divi-machine' ),
                'id'              => 'daf_cache_port',
                "std"             => '',
                "type" => "text",
                'desc'            => esc_html__( 'Specify the port number used to connect to the cache service. (Common ports include 6379 for Redis or 11211 for Memcached. Set to 0 if the IP is a socket path.)', 'divi-machine' ),
            ),
            array(
                'name'            => esc_html__( 'Check Connection', 'divi-machine' ),
                'id'              => 'daf_connection_status',
                'type'            => 'callback_function',
                'function_name'   => ('connection_function_epanel_option' ),
                'desc'            => esc_html__( 'Click to test the connection using the entered IP, port, and cache type.', 'divi-machine' ),
            ),
            array( "name" => esc_html__( "Define Transient Expiry (seconds):", 'divi-machine' ),
                "id" => "daf_cache_expiry",
                "type" => "text",
                "std" => "3600",
                "desc" => esc_html__( "Set the duration (in seconds) for which transient cache data is stored before it expires and refreshes.", "divi-machine" ),
            ),
            array(
                'name'            => esc_html__( 'Clear Cache', 'divi-machine' ),
                'id'              => 'daf_cache_clear',
                'type'            => 'callback_function',
                'function_name'   => ('cache_epanel_option' ),
                'desc'            => esc_html__( 'Clear Cache refers to the process of removing temporarily stored data to free up space, improve performance, and ensure that the latest updates are loaded. It helps resolve issues caused by outdated or corrupted cache files in applications, browsers, or servers.', 'divi-machine' ),
            ),
            
            array(
                "name" => "diviengine-daf-content",
                "type" => "subcontent-end",
            ),
            array(
                "name" => "wrap-diviengine",
                "type" => "contenttab-wrapend",
            ),
        );
    
        $options = array_merge($options, $de_options);
    
        return $options;
    }
    add_filter( 'et_epanel_layout_data', 'daf_de_options');
}

if(!function_exists('cache_epanel_option')){
    /**
     * Outputs a "Flush All Cache" button for the settings panel.
     *
     * This button allows users to clear all cached data from the selected cache backend.
     */
    function cache_epanel_option() {
        ?>
        <button type="button" id ="flushAllCache" class="et-button et-button--simple">
            <?php esc_html_e( 'Flush All Cache', 'divi-machine' ); ?>
        </button>
        <?php
    }
}

if(!function_exists('connection_function_epanel_option')){
    /**
     * Outputs the "Validate Connection" button and message container for cache server connection status in the settings panel.
     */
    function connection_function_epanel_option() {
        ?>
        <button type="button" id="checkConnectionStatus" data-nonce="<?php echo esc_attr( wp_create_nonce( 'daf_validate_cache' ) ); ?>" class="et-button et-button--simple">
            <?php esc_html_e( 'VALIDATE CONNECTION', 'divi-machine' ); ?>
        </button><br/>
        <div class="de-connection-check-message-icon" bis_skin_checked="1">
            <ul class="connection-msg-desc connection-status-msg"></ul>
        </div>
        <?php
    }
}

if(!function_exists('daf_cache_desc')){
    /**
     * Outputs a description of transient caching with a "Read more" link for the settings panel.
     */
    function daf_cache_desc() {
        ?>
        <h3 class="daf-h3"><?php esc_html_e('What is Transient Caching?', 'divi-machine'); ?></h3>
        <p class="daf-p">
            <?php esc_html_e('Transient caching helps speed up your website by temporarily storing data, reducing the need for repeated database queries. This makes filtering and searching faster while keeping your site efficient.', 'divi-machine'); ?> <a class="daf-cache-read-more" href="javascript:void(0);"><?php esc_html_e('Read more about it here', 'divi-machine'); ?></a>
        </p>
        <?php
    }
}


if (!function_exists('daf_no_cache_found_notice')) {
    function daf_no_cache_found_notice(){
        ?>
            <p class="daf-p">
                <?php esc_html_e( 'We did not find a cache-related module on your server. To enable the Divi Engine cache module, please install Redis cache or Memcached on your server.', 'divi-machine' ); ?>
                <?php esc_html_e( 'If you do not know enough about Redis cache or Memcached, we support the default WordPress Core cache module. For this, you just need to add the following line in the wp-config.php file:', 'text-domain' ); ?>
                <code>define( 'WP_CACHE', true );</code>
            </p>
        <?php
    }
}

if(!function_exists('cache_epanel_option_notice')){
    function cache_epanel_option_notice(){
        $daf_divi = get_option('et_divi');        
        $daf_cache_data['daf_cache'] = isset($daf_divi['daf_cache']) ? $daf_divi['daf_cache'] : 'off';
        if($daf_cache_data['daf_cache'] == 'on'){
            echo '<div id="daf-cache-notice">';
            $daf_cache = daf_is_cache_available();
            if(empty($daf_cache)){
                daf_no_cache_found_notice();
            }
            echo '</div>';
        }
    }
}

if (!function_exists('daf_delete_cache')) {
    function daf_delete_cache($cache_key) {
        $daf_cache_data = get_option('daf_cache_settings', []);
        if(!empty($daf_cache_data)){
            $cache_type = $daf_cache_data['cache_server'];
        }
        else{
            $cache_type = daf_is_cache_available();
        }
        if ($cache_type === 'redis' && class_exists('Redis')) {
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $redis = new Redis();
                $redis->connect($host, $port);
                return $redis->del($cache_key);
            } catch (Exception $e) {
                error_log('Redis Error: ' . $e->getMessage());
            }
        }
        elseif ($cache_type === 'memcached' && class_exists('Memcached')) {
            try {
                list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                $memcached = new Memcached();
                $memcached->addServer($host, $port);
                return $memcached->delete($cache_key);
            } catch (Exception $e) {
                error_log('Memcached Error: ' . $e->getMessage());
            }
        }
        elseif (function_exists('delete_transient') && defined('WP_CACHE') && WP_CACHE && $cache_type === 'database') {
            delete_transient($cache_key);
        }

        return false;
    }
}

if(!function_exists('daf_clear_cache')){
    function daf_clear_cache($post_id = null, $post = null, $update = null) {
        global $wpdb;
        $daf_cache_data = get_option('daf_cache_settings', []);
        $daf_cache = isset($daf_cache_data['daf_cache']) ? $daf_cache_data['daf_cache'] : 'off';
        if($daf_cache == 'on'){
            if(!empty($daf_cache_data)){
                $cache_type = $daf_cache_data['cache_server'];
            }
            else{
                $cache_type = daf_is_cache_available();
            }
            if ($cache_type === 'redis' && class_exists('Redis')) {
                try {
                    list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                    $redis = new Redis();
                    $redis->connect($host, $port);
                    $redis->flushAll();
                } catch (Exception $e) {
                    error_log('Redis Error: ' . $e->getMessage());
                }
            }
            elseif ($cache_type === 'memcached' && class_exists('Memcached')) {
                try {
                    list($host, $port) = explode(':', $daf_cache_data['cache_server_connection']);
                    $memcached = new Memcached();
                    $memcached->addServer($host, $port);
                    $memcached->flush();
                } catch (Exception $e) {
                    error_log('Memcached Error: ' . $e->getMessage());
                }
            }
            elseif (function_exists('delete_transient') && defined('WP_CACHE') && WP_CACHE && $cache_type === 'database') {
                // Fetch all cache keys stored in the WordPress options table
                $cache_keys = $wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE '%daf_cache_key_%'");
                if (!empty($cache_keys)) {
                    foreach ($cache_keys as $key) {
                        $key = str_replace("_transient_", "", $key);
                        daf_delete_cache($key);
                    }
                }
            }
        }
    }
    
    add_action('save_post', 'daf_clear_cache', 10, 3);
    add_action('delete_post', 'daf_clear_cache', 10, 1);
    add_action('wp_insert_post', 'daf_clear_cache', 10, 2);
}

if(!function_exists('daf_flushall_cache')){
    function daf_flushall_cache() {
        // Call the cache clearing function
        daf_clear_cache();

        // Send response back to JavaScript
        wp_send_json_success(['message' => 'Cache cleared successfully!']);
    }
    add_action('wp_ajax_daf_flush_cache', 'daf_flushall_cache');
}

if(!function_exists('daf_check_connection_status')){
    /**
     * Handles AJAX requests to validate the connection to a Redis or Memcached server.
     *
     * Receives cache type, IP address, and port via POST data, attempts to connect to the specified cache server,
     * and returns a JSON response indicating whether the connection was successful or not.
     */
    function daf_check_connection_status() {

        check_ajax_referer( 'daf_validate_cache', 'nonce' );

        $daf_cache_type = sanitize_text_field( $_POST['daf_cache_type'] ?? '' );
        $daf_cache_ip = sanitize_text_field( $_POST['daf_cache_ip']   ?? '' );
        $daf_cache_port = absint( $_POST['daf_cache_port'] ?? 0 );

        $ip_address_data = $daf_cache_ip.":".$daf_cache_port ;
        
        if( $daf_cache_type ==  "Redis") {
               // Call the cache clearing function
               if(class_exists('Redis') && extension_loaded('redis')){
               $redis_servers = array(
                    $ip_address_data
              );

            
                $found_server = '';
                foreach ($redis_servers as $server) {
                    list($host, $port) = explode(':', $server);
                    $redis = new Redis();
                    try {
                        if ($redis->connect($host, (int) $port, 1.0)) {
                            wp_send_json_success(['message' => 'Redis Connection Validated.']);
                            return 'redis';
                        }else{
                            wp_send_json_error(['message' => 'Redis Connection unable to be Validated.Please check ip address and port.']);
                            exit;
                        }
                    } catch (RedisException $e) {
                        wp_send_json_error(['message' => 'Redis Connection unable to be Validated.Please check ip address and port.']);
                        exit;
                    } 
                }
            }
            else{
                wp_send_json_error(['message' => 'Cannot find Redis on your server.']);
                exit;
            }
        }
        else if ($daf_cache_type == "Memcached") {
            if(class_exists('Memcached') && extension_loaded('memcached')){
                $memcached_servers =  array(
                    $ip_address_data
                );
                
                $found_server = '';
                foreach ($memcached_servers as $server) {
                    $temp_Memcached = new Memcached();
                    $temp_Memcached->setOption(Memcached::OPT_CONNECT_TIMEOUT, 1000);
                    list($hode, $port) = explode(':', $server);
                    $temp_Memcached->addServer($hode, $port);
                    try {
                        //Checks server
                        $temp_Memcached->getVersion();
                        if ($temp_Memcached->getResultCode() === 0) {
                            wp_send_json_success(['message' => 'Memcached Connection Validated.']);
                            exit;
                        }else{
                            wp_send_json_error(['message' => 'Memcached Connection unable to be Validated.Please check ip address and port.']);
                            exit;
                        }
                    } catch (Exception $e) {
                        wp_send_json_error(['message' => 'Memcached Connection unable to be Validated.Please check ip address and port.']);
                        exit;
                    }
                }
            }
            else{
                wp_send_json_error(['message' => 'Cannot find Memcached on your server.']);
                exit;
            }
        }
        else {
            wp_send_json_error(['message' => 'Memcached or Redis not enabled.']);
        }
        }
    add_action('wp_ajax_daf_check_connection_status', 'daf_check_connection_status');
}
if (!function_exists('load_divi_engine_style_divi_filter')) {
    add_action( 'admin_enqueue_scripts', 'load_divi_engine_style_divi_filter' , 20);
    /****
     * Enqueues the admin CSS and JavaScript assets for the Divi Engine module in the WordPress admin area.
     *
     * Determines the correct asset URLs and version based on the active Divi Engine plugin variant, and localizes the AJAX URL for use in JavaScript.
     */
    function load_divi_engine_style_divi_filter() {
        if (defined('DE_DB_WOO_VERSION')) {
            $url = DE_DB_WOO_URL.'/includes/modules/divi-ajax-filter/';
            $version = DE_DB_WOO_VERSION;
        }
        else if (defined('DE_DMACH_VERSION')) {
            $url = DE_DMACH_PATH_URL.'/includes/modules/divi-ajax-filter/';
            $version = DE_DMACH_VERSION;
        }
        else {
            $url = DE_DF_PLUGIN_URL;
            $version = DE_DF_VERSION;
        }
        
        $cssfile = $url.'css/divi-engine.min.css';
        wp_enqueue_style( 'divi_engine_style', $cssfile , false, $version );

        $jsfile = $url.'js/divi-engine.min.js';
        wp_enqueue_script('divi_engine_script', $jsfile, ['jquery'], $version, true);
        wp_localize_script('divi_engine_script', 'dafAjax', array('ajaxurl' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'daf_validate_cache' )));
    }
}

if(!function_exists('daf_theme_option_save_callback')){
    add_action('wp_ajax_daf_theme_option_save_callback', 'daf_theme_option_save_callback');
    function daf_theme_option_save_callback() {
        $daf_cache = daf_is_cache_available();
        if(empty($daf_cache)){
            ob_start();
            daf_no_cache_found_notice();
            $notice_html = ob_get_clean();

            wp_send_json_success([
                'notice_html' => $notice_html
            ]);
        }
        else{
            wp_send_json_success([
                'notice_html' => ''
            ]);
        }
    }
}