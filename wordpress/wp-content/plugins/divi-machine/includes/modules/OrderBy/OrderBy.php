<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class de_mach_orderby_code extends ET_Builder_Module {

    // Variables and functions should be started at 1 tab position.
    // Because class definition line has ended with '{'
    // So, put 1 tab after every block start '{'
    public $vb_support = 'on';

    public $folder_name;
    public $fields_defaults;
    public $text_shadow;
    public $margin_padding;
    public $_additional_fields_options;
    public $child_item_text;

    // Array variables should have 1 tab
    // Just like '{', all lines should have 1 tab after '('
    protected $module_credits = array(
        'module_uri' => DE_DMACH_PRODUCT_URL,
        'author'     => DE_DMACH_AUTHOR,
        'author_uri' => DE_DMACH_URL,
    );

    function init() {
        $this->name       = esc_html__( 'Orderby - Divi Machine', 'divi-machine' );
        $this->slug = 'et_pb_de_mach_orderby';
    	$this->vb_support      = 'on';
    	$this->child_slug      = 'et_pb_de_mach_orderby_item';
        $this->child_item_text = esc_html__( 'Orderby Item', 'divi-machine' );
        $this->folder_name = 'divi_machine';
        
        $this->settings_modal_toggles = array(
            'general' => array(
                'toggles' => array(
                    'main_content' => esc_html__( 'Main Options', 'divi-machine' ),
                    'layout' => esc_html__( 'Layout Options', 'divi-machine' ),
                ),
            ),
            'advanced' => array(
                'toggles' => array(
                    'text' => esc_html__( 'Text', 'divi-machine' ),
                    'orderby_design' => esc_html__( 'Orderby Design', 'divi-machine' ),
                ),
            ),
        );

        $this->main_css_element = '%%order_class%%';

        $this->advanced_fields = array(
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
        );

        $this->custom_css_fields = array();
        $this->help_videos = array();
    }

    function get_fields() {

        ///////////////////////////////
        $acf_fields = DEDMACH_INIT::get_acf_fields();
        //////////////////////////////

        $fields = array(
            'filter_location' => array(
                'toggle_slug'       => 'main_content',
                'label'             => esc_html__( 'Orderby Location', 'divi-machine' ),
                'type'              => 'select',
                'options'           => array(
                    'left'       => esc_html__( 'Left', 'divi-machine' ),
                    'right'       => esc_html__( 'Right', 'divi-machine' ),
                ),
            ),
            'orderby_bg_color' => array(
                'label' => esc_html__('Background Color', 'divi-machine'),
                'type'              => 'color-alpha',
                'default'           => '#eee',
                'tab_slug'          => 'advanced',
                'toggle_slug'       => 'orderby_design',
                'option_category'   => 'configuration'
            ),
            // orderby arrow icon color
            'orderby_arrow_color' => array(
                'label' => esc_html__('Arrow Color', 'divi-machine'),
                'type'              => 'color-alpha',
                'default'           => '#666',
                'tab_slug'          => 'advanced',
                'toggle_slug'       => 'orderby_design',
                'option_category'   => 'configuration'
            ),
        );

        return $fields;
    }

    public function get_search_items_content() {
        return $this->content;
    }

    function render($attrs, $content, $render_slug){

        $filter_location  = $this->props['filter_location'];

        $orderby_bg_color = $this->props['orderby_bg_color'];
        $orderby_arrow_color = $this->props['orderby_arrow_color'];

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .et_pb_contact_select',
            'declaration' => "
            background-color: {$orderby_bg_color};
            "
        ));

        ET_Builder_Element::set_style( $render_slug, array(
            'selector' => '%%order_class%% .et_pb_contact_field[data-type=select]:after',
            'declaration' => "
            border-top-color: {$orderby_arrow_color};
            "
        ));

        $this->add_classname('align-' . $filter_location);

        if (is_admin()) {
            return;
        }

        $all_tabs_content = $this->get_search_items_content();
        $options = '';

        // Extract options from child modules using DOMDocument
        if (!empty($all_tabs_content)) {
            // Load content into DOMDocument to parse it
            $dom = new DOMDocument();
        
            // Suppress warnings caused by invalid HTML fragments
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="UTF-8"><div>' . $all_tabs_content . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();

            // Get all option elements
            $option_elements = $dom->getElementsByTagName('option');
            foreach ($option_elements as $option) {
                $options .= $dom->saveHTML($option);
            }
        }
        
        $this->add_classname( 'main-orderby' );
        
        //////////////////////////////////////////////////////////////////////

        ob_start();
        global $post;

?>
        <div id="dmach_orderby">
            <p class="et_pb_contact_field" data-type="select">
                <select class="dmach-orderby-select et_pb_contact_select input">
                <?php echo $options; ?>
                </select>
            </p>
        </div>
        <script>
            (function($) {
                $(document).off('change.dmachOrderby').on('change.dmachOrderby', '#dmach_orderby select', function() {
                    var select_val = $(this).val();
                    var $selectedOption = $(this).find(':selected');
                    var ascdesc = $selectedOption.attr("data-ascdec");
                    var ordertype = $selectedOption.attr("data-order-type");
                    var $main_loop = $('.divi-filter-archive-loop.main-loop');
                    $main_loop.attr('data-sortorder', select_val);
                    $main_loop.attr('data-sortasc', ascdesc);
                    $main_loop.attr('data-sortchanged', 'true');
                    $main_loop.attr('data-sorttype', ordertype);
                    if (typeof divi_find_filters_to_filter === 'function') {
                        divi_find_filters_to_filter($main_loop);
                    }
                });
            })(jQuery);
        </script>
<?php
        $data = ob_get_clean();
        //////////////////////////////////////////////////////////////////////
        return $data;
    }
}

new de_mach_orderby_code;

?>
