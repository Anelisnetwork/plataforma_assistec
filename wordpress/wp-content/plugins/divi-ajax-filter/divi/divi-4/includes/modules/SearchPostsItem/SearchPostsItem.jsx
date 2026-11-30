// External Dependencies
import React, { Component } from 'react';

// Internal Dependencies
import './style.css';

class et_pb_df_product_filter_item_code extends Component {

    static slug = 'et_pb_de_mach_search_posts_item';

    constructor(props) {
        super(props);
    }

    componentDidMount() {

    }

    componentDidUpdate(prevProps) {

    }

    static css(props) {
        let css = [],
            api = window.ET_Builder.API,
            utils = api.Utils,
            accentColor = window.ETBuilderBackend.etBuilderAccentColor;

        if (props.radio_show_count === "on") {

            css.push([{
                selector: '%%order_class%% .divi-filter-item span.et_pb_contact_field_radio .radio-count',
                declaration: `top: ${props.radio_show_count_dis_top};`
            }])
        }

        var radio_button_background_color = '#eee';

        if (utils.hasValue(props.radio_button_background_color)) radio_button_background_color = props.radio_button_background_color;

        css.push([{
            selector: '%%order_class%% .divi-radio-buttons .et_pb_contact_field_radio label, %%order_class%% .radio-choice-check.divi-radio-tick_box .checkmark',
            declaration: `background-color: ${radio_button_background_color} !important;`
        }])

        var cat_sub_collapsible_toggle_icon = '&#x33;||divi||400';
        var cat_sub_collapsible_toggle_icon_color = '#666';

        if (utils.hasValue(props.cat_sub_collapsible_toggle_icon)) cat_sub_collapsible_toggle_icon = props.cat_sub_collapsible_toggle_icon;

        if (utils.hasValue(props.cat_sub_collapsible_toggle_icon_color)) cat_sub_collapsible_toggle_icon_color = props.cat_sub_collapsible_toggle_icon_color;

        if (props.cat_sub_collapsible === 'on') {
            css.push([{
                selector: '%%order_class%% .et_pb_contact_field_radio.is-collapsible::after',
                declaration: `color: ${cat_sub_collapsible_toggle_icon_color};
                              content: "${utils.processFontIcon(cat_sub_collapsible_toggle_icon)}";
                              font-family: ${utils.processIconFontData(cat_sub_collapsible_toggle_icon).iconFontFamily} !important;
                              font-weight: ${utils.processIconFontData(cat_sub_collapsible_toggle_icon).iconFontWeight} !important;`
            }])
        }

        var radio_button_background_color_selected = accentColor;

        if (utils.hasValue(props.radio_button_background_color_selected)) {
            radio_button_background_color_selected = props.radio_button_background_color_selected;
        }

        css.push([{
            selector: '%%order_class%% .divi-radio-buttons .et_pb_contact_field_radio input:checked+label, %%order_class%% .divi-radio-tick_box.radio-choice-check input:checked ~ .checkmark, %%order_class%% .divi-radio-tick_box.radio-choice-radio .divi-checkboxsingle input:checked ~ .checkmark:after, %%order_class%% .divi-radio-tick_box.radio-choice-radio .divi-checkboxmulti input:checked ~ .checkmark, %%order_class%% .divi-radio-tick_box .divi-checkboxmulti input:checked ~ .checkmark',
            declaration: `background-color: ${radio_button_background_color_selected} !important;`
        }])

        css.push([{
            selector: '%%order_class%% .divi-swatch .et_pb_contact_field_radio label:not([data-value="all"])',
            declaration:
                `width: ${props.swatch_width}px;
            height: ${props.swatch_height}px;
            background-color: ${props.swatch_bg_color};
            border-color: ${props.swatch_border_color};
            border-width: ${props.swatch_border_width}px;
            `
        }])

        css.push([{
            selector: '%%order_class%% .divi-swatch .et_pb_contact_field_radio input:checked ~ label',
            declaration: `
            background-color: ${props.swatch_bg_color_active};
            border-color: ${props.swatch_border_color_active};
            `
        }])

        let star_bg_color = "#ccc";
        if (utils.hasValue(props.star_bg_color) && props.star_bg_color !== '') {
            star_bg_color = props.star_bg_color;
        }
        let star_color = accentColor;
        if (utils.hasValue(props.star_color) && props.star_color !== '') {
            star_color = props.star_color;
        }
        let star_color_active = "#f9fb41";
        if (utils.hasValue(props.star_color_active) && props.star_color_active !== '') {
            star_color_active = props.star_color_active;
        }

        css.push([{
            selector: '%%order_class%% .divi-filter-item .star-rating:before',
            declaration: `color: ${star_bg_color} !important;`
        }])

        css.push([{
            selector: '%%order_class%% .divi-swatch .et_pb_contact_field_radio label .star-rating span:before',
            declaration: `color: ${star_color} !important;`
        }])

        css.push([{
            selector: '%%order_class%% .divi-swatch .et_pb_contact_field_radio input:checked~label .star-rating span:before',
            declaration: `color: ${star_color_active} !important;`
        }])

        let radio_gap = '20';
        if (utils.hasValue(props.radio_gap)) radio_gap = props.radio_gap

        if (utils.hasValue(props.radio_inline) && props.radio_inline === "on") {
            css.push([{
                selector: '%%order_class%%.inline_checkboxes .divi-filter-item>*',
                declaration: `margin-right: ${radio_gap}px;`
            }])

            css.push([{
                selector: '%%order_class%%.inline_checkboxes .divi-filter-item>*:nth-last-child(1)',
                declaration: 'margin-right: 0 !important;',
            }])
        }

        let range_prim_color,
            range_sec_color;

        if (typeof props.range_prim_color == 'undefined' || props.range_prim_color == '') {
            range_prim_color = '#2ea3f2';
        } else {
            range_prim_color = props.range_prim_color;
        }

        if (typeof props.range_sec_color == 'undefined' || props.range_sec_color == '') {
            range_sec_color = '#efefef';
        } else {
            range_sec_color = props.range_sec_color
        }

        if (props.acf_filter_type == 'number_range' || props.filter_post_type == 'productprice') {
            css.push([{
                selector: 'html body %%order_class%% .irs-bar, %%order_class%% .irs-from, %%order_class%% .irs-to, %%order_class%% .irs-single, %%order_class%% span:not(.irs--sharp) .irs-handle>i:first-child, %%order_class%% .irs--sharp .irs-handle',
                declaration: `background: ${range_prim_color} !important;`
            }])

            css.push([{
                selector: '%%order_class%% .irs--sharp .irs-handle>i:first-child, %%order_class%% .irs-from:before, %%order_class%% .irs-to:before, %%order_class%% .irs-single:before',
                declaration: `border-top-color: ${range_prim_color} !important;`
            }])

            css.push([{
                selector: '%%order_class%% .irs-line, %%order_class%% .irs-min, %%order_class%% .irs-max',
                declaration: `background-color: ${range_sec_color} !important;`
            }])

            css.push([{
                selector: '%%order_class%% .irs--round .irs-handle',
                declaration: `border-color: ${range_prim_color} !important;`
            }])
        }

        if (props.attribute_swatch == "on") {
            if (props.swatch_style == "square") {
                css.push([{
                    selector: '%%order_class%% .divi-swatch .et_pb_contact_field_radio label:not([data-value=all])',
                    declaration: "border-radius:0;"
                }])

                css.push([{
                    selector: '%%order_class%% .divi-swatch .et_pb_contact_field_radio label:not([data-value=all]) i',
                    declaration: "border-radius:0;"
                }])
            }
        }

        var label_spacing;

        if (typeof props.label_spacing == 'undefined' || props.label_spacing == '') {
            label_spacing = '16px';
        } else {
            label_spacing = props.label_spacing;
        }

        css.push([{
            selector: '%%order_class%% .divi-filter-item',
            declaration: `margin-top: ${label_spacing};`
        }])

        if (utils.hasValue(props.filter_limit) && props.filter_limit == 'on') {

            let filter_limit_show_less_icon_size = '15',
                filter_limit_show_less_icon_pos_top = '0',
                filter_limit_show_less_icon_pos_right = '-22px';

            let filter_limit_show_less_icon = '&#x32;||divi||400';

            if (utils.hasValue(props.filter_limit_show_less_icon) && props.filter_limit_show_less_icon !== '') {
                filter_limit_show_less_icon = props.filter_limit_show_less_icon;
            }

            let filter_limit_show_lessmore_icon = '&#x33;||divi||400';

            if (utils.hasValue(props.filter_limit_show_lessmore_icon)) filter_limit_show_lessmore_icon = props.filter_limit_show_lessmore_icon;
            if (utils.hasValue(props.filter_limit_show_less_icon_size)) filter_limit_show_less_icon_size = props.filter_limit_show_less_icon_size;
            if (utils.hasValue(props.filter_limit_show_less_icon_pos_top)) filter_limit_show_less_icon_pos_top = props.filter_limit_show_less_icon_pos_top;
            if (utils.hasValue(props.filter_limit_show_less_icon_pos_right)) filter_limit_show_less_icon_pos_right = props.filter_limit_show_less_icon_pos_right;

            css.push([{
                selector: '%%order_class%% .limit_filter_text:after',
                declaration: `content: "${utils.processFontIcon(filter_limit_show_less_icon)}";
                    font-size: ${filter_limit_show_less_icon_size};
                    top: ${filter_limit_show_less_icon_pos_top};
                    right: ${filter_limit_show_less_icon_pos_right};
                    font-family: ${utils.processIconFontData(filter_limit_show_less_icon).iconFontFamily} !important;
                    font-weight: ${utils.processIconFontData(filter_limit_show_less_icon).iconFontWeight} !important;`
            }])

        }

        let filter_item_padding = ( typeof props.filter_item_padding !== "undefined" )?props.filter_item_padding : '';
        let filter_item_margin = ( typeof props.filter_item_margin !== "undefined" )?props.filter_item_margin : '';

        if ( typeof filter_item_padding !== "undefined" && filter_item_padding !== '' ) {
            let filter_item_padding_declaration = "";
            let filter_item_padding_arr = filter_item_padding.split( "|" );
            let filter_item_padding_selector = "%%order_class%% .divi-filter-item";

            if ( "" !== filter_item_padding_arr[0] ) {
                filter_item_padding_declaration += "padding-top:" + filter_item_padding_arr[0] + ";";
            }

            if ( "" !== filter_item_padding_arr[1] ) {
                filter_item_padding_declaration += "padding-right:" + filter_item_padding_arr[1] + ";";
            }

            if ( "" !== filter_item_padding_arr[2] ) {
                filter_item_padding_declaration += "padding-bottom:" + filter_item_padding_arr[2] + ";";
            }

            if ( "" !== filter_item_padding_arr[3] ) {
                filter_item_padding_declaration += "padding-left:" + filter_item_padding_arr[3] + ";";
            }

            css.push([{
                selector: filter_item_padding_selector,
                declaration: filter_item_padding_declaration
            }]); 
        }

        if ( typeof filter_item_margin !== "undefined" && filter_item_margin !== '' ) {
            let filter_item_margin_declaration = "";
            let filter_item_margin_arr = filter_item_margin.split( "|" );
            let filter_item_margin_selector = "%%order_class%% .divi-filter-item";

            if ( "" !== filter_item_margin_arr[0] ) {
                filter_item_margin_declaration += "margin-top:" + filter_item_margin_arr[0] + ";";
            }

            if ( "" !== filter_item_margin_arr[1] ) {
                filter_item_margin_declaration += "margin-right:" + filter_item_margin_arr[1] + ";";
            }

            if ( "" !== filter_item_margin_arr[2] ) {
                filter_item_margin_declaration += "margin-bottom:" + filter_item_margin_arr[2] + ";";
            }

            if ( "" !== filter_item_margin_arr[3] ) {
                filter_item_margin_declaration += "margin-left:" + filter_item_margin_arr[3] + ";";
            }

            css.push([{
                selector: filter_item_margin_selector,
                declaration: filter_item_margin_declaration
            }]); 
        }

        return css;
    }

    render() {
        return (

            <div className='tempStyle'>

            </div>
        );
    }
}

export default et_pb_df_product_filter_item_code;
