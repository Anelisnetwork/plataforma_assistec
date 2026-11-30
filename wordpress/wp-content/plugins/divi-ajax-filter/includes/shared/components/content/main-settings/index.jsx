// initalise
import React, { useEffect, useState, useRef, useCallback } from "react";
import { __, sprintf } from '@wordpress/i18n';
import { useContext } from 'react';

import PostLoopStyleSettings from '../../../../../includes/shared/components/content/post-loop-layout-settings';

const isWooActive = window.d5_filter_ajax_object?.isWooActive;
const isMachineActive = window.d5_filter_ajax_object?.isMachine;

const { useSelect } = window?.divi?.data;
const { moduleContext } = window.divi.contextLibrary;
const { useDispatch } = window?.divi?.data;

const {
  SelectContainer,
  TextContainer,
  ToggleContainer,
  CheckboxesContainer
} = window?.divi?.fieldLibrary;
const {
    FieldContainer,
} = window?.divi?.module;

const nonResponsiveFeatures = {
    hover: false,
    responsive: false,
    sticky: false,
};

const {
  GroupContainer,
} = window?.divi?.modal;


export default function MainSettings({ defaultSettingsAttrs, attrs, checkSelectVisible, checkToggleVisible,postTypes,diviLayoutOptions,loopTemplates,customLoopTemplates,taxonomies }) {
  const { moduleId } = useContext(moduleContext);
    const { editModuleAttribute } = useDispatch('divi/edit-post');
    const currentValue = useSelect(select => 
    select('divi/edit-post').getModuleAttr(moduleId, 'post.advanced.type'), [moduleId]
  );

    // Normalize post type value to always be an array
    const normalizePostType = (value) => {
        if (Array.isArray(value)) {
            return value.filter(Boolean);
        }
        if (typeof value === 'string' && value.trim() !== '') {
            const trimmed = value.trim();
            // If it contains comma or pipe, split it
            if (trimmed.includes(',') || trimmed.includes('|')) {
                return trimmed
                    .split(/[,|]/)
                    .map((item) => item.trim())
                    .filter(Boolean);
            }
            // Single string value - return as array with single element
            return [trimmed];
        }
        return [];
    };

    // Watch attrs and convert string values to arrays
    useEffect(() => {
        if (!moduleId || !editModuleAttribute || !currentValue) {
            return;
        }

        // Check both attrs and currentValue for string values
        const attrsValue = attrs?.post?.advanced?.type?.desktop?.value;
        const storeValue = currentValue?.getIn(['desktop', 'value']);
        
        // If attrs has a string value, convert it
        if (typeof attrsValue === 'string' && attrsValue.trim() !== '') {
            const normalizedValue = normalizePostType(attrsValue);
            const nextValue = currentValue.setIn(['desktop', 'value'], normalizedValue);
            editModuleAttribute({
                id: moduleId,
                attrName: 'post.advanced.type',
                value: nextValue,
            });
            return; // Exit early after updating
        }
        // If store has a string value, convert it
        if (typeof storeValue === 'string' && storeValue.trim() !== '') {
            const normalizedValue = normalizePostType(storeValue);
            const nextValue = currentValue.setIn(['desktop', 'value'], normalizedValue);
            editModuleAttribute({
                id: moduleId,
                attrName: 'post.advanced.type',
                value: nextValue,
            });
            return; // Exit early after updating
        }
    }, [moduleId, editModuleAttribute, currentValue, attrs?.post?.advanced?.type?.desktop?.value]);

    useEffect(() => {
        if (!moduleId || !editModuleAttribute || !currentValue) {
            return;
        }

        const selected = currentValue.getIn(['desktop', 'value']);
        
        // If the value is a string, convert it to an array immediately
        if (typeof selected === 'string' && selected.trim() !== '') {
            const normalizedValue = normalizePostType(selected);
            const nextValue = currentValue.setIn(['desktop', 'value'], normalizedValue);
            editModuleAttribute({
                id: moduleId,
                attrName: 'post.advanced.type',
                value: nextValue,
            });
            return; // Exit early after updating
        }
        
        // If it's already an array, normalize it (filter out falsy values)
        const normalized = normalizePostType(selected || []);

        const isAutoDetect =
            normalized.length === 0 ||
            normalized.every((value) => !value || value === 'auto-detect');

        if (isWooActive && isAutoDetect) {
            const hasProduct = normalized.includes('product');
            if (hasProduct) {
                const nextValue = currentValue.setIn(['desktop', 'value'], ['product']);
                editModuleAttribute({
                    id: moduleId,
                    attrName: 'post.advanced.type',
                    value: nextValue,
                });
            }
        }
    }, [moduleId, editModuleAttribute, currentValue, isWooActive]);
    const handleOnChange = ({ inputValue }) => {
    let updatedList = [...inputValue];

    // Remove auto-detect if any other option is selected
    if (updatedList.includes('auto-detect') && updatedList.length > 1) {
      updatedList = updatedList.filter(item => item !== 'auto-detect');
    }

    // If nothing is selected, add auto-detect
    if (updatedList.length === 0) {
      updatedList = ['auto-detect'];
    }
    editModuleAttribute({
      id: moduleId,
      attrName: 'post.advanced.type', 
      value: currentValue.setIn(['desktop', 'value'], updatedList),
    });
  };

    const getContentNoun = () => {
        const rawSelectedTypes = attrs?.post?.advanced?.type?.desktop?.value || defaultSettingsAttrs?.post?.advanced?.type?.desktop?.value || ['auto-detect'];
        
        // Normalize to always be an array
        const normalizePostTypes = (value) => {
            if (Array.isArray(value)) {
                return value.filter(Boolean);
            }
            if (typeof value === 'string' && value.trim() !== '') {
                const trimmed = value.trim();
                // If it contains comma or pipe, split it
                if (trimmed.includes(',') || trimmed.includes('|')) {
                    return trimmed
                        .split(/[,|]/)
                        .map((item) => item.trim())
                        .filter(Boolean);
                }
                // Single string value - return as array with single element
                return [trimmed];
            }
            return [];
        };
        
        const selectedTypes = normalizePostTypes(rawSelectedTypes);
        
        if (selectedTypes.length === 0 || selectedTypes.length > 1 || selectedTypes.includes('auto-detect')) {
            return __('posts', 'divi-ajax-filter');
        }
        
        const selectedType = selectedTypes[0];
        
        if (selectedType === 'product' || selectedType === 'product_variation') {
            return __('products', 'divi-ajax-filter');
        }
        if (selectedType === 'post') {
            return __('posts', 'divi-ajax-filter');
        }
        
        const postTypeOption = postTypes.find(pt => pt.value === selectedType);
        if (postTypeOption && postTypeOption.label) {
            return postTypeOption.label.toLowerCase();
        }
        
        return __('posts', 'divi-ajax-filter');
    };

    const contentNoun = getContentNoun();
    return (
    <React.Fragment>
        <GroupContainer id="mainContent" title="Main Settings">
        
            <FieldContainer
                label={__("Post Type", "divi-ajax-filter")}
                description={__("Choose the post type/s to display.", "divi-ajax-filter")}
                attrName="post.advanced.type"
                features={nonResponsiveFeatures}
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.type}
                onChange={handleOnChange}
            >
                <CheckboxesContainer
                   
                    options={postTypes}
                />
            </FieldContainer>

            <PostLoopStyleSettings 
            defaultSettingsAttrs={defaultSettingsAttrs}
            attrs={attrs}
            diviLayoutOptions={diviLayoutOptions}
            loopTemplates={loopTemplates}
            customLoopTemplates={customLoopTemplates}
            checkSelectVisible={checkSelectVisible}
            />

            <FieldContainer
            label={__("Main Loop", "divi-ajax-filter")}
            description={__("Choose if you want to make this loop as main loop on the page - the filter will affect this loop as well as get the query from the page.", "divi-ajax-filter")}
            attrName="post.advanced.mainLoop"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.mainLoop}
            >
                <ToggleContainer />

            </FieldContainer>
            <FieldContainer
            label={sprintf(__("Disable %s when term has child terms?", "divi-ajax-filter"), contentNoun)}
            description={__("If you are on a taxonomy term page (category, tag, or custom taxonomy) and the term has child terms, you can disable the content from being shown with this setting.", "divi-ajax-filter")}
            attrName="post.advanced.disableProductsHasCat"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.disableProductsHasCat}
            >
                <ToggleContainer />

            </FieldContainer>
            <FieldContainer
            label={__("Show all posts for current term", "divi-ajax-filter")}
            description={__("Enable this setting to show all posts and custom posts that are associated with the current term. For example, if this setting is enabled on a category page, all posts that have been assigned to that category will be displayed.", "divi-ajax-filter")}
            attrName="post.advanced.includeCurrentTerms"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeCurrentTerms}
            >
                <ToggleContainer />

            </FieldContainer>

            <FieldContainer
            label={__("Group Posts by Taxonomy?", "divi-ajax-filter")}
            description={__("Enable this setting to group posts by taxonomy. For example, it will group posts by category, taxonomy or tag.", "divi-ajax-filter")}
            attrName="post.advanced.groupPosts"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.groupPosts}
            >
                <ToggleContainer />

            </FieldContainer>

            <FieldContainer
            label={__("Grouping Taxonomy", "divi-ajax-filter")}
            description={__("Choose the taxonomy to group the posts by.", "divi-ajax-filter")}
            attrName="post.advanced.groupingTaxonomy"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.groupingTaxonomy}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'post.advanced.groupPosts')} 
            >
                <SelectContainer
                    options={taxonomies}
                />

            </FieldContainer>

            <FieldContainer
            label={__("Show Empty on Load", "divi-ajax-filter")}
            description={__("Enable this setting to show the empty state when the loop is first loaded. It will only show posts when the filter is applied.", "divi-ajax-filter")}
            attrName="post.advanced.showEmptyOnLoad"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.showEmptyOnLoad}
            >
                <ToggleContainer />

            </FieldContainer>

            <FieldContainer
            label={__("No Posts Layout", "divi-ajax-filter")}
            description={__("Choose the layout to display when there are no posts to show.", "divi-ajax-filter")}
            attrName="noResults.advanced.layout"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.noResults?.advanced?.layout}
            >
                <SelectContainer
                    options={diviLayoutOptions}
                />

            </FieldContainer>

            <FieldContainer
            label={__("No Posts Text", "divi-ajax-filter")}
            description={__("Enter the text to display when there are no posts to show (if No Posts Layout is not selected).", "divi-ajax-filter")}
            attrName="noResults.advanced.text"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.noResults?.advanced?.text}
            visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'noResults.advanced.layout', 'none', true)} 
            >
                <TextContainer />

            </FieldContainer>
            { isMachineActive && (
            <FieldContainer
            label={__("Inside Category Loop Layout?", "divi-ajax-filter")}
            description={__("If you are tring to show posts that are inside in the category and this is inside a category module loop layout, enable this.", "divi-ajax-filter")}
            attrName="post.advanced.inCategoryLoop"
            features={nonResponsiveFeatures}
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.inCategoryLoop}
            >
                <ToggleContainer />

            </FieldContainer>
            )}
        </GroupContainer>   
    </React.Fragment>    
  );
}
