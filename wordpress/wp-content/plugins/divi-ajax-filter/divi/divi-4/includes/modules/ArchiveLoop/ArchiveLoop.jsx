// External Dependencies
import React, { Component } from 'react';

// Internal Dependencies
import './style.css';

class db_filter_loop_code extends Component {

    static slug = 'et_pb_db_filter_loop';

    constructor(props) {
        super(props);
    }

    componentDidMount() {

    }

    componentDidUpdate(prevProps) {

    }

    static css(props) {
        let css = [],
            api = window.ET_Builder.API.Utils;

            
        
        // loop templates
        css.push([{
            selector: "%%order_class%% .product",
            declaration: `padding: ${props.product_padding} !important;`
        }])

        css.push([{
            selector: "%%order_class%% .grid-layout-off .et_pb_image_container",
            declaration: "width: 100%;margin: 0;"
        }])

        css.push([{
            selector: "%%order_class%% .et_pb_blog_grid article",
            declaration: `background-color: ${props.loop_grid_bg_color};`
        }])

        if ("image-background" === props.loop_templates) {
            // image background
            css.push([{
                selector: "%%order_class%% article, %%order_class%% article .image_bg_content",
                declaration: `overflow: hidden;
                min-height: ${props.image_min_height};
                max-height:${props.image_max_height};`
            }])
            
            if (props.image_hover_animation == 'zoom-in') {
                css.push([{
                    selector: "%%order_class%% article:hover .image_bg_content",
                    declaration: `transform: scale(1.2);`
                }])
                css.push([{
                    selector: "%%order_class%% article .image_bg_content",
                    declaration: `transition: transform 0.5s ease-in-out;`
                }])
            }

            if ("light" == props.loop_template_color_theme) {
                css.push([{
                    selector: "%%order_class%% .de_loop_image-background h2, %%order_class%% .de_loop_image-background p, %%order_class%% .de_loop_image-background a, %%order_class%% .de_loop_image-background span, %%order_class%% .de_loop_image-background .post-content-inner",
                    declaration: `color:#fff;`
                }])
            } else {
                css.push([{
                    selector: "%%order_class%% .de_loop_image-background .image_bg_content::before",
                    declaration: `background: rgba(255, 255, 255, 0.5);`
                }])
            }
        }

        if (props.loop_template_post_content_margin_padding && props.loop_template_post_content_margin_padding !== "|||" && props.loop_template_post_content_margin_padding.includes('|')) {
            const padding = props.loop_template_post_content_margin_padding;
            const paddingArray = padding.split('|').filter(val => val !== 'false');
            const newPadding = paddingArray.join('|');
            const [top, right, bottom, left] = newPadding.split('|');
            css.push([{
                selector: "%%order_class%% .post-content_cont",
                declaration: `padding-top: ${top} !important;
                              padding-right: ${right} !important;
                              padding-bottom: ${bottom} !important;
                              padding-left: ${left} !important;`
            }])
        }



        // end loop templates

        if ("off" === props.show_sorting_menu) {
            css.push([{
                selector: "%%order_class%% form.woocommerce-ordering",
                declaration: "display:none!important;"
            }])
        }

        if ("off" === props.show_results_count) {
            css.push([{
                selector: "%%order_class%% .woocommerce-result-count",
                declaration: "display:none!important;"
            }])
        }

        if ("off" === props.show_rating) {
            css.push([{
                selector: "%%order_class%% .star-rating",
                declaration: "display:none!important;"
            }])
        }

        if ("off" === props.show_price) {
            css.push([{
                selector:
                    "%%order_class%% .price",
                declaration: "display:none!important;"
            }])
        }

        if ("off" === props.enable_pagination) {
            css.push([{
                selector: "%%order_class%% .woocommerce-pagination",
                declaration: "display:none!important;"
            }])
        }

        if ("off" === css.cat_loop_style) {
            css.push([{
                selector: "%%order_class%% .woocommerce-pagination, %%order_class%% .woocommerce-result-count, %%order_class%% form.woocommerce-ordering",
                declaration: "display:none!important;"
            }])
        }

        if ("on" === css.use_overlay) {

            if ("" !== props.icon_hover_color) {
                css.push([{
                    selector: "%%order_class%% .et_overlay:before, %%order_class%% .et_pb_extra_overlay:before",
                    declaration: `color: ${props.icon_hover_color} !important;`
                }])
            }

            if ("" !== props.hover_overlay_color) {
                css.push([{
                    selector: "%%order_class%% .et_overlay, %%order_class%% .et_pb_extra_overlay",
                    declaration: `background-color: ${props.hover_overlay_color} !important;`
                }])
            }

            if ("" !== props.hover_icon) {
                css.push([{
                    selector: "%%order_class%% .et_overlay:before, %%order_class%% .et_pb_extra_overlay:before",
                    declaration: `content:" ${api.processFontIcon(props.hover_icon)}"!important;
                    font-family: ${api.processIconFontData(props.hover_icon).iconFontFamily} !important;
                    font-weight: ${api.processIconFontData(props.hover_icon).iconFontWeight} !important;`
                }])
            }
        } else {
            css.push([{
                selector: "%%order_class%% .et_overlay, %%order_class%% .et_pb_extra_overlay",
                declaration: "display:none!important;"
            }])
        }


        if ("" !== props.sale_badge_color) {
            css.push([{
                selector: "%%order_class%% span.onsale",
                declaration: `background: ${props.sale_badge_color} !important;`
            }])
        }

        if ("" !== props.stars_color) {
            css.push([{
                selector: "%%order_class%% .star-rating span:before",
                declaration: `color: ${props.stars_color} !important;`
            }])
        }

        if ("pagination" === props.enable_loadmore) {
            css.push([{
                selector: '%%order_class%% nav.woocommerce-pagination ul li span, %%order_class%% nav.woocommerce-pagination ul li a, %%order_class%% nav.woocommerce-pagination ul li a',
                declaration: `background-color: ${props.pagination_item_background} !important;`
            }])

            css.push([{
                selector: '%%order_class%% nav.woocommerce-pagination ul li span.current, %%order_class%% nav.woocommerce-pagination ul li a:hover, %%order_class%% nav.woocommerce-pagination ul li a:focus',
                declaration: `background-color: ${props.pagination_item_background_active} !important;`
            }])
        }

        if ("" !== props.product_background) {
            css.push([{
                selector: "body.et_divi_theme %%order_class%% .products .product, body.et_extra %%order_class%% .products .product .product-wrapper",
                declaration: `background-color: ${props.product_background};`
            }])
        }

        if ("" !== props.product_padding) {
            css.push([{
                selector: "body.et_divi_theme %%order_class%% .products .product, body.et_extra %%order_class%% .products .product .product-wrapper",
                declaration: `padding: ${props.product_padding} !important;`
            }])
        }

        if ("on" === props.custom_add_to_cart_button && "" !== props.add_to_cart_button_bg_color) {
            css.push([{
                selector: "body #page-container %%order_class%% .button, body #page-container-bfb %%order_class%% .button",
                declaration: `background: ${props.add_to_cart_button_bg_color} !important;`
            }])
        }

        if ("" !== props.add_to_cart_button_icon && "on" === props.add_to_cart_button_use_icon && "left" === props.add_to_cart_button_icon_placement) {
            css.push([{
                selector: "body #page-container %%order_class%% li.product .button:before, body #page-container-bfb %%order_class%% li.product .button:before",
                declaration: `content:"${api.processFontIcon(props.add_to_cart_button_icon)}" !important;'
                font-family: ${api.processIconFontData(props.add_to_cart_button_icon).iconFontFamily} !important;
                font-weight: ${api.processIconFontData(props.add_to_cart_button_icon).iconFontWeight} !important;`
            }])
        }

        if ("" !== props.add_to_cart_button_icon && "right" === props.add_to_cart_button_icon_placement) {
            css.push([{
                selector: "body #page-container %%order_class%% li.product .button:after, body #page-container-bfb %%order_class%% li.product .button:after",
                declaration: `content:"${api.processFontIcon(props.add_to_cart_button_icon)}"!important;
                font-family: ${api.processIconFontData(props.add_to_cart_button_icon).iconFontFamily} !important;
                font-weight: ${api.processIconFontData(props.add_to_cart_button_icon).iconFontWeight} !important;`
            }])
        }

        if ("off" === props.add_to_cart_button_on_hover) {
            css.push([{
                selector: "body.et_extra #page-container %%order_class%% ul.products li.product .button:after, body.et_extra #page-container %%order_class%% ul.products li.product .button:before",
                declaration: "opacity: 1 !important;"
            }])
        }

        if ("right" === props.add_to_cart_button_icon_placement) {
            css.push([{
                selector: "body.et_extra #page-container %%order_class%% li.product .button, body.et_extra #page-container-bfb %%order_class%% li.product .button",
                declaration: "padding-right: 2em !important; padding-left:.7em !important;"
            }])
        } else if ("left" === props.add_to_cart_button_icon_placement) {
            css.push([{
                selector: "body.et_extra #page-container %%order_class%% li.product .button, body.et_extra #page-container-bfb %%order_class%% li.product .button",
                declaration: "padding-right: .7em !important; padding-left:2em !important;"
            }])
        }

        return css;
    }

    render() {
        let createProductsMarkup = () => {
            return { __html: this.props.__products };
        }

        let paginationMarkup = () => {
            if (this.props.enable_loadmore == 'pagination') {
                return (
                    <div class="woocommerce">
                        <nav class="woocommerce-pagination">
                            <ul class="page-numbers">
                                <li><span aria-current="page" class="page-numbers current">1</span></li>
                                <li><a class="page-numbers" href="#">2</a></li>
                                <li><a class="page-numbers" href="#">3</a></li>
                                <li><a class="next page-numbers" href="#">→</a></li>
                            </ul>
                        </nav>
                    </div>
                )
            } else if (this.props.enable_loadmore == 'on') {
                return (
                    <div class="dmach-loadmore et_pb_button" tabindex="0">Load More</div>
                )
            }
        }

        let columns,
            columnsTablet,
            columnsMobile,
            wrapperClass = '',
            fullwidth = 'list',
            api = window.ET_Builder.API.Utils;

        if (this.props.fullwidth && this.props.fullwidth !== 'list') {
            fullwidth += this.props.fullwidth;
        }

        wrapperClass += `grid-layout-${fullwidth}`;

        if (this.props.equal_height == 'on' && this.props.fullwidth !== 'masonry') {
            wrapperClass += ' same-height-cards';
        }

        if (this.props.align_last_bottom == 'on') {
            wrapperClass += ' align-last-module';
        }

        if (typeof this.props.columns !== 'undefined' || this.props.columns == '') {
            columns = '3';
        } else {
            columns = this.props.columns;
        }

        if (typeof this.props.columns_tablet == 'undefined' || this.props.columns_tablet == '') {
            columnsTablet = '2';
        } else {
            columnsTablet = this.props.columns_tablet;
        }

        if (typeof this.props.columns_mobile == 'undefined' || this.props.columns_mobile == '') {
            columnsMobile = '1';
        } else {
            columnsMobile = this.props.columns_mobile;
        }

        if (typeof this.props.fullwidth == 'undefined' || this.props.fullwidth == 'list') {
            wrapperClass += ' de_db_list_view';
            columns = '1';
            columnsTablet = '1';
            columnsMobile = '1';
        }

        let colsClass = `col-desk-${columns} col-tab-${columnsTablet} col-mob-${columnsMobile}`;

        return (
            <div className={`${wrapperClass}`}>
                {this.props.show_results_count == 'on' && this.props.cat_loop_style == 'off' &&
                    <p class="woocommerce-result-count">Showing 1–16 of 17 results</p>
                }
                {this.props.show_sorting_menu == 'on' && this.props.cat_loop_style == 'off' &&
                    <form class="woocommerce-ordering" method="get">
                        <select name="orderby" class="orderby" aria-label="Shop order">
                            <option value="menu_order" selected="selected">Default sorting</option>
                            <option value="popularity">Sort by popularity</option>
                            <option value="rating">Sort by average rating</option>
                            <option value="date">Sort by latest</option>
                            <option value="price">Sort by price: low to high</option>
                            <option value="price-desc">Sort by price: high to low</option>
                        </select>
                        <input type="hidden" name="paged" value="1" />
                    </form>
                }
                <div className="filtered-posts-cont">
                    <div className={`divi-filter-archive-loop`}>
                        <div className={`divi-filter-archive-loop-container default-layout ${colsClass}`}>
                            <div className="de_temp_products" dangerouslySetInnerHTML={createProductsMarkup()} />
                        </div>
                    </div>
                </div>
                {"none" !== this.props.enable_loadmore &&
                    paginationMarkup()
                }
            </div>
        );
    }
}

export default db_filter_loop_code;
