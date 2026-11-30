// initalise
import React, { useEffect, useCallback, useRef } from "react";
import { __ } from '@wordpress/i18n';
import { useContext } from 'react';
import { getLoopStyle } from '../../../callbacks/loop-style';

const { useSelect } = window?.divi?.data;
const { moduleContext } = window.divi.contextLibrary;
const { useDispatch } = window?.divi?.data;

const {
  SelectContainer,
  TextContainer,
} = window?.divi?.fieldLibrary;

const {
    FieldContainer: BaseFieldContainer
} = window?.divi?.module;

const nonResponsiveFeatures = {
  hover: false,
  responsive: false,
  sticky: false,
};

const FieldContainer = (props) => (
  <BaseFieldContainer
    {...props}
    features={{ ...nonResponsiveFeatures, ...(props.features || {}) }}
  />
);

export default function PostLoopStyleSettings({ defaultSettingsAttrs, attrs, diviLayoutOptions, loopTemplates, customLoopTemplates, checkSelectVisible }) {
    const { moduleId } = useContext(moduleContext);
    // Track previous checkFilter value to detect changes
    const prevCheckFilter = useRef('');
    // Get dispatch function to update module attributes
    const { editModuleAttribute } = useDispatch('divi/edit-post');
    
    // Watch for changes in the field that controls the options
    const checkFilter = useSelect(
        select => select('divi/edit-post').getModuleAttr(moduleId, 'post.advanced.type'),
        [moduleId] // Dependencies array
    );
    // Get current filterType attribute
    const currentFilterType = useSelect(selectStore => {
        return selectStore('divi/edit-post').getModuleAttr(moduleId, 'loop.advanced.loopTemplates');
    }, [moduleId]);

    // Function to reset filterType when checkFilter changes
    const resetFilterType = useCallback(() => {
        console.log(moduleId);
      if (currentFilterType && moduleId) {
        // Set appropriate default based on new checkFilter value
        let defaultValue;
        if (Array.isArray(checkFilter?.desktop?.value) && checkFilter?.desktop?.value.includes('product')) {
          defaultValue = 'product-default';
        }else{
          defaultValue = 'divi-blog';
        }
        
        editModuleAttribute({
          id: moduleId,
          attrName: 'loop.advanced.loopTemplates', 
          value: currentFilterType.setIn(['desktop', 'value'], defaultValue),
        });
      }
    }, [editModuleAttribute, moduleId, currentFilterType, checkFilter, loopTemplates]);
    // Watch for checkFilter changes and reset filterType
    useEffect(() => {
    // Reset on initial load or when checkFilter actually changes
    if (checkFilter?.desktop?.value && moduleId) {
      // On initial load (no previous value), reset immediately
      if (!prevCheckFilter.current?.desktop?.value) {
        resetFilterType();
      } else {
        // On subsequent changes, compare arrays
        const prevArr = prevCheckFilter.current.desktop.value;
        const currArr = checkFilter.desktop.value;
        // Check if arrays are same length and same items
        const isSame =
          Array.isArray(prevArr) &&
          Array.isArray(currArr) &&
          prevArr.length === currArr.length &&
          prevArr.every((val, index) => val === currArr[index]);
        if (!isSame) {
          resetFilterType();
        }
      }
    }
    // Update previous value reference
    prevCheckFilter.current = checkFilter;
    }, [checkFilter, moduleId, resetFilterType]);
  return (
    <React.Fragment>
            <FieldContainer
                label={__("Loop Style", "divi-ajax-filter")}
                description={__("Choose the style of the loop.", "divi-ajax-filter")}
                attrName="loop.advanced.loopStyle"
                defaultAttr={defaultSettingsAttrs?.loop?.advanced?.loopStyle}
            >
                <SelectContainer 
                    options={{
                        on: { label: __("Loop Templates", "divi-ajax-filter") },
                        off: { label: __("Custom Layout", "divi-ajax-filter")},
                        shortcode: { label: __("Shortcode", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Loop Templates", "divi-ajax-filter")}
                description={__("Choose the loop template you want to use.", "divi-ajax-filter")}
                attrName="loop.advanced.loopTemplates"
                isSynced={true}
                defaultAttr={defaultSettingsAttrs?.loop?.advanced?.loopTemplates}
                visible={({ attrs }) => getLoopStyle(attrs, defaultSettingsAttrs) === 'on'} 
            >
                <SelectContainer 
                    options={loopTemplates}
                    key={checkFilter}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Custom Template", "divi-ajax-filter")}
            description={__("Choose the custom template you want to use.", "divi-ajax-filter")}
            attrName="loop.advanced.loopTemplatesCustom"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.loopTemplatesCustom}
            visible={({ attrs }) => {
                const loopStyle = getLoopStyle(attrs, defaultSettingsAttrs);
                const loopTemplate = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'custom-template', true);

                return loopStyle === 'on' && loopTemplate;
            }}
            >
                <SelectContainer 
                    options={customLoopTemplates}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Shortcode Name", "divi-ajax-filter")}
            description={__("Enter the shortcode name you want to use (without the square brackets).", "divi-ajax-filter")}
            attrName="loop.advanced.shortcodeName"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.shortcodeName}
            visible={({ attrs }) => getLoopStyle(attrs, defaultSettingsAttrs) === 'shortcode'}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Loop Layout", "divi-ajax-filter")}
            description={__("Choose the layout you want to use.", "divi-ajax-filter")}
            attrName="loop.advanced.loopLayout"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.loopLayout}
            visible={({ attrs }) => getLoopStyle(attrs, defaultSettingsAttrs) === 'off'}
            >
                <SelectContainer 
                    options={diviLayoutOptions}
                />

            </FieldContainer>

        </React.Fragment>    
  );
}
