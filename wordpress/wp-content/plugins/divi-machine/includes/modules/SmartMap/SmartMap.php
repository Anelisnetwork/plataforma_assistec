<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class de_mach_smartmap_code extends ET_Builder_Module {

    public $vb_support = 'on';

    public $folder_name;
    public $fields_defaults;
    public $text_shadow;
    public $margin_padding;
    public $_additional_fields_options;
    public $child_item_text;

    protected $module_credits = array(
        'module_uri' => DE_DMACH_PRODUCT_URL,
        'author'     => DE_DMACH_AUTHOR,
        'author_uri' => DE_DMACH_URL,
    );

    function init() {
        $this->name       = esc_html__( 'SmartMap - Divi Machine', 'divi-machine' );
        $this->slug = 'et_pb_de_mach_smartmap';
    	$this->vb_support      = 'on';
    	$this->child_slug      = 'et_pb_de_mach_smartmap_pin';
        $this->child_item_text = esc_html__( 'SmartMap Pin', 'divi-machine' );
        $this->folder_name = 'divi_machine';
        
        $this->settings_modal_toggles = array(
            'general' => array(
                'toggles' => array(
                    'main_content' => esc_html__( 'Main Options', 'divi-machine' ),
                    //'layout' => esc_html__( 'Layout Options', 'divi-machine' ),
                ),
            ),
            'advanced' => array(
                'toggles' => array(
					'clustering'		=> array(
						'title' => esc_html__( 'Clustering', 'divi-form-builder'),
						'tabbed_subtoggles' => false,
                ),
                )
            )
        );

        $this->main_css_element = '%%order_class%%';

        /* $this->advanced_fields = array(
            'fonts' => array(
                'title' => array(
                    'label'    => esc_html__( 'Orderby', 'divi-machine' ),
                    'css'      => array(
                        'main' => "%%order_class%% .et_pb_contact_select",
                        'important' => 'plugin_only',
                    ),
                    'font_size' => array(
                        'default' => '14px',
                    ),
                    'line_height' => array(
                        'default' => '1em',
                    ),
                    'tab_slug'          => 'advanced',
                    'toggle_slug'       => 'orderby_design',
                ),
            ),
            'background' => array(
                'settings' => array(
                    'color' => 'alpha',
                ),
            ),

            'button'    => array(),
            'box_shadow' => array(
                'default' => array(),
            ),
            'margin_padding' => array(
              'css'        => array(
                  'main'    => '%%order_class%% .dmach-orderby-select',
                  'padding' => '%%order_class%% .dmach-orderby-select',
                  'margin'  => '%%order_class%% .dmach-orderby-select',
              ),
              'important' => 'all',
            ),
        ); */

        $this->custom_css_fields = array();
        $this->help_videos = array();
    }

    function get_fields() {

        $fields = array(
            'map_api_key'   => array(
                'label'           => esc_html__( 'SmartMap API Key', 'divi-machine' ),
                'type'            => 'text',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Add your SmartMap API Key here.', 'divi-machine' ),
            ),
            'map_center_address'    => array(
                'label'           => esc_html__( 'Map Center Address', 'divi-machine' ),
                'type'            => 'text',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Add the address you want the map to center on.', 'divi-machine' ),
            ),
            // Country for Address
            'map_country' => array(
                'label'           => esc_html__( 'Country', 'divi-machine' ),
                'type'            => 'select',
                'options'         => array(
                    'AF' => __( 'Afghanistan', 'divi-machine' ), 
                    'AL' => __( 'Albania', 'divi-machine' ), 
                    'DZ' => __( 'Algeria', 'divi-machine' ), 
                    'AS' => __( 'American Samoa', 'divi-machine' ), 
                    'AD' => __( 'Andorra', 'divi-machine' ), 
                    'AO' => __( 'Angola', 'divi-machine' ), 
                    'AI' => __( 'Anguilla', 'divi-machine' ), 
                    'AQ' => __( 'Antarctica', 'divi-machine' ), 
                    'AG' => __( 'Antigua and Barbuda', 'divi-machine' ), 
                    'AR' => __( 'Argentina', 'divi-machine' ), 
                    'AM' => __( 'Armenia', 'divi-machine' ), 
                    'AW' => __( 'Aruba', 'divi-machine' ), 
                    'AU' => __( 'Australia', 'divi-machine' ), 
                    'AT' => __( 'Austria', 'divi-machine' ), 
                    'AZ' => __( 'Azerbaijan', 'divi-machine' ), 
                    'BS' => __( 'Bahamas', 'divi-machine' ), 
                    'BH' => __( 'Bahrain', 'divi-machine' ), 
                    'BD' => __( 'Bangladesh', 'divi-machine' ), 
                    'BB' => __( 'Barbados', 'divi-machine' ), 
                    'BY' => __( 'Belarus', 'divi-machine' ), 
                    'BE' => __( 'Belgium', 'divi-machine' ), 
                    'BZ' => __( 'Belize', 'divi-machine' ), 
                    'BJ' => __( 'Benin', 'divi-machine' ), 
                    'BM' => __( 'Bermuda', 'divi-machine' ), 
                    'BT' => __( 'Bhutan', 'divi-machine' ), 
                    'BO' => __( 'Bolivia', 'divi-machine' ), 
                    'BA' => __( 'Bosnia and Herzegovina', 'divi-machine' ), 
                    'BW' => __( 'Botswana', 'divi-machine' ), 
                    'BV' => __( 'Bouvet Island', 'divi-machine' ), 
                    'BR' => __( 'Brazil', 'divi-machine' ), 
                    'BQ' => __( 'British Antarctic Territory', 'divi-machine' ), 
                    'IO' => __( 'British Indian Ocean Territory', 'divi-machine' ), 
                    'VG' => __( 'British Virgin Islands', 'divi-machine' ), 
                    'BN' => __( 'Brunei', 'divi-machine' ), 
                    'BG' => __( 'Bulgaria', 'divi-machine' ), 
                    'BF' => __( 'Burkina Faso', 'divi-machine' ), 
                    'BI' => __( 'Burundi', 'divi-machine' ), 
                    'KH' => __( 'Cambodia', 'divi-machine' ), 
                    'CM' => __( 'Cameroon', 'divi-machine' ), 
                    'CA' => __( 'Canada', 'divi-machine' ), 
                    'CT' => __( 'Canton and Enderbury Islands', 'divi-machine' ), 
                    'CV' => __( 'Cape Verde', 'divi-machine' ), 
                    'KY' => __( 'Cayman Islands', 'divi-machine' ), 
                    'CF' => __( 'Central African Republic', 'divi-machine' ), 
                    'TD' => __( 'Chad', 'divi-machine' ), 
                    'CL' => __( 'Chile', 'divi-machine' ), 
                    'CN' => __( 'China', 'divi-machine' ), 
                    'CX' => __( 'Christmas Island', 'divi-machine' ), 
                    'CC' => __( 'Cocos [Keeling] Islands', 'divi-machine' ), 
                    'CO' => __( 'Colombia', 'divi-machine' ), 
                    'KM' => __( 'Comoros', 'divi-machine' ), 
                    'CG' => __( 'Congo - Brazzaville', 'divi-machine' ), 
                    'CD' => __( 'Congo - Kinshasa', 'divi-machine' ), 
                    'CK' => __( 'Cook Islands', 'divi-machine' ), 
                    'CR' => __( 'Costa Rica', 'divi-machine' ), 
                    'HR' => __( 'Croatia', 'divi-machine' ), 
                    'CU' => __( 'Cuba', 'divi-machine' ), 
                    'CY' => __( 'Cyprus', 'divi-machine' ), 
                    'CZ' => __( 'Czech Republic', 'divi-machine' ), 
                    'CI' => __( 'Côte d’Ivoire', 'divi-machine' ), 
                    'DK' => __( 'Denmark', 'divi-machine' ), 
                    'DJ' => __( 'Djibouti', 'divi-machine' ), 
                    'DM' => __( 'Dominica', 'divi-machine' ), 
                    'DO' => __( 'Dominican Republic', 'divi-machine' ), 
                    'NQ' => __( 'Dronning Maud Land', 'divi-machine' ), 
                    'DD' => __( 'East Germany', 'divi-machine' ), 
                    'EC' => __( 'Ecuador', 'divi-machine' ), 
                    'EG' => __( 'Egypt', 'divi-machine' ), 
                    'SV' => __( 'El Salvador', 'divi-machine' ), 
                    'GQ' => __( 'Equatorial Guinea', 'divi-machine' ), 
                    'ER' => __( 'Eritrea', 'divi-machine' ), 
                    'EE' => __( 'Estonia', 'divi-machine' ), 
                    'ET' => __( 'Ethiopia', 'divi-machine' ), 
                    'FK' => __( 'Falkland Islands', 'divi-machine' ), 
                    'FO' => __( 'Faroe Islands', 'divi-machine' ), 
                    'FJ' => __( 'Fiji', 'divi-machine' ), 
                    'FI' => __( 'Finland', 'divi-machine' ), 
                    'FR' => __( 'France', 'divi-machine' ), 
                    'GF' => __( 'French Guiana', 'divi-machine' ), 
                    'PF' => __( 'French Polynesia', 'divi-machine' ), 
                    'TF' => __( 'French Southern Territories', 'divi-machine' ), 
                    'FQ' => __( 'French Southern and Antarctic Territories', 'divi-machine' ), 
                    'GA' => __( 'Gabon', 'divi-machine' ), 
                    'GM' => __( 'Gambia', 'divi-machine' ), 
                    'GE' => __( 'Georgia', 'divi-machine' ), 
                    'DE' => __( 'Germany', 'divi-machine' ), 
                    'GH' => __( 'Ghana', 'divi-machine' ), 
                    'GI' => __( 'Gibraltar', 'divi-machine' ), 
                    'GR' => __( 'Greece', 'divi-machine' ), 
                    'GL' => __( 'Greenland', 'divi-machine' ), 
                    'GD' => __( 'Grenada', 'divi-machine' ), 
                    'GP' => __( 'Guadeloupe', 'divi-machine' ), 
                    'GU' => __( 'Guam', 'divi-machine' ), 
                    'GT' => __( 'Guatemala', 'divi-machine' ), 
                    'GG' => __( 'Guernsey', 'divi-machine' ), 
                    'GN' => __( 'Guinea', 'divi-machine' ), 
                    'GW' => __( 'Guinea-Bissau', 'divi-machine' ), 
                    'GY' => __( 'Guyana', 'divi-machine' ), 
                    'HT' => __( 'Haiti', 'divi-machine' ), 
                    'HM' => __( 'Heard Island and McDonald Islands', 'divi-machine' ), 
                    'HN' => __( 'Honduras', 'divi-machine' ), 
                    'HK' => __( 'Hong Kong SAR China', 'divi-machine' ), 
                    'HU' => __( 'Hungary', 'divi-machine' ), 
                    'IS' => __( 'Iceland', 'divi-machine' ), 
                    'IN' => __( 'India', 'divi-machine' ), 
                    'ID' => __( 'Indonesia', 'divi-machine' ), 
                    'IR' => __( 'Iran', 'divi-machine' ), 
                    'IQ' => __( 'Iraq', 'divi-machine' ), 
                    'IE' => __( 'Ireland', 'divi-machine' ), 
                    'IM' => __( 'Isle of Man', 'divi-machine' ), 
                    'IL' => __( 'Israel', 'divi-machine' ), 
                    'IT' => __( 'Italy', 'divi-machine' ), 
                    'JM' => __( 'Jamaica', 'divi-machine' ), 
                    'JP' => __( 'Japan', 'divi-machine' ), 
                    'JE' => __( 'Jersey', 'divi-machine' ), 
                    'JT' => __( 'Johnston Island', 'divi-machine' ), 
                    'JO' => __( 'Jordan', 'divi-machine' ), 
                    'KZ' => __( 'Kazakhstan', 'divi-machine' ), 
                    'KE' => __( 'Kenya', 'divi-machine' ), 
                    'KI' => __( 'Kiribati', 'divi-machine' ), 
                    'KW' => __( 'Kuwait', 'divi-machine' ), 
                    'KG' => __( 'Kyrgyzstan', 'divi-machine' ), 
                    'LA' => __( 'Laos', 'divi-machine' ), 
                    'LV' => __( 'Latvia', 'divi-machine' ), 
                    'LB' => __( 'Lebanon', 'divi-machine' ), 
                    'LS' => __( 'Lesotho', 'divi-machine' ), 
                    'LR' => __( 'Liberia', 'divi-machine' ), 
                    'LY' => __( 'Libya', 'divi-machine' ), 
                    'LI' => __( 'Liechtenstein', 'divi-machine' ), 
                    'LT' => __( 'Lithuania', 'divi-machine' ), 
                    'LU' => __( 'Luxembourg', 'divi-machine' ), 
                    'MO' => __( 'Macau SAR China', 'divi-machine' ), 
                    'MK' => __( 'Macedonia', 'divi-machine' ), 
                    'MG' => __( 'Madagascar', 'divi-machine' ), 
                    'MW' => __( 'Malawi', 'divi-machine' ), 
                    'MY' => __( 'Malaysia', 'divi-machine' ), 
                    'MV' => __( 'Maldives', 'divi-machine' ), 
                    'ML' => __( 'Mali', 'divi-machine' ), 
                    'MT' => __( 'Malta', 'divi-machine' ), 
                    'MH' => __( 'Marshall Islands', 'divi-machine' ), 
                    'MQ' => __( 'Martinique', 'divi-machine' ), 
                    'MR' => __( 'Mauritania', 'divi-machine' ), 
                    'MU' => __( 'Mauritius', 'divi-machine' ), 
                    'YT' => __( 'Mayotte', 'divi-machine' ), 
                    'FX' => __( 'Metropolitan France', 'divi-machine' ), 
                    'MX' => __( 'Mexico', 'divi-machine' ), 
                    'FM' => __( 'Micronesia', 'divi-machine' ), 
                    'MI' => __( 'Midway Islands', 'divi-machine' ), 
                    'MD' => __( 'Moldova', 'divi-machine' ), 
                    'MC' => __( 'Monaco', 'divi-machine' ), 
                    'MN' => __( 'Mongolia', 'divi-machine' ), 
                    'ME' => __( 'Montenegro', 'divi-machine' ), 
                    'MS' => __( 'Montserrat', 'divi-machine' ), 
                    'MA' => __( 'Morocco', 'divi-machine' ), 
                    'MZ' => __( 'Mozambique', 'divi-machine' ), 
                    'MM' => __( 'Myanmar [Burma]', 'divi-machine' ), 
                    'NA' => __( 'Namibia', 'divi-machine' ), 
                    'NR' => __( 'Nauru', 'divi-machine' ), 
                    'NP' => __( 'Nepal', 'divi-machine' ), 
                    'NL' => __( 'Netherlands', 'divi-machine' ), 
                    'AN' => __( 'Netherlands Antilles', 'divi-machine' ), 
                    'NT' => __( 'Neutral Zone', 'divi-machine' ), 
                    'NC' => __( 'New Caledonia', 'divi-machine' ), 
                    'NZ' => __( 'New Zealand', 'divi-machine' ), 
                    'NI' => __( 'Nicaragua', 'divi-machine' ), 
                    'NE' => __( 'Niger', 'divi-machine' ), 
                    'NG' => __( 'Nigeria', 'divi-machine' ), 
                    'NU' => __( 'Niue', 'divi-machine' ), 
                    'NF' => __( 'Norfolk Island', 'divi-machine' ), 
                    'KP' => __( 'North Korea', 'divi-machine' ), 
                    'VD' => __( 'North Vietnam', 'divi-machine' ), 
                    'MP' => __( 'Northern Mariana Islands', 'divi-machine' ), 
                    'NO' => __( 'Norway', 'divi-machine' ), 
                    'OM' => __( 'Oman', 'divi-machine' ), 
                    'PC' => __( 'Pacific Islands Trust Territory', 'divi-machine' ), 
                    'PK' => __( 'Pakistan', 'divi-machine' ), 
                    'PW' => __( 'Palau', 'divi-machine' ), 
                    'PS' => __( 'Palestinian Territories', 'divi-machine' ), 
                    'PA' => __( 'Panama', 'divi-machine' ), 
                    'PZ' => __( 'Panama Canal Zone', 'divi-machine' ), 
                    'PG' => __( 'Papua New Guinea', 'divi-machine' ), 
                    'PY' => __( 'Paraguay', 'divi-machine' ), 
                    'YD' => __( 'People\'s Democratic Republic of Yemen', 'divi-machine' ), 
                    'PE' => __( 'Peru', 'divi-machine' ), 
                    'PH' => __( 'Philippines', 'divi-machine' ), 
                    'PN' => __( 'Pitcairn Islands', 'divi-machine' ), 
                    'PL' => __( 'Poland', 'divi-machine' ), 
                    'PT' => __( 'Portugal', 'divi-machine' ), 
                    'PR' => __( 'Puerto Rico', 'divi-machine' ), 
                    'QA' => __( 'Qatar', 'divi-machine' ), 
                    'RO' => __( 'Romania', 'divi-machine' ), 
                    'RU' => __( 'Russia', 'divi-machine' ), 
                    'RW' => __( 'Rwanda', 'divi-machine' ), 
                    'BL' => __( 'Saint Barthélemy', 'divi-machine' ), 
                    'SH' => __( 'Saint Helena', 'divi-machine' ), 
                    'KN' => __( 'Saint Kitts and Nevis', 'divi-machine' ), 
                    'LC' => __( 'Saint Lucia', 'divi-machine' ), 
                    'MF' => __( 'Saint Martin', 'divi-machine' ), 
                    'PM' => __( 'Saint Pierre and Miquelon', 'divi-machine' ), 
                    'VC' => __( 'Saint Vincent and the Grenadines', 'divi-machine' ), 
                    'WS' => __( 'Samoa', 'divi-machine' ), 
                    'SM' => __( 'San Marino', 'divi-machine' ), 
                    'SA' => __( 'Saudi Arabia', 'divi-machine' ), 
                    'SN' => __( 'Senegal', 'divi-machine' ), 
                    'RS' => __( 'Serbia', 'divi-machine' ), 
                    'CS' => __( 'Serbia and Montenegro', 'divi-machine' ), 
                    'SC' => __( 'Seychelles', 'divi-machine' ), 
                    'SL' => __( 'Sierra Leone', 'divi-machine' ), 
                    'SG' => __( 'Singapore', 'divi-machine' ), 
                    'SK' => __( 'Slovakia', 'divi-machine' ), 
                    'SI' => __( 'Slovenia', 'divi-machine' ), 
                    'SB' => __( 'Solomon Islands', 'divi-machine' ), 
                    'SO' => __( 'Somalia', 'divi-machine' ), 
                    'ZA' => __( 'South Africa', 'divi-machine' ), 
                    'GS' => __( 'South Georgia and the South Sandwich Islands', 'divi-machine' ), 
                    'KR' => __( 'South Korea', 'divi-machine' ), 
                    'ES' => __( 'Spain', 'divi-machine' ), 
                    'LK' => __( 'Sri Lanka', 'divi-machine' ), 
                    'SD' => __( 'Sudan', 'divi-machine' ), 
                    'SR' => __( 'Suriname', 'divi-machine' ), 
                    'SJ' => __( 'Svalbard and Jan Mayen', 'divi-machine' ), 
                    'SZ' => __( 'Swaziland', 'divi-machine' ), 
                    'SE' => __( 'Sweden', 'divi-machine' ), 
                    'CH' => __( 'Switzerland', 'divi-machine' ), 
                    'SY' => __( 'Syria', 'divi-machine' ), 
                    'ST' => __( 'São Tomé and Príncipe', 'divi-machine' ), 
                    'TW' => __( 'Taiwan', 'divi-machine' ), 
                    'TJ' => __( 'Tajikistan', 'divi-machine' ), 
                    'TZ' => __( 'Tanzania', 'divi-machine' ), 
                    'TH' => __( 'Thailand', 'divi-machine' ), 
                    'TL' => __( 'Timor-Leste', 'divi-machine' ), 
                    'TG' => __( 'Togo', 'divi-machine' ), 
                    'TK' => __( 'Tokelau', 'divi-machine' ), 
                    'TO' => __( 'Tonga', 'divi-machine' ), 
                    'TT' => __( 'Trinidad and Tobago', 'divi-machine' ), 
                    'TN' => __( 'Tunisia', 'divi-machine' ), 
                    'TR' => __( 'Turkey', 'divi-machine' ), 
                    'TM' => __( 'Turkmenistan', 'divi-machine' ), 
                    'TC' => __( 'Turks and Caicos Islands', 'divi-machine' ), 
                    'TV' => __( 'Tuvalu', 'divi-machine' ), 
                    'UM' => __( 'U.S. Minor Outlying Islands', 'divi-machine' ), 
                    'PU' => __( 'U.S. Miscellaneous Pacific Islands', 'divi-machine' ), 
                    'VI' => __( 'U.S. Virgin Islands', 'divi-machine' ), 
                    'UG' => __( 'Uganda', 'divi-machine' ), 
                    'UA' => __( 'Ukraine', 'divi-machine' ), 
                    'SU' => __( 'Union of Soviet Socialist Republics', 'divi-machine' ), 
                    'AE' => __( 'United Arab Emirates', 'divi-machine' ), 
                    'GB' => __( 'United Kingdom', 'divi-machine' ), 
                    'US' => __( 'United States', 'divi-machine' ), 
                    'ZZ' => __( 'Unknown or Invalid Region', 'divi-machine' ), 
                    'UY' => __( 'Uruguay', 'divi-machine' ), 
                    'UZ' => __( 'Uzbekistan', 'divi-machine' ), 
                    'VU' => __( 'Vanuatu', 'divi-machine' ), 
                    'VA' => __( 'Vatican City', 'divi-machine' ), 
                    'VE' => __( 'Venezuela', 'divi-machine' ), 
                    'VN' => __( 'Vietnam', 'divi-machine' ), 
                    'WK' => __( 'Wake Island', 'divi-machine' ), 
                    'WF' => __( 'Wallis and Futuna', 'divi-machine' ), 
                    'EH' => __( 'Western Sahara', 'divi-machine' ), 
                    'YE' => __( 'Yemen', 'divi-machine' ), 
                    'ZM' => __( 'Zambia', 'divi-machine' ), 
                    'ZW' => __( 'Zimbabwe', 'divi-machine' ), 
                    'AX' => __( 'Åland Islands', 'divi-machine' ), 
                ),
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Choose the country for the address.', 'divi-machine' ),
            ),
            // Zoom Level - range type
            'map_zoom' => array(
                'label'           => esc_html__( 'Map Zoom Level', 'divi-machine' ),
                'type'            => 'range',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Set the zoom level of the map.', 'divi-machine' ),
                'default'         => '12',
                'range_settings'  => array(
                    'min'  => '0',
                    'max'  => '19',
                    'step' => '1',
                ),
            ),
            // Map Style : Lightmode, Darkmode, Greyscale, Nightmode, Colorblind
            'map_style' => array(
                'label'           => esc_html__( 'Map Style', 'divi-machine' ),
                'type'            => 'select',
                'options'         => array(
                    'lightmode'     => esc_html__( 'Light Mode', 'divi-machine' ),
                    'darkmode'      => esc_html__( 'Dark Mode', 'divi-machine' ),
                    'daylight'      => esc_html__( 'Daylight', 'divi-machine' ),
                    'greyscale'     => esc_html__( 'Greyscale', 'divi-machine' ),
                    'nightmode'     => esc_html__( 'Night Mode', 'divi-machine' ),
                    'colorblind'    => esc_html__( 'Colorblind', 'divi-machine' ),
                    'designmode'    => esc_html__( 'Design Mode', 'divi-machine' ),
                ),
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Choose the style of the map.', 'divi-machine' ),
            ),
            // Option for map height - range type
            'map_height' => array(
                'label'           => esc_html__( 'Map Height', 'divi-machine' ),
                'type'            => 'range',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Set the height of the map.', 'divi-machine' ),
                'default'         => '500',
                'range_settings'  => array(
                    'min'  => '200',
                    'max'  => '1200',
                    'step' => '10',
                ),
            ),
            // Enable/Disable Clustering
            'map_clustering' => array(
                'label'           => esc_html__( 'Enable Clustering', 'divi-machine' ),
                'type'            => 'yes_no_button',
                'option_category' => 'basic_option',
                'options'         => array(
                    'on'  => esc_html__( 'Yes', 'divi-machine' ),
                    'off' => esc_html__( 'No', 'divi-machine' ),
                ),
                'affects'         => array(
                    'map_clustering_max_zoom',
                    'map_clustering_custom_icon'
                ),
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Enable or disable clustering of pins on the map.', 'divi-machine' ),
            ),
            // Map Clustering Max Zoom level
            'map_clustering_max_zoom' => array(
                'label'           => esc_html__( 'Clustering Max Zoom Level', 'divi-machine' ),
                'type'            => 'text',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Set the maximum zoom level for clustering.', 'divi-machine' ),
                'depends_show_if' => 'on'
            ),
            // Clustering Custom Icon - file upload
            'map_clustering_custom_icon' => array(
                'label'           => esc_html__( 'Clustering Custom Icon', 'divi-machine' ),
                'type'            => 'upload',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'depends_show_if' => 'on',
                'description'     => esc_html__( 'Upload a custom icon for the clustering.', 'divi-machine' ),
            ),
            // Marker Icon - file upload
            'map_marker_icon' => array(
                'label'           => esc_html__( 'Marker Icon', 'divi-machine' ),
                'type'            => 'upload',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Upload a custom icon for the map markers.', 'divi-machine' ),
            ),
            // Marker Icon Width - range
            'map_marker_icon_width' => array(
                'label'           => esc_html__( 'Marker Icon Width', 'divi-machine' ),
                'type'            => 'range',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Set the width of the marker icon.', 'divi-machine' ),
                'default'         => '32',
                'range_settings'  => array(
                    'min'  => '16',
                    'max'  => '64',
                    'step' => '1',
                ),
            ),
            // Marker Icon Height - range
            'map_marker_icon_height' => array(
                'label'           => esc_html__( 'Marker Icon Height', 'divi-machine' ),
                'type'            => 'range',
                'option_category' => 'basic_option',
                'toggle_slug'     => 'main_content',
                'description'     => esc_html__( 'Set the height of the marker icon.', 'divi-machine' ),
                'default'         => '32',
                'range_settings'  => array(
                    'min'  => '16',
                    'max'  => '64',
                    'step' => '1',
                ),
            ),
            'clustering_small_color' 	=> array(
				'default'           => "#b5e28c99",
				'label'             => esc_html__('Clustering Small Size Color', 'divi-machine'),
				'type'              => 'color-alpha',
				'description'       => esc_html__('Change the Color of small sized clustering background.', 'divi-machine'),
				'option_category' 	=> 'layout_option',
				'tab_slug'         	=> 'advanced',
				'toggle_slug'     	=> 'clustering',
			),
            // Clustering Medium Color
            'clustering_medium_color' 	=> array(
                'default'           => "#f1d35799",
                'label'             => esc_html__('Clustering Medium Size Color', 'divi-machine'),
                'type'              => 'color-alpha',
                'description'       => esc_html__('Change the Color of medium sized clustering background.', 'divi-machine'),
                'option_category' 	=> 'layout_option',
                'tab_slug'         	=> 'advanced',
                'toggle_slug'     	=> 'clustering',
            ),
            // Clustering Large Color
            'clustering_large_color' 	=> array(
                'default'           => "#fd9c7399",
                'label'             => esc_html__('Clustering Large Size Color', 'divi-machine'),
                'type'              => 'color-alpha',
                'description'       => esc_html__('Change the Color of large sized clustering background.', 'divi-machine'),
                'option_category' 	=> 'layout_option',
                'tab_slug'         	=> 'advanced',
                'toggle_slug'     	=> 'clustering',
            ),
            'clustering_small_border_color' 	=> array(
				'default'           => "#6ecc3999",
				'label'             => esc_html__('Clustering Small Size Border Color', 'divi-machine'),
				'type'              => 'color-alpha',
				'description'       => esc_html__('Change the Color of small sized clustering background.', 'divi-machine'),
				'option_category' 	=> 'layout_option',
				'tab_slug'         	=> 'advanced',
				'toggle_slug'     	=> 'clustering',
			),
            // Clustering Medium Color
            'clustering_medium_border_color' 	=> array(
                'default'           => "#f0c20c99",
                'label'             => esc_html__('Clustering Medium Size Border Color', 'divi-machine'),
                'type'              => 'color-alpha',
                'description'       => esc_html__('Change the Color of medium sized clustering background.', 'divi-machine'),
                'option_category' 	=> 'layout_option',
                'tab_slug'         	=> 'advanced',
                'toggle_slug'     	=> 'clustering',
            ),
            // Clustering Large Color
            'clustering_large_border_color' 	=> array(
                'default'           => "#f1801799",
                'label'             => esc_html__('Clustering Large Size Border Color', 'divi-machine'),
                'type'              => 'color-alpha',
                'description'       => esc_html__('Change the Color of large sized clustering background.', 'divi-machine'),
                'option_category' 	=> 'layout_option',
                'tab_slug'         	=> 'advanced',
                'toggle_slug'     	=> 'clustering',
            ),
        );

        return $fields;
    }

    function render($attrs, $content, $render_slug){

        $map_api_key = $this->props['map_api_key'];
        $map_center_address = $this->props['map_center_address'];
        $map_country = $this->props['map_country'];
        $map_style = $this->props['map_style'];
        $map_clustering = $this->props['map_clustering'];
        $map_clustering_max_zoom = $this->props['map_clustering_max_zoom'];
        $map_clustering_custom_icon = $this->props['map_clustering_custom_icon'];
        $map_marker_icon = $this->props['map_marker_icon'];
        $map_marker_icon_width = $this->props['map_marker_icon_width'];
        $map_marker_icon_height = $this->props['map_marker_icon_height'];
        $map_height = isset($this->props['map_height'])?$this->props['map_height']:500;
        $map_zoom = isset($this->props['map_zoom'])?$this->props['map_zoom']:12;

        $cluster_small_color = isset($this->props['clustering_small_color'])? $this->props['clustering_small_color'] : "#b5e28c99";
        $cluster_medium_color = isset($this->props['clustering_medium_color'])? $this->props['clustering_medium_color'] : "#f1d35799";
        $cluster_large_color = isset($this->props['clustering_large_color'])? $this->props['clustering_large_color'] : "#fd9c7399";

        $cluster_small_border_color = isset($this->props['clustering_small_border_color'])? $this->props['clustering_small_border_color'] : "#6ecc3999";
        $cluster_medium_border_color = isset($this->props['clustering_medium_border_color'])? $this->props['clustering_medium_border_color'] : "#f0c20c99";
        $cluster_large_border_color = isset($this->props['clustering_large_border_color'])? $this->props['clustering_large_border_color'] : "#f1801799";

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .marker-cluster-small div',
            'declaration' => "
            background-color: {$cluster_small_color};
            "
        ));

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .marker-cluster-medium div',
            'declaration' => "
            background-color: {$cluster_medium_color};
            "
        ));

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .marker-cluster-large div',
            'declaration' => "
            background-color: {$cluster_large_color};
            "
        ));

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .marker-cluster-small',
            'declaration' => "
            background-color: {$cluster_small_border_color};
            "
        ));

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .marker-cluster-medium',
            'declaration' => "
            background-color: {$cluster_medium_border_color};
            "
        ));

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .marker-cluster-large',
            'declaration' => "
            background-color: {$cluster_large_border_color};
            "
        ));

        //wp_enqueue_script("smartmap", "https://www.yellowmap.com/api_rst/api/loader?libraries=free-3&apiKey={$map_api_key}", array(), null, true);
        

        $unique_id = uniqid('dmach-smartmap-');

        ob_start();

?>
        <script src="https://www.yellowmap.de/api_rst/api/loader?libraries=free-3&apiKey=<?php echo $map_api_key;?>"></script>
        <div class="dmach-smartmap" style="height:<?php echo esc_attr($map_height);?>px" id="<?php echo esc_attr($unique_id);?>" data-center-address="<?php echo $map_center_address; ?>" data-style="<?php echo $map_style; ?>" data-clustering="<?php echo $map_clustering; ?>" data-clustering-max-zoom="<?php echo $map_clustering_max_zoom; ?>" data-clustering-custom-icon="<?php echo $map_clustering_custom_icon; ?>" data-marker-icon="<?php echo $map_marker_icon; ?>" data-marker-icon-width="<?php echo $map_marker_icon_width; ?>" data-marker-icon-height="<?php echo $map_marker_icon_height; ?>">
        </div>

        <script>
            jQuery(document).ready(function(){
                ym.ready(function(modules) {
                    modules.geocode({
                        country: "<?php echo $map_country;?>",
                        singleSlot: "<?php echo $map_center_address;?>"
                    });

                    var smartmap = ym.map("<?php echo esc_attr($unique_id);?>", {
                        // Define geographical longitude and latitude.
                        center: ym.latLng(49.021192, 8.439603),
                        // Set zoom level.
                        zoom: <?php echo esc_attr($map_zoom); ?>,
                        style: "<?php echo $map_style; ?>"
                    });

                    window.smartmap = smartmap;

                    ym.services.geoCoder.on('success', function(req, res) {
                        // Delete old data from the card.
                        // layerGroup.clearLayers();
                        var geoJson = ym.geoJson(res.body);

                        // Optimize map section for result set.
                        
                        // smartmap.fitBounds(geoJson.getBounds());
                    });
                });
            });
        </script>
<?php

        $data = ob_get_clean();
        //////////////////////////////////////////////////////////////////////
        return $data;
    }
}

//new de_mach_smartmap_code;

?>
