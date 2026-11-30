import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';

const {
    GroupContainer,
} = window?.divi?.modal;

const {
    FieldContainer
} = window?.divi?.module;

const {
    ColorPickerContainer,
    SelectContainer,
} = window?.divi?.fieldLibrary;

export default function LoopArchivePreloaderSettings({defaultSettingsAttrs}){
    
    return (
        <React.Fragment>
            <GroupContainer id="loopArchivePreloaderSettings" title={__("Preloader Setting", "divi-ajax-filter")}>
                <FieldContainer
                    label={__("Filter/Infinite Scroll Icon Animation", "divi-ajax-filter")}
                    description={__('Choose the animation style for when loading the posts', "divi-ajax-filter")}
                    attrName="preloader.advanced.animation"
                    defaultAttr={defaultSettingsAttrs?.preloader?.advanced?.animation}
                    >
                    <SelectContainer
                        options={{
                            'load-1': { label: __("Three Lines Vertical", "divi-ajax-filter")},
                            'load-2': { label: __("Three Lines Horizontal", "divi-ajax-filter")},
                            'load-3': { label: __("Three Dots Bouncing", "divi-ajax-filter")},
                            'load-4': { label: __("Donut", "divi-ajax-filter")},
                            'load-5': { label: __("Donut Multiple", "divi-ajax-filter")},
                            'load-6': { label: __("Ripple", "divi-ajax-filter")},
                            
                        }}
                    />
                </FieldContainer>
                <FieldContainer
                    label={__("Ajax Filter Animation Icon Color", "divi-ajax-filter")}
                    description={__("Define the color of the animation you choose above.", "divi-ajax-filter")}
                    attrName="preloader.advanced.color"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Ajax Filter Background Color", "divi-ajax-filter")}
                    description={__("Define the color of the background when it is loading.", "divi-ajax-filter")}
                    attrName="preloader.advanced.background"
                >
                    <ColorPickerContainer />
                </FieldContainer>

            </GroupContainer>
        </React.Fragment>
    )
}