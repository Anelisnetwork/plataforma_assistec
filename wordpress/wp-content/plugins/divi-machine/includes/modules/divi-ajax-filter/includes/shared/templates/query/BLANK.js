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

export const last_7_daysTemplate = {
  metadata: {
    id: QUERY_TEMPLATE_IDS.LAST_7_DAYS,
    name: 'Last 7 Days',
    description: 'Show posts from the last 7 days.',
    previewImage: `${getPluginUrl()}includes/shared/templates/images/last-7-days.png`,
    category: 'blog',
    type: TEMPLATE_TYPES.QUERY,
    requiresPro: true,
  },
  settings: {
    querySettings: [
        {
            path: {
                diviPath: "post.advanced.type.desktop.value",
                gutenbergPath: "type"
            },
            value: [
                "product"
            ]
        },
        {
            path: {
                diviPath: "post.advanced.test.desktop.value",
                gutenbergPath: "test"
            },
            value: "post"
        },
        {
            path: {
                diviPath: "post.advanced.testing.desktop.value",
                gutenbergPath: "testing"
            },
            value: "post"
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
            value: false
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
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "post.advanced.featuredProductsOnly.desktop.value",
                gutenbergPath: "featuredProductsOnly"
            },
            value: false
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
            value: "default"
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
    loopTemplate: [
        {
            path: {
                diviPath: "loop.advanced.loopStyle.desktop.value",
                gutenbergPath: "loopStyle"
            },
            value: "on"
        },
        {
            path: {
                diviPath: "loop.advanced.shortcodeName.desktop.value",
                gutenbergPath: "shortcodeName"
            },
            value: "de_loop_template_shortcode"
        },
        {
            path: {
                diviPath: "loop.advanced.loopTemplates.desktop.value",
                gutenbergPath: "loopTemplates"
            },
            value: "product-default"
        },
        {
            path: {
                diviPath: "loop.advanced.loopTemplatesCustom.desktop.value",
                gutenbergPath: "loopTemplatesCustom"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "loop.advanced.loopLayout.desktop.value",
                gutenbergPath: "loopLayout"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "loop.advanced.linkWholeGrid.desktop.value",
                gutenbergPath: "linkWholeGrid"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loop.advanced.linkWholeGridExternal.desktop.value",
                gutenbergPath: "linkWholeGridExternal"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loop.advanced.externalACF.desktop.value",
                gutenbergPath: "externalACF"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "loop.advanced.linkWholeGridNewTab.desktop.value",
                gutenbergPath: "linkWholeGridNewTab"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loop.advanced.showInSection.desktop.value",
                gutenbergPath: "showInSection"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loop.advanced.contentSectionSelector.desktop.value",
                gutenbergPath: "contentSectionSelector"
            },
            value: ""
        },
        {
            path: {
                diviPath: "loop.advanced.contentSectionLayout.desktop.value",
                gutenbergPath: "contentSectionLayout"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "loop.advanced.showSameRowMobile.desktop.value",
                gutenbergPath: "showSameRowMobile"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loop.advanced.buttonAlignment.desktop.value",
                gutenbergPath: "buttonAlignment"
            },
            value: "justified"
        }
    ],
    grid: [
        {
            path: {
                diviPath: "grid.advanced.style.desktop.value",
                gutenbergPath: "style"
            },
            value: "grid"
        },
        {
            path: {
                diviPath: "grid.advanced.masonryAjaxBuffer.desktop.value",
                gutenbergPath: "masonryAjaxBuffer"
            },
            value: "500"
        },
        {
            path: {
                diviPath: "grid.advanced.equalHeight.desktop.value",
                gutenbergPath: "equalHeight"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "grid.advanced.alignLastModule.desktop.value",
                gutenbergPath: "alignLastModule"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "grid.advanced.columns.desktop.value",
                gutenbergPath: "columns"
            },
            value: "3"
        },
        {
            path: {
                diviPath: "grid.advanced.customGutter.desktop.value",
                gutenbergPath: "customGutter"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "grid.advanced.customGutterGap.desktop.value",
                gutenbergPath: "customGutterGap"
            },
            value: "25"
        },
        {
            path: {
                diviPath: "grid.advanced.customGutterColumns.desktop.value",
                gutenbergPath: "customGutterColumns"
            },
            value: "25"
        }
    ],
    listGrid: [
        {
            path: {
                diviPath: "listGrid.advanced.listPosition.desktop.value",
                gutenbergPath: "listPosition"
            },
            value: "left"
        },
        {
            path: {
                diviPath: "listGrid.advanced.defaultState.desktop.value",
                gutenbergPath: "defaultState"
            },
            value: "grid"
        },
        {
            path: {
                diviPath: "listGrid.advanced.listCookieTime.desktop.value",
                gutenbergPath: "listCookieTime"
            },
            value: "30"
        },
        {
            path: {
                diviPath: "listGrid.advanced.gridViewIcon.desktop.value",
                gutenbergPath: "gridViewIcon"
            },
            value: {
                unicode: "&#xe08c;",
                type: "divi",
                weight: "900"
            }
        },
        {
            path: {
                diviPath: "listGrid.advanced.listViewIcon.desktop.value",
                gutenbergPath: "listViewIcon"
            },
            value: {
                unicode: "&#xF03A",
                type: "divi",
                weight: "900"
            }
        },
        {
            path: {
                diviPath: "listGrid.advanced.iconColor.desktop.value",
                gutenbergPath: "iconColor"
            },
            value: "#000000"
        },
        {
            path: {
                diviPath: "listGrid.advanced.hoverIconColor.desktop.value",
                gutenbergPath: "hoverIconColor"
            },
            value: "#000000"
        },
        {
            path: {
                diviPath: "listGrid.advanced.activeIconColor.desktop.value",
                gutenbergPath: "activeIconColor"
            },
            value: ""
        },
        {
            path: {
                diviPath: "listGrid.advanced.iconBackgroundColor.desktop.value",
                gutenbergPath: "iconBackgroundColor"
            },
            value: ""
        },
        {
            path: {
                diviPath: "listGrid.advanced.hoverIconBackgroundColor.desktop.value",
                gutenbergPath: "hoverIconBackgroundColor"
            },
            value: ""
        },
        {
            path: {
                diviPath: "listGrid.advanced.activeIconBackgroundColor.desktop.value",
                gutenbergPath: "activeIconBackgroundColor"
            },
            value: ""
        },
        {
            path: {
                diviPath: "listGrid.advanced.iconSpacing.desktop.value",
                gutenbergPath: "iconSpacing"
            },
            value: {
                padding: {
                    top: "7px",
                    right: "7px",
                    bottom: "7px",
                    left: "7px"
                },
                margin: {
                    top: "0px",
                    right: "10px",
                    bottom: "0px",
                    left: "0px"
                }
            }
        },
        {
            path: {
                diviPath: "listGrid.advanced.iconBorderStyles.desktop.value",
                gutenbergPath: "iconBorderStyles"
            },
            value: {
                radius: {
                    top: "0px",
                    right: "10px",
                    bottom: "0px",
                    left: "0px"
                }
            }
        },
        {
            path: {
                diviPath: "listGrid.advanced.iconBoxShadow.desktop.value",
                gutenbergPath: "iconBoxShadow"
            },
            value: []
        }
    ],
    preloader: [
        {
            path: {
                diviPath: "preloader.advanced.animation.desktop.value",
                gutenbergPath: "animation"
            },
            value: "load-6"
        },
        {
            path: {
                diviPath: "preloader.advanced.color.desktop.value",
                gutenbergPath: "color"
            },
            value: "#000000"
        },
        {
            path: {
                diviPath: "preloader.advanced.background.desktop.value",
                gutenbergPath: "background"
            },
            value: ""
        }
    ],
    noResults: [
        {
            path: {
                diviPath: "noResults.advanced.text.desktop.value",
                gutenbergPath: "text"
            },
            value: "Sorry, No posts."
        },
        {
            path: {
                diviPath: "noResults.advanced.layout.desktop.value",
                gutenbergPath: "layout"
            },
            value: "none"
        }
    ],
    loadMore: [
        {
            path: {
                diviPath: "loadMore.advanced.enable.desktop.value",
                gutenbergPath: "enable"
            },
            value: "pagination"
        },
        {
            path: {
                diviPath: "loadMore.advanced.paginationPosition.desktop.value",
                gutenbergPath: "paginationPosition"
            },
            value: "bottom"
        },
        {
            path: {
                diviPath: "loadMore.advanced.scrollTo.desktop.value",
                gutenbergPath: "scrollTo"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loadMore.advanced.scrollToOffset.desktop.value",
                gutenbergPath: "scrollToOffset"
            },
            value: "0"
        },
        {
            path: {
                diviPath: "loadMore.advanced.text.desktop.value",
                gutenbergPath: "text"
            },
            value: "Load More"
        },
        {
            path: {
                diviPath: "loadMore.advanced.textLoading.desktop.value",
                gutenbergPath: "textLoading"
            },
            value: "Loading..."
        },
        {
            path: {
                diviPath: "loadMore.advanced.loadmoreAlign.desktop.value",
                gutenbergPath: "loadmoreAlign"
            },
            value: "center"
        },
        {
            path: {
                diviPath: "loadMore.advanced.paginationBgColor.desktop.value",
                gutenbergPath: "paginationBgColor"
            },
            value: "#ffffff"
        },
        {
            path: {
                diviPath: "loadMore.advanced.paginationActiveBgColor.desktop.value",
                gutenbergPath: "paginationActiveBgColor"
            },
            value: "#ebe9eb"
        }
    ],
    showSortingMenu: [
        {
            path: {
                diviPath: "showSortingMenu.advanced.enable.desktop.value",
                gutenbergPath: "enable"
            },
            diviValue: "off",
            gutenbergValue: false
        }
    ],
    resultCount: [
        {
            path: {
                diviPath: "resultCount.advanced.enable.desktop.value",
                gutenbergPath: "enable"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "resultCount.advanced.position.desktop.value",
                gutenbergPath: "position"
            },
            value: "top"
        },
        {
            path: {
                diviPath: "resultCount.advanced.countSingleText.desktop.value",
                gutenbergPath: "countSingleText"
            },
            value: "Showing the only result"
        },
        {
            path: {
                diviPath: "resultCount.advanced.countAllText.desktop.value",
                gutenbergPath: "countAllText"
            },
            value: "Showing all %d results"
        },
        {
            path: {
                diviPath: "resultCount.advanced.countMultipleText.desktop.value",
                gutenbergPath: "countMultipleText"
            },
            value: "Showing %d-%d of %d results"
        }
    ],
    map: [
        {
            path: {
                diviPath: "map.advanced.hasMap.desktop.value",
                gutenbergPath: "hasMap"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "map.advanced.selector.desktop.value",
                gutenbergPath: "selector"
            },
            value: ""
        },
        {
            path: {
                diviPath: "map.advanced.showAll.desktop.value",
                gutenbergPath: "showAll"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "map.advanced.showAllCount.desktop.value",
                gutenbergPath: "showAllCount"
            },
            value: "-1"
        },
        {
            path: {
                diviPath: "map.advanced.infoviewLayout.desktop.value",
                gutenbergPath: "infoviewLayout"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "map.advanced.customIcon.desktop.value",
                gutenbergPath: "customIcon"
            },
            value: ""
        },
        {
            path: {
                diviPath: "map.advanced.tooltipShortcode.desktop.value",
                gutenbergPath: "tooltipShortcode"
            },
            value: ""
        },
        {
            path: {
                diviPath: "map.advanced.infoviewLayoutAjax.desktop.value",
                gutenbergPath: "infoviewLayoutAjax"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "map.advanced.hideMarketLabel.desktop.value",
                gutenbergPath: "hideMarketLabel"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "map.advanced.cluster.desktop.value",
                gutenbergPath: "cluster"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "map.advanced.centerFirstPost.desktop.value",
                gutenbergPath: "centerFirstPost"
            },
            diviValue: "on",
            gutenbergValue: true
        }
    ],
    elements: [
        {
            path: {
                diviPath: "loopTemplates.advanced.loopProductShadow.desktop.value",
                gutenbergPath: "loopTemplatesLoopProductShadow"
            },
            value: []
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.enablePrice.desktop.value",
                gutenbergPath: "loopTemplatesEnablePrice"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.enableRating.desktop.value",
                gutenbergPath: "loopTemplatesEnableRating"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.enableExcerpt.desktop.value",
                gutenbergPath: "loopTemplatesEnableExcerpt"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.showExcerptListView.desktop.value",
                gutenbergPath: "loopTemplatesShowExcerptListView"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.enableAddToCart.desktop.value",
                gutenbergPath: "loopTemplatesEnableAddToCart"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.enableVariations.desktop.value",
                gutenbergPath: "loopTemplatesEnableVariations"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.enableOverlay.desktop.value",
                gutenbergPath: "loopTemplatesEnableOverlay"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.featuredImage.desktop.value",
                gutenbergPath: "loopTemplatesFeaturedImage"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.featuredImageSize.desktop.value",
                gutenbergPath: "loopTemplatesFeaturedImageSize"
            },
            value: "full"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.postTitle.desktop.value",
                gutenbergPath: "loopTemplatesPostTitle"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.readMore.desktop.value",
                gutenbergPath: "loopTemplatesReadMore"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.readMoreText.desktop.value",
                gutenbergPath: "loopTemplatesReadMoreText"
            },
            value: "Read More"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.buttonFullwidth.desktop.value",
                gutenbergPath: "loopTemplatesButtonFullwidth"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.author.desktop.value",
                gutenbergPath: "loopTemplatesAuthor"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.date.desktop.value",
                gutenbergPath: "loopTemplatesDate"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.dateFormat.desktop.value",
                gutenbergPath: "loopTemplatesDateFormat"
            },
            value: "F j, Y"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.categories.desktop.value",
                gutenbergPath: "loopTemplatesCategories"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.showCategoriesCount.desktop.value",
                gutenbergPath: "loopTemplatesShowCategoriesCount"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.tags.desktop.value",
                gutenbergPath: "loopTemplatesTags"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.contentDisplay.desktop.value",
                gutenbergPath: "loopTemplatesContentDisplay"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.excerptLength.desktop.value",
                gutenbergPath: "loopTemplatesExcerptLength"
            },
            value: "270"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.excerptMoreText.desktop.value",
                gutenbergPath: "loopTemplatesExcerptMoreText"
            },
            value: "..."
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.excerptFunctionality.desktop.value",
                gutenbergPath: "loopTemplatesExcerptFunctionality"
            },
            value: "expand"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.commentCount.desktop.value",
                gutenbergPath: "loopTemplatesCommentCount"
            },
            diviValue: "off",
            gutenbergValue: false
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.metaSeparator.desktop.value",
                gutenbergPath: "loopTemplatesMetaSeparator"
            },
            value: "|"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.contentVisibility.desktop.value",
                gutenbergPath: "loopTemplatesContentVisibility"
            },
            value: "hover"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.imageHoverAnimation.desktop.value",
                gutenbergPath: "loopTemplatesImageHoverAnimation"
            },
            value: "none"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.contentAlignment.desktop.value",
                gutenbergPath: "loopTemplatesContentAlignment"
            },
            value: "center_center"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.colorTheme.desktop.value",
                gutenbergPath: "loopTemplatesColorTheme"
            },
            value: "light"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.sameHeight.desktop.value",
                gutenbergPath: "loopTemplatesSameHeight"
            },
            diviValue: "on",
            gutenbergValue: true
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.imageMinHeight.desktop.value",
                gutenbergPath: "loopTemplatesImageMinHeight"
            },
            value: "150px"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.imageMaxHeight.desktop.value",
                gutenbergPath: "loopTemplatesImageMaxHeight"
            },
            value: "500px"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.overlayColor.desktop.value",
                gutenbergPath: "loopTemplatesOverlayColor"
            },
            value: "rgba(0,0,0,0.5)"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.loopItemBackgroundColor.desktop.value",
                gutenbergPath: "loopTemplatesLoopItemBackgroundColor"
            },
            value: "#f3f3f3"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.itemSeparatorColor.desktop.value",
                gutenbergPath: "loopTemplatesItemSeparatorColor"
            },
            value: "#666666"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.saleBadgeColor.desktop.value",
                gutenbergPath: "loopTemplatesSaleBadgeColor"
            },
            value: "#cf5653"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.ratingStarColor.desktop.value",
                gutenbergPath: "loopTemplatesRatingStarColor"
            },
            value: "var(--gcid-primary-color)"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.iconHoverColor.desktop.value",
                gutenbergPath: "loopTemplatesIconHoverColor"
            },
            value: "var(--gcid-primary-color)"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.hoverOverlayColor.desktop.value",
                gutenbergPath: "loopTemplatesHoverOverlayColor"
            },
            value: "#ffffffe6"
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.hoverIcon.desktop.value",
                gutenbergPath: "loopTemplatesHoverIcon"
            },
            value: {
                unicode: "&#xe08c;",
                type: "divi",
                weight: "900"
            }
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.itemSpacing.decoration.spacing.desktop.value",
                gutenbergPath: "loopTemplatesItemSpacing"
            },
            value: {
                padding: {
                    top: "",
                    right: "",
                    bottom: "",
                    left: ""
                }
            }
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.itemBorderStyles.desktop.value",
                gutenbergPath: "loopTemplatesItemBorderStyles"
            },
            value: {
                radius: {
                    top: "",
                    right: "",
                    bottom: "",
                    left: ""
                }
            }
        },
        {
            path: {
                diviPath: "loopTemplates.advanced.itemBoxShadow.desktop.value",
                gutenbergPath: "loopTemplatesItemBoxShadow"
            },
            value: {
                horizontal: "0px",
                vertical: "2px",
                blur: "18px",
                spread: "0px",
                position: "outer",
                color: "rgba(0, 0, 0, 0.3)",
                style: "preset1"
            }
        }
    ],
    productLoopTitle: [
        {
            path: {
                diviPath: "productLoopTitle.decoration.font.font.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                size: "18px",
                lineHeight: "1em",
                textAlign: "center",
                weight: "600"
            }
        }
    ],
    productLoopPrice: [
        {
            path: {
                diviPath: "productLoopPrice.decoration.font.font.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                textAlign: "center",
                color: "#7f7f7f"
            }
        }
    ],
    cartButtonLoopTemplate: [
        {
            path: {
                diviPath: "cartButtonLoopTemplate.decoration.button.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                enable: "on",
                icon: {
                    enable: "on",
                    settings: {
                        unicode: "&#xe015;",
                        type: "divi",
                        weight: "400"
                    },
                    color: "#ffffff",
                    placement: "right",
                    onHover: "on"
                }
            }
        },
        {
            path: {
                diviPath: "cartButtonLoopTemplate.decoration.background.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                color: "#000000"
            }
        },
        {
            path: {
                diviPath: "cartButtonLoopTemplate.decoration.border.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                styles: {
                    all: {
                        color: "#000000"
                    }
                },
                radius: {
                    topLeft: "100px",
                    topRight: "100px",
                    bottomLeft: "100px",
                    bottomRight: "100px",
                    sync: "on"
                }
            }
        },
        {
            path: {
                diviPath: "cartButtonLoopTemplate.decoration.font.font.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                color: "#ffffff",
                textAlign: ""
            }
        },
        {
            path: {
                diviPath: "cartButtonLoopTemplate.decoration.spacing.desktop.value",
                gutenbergPath: "decoration"
            },
            value: {
                margin: {
                    top: "10px",
                    syncVertical: "off",
                    syncHorizontal: "off"
                }
            }
        }
    ]
},
};
