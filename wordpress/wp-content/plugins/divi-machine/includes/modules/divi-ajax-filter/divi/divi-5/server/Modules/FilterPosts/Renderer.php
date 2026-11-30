<?php 

namespace DEAF\Modules\FilterPosts;

if ( ! defined( 'ABSPATH' ) ) {
    die( 'Direct access forbidden.' );
}


use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\Packages\Module\Module;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use DEAF\Modules\ArchiveLoop\ScriptData;

class Renderer {

    /**
     * Register/translate a Filter Posts (parent) user-visible string for WPML String Translation.
     *
     * @param string        $value    Raw string from attributes or default.
     * @param int|string|null $post_id  Post ID for stable keys, or null when not on a singular post.
     * @param string        $block_id  Divi block instance id (unique per module).
     * @param string        ...$path   Key segments, e.g. 'filter', 'buttonText'.
     * @return string
     */
    private static function wpml_string_filter_posts( $value, $post_id, $block_id, ...$path ) {
        if ( ! is_string( $value ) || '' === trim( $value ) ) {
            return $value;
        }
        $post_for_name = ( null !== $post_id && '' !== $post_id && is_numeric( $post_id ) && (int) $post_id > 0 )
            ? (int) $post_id
            : null;
        $name          = \DE_DAF_WPML_String_Keys::name( 'FilterPosts', $post_for_name, $block_id, ...$path );
        return de_daf_wpml_register_and_translate( 'Divi Machine - Filter Posts', $name, $value );
    }

    public static function render_callback($attrs, $content, $block, $elements) {

        /*******************************************
        *
        * Start of rendering the module html output
        *
        *******************************************/

        ob_start();

        \DEAF\Modules\ArchiveLoop\Renderer::mark_frontend_assets_required();

        global $post;

        $block_id = isset( $block->parsed_block['id'] ) ? (string) $block->parsed_block['id'] : '';
        $post_id_for_wpml = ( is_object( $post ) && ! empty( $post->ID ) ) ? (int) $post->ID : null;

        
        $general_settings = $elements->module_attrs['general']['advanced'] ?? [];
        $filter_post_type_slug = $general_settings['postType']['desktop']['value'] ?? '';
        $target_loop_selector    = isset( $general_settings['targetLoopSelector']['desktop']['value'] )
            ? trim( (string) $general_settings['targetLoopSelector']['desktop']['value'] )
            : '';

        $filterSettings = $elements->module_attrs["filter"]["advanced"];
        $general_settings = $elements->module_attrs["general"]["advanced"] ?? array();
        $target_loop_selector_raw = $filterSettings["targetLoopSelector"]["desktop"]["value"] ?? '';
        $filter_post_type_raw = $general_settings["postType"]["desktop"]["value"] ?? '';
        $target_loop_data_attrs = '';
        if ( is_string( $target_loop_selector_raw ) && '' !== trim( $target_loop_selector_raw ) ) {
            $target_loop_data_attrs .= ' data-target-loop-selector="' . esc_attr( trim( $target_loop_selector_raw ) ) . '"';
        }
        if ( is_string( $filter_post_type_raw ) && '' !== trim( $filter_post_type_raw ) ) {
            $target_loop_data_attrs .= ' data-filter-post-type="' . esc_attr( trim( $filter_post_type_raw ) ) . '"';
        }
        $filter_update_type = $filterSettings["updateType"]["desktop"]["value"] ?? 'update_button';
        $sync_filter_item = $filterSettings["synchronize"]["desktop"]["value"] ?? 'on';
        $update_count_by_self = $filterSettings["updateCount"]["desktop"]["value"] ?? 'on';
        $filter_initial_only = $filterSettings["initiallyLoadedPosts"]["desktop"]["value"] ?? 'off';
        
        $search_button_text = !empty($filterSettings["buttonText"]["desktop"]["value"])
    ?$filterSettings["buttonText"]["desktop"]["value"] : 'Search';
        $reset_text = !empty($filterSettings["resetText"]["desktop"]["value"]) ? $filterSettings["resetText"]["desktop"]["value"] : 'Reset';
        $search_button_text = self::wpml_string_filter_posts( $search_button_text, $post_id_for_wpml, $block_id, 'filter', 'buttonText' );
        $reset_text            = self::wpml_string_filter_posts( $reset_text, $post_id_for_wpml, $block_id, 'filter', 'resetText' );

        $scrollto = $filterSettings["scroll"]["desktop"]["value"] ?? 'off';
        $scrollto_where = $filterSettings["scrollDevice"]["desktop"]["value"] ?? 'all';
        $scrollto_section = $filterSettings["scrollSection"]["desktop"]["value"] ?? 'main-archive-loop';
        $scrollto_fine_tune = $filterSettings["scrollFineTune"]["desktop"]["value"] ?? '0px';
        
        $mobileSettings = $elements->module_attrs["mobile"]["advanced"];
        $mobile_toggle = $mobileSettings["toggle"]["desktop"]["value"] ?? 'off';
        $mobile_toggle_style = $mobileSettings["toggleStyle"]["desktop"]["value"] ?? 'button';
        $toggle_close = $mobileSettings['toggleCloseText'] ?? [];
        $toggle_open  = $mobileSettings['toggleText'] ?? [];
        $filter_toggle_hide_name = $toggle_close['desktop']['value'] ?? $toggle_close['phone']['value'] ?? 'Hide Filters';
        $filter_toggle_name      = $toggle_open['desktop']['value'] ?? $toggle_open['phone']['value'] ?? 'Show Filters';
        $filter_toggle_hide_name = self::wpml_string_filter_posts( $filter_toggle_hide_name, $post_id_for_wpml, $block_id, 'mobile', 'toggleCloseText' );
        $filter_toggle_name      = self::wpml_string_filter_posts( $filter_toggle_name, $post_id_for_wpml, $block_id, 'mobile', 'toggleText' );

        // Get parent block for Loop Builder context
        $parent = BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] );
        
        // Get layout settings - try $elements->module_attrs first, then fallback to $attrs (for Loop Builder context)
        $layoutSettings = [];
        if (isset($elements->module_attrs["layout"]["advanced"])) {
            $layoutSettings = $elements->module_attrs["layout"]["advanced"];
        } elseif (isset($attrs["layout"]["advanced"])) {
            $layoutSettings = $attrs["layout"]["advanced"];
        }
        
        // Get filterParamContainer with proper fallback for Loop Builder context
        // Check in order: current module layout settings, current module attrs, parent module attrs
        $filter_param_container = '';
        if (isset($layoutSettings["filterParamContainer"]["desktop"]["value"])) {
            $filter_param_container = $layoutSettings["filterParamContainer"]["desktop"]["value"];
        } elseif (isset($attrs["layout"]["advanced"]["filterParamContainer"]["desktop"]["value"])) {
            $filter_param_container = $attrs["layout"]["advanced"]["filterParamContainer"]["desktop"]["value"];
        } elseif ($parent && isset($parent->attrs["layout"]["advanced"]["filterParamContainer"]["desktop"]["value"])) {
            // Fallback to parent (Archive Loop) layout settings when inside Loop Builder
            $filter_param_container = $parent->attrs["layout"]["advanced"]["filterParamContainer"]["desktop"]["value"];
        }
        
        $appearance = $layoutSettings["appearance"]["desktop"]["value"] ?? 'normal';
        $toggle_start_state = $layoutSettings["toggleStartState"]["desktop"]["value"] ?? '';
        if ( '' === $toggle_start_state ) {
            $has_legacy_toggle = isset( $layoutSettings["toggleStartClosed"]["desktop"]["value"] );
            if ( $has_legacy_toggle ) {
                $toggle_start_closed_raw = $layoutSettings["toggleStartClosed"]["desktop"]["value"];
                $toggle_start_state = ( 'on' === $toggle_start_closed_raw || true === $toggle_start_closed_raw || 1 === $toggle_start_closed_raw || '1' === $toggle_start_closed_raw )
                    ? 'all_closed'
                    : 'first_open';
            } else {
                $toggle_start_state = 'first_open';
            }
        }
        if ( ! in_array( $toggle_start_state, array( 'first_open', 'all_closed', 'all_open' ), true ) ) {
            $toggle_start_state = 'first_open';
        }
        $stock_visibility_mode = $layoutSettings["stockVisibilityMode"]["desktop"]["value"] ?? 'inherit';
        if ( ! in_array( $stock_visibility_mode, array( 'inherit', 'hide', 'show' ), true ) ) {
            $stock_visibility_mode = 'inherit';
        }
        $slide_toggler = $layoutSettings["toggleSlideElementID"]["desktop"]["value"] ?? '';
        $slide_toggler_hide_text = $layoutSettings["toggleSlideCloseText"]["desktop"]["value"] ?? '';
        $align_reset = $layoutSettings["alignReset"]["desktop"]["value"] ?? 'none';
        $grid_columns = $layoutSettings["columns"]["desktop"]["value"] ?? 'auto';
        $grid_tablet_columns = $layoutSettings["columns"]["tablet"]["value"] ?? 'auto';
        $grid_mobile_columns = $layoutSettings["columns"]["phone"]["value"] ?? 'auto';
        
        // Get hide reset settings for inline class output (backup for JS detection)
        $hide_reset = $layoutSettings["hideReset"]["desktop"]["value"] ?? 'off';
        $show_reset_on_update = $layoutSettings["showResetOnUpdate"]["desktop"]["value"] ?? 'off';
        
        // Build reset-related classes for the inner div
        $reset_classes = array();
        if ($hide_reset === "on" || $hide_reset === true) {
            $reset_classes[] = 'hide_reset_btn';
        }
        if ($show_reset_on_update === "off" || $show_reset_on_update === false) {
            $reset_classes[] = 'show_reset_always';
        } else {
            $reset_classes[] = 'show_reset_after_filter';
        }
        $reset_class_string = implode(' ', $reset_classes);

        $mobile_toggle_button_icon_dis = '';
        $filter_toggle_icon_rendered = '';

        $uniq_id = mt_rand(100000,999999);

        if (is_object($post)) {
            $post_type = get_post_type($post->ID);
            $post_link = get_post_type_archive_link($post_type);
        }
        else {
            $post_link = "";
        }

        if ($mobile_toggle == 'on') {

            if ($mobile_toggle_style == "button") {
                echo '<a id="divi_filter_mobile_trigger" class="mobile_toggle_trigger et_pb_button" '. esc_attr($mobile_toggle_button_icon_dis).' data-toggle_text="'. esc_attr($filter_toggle_hide_name) . '">' . esc_html( $filter_toggle_name ) . '</a>';
                $toggle_html = '';
            } else {
                if ( isset( $filter_toggle_icon_rendered ) ) {
                $toggle_html = '<div id="divi_filter_mobile_trigger" class="mobile_toggle_trigger sticky-toggle" ' . $filter_toggle_icon_rendered . '></div>';
            }
        }
        }
        else {
            $toggle_html = '';
        }

        $slide_toggler_data = '';

        if ( $appearance == 'slide' && $slide_toggler != '' ) {
            $slide_toggler_data = 'data-slide_toggler="' . esc_attr($slide_toggler) . '"';
            if ( $slide_toggler_hide_text != '' ) {
                $slide_toggler_hide_text = self::wpml_string_filter_posts( $slide_toggler_hide_text, $post_id_for_wpml, $block_id, 'layout', 'toggleSlideCloseText' );
                $slide_toggler_data = $slide_toggler_data. ' data-slide_hide_text="' . esc_attr($slide_toggler_hide_text) . '"';
            }
        }

        $align_search_class = '';
        if ($filter_update_type == "update_button") {
            if ($align_reset == 'left') {
                $align_search_class = "align_reset_right";
            }
            else if ($align_reset == 'right') {
                $align_search_class = "align_reset_left";
            }
        }
        
        $align_reset_class = '';
        if ($align_reset != 'none') {
            $align_reset_class = "align_reset_" . $align_reset;
        }

        $grid_class = array();
        if ($grid_columns != 'auto') {
            $grid_class[] = "grid_column_" . $grid_columns;
        }
        if ($grid_tablet_columns != 'auto') {
            $grid_class[] = "grid_tablet_column_" . $grid_tablet_columns;
        }
        if ($grid_mobile_columns != 'auto') {
            $grid_class[] = "grid_mobile_column_" . $grid_mobile_columns;
        }

        ?>
        <div id="divi_filter" class="et_pb_contact divi_filter_module updatetype-<?php echo esc_attr($filter_update_type) ?> divi_filter_<?php echo esc_attr($uniq_id);?> <?php echo ($sync_filter_item =='on')?'sync_filter_item':'';?> <?php echo esc_attr($reset_class_string);?>" data-settings='{"scrollto" : "<?php echo esc_attr($scrollto) ?>","scrollto_where" : "<?php echo esc_attr($scrollto_where) ?>","scrollto_section" : "<?php echo esc_attr($scrollto_section) ?>","scrollto_fine_tune" : "<?php echo esc_attr($scrollto_fine_tune) ?>"}' <?php echo wp_kses_post($slide_toggler_data);?> data-toggle-start-state="<?php echo esc_attr( $toggle_start_state ); ?>" data-stock-visibility-mode="<?php echo esc_attr($stock_visibility_mode); ?>" data-countself="<?php echo esc_attr($update_count_by_self);?>" data-filter-initial-only="<?php echo esc_attr($filter_initial_only);?>" data-filter-param-container="<?php echo esc_attr($filter_param_container);?>"<?php
        if ( '' !== $target_loop_selector ) {
            echo ' data-target-loop-selector="' . esc_attr( $target_loop_selector ) . '"';
        }
        if ( '' !== $filter_post_type_slug ) {
            echo ' data-filter-post-type="' . esc_attr( $filter_post_type_slug ) . '"';
        }
        ?>>
            <form>
                <div class="ajax-filter-results"></div>
                <div class="divi-filter-container <?php echo esc_attr(implode(' ', $grid_class)); ?> ">
                    <?php echo et_core_esc_previously($content); ?>
                </div>
            </form>

            <div class="button_container <?php echo esc_attr($align_reset_class);?>">
                <?php if ($filter_update_type == "update_button") { ?>
                    <button id="divi_filter_button" class="et_pb_button button <?php echo esc_attr($align_search_class); ?>" type="button" style="pointer-events: auto; cursor: pointer;"><?php echo esc_html( $search_button_text ); ?></button>
                <?php } ?>
                    <a class="reset-filters et_pb_button" href="" style="pointer-events: auto; cursor: pointer;"><?php echo esc_html( $reset_text ); ?></a>
            </div>

            <div class="filter-param-tags"></div>

        </div>
        <?php 
        
        if ($filter_update_type == "update_button") {
            require DE_DF_PATH . 'includes/shared/components/FilterPosts/update-button-js.php';
        } else if ($filter_update_type == "update_field") {
            require DE_DF_PATH . 'includes/shared/components/FilterPosts/update-field-js.php';
        }

        $data = ob_get_clean();


        /*******************************************
        *
        * End of rendering the module html output
        *
        *******************************************/


		$children_ids = $block->parsed_block['innerBlocks'] ? array_map(
			function( $inner_block ) {
				return $inner_block['id'];
			},
			$block->parsed_block['innerBlocks']
		) : [];

		// Parent was already retrieved above for filterParamContainer check
        
        
        $module_inner = HTMLUtility::render(
            [
                'tag'               => 'div',
                'attributes'        => [
                    'class' => 'et_pb_module_inner',
                ],
                'childrenSanitizer' => 'et_core_esc_previously',
                'children'          => $data,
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
                'moduleclass'     => 'et_pb_de_mach_filter_posts',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => [ Renderer::class, 'module_classnames' ],
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => [ Styles::class, 'module_styles' ],
                'scriptDataComponent' => [ ScriptData::class, 'module_script_data' ],
				'parentId'                 => $parent->id ?? '',
				'parentName'               => $parent->blockName ?? '',
				'parentAttrs'              => $parent->attrs ?? [],
				'childrenIds'              => $children_ids,
				'children'                 => $module_container_children,
            ]
        );

    }

    public static function module_classnames($args) {
        
        $classnames_instance = $args['classnamesInstance'];
        $attrs = $args['attrs'];

        $button_sidebyside = $attrs['filter']['advanced']['inlineButtons']['desktop']['value'] ?? 'off';
        $scrollto_section = $attrs['filter']['advanced']['scrollSection']['desktop']['value'] ?? 'main-archive-loop';

        $mobile_toggle = $attrs['mobile']['advanced']['toggle']['desktop']['value'] ?? 'off';
        $mobile_toggle_style = $attrs['mobile']['advanced']['toggleStyle']['desktop']['value'] ?? 'button';
        $mobile_toggle_include_tablet = $attrs['mobile']['advanced']['toggleIncludeTablet']['desktop']['value'] ?? 'off';
        $mobile_toggle_ind_filter = $attrs['mobile']['advanced']['toggleIndividualItems']['desktop']['value'] ?? 'off';
        $auto_close_toggle = $attrs['mobile']['advanced']['toggleAutoClose']['desktop']['value'] ?? 'off';

        $filter_location = $attrs['layout']['advanced']['location']['desktop']['value'] ?? 'side';
        $appearance = $attrs['layout']['advanced']['appearance']['desktop']['value'] ?? 'normal';
        $hide_reset = $attrs['layout']['advanced']['hideReset']['desktop']['value'] ?? 'off';
        $show_reset_on_update = $attrs['layout']['advanced']['showResetOnUpdate']['desktop']['value'] ?? 'off';
        $default_text_align = $attrs['module']['advanced']['text']['text'] ?? '';

        $classnames_instance->add('divi-location-' . $filter_location);

        if ($appearance == "toggle") {
            $classnames_instance->add( 'divi-filer-toggle' );
        }

        if ( $appearance == "slide" ) {
            $classnames_instance->add( 'divi-filter-slide' ); 
        }
        if(!empty($default_text_align)){
            $classAlign = 'de_ajax_filter_text_align_'.$default_text_align['desktop']['value']['orientation'];
            $classnames_instance->add( $classAlign );
        }
        // Fix: Check for both string "off" and boolean false (Divi 5 toggles may return boolean)
        if ($show_reset_on_update === "off" || $show_reset_on_update === false) {
            $classnames_instance->add('show_reset_always'); 
        }else{
            $classnames_instance->add('show_reset_after_filter');
        }

        // Fix: Check for both string "on" and boolean true (Divi 5 toggles may return boolean)
        if ($mobile_toggle_ind_filter === "on" || $mobile_toggle_ind_filter === true) {
            $classnames_instance->add('divi-filer-toggle-mob'); 
        }

        // Fix: Check for both string "on" and boolean true (Divi 5 toggles may return boolean)
        if ($hide_reset === "on" || $hide_reset === true) {
            $classnames_instance->add('hide_reset_btn'); 
        }

        if ($button_sidebyside == "on") {
            $classnames_instance->add('side_by_side_btns'); 
        }
        if ($auto_close_toggle == "on" && $mobile_toggle == "on") {
            $classnames_instance->add('auto_close_filter_mobile'); 
        }
        
        if ($scrollto_section === 'main-filters') {
            $classnames_instance->add('main-filters');
        }

        if ($mobile_toggle == 'on' || $mobile_toggle === true) {

            if ($mobile_toggle_style == "button") {
                $classnames_instance->add( "toggle_mobile" );
            }

        }

        if ( $mobile_toggle_include_tablet === 'on' || $mobile_toggle_include_tablet === true ) {
            $whole_tablet = ( $mobile_toggle == 'on' || $mobile_toggle === true ) && $mobile_toggle_style === 'button';
            $individual_tablet = ( $mobile_toggle_ind_filter === 'on' || $mobile_toggle_ind_filter === true );
            if ( $whole_tablet || $individual_tablet ) {
                $classnames_instance->add( 'toggle_mobile_tablet' );
            }
        }

    }
}
