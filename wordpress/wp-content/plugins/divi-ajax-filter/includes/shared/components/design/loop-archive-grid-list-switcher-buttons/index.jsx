import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';

const {
    GroupContainer,
} = window?.divi?.modal;

const {
    FieldContainer,
    ModuleFields,
    BorderGroup,
    BoxShadowGroup,
    SpacingGroup
} = window?.divi?.module;

const {
    IconPickerContainer,
    ColorPickerContainer
} = window?.divi?.fieldLibrary;

export default function LoopArchiveGridListSwitcherButtons({defaultSettingsAttrs}) {
    const [activeTab, setActiveTab] = React.useState('grid');
    const tabOptions = {
        grid: {
            label: __("Grid", "divi-ajax-filter")
        },
        list: {
            label: __("List", "divi-ajax-filter")
        }
    };
    /**
     * Set the active tab.
     */
    const handleActiveTab = ({event}) => {
        // get tab value
        const tabValue = event.target.dataset.name;
        // set active tab
        setActiveTab(tabValue);
    }

    /**
     * Check the active tab.
     */
    const ifActiveTabIs = (tab) => {
        return activeTab === tab;
    }
    const iconDesignTabs = {
        iconDesignTabs: {
            groupName:   "iconDesignTabs",
            container:   false,
            render:      true,
            priority:    10,
            component: {
                type:  'field',
                name:  'divi/button-options',
                props: {
                    name: 'iconDesignTabs',
                    options:  tabOptions,
                    value:     activeTab,
                    showLabel: true,
                    tabUi:     true,
                    onChange: ({event}) => {
                        handleActiveTab({event});
                    },
                },
            },
        }
    };
    return (
        <React.Fragment>
            <GroupContainer id="loopGridListDesignButton" title="Grid/List Buttons">
                <ModuleFields fields={iconDesignTabs} />
                <FieldContainer
                    label={__("Grid view icon", "divi-ajax-filter")}
                    description={__("Grid view icon", "divi-ajax-filter")}
                    attrName="listGrid.advanced.gridViewIcon"
                    defaultAttr={defaultSettingsAttrs?.listGrid?.advanced?.gridViewIcon}
                    visible={({ attrs }) => {        
                        return ifActiveTabIs('grid');
                    }}
                >
                    <IconPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("List view icon", "divi-ajax-filter")}
                    description={__("List view icon", "divi-ajax-filter")}
                    attrName="listGrid.advanced.listViewIcon"
                    defaultAttr={defaultSettingsAttrs?.listGrid?.advanced?.listViewIcon}
                    visible={({ attrs }) => {        
                        return ifActiveTabIs('list');
                    }}
                >
                    <IconPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Icon color", "divi-ajax-filter")}
                    description={__("Icon color", "divi-ajax-filter")}
                    attrName="listGrid.advanced.iconColor"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Hover icon color", "divi-ajax-filter")}
                    description={__("Hover icon color", "divi-ajax-filter")}
                    attrName="listGrid.advanced.hoverIconColor"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Active icon color", "divi-ajax-filter")}
                    description={__("Active icon color", "divi-ajax-filter")}
                    attrName="listGrid.advanced.activeIconColor"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Icon background color", "divi-ajax-filter")}
                    description={__("Icon background color", "divi-ajax-filter")}
                    attrName="listGrid.advanced.iconBackgroundColor"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Hover icon background color", "divi-ajax-filter")}
                    description={__("Hover icon background color", "divi-ajax-filter")}
                    attrName="listGrid.advanced.hoverIconBackgroundColor"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <FieldContainer
                    label={__("Active icon background color", "divi-ajax-filter")}
                    description={__("Active icon background color", "divi-ajax-filter")}
                    attrName="listGrid.advanced.activeIconBackgroundColor"
                >
                    <ColorPickerContainer />
                </FieldContainer>

                <SpacingGroup
                    grouped={true}
                    attrName="listGrid.advanced.iconSpacing"
                />

                <BorderGroup
                    grouped={true}
                    attrName="listGrid.advanced.iconBorderStyles"
                />

                <BoxShadowGroup
                    grouped={true}
                    attrName="listGrid.advanced.iconBoxShadow"
                />

            </GroupContainer>
        </React.Fragment>
    )
}