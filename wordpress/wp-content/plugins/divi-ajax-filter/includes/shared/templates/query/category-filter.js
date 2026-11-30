import { QUERY_TEMPLATE_IDS, TEMPLATE_TYPES } from '../template-constants.js';

const getPluginUrl = () => {
  if (typeof window !== 'undefined' && window.d5_filter_ajax_object?.de_df_plugin_url) {
    return window.d5_filter_ajax_object.de_df_plugin_url;
  }
  if (typeof window !== 'undefined' && window.diviAjaxFilterData?.de_df_plugin_url) {
    return window.diviAjaxFilterData.de_df_plugin_url;
  }
  return '';
};

export const categoryFilterTemplate = {
  metadata: {
    id: QUERY_TEMPLATE_IDS.CATEGORY_FILTER,
    name: 'Category Filter',
    description: 'Show posts from specific categories',
    previewImage: `${getPluginUrl()}includes/shared/templates/images/query/category-filter.png`,
    category: 'filter',
    type: TEMPLATE_TYPES.QUERY,
    requiresConfiguration: true,
    configurationFields: [
      {
        type: 'checkbox-group',
        name: 'selectedCategories',
        label: 'Select Categories',
        description: 'Choose which categories to display in your loop',
        endpoint: 'get-categories',
        required: true,
        applyTo: {
          diviPath: 'post.advanced.includeCategories.desktop.value',
          gutenbergPath: 'includeCategories',
        }
      }
    ]
  },
  settings: {
    post: [
      {
        path: {
          diviPath: 'post.advanced.type.desktop.value',
          gutenbergPath: 'postType',
        },
        value: ['post'],
      },
      {
        path: {
          diviPath: 'post.advanced.status.desktop.value',
          gutenbergPath: 'postStatus',
        },
        value: 'publish',
      },
    ],
    sorting: [
      {
        path: {
          diviPath: 'post.advanced.sortOrder.desktop.value',
          gutenbergPath: 'postSortOrder',
        },
        value: 'date',
      },
      {
        path: {
          diviPath: 'post.advanced.orderBy.desktop.value',
          gutenbergPath: 'postOrderBy',
        },
        value: 'DESC',
      },
    ],
  },
};
