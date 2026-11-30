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
