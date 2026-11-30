// External Dependencies
import React, { Component } from 'react';

// Internal Dependencies
import './style.css';

class de_filter_thumbnail_code_mach extends Component {

    static slug = 'et_pb_de_mach_thumbnail';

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
        let createThumbnailMarkup = () => {
            return { __html: this.props.__getthumbnail };
        }

        let wrapperClass = '',
            api = window.ET_Builder.API.Utils;

        if ('on' === this.props.always_center_on_mobile) {
            wrapperClass += ('et_always_center_on_mobile');
        }
        if (this.props.image_style == "flip_image" || this.props.image_style == "flip_image_dmach") {
            wrapperClass += ('flip-image-thumbnail');
        }

        return (
            <div className={`${wrapperClass}`}>
                <div className="de_temp_products" dangerouslySetInnerHTML={createThumbnailMarkup()} />
            </div>
        );
    }
}

export default de_filter_thumbnail_code_mach;
