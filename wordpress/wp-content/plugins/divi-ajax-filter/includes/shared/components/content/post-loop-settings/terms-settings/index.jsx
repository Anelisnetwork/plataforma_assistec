import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';
import { set } from "lodash";

import {siteApiUrl} from "../../../../helpers";

const {
  SelectContainer,
  CheckboxesContainer,
  ToggleContainer,
  TextContainer,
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

export const TermsSettings = ({ attrs, ifActiveTabIs, defaultSettingsAttrs, categories, tags, taxonomies, checkSelectVisible, acfFields,checkToggleVisible }) => {
    
    const isWooActive = window.d5_filter_ajax_object?.isWooActive || window.DAF_API?.isWooActive || false;
    
    const [selectedTaxonomy, setSelectedTaxonomy] = useState('none');
    const [taxonomyTerms, setTaxonomyTerms] = useState([]);
    const [isLoading, setIsLoading] = useState(false);
    const [brandTerms, setBrandTerms] = useState([]);
    const [isBrandLoading, setIsBrandLoading] = useState(false);
    
    useEffect(() => {
        const tax = attrs?.post?.advanced?.includeTaxonomyName?.desktop?.value;
        if (!tax || tax === 'none') {
            setSelectedTaxonomy('none');
            setTaxonomyTerms([]);
            return;
        }
        setSelectedTaxonomy(tax);
    }, [attrs?.post?.advanced?.includeTaxonomyName?.desktop?.value]);

    useEffect(() => {
        if (selectedTaxonomy && selectedTaxonomy !== 'none') {
            setIsLoading(true);
            const url = siteApiUrl('divi-ajax-filter/v1/get-taxonomy-terms', {dynamicData: selectedTaxonomy});

            fetch(url, { 
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
                }
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    setTaxonomyTerms(data);
                    setIsLoading(false);
                })
                .catch(error => {
                    console.error(`Error fetching Taxonomy Terms:`, error);
                    setTaxonomyTerms([]);
                    setIsLoading(false);
                });
        }
    }, [selectedTaxonomy]);

    useEffect(() => {
        const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
        const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
        
        if (isProduct) {
            setIsBrandLoading(true);
            const url = siteApiUrl('divi-ajax-filter/v1/get-taxonomy-terms', {dynamicData: 'product_brand'});

            fetch(url, { 
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
                }
            })
                .then(response => response.json())
                .then(data => {
                    setBrandTerms(data);
                    setIsBrandLoading(false);
                })
                .catch(error => {
                    console.error(`Error fetching Brand Terms:`, error);
                    setBrandTerms({ error: { label: `Failed to load Brand Terms` } });
                    setIsBrandLoading(false);
                });
        }
    }, [attrs?.post?.advanced?.type?.desktop?.value]);
    const TabIntro = () => {  
        return (
            <div className="de-plain-textfield">
                <p>Select which categories, tags, or taxonomies to display in the loop. Useful for filtering content based on specific criteria.</p>
            </div>
        );  
    };

    return (
        <>
            <FieldContainer 
                label={__("Terms", "divi-ajax-filter")}
                attrName="termsIntro"
                visible={ifActiveTabIs('terms')}
                >
            <TabIntro />
            </FieldContainer>

            <FieldContainer
                label={__("Include Categories", "divi-ajax-filter")}
                description={__("Select the categories you want to include in the loop.", "divi-ajax-filter")}
                attrName="post.advanced.includeCategories"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeCategories}
                visible={ifActiveTabIs('terms')}
            >
                <CheckboxesContainer
                    options={categories}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Include Tags", "divi-ajax-filter")}
                description={__("Select the tags you want to include in the loop.", "divi-ajax-filter")}
                attrName="post.advanced.includeTags"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeTags}
                visible={ifActiveTabIs('terms')}
            >
                <CheckboxesContainer
                    options={tags}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Brand Filter", "divi-ajax-filter")}
                description={__("Select the product brands you want to include in the loop.", "divi-ajax-filter")}
                attrName="post.advanced.brandFilter"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.brandFilter}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;
                    const selectedPostTypes = attrs?.post?.advanced?.type?.desktop?.value || [];
                    const isProduct = selectedPostTypes.includes('product') || selectedPostTypes.includes('product_variation');
                    const showTabs = ifActiveTabIs('terms');
                    return isProduct && showTabs;
                }}
            >
                <CheckboxesContainer
                    options={isBrandLoading ? [{ label: 'Loading...', value: 'loading' }] : brandTerms}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Include Taxonomies", "divi-ajax-filter")}
                description={__("Select the taxonomies you want to include in the loop.", "divi-ajax-filter")}
                attrName="post.advanced.includeTaxonomyName"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeTaxonomyName}
                visible={ifActiveTabIs('terms')}
            >
                <SelectContainer
                    options={taxonomies}
                />

            </FieldContainer>

            <FieldContainer
                label={__("Include Taxonomy Terms", "divi-ajax-filter")}
                description={__("Select the taxonomy terms you want to include in the loop.", "divi-ajax-filter")}
                attrName="post.advanced.includeTaxonomyTerm"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeTaxonomyTerm}
                visible={() => {
                    const checkTaxonomyChosen = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.includeTaxonomyName', 'none', true);

                    const showTabs = ifActiveTabIs('terms');

                    return !checkTaxonomyChosen && showTabs;

                }}
                >
                    <CheckboxesContainer
                    options={isLoading ? [{ label: 'Loading...', value: 'loading' }] : taxonomyTerms}
                    />
            
            </FieldContainer>

            <FieldContainer
                label={__("Use AND Logic", "divi-ajax-filter")}
                description={__("When enabled, posts must match ALL selected terms instead of ANY term.", "divi-ajax-filter")}
                attrName="post.advanced.includeTermsAndLogic"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeTermsAndLogic}
                visible={ifActiveTabIs('terms')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Include ACF Field", "divi-ajax-filter")}
            description={__("Select the ACF field you want to include in the loop.", "divi-ajax-filter")}
            attrName="post.advanced.includeACFName"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeACFName}
            visible={ifActiveTabIs('terms')}
            >
            <SelectContainer
                options={acfFields}
            />
            </FieldContainer>

            <FieldContainer
            label={__("Include ACF Value", "divi-ajax-filter")}
            description={__("Select the ACF value you want to include in the loop.", "divi-ajax-filter")}
            attrName="post.advanced.includeACFValue"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.includeACFValue}
            visible={() => {
                const checkACFChosen = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.includeACFName', 'none', true);
                const showTabs = ifActiveTabIs('terms');

                return !checkACFChosen && showTabs;
            }}
            >
                <TextContainer />
            </FieldContainer>
        </>
    );
};
