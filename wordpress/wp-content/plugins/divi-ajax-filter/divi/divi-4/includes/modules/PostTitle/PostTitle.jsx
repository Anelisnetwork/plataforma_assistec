// External Dependencies
import React, { Component } from 'react';

// Internal Dependencies
import './style.css';

class de_filter_title_code extends Component {

    static slug = 'et_pb_df_title';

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

        if ('' !== props.icon_hover_color) {
            css.push([{
                selector: '%%order_class%% .et_overlay:before',
                declaration: `color: ${props.icon_hover_color} !important;`
            }]);
        }

        if ('' !== props.hover_overlay_color) {
            css.push([{
                selector: '%%order_class%% .et_overlay',
                declaration: `background-color: ${props.hover_overlay_color} !important;
                              border-color: ${props.hover_overlay_color};`
            }]);
        }

        if ('center' !== props.align) {
            css.push([{
                selector: '%%order_class%%',
                declaration: `margin-${props.align}: 0;`
            }]);
        }

        if ('on' === props.force_fullwidth) {
            css.push([{
                selector: '%%order_class%%',
                declaration: 'max-width: 100% !important;'
            }]);
            css.push([{
                selector: '%%order_class%% .et_pb_image_wrap, %%order_class%% img',
                declaration: 'width: 100%;'
            }]);
        }

        return css;
    }

    render() {
        let createTitleMarkup = () => {
            return { __html: this.props.__getposttitle };
        }

        let wrapperClass = '',
            api = window.ET_Builder.API.Utils;

        if ('on' === this.props.always_center_on_mobile) {
            wrapperClass += ('et_always_center_on_mobile');
        }
        if (this.props.image_style == "flip_image" || this.props.image_style == "flip_image_dmach") {
            wrapperClass += ('flip-image-thumbnail');
        }

        var TitleTag;

        if (!this.props.title_tag || this.props.title_tag == "") {
            TitleTag = "h1";
        } else {
            TitleTag = this.props.title_tag;
        }

        return (
            <div className={`${wrapperClass}`}>
                <TitleTag className="de_title_module">
                    <div className="de_temp_products de_title_module" dangerouslySetInnerHTML={createTitleMarkup()} />
                </TitleTag>
            </div>
        );
    }
}

export default de_filter_title_code;
