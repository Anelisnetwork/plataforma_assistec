import React, { Component } from 'react';
// Internal Dependencies
import './style.css';
// External Dependencies
// import './select2.min.css';
// import './ion.rangeSlider.min.css';


class de_df_filter_product_code extends Component {

    static slug = 'et_pb_de_mach_filter_posts';

    constructor(props) {
        super(props);

        // document.body.classList.add('woocommerce');
    }

    componentDidMount() {


    }

    componentDidUpdate(prevProps) {
        // globalHooks.doAction('et.builder.content.change', 'addWCtoBody', this.addWCtoBody );
    }

    static css(props) {
        var css = [];

        const api = window.ET_Builder.API,
            utils = api.Utils;

        if (props.toggle_dropdown_padding) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `padding: ${props.toggle_dropdown_padding} !important;`
            }]);
        }

        if (props.fullwidth_columns) {
            if (props.fullwidth_columns != "auto") {
                css.push([{
                    selector: '%%order_class%% .divi-location-fullwidth .divi-filter-container',
                    declaration: `grid-template-columns: repeat(${props.fullwidth_columns}, auto);`
                }]);
            }
        }

        if (props.column_gap) {
            css.push([{
                selector: '%%order_class%% .divi-location-fullwidth .divi-filter-container',
                declaration: `column-gap: ${props.column_gap};`
            }]);
        }

        if (props.column_min_width) {
            css.push([{
                selector: '%%order_class%% .divi-location-fullwidth .divi-filter-container',
                declaration: `grid-template-columns: repeat(auto-fit, minmax(${props.column_min_width}, 1fr));`
            }]);
        }

        let toggle_icon = '&#x32;||divi||400';
        let toggle_icon_close = '&#x33;||divi||400';
        if (utils.hasValue(props.toggle_icon)) toggle_icon = props.toggle_icon;
        if (utils.hasValue(props.toggle_icon_close)) toggle_icon_close = props.toggle_icon_close;

        if (((props.appearance == "toggle" || props.mobile_toggle_ind_filter == "on"))) {
            css.push([{
                selector: '%%order_class%% .et_pb_contact_field_options_title::after',
                declaration: `content: "${utils.processFontIcon(toggle_icon)}";
                font-family: ${utils.processIconFontData(toggle_icon).iconFontFamily} !important;
                font-weight: ${utils.processIconFontData(toggle_icon).iconFontWeight} !important;`
            }]);

            css.push([{
                selector: '%%order_class%% .search_filter_cont:first-of-type .et_pb_contact_field_options_title::after',
                declaration: `content: "${utils.processFontIcon(toggle_icon_close)}";
                font-family: ${utils.processIconFontData(toggle_icon_close).iconFontFamily} !important;
                font-weight: ${utils.processIconFontData(toggle_icon_close).iconFontWeight} !important;`
            }]);
        }

        if (props.filter_item_bg_color) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `background-color: ${props.filter_item_bg_color};`
            }]);
        }

        if (props.filter_item_top) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `top: ${props.filter_item_top};`
            }]);
        }

        if (props.filter_item_padding_top) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `padding-top: ${props.filter_item_padding_top};`
            }]);
        }

        if (props.filter_item_padding_right) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `padding-right: ${props.filter_item_padding_right};`
            }]);
        }

        if (props.filter_item_padding_bottom) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `padding-bottom: ${props.filter_item_padding_bottom};`
            }]);
        }

        if (props.filter_item_padding_left) {
            css.push([{
                selector: '%%order_class%% .divi-filter-item',
                declaration: `padding-left: ${props.filter_item_padding_left}`
            }]);
        }

        css.push([{
            selector: '%%order_class%% .divi-swatch-full .et_pb_contact_field_radio label:not([data-value="all"])',
            declaration: `width: 100%!important; 
                          height: auto!important;
                          border:none!important;
                          background:none!important;`
        }]);

        css.push([{
            selector: '%%order_class%% .divi-swatch-full .et_pb_contact_field_radio label:not([data-value="all"]) .star-rating',
            declaration: "float: left;"
        }]);

        css.push([{
            selector: '%%order_class%% .divi-swatch-full .et_pb_contact_field_radio input:checked ~ label',
            declaration: 'background-color: none'
        }]);

        return css;
    }

    render() {
        const api = window.ET_Builder.API,
            utils = api.Utils;

        const items_array = this.props.content;
        let items_content;
        if (items_array.length > 0) {

            var content = [];
            items_content = items_array.map((item, index) => {
                const content_props = item.props;
                const filter_width = content_props.attrs.acf_filter_width;
                let final_label_text,
                    final_label,
                    filter_post_type,
                    text_placeholder,
                    select_placeholder,
                    range_skin,
                    range_from,
                    range_to,
                    radio_select_class,
                    radio_select_input,
                    radio_style,
                    radio_select,
                    acf_filter_type,
                    range_prettify_separator = '',
                    range_prefix,
                    range_postfix,
                    cat_indent,
                    acf_filter_count = '',
                    cat_sub_indent = '',
                    cat_sub_prefix = '',
                    filter_limit_height;

                // if (content_props.attrs.cat_sub_collapsible == 'on') {
                if (typeof content_props.attrs.filter_post_type == 'undefined' || ['category', 'tags', 'taxonomy'].includes(content_props.attrs.filter_post_type)) {
                    if ((typeof content_props.attrs.cat_sub_indent == 'undefined' || content_props.attrs.cat_sub_indent == '') && (typeof content_props.attrs.cat_tag_display_mode == 'undefined' || content_props.attrs.cat_tag_display_mode == 'all_cat_sub')) {
                        cat_sub_indent = '20px';
                    } else {
                        cat_sub_indent = content_props.attrs.cat_sub_indent;
                    }

                    if ((typeof content_props.attrs.sub_cat_indent_prefix == 'undefined' || content_props.attrs.sub_cat_indent_prefix == 'prefix') && (typeof content_props.attrs.cat_tag_display_mode == 'undefined' || content_props.attrs.cat_tag_display_mode == 'all_cat_sub')) {
                        if (typeof content_props.attrs.cat_sub_prefix == 'undefined' || content_props.attrs.cat_sub_prefix == '') {
                            cat_sub_prefix = '--';
                        } else {
                            cat_sub_prefix = content_props.attrs.cat_sub_prefix;
                        }
                    }

                    if (content_props.attrs.sub_cat_indent_prefix == 'indent') {
                        cat_indent = `style="padding-left: ${cat_sub_indent}"`;
                    }
                }
                // }

                if (content_props.attrs.filter_limit == "on") {
                    filter_limit_height = `style="max-height:${content_props.attrs.filter_limit_height}"`;
                } else {
                    filter_limit_height = "";
                }

                if (typeof content_props.attrs.radio_style !== 'undefined' && content_props.attrs.radio_style !== '') {
                    radio_style = content_props.attrs.radio_style;
                } else {
                    radio_style = 'normal';
                }

                if (typeof content_props.attrs.radio_select !== 'undefined' && content_props.attrs.radio_select !== '') {
                    radio_select = content_props.attrs.radio_select;
                } else {
                    radio_select = 'radio';
                }

                if (typeof content_props.attrs.range_prefix == 'undefined' || content_props.attrs.range_prefix == '') {
                    range_prefix = '';
                } else {
                    range_prefix = content_props.attrs.range_prefix;
                }

                if (typeof content_props.attrs.range_postfix == 'undefined' || content_props.attrs.range_postfix == '') {
                    range_postfix = '';
                } else {
                    range_postfix = content_props.attrs.range_postfix;
                }

                if (typeof content_props.attrs.filter_post_type == 'undefined' || content_props.attrs.filter_post_type == '') {
                    filter_post_type = 'category';
                } else {
                    filter_post_type = content_props.attrs.filter_post_type;
                }

                if (content_props.attrs.attribute_swatch == 'on' || ((typeof content_props.attrs.acf_filter_type !== 'undefined' && content_props.attrs.acf_filter_type == 'number_range') && (typeof content_props.attrs.filter_post_type == 'undefined' || ['category', 'tags', 'taxonomy'].includes(content_props.attrs.filter_post_type)))) {
                    acf_filter_type = 'radio';
                } else if ((typeof content_props.attrs.acf_filter_type == 'undefined' || content_props.attrs.acf_filter_type == '') && content_props.attrs.filter_post_type !== 'productprice' && content_props.attrs.filter_post_type !== 'search') {
                    acf_filter_type = 'select';
                } else if (content_props.attrs.filter_post_type == 'productprice') {
                    acf_filter_type = 'number_range';
                } else if (content_props.attrs.filter_post_type == 'search') {
                    acf_filter_type = 'search';
                } else {
                    acf_filter_type = content_props.attrs.acf_filter_type;
                }

                function titleCase(str) {
                    return str.toLowerCase().split(' ').map(function (word) {
                        return (word.charAt(0).toUpperCase() + word.slice(1));
                    }).join(' ');
                }

                if (content_props.attrs.show_label !== 'off') {
                    if (typeof content_props.attrs.custom_label !== 'undefined' && content_props.attrs.custom_label !== '') {
                        final_label = `<span class='et_pb_contact_field_options_title'>${content_props.attrs.custom_label}</span>`;
                    } else {
                        switch (content_props.attrs.filter_post_type) {
                            case 'productprice':
                                final_label_text = 'Price';
                                break;
                            case 'productweight':
                                final_label_text = 'Weight';
                                break;
                            case 'productrating':
                                final_label_text = 'Rating';
                                break;
                            default:
                                final_label_text = titleCase(filter_post_type);
                        }
                        final_label = `<span class='et_pb_contact_field_options_title'>${final_label_text}</span>`;
                    }
                } else {
                    final_label = '';
                }

                if (typeof content_props.attrs.text_placeholder !== 'undefined' && content_props.attrs.text_placeholder !== '') {
                    text_placeholder = content_props.attrs.text_placeholder;
                } else {
                    text_placeholder = 'Search...';
                }

                if (filter_post_type !== 'productrating') {
                    if (content_props.attrs.range_from && content_props.attrs.range_from !== '') {
                        range_from = content_props.attrs.range_from;
                    } else {
                        if (filter_post_type === 'productweight') {
                            range_from = '0';
                        } else {
                            range_from = '100';
                        }
                    }


                    if (typeof content_props.attrs.range_prettify_enabled == 'undefined' && content_props.attrs.range_prettify_enabled !== 'off') {
                        if (typeof content_props.attrs.range_prettify_separator == 'undefined' || content_props.attrs.range_prettify_separator == '') {
                            range_prettify_separator = ' ';
                        } else {
                            range_prettify_separator = `${content_props.attrs.range_prettify_separator}`;
                        }
                    }

                    if (typeof content_props.attrs.range_to !== 'undefined' && content_props.attrs.range_to !== '') {
                        range_to = content_props.attrs.range_to;
                    } else {
                        range_to = `10${range_prettify_separator}000`;
                    }
                } else if (filter_post_type === 'productrating') {
                    range_from = '1';
                    range_to = '5';
                }

                if (typeof content_props.attrs.select_placeholder !== 'undefined' && content_props.attrs.select_placeholder !== '') {
                    select_placeholder = content_props.attrs.select_placeholder;
                } else {
                    select_placeholder = '-- Select Option --';
                }

                if (typeof content_props.attrs.radio_select !== 'undefined' && content_props.attrs.radio_select == 'checkbox') {
                    radio_select_class = 'divi-checkboxmulti';
                } else {
                    radio_select_class = 'divi-checkboxsingle';
                }

                if (typeof content_props.attrs.range_skin !== 'undefined' && content_props.attrs.range_skin !== '') {
                    range_skin = content_props.attrs.range_skin;
                } else {
                    range_skin = 'flat';
                }

                switch (filter_width) {
                    case 'et_pb_column_4_4':
                        acf_filter_count = 'data-count="100"';
                        break;
                    case 'et_pb_column_3_4':
                        acf_filter_count = 'data-count="75"';
                        break;
                    case 'et_pb_column_2_4':
                        acf_filter_count = 'data-count="60"';
                        break;
                    case 'et_pb_column_1_2':
                        acf_filter_count = 'data-count="50"';
                        break;
                    case 'et_pb_column_1_3':
                        acf_filter_count = 'data-count="40"';
                        break;
                    case 'et_pb_column_1_4':
                        acf_filter_count = 'data-count="25"';
                        break;
                }

                let radio_inline = '',
                    hide_title = '',
                    innerWrapperClass = '',
                    filter_params = 'no_filter_params';

                innerWrapperClass += 'et_pb_module ';

                if (content_props.attrs.radio_inline && content_props.attrs.radio_inline == 'on') {
                    innerWrapperClass += ' inline_checkboxes ';
                }

                if (content_props.attrs.hide_title && content_props.attrs.hide_title == 'on') {
                    innerWrapperClass += ' hide_title ';
                }

                if (utils.hasValue(content_props.attrs.filter_limit) && content_props.attrs.filter_limit == 'on') {
                    innerWrapperClass += ' limit_show_all ';
                }

                let filter_limit_show_less_text = 'Show Less';

                if (utils.hasValue(content_props.attrs.filter_limit_show_less_text) && content_props.attrs.filter_limit_show_less_tex !== 'Show Less') {
                    filter_limit_show_less_text = content_props.attrs.filter_limit_show_less_text;
                }



                if (content_props.attrs.radio_show_count !== "on") {
                    innerWrapperClass += ' radio_show_count';
                }

                if (content_props.attrs.acf_filter_width && content_props.attrs.acf_filter_width !== '') {
                    innerWrapperClass += ` ${content_props.attrs.acf_filter_width} `;
                } else {
                    innerWrapperClass += ' et_pb_column_4_4 ';
                }

                if (content_props.attrs.filter_params && content_props.attrs.filter_params !== '') {
                    innerWrapperClass += ` filter_params filter_params_${content_props.attrs.filter_params} `;
                } else {
                    innerWrapperClass += ` ${filter_params} `;
                }

                let additional_classes = '';
                if (content_props.attrs.radio_show_count == 'on') {
                    additional_classes += ' divi-show-count';
                }

                let radio_choice = 'radio';

                if (typeof content_props.attrs.radio_choice !== 'undefined' && content_props.attrs.radio_choice == 'check') {
                    radio_choice = 'check'
                }

                const swatchCheck = content_props.attrs.attribute_swatch == 'on' && (typeof content_props.attrs.filter_post_type == 'undefined' || !['category', 'tags', 'search', 'taxonomy', 'posttypes', 'acf'].includes(content_props.attrs.filter_post_type));

                const starRatingCheck = content_props.attrs.attribute_swatch == 'on' && content_props.attrs.filter_post_type == 'productrating'

                content[index] = `<div class='${innerWrapperClass} et_pb_module et_pb_de_mach_search_posts_item_${content_props.shortcode_index} search_filter_cont' ${acf_filter_count}> ${final_label} `;
                content[index] += `<div data-type='${acf_filter_type}' class="divi-filter-item et_pb_contact_field ${swatchCheck ? 'divi-swatch' : ''} ${starRatingCheck ? 'woocommerce divi-swatch-full' : ''}">`;
                if ((acf_filter_type == 'number_range')) {
                    if (filter_post_type !== 'productrating') {
                        if (content_props.attrs.range_number_custom == 'custom') {
                            content[index] += '<p>Custom values only show on front end.</p>';
                        }
                        content[index] += '<div class="divi-filter-item">';
                        content[index] += `<span class="irs irs--${range_skin}">`;
                        content[index] += '<span class="irs">';
                        content[index] += '<span class="irs-line" tabindex="0"></span>';
                        if (!content_props.attrs.range_hide_min_max || content_props.attrs.range_hide_min_max !== 'on') {
                            content[index] += `<span class="irs-min" style="visibility: visible;"> ${range_prefix} ${range_from} ${range_postfix}</span>`;
                            content[index] += `<span class="irs-max" style="visibility: visible;"> ${range_prefix} ${range_to} ${range_postfix}</span>`;
                        }
                        if (!content_props.attrs.range_hide_from_to || content_props.attrs.range_hide_from_to !== 'on') {
                            content[index] += `<span class="irs-from" style="visibility: visible;"> ${range_prefix} ${range_from} ${range_postfix}</span>`;
                            content[index] += `<span class="irs-to" style="visibility: visible;"> ${range_prefix} ${range_to} ${range_postfix}</span>`;
                        }
                        content[index] += `<span class="irs-single" style="visibility: hidden;"> ${range_prefix} ${range_from} — ${range_to} ${range_postfix}</span>`;
                        content[index] += '</span>';
                        content[index] += '<span class="irs-grid"></span>';
                        content[index] += '<span class="irs-bar"></span>';
                        content[index] += '<span class="irs-handle from type_last"><i></i><i></i><i></i></span>';
                        content[index] += '<span class="irs-handle to"><i></i><i></i><i></i></span>';
                        content[index] += '</span>';
                        content[index] += '</div>';
                    } else {
                        content[index] += '<p>Number range currently doesn\'t work with Product Rating</p>';
                    }

                } else {
                    if (filter_post_type == 'search') {
                        content[index] += `<input class="divi-filter-item de_text_search" placeholder ="${text_placeholder}">`;
                    }
                    else {
                        if (content_props.attrs.attribute_swatch !== 'on') {
                            if ((!acf_filter_type || acf_filter_type == '' || acf_filter_type == 'select') && filter_post_type !== 'productprice') {
                                if (content_props.attrs.select2 == 'on') {
                                    content[index] += `<span class="select2 select2-container select2-container--default select2-container--focus" dir="ltr" data-select2-id="select2-data-19-6t0c" style="width: 100%;"><span class="selection"><span class="select2-selection select2-selection--single" role="combobox" aria-haspopup="true" aria-expanded="false" tabindex="0" aria-disabled="false" aria-labelledby="select2-product_cat_805504-container" aria-controls="select2-product_cat_805504-container"><span class="select2-selection__rendered" id="select2-product_cat_805504-container" role="textbox" aria-readonly="true" title="${select_placeholder}">${select_placeholder}</span><span style="display: none" class="select2-selection__arrow" role="presentation"><b role="presentation"></b></span></span></span><span class="dropdown-wrapper" aria-hidden="true"></span></span>`;
                                } else {
                                    content[index] += `<select class="divi-acf et_pb_contact_select" data-type="select" ><option value="" selected="selected">${select_placeholder}</option><option>Option 1</option><option>Option 2</option><option>Option 3</option></select>`;
                                }
                            }
                        }
                        if ((acf_filter_type && acf_filter_type == 'radio') || content_props.attrs.attribute_swatch == 'on') {
                            let limitClass;
                            if (typeof content_props.attrs.filter_limit !== 'undefined' && content_props.attrs.filter_limit == 'on') {
                                limitClass = 'limit_filter_cont';
                            } else {
                                limitClass = '';
                            }
                            content[index] += `<div class="et_pb_contact_field_options_wrapper radio-choice-${radio_choice} divi-radio-${radio_style}" > `;
                            content[index] += `<div class="et_pb_contact_field_options_list divi-filter-item ${radio_select_class} ${limitClass}" ${filter_limit_height}> `;
                            if (typeof content_props.attrs.hide_radio_all !== '' && content_props.attrs.hide_radio_all !== 'on') {
                                let allText = 'All';
                                if (typeof content_props.attrs.radio_all_text !== 'undefined' && content_props.attrs.radio_all_text !== '') {
                                    allText = content_props.attrs.radio_all_text;
                                }

                                content[index] += `<span class="et_pb_contact_field_radio ${swatchCheck ? 'remove_filter' : ''}">`;
                                content[index] += `<input type="${radio_select}" class="divi-acf input" checked = "checked" data-filtertype="${radio_select_class}" data-required_mark="required" data-field_type="${radio_select_input}" data-original_id="${radio_select_class}" > `;
                                if (radio_style == "tick_box") {
                                    content[index] += '<span class="checkmark"></span>';
                                }
                                content[index] += `<label class="radio-label" data-value="cotton" for= "20_cotton_744616" title = "Option 1" > ${swatchCheck ? '<i style="background-color:#0af2a5"></i>' : ''}${!swatchCheck ? allText : ''}</label>`;
                                if (content_props.attrs.radio_show_count == 'on') {
                                    content[index] += '<span class="radio-count">5</span>';
                                }
                                content[index] += '</span>';
                            }
                            content[index] += '<span class="et_pb_contact_field_radio" >';
                            content[index] += `<input type="${radio_select}" class="divi-acf input" ${content_props.attrs.hide_radio_all !== 'on' && typeof content_props.attrs.hide_radio_all !== '' ? '' : 'checked="checked"'} data-filtertype="${radio_select_class}" data-required_mark="required" data-field_type="${radio_select_input}" data-original_id="${radio_select_class}" > `;
                            if (radio_style == "tick_box") {
                                content[index] += '<span class="checkmark"></span>';
                            }
                            content[index] += `<label class="radio-label" data-value="cotton" for= "20_cotton_744616" title = "Option 1" >${swatchCheck ? '<i style="background-color:#0af2a5"></i>' : ''} ${!swatchCheck ? 'Option 1' : ''}${starRatingCheck ? '<div class="star-rating"><span style="width:20%"></span></div>' : ''}</label>`;
                            if (content_props.attrs.radio_show_count == 'on') {
                                content[index] += '<span class="radio-count">5</span>';
                            }
                            content[index] += '</span>';
                            content[index] += `<span class="et_pb_contact_field_radio ${'on' == content_props.attrs.cat_sub_collapsible ? 'is-collapsible open' : ''}" > `;
                            if (radio_style == "tick_box") {
                                content[index] += '<span class="checkmark"></span>';
                            }
                            content[index] += `<input type="${radio_select}" ${starRatingCheck ? 'checked="checked"' : ''} class="divi-acf input" data-filtertype="${radio_select_class}" data-required_mark="required" data-field_type="${radio_select_input}" data-original_id="${radio_select_class}" > `;
                            content[index] += `<label class="radio-label" data-value="cotton" for= "20_cotton_744616" title = "Option 2" >${swatchCheck ? '<i style="background-color:#0af2a5"></i>' : ''} ${!swatchCheck ? 'Option 2' : ''}${starRatingCheck ? '<div class="star-rating"><span style="width:40%"></span></div>' : ''}</label>`;
                            if (content_props.attrs.radio_show_count == 'on') {
                                content[index] += '<span class="radio-count">5</span>';
                            }
                            content[index] += '</span>';
                            content[index] += `<span ${cat_indent} class="et_pb_contact_field_radio" > `;
                            if (radio_style == "tick_box") {
                                content[index] += '<span class="checkmark"></span>';
                            }
                            content[index] += `<input type="${radio_select}" class="divi-acf input" data-filtertype="${radio_select_class}" data-required_mark="required" data-field_type="${radio_select_input}" data-original_id="${radio_select_class}" > `;
                            content[index] += `<label class="radio-label" data-value="cotton" for= "20_cotton_744616" title = "Option 3" >${swatchCheck ? '<i style="background-color:#0af2a5"></i>' : ''} ${!swatchCheck ? `${cat_sub_prefix}Option 3` : ''}${starRatingCheck ? '<div class="star-rating"><span style="width:60%"></span></div>' : ''}</label>`;
                            if (content_props.attrs.radio_show_count == 'on') {
                                content[index] += '<span class="radio-count">5</span>';
                            }
                            content[index] += '</span>';
                            content[index] += `<span class="et_pb_contact_field_radio ${'on' == content_props.attrs.cat_sub_collapsible ? 'is-collapsible open' : ''}" > `;
                            if (radio_style == "tick_box") {
                                content[index] += '<span class="checkmark"></span>';
                            }
                            content[index] += `<input type="${radio_select}" class="divi-acf input" data-filtertype="${radio_select_class}" data-required_mark="required" data-field_type="${radio_select_input}" data-original_id="${radio_select_class}" > `;
                            content[index] += `<label class="radio-label" data-value="cotton" for= "20_cotton_744616" title = "Option 2" > ${swatchCheck ? '<i style="background-color:#0af2a5"></i>' : ''} ${!swatchCheck ? 'Option 4' : ''}${starRatingCheck ? '<div class="star-rating"><span style="width:80%"></span></div>' : ''}</label>`;
                            if (content_props.attrs.radio_show_count == 'on') {
                                content[index] += '<span class="radio-count">5</span>';
                            }
                            content[index] += '</span>';
                            content[index] += `<span ${cat_indent} class="et_pb_contact_field_radio" > `;
                            if (radio_style == "tick_box") {
                                content[index] += '<span class="checkmark"></span>';
                            }
                            content[index] += `<input type="${radio_select}" class="divi-acf input" data-filtertype="${radio_select_class}" data-required_mark="required" data-field_type="${radio_select_input}" data-original_id="${radio_select_class}" > `;
                            content[index] += `<label class="radio-label" data-value="cotton" for= "20_cotton_744616" title = "Option 3" > ${swatchCheck ? '<i style="background-color:#0af2a5"></i>' : ''} ${!swatchCheck ? `${cat_sub_prefix}Option 5` : ''}${starRatingCheck ? '<div class="star-rating"><span style="width:100%"></span></div>' : ''}</label>`;
                            if (content_props.attrs.radio_show_count == 'on') {
                                content[index] += '<span class="radio-count">5</span>';
                            }
                            content[index] += '</span>';
                            content[index] += '</div>';
                            content[index] += '</div>';
                            if (utils.hasValue(content_props.attrs.filter_limit) && content_props.attrs.filter_limit == 'on') {
                                content[index] += `<span class="limit_filter_text showless">${filter_limit_show_less_text}</span>`;
                            }
                        }
                    }
                }

                // content[index] += `</div> `;
                content[index] += '</div>';
                content[index] += '</div>';

            })

        }

        function createMarkup() {
            return { __html: content.join("") };
        }

        let wrapperClass = '',
            reset_text,
            submit_text;

        if (!this.props.filter_location && this.props.filter_location !== '') {
            wrapperClass += ' filter_location-side';
        } else {
            wrapperClass += ` filter_location-${this.props.filter_location} `;
        }

        if (this.props.filter_location && this.props.mobile_toggle_ind_filter === 'on') {
            wrapperClass += ' divi-filer-toggle-mob';
        }

        wrapperClass += ` divi-location-${this.props.filter_location} `;

        if (this.props.hide_reset !== "off") {
            wrapperClass += ' hide_reset_btn';
        }

        if (this.props.appearance == "toggle") {
            wrapperClass += ' divi-filer-toggle individual-toggle';
        }

        if (!this.props.reset_text || this.props.reset_text == '') {
            reset_text = 'Reset'
        } else {
            reset_text = this.props.reset_text;
        }

        if (this.props.button_sidebyside == 'on') {
            wrapperClass += ' side_by_side_btns';
        }

        if (this.props.show_reset_on_update == 'off') {
            wrapperClass += ' show_reset_always';
        }

        if (this.props.auto_close_toggle && this.props.auto_close_toggle == 'on') {
            wrapperClass += ' auto_close_filter_mobile';
        }

        if (!this.props.button_alignment || this.props.button_alignment == '') {
            wrapperClass += ' et_pb_button_alignment_left';
        } else {
            wrapperClass += ` et_pb_button_alignment_${this.props.button_alignment} `;
        }

        if (this.props.scrollto_section && this.props.scrollto_section == 'main-filters') {
            wrapperClass += ' main-filters';
        }

        if (!this.props.search_button_text || this.props.search_button_text == '') {
            submit_text = 'Search';
        } else {
            submit_text = this.props.search_button_text;
        }

        let align_search_class = '';
        if (!this.props.filter_update_type || this.props.filter_update_type == "update_button") {
            if (this.props.align_reset == 'left') {
                align_search_class = "align_reset_right";
            } else if (this.props.align_reset == 'right') {
                align_search_class = "align_reset_left";
            }
        }

        let align_reset_class = '';
        if (typeof this.props.align_reset !== 'undefined' && this.props.align_reset != 'none') {
            align_reset_class = "align_reset_" + this.props.align_reset;
        }

        return (
            <div className={wrapperClass}>
                <div id="divi_filter" className="et_pb_contact">
                    <form>
                        {content &&
                            <div className="divi-filter-container" dangerouslySetInnerHTML={createMarkup()} />
                        }
                    </form>
                </div>
                <div className={`${align_reset_class} button_container`}>
                {this.props.filter_update_type == 'update_button' &&
                    <input id="divi_filter_button" className={`${align_search_class} et_pb_button button`} type="submit" value={submit_text} style={{ marginTop: 20 + 'px' }} />
                }
                    <a class="reset-filters et_pb_button" href="">{reset_text}</a>
                </div>
                <div style={{ display: 'none' }}>{this.props.content}</div>
            </div>
        );
    }
}

export default de_df_filter_product_code;