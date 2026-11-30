<?php

    if ( ! defined( 'ABSPATH' ) ) { exit;}
    if ( !class_exists( 'DE_DF' ) ) {
        class DE_DF
        {
            var $licence;

            var $interface;

            /**
            *
            * Run on class construct
            *
            */
            function __construct( )
                {
                    //$this->licence              =   new DE_DF_LICENSE();

                    //$this->interface            =   new DE_DF_options_interface();

                }

            static function log_data( $data )
                {
                    global $wp_filesystem;

                    // Initialize WP_Filesystem if not already initialized
                    if ( empty( $wp_filesystem ) ) {
                        require_once ABSPATH . '/wp-admin/includes/file.php';
                        WP_Filesystem();
                    }

                    $data   =   (array)$data;
                    $log_file = DE_DF_PATH . '/log.txt';
                    $log_content = '';

                    foreach($data   as  $key    =>  $line)
                        {
                            $key    =   trim($key);

                            if(!empty($key))
                                $log_content .= $key . " " . $line ."\n";
                                else
                                $log_content .= $line ."\n";
                        }

                    // Use WP_Filesystem API for file operations
                    if ( $wp_filesystem && method_exists( $wp_filesystem, 'put_contents' ) ) {
                        $existing_content = $wp_filesystem->exists( $log_file ) ? $wp_filesystem->get_contents( $log_file ) : '';
                        $wp_filesystem->put_contents( $log_file, $existing_content . $log_content, FS_CHMOD_FILE );
                    }
                }


        }
    }
    