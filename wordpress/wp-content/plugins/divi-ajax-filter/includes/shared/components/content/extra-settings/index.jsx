// initalise
import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';
import { GetSettingsValue }  from '../../../callbacks/get-settings-value';
const {
  SelectContainer,
  TextContainer,
  ToggleContainer
} = window?.divi?.fieldLibrary;

const {
    FieldContainer: BaseFieldContainer,
} = window?.divi?.module;

const {
  GroupContainer,
} = window?.divi?.modal;

const isMachineActive = window.d5_filter_ajax_object?.isMachine;

import LinkGridCardsSettings from '../../../../../includes/shared/components/content/link-grid-cards-settings';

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

export default function ExtraSettings({ defaultSettingsAttrs, attrs, checkSelectVisible, checkToggleVisible,acfFields,diviLayoutOptions  }) {
  return (
    <React.Fragment>
          <GroupContainer id="extra" title="Extra Settings">

            <LinkGridCardsSettings  
            defaultSettingsAttrs={defaultSettingsAttrs}
            attrs={attrs}
            acfFields={acfFields}
            checkToggleVisible={checkToggleVisible}
            />
            {isMachineActive && (
            <>
            <FieldContainer
            label={__("Show Details in the Same Page", "divi-ajax-filter")}
            description={__('Enable this setting to show the details in the same page rather than going to a single post page to see it.', "divi-ajax-filter")}
            attrName="loop.advanced.showInSection"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.showInSection}
            visible={({ attrs }) => {
                const linkWholeGrid = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid');
                return !linkWholeGrid;
              }}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Post Detail Layout", "divi-ajax-filter")}
            description={__('Choose the layout to display the post detail.', "divi-ajax-filter")}
            attrName="loop.advanced.contentSectionLayout"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.contentSectionLayout}
            visible={({ attrs }) => {
                const linkWholeGrid = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid');
                const showInSection = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.showInSection')
                return !linkWholeGrid && showInSection;
            }}
            >
                <SelectContainer
                    options={diviLayoutOptions}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Content Wrapper Selector", "divi-ajax-filter")}
            description={__('Enter the selector (ID or Class name) where you want the content to appear on the same page.', "divi-ajax-filter")}
            attrName="loop.advanced.contentSectionSelector"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.contentSectionSelector}
            visible={({ attrs }) => {
                const linkWholeGrid = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid');
                const showInSection = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.showInSection')
                return !linkWholeGrid && showInSection;
            }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Show in Same Row on Mobile", "divi-ajax-filter")}
            description={__('Enable this setting to show the details in the same row on mobile rather than the wrapper chosen above.', "divi-ajax-filter")}
            attrName="loop.advanced.showSameRowMobile"
            defaultAttr={defaultSettingsAttrs?.loop?.advanced?.showSameRowMobile}
            visible={({ attrs }) => {
                const linkWholeGrid = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid');
                const showInSection = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.showInSection')
                return !linkWholeGrid && showInSection;
            }}
            >
                <ToggleContainer />
            </FieldContainer>
            </>
            )}
        </GroupContainer>
    </React.Fragment>    
  );
}