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

export const postsByAuthorTemplate = {
  metadata: {
    id: QUERY_TEMPLATE_IDS.POSTS_AUTHOR,
    name: 'Posts by Author',
    description: 'Show posts by a specific author',
    previewImage: `${getPluginUrl()}includes/shared/templates/images/query/author-posts.png`,
    category: 'filter',
    type: TEMPLATE_TYPES.QUERY,
    requiresConfiguration: true,
    configurationFields: [
      {
        type: 'select',
        name: 'selectedAuthor',
        label: 'Select Author',
        description: 'Choose which author to display posts for',
        endpoint: 'get-authors',
        required: true,
        applyTo: {
          diviPath: 'post.advanced.authorFilter.desktop.value',
          gutenbergPath: 'authorFilter',
        }
      }
    ]
  },
  settings: {
    post: [
      {
        path: {
          diviPath: 'post.advanced.type.desktop.value',
          gutenbergPath: 'type',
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
      {
        path: {
          diviPath: 'post.advanced.stickyOnly.desktop.value',
          gutenbergPath: 'stickyOnly',
        },
        diviValue: 'off',
        gutenbergValue: false,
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
