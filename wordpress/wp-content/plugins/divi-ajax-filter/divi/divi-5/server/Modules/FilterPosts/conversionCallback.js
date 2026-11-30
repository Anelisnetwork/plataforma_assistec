/**
 * Custom function to extract post type from child modules or set based on custom logic
 * @param {string|Array} innerContent - The inner content containing child shortcodes
 * @returns {string} - Normalized post type value
 */
const getPostTypeFromChildren = (innerContent) => {
  if (!innerContent) {
    return null; // Return null to indicate no value found
  }

  // Handle both string and array formats
  let contentString = '';
  if (typeof innerContent === 'string') {
    contentString = innerContent;
  } else if (Array.isArray(innerContent)) {
    // If it's an array, try to stringify it or extract from blocks
    contentString = innerContent
      .map((item) => {
        if (typeof item === 'string') return item;
        if (item?.attributes?.post_type_choose) return item.attributes.post_type_choose;
        if (item?.innerContent) return Array.isArray(item.innerContent) ? item.innerContent.join('') : item.innerContent;
        return '';
      })
      .join('');
  }

  // Extract post_type_choose from child shortcodes in innerContent
  // Try multiple regex patterns to catch different formats
  const patterns = [
    /\[et_pb_de_mach_search_posts_item[^\]]*post_type_choose="([^"]+)"[^\]]*\]/g,
    /\[et_pb_de_mach_search_posts_item[^\]]*post_type_choose='([^']+)'[^\]]*\]/g,
    /post_type_choose[=:]"?([^"'\s]+)"?/g,
  ];

  for (const pattern of patterns) {
    const matches = [];
    let match;
    while ((match = pattern.exec(contentString)) !== null) {
      matches.push(match[1]);
    }

    if (matches.length > 0) {
      // Handle comma/pipe separated values - take the first one
      const firstPostType = matches[0].split(/[,|]/)[0].trim();
      if (firstPostType) {
        return firstPostType;
      }
    }
  }

  return null; // Return null to indicate no value found
};

/**
 * Custom function to determine post type based on legacy attributes or other logic
 * @param {Object} legacyAttributes - Legacy Divi 4 attributes
 * @param {string|Array} innerContent - Inner content containing child shortcodes
 * @returns {string} - Post type value
 */
const resolvePostType = (legacyAttributes, innerContent) => {
  // Option 1: Extract from child modules in innerContent (highest priority)
  const childPostType = getPostTypeFromChildren(innerContent);
  
  // Option 2: Check if there's a direct attribute in parent (if it existed in D4)
  const parentPostType = 
    legacyAttributes?.post_type_choose || 
    legacyAttributes?.post_type || 
    legacyAttributes?.post_type_choose_desktop ||
    legacyAttributes?.post_type_choose_tablet ||
    legacyAttributes?.post_type_choose_phone;

  // Priority: Use child post type if found, otherwise use parent, otherwise default
  if (childPostType && childPostType !== 'post' && childPostType !== '') {
    return childPostType;
  }

  if (parentPostType) {
    // Normalize parent post type
    if (typeof parentPostType === 'string' && parentPostType.trim() !== '') {
      const normalized = parentPostType.split(/[,|]/)[0].trim();
      if (normalized) {
        return normalized;
      }
    }
    if (Array.isArray(parentPostType) && parentPostType.length > 0) {
      const firstValue = parentPostType[0];
      if (typeof firstValue === 'string' && firstValue.trim() !== '') {
        return firstValue.trim();
      }
      if (firstValue?.value && typeof firstValue.value === 'string') {
        return firstValue.value.trim();
      }
    }
  }

  // Default fallback
  return 'post';
};

export default ({ 
  legacyAttributes, 
  legacyModuleInfo, 
  legacyShortcode, 
  shortcode,
  innerContent 
}) => {
  // The conversion system should automatically handle nested child shortcodes
  // if they are properly registered with matching d4Shortcode and parentsName
  // This callback can be used to modify parent attributes if needed
  
  // Get post type using custom function
  const postType = resolvePostType(legacyAttributes, innerContent);

  // Return the post type value to be set in the parent module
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

