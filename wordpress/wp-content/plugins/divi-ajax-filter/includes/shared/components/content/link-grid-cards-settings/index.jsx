// initalise
import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';

const {
  SelectContainer,
  ToggleContainer,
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

export default function LinkGridCardsSettings({ defaultSettingsAttrs, attrs, acfFields, checkToggleVisible }) {
  return (
    <React.Fragment>
      
      <FieldContainer
      label={__("Link Each Layout to Single Page", "divi-ajax-filter")}
      description={__('Enable this if you want to link each loop layout to the single post.', "divi-ajax-filter")}
      attrName="loop.advanced.linkWholeGrid"
      defaultAttr={defaultSettingsAttrs?.loop?.advanced?.linkWholeGrid}
      >
        <ToggleContainer />
      </FieldContainer>

      <FieldContainer
      label={__("Link to External URL", "divi-ajax-filter")}
      description={__('Enable this if you want to open the link to an external URL instead of the single post page.', "divi-ajax-filter")}
      attrName="loop.advanced.linkWholeGridExternal"
      defaultAttr={defaultSettingsAttrs?.loop?.advanced?.linkWholeGridExternal}
      visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid', true)}
      >
        <ToggleContainer />
      </FieldContainer>

      <FieldContainer
      label={__("External ACF Field", "divi-ajax-filter")}
      description={__('Choose the ACF text field that contains the external URL.', "divi-ajax-filter")}
      attrName="loop.advanced.externalACF"
      defaultAttr={defaultSettingsAttrs?.loop?.advanced?.externalACF}
      visible={({ attrs }) =>  {
        const checkLinkLayout = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid', true);
        const checkLinkExternal = checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGridExternal', true);

        return checkLinkLayout && checkLinkExternal;
      }}
      >
        <SelectContainer 
          options={acfFields}
        />
      </FieldContainer>

      <FieldContainer
      label={__("Open in New Tab", "divi-ajax-filter")}
      description={__('Enable this if you want to open the link in a new tab.', "divi-ajax-filter")}
      attrName="loop.advanced.linkWholeGridNewTab"
      defaultAttr={defaultSettingsAttrs?.loop?.advanced?.linkWholeGridNewTab}
      visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'loop.advanced.linkWholeGrid', true)}
      >
        <ToggleContainer />
      </FieldContainer>

    </React.Fragment>    
  );
}