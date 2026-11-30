import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';
import {siteApiUrl} from "../../../../helpers";
import { GetSettingsValue }  from '../../../../../shared/callbacks/get-settings-value';

const {
  SelectContainer,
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

export const OnLoadTermsSettings = ({ attrs, ifActiveTabIs, defaultSettingsAttrs, categories, tags, taxonomies,checkSelectVisible }) => {
    
    const [selectedTaxonomy, setSelectedTaxonomy] = useState('none');
    const [taxonomyTerms, setTaxonomyTerms] = useState([]);
    const [isLoading, setIsLoading] = useState(false);
    const onloadTaxonomyName = GetSettingsValue("post.advanced.onloadTaxonomyName.desktop.value", attrs, defaultSettingsAttrs);
    useEffect(() => {
        setSelectedTaxonomy(onloadTaxonomyName);
    }, [onloadTaxonomyName]);

    useEffect(() => {
        if (selectedTaxonomy) {
            if (selectedTaxonomy !== 'none') {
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
                    setTaxonomyTerms({ error: { label: `Failed to load Taxonomy Terms` } });
                    setIsLoading(false);
                });
            }
        }
    }, [selectedTaxonomy]);
    
    const TabIntro = () => {  
        return (
            <div className="de-plain-textfield">
                <>Select which categories, tags, or taxonomies to include <u>on page load only</u>, they will not be taken into account when filtering content.</>
            </div>
        );  
    };

    return (
        <>
            <FieldContainer 
                label={__("Terms On Load", "divi-ajax-filter")  }
                attrName="termsOnLoadIntro"
                visible={ifActiveTabIs('termsOnLoad')}
                >
            <TabIntro />
            </FieldContainer>

            <FieldContainer
                label={__("On Load Categories", "divi-ajax-filter")}
                description={__("Select the categories you want to include in the loop on page load only.", "divi-ajax-filter")}
                attrName="post.advanced.onloadCategories"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.onloadCategories}
                visible={ifActiveTabIs('termsOnLoad')}
            >
                <CheckboxesContainer
                    options={categories}
                />
            </FieldContainer>

            <FieldContainer
                label={__("On Load Tags", "divi-ajax-filter")}
                description={__("Select the tags you want to include in the loop on page load only.", "divi-ajax-filter")}
                attrName="post.advanced.onloadTags"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.onloadTags}
                visible={ifActiveTabIs('termsOnLoad')}
            >
                <CheckboxesContainer
                    options={tags}
                />
            </FieldContainer>

            <FieldContainer
                label={__("On Load Taxonomies", "divi-ajax-filter")}
                description={__("Select the taxonomies you want to include in the loop on page load only.", "divi-ajax-filter")}
                attrName="post.advanced.onloadTaxonomyName"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.onloadTaxonomyName}
                visible={ifActiveTabIs('termsOnLoad')}
               
                >
                <SelectContainer
                    options={taxonomies}
                />
            </FieldContainer>

            <FieldContainer
                label={__("On Load Taxonomy Terms", "divi-ajax-filter")}
                description={__("Select the terms you want to include in the loop on page load only.", "divi-ajax-filter")}
                attrName="post.advanced.onloadTaxonomyTerm"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.onloadTaxonomyTerm}
                visible={ifActiveTabIs('termsOnLoad')}
                visible={({ attrs }) => {
                    const onloadTaxonomyName = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.onloadTaxonomyName', 'none', true);
                    const showTabs = ifActiveTabIs('termsOnLoad');
                    // Return true if both fields satisfy conditions
                    return !onloadTaxonomyName && showTabs;
                }}
                >
                <CheckboxesContainer
                    options={isLoading ? [{ label: 'Loading...', value: 'loading' }] : taxonomyTerms}
                    />
            </FieldContainer>

        </>
    );
};
