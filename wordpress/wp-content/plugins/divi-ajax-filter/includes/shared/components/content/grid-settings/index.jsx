// initalise
import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';

import { GetSettingsValue }  from '../../../callbacks/get-settings-value';

const {
  SelectContainer,
  ToggleContainer,
  RangeContainer,
} = window?.divi?.fieldLibrary;
const {
    FieldContainer: BaseFieldContainer,
} = window?.divi?.module;

const {
  GroupContainer,
} = window?.divi?.modal;

const nonResponsiveFeatures = {
  hover: false,
  responsive: false,
  sticky: false,
};

const FieldContainer = (props) => {
  const shouldSkipNonResponsive = props.attrName === 'grid.advanced.columns';

  return (
    <BaseFieldContainer
      {...props}
      features={
        shouldSkipNonResponsive
          ? props.features
          : { ...nonResponsiveFeatures, ...(props.features || {}) }
      }
    />
  );
};

export default function GridSettings({ defaultSettingsAttrs, attrs, checkSelectVisible, checkToggleVisible, excludeSettings }) {

  const gridStyleOptions = {
    grid: { label: __("Grid", "divi-ajax-filter") },
    list: { label: __("List", "divi-ajax-filter") },
    grid_list: { label: __("Grid / List View Switch", "divi-ajax-filter") },
    masonry: { label: __("Masonry", "divi-ajax-filter") },
  };
  
  const loopTemplates = GetSettingsValue("loop.advanced.loopTemplates.desktop.value", attrs, defaultSettingsAttrs);
  /*if (loopTemplates === "image-background") {
    gridStyleOptions.masonry = {
      label: __("Masonry", "divi-ajax-filter"),
    };
  }*/

  return (
    <React.Fragment>

      <GroupContainer id="gridSettings" title="Grid Settings">

      <FieldContainer
        label={__("Grid Style", "divi-ajax-filter")}
        description={__('Choose the grid style.', "divi-ajax-filter")}
        attrName="grid.advanced.style"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.style}
        >
          <SelectContainer 
            options={gridStyleOptions}
          />
        </FieldContainer>

        <FieldContainer
        label={__("Masonry Ajax Delay", "divi-ajax-filter")}
        description={__('When using masonry, after ajax we need to re-sort the posts and create the masonry structure. Depending on your site you might need to increase this to run our code after the posts are loaded.', "divi-ajax-filter")}
        attrName="grid.advanced.masonryAjaxBuffer"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.masonryAjaxBuffer}
        visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'grid.advanced.style', 'masonry')}
        >
          <RangeContainer 
            min={0}
            max={5000}
            step={1}
          />
        </FieldContainer>

        <FieldContainer
        label={__("Equal Height Posts", "divi-ajax-filter")}
        description={__('Enable this if you have the grid layout and want all your cards to be the same height.', "divi-ajax-filter")}
        attrName="grid.advanced.equalHeight"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.equalHeight}
        >
          <ToggleContainer />
        </FieldContainer>

        <FieldContainer
        label={__("Align last Module at the Bottom", "divi-ajax-filter")}
        description={__('Enable this if you want the last module to be aligned at the bottom of the container.', "divi-ajax-filter")}
        attrName="grid.advanced.alignLastModule"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.alignLastModule}
        visible={({ attrs }) => {
          const gridStyle = GetSettingsValue('grid.advanced.style.desktop.value', attrs, defaultSettingsAttrs);
          const equalHeight = GetSettingsValue('grid.advanced.equalHeight.desktop.value', attrs, defaultSettingsAttrs);
          const isValidGridStyle = gridStyle === 'grid' || gridStyle === 'list' || gridStyle === 'grid_list';
          
          return isValidGridStyle && equalHeight === 'on';
        }}
        >
          <ToggleContainer />
        </FieldContainer>

        <FieldContainer
        label={__("Columns", "divi-ajax-filter")}
        description={__('Choose the number of columns.', "divi-ajax-filter")}
        attrName="grid.advanced.columns"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.columns}
        >
          <RangeContainer
            min={1}
            max={6}
            step={1}
            defaultUnit=""
            allowedUnits={['']}
          />
        </FieldContainer>

        {/*<FieldContainer
        label={__("Columns on Tablet", "divi-ajax-filter")}
        description={__('Choose the number of columns on tablet.', "divi-ajax-filter")}
        attrName="grid.advanced.columnsTablet"
        visible = {({ attrs, attrName, responsiveMode, stateMode }) => {
            return responsiveMode === 'tablet';
        }}
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.columnsTablet}
        >
          <RangeContainer
            min={1}
            max={4}
            step={1}
            defaultUnit=""
            allowedUnits={['']}
          />
        </FieldContainer>*/}

        {/*<FieldContainer
        label={__("Columns on Mobile", "divi-ajax-filter")}
        description={__('Choose the number of columns on mobile.', "divi-ajax-filter")}
        attrName="grid.advanced.columnsMobile"
        visible = {({ attrs, attrName, responsiveMode, stateMode }) => {
            return responsiveMode === 'phone';
        }}
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.columnsMobile}
        >
          <RangeContainer
            min={1}
            max={2}
            step={1}
            defaultUnit=""
            allowedUnits={['']}
          />
        </FieldContainer>*/}

        <FieldContainer
        label={__("Custom Gutter Gaps", "divi-ajax-filter")}
        description={__('Enable this if you want to set custom gutter gaps.', "divi-ajax-filter")}
        attrName="grid.advanced.customGutter"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.customGutter}
        >
          <ToggleContainer />
        </FieldContainer>

        <FieldContainer
        label={__("Gutter Row Gap", "divi-ajax-filter")}
        description={__('Choose the row gap (the distance between each grid item horizontally).', "divi-ajax-filter")}
        attrName="grid.advanced.customGutterGap"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.customGutterGap}
        visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'grid.advanced.customGutter', true)}
        >
          <RangeContainer
            min={0}
            max={100}
            step={1}
            defaultUnit="px"
            allowedUnits={['%', 'em', 'rem', 'px', 'cm', 'mm', 'in', 'pt', 'pc', 'ex', 'vh', 'vw']}
          />
        </FieldContainer>

        <FieldContainer
        label={__("Gutter Column Gap", "divi-ajax-filter")}
        description={__('Choose the column gap (the distance between each grid item vertically).', "divi-ajax-filter")}
        attrName="grid.advanced.customGutterColumns"
        defaultAttr={defaultSettingsAttrs?.grid?.advanced?.customGutterColumns}
        visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'grid.advanced.customGutter', true)}
        >
          <RangeContainer
            min={0}
            max={100}
            step={1}
            defaultUnit="px"
            allowedUnits={['%', 'em', 'rem', 'px', 'cm', 'mm', 'in', 'pt', 'pc', 'ex', 'vh', 'vw']}
          />
        </FieldContainer>

        <FieldContainer
        label={__("Grid List Position", "divi-ajax-filter")}
        description={__('Choose the position of the grid list switch.', "divi-ajax-filter")}
        attrName="listGrid.advanced.listPosition"
        defaultAttr={defaultSettingsAttrs?.listGrid?.advanced?.listPosition}
        visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'grid.advanced.style', 'grid_list')}
        >
          <SelectContainer 
            options={{
              left: { label: __("Left", "divi-ajax-filter")},
              right: { label: __("Right", "divi-ajax-filter")},
            }}
          />
        </FieldContainer>

        <FieldContainer
        label={__("Default State", "divi-ajax-filter")}
        description={__('Choose the default state of the grid list switch.', "divi-ajax-filter")}
        attrName="listGrid.advanced.defaultState"
        defaultAttr={defaultSettingsAttrs?.listGrid?.advanced?.defaultState}
        visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'grid.advanced.style', 'grid_list')}
        >
          <SelectContainer 
            options={{
              grid: { label: __("Grid", "divi-ajax-filter")},
              list: { label: __("List", "divi-ajax-filter")},
            }}
          />
        </FieldContainer>

        <FieldContainer
        label={__("Cookie Time", "divi-ajax-filter")}
        description={__('Choose the time in days to store the grid list switch cookie.', "divi-ajax-filter")}
        attrName="listGrid.advanced.cookieTime"
        defaultAttr={defaultSettingsAttrs?.listGrid?.advanced?.cookieTime}
        visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'grid.advanced.style', 'grid_list')}
        >
          <RangeContainer
            min={0}
            max={365}
            step={1}
            defaultUnit=" days"
            allowedUnits={[' days']}
          />
        </FieldContainer>

      </GroupContainer>

    </React.Fragment>    
  );
}
