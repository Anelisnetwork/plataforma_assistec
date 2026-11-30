import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';
import {siteApiUrl} from "../../../../helpers";

const {
} = window?.divi?.modal;

const {
  CheckboxesContainer,
  ToggleContainer
} = window?.divi?.fieldLibrary;

const {
    FieldContainer: BaseFieldContainer,
} = window?.divi?.module;

const defaultProducts = [
    {
        label: 'Loading Products...',
        value: 'loading',
    }
];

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

export const ExcludeTermsSettings = ({ ifActiveTabIs, defaultSettingsAttrs, categories, tags, taxonomies, checkCheckboxVisible }) => {    
    
    const isWooActive = window.d5_filter_ajax_object?.isWooActive || window.DAF_API?.isWooActive || false;
    
    const [products, setProducts] = useState(defaultProducts);
    const [fetchedProducts, setFetchedProducts] = useState(false);

    useEffect(() => {
        if (products && !fetchedProducts) {
            if (products !== 'none') {
            const url = siteApiUrl('divi-ajax-filter/v1/get-products');

            fetch(url, { 
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
                }
            })
                .then(response => response.json())
                .then(data => {
                    setProducts(data);
                    setFetchedProducts(true);
                })
                .catch(error => {
                    console.error(`Error fetching Products:`, error);
                    setProducts({ error: { label: `Failed to load Products` } });
                });
            }
        }

    }, [products]);

    const TabIntro = () => {  
        return (
            <div className="de-plain-textfield">
                <p>Select which categories, tags, or taxonomies to exclude in the loop.</p>
            </div>
        );  
    };

    return (
        <>
            <FieldContainer 
                label={__("Exclude Terms", "divi-ajax-filter")}
                attrName="excludeTermsIntro"
                visible={ifActiveTabIs('excludeTerms')}
                >
            <TabIntro />
            </FieldContainer>

            <FieldContainer
                label={__("Exclude Categories", "divi-ajax-filter")}
                description={__("Select the categories you want to exclude from the loop.", "divi-ajax-filter")}
                attrName="post.advanced.excludeCategories"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.excludeCategories}
                visible={ifActiveTabIs('excludeTerms')}
                >
                <CheckboxesContainer
                    options={categories}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Exclude Tags", "divi-ajax-filter")}
                description={__("Select the tags you want to exclude from the loop.", "divi-ajax-filter")}
                attrName="post.advanced.excludeTags"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.excludeTags}
                visible={ifActiveTabIs('excludeTerms')}
                >
                <CheckboxesContainer
                    options={tags}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Use AND Logic", "divi-ajax-filter")}
                description={__("When enabled, posts must NOT match ALL selected terms (stricter exclusion).", "divi-ajax-filter")}
                attrName="post.advanced.excludeTermsAndLogic"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.excludeTermsAndLogic}
                visible={ifActiveTabIs('excludeTerms')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
                label={__("Exclude Products", "divi-ajax-filter")}
                description={__("Select the products you want to exclude from the loop.", "divi-ajax-filter")}
                attrName="post.advanced.excludeProducts"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.excludeProducts}
                visible={({ attrs }) => {
                    if (!isWooActive) return false;

                    const checkPostType = checkCheckboxVisible(attrs, defaultSettingsAttrs, 'post.advanced.type', 'product');
                    const showTabs = ifActiveTabIs('excludeTerms');

                    // Return true if both fields satisfy conditions
                    return checkPostType && showTabs;
                    
                } 
                }
                >
                <CheckboxesContainer
                    options={products}
                />
            </FieldContainer>

        </>
    );
};
