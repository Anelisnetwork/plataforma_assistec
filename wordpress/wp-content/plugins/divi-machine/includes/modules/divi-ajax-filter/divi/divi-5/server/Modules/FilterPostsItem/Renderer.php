<?php 

namespace DEAF\Modules\FilterPostsItem;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}


use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Module;
use DEAF\Modules\FilterPostsItem\ScriptData;
use DEAF\Modules\FilterPostsItem\Styles;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;

class Renderer {

    /**
     * Register/translate a Filter Posts Item user-visible string for WPML String Translation.
     *
     * @param string          $value     Raw string from attributes or default.
     * @param int|string|null $post_id   Post ID for stable keys, or null when unknown.
     * @param string          $field_seg Sanitized conditional field id segment.
     * @param string          ...$path   Key segments (e.g. 'search', 'placeholder').
     * @return string
     */
    private static function wpml_string_fpi( $value, $post_id, $field_seg, ...$path ) {
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            return $value;
        }
        $post_for_name = ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) && (int) $post_id > 0 )
            ? (int) $post_id
            : null;
        $name = \DE_DAF_WPML_String_Keys::name( 'FilterPostsItem', $post_for_name, $field_seg, ...$path );
        return de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts Item', $name, $value );
    }

    public static function init() {

        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_scripts' ] );
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_styles' ] );

    }

    public static function enqueue_scripts() {
    }

    public static function enqueue_styles() {
    }

    public static function listTaxonomies($args, &$new_categories = array()) {

        $tax_order = '';

        if ( isset( $args['tax_order'] ) && $args['tax_order'] == 'numeric' ) {
            $tax_order = $args['tax_order'];
            unset( $args['tax_order'] );
        }
        
        $categories = get_terms( $args );

        if ( $tax_order == 'numeric' ) {
            usort( $categories, function( $a, $b ) {
                return strnatcmp( $a->name, $b->name );
            });
        }

        if ( ! is_wp_error( $categories ) ) {
            foreach ( $categories as $category ) {
                $new_categories[] = $category;
                $args['parent'] = $category->term_id;

                if ( $tax_order == 'numeric' ) {
                    $args['tax_order'] = 'numeric';
                }

                self::listTaxonomies($args, $new_categories);
            }
        }

    }

    public static function getChildrenData($module_attrs){

        /* Get all the variables we need */

        /* GENERAL SETTINGS */
        $generalSettings = $module_attrs["general"]["advanced"];
        $radio_show_empty = $generalSettings["showEmptyOptions"]["desktop"]["value"] ?? 'off';
        $hide_empty_on_load_only = $generalSettings["hideEmptyOptionsOnLoad"]["desktop"]["value"] ?? 'off';
        $exclude_option = $generalSettings["exclude"]["desktop"]["value"] ?? '';
        $include_option = $generalSettings["include"]["desktop"]["value"] ?? '';
        $show_label = $generalSettings["showLabel"]["desktop"]["value"] ?? 'on';
        $acf_filter_width = $generalSettings["width"]["desktop"]["value"] ?? 'et_flex_column_24_24';
        $filter_post_type = $generalSettings["filter"]["desktop"]["value"] ?? 'category';
        $only_show_avail = $generalSettings["displayCurrentTermsOnly"]["desktop"]["value"] ?? 'off';
        $acf_filter_type = $generalSettings["filterType"]["desktop"]["value"] ?? 'select';
        $value_type = $generalSettings["valueType"]["desktop"]["value"] ?? 'string';
        // Convert old Divi 4 column values to new Divi 5 flex column values
        $old_to_new_width_map = array(
            'et_pb_column_4_4' => 'et_flex_column_24_24',
            'et_pb_column_3_4' => 'et_flex_column_4_5',
            'et_pb_column_2_3' => 'et_flex_column_3_5',
            'et_pb_column_1_2' => 'et_flex_column_12_24',
            'et_pb_column_1_3' => 'et_flex_column_2_5',
            'et_pb_column_1_4' => 'et_flex_column_1_5'
        );
        
        if (isset($old_to_new_width_map[$acf_filter_width])) {
            $acf_filter_width = $old_to_new_width_map[$acf_filter_width];
        }
        if ( ! isset( $module_attrs["parentPost"] ) ) {
            // Safely get postType value, handling both nested array and direct string formats
            $post_type_choose = 'post'; // default
            if (isset($generalSettings["postType"])) {
                $postType = $generalSettings["postType"];
                if (is_string($postType)) {
                    $post_type_choose = $postType;
                } elseif (isset($postType["desktop"]["value"])) {
                    $post_type_choose = $postType["desktop"]["value"];
                } elseif (isset($postType["desktop"]) && is_string($postType["desktop"])) {
                    $post_type_choose = $postType["desktop"];
                }
            }
        } else {
            $post_type_choose = $module_attrs["parentPost"] ?? 'post';    
        }
        if ( ! is_page() ) {
            if ( is_singular()) {

                $post_type_choose = get_post_type( get_queried_object_id() );

            } elseif ( is_post_type_archive() ) {

                $qo = get_queried_object();
                if ( isset( $qo->name ) ) {
                    $post_type_choose = $qo->name;
                }

            } elseif ( is_tax() || is_category() || is_tag() ) {

                $term = get_queried_object();
                if ( $term && ! empty( $term->taxonomy ) ) {
                    $taxonomy  = $term->taxonomy;
                    $tax_obj   = get_taxonomy( $taxonomy );

                    if ( $tax_obj && ! empty( $tax_obj->object_type ) ) {
                        // Pick the first valid, public object type for this taxonomy
                        foreach ( (array) $tax_obj->object_type as $pt ) {
                            $pt_obj = get_post_type_object( $pt );
                            if ( $pt_obj && ! empty( $pt_obj->public ) ) {
                                $post_type_choose = $pt_obj->name;
                                break;
                            }
                        }
                    }
                }
            } 
        }
        // Initialize $restapi to false by default
        $restapi = false;
        if ( isset( $module_attrs["restapi"] ) ) {
            $restapi = true;
        }

        $custom_label = $generalSettings["customLabel"]["desktop"]["value"] ?? '';


        if ( $show_label != "on" ) {
            $custom_label = "";
        }
       
        $hide_module_for_empty = $generalSettings["hideFilterWhenEmpty"]["desktop"]["value"] ?? 'on';

        /* CONDITIONL SETTINGS */
        $conditionalSettings = $module_attrs["conditional"]["advanced"];
        $field_id = $conditionalSettings["id"]["desktop"]["value"] ?? '';
        $conditional_logic = $conditionalSettings["enable"]["desktop"]["value"] ?? 'off';
        $conditional_logic_rules = $conditionalSettings["rules"]["desktop"]["value"] ?? '';
        $conditional_logic_relation = $conditionalSettings["relation"]["desktop"]["value"] ?? 'off';

        /* FILTER COUNT SETTINGS */
        $filterCountSettings = $module_attrs["filterCount"]["advanced"];
        $radio_show_count = $filterCountSettings["enable"]["desktop"]["value"] ?? 'off';

        /* SEARCH SETTINGS */
        $searchSettings = $module_attrs["search"]["advanced"];
        $search_placeholder = $searchSettings['placeholder']['desktop']['value'] ?? '';
        $typing_delay = $searchSettings['typingDelay']['desktop']['value'] ?? 0;
        $is_number_input = $searchSettings['makeNumber']['desktop']['value'] ?? 'off';

        /* SELECT SETTINGS */
        $selectSettings = $module_attrs["select"]["advanced"];
        $select_placeholder = $selectSettings["firstOptionText"]["desktop"]["value"] ?? '&#45;&#45; Select Option &#45;&#45;';
        $select2 = $selectSettings["enableSelect2"]["desktop"]["value"] ?? 'off';
        /* SWATCH SETTINGS */
        $swatchSettings = $module_attrs["swatch"]["advanced"];

        /* RANGE SETTINGS */
        $rangeSettings = $module_attrs["range"]["advanced"];
        $range_hide_min_max = $rangeSettings["hideMinMaxLabels"]["desktop"]["value"] ?? 'off';
        $range_hide_from_to = $rangeSettings["hideFromToLabels"]["desktop"]["value"] ?? 'off';
        $range_prettify_enabled = $rangeSettings["prettify"]["desktop"]["value"] ?? 'off';
        $range_type = $rangeSettings["type"]["desktop"]["value"] ?? 'range';
        $range_number_custom = $rangeSettings["values"]["desktop"]["value"] ?? 'off';
        $range_prettify_separator = $rangeSettings["prettifySeparator"]["desktop"]["value"] ?? ' ';
        $range_prefix = $rangeSettings["prefix"]["desktop"]["value"] ?? '';
        $range_postfix = $rangeSettings["suffix"]["desktop"]["value"] ?? '';

        /* RADIO SETTINGS */
        $radioSettings = $module_attrs["radio"]["advanced"];
        $radio_select = $radioSettings["style"]["desktop"]["value"] ?? 'radio';
        $radio_all_hide = $radioSettings["hideAll"]["desktop"]["value"] ?? 'off';
        $radio_style = $radioSettings["appearance"]["desktop"]["value"] ?? 'normal';
        $radio_all_text = !empty($radioSettings["allLabel"]["desktop"]["value"]) ? $radioSettings["allLabel"]["desktop"]["value"] :'All';
        $filter_condition = $radioSettings["multipleRelation"]["desktop"]["value"] ?? 'or';
        $filter_limit = $radioSettings["limitHeight"]["desktop"]["value"] ?? 'off';
        $filter_limit_height = $radioSettings["maxHeight"]["desktop"]["value"] ?? '200';
        $filter_limit_show_more_text = $radioSettings["moreText"]["desktop"]["value"] ?? 'Show More';
        $filter_limit_show_less_text = $radioSettings["lessText"]["desktop"]["value"] ?? 'Show Less';



        /* CUSTOM META SETTINGS */
        $customMetaSettings = $module_attrs["customMetaFilter"]["advanced"];

        /* ACF SETTINGS */
        $acfSettings = $module_attrs["acfFilter"]["advanced"];
        $categorizing_post_object = $acfSettings["categorize"]["desktop"]["value"] ?? 'off';
        $acf_database_query_enable = $acfSettings["acfDatabaseQueryEnable"]["desktop"]["value"] ?? 'off';
        $acf_database_table_map = $acfSettings["acfDatabaseTableMap"]["desktop"]["value"] ?? 'none';
        $acf_table_column_map = $acfSettings["acfTableColumnMap"]["desktop"]["value"] ?? 'none';
        $categorizing_taxonomy = $acfSettings["categorizeTaxonomy"]["desktop"]["value"] ?? 'none';
        $all_for_taxonomy_categorizing = $acfSettings["categorizeShowAll"]["desktop"]["value"] ?? 'off';

        /* ACF MAP SETTINGS */
        $acfMapSettings = $module_attrs["acfMapFilter"]["advanced"];
        $acfMapName = $acfMapSettings['name']['desktop']['value'];
        $acfMapRadiusUnit = $acfMapSettings['radiusUnit']['desktop']['value'];
        $acfMapInline = $acfMapSettings['inline']['desktop']['value'];
        $acfMapDropdown = $acfMapSettings['dropdown']['desktop']['value'];
        $acfMapDropdownValues = $acfMapSettings['dropdownValues']['desktop']['value'];
        $acfMapRadiusValue = $acfMapSettings['radiusValue']['desktop']['value'];
        $acfMapRadiusPlaceholder = $acfMapSettings['radiusPlaceholder']['desktop']['value'];

        /* TAXONOMY SETTINGS */
        $taxonomySettings = $module_attrs["taxonomyFilter"]["advanced"];
        $sub_cat_indent_prefix = $taxonomySettings["subCatIdentification"]["desktop"]["value"] ?? 'prefix';
        $cat_sub_prefix = $taxonomySettings["subCatPrefix"]["desktop"]["value"] ?? '--';
        $cat_show_only_children = $taxonomySettings["disableHierarchical"]["desktop"]["value"] ?? 'off';
        $taxonomy_order = $taxonomySettings["termOrder"]["desktop"]["value"] ?? 'name';


        /* End of getting variables */

        if ($radio_show_empty == 'off' || $hide_empty_on_load_only == 'on') {
            $radio_show_count = 'on';
        }

        if ($radio_show_empty == "off") {
            $cat_tag_hide_empty_dis = true;
        } else {
            $cat_tag_hide_empty_dis = false;
        }
        if ($sub_cat_indent_prefix !== 'prefix') {
            $cat_sub_prefix = '';
        }

        global $divi_filter_removed_param;

        if ( !empty($divi_filter_removed_param) ) {
            foreach ($divi_filter_removed_param as $key => $value ) {
                $_GET[$key] = $value;
            }
        }

        $divi_filter_removed_param = array();

        $exclude_option = str_replace( ' ', '', $exclude_option );

        $exclude_option_array = ($exclude_option != '')?explode(',', $exclude_option):array();

        $include_option = str_replace( ' ', '', $include_option );

        $include_option_array = ($include_option != '')?explode(',', $include_option):array();

        $num = wp_rand(100000, 999999);
        $css_class = "filter_posts_item_". esc_attr( $num );
        if ($range_hide_min_max == "off") {$range_hide_min_max = "false";} else {$range_hide_min_max = "true";};
        if ($range_hide_from_to == "off") {$range_hide_from_to = "false";} else {$range_hide_from_to = "true";};
        if ($range_prettify_enabled == "off") {$range_prettify_enabled = "false";} else {$range_prettify_enabled = "true";};

        if ($show_label === "off" || $show_label === false) {
            $label_css = "divi-hide";
        } else {
            $label_css = "";
        }

        if ($acf_filter_width == "et_flex_column_24_24") {
            $acf_filter_width_num = "100";
        } else if ($acf_filter_width == "et_flex_column_4_5") {
            $acf_filter_width_num = "75";
        } else if ($acf_filter_width == "et_flex_column_3_5") {
            $acf_filter_width_num = "60";
        } else if ($acf_filter_width == "et_flex_column_12_24") {
            $acf_filter_width_num = "50";
        } else if ($acf_filter_width == "et_flex_column_2_5") {
            $acf_filter_width_num = "40";
        } else if ($acf_filter_width == "et_flex_column_1_5") {
            $acf_filter_width_num = "25";
        } else {
        }

        /* Conditional Settings */
        $conditional_logic_attr = '';
        $conditional_display = '';
        if ( 'on' === $conditional_logic && ! empty( $conditional_logic_rules ) ) {
           $result = [];

            foreach ($conditional_logic_rules as $item) {
                $settings = $item['conditionSettings'];
                $displayRule = $settings['displayRule'];

                // Find the first array key with array value inside conditionSettings
                foreach ($settings as $key => $value) {
                    if (is_array($value) && isset($value[0]['label'])) {
                        foreach ($value as $entry) {
                            $result[] = [$entry['groupSlug'], $displayRule, $entry['label']];
                        }
                    }
                }
            }

            if ( ! empty( $result ) ) {
                $json     = wp_json_encode( $result );
                $relation = $conditional_logic_relation === 'off' ? 'any' : 'all';

                $conditional_logic_attr = sprintf(
                    ' data-conditional-logic="%1$s" data-conditional-relation="%2$s"',
                    esc_attr($json),
                    $relation
                );

                $conditional_display = '';
            }
        }

        /* End of Conditional Settings */

        $daf_fpi_field_seg = 'item';
        $daf_fpi_id_raw    = isset( $conditionalSettings['id']['desktop']['value'] ) ? (string) $conditionalSettings['id']['desktop']['value'] : '';
        if ( '' !== trim( $daf_fpi_id_raw ) ) {
            $daf_fpi_field_seg = sanitize_key( strtolower( $daf_fpi_id_raw ) );
        }

        global $post;
        $daf_fpi_post_for_wpml = null;
        if ( is_object( $post ) && ! empty( $post->ID ) ) {
            $daf_fpi_post_for_wpml = (int) $post->ID;
        } elseif ( (int) get_queried_object_id() > 0 ) {
            $daf_fpi_post_for_wpml = (int) get_queried_object_id();
        }

        if ( $show_label === 'on' && $custom_label !== '' ) {
            $custom_label = self::wpml_string_fpi( $custom_label, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'general', 'customLabel' );
        }
        $search_placeholder        = self::wpml_string_fpi( $search_placeholder, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'search', 'placeholder' );
        $select_placeholder        = self::wpml_string_fpi( $select_placeholder, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'select', 'firstOptionText' );
        $radio_all_text                 = self::wpml_string_fpi( $radio_all_text, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'radio', 'allLabel' );
        $filter_limit_show_more_text    = self::wpml_string_fpi( $filter_limit_show_more_text, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'radio', 'moreText' );
        $filter_limit_show_less_text    = self::wpml_string_fpi( $filter_limit_show_less_text, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'radio', 'lessText' );
        $range_prettify_separator       = self::wpml_string_fpi( $range_prettify_separator, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'range', 'prettifySeparator' );
        $range_prefix                   = self::wpml_string_fpi( $range_prefix, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'range', 'prefix' );
        $range_postfix                  = self::wpml_string_fpi( $range_postfix, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'range', 'suffix' );
        $cat_sub_prefix                 = self::wpml_string_fpi( $cat_sub_prefix, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'taxonomyFilter', 'subCatPrefix' );
        $acfMapRadiusPlaceholder        = self::wpml_string_fpi( $acfMapRadiusPlaceholder, $daf_fpi_post_for_wpml, $daf_fpi_field_seg, 'acfMapFilter', 'radiusPlaceholder' );

        ob_start();

        global $wp_query, $wpdb;
        $field_id = strtolower($field_id);

        $data_attribs = '';
        if ( $filter_post_type == 'tags' || $filter_post_type == 'category' || $filter_post_type == 'taxonomy' ) {
            
            $data_hide_empty_value = $cat_tag_hide_empty_dis === true ? 'true' : 'false';
            $data_attribs .= ' data-child-mode="' . esc_attr( $cat_show_only_children ) . '"';
            $data_attribs .= ' data-hide-empty="' . esc_attr( $data_hide_empty_value ) . '"';
            $data_attribs .= ' data-sub-prefix="' . esc_attr( $cat_sub_prefix ) . '"';
            $data_attribs .= ' data-show-available="' . esc_attr( $only_show_avail ) . '"';
            $data_attribs .= ' data-field-type="' . esc_attr( $acf_filter_type ) . '"';

            if ( $acf_filter_type == 'select') {
                $data_attribs .= ' data-select-placeholder="'. esc_attr($select_placeholder) .'"';
            }else{
                $data_attribs .= ' data-radio-select="'. esc_attr($radio_select) . '" data-radio-all-hide="'. esc_attr( $radio_all_hide ). '" data-radio-style="'. esc_attr($radio_style).'" data-radio-all-text="'.esc_attr($radio_all_text).'"';
            }
        }

        if ( $radio_select == 'checkbox' && $filter_condition == 'and' ) {
            $filter_condition = 'and';
        } else {
            $filter_condition = 'or';
        }

        if ( $categorizing_post_object == 'on' && $categorizing_taxonomy != 'none' && $all_for_taxonomy_categorizing == 'on' ) {
            $data_attribs .= ' data-categorizing-taxonomy="' . esc_attr($categorizing_taxonomy) . '"';
        }

        if ($filter_limit == "on") {
            $filter_limit_height = $filter_limit_height;
            $filter_limit_class = 'limit_filter_cont ';
        } else {
            $filter_limit_height = $filter_limit_class = "";
        }
        if ( ! $restapi ) {
        // Add scripts based on modules added.
        if ($acf_filter_type == 'number_range' || $filter_post_type == 'custom_meta' || $filter_post_type == 'productprice' || $filter_post_type == 'productweight') {
            if ( !wp_script_is( 'divi-filter-rangeSlider-js') ) {
                wp_enqueue_script( 'divi-filter-rangeSlider-js');
                wp_enqueue_style( 'divi-filter-rangeSlider-css');
            }
        }

        if ($acf_filter_type == 'date_range') {
            if ( !wp_script_is( 'divi-filter-moment-js') ) {
              wp_enqueue_script( 'divi-filter-moment-js' );
            }

            if ( !wp_script_is( 'divi-filter-daterange-js') ) {
              wp_enqueue_script( 'divi-filter-daterange-js' );
              wp_enqueue_style( 'divi-filter-daterange-css' );
            }
        }

        if ($select2 == "on") {
            if ( !wp_script_is( 'divi-filter-select2-js') ) {
                wp_enqueue_script('divi-filter-select2-js');
                wp_enqueue_style('divi-filter-select2-css');
            }
        }
        ?>
        <div class="search_filter_cont <?php echo esc_attr( $css_class ) ?>" id="<?php echo esc_attr( $field_id );?>" data-count="<?php echo esc_attr( $acf_filter_width_num ) ?>" <?php echo wp_kses_post($conditional_logic_attr);?> data-value-type="<?php echo esc_attr( $value_type );?>" data-type="<?php echo esc_attr( $filter_post_type );?>" data-post-type="<?php echo esc_attr( $post_type_choose );?>" <?php echo et_core_esc_previously( $data_attribs . $conditional_display );?> data-filter-condition="<?php echo esc_attr( $filter_condition );?>">
            <?php
        }
            /*

            Filter:
            - Category // Select or Radio
            - Tags // Select or Radio
            - Taxonomy // Select, Radio or Number
            - Custom Meta // Select, Radio or Number
            - Search // Text
            - Post Types // Select
            - ACF // Select, Radio, Date, Number
            - ACF Map // map
            - Product Attributes // Swatch, Select, Radio or Number
            - Stock Status // Select or Radio
            - Product Price // Number
            - Product Weight // Number
            - Product Rating // Swatch, Select or Radio

            Filter Typpes:
            - Select
            - Radio - Normal, Divi, Select, Image Swatch includes checkbox option
            - Swatch
            - Date
            - Number
            - Map
            - Text

            Other:
            - Count
            - Params
            - Limit Height
            - Child Items (indent or prefix)

            */

            if ( $filter_post_type == "category" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/category.php';
            } else if ($filter_post_type == "tags") { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/tags.php';
            } else if ( $filter_post_type == "taxonomy" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/taxonomy.php';
            } else if ( $filter_post_type == "custom_meta" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/custom-meta.php';
            } else if ( $filter_post_type == "acf" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/acf.php';
            }   else if ($filter_post_type == "search") { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/search.php';
            } else if ($filter_post_type == "posttypes") { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/post-types.php';
            }  else if ($filter_post_type == "productattr") { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/product-attributes.php';
            } else if ( $filter_post_type == "productprice" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/product-price.php';
            } else if ( $filter_post_type == "productweight" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/product-weight.php';
            } else if ( $filter_post_type == "productrating" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/product-rating.php';
            } else if ( $filter_post_type == "stock_status" ) { // DONE
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/stock-status.php';
            } else if ($filter_post_type == "sort") { // NOT A SETTING YET
            } else if ($filter_post_type == "date") { // NOT A SETTING YET
            } else if ($filter_post_type == "acf_map"){
                require DE_DF_PATH . 'includes/shared/components/FilterPostsItem/filter/acf-map.php';
            } else{
            }
            if ( ! $restapi ) {
            if ( $filter_limit == "on" && $radio_style != 'select' ) {
                echo '<span class="limit_filter_text showmore">' . esc_html( $filter_limit_show_more_text ) . '</span>';
                echo '<span class="limit_filter_text showless">' . esc_html( $filter_limit_show_less_text ) . '</span>';
            }
            if ( $acf_database_query_enable == 'on' ) {
              echo '<input type="hidden" name="acf_custom_database[][table_map]" value="'.esc_attr($acf_database_table_map).'">';
              echo '<input type="hidden" name="acf_custom_database[][column_map]" value="'.esc_attr($acf_table_column_map).'">';
            }
            
            ?>
        </div>
        <?php
        }
        return ob_get_clean();
    }

    public static function render_callback($attrs, $content, $block, $elements) {
        $parent = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );
        $parent_attrs = $parent->attrs ?? [];
        
        // Safely get parent postType value, handling both nested array and direct string formats
        $parent_post_type = '';
        if (isset($parent_attrs["general"]["advanced"]["postType"])) {
            $postType = $parent_attrs["general"]["advanced"]["postType"];
            if (is_string($postType)) {
                $parent_post_type = $postType;
            } elseif (isset($postType["desktop"]["value"])) {
                $parent_post_type = $postType["desktop"]["value"];
            } elseif (isset($postType["desktop"]) && is_string($postType["desktop"])) {
                $parent_post_type = $postType["desktop"];
            }
        }
        
        if ( ! empty( $parent_post_type ) ) {
            $elements->module_attrs["general"]["advanced"]["postType"]["desktop"]["value"] = $parent_post_type;
        }

        $is_woocommerce_active = class_exists( 'WooCommerce' );
        if ( empty( $parent_post_type ) ) {
            $current_child_post_type = $elements->module_attrs["general"]["advanced"]["postType"]["desktop"]["value"] ?? 'post';

            if ( $is_woocommerce_active && ( empty( $current_child_post_type ) || 'auto-detect' === $current_child_post_type ) ) {
                $elements->module_attrs["general"]["advanced"]["postType"]["desktop"]["value"] = 'product';
            } elseif ( ! $is_woocommerce_active && ( 'product' === $current_child_post_type || empty( $current_child_post_type ) ) ) {
                $elements->module_attrs["general"]["advanced"]["postType"]["desktop"]["value"] = 'post';
            }
        }
        
        $module_inner = HTMLUtility::render(
            [
                'tag'               => 'div',
                'attributes'        => [
                    'class' => 'et_pb_module_inner',
                ],
                'childrenSanitizer' => 'et_core_esc_previously',
                'children'          => self::getChildrenData($elements->module_attrs),
            ]
        );

        $module_elements = $elements->style_components(
            [
                'attrName' => 'module',
            ]
        );

        $module_container_children = $module_elements . $module_inner;

        return Module::render(
            [
                // FE only.
                'orderIndex'          => $block->parsed_block['orderIndex'],
                'storeInstance'       => $block->parsed_block['storeInstance'],

                // VB equivalent.
                'attrs'               => $attrs,
                'elements'            => $elements,
                'id'                  => $block->parsed_block['id'],
                'moduleClassName'     => 'et_pb_de_mach_filter_posts',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => [ Renderer::class, 'module_classnames' ],
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => [ Styles::class, 'module_styles' ],
                'scriptDataComponent' => [ ScriptData::class, 'module_script_data' ],
                'children'            => $module_container_children,
            ]
        );

    }

    public static function module_classnames($args) {

        $classnames_instance = $args['classnamesInstance'];
        $attrs = $args['attrs'];

        $radio_show_count = $attrs['filterCount']['advanced']['enable']['desktop']['value'] ?? 'off';
        $hide_empty_on_load_only = $attrs['general']['advanced']['hideEmptyOptionsOnLoad']['desktop']['value'] ?? 'off';
        $allow_duplication_count_all = $attrs['filterCount']['advanced']['enableDuplication']['desktop']['value'] ?? 'off';
        $uncheck_init_terms = $attrs['radio']['advanced']['deselectIncluded']['desktop']['value'] ?? 'off';
        $sub_cat_indent_prefix = $attrs['taxonomyFilter']['advanced']['subCatIdentification']['desktop']['value'] ?? 'prefix';
        $filter_params = $attrs['general']['advanced']['showParamaters']['desktop']['value'] ?? 'no';
        $radio_inline = $attrs['radio']['advanced']['inline']['desktop']['value'] ?? 'off';
        $radio_deselect = $attrs['radio']['advanced']['radioDeselect']['desktop']['value'] ?? 'off';
        $acf_filter_width = $attrs['general']['advanced']['width']['desktop']['value'] ?? 'et_pb_column_4_4';
        $hide_module_for_empty = $attrs['general']['advanced']['hideFilterWhenEmpty']['desktop']['value'] ?? 'on';

        $filter_limit = $attrs['radio']['advanced']['limitHeight']['desktop']['value'] ?? 'off';
        $radio_style = $attrs['radio']['advanced']['appearance']['desktop']['value'] ?? 'normal';
        $swatch_name_position = $attrs['swatch']['advanced']['namePosition']['desktop']['value'] ?? 'above';
        $swatch_alignment     = $attrs['swatch']['advanced']['alignment']['desktop']['value'] ?? 'left';

        // Convert old Divi 4 column values to new Divi 5 flex column values
        $old_to_new_width_map = array(
            'et_pb_column_4_4' => 'et_flex_column_24_24',
            'et_pb_column_3_4' => 'et_flex_column_4_5',
            'et_pb_column_2_3' => 'et_flex_column_3_5',
            'et_pb_column_1_2' => 'et_flex_column_12_24',
            'et_pb_column_1_3' => 'et_flex_column_2_5',
            'et_pb_column_1_4' => 'et_flex_column_1_5'
        );
        
        if (isset($old_to_new_width_map[$acf_filter_width])) {
            $acf_filter_width = $old_to_new_width_map[$acf_filter_width];
        }
        
        $classnames_instance->add( 'et_pb_de_mach_filter_posts');
        $classnames_instance->add( 'et_pb_de_mach_search_posts_item');
        

        if ( $radio_show_count == 'off' ) {
            $classnames_instance->add( 'hide_show_count');
        } else {
            $classnames_instance->add( 'radio_show_count');
        }

        if ( $hide_empty_on_load_only == 'on' ) {
            $classnames_instance->add( 'hide_empty_on_load' );
        }

        if ( $allow_duplication_count_all == 'on' ) {
            $classnames_instance->add( 'duplication_filter_count' );
        }

        if ( $uncheck_init_terms == 'on' ) {
            $classnames_instance->add( 'uncheck_init_terms' );
        }

        if ($sub_cat_indent_prefix === 'prefix') {
            $classnames_instance->add( 'cat_prefix');
        }
        
        if ($filter_params !== "no") {
            $classnames_instance->add( 'filter_params_' . $filter_params);
            $classnames_instance->add( 'filter_params');
        } else {
            $classnames_instance->add( 'no_filter_params');
        }

        if ($radio_inline == "on") {
            $classnames_instance->add( 'inline_checkboxes');
        }

          $classnames_instance->add(
            array(
              $acf_filter_width,
              'et_pb_column',
            )
          );

          if ( $hide_module_for_empty == 'on' ) {
            $classnames_instance->add('hide_module_for_empty');
        }

        if ($radio_deselect == 'on') {
            $classnames_instance->add('deselect_radio');
        }

        if ($filter_limit == "on" && $radio_style != 'select') {
            $classnames_instance->add('limit_filters');
        }
        if ( $swatch_name_position == 'below' ) {
            $classnames_instance->add( 'radio-swatch-pos-below' );
        }
        $classnames_instance->add( 'swatch-align-' . $swatch_alignment );
        // This will allow to modify classes for later in render html.
        // Store filter type in classnames so add_hide_class_for_filters can check it
        $filter_type = $attrs['general']['advanced']['filterType']['desktop']['value'] ?? 'select';
        if ( $filter_type === 'number_range' || $filter_type === 'date_range' ) {
            // Mark as range filter so add_hide_class_for_filters can skip adding hide_this
            $classnames_instance->add('is_range_filter');
        }
        apply_filters('modify_classes_filterpostitem',$classnames_instance);
    }
}


Renderer::init();
