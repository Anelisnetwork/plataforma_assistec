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
