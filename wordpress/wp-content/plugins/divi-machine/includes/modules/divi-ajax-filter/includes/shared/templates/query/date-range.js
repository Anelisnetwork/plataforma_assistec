import { QUERY_TEMPLATE_IDS, TEMPLATE_TYPES } from '../template-constants.js';

const getPluginUrl = () => {
  if (typeof window === 'undefined') {
    return '';
  }

  const candidates = [
    window.d5_filter_ajax_object?.de_df_plugin_url,
    window.diviFilter?.de_df_plugin_url,
    window.diviAjaxFilterData?.de_df_plugin_url,
    window.dafTemplateData?.de_df_plugin_url,
  ];

  const pluginUrl = candidates.find((url) => typeof url === 'string' && url.length > 0);
  if (!pluginUrl) {
    return '';
  }

  let normalizedUrl = pluginUrl.trim();

  // Some environments pass a script URL instead of plugin base URL.
  // Strip known script/assets tails so template image URLs resolve correctly.
  normalizedUrl = normalizedUrl.replace(/\/js\/[^/]+\.js(?:\?.*)?$/i, '/');
  normalizedUrl = normalizedUrl.replace(/\/css\/[^/]+\.css(?:\?.*)?$/i, '/');

  return normalizedUrl.endsWith('/') ? normalizedUrl : `${normalizedUrl}/`;
};

export const dateRangeTemplate = {
  metadata: {
    id: QUERY_TEMPLATE_IDS.DATE_RANGE,
    name: 'Posts from last week',
    description: 'Show posts from the last 7 days',
    previewImage: `${getPluginUrl()}includes/shared/templates/images/query/posts-7-days.png`,
    category: 'filter',
    type: TEMPLATE_TYPES.QUERY,
  },
  settings: {
    post: [
        {
            path: {
                diviPath: "post.advanced.type.desktop.value",
                gutenbergPath: "type"
            },
            value: [
                "post"
            ]
        },
       {
            path: {
                diviPath: "post.advanced.status.desktop.value",
                gutenbergPath: "status"
            },
            value: "publish"
        },
        {
            path: {
                diviPath: "post.advanced.includeCurrentPost.desktop.value",
                gutenbergPath: "includeCurrentPost"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.count.desktop.value",
                gutenbergPath: "count"
            },
            value: "10"
        },
        {
            path: {
                diviPath: "post.advanced.stockStatus.desktop.value",
                gutenbergPath: "stockStatus"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.recentlyPurchased.desktop.value",
                gutenbergPath: "recentlyPurchased"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.recentlyPurchasedDays.desktop.value",
                gutenbergPath: "recentlyPurchasedDays"
            },
            value: "30"
        },
        {
            path: {
                diviPath: "post.advanced.productType.desktop.value",
                gutenbergPath: "productType"
            },
            value: "all"
        },
        {
            path: {
                diviPath: "post.advanced.authorFilter.desktop.value",
                gutenbergPath: "authorFilter"
            },
            value: []
        },
        {
            path: {
                diviPath: "post.advanced.onSaleToggle.desktop.value",
                gutenbergPath: "onSaleToggle"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.featuredProductsOnly.desktop.value",
                gutenbergPath: "featuredProductsOnly"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.brandFilter.desktop.value",
                gutenbergPath: "brandFilter"
            },
            value: []
        },
        {
            path: {
                diviPath: "post.advanced.offset.desktop.value",
                gutenbergPath: "offset"
            },
            value: "0"
        },
        {
            path: {
                diviPath: "post.advanced.includeCategories.desktop.value",
                gutenbergPath: "includeCategories"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.includeTags.desktop.value",
                gutenbergPath: "includeTags"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.includeTaxonomyName.desktop.value",
                gutenbergPath: "includeTaxonomyName"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.includeTaxonomyterm.desktop.value",
                gutenbergPath: "includeTaxonomyterm"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.includeTermsAndLogic.desktop.value",
                gutenbergPath: "includeTermsAndLogic"
            },
            value: false
        },
        {
            path: {
                diviPath: "post.advanced.includeACFName.desktop.value",
                gutenbergPath: "includeACFName"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.includeACFValue.desktop.value",
                gutenbergPath: "includeACFValue"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.stickyPostsBehavior.desktop.value",
                gutenbergPath: "stickyPostsBehavior"
            },
            value: "include_normally"
        },
        {
            path: {
                diviPath: "post.advanced.excludeCategories.desktop.value",
                gutenbergPath: "excludeCategories"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.excludeTags.desktop.value",
                gutenbergPath: "excludeTags"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.excludeTermsAndLogic.desktop.value",
                gutenbergPath: "excludeTermsAndLogic"
            },
            value: false
        },
        {
            path: {
                diviPath: "post.advanced.excludeProducts.desktop.value",
                gutenbergPath: "excludeProducts"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.ratingMin.desktop.value",
                gutenbergPath: "ratingMin"
            },
            value: "all"
        },
        {
            path: {
                diviPath: "post.advanced.priceRangeMin.desktop.value",
                gutenbergPath: "priceRangeMin"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.priceRangeMax.desktop.value",
                gutenbergPath: "priceRangeMax"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.onloadCategories.desktop.value",
                gutenbergPath: "onloadCategories"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.onloadTags.desktop.value",
                gutenbergPath: "onloadTags"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.onloadTaxonomyName.desktop.value",
                gutenbergPath: "onloadTaxonomyName"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.onloadTaxonomyTerm.desktop.value",
                gutenbergPath: "onloadTaxonomyTerm"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.sortOrder.desktop.value",
                gutenbergPath: "sortOrder"
            },
            value: "date"
        },
        {
            path: {
                diviPath: "post.advanced.orderBy.desktop.value",
                gutenbergPath: "orderBy"
            },
            value: "DESC"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderACF.desktop.value",
                gutenbergPath: "sortOrderACF"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderACFType.desktop.value",
                gutenbergPath: "sortOrderACFType"
            },
            value: "string"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderDatePicker.desktop.value",
                gutenbergPath: "sortOrderDatePicker"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderDatePickerMethod.desktop.value",
                gutenbergPath: "sortOrderDatePickerMethod"
            },
            value: "default"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderDatePickerCustomDay.desktop.value",
                gutenbergPath: "sortOrderDatePickerCustomDay"
            },
            value: "30"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderPublishedDateMethod.desktop.value",
                gutenbergPath: "sortOrderPublishedDateMethod"
            },
            value: "last_week"
        },
        {
            path: {
                diviPath: "post.advanced.sortOrderPublishedDateCustomDay.desktop.value",
                gutenbergPath: "sortOrderPublishedDateCustomDay"
            },
            value: 30
        },
        {
            path: {
                diviPath: "post.advanced.customFieldMetaKey.desktop.value",
                gutenbergPath: "customFieldMetaKey"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.customFieldSortType.desktop.value",
                gutenbergPath: "customFieldSortType"
            },
            value: "string"
        },
        {
            path: {
                diviPath: "post.advanced.secondarySortOrder.desktop.value",
                gutenbergPath: "secondarySortOrder"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.secondarySortOrderACF.desktop.value",
                gutenbergPath: "secondarySortOrderACF"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.secondarySortOrderACFType.desktop.value",
                gutenbergPath: "secondarySortOrderACFType"
            },
            value: "string"
        },
        {
            path: {
                diviPath: "post.advanced.secondarySortOrderDatePicker.desktop.value",
                gutenbergPath: "secondarySortOrderDatePicker"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.secondaryCustomFieldMetaKey.desktop.value",
                gutenbergPath: "secondaryCustomFieldMetaKey"
            },
            value: ""
        },
        {
            path: {
                diviPath: "post.advanced.secondaryCustomFieldSortType.desktop.value",
                gutenbergPath: "secondaryCustomFieldSortType"
            },
            value: "string"
        },
        {
            path: {
                diviPath: "post.advanced.secondaryOrderBy.desktop.value",
                gutenbergPath: "secondaryOrderBy"
            },
            value: "ASC"
        },
        {
            path: {
                diviPath: "post.advanced.mainLoop.desktop.value",
                gutenbergPath: "mainLoop"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "post.advanced.disableProductsHasCat.desktop.value",
                gutenbergPath: "disableProductsHasCat"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.includeCurrentTerms.desktop.value",
                gutenbergPath: "includeCurrentTerms"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "post.advanced.groupPosts.desktop.value",
                gutenbergPath: "groupPosts"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.groupingTaxonomy.desktop.value",
                gutenbergPath: "groupingTaxonomy"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.showEmptyOnLoad.desktop.value",
                gutenbergPath: "showEmptyOnLoad"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.displayType.desktop.value",
                gutenbergPath: "displayType"
            },
            value: "default"
        },
        {
            path: {
                diviPath: "post.advanced.relationshipDirection.desktop.value",
                gutenbergPath: "relationshipDirection"
            },
            value: "forward"
        },
        {
            path: {
                diviPath: "post.advanced.suppressFilters.desktop.value",
                gutenbergPath: "suppressFilters"
            },
            value: "auto"
        },
        {
            path: {
                diviPath: "post.advanced.savedType.desktop.value",
                gutenbergPath: "savedType"
            },
            value: "wishlist"
        },
        {
            path: {
                diviPath: "post.advanced.linkedPostACF.desktop.value",
                gutenbergPath: "linkedPostACF"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.relatedPostContent.desktop.value",
                gutenbergPath: "relatedPostContent"
            },
            value: "categories"
        },
        {
            path: {
                diviPath: "post.advanced.relatedPostObject.desktop.value",
                gutenbergPath: "relatedPostObject"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.relatedPostCategories.desktop.value",
                gutenbergPath: "relatedPostCategories"
            },
            value: "default"
        },
        {
            path: {
                diviPath: "post.advanced.relatedContentTags.desktop.value",
                gutenbergPath: "relatedContentTags"
            },
            value: "default"
        },
        {
            path: {
                diviPath: "post.advanced.relatedTaxonomy.desktop.value",
                gutenbergPath: "relatedTaxonomy"
            },
            value: [
                "none"
            ]
        },
        {
            path: {
                diviPath: "post.advanced.relatedExcludeCategories.desktop.value",
                gutenbergPath: "relatedExcludeCategories"
            },
            value: []
        },
        {
            path: {
                diviPath: "post.advanced.relatedExcludeTags.desktop.value",
                gutenbergPath: "relatedExcludeTags"
            },
            value: []
        },
        {
            path: {
                diviPath: "post.advanced.relatedACF.desktop.value",
                gutenbergPath: "relatedACF"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "post.advanced.inCategoryLoop.desktop.value",
                gutenbergPath: "inCategoryLoop"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "post.advanced.specificPostObject.desktop.value",
                gutenbergPath: "specificPostObject"
            },
            diviValue: "off",
            gutenbergValue: false
        }
    ],
  },
};
