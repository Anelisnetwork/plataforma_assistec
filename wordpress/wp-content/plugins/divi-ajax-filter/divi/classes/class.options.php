<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( !class_exists( 'DE_DF_options_interface' ) ) {
    class DE_DF_options_interface
        {

            var $licence;

            const P_CODE = 'DE_DAF';

            function __construct()
            {

                $this->licence          =   new DE_DF_LICENSE();
                

                if ( isset($_GET['page']) && in_array($_GET['page'], ['de-daf-options', 'divi-daf-license', 'divi-engine'], true) )  {  // phpcs:ignore WordPress.Security.NonceVerification.Recommended 
                    add_action( 'init', array($this, 'options_update'), 1 );
                }

                if ( !defined('DE_DB_WOO_VERSION')) {

                    $de_get = get_option( 'de_plugins', array() );

                    $product_key = array_search( self::P_CODE, $de_get);
                    
                    if(!$this->licence->licence_key_verify())
                    {
                        add_action('admin_notices', array($this, 'admin_no_key_notices'));
                        add_action('network_admin_notices', array($this, 'admin_no_key_notices'));
                        if ( $product_key === false ) {
                            $de_get[] = self::P_CODE;
                        }
                    } else {
                        if ( $product_key !== false  ) {
                            unset( $de_get[ $product_key ] );
                        }
                    }
                }

            }

            function __destruct()
            {

            }

            function network_admin_menu()
            {
                if(!$this->licence->licence_key_verify()) {

                    $hookID   = add_submenu_page('divi-engine', 'Divi Ajax Filter License', 'Divi Filter Ajax License', 'manage_options', 'de-daf-options', array($this, 'license_form_divi_daf'));

                  }
                    else{
                    $hookID   = add_submenu_page('divi-engine', 'Divi Ajax Filter License', 'Divi Ajax Filter License', 'manage_options', 'de-daf-options', array($this, 'licence_deactivate_form'));

                add_action('load-' . $hookID , array($this, 'load_dependencies'));
                add_action('load-' . $hookID , array($this, 'admin_notices'));

                add_action('admin_print_styles-' . $hookID , array($this, 'admin_print_styles'));
                add_action('admin_print_scripts-' . $hookID , array($this, 'admin_print_scripts'));


              }
            }

            function admin_menu()
                {

                    if(!$this->licence->licence_key_verify())
                        {
                            $hookID   = add_submenu_page('divi-engine', 'Divi Ajax Filter License', 'Divi Ajax Filter License', 'manage_options', 'divi-daf-license', array($this, 'license_form_divi_daf'));

                        }
                    else
                        {
                            $hookID   = add_submenu_page('divi-engine', 'Divi Ajax Filter License', 'Divi Ajax Filter License', 'manage_options', 'divi-daf-license', array($this, 'licence_deactivate_form'));


                            add_action('load-' . $hookID , array($this, 'load_dependencies'));


                        }

                    add_action('load-' . $hookID , array($this, 'admin_notices'));

                    add_action('admin_print_styles-' . $hookID , array($this, 'admin_print_styles'));
                    add_action('admin_print_scripts-' . $hookID , array($this, 'admin_print_scripts'));

                }


            function options_interface()
                {

                    if(!$this->licence->licence_key_verify() && !is_multisite())
                        {
                            $this->license_form_divi_daf();
                            return;
                        }

                    if(!$this->licence->licence_key_verify() && is_multisite())
                        {
                            $this->licence_multisite_require_nottice();
                            return;
                        }
                }

            function options_update()
                {

                    if (isset($_POST['daf_licence_form_submit'])) // phpcs:ignore
                        {
                            $this->licence_form_submit();
                            return;
                        }

                }

            function load_dependencies()
                {




                }

            function admin_notices()
                {
                    global $slt_form_submit_messages;

                    if($slt_form_submit_messages == '')
                        return;

                    $messages = $slt_form_submit_messages;


                    if(count($messages) > 0)
                        {
                            $messages_implode = implode("</p><p>", $messages);
                            ?> <div id='notice' class='updated error'><p><?php echo esc_html( $messages_implode ) ?></p></div> <?php
                        }

                }

            function admin_print_styles()
                {

                }

            function admin_print_scripts()
                {

                }


            function admin_no_key_notices()
                {
                    if ( !current_user_can('manage_options'))
                        return;

                    $screen = get_current_screen();

                    if( ! is_network_admin()   )
                        {
                            if(isset($screen->id) && $screen->id == 'divi-daf-license')
                                return;

                            if ( !is_plugin_active( 'divi-ajax-filter/divi-ajax-filter.php' ) )
                                return;

                            ?><div class="updated error"><p><?php echo esc_html( "Divi Ajax Filters is inactive, please enter your", 'divi-ajax-filter' ) ?> <a href="admin.php?page=divi-daf-license"><?php echo esc_html( "License Key", 'divi-ajax-filter' ) ?></a> to get updates</p></div><?php
                        }

                }

            function licence_form_submit()
                {
                    global $slt_form_submit_messages;

                    $nonce = '';
                    if ( isset( $_POST['divi_daf_license_nonce'] ) ) {
                        $nonce = sanitize_text_field( wp_unslash( $_POST['divi_daf_license_nonce'] ) );
                        $verify = wp_verify_nonce( $nonce, 'divi_daf_license' );                        
                    } elseif ( isset( $_POST['daf_license_nonce'] ) ) {
                        $nonce = sanitize_text_field( wp_unslash( $_POST['daf_license_nonce'] ) );
                        $verify = wp_verify_nonce( $nonce, 'daf_license' );
                    }


                    if ( ! $nonce || ! $verify ) {
                        wp_die( esc_html__( 'Security check failed.', 'your-textdomain' ) );
                    }
                    
                    $submit     = ! empty( $_POST['daf_licence_form_submit'] );
                    $deactivate = ! empty( $_POST['daf_licence_deactivate'] );

                    if ( $submit && $deactivate ) {

                            global $slt_form_submit_messages;

                            $license_data = DE_DF_LICENSE::get_licence_data();
                            $license_key = $license_data['key'];

                            //build the request query
                            $args = array(
                                                'woo_sl_action'         => 'deactivate',
                                                'licence_key'           => $license_key,
                                                'product_unique_id'     => DE_DF_PRODUCT_ID,
                                                'domain'                => DE_DF_INSTANCE
                                            );
                            $request_uri    = DE_DF_APP_API_URL . '?' . http_build_query( $args , '', '&');
                            $data           = wp_remote_get( $request_uri );

                            //log if debug
                            If (defined('WP_DEBUG') &&  WP_DEBUG    === TRUE)
                                {
                                    DE_DF::log_data("------\nArguments:");
                                    DE_DF::log_data($args);

                                    DE_DF::log_data("\nResponse Body:");
                                    DE_DF::log_data($data['body']);
                                    DE_DF::log_data("\nResponse Server Response:");
                                    DE_DF::log_data($data['response']);
                                }

                            if(is_wp_error( $data ) || $data['response']['code'] != 200)
                                {

                                    if ( $data['response']['code'] == 403 ) {
                                        $header_data = $data['headers']->getAll();
                                        $cf_ray = $header_data['cf-ray'];
                                        $slt_form_submit_messages[] .= __('There was a problem connecting to diviengine.com. It seems our firewall blocked you from accessing our server. Please contact support with this Ray ID: ', 'divi-ajax-filter') . $cf_ray;
                                    } else {
                                        $slt_form_submit_messages[] .= __('There was a problem connecting to ', 'divi-ajax-filter') . DE_DF_APP_API_URL;    
                                    }

                                    return;
                                }

                                $response_block = json_decode($data['body'], true);

                            // check if the response is not empty
                            if (is_array($response_block) && count($response_block) > 0) {

                            //retrieve the last message within the $response_block
                            $response_block = $response_block[count($response_block) - 1];
                            $response = $response_block['message'];

                            if(isset($response_block['status'])) {
                                if($response_block['status'] == 'success' && $response_block['status_code'] == 's201') {
                                            //the license is active and the software is active
                                            $slt_form_submit_messages[] = $response_block['message'];

                                            $license_data = DE_DF_LICENSE::get_licence_data();

                                            //save the license
                                            $license_data['key']          = '';
                                            $license_data['last_check']   = time();

                                            DE_DF_LICENSE::update_licence_data ( $license_data );
                                        } else if ($response_block['status_code'] == 'e002' || $response_block['status_code'] == 'e104' || $response_block['status_code'] == 'e110') {
                                                    $license_data = DE_DF_LICENSE::get_licence_data();

                                                    //save the license
                                                    $license_data['key']          = '';
                                                    $license_data['last_check']   = time();

                                                    DE_DF_LICENSE::update_licence_data ( $license_data );
                                                }
                                        else
                                        {
                                            $slt_form_submit_messages[] = __('There was a problem deactivating the licence: ', 'divi-ajax-filter') . $response_block['message'];

                                            return;
                                        }
                                }
                                else
                                {
                                    $slt_form_submit_messages[] = __('There was a problem with the data block received from ' . DE_DF_APP_API_URL, 'divi-ajax-filter');
                                    return;
                                }
                            }

                            //redirect
                            $current_url    =   'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; // phpcs:ignore

                            wp_safe_redirect($current_url);
                            die();

                        }


                    if (isset($_POST['daf_licence_form_submit']) && wp_verify_nonce($_POST['daf_license_nonce'],'daf_license')) // phpcs:ignore
                        {

                            $license_key = isset($_POST['license_key'])? sanitize_key(trim($_POST['license_key'])) : ''; // phpcs:ignore

                            if($license_key == '')
                                {
                                    $slt_form_submit_messages[] = __("License Key can't be empty", 'divi-ajax-filter');
                                    return;
                                }

                            //build the request query
                            $args = array(
                                                'woo_sl_action'         => 'activate',
                                                'licence_key'       => $license_key,
                                                'product_unique_id'        => DE_DF_PRODUCT_ID,
                                                'domain'          => DE_DF_INSTANCE
                                            );
                            $request_uri    = DE_DF_APP_API_URL . '?' . http_build_query( $args , '', '&');
                            $data           = wp_remote_get( $request_uri );

                            //log if debug
                            If (defined('WP_DEBUG') &&  WP_DEBUG    === TRUE)
                                {
                                    DE_DF::log_data("------\nArguments:");
                                    DE_DF::log_data($args);

                                    DE_DF::log_data("\nResponse Body:");
                                    DE_DF::log_data($data['body']);
                                    DE_DF::log_data("\nResponse Server Response:");
                                    DE_DF::log_data($data['response']);
                                }

                            if(is_wp_error( $data ) || $data['response']['code'] != 200)
                                {
                                    if ( $data['response']['code'] == 403 ) {
                                        $header_data = $data['headers']->getAll();
                                        $cf_ray = $header_data['cf-ray'];
                                        $slt_form_submit_messages[] .= __('There was a problem connecting to diviengine.com. It seems our firewall blocked you from accessing our server. Please contact support with this Ray ID: ', 'divi-ajax-filter') . $cf_ray;
                                    } else {
                                        $slt_form_submit_messages[] .= __('There was a problem connecting to ', 'divi-ajax-filter') . DE_DF_APP_API_URL;    
                                    }
                                    return;
                                }

                                $response_block = json_decode($data['body'], true);
                                
                            // check if the response is not empty
                            if (is_array($response_block) && count($response_block) > 0) {

                            //retrieve the last message within the $response_block
                            $response_block = $response_block[count($response_block) - 1];
                            $response = $response_block['message'];

                            if(isset($response_block['status'])) {
                                if($response_block['status'] == 'success' && ( $response_block['status_code'] == 's100' || $response_block['status_code'] == 's101' ) ) {
                                            //the license is active and the software is active
                                            $slt_form_submit_messages[] = $response_block['message'];

                                            $license_data = DE_DF_LICENSE::get_licence_data();

                                            //save the license
                                            $license_data['key']          = $license_key;
                                            $license_data['last_check']   = time();

                                            DE_DF_LICENSE::update_licence_data ( $license_data );

                                        }
                                        else
                                        {
                                            $slt_form_submit_messages[] = __('There was a problem activating the licence: ', 'divi-ajax-filter') . $response_block['message'];
                                            return;
                                        }
                                }
                                else
                                {
                                    $slt_form_submit_messages[] = __('There was a problem with the data block received from ' . DE_DF_APP_API_URL, 'divi-ajax-filter');
                                    return;
                                }
                            }

                            //redirect
                            $current_url    =   'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]"; // phpcs:ignore

                            wp_safe_redirect($current_url);
                            die();
                        }

                }

            function license_form_divi_daf()
                {
                    ?>
                        <div class="wrap">
                            <div id="icon-settings" class="icon32"></div>
                            <h2><?php esc_html_e( "Divi Ajax Filter Software License", 'divi-ajax-filter' ) ?><br />&nbsp;</h2>


                            <form id="form_data" name="form" method="post">
                                <div class="postbox">

                                        <?php wp_nonce_field('divi_daf_license','divi_daf_license_nonce'); ?>
                                        <input type="hidden" name="daf_licence_form_submit" value="true" />



                                         <div class="section section-text ">
                                            <h4 class="heading"><?php esc_html_e( "License Key", 'divi-ajax-filter' ) ?></h4>
                                            <div class="option">
                                                <div class="controls">
                                                    <input type="text" value="" name="license_key" class="text-input">
                                                </div>
                                                <div class="explain"><?php esc_html_e( "Enter the License Key you got when bought this product. If you lost the key, you can always retrieve it from", 'divi-ajax-filter' ) ?> <a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( "My Account", 'divi-ajax-filter' ) ?></a><br />
                                                <?php esc_html_e( "More keys can be generate from", 'divi-ajax-filter' ) ?> <a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( "My Account", 'divi-ajax-filter' ) ?></a>
                                                </div>
                                            </div>
                                        </div>


                                </div>

                                <p class="submit">
                                    <input type="submit" name="Submit" class="button button-primary" value="<?php esc_html_e('Save', 'divi-ajax-filter') ?>">
                                </p>
                            </form>
                        </div>
                    <?php

                }

            function licence_deactivate_form()
                {
                    $license_data = DE_DF_LICENSE::get_licence_data();

                    if(is_multisite())
                        {
                            ?>
                                <div class="wrap">
                                    <div id="icon-settings" class="icon32"></div>
                                    <h2><?php esc_html_e( "General Settings", 'divi-ajax-filter' ) ?></h2>
                            <?php
                        }

                    ?>
                        <div id="form_data">
                        <h2 class="subtitle"><?php esc_html_e( "Divi Ajax Filter Software License", 'divi-ajax-filter' ) ?></h2>
                        <div class="postbox">
                            <form id="form_data" name="form" method="post">
                                <?php wp_nonce_field('divi_daf_license','divi_daf_license_nonce'); ?>
                                <input type="hidden" name="daf_licence_form_submit" value="true" />
                                <input type="hidden" name="daf_licence_deactivate" value="true" />

                                 <div class="section section-text ">
                                    <h4 class="heading"><?php esc_html_e( "License Key", 'divi-ajax-filter' ) ?></h4>
                                    <div class="option">
                                        <div class="controls">
                                            <?php
                                                if($this->licence->is_local_instance())
                                                {
                                                ?>
                                                <p>Local instance, no key applied.</p>
                                                <?php
                                                }
                                                else {
                                                ?>
                                            <p><b><?php echo esc_html( substr($license_data['key'], 0, 20) ) ?>-xxxxxxxx-xxxxxxxx</b> &nbsp;&nbsp;&nbsp;<a class="button-primary" title="Deactivate" href="javascript: void(0)" onclick="jQuery(this).closest('form').submit();">Deactivate</a></p>
                                            <?php } ?>
                                        </div>
                                        <div class="explain"><?php esc_html_e( "You can generate more keys from", 'divi-ajax-filter' ) ?> <a href="http://diviengine.com/my-account/" target="_blank">My Account</a>
                                        </div>
                                    </div>
                                </div>
                             </form>
                        </div>
                        </div>
                    <?php

                    if(is_multisite())
                        {
                            ?>
                                </div>
                            <?php
                        }
                }

            function licence_multisite_require_nottice()
                {
                    ?>
                        <div class="wrap">
                            <div id="icon-settings" class="icon32"></div>
                            <h2><?php esc_html_e( "General Settings", 'divi-ajax-filter' ) ?></h2>

                            <h2 class="subtitle"><?php esc_html_e( "Divi Ajax Filter Software License", 'divi-ajax-filter' ) ?></h2>
                            <div id="form_data">
                                <div class="postbox">
                                    <div class="section section-text ">
                                        <h4 class="heading"><?php esc_html_e( "License Key Required", 'divi-ajax-filter' ) ?>!</h4>
                                        <div class="option">
                                            <div class="explain"><?php esc_html_e( "Enter the License Key you got when bought this product. If you lost the key, you can always retrieve it from", 'divi-ajax-filter' ) ?> <a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( "My Account", 'divi-ajax-filter' ) ?></a><br />
                                            <?php esc_html_e( "More keys can be generate from", 'divi-ajax-filter' ) ?> <a href="http://diviengine.com/my-account/" target="_blank"><?php esc_html_e( "My Account", 'divi-ajax-filter' ) ?></a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php

                }


        }
}

?>
