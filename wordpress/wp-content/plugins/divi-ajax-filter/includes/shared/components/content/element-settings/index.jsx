// initalise
import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';

const isMachineActive = window.d5_filter_ajax_object?.isMachine;

const {
  SelectContainer,
  TextContainer,
  ToggleContainer,
  RangeContainer,
  UploadContainer 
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

const FieldContainer = (props) => (
  <BaseFieldContainer
    {...props}
    features={{ ...nonResponsiveFeatures, ...(props.features || {}) }}
  />
);

export default function ElementSettings({ defaultSettingsAttrs, attrs, checkSelectVisible, checkToggleVisible, checkTextVisible, diviLayoutOptions }) {
  return (
    <React.Fragment>
        <GroupContainer id="element" title={__('Element Settings', 'divi-ajax-filter')}>

            <FieldContainer
                label={__("Choose how to display load more posts", "divi-ajax-filter")}
                description={__('If you want to show a way for the visitors to get more posts you can choose either Load More or Pagination. If you do not want this option - choose "none".', "divi-ajax-filter")}
                attrName="loadMore.advanced.enable"
                defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.enable}
            >
                <SelectContainer
                    options={{
                        off: { label: __("None", "divi-ajax-filter")},
                        on: { label: __("Load More", "divi-ajax-filter")},
                        pagination: { label: __("Pagination", "divi-ajax-filter")},
                        infinite: { label: __("Infinite Scroll", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Pagination Position", "divi-ajax-filter")}
                description={__('Choose the position of the pagination.', "divi-ajax-filter")}
                attrName="loadMore.advanced.paginationPosition"
                defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.paginationPosition}
                visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.enable', 'pagination')}
            >
                <SelectContainer
                    options={{
                        top: { label: __("Top", "divi-ajax-filter")},
                        bottom: { label: __("Bottom", "divi-ajax-filter")},
                        both: { label: __("Top and Bottom", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Scroll to Top After Pagination", "divi-ajax-filter")}
                description={__('Enable this setting to scroll to the top of the page after the posts are updated.', "divi-ajax-filter")}
                attrName="loadMore.advanced.scrollTo"
                defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.scrollTo}
                visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.enable', 'pagination')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Scroll to Top Offset", "divi-ajax-filter")}
            description={__('Enter the offset in pixels for the scroll to top action.', "divi-ajax-filter")}
            attrName="loadMore.advanced.scrollToOffset"
            defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.scrollToOffset}
            visible={({ attrs }) => {
              const checkLoadMoreEnable = checkSelectVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.enable', 'pagination');
              const checkscrollToEnable = checkToggleVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.scrollTo');

              return checkLoadMoreEnable && checkscrollToEnable;
            }}
            >
                <RangeContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Load More Text", "divi-ajax-filter")}
            description={__('Enter the text to display on the Load More button.', "divi-ajax-filter")}
            attrName="loadMore.advanced.text"
            defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.text}
            visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.enable', 'on')}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Load More Loading Text", "divi-ajax-filter")}
            description={__('Enter the text to display when the posts are loading.', "divi-ajax-filter")}
            attrName="loadMore.advanced.textLoading"
            defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.textLoading}
            visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.enable', 'on')}
            >
                <TextContainer />
            </FieldContainer>
            <FieldContainer
            label={__("Load More Button Alignment", "divi-ajax-filter")}
            description={__('Set the position of the Load More Button', "divi-ajax-filter")}
            attrName="loadMore.advanced.loadmoreAlign"
            defaultAttr={defaultSettingsAttrs?.loadMore?.advanced?.loadmoreAlign}
            visible={({ attrs }) => checkSelectVisible(attrs, defaultSettingsAttrs, 'loadMore.advanced.enable', 'on')}
            >
                <SelectContainer
                    options={{
                        left: { label: __("Left", "divi-ajax-filter")},
                        center: { label: __("Center", "divi-ajax-filter")},
                        right: { label: __("Right", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>
            <FieldContainer
            label={__("Show Default OrderBy Menu", "divi-ajax-filter")}
            description={__('Show/Hide the sorting dropdown menu in the frontend.', "divi-ajax-filter")}
            attrName="showSortingMenu.advanced.enable"
            defaultAttr={defaultSettingsAttrs?.showSortingMenu?.advanced?.enable}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Show Results Count", "divi-ajax-filter")}
            description={__('Enable this setting to show the results count.', "divi-ajax-filter")}
            attrName="resultCount.advanced.enable"
            defaultAttr={defaultSettingsAttrs?.resultCount?.advanced?.enable}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Results Count Position", "divi-ajax-filter")}
            description={__('Choose the position of the results count.', "divi-ajax-filter")}
            attrName="resultCount.advanced.position"
            defaultAttr={defaultSettingsAttrs?.resultCount?.advanced?.position}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'resultCount.advanced.enable')}
            >
                <SelectContainer
                    options={{
                        top: { label: __("Top", "divi-ajax-filter")},
                        bottom: { label: __("Bottom", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Results Count Singular Text", "divi-ajax-filter")}
            description={__('Enter the text to display when there is only one result.', "divi-ajax-filter")}
            attrName="resultCount.advanced.countSingleText"
            defaultAttr={defaultSettingsAttrs?.resultCount?.advanced?.countSingleText}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'resultCount.advanced.enable')}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Results Count All Text", "divi-ajax-filter")}
            description={__('Enter the text that will appear when all results are displayed. Use %d as a placeholder, which will be replaced with the total number of results.', "divi-ajax-filter")}
            attrName="resultCount.advanced.countAllText"
            defaultAttr={defaultSettingsAttrs?.resultCount?.advanced?.countAllText}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'resultCount.advanced.enable')}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Results Count Multiple Text", "divi-ajax-filter")}
            description={__('Enter the text that will appear when multiple results are displayed. Use %d as placeholders: the first %d is the starting number, the second %d is the ending number, and the third %d is the total number of results.', "divi-ajax-filter")}
            attrName="resultCount.advanced.countMultipleText"
            defaultAttr={defaultSettingsAttrs?.resultCount?.advanced?.countMultipleText}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'resultCount.advanced.enable')}
            >
                <TextContainer />
            </FieldContainer>
            {isMachineActive && (
            <FieldContainer
            label={__("Has Map", "divi-ajax-filter")}
            description={__('If you are using ACF Map field, enable this setting to show the map with the posts on.', "divi-ajax-filter")}
            attrName="map.advanced.hasMap"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.hasMap}
            >
                <ToggleContainer />
            </FieldContainer>
            )}
            <FieldContainer
            label={__("Map Selector", "divi-ajax-filter")}
            description={__('Enter the selector (ID or Class name) where the map is.', "divi-ajax-filter")}
            attrName="map.advanced.selector"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.selector}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap')}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Show all Posts on the Map", "divi-ajax-filter")}
            description={__('Enable this setting to show all posts on the map.', "divi-ajax-filter")}
            attrName="map.advanced.showAll"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.showAll}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Number of Posts to Show on the Map", "divi-ajax-filter")}
            description={__('Enter the number of posts to show on the map (when showing all).', "divi-ajax-filter")}
            attrName="map.advanced.showAllCount"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.showAllCount}
            visible={({ attrs }) => {
                const allPostsChecked = checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap');
                const showAllChecked = checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.showAll');

                return allPostsChecked && showAllChecked;
            }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Marker Tooltip Shortcode", "divi-ajax-filter")}
            description={__('If you want to create your own HTML and use a shortcode to insert into the tooltip - add the shortcode here (Do not include []) - for example if your shortcode is called [shortcode_name] - just add: shortcode_name.', "divi-ajax-filter")}
            attrName="map.advanced.tooltipShortcode"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.tooltipShortcode}
            visible={({ attrs }) => {
                const hasMapChecked = checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap');
                const layoutEmpty = checkSelectVisible(attrs, defaultSettingsAttrs, 'map.advanced.infoviewLayout', 'none')

                return hasMapChecked && layoutEmpty;
            }}
            >
                <TextContainer />
            </FieldContainer>


            <FieldContainer
            label={__("Marker Tooltip Layout", "divi-ajax-filter")}
            description={__('Choose the layout to display in the marker tooltip.', "divi-ajax-filter")}
            attrName="map.advanced.infoviewLayout"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.infoviewLayout}
            visible={({ attrs }) => {
                const hasMapChecked = checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap');
                const shortcodeEmpty = checkTextVisible(attrs, defaultSettingsAttrs, 'map.advanced.tooltipShortcode', '')

                return hasMapChecked && shortcodeEmpty;
            }}
            >
                <SelectContainer
                    options={diviLayoutOptions}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Layout Loading Method", "divi-ajax-filter")}
            description={__('Choose how the layout is loaded.', "divi-ajax-filter")}
            attrName="map.advanced.infoviewLayoutAjax"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.infoviewLayoutAjax}
            visible={({ attrs }) => {
                const hasMapChecked = checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap');
                const layoutEmpty = checkSelectVisible(attrs, defaultSettingsAttrs, 'map.advanced.infoviewLayout', 'none')

                return hasMapChecked && !layoutEmpty;
            }}
            >
                <SelectContainer
                    options={{
                        off: { label: __("Normal", "divi-ajax-filter")},
                        on: { label: __("Ajax", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Custom Marker Icon", "divi-ajax-filter")}
            description={__('Select svg file for Marker icon.', "divi-ajax-filter")}
            attrName="map.advanced.customIcon"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.customIcon}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap')}
            >
                <UploadContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Hide Marker Label", "divi-ajax-filter")}
            description={__('Enable this setting to hide the marker label.', "divi-ajax-filter")}
            attrName="map.advanced.hideMarketLabel"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.hideMarketLabel}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Cluster Map", "divi-ajax-filter")}
            description={__('Enable this setting to cluster the markers on the map.', "divi-ajax-filter")}
            attrName="map.advanced.cluster"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.cluster}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap')}
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Center Map to First Post", "divi-ajax-filter")}
            description={__('Enable this setting to center the map to the first post in the loop. Disable to control the map center in the Divi Builder map module', "divi-ajax-filter")}
            attrName="map.advanced.centerFirstPost"
            defaultAttr={defaultSettingsAttrs?.map?.advanced?.centerFirstPost}
            visible={({ attrs }) => checkToggleVisible(attrs, defaultSettingsAttrs, 'map.advanced.hasMap')}
            >
                <ToggleContainer />
            </FieldContainer>

        </GroupContainer>        
    </React.Fragment>    
  );
}