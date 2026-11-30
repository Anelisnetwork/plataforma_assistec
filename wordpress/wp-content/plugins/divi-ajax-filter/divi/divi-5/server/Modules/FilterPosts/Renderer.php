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
    public static function render_callback($attrs, $content, $block, $elements) {

        /*******************************************
        *
        * Start of rendering the module html output
        *
        *******************************************/

        ob_start();

        global $post;

        
        $filterSettings = $elements->module_attrs["filter"]["advanced"];
        $filter_update_type = $filterSettings["updateType"]["desktop"]["value"] ?? 'update_button';
        $sync_filter_item = $filterSettings["synchronize"]["desktop"]["value"] ?? 'on';
        $update_count_by_self = $filterSettings["updateCount"]["desktop"]["value"] ?? 'on';
        $filter_initial_only = $filterSettings["initiallyLoadedPosts"]["desktop"]["value"] ?? 'off';
        
        $search_button_text = !empty($filterSettings["buttonText"]["desktop"]["value"])
    ?$filterSettings["buttonText"]["desktop"]["value"] : 'Search';
        $reset_text = !empty($filterSettings["resetText"]["desktop"]["value"]) ? $filterSettings["resetText"]["desktop"]["value"] : 'Reset';

        $scrollto = $filterSettings["scroll"]["desktop"]["value"] ?? 'off';
        $scrollto_where = $filterSettings["scrollDevice"]["desktop"]["value"] ?? 'all';
        $scrollto_section = $filterSettings["scrollSection"]["desktop"]["value"] ?? 'main-archive-loop';
        $scrollto_fine_tune = $filterSettings["scrollFineTune"]["desktop"]["value"] ?? '0px';
        
        $mobileSettings = $elements->module_attrs["mobile"]["advanced"];
        $mobile_toggle = $mobileSettings["toggle"]["desktop"]["value"] ?? 'off';
        $mobile_toggle_style = $mobileSettings["toggleStyle"]["desktop"]["value"] ?? 'button';
        $filter_toggle_hide_name = $mobileSettings["toggleCloseText"]["desktop"]["value"] ?? 'Hide Filters';
        $filter_toggle_name = $mobileSettings["toggleText"]["desktop"]["value"] ?? 'Show Filters';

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
        $slide_toggler = $layoutSettings["toggleSlideElementID"]["desktop"]["value"] ?? '';
        $slide_toggler_hide_text = $layoutSettings["toggleSlideCloseText"]["desktop"]["value"] ?? '';
        $align_reset = $layoutSettings["alignReset"]["desktop"]["value"] ?? 'none';
        $grid_columns = $layoutSettings["columns"]["desktop"]["value"] ?? 'auto';
        $grid_tablet_columns = $layoutSettings["columns"]["tablet"]["value"] ?? 'auto';
        $grid_mobile_columns = $layoutSettings["columns"]["phone"]["value"] ?? 'auto';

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
                echo '<a id="divi_filter_mobile_trigger" class="mobile_toggle_trigger et_pb_button" '. esc_attr($mobile_toggle_button_icon_dis).' data-toggle_text="'. esc_attr($filter_toggle_hide_name) . '">'.esc_attr($filter_toggle_name).'</a>';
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
        <div id="divi_filter" class="et_pb_contact divi_filter_module updatetype-<?php echo esc_attr($filter_update_type) ?> divi_filter_<?php echo esc_attr($uniq_id);?> <?php echo ($sync_filter_item =='on')?'sync_filter_item':'';?>" data-settings='{"scrollto" : "<?php echo esc_attr($scrollto) ?>","scrollto_where" : "<?php echo esc_attr($scrollto_where) ?>","scrollto_section" : "<?php echo esc_attr($scrollto_section) ?>","scrollto_fine_tune" : "<?php echo esc_attr($scrollto_fine_tune) ?>"}' <?php echo wp_kses_post($slide_toggler_data);?> data-countself="<?php echo esc_attr($update_count_by_self);?>" data-filter-initial-only="<?php echo esc_attr($filter_initial_only);?>" data-filter-param-container="<?php echo esc_attr($filter_param_container);?>">
            <form>
                <div class="ajax-filter-results"></div>
                <div class="divi-filter-container <?php echo esc_attr(implode(' ', $grid_class)); ?> ">
                    <?php echo et_core_esc_previously($content); ?>
                </div>
            </form>

            <div class="button_container <?php echo esc_attr($align_reset_class);?>">
                <?php if ($filter_update_type == "update_button") { ?>
                    <button id="divi_filter_button" class="et_pb_button button <?php echo esc_attr($align_search_class); ?>" type="button" style="pointer-events: auto; cursor: pointer;"><?php echo esc_attr($search_button_text); ?></button>
                <?php } ?>
                    <a class="reset-filters et_pb_button" href="" style="pointer-events: auto; cursor: pointer;"><?php echo esc_attr($reset_text) ?></a>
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
        if ($show_reset_on_update == "off") {
            $classnames_instance->add('show_reset_always'); 
        }else{
            $classnames_instance->add('show_reset_after_filter');
        }

        if ($mobile_toggle_ind_filter == "on") {
            $classnames_instance->add('divi-filer-toggle-mob'); 
        }

        if ($hide_reset == "on") {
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

        if ($mobile_toggle == 'on') {

            if ($mobile_toggle_style == "button") {
                $classnames_instance->add( "toggle_mobile" );
            }

        }

    }
}
