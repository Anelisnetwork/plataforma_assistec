import React, { useState, useEffect } from 'react';
import { __ } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

// Global cache for authors
let cachedAuthors = null;

const {
    SelectContainer,
    TextContainer,
    ToggleContainer,
    CheckboxesContainer,
} = window?.divi?.fieldLibrary;

const {
    FieldContainer: BaseFieldContainer,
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

export const GeneralSettings = ({ ifActiveTabIs, defaultSettingsAttrs, checkSelectVisible, checkToggleVisible, acfFields, taxonomiesCheckbox, savedTypesCheckbox, selectedPostTypes }) => {
    const isWooActive = window.d5_filter_ajax_object?.isWooActive || window.DAF_API?.isWooActive || false;

    const [authorOptions, setAuthorOptions] = useState([]);
    const [authorsLoading, setAuthorsLoading] = useState(true);

    useEffect(() => {
        if (cachedAuthors) {
            setAuthorOptions(cachedAuthors);
            setAuthorsLoading(false);
            return;
        }
        setAuthorsLoading(true);
    apiFetch({ 
        path: 'divi-ajax-filter/v1/get-authors',
        credentials: 'include' // Ensure cookies are sent
    })
            .then(data => {
                setAuthorOptions(data);
                cachedAuthors = data;
                setAuthorsLoading(false);
            })
            .catch(error => {
                setAuthorsLoading(false);
                setAuthorOptions([]);
            });
    }, []);
  
  const statusOptions = {
    publish: { label: __("Published", "divi-ajax-filter") },
    pending: { label: __("Pending", "divi-ajax-filter") },
    draft: { label: __("Draft", "divi-ajax-filter") },
    private: { label: __("Private", "divi-ajax-filter") },
    future: { label: __("Future", "divi-ajax-filter") },
};

    // Add "inherit" conditionally
    if (selectedPostTypes && selectedPostTypes.includes("attachment")) {
        statusOptions.inherit = { label: __("Inherit", "divi-ajax-filter") };
    }

    return (
        <>
            <FieldContainer
                label={__('Post Status', 'divi-ajax-filter')}
                description={__('Choose the post status you want to display.', 'divi-ajax-filter')}
                attrName="post.advanced.status"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.status}
                visible={ifActiveTabIs('general')}
            >
                <SelectContainer 
                    options={statusOptions}
                />
            </FieldContainer>
            <FieldContainer
                label={__('Query Filters', 'divi-ajax-filter')}
                description={__('Choose whether this module should respect global WordPress query filters.', 'divi-ajax-filter')}
                attrName="post.advanced.suppressFilters"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.suppressFilters}
                visible={ifActiveTabIs('general')}
            >
                <SelectContainer 
                    options={{
                        auto: { label: __("Default", "divi-ajax-filter") },
                        ignore: { label:  __("Ignore", "divi-ajax-filter")}
                    }}
                />
            </FieldContainer>
            <FieldContainer
                label={__('Include Current Post', 'divi-ajax-filter')}
                description={__('Include the current post in the loop.', 'divi-ajax-filter')}
                attrName="post.advanced.includeCurrentPost"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeCurrentPost}
                visible={ifActiveTabIs('general')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Post Count', 'divi-ajax-filter')}
                description={__('Choose the number of posts to display.', 'divi-ajax-filter')}
                attrName="post.advanced.count"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.count}
                visible={ifActiveTabIs('general')}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Stock Status', 'divi-ajax-filter')}
                description={__('Select the stock status of the product.', 'divi-ajax-filter')}
                attrName="post.advanced.stockStatus"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.stockStatus}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <SelectContainer
                    options={{
                        '': { label: __("Please Select", "divi-ajax-filter") },
                        instock: { label: __("In Stock", "divi-ajax-filter") },
                        outofstock: { label: __("Out of Stock", "divi-ajax-filter") },
                        onbackorder: { label: __("On Backorder", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Product Type', 'divi-ajax-filter')}
                description={__('Filter by WooCommerce product type.', 'divi-ajax-filter')}
                attrName="post.advanced.productType"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.productType}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <SelectContainer
                    options={{
                        all: { label: __("All", "divi-ajax-filter") },
                        simple: { label: __("Simple", "divi-ajax-filter") },
                        variable: { label: __("Variable", "divi-ajax-filter") },
                        grouped: { label: __("Grouped", "divi-ajax-filter") },
                        external: { label: __("External", "divi-ajax-filter") },
                        virtual: { label: __("Virtual", "divi-ajax-filter") },
                        downloadable: { label: __("Downloadable", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Filter by Authors', 'divi-ajax-filter')}
                description={authorsLoading ? __('Loading authors...', 'divi-ajax-filter') : __('Select specific authors to filter posts. Leave empty to show posts from all authors.', 'divi-ajax-filter')}
                attrName="post.advanced.authorFilter"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.authorFilter}
                visible={ifActiveTabIs('general')}
            >
                {authorsLoading ? (
                    <div style={{ padding: '10px', color: '#666', fontStyle: 'italic' }}>
                        {__('Loading authors...', 'divi-ajax-filter')}
                    </div>
                ) : (
                    <CheckboxesContainer
                        options={authorOptions}
                    />
                )}
            </FieldContainer>

            <FieldContainer
                label={__('Show Only On Sale Products', 'divi-ajax-filter')}
                description={__('Display only products that are currently on sale.', 'divi-ajax-filter')}
                attrName="post.advanced.onSaleToggle"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.onSaleToggle}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Show Only Featured Products', 'divi-ajax-filter')}
                description={__('Display only products marked as featured.', 'divi-ajax-filter')}
                attrName="post.advanced.featuredProductsOnly"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.featuredProductsOnly}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Recently Purchased', 'divi-ajax-filter')}
                description={__('Show only products purchased in the last N days.', 'divi-ajax-filter')}
                attrName="post.advanced.recentlyPurchased"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.recentlyPurchased}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Days', 'divi-ajax-filter')}
                description={__('Number of days to look back for purchases.', 'divi-ajax-filter')}
                attrName="post.advanced.recentlyPurchasedDays"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.recentlyPurchasedDays}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    const showRecentlyPurchased = typeof checkToggleVisible === 'function'
                        ? checkToggleVisible(attrs, defaultSettingsAttrs, 'post.advanced.recentlyPurchased')
                        : (attrs?.post?.advanced?.recentlyPurchased?.desktop?.value);
                    return isProduct && showRecentlyPurchased && showTabs;
                }}
            >
                <TextContainer />
            </FieldContainer>

             <FieldContainer
                label={__('Minimum Rating', 'divi-ajax-filter')}
                description={__('Show products with at least this rating.', 'divi-ajax-filter')}
                attrName="post.advanced.ratingMin"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.ratingMin}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <SelectContainer
                    options={{
                        all: { label: __("All Ratings", "divi-ajax-filter") },
                        '2': { label: __("2★ and above", "divi-ajax-filter") },
                        '3': { label: __("3★ and above", "divi-ajax-filter") },
                        '4': { label: __("4★ and above", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Min Price', 'divi-ajax-filter')}
                description={__('Filter products with price greater than or equal to this value. Leave empty for no minimum.', 'divi-ajax-filter')}
                attrName="post.advanced.priceRangeMin"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.priceRangeMin}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <TextContainer type="number" />
            </FieldContainer>

            <FieldContainer
                label={__('Max Price', 'divi-ajax-filter')}
                description={__('Filter products with price less than or equal to this value. Leave empty for no maximum.', 'divi-ajax-filter')}
                attrName="post.advanced.priceRangeMax"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.priceRangeMax}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('general');
                    return isProduct && showTabs;
                }}
            >
                <TextContainer type="number" />
            </FieldContainer>

            <FieldContainer
                label={__('Offset', 'divi-ajax-filter')}
                description={__('Choose the number of posts to offset.', 'divi-ajax-filter')}
                attrName="post.advanced.offset"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.offset}
                visible={ifActiveTabIs('general')}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Relationship Type', 'divi-ajax-filter')}
                description={__('Choose how posts should be related to the current post.', 'divi-ajax-filter')}
                attrName="post.advanced.displayType"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.displayType}
                visible={ifActiveTabIs('general')}
            >
                <SelectContainer 
                    options={{
                        default: { label: __("None", "divi-ajax-filter") },
                        categories: { label: __("Categories", "divi-ajax-filter") },
                        tags: { label: __("Tags", "divi-ajax-filter") },
                        custom_taxonomy: { label: __("Custom Taxonomy", "divi-ajax-filter") },
                        post_object: { label: __("Post Object / Relationship", "divi-ajax-filter")},
                        acf_field: { label: __("ACF Field Match", "divi-ajax-filter") },
                        users_posts: { label: __("Current User's Posts", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>
            
            {/* Post Object / Relationship Settings */}

            <FieldContainer
                label={__('Direction', 'divi-ajax-filter')}
                description={__('Choose the relationship direction. Forward shows posts selected in this post. Reverse shows posts that link to this post.', 'divi-ajax-filter')}
                attrName="post.advanced.relationshipDirection"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.relationshipDirection}
                visible={({ attrs }) => {
                    const isPostObject = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.displayType', 'post_object', true);
                    const showTabs = ifActiveTabIs('general');
                    return isPostObject && showTabs;
                }}
            >
                <SelectContainer
                    options={{
                        forward: { label: __("From this post (forward)", "divi-ajax-filter") },
                        reverse: { label: __("To this post (reverse)", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Source ACF Field', 'divi-ajax-filter')}
                description={__('Select the ACF post object or relationship field.', 'divi-ajax-filter')}
                attrName="post.advanced.relatedPostObject"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.relatedPostObject}
                visible={({ attrs }) => {
                    const isPostObject = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.displayType', 'post_object', true);
                    const isForward = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.relationshipDirection', 'forward', true);
                    const showTabs = ifActiveTabIs('general');
                    return isPostObject && isForward && showTabs;
                }}
            >
                <SelectContainer
                    options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Source ACF Field', 'divi-ajax-filter')}
                description={__('Select the ACF post object or relationship field.', 'divi-ajax-filter')}
                attrName="post.advanced.linkedPostACF"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.linkedPostACF}
                visible={({ attrs }) => {
                    const isPostObject = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.displayType', 'post_object', true);
                    const isReverse = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.relationshipDirection', 'reverse', true);
                    const showTabs = ifActiveTabIs('general');
                    return isPostObject && isReverse && showTabs;
                }}
            >
                <SelectContainer
                    options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Selection Mode', 'divi-ajax-filter')}
                description={__('Choose whether to show the specific selected posts or find others that share the same selections.', 'divi-ajax-filter')}
                attrName="post.advanced.specificPostObject"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.specificPostObject}
                visible={({ attrs }) => {
                    const isPostObject = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.displayType', 'post_object', true);
                    const isForward = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.relationshipDirection', 'forward', true);
                    const showTabs = ifActiveTabIs('general');
                    return isPostObject && isForward && showTabs;
                }}
            >
                <SelectContainer
                    options={{
                        on: { label: __("Specific", "divi-ajax-filter") },
                        off: { label: __("Related", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>
            
            {/* Custom Taxonomy Settings */}

            <FieldContainer
                label={__('Taxonomy Name', 'divi-ajax-filter')}
                description={__('Choose the taxonomy that you want to show related posts from.', 'divi-ajax-filter')}
                attrName="post.advanced.relatedTaxonomy"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.relatedTaxonomy}
                visible={({ attrs }) => {
                    const isCustomTaxonomy = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.displayType', 'custom_taxonomy', true);
                    const showTabs = ifActiveTabIs('general');
                    return isCustomTaxonomy && showTabs;
                }}
            >
                <CheckboxesContainer
                    options={taxonomiesCheckbox}
                />
            </FieldContainer>

            
            {/* ACF Field Match Settings */}

            <FieldContainer
                label={__('ACF Field Name', 'divi-ajax-filter')}
                description={__('Choose the ACF field to match for finding related posts.', 'divi-ajax-filter')}
                attrName="post.advanced.relatedACF"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.relatedACF}
                visible={({ attrs }) => {

                    const isACFField = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.displayType', 'acf_field');
                    const showTabs = ifActiveTabIs('general');

                    // Return true if both fields satisfy conditions
                    return isACFField && showTabs;
                    
                } 
                }  
            >
                <SelectContainer 
                    options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Sticky Posts', 'divi-ajax-filter')}
                description={__('Choose how sticky posts behave in this loop', 'divi-ajax-filter')}
                attrName="post.advanced.stickyPostsBehavior"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.stickyPostsBehavior}
                visible={ifActiveTabIs('general')}
            >
                <SelectContainer
                    options={{
                        include_normally: { label: __("Include normally (default)", "divi-ajax-filter") },
                        include_no_pin: { label: __("Include, but don't pin to top", "divi-ajax-filter") },
                        exclude_completely: { label: __("Exclude completely", "divi-ajax-filter") },
                        only_sticky: { label: __("Show only sticky posts", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>
        </>
    );
};
