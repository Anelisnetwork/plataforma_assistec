const normalizePostType = (value) => {
  if (typeof value === 'string') {
    // Take the first post type if comma/pipe separated
    const first = value.split(/[,|]/)[0].trim();
    return first || 'post';
  }

  if (Array.isArray(value) && value.length > 0) {
    return typeof value[0] === 'string' ? value[0] : value[0].value || 'post';
  }

  return 'post';
};

export default ({ legacyAttributes }) => {
  const legacyPostType =
    legacyAttributes?.post_type_choose ??
    legacyAttributes?.post_type_choose_desktop ??
    legacyAttributes?.post_type ??
    'post';

  const postType = normalizePostType(legacyPostType);

  return {
    general: {
      advanced: {
        postType: {
          desktop: {
            value: postType,
          },
        },
      },
    },
  };
};

