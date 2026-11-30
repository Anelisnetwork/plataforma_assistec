import React, { Component } from 'react';
// Internal Dependencies
import './style.css';
// External Dependencies


class de_mach_archive_loop_code extends Component {

    static slug = 'et_pb_de_mach_archive_loop';

    // constructor(props) {
    //     super(props);
    // }

    // componentDidMount() {


    // }

    // componentDidUpdate(prevProps) {


    // }

    static css(props) {
        var css = [];

        const api = window.ET_Builder.API,
            accentColor = window.ETBuilderBackend.etBuilderAccentColor,
            utils = api.Utils;

        return css;
    }

    render() {

        const utils = window.ET_Builder.API.Utils;

        let createLoopMarkup = () => {
            return { __html: this.props.__getarchiveloop };
        }

        let wrapperClass = 'et_pb_module';

        return (
            <div className={wrapperClass}>
                <div dangerouslySetInnerHTML={createLoopMarkup()} >
                </div>
            </div>
        );
    }
}

export default de_mach_archive_loop_code;            