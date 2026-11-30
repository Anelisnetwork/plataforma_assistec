// initalise
import React, { useEffect, useState } from 'react';
import { __ } from '@wordpress/i18n';

const {
    ToggleContainer,
    RangeContainer,
    ColorPickerContainer,
    IconPickerContainer,
} = window?.divi?.fieldLibrary;
const {
    FieldContainer,
    ModuleFields,
    FontGroup,
    BoxShadowGroup,
    SpacingGroup,
    BorderGroup,
} = window?.divi?.module;

const { GroupContainer } = window?.divi?.modal;

export default function LoopTemplateDesignSettings({
    defaultSettingsAttrs,
    checkSelectVisible,
    checkToggleVisible,
    attrs,
}) {
    const [activeTab, setActiveTab] = React.useState('general');
    const bgImageLoop = checkSelectVisible(
        attrs,
        defaultSettingsAttrs,
        'loop.advanced.loopTemplates',
        'image-background',
        true
    );
    const productLoop = checkSelectVisible(
        attrs,
        defaultSettingsAttrs,
        'loop.advanced.loopTemplates',
        'product-default',
        true
    );
    const blogLoop = checkSelectVisible(
        attrs,
        defaultSettingsAttrs,
        'loop.advanced.loopTemplates',
        'divi-blog,minimal-list',
        true
    );
    const tabOptions = {
        general: {
            label: __('General', 'divi-ajax-filter'),
        },
    };
    if (blogLoop) {
        tabOptions.blog = {
            label: __('Blog', 'divi-ajax-filter'),
        };
    }
    if (bgImageLoop) {
        tabOptions.imageBackground = {
            label: __('Image Background', 'divi-ajax-filter'),
        };
    }
    if (productLoop) {
        tabOptions.products = {
            label: __('Products', 'divi-ajax-filter'),
        };
    }
    /**
     * Set the active tab.
     */
    const handleActiveTab = ({ event }) => {
        // get tab value
        const tabValue = event.target.dataset.name;
        // set active tab
        setActiveTab(tabValue);
    };

    /**
     * Check the active tab.
     */
    const ifActiveTabIs = (tab) => {
        return activeTab === tab;
    };

    const loopTemplateDesignTabs = {
        loopTemplateDesignTabs: {
            groupName: 'loopTemplateDesignTabs',
            container: false,
            render: true,
            priority: 10,
            component: {
                type: 'field',
                name: 'divi/button-options',
                props: {
                    name: 'loopTemplateDesignTabs',
                    options: tabOptions,
                    value: activeTab,
                    showLabel: true,
                    tabUi: true,
                    onChange: ({ event }) => {
                        handleActiveTab({ event });
                    },
                },
            },
        },
    };

    return (
        <React.Fragment>
            <GroupContainer
                id='loopTemplateDesign'
                title='Loop Template Settings'
            >
                <ModuleFields fields={loopTemplateDesignTabs} />
                {/* Products */}
                <FieldContainer
                    label={__('Sale Badge Color', 'divi-ajax-filter')}
                    description={__(
                        'Set the color for the sale badge.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.saleBadgeColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.saleBadgeColor
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                >
                    <ColorPickerContainer />
                </FieldContainer>
                <FieldContainer
                    label={__('Rating Stars Color', 'divi-ajax-filter')}
                    description={__(
                        'Set the color for the rating stars.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.ratingStarColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.ratingStarColor
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                >
                    <ColorPickerContainer />
                </FieldContainer>
                <FieldContainer
                    label={__('Icon Color', 'divi-ajax-filter')}
                    description={__('', 'divi-ajax-filter')}
                    attrName='loopTemplates.advanced.iconHoverColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.iconHoverColor
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        const enableOverlay = checkToggleVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loopTemplates.advanced.enableOverlay'
                        );
                        return (
                            ifActiveTabIs('products') &&
                            loopTemplate &&
                            enableOverlay
                        );
                    }}
                >
                    <ColorPickerContainer />
                </FieldContainer>
                <FieldContainer
                    label={__('Overlay Color', 'divi-ajax-filter')}
                    description={__('', 'divi-ajax-filter')}
                    attrName='loopTemplates.advanced.hoverOverlayColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.hoverOverlayColor
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        const enableOverlay = checkToggleVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loopTemplates.advanced.enableOverlay'
                        );
                        return (
                            ifActiveTabIs('products') &&
                            loopTemplate &&
                            enableOverlay
                        );
                    }}
                >
                    <ColorPickerContainer />
                </FieldContainer>
                <FieldContainer
                    label={__('Icon Picker', 'divi-ajax-filter')}
                    description={__('', 'divi-ajax-filter')}
                    attrName='loopTemplates.advanced.hoverIcon'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced?.hoverIcon
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        const enableOverlay = checkToggleVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loopTemplates.advanced.enableOverlay'
                        );
                        return (
                            ifActiveTabIs('products') &&
                            loopTemplate &&
                            enableOverlay
                        );
                    }}
                >
                    <IconPickerContainer />
                </FieldContainer>
                <FontGroup
                    attrName='loopTitle.decoration.font'
                    groupLabel={__('Product Title Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopTitle
                        ?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                />
                <FontGroup
                    attrName='productLoopPrice.decoration.font'
                    groupLabel={__('Product Price Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.productLoopPrice?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                />
                <FontGroup
                    attrName='productLoopCategory.decoration.font'
                    groupLabel={__('Product Category Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.productLoopCategory?.decoration
                            ?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                />
                <FontGroup
                    attrName='productLoopCategoryCount.decoration.font'
                    groupLabel={__(
                        'Product Category Count Font',
                        'divi-ajax-filter'
                    )}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.productLoopCategoryCount
                            ?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                    fields={{
                        textAlign: {
                            render: false,
                        },
                    }}
                />
                <FontGroup
                    attrName='loopExcerpt.decoration.font'
                    groupLabel={__('Product Excerpt Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopExcerpt?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'product-default',
                            true
                        );
                        return ifActiveTabIs('products') && loopTemplate;
                    }}
                />
                {/* General */}

                <FieldContainer
                    label={__('Item Background Color', 'divi-ajax-filter')}
                    description={__(
                        'Set the color for the loop item background.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.loopItemBackgroundColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.loopItemBackgroundColor
                    }
                    visible={ifActiveTabIs('general')}
                >
                    <ColorPickerContainer />
                </FieldContainer>
                <SpacingGroup
                    grouped={true}
                    fieldLabel={__('Item Spacing', 'divi-ajax-filter')}
                    description={__(
                        'Set the spacing for the items, around the text.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.itemSpacing.decoration.spacing'
                    visible={({ attrs }) => {
                        //const loopTemplate = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'image-background', true);

                        return ifActiveTabIs('general');
                    }}
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.itemSpacing?.decoration?.spacing
                    }
                    fields={{
                        padding: {
                            description: __(
                                'Set the padding for the container of all the options.',
                                'divi-ajax-filter'
                            ),
                        },
                        margin: { render: false },
                    }}
                />

                <BorderGroup
                    grouped={true}
                    attrName='loopTemplates.advanced.itemBorderStyles'
                    visible={({ attrs }) => {
                        return ifActiveTabIs('general');
                    }}
                />

                <BoxShadowGroup
                    grouped={true}
                    attrName='loopTemplates.advanced.itemBoxShadow'
                    visible={({ attrs }) => {
                        return ifActiveTabIs('general');
                    }}
                />

                <FieldContainer
                    label={__('Item Separator Color', 'divi-ajax-filter')}
                    description={__(
                        'Set the color for the item separator.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.itemSeparatorColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.itemSeparatorColor
                    }
                    visible={ifActiveTabIs('blog')}
                >
                    <ColorPickerContainer />
                </FieldContainer>

                {/* Image Background */}

                <FieldContainer
                    label={__('Same Height', 'divi-ajax-filter')}
                    description={__(
                        'Make all the posts the same height.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.sameHeight'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.sameHeight
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'image-background',
                            true
                        );

                        return ifActiveTabIs('imageBackground') && loopTemplate;
                    }}
                >
                    <ToggleContainer />
                </FieldContainer>

                <FieldContainer
                    label={__('Min Height', 'divi-ajax-filter')}
                    description={__(
                        'Set the minimum height for the posts.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.imageMinHeight'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.imageMinHeight
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'image-background',
                            true
                        );

                        return ifActiveTabIs('imageBackground') && loopTemplate;
                    }}
                >
                    <RangeContainer
                        min={1}
                        max={2000}
                        step={1}
                        defaultUnit='px'
                        unit='px'
                    />
                </FieldContainer>

                <FieldContainer
                    label={__('Max Height', 'divi-ajax-filter')}
                    description={__(
                        'Set the maximum height for the posts.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.imageMaxHeight'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.imageMaxHeight
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'image-background',
                            true
                        );
                        return ifActiveTabIs('imageBackground') && loopTemplate;
                    }}
                >
                    <RangeContainer
                        min={1}
                        max={2000}
                        defaultUnit='px'
                        step={1}
                        unit='px'
                    />
                </FieldContainer>
                <FieldContainer
                    label={__('Overlay Color', 'divi-ajax-filter')}
                    description={__(
                        'Set the color for the overlay.',
                        'divi-ajax-filter'
                    )}
                    attrName='loopTemplates.advanced.overlayColor'
                    defaultAttr={
                        defaultSettingsAttrs?.loopTemplates?.advanced
                            ?.overlayColor
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'image-background',
                            true
                        );
                        return ifActiveTabIs('imageBackground') && loopTemplate;
                    }}
                >
                    <ColorPickerContainer />
                </FieldContainer>
                <FontGroup
                    attrName='loopTitle.decoration.font'
                    groupLabel={__('Title Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopTitle?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'divi-blog,image-background,minimal-list',
                            true
                        );
                        const showTabs = ['blog', 'imageBackground'].some(
                            ifActiveTabIs
                        );
                        console.log('loopTemplate', loopTemplate, showTabs);
                        return loopTemplate && showTabs;
                    }}
                />

                <FontGroup
                    attrName='loopExcerpt.decoration.font'
                    groupLabel={__('Excerpt Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopExcerpt?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'divi-blog,image-background,minimal-list',
                            true
                        );
                        const showTabs = ['blog', 'imageBackground'].some(
                            ifActiveTabIs
                        );
                        console.log('loopTemplate', loopTemplate, showTabs);
                        return loopTemplate && showTabs;
                    }}
                />

                <FontGroup
                    attrName='loopMeta.decoration.font'
                    groupLabel={__('Meta Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopMeta?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'divi-blog,image-background,minimal-list',
                            true
                        );
                        const showTabs = ['blog', 'imageBackground'].some(
                            ifActiveTabIs
                        );
                        console.log('loopTemplate', loopTemplate, showTabs);
                        return loopTemplate && showTabs;
                    }}
                />

                <FontGroup
                    attrName='loopMetaLinks.decoration.font'
                    groupLabel={__('Meta Links Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopMetaLinks?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'divi-blog,image-background,minimal-list',
                            true
                        );
                        const showTabs = ['blog', 'imageBackground'].some(
                            ifActiveTabIs
                        );
                        console.log('loopTemplate', loopTemplate, showTabs);
                        return loopTemplate && showTabs;
                    }}
                />

                <FontGroup
                    attrName='loopContentLinks.decoration.font'
                    groupLabel={__('Content Links Font', 'divi-ajax-filter')}
                    defaultGroupAttr={
                        defaultSettingsAttrs?.loopContentLinks?.decoration?.font
                    }
                    visible={({ attrs }) => {
                        const loopTemplate = checkSelectVisible(
                            attrs,
                            defaultSettingsAttrs,
                            'loop.advanced.loopTemplates',
                            'divi-blog,image-background,minimal-list',
                            true
                        );
                        const showTabs = ['blog', 'imageBackground'].some(
                            ifActiveTabIs
                        );
                        console.log('loopTemplate', loopTemplate, showTabs);
                        return loopTemplate && showTabs;
                    }}
                />
            </GroupContainer>
        </React.Fragment>
    );
}
