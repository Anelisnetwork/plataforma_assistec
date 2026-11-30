import React from 'react';
import { __ } from '@wordpress/i18n';

const {
  SelectContainer,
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

const isAcfActive = window.d5_filter_ajax_object?.isAcfActive;

export const SortingSettings = ({ ifActiveTabIs, defaultSettingsAttrs, checkSelectVisible, acfFields }) => {
    const sortOptions = {
      date: { label: __("Published Date", "divi-ajax-filter") },
      ID: { label: __("ID", "divi-ajax-filter") },
      post__in: { label: __("Linked Posts Order", "divi-ajax-filter") },
      menu_order: { label: __("Menu Order", "divi-ajax-filter") },
      modified: { label: __("Modified", "divi-ajax-filter") },
      name: { label: __("Name", "divi-ajax-filter") },
      relevance: { label: __("Relevance", "divi-ajax-filter") },
      rand: { label: __("Random", "divi-ajax-filter") },
      title: { label: __("Title", "divi-ajax-filter") }
    };
    const secondSortOptions = {
        none: { label: __("None", "divi-ajax-filter") },
        date: { label: __("Published Date", "divi-ajax-filter") },
        ID: { label: __("ID", "divi-ajax-filter") },
        menu_order: { label: __("Menu Order", "divi-ajax-filter") },
        modified: { label: __("Modified", "divi-ajax-filter") },
        rand: { label: __("Random", "divi-ajax-filter") },
        name: { label: __("Slug", "divi-ajax-filter") },
        title: { label: __("Title", "divi-ajax-filter") },
    }
    if (d5_filter_ajax_object.isAcfActive) {
      sortOptions.acf_field = { label: __("ACF Field", "divi-ajax-filter") };
      secondSortOptions.acf_field = { label: __("ACF Field", "divi-ajax-filter") };
      sortOptions.acf_date_picker = { label: __("ACF Date Picker", "divi-ajax-filter") };
      secondSortOptions.acf_date_picker = { label: __("ACF Date Picker", "divi-ajax-filter") };
    }
    sortOptions.custom_field = { label: __("Custom Field", "divi-ajax-filter") };
    secondSortOptions.custom_field = { label: __("Custom Field", "divi-ajax-filter") };
    const TabIntro = () => {  
        return (
            <div className="de-plain-textfield">
                <>{__("Choose how the posts are sorted as well as showing posts based on date.", "divi-ajax-filter")}</>
            </div>
        );  
    };

    const SecondarySortIntro = () => {  
        return (
            <div className="de-plain-textfield">
                <>{__("Secondary sorting is helpful when you wish to further organize posts after an initial sort. For instance, if you initially sort posts by date and then want to sort them again by a specific ACF Field based on the same date, you can select the appropriate field below.", "divi-ajax-filter")}</>
            </div>
        );  
    };

    return (
        <>
            <FieldContainer 
                label={__("Sorting Settings", "divi-ajax-filter")}
                attrName="sortingIntro"
                visible={ifActiveTabIs('sorting')}
                >
            <TabIntro />
            </FieldContainer>

            <FieldContainer 
                label={__("Sort Order", "divi-ajax-filter")}
                description={__("Select the sorting criteria for the loop.", "divi-ajax-filter")}
                attrName="post.advanced.sortOrder"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrder}
                visible={ifActiveTabIs('sorting')}
                >
                <SelectContainer
                    options={sortOptions}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Order by", "divi-ajax-filter")}
                description={__("Select the order for the sorting criteria.", "divi-ajax-filter")}
                attrName="post.advanced.orderBy"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.orderBy}
                visible={ifActiveTabIs('sorting')}
                >
                <SelectContainer
                    options={{
                        ASC: { label: __("Ascending", "divi-ajax-filter") },
                        DESC: { label: __("Descending", "divi-ajax-filter")}
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Sorting ACF Field", "divi-ajax-filter")}
            description={__("Choose the ACF field to sort by.", "divi-ajax-filter")}
            attrName="post.advanced.sortOrderACF"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderACF}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'acf_field');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
            label={__("ACF Field Type", "divi-ajax-filter")}
            description={__("Choose the ACF field type, if it is a number choose 'Numeric' otherwise choose 'String'.", "divi-ajax-filter")}
            attrName="post.advanced.sortOrderACFType"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderACFType}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'acf_field');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={{
                    numeric: { label: __("Numeric", "divi-ajax-filter")},
                    string: { label: __("String", "divi-ajax-filter")}
                }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("ACF Date Picker", "divi-ajax-filter")}
            description={__("Choose the ACF date picker to sort by. With this, you can do things like showing posts in the past or future and more.", "divi-ajax-filter")}
            attrName="post.advanced.sortOrderDatePicker"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderDatePicker}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'acf_date_picker');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Date Picker Method", "divi-ajax-filter")}
            description={__("Choose the method for the date picker.", "divi-ajax-filter")}
            attrName="post.advanced.sortOrderDatePickerMethod"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderDatePickerMethod}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'acf_date_picker');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={{
                    default: { label: __("Default", "divi-ajax-filter")},
                    today: { label: __("Today", "divi-ajax-filter")},
                    today_future: { label: __("Today and Future", "divi-ajax-filter")},
                    today_30: { label: __("Today and Next x days", "divi-ajax-filter")},
                    before_today: { label: __("In the Past", "divi-ajax-filter")},
                    last_week: { label: __("Last 7 days (including today)", "divi-ajax-filter")},
                    past_30: { label: __("Yesterday and past x days", "divi-ajax-filter")},
                }}
                />
            </FieldContainer>

            <FieldContainer
            lebel={__("x days", "divi-ajax-filter")}
            description={__("Choose the number of days to show posts for.", "divi-ajax-filter")}
            attrName="post.advanced.sortOrderDatePickerCustomDay"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderDatePickerCustomDay}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'acf_date_picker');
                const checkMethod = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrderDatePickerMethod', 'today_30, past_30');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF && checkMethod;
            }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Published Date Method', 'divi-ajax-filter')}
                description={__('Filter posts by publication date range.', 'divi-ajax-filter')}
                attrName="post.advanced.sortOrderPublishedDateMethod"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderPublishedDateMethod}
                visible={ifActiveTabIs('sorting')}
            >
                <SelectContainer
                    options={{
                        default: { label: __("Default (no filter)", "divi-ajax-filter") },
                        today: { label: __("Today", "divi-ajax-filter") },
                        today_future: { label: __("Today and Future", "divi-ajax-filter") },
                        today_30: { label: __("Today and Past 30 Days", "divi-ajax-filter") },
                        before_today: { label: __("Before Today", "divi-ajax-filter") },
                        last_week: { label: __("Last 7 Days", "divi-ajax-filter") },
                        past_30: { label: __("Past 30 Days", "divi-ajax-filter") },
                        custom_days: { label: __("Custom Days", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Custom Days', 'divi-ajax-filter')}
                description={__('Number of days to look back from today.', 'divi-ajax-filter')}
                attrName="post.advanced.sortOrderPublishedDateCustomDay"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.sortOrderPublishedDateCustomDay}
                visible={({ attrs }) => {
                    const method = attrs?.post?.advanced?.sortOrderPublishedDateMethod?.desktop?.value || 'default';
                    const showTabs = ifActiveTabIs('sorting');
                    return method === 'custom_days' && showTabs;
                }}
            >
                <TextContainer type="number" />
            </FieldContainer>

            <FieldContainer
                label={__('Custom Field Meta Key', 'divi-ajax-filter')}
                description={__('Enter the meta key name to sort by. This is for non-ACF custom fields.', 'divi-ajax-filter')}
                attrName="post.advanced.customFieldMetaKey"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.customFieldMetaKey}
                visible={({ attrs }) => {
                    const showTabs = ifActiveTabIs('sorting');
                    const checkCustomField = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'custom_field');

                    return showTabs && checkCustomField;
                }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Custom Field Sort Type', 'divi-ajax-filter')}
                description={__('Choose how to sort the custom field values.', 'divi-ajax-filter')}
                attrName="post.advanced.customFieldSortType"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.customFieldSortType}
                visible={({ attrs }) => {
                    const showTabs = ifActiveTabIs('sorting');
                    const checkCustomField = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.sortOrder', 'custom_field');

                    return showTabs && checkCustomField;
                }}
            >
                <SelectContainer
                    options={{
                        string: { label: __("Alphabetical", "divi-ajax-filter") },
                        numeric: { label: __("Numerical", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>

            <FieldContainer 
                label={__("Secondary Sorting", "divi-ajax-filter")}
                attrName="secondarySortIntro"
                visible={ifActiveTabIs('sorting')}
                >
            <SecondarySortIntro />
            </FieldContainer>

            <FieldContainer
            label={__("Secondary Sort Order", "divi-ajax-filter")}
            description={__("Select the sorting criteria for the loop.", "divi-ajax-filter")}
            attrName="post.advanced.secondarySortOrder"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondarySortOrder}
            visible={ifActiveTabIs('sorting')}
            >
                <SelectContainer
                    options={secondSortOptions}
                />
            </FieldContainer>

            <FieldContainer
                label={__("Secondary Order by", "divi-ajax-filter")}
                description={__("Select the order for the sorting criteria.", "divi-ajax-filter")}
                attrName="post.advanced.secondaryOrderBy"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondaryOrderBy}
                visible={ifActiveTabIs('sorting')}
                >
                <SelectContainer
                    options={{
                        ASC: { label: __("Ascending", "divi-ajax-filter")},
                        DESC: { label: __("Descending", "divi-ajax-filter")}
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Secondary Sorting ACF Field", "divi-ajax-filter")}
            description={__("Choose the ACF field to sort by.", "divi-ajax-filter")}
            attrName="post.advanced.secondarySortOrderACF"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondarySortOrderACF}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.secondarySortOrder', 'acf_field');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Secondary ACF Field Type", "divi-ajax-filter")}
            description={__("Choose the ACF field type, if it is a number choose 'Numeric' otherwise choose 'String'.", "divi-ajax-filter")}
            attrName="post.advanced.secondarySortOrderACFType"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondarySortOrderACFType}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.secondarySortOrder', 'acf_field');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={{
                    numeric: { label: __("Numeric", "divi-ajax-filter")},
                    string: { label: __("String", "divi-ajax-filter")}
                }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Secondary ACF Date Picker", "divi-ajax-filter")}
            description={__("Choose the ACF date picker to sort by. With this, you can do things like showing posts in the past or future and more.", "divi-ajax-filter")}
            attrName="post.advanced.secondarySortOrderDatePicker"
            defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondarySortOrderDatePicker}
            visible={({ attrs }) => {
                const showTabs = ifActiveTabIs('sorting');
                const checkACF = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.secondarySortOrder', 'acf_date_picker');

                // Return true if both fields satisfy conditions
                return showTabs && checkACF;
            }}
            >
                <SelectContainer
                options={acfFields}
                />
            </FieldContainer>

            <FieldContainer
                label={__('Secondary Custom Field Meta Key', 'divi-ajax-filter')}
                description={__('Enter the meta key name to sort by. This is for non-ACF custom fields.', 'divi-ajax-filter')}
                attrName="post.advanced.secondaryCustomFieldMetaKey"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondaryCustomFieldMetaKey}
                visible={({ attrs }) => {
                    const showTabs = ifActiveTabIs('sorting');
                    const checkCustomField = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.secondarySortOrder', 'custom_field');

                    return showTabs && checkCustomField;
                }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
                label={__('Secondary Custom Field Sort Type', 'divi-ajax-filter')}
                description={__('Choose how to sort the custom field values.', 'divi-ajax-filter')}
                attrName="post.advanced.secondaryCustomFieldSortType"
                defaultAttr={defaultSettingsAttrs?.post?.advanced?.secondaryCustomFieldSortType}
                visible={({ attrs }) => {
                    const showTabs = ifActiveTabIs('sorting');
                    const checkCustomField = checkSelectVisible(attrs, defaultSettingsAttrs, 'post.advanced.secondarySortOrder', 'custom_field');

                    return showTabs && checkCustomField;
                }}
            >
                <SelectContainer
                    options={{
                        string: { label: __("Alphabetical", "divi-ajax-filter") },
                        numeric: { label: __("Numerical", "divi-ajax-filter") },
                    }}
                />
            </FieldContainer>


        </>
    );
};
