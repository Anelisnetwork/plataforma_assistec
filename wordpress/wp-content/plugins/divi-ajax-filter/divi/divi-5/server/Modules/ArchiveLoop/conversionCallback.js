
const normalizeSlug = (value) => {
  if (typeof value !== 'string') {
    return '';
  }

  return value.trim().toLowerCase();
};

const resolveLegacySlug = ({
  legacyModuleInfo,
  legacyShortcode,
  shortcode,
  legacyAttributes,
}) => {
  const candidates = [
    legacyModuleInfo?.slug,
    legacyModuleInfo?.shortcode,
    legacyModuleInfo?.d4Shortcode,
    legacyModuleInfo?.moduleSlug,
    legacyModuleInfo?.legacyShortcode,
    legacyShortcode,
    shortcode,
    legacyAttributes?.shortcode_tag,
    legacyAttributes?.module_slug,
    legacyAttributes?.moduleClass,
    legacyAttributes?.module_class,
  ];

  for (const candidate of candidates) {
    const normalized = normalizeSlug(candidate);
    if (normalized) {
      return normalized;
    }
  }

  return '';
};

const resolveLoopTemplateDefault = (legacySlug, legacyAttributes) => {
  const slug = normalizeSlug(legacySlug);
  const isProductLoop =
    slug.includes('db_filter_loop') ||
    slug.includes('db_shop_loop') ||
    slug.includes('divi-ajax-filter');
  const isMachineLoop =
    slug.includes('de_mach_archive_loop') ||
    slug.includes('divi_machine');

  if (isProductLoop) {
    return 'product-default';
  }

  if (isMachineLoop) {
    return 'divi-blog';
  }

  if (typeof legacyAttributes?.loop_style !== 'undefined') {
    return 'divi-blog';
  }

  if (typeof legacyAttributes?.cat_loop_style !== 'undefined') {
    return 'product-default';
  }

  return 'divi-blog';
};

export default ({
  legacyAttributes,
  legacyModuleInfo,
  legacyShortcode,
  shortcode,
}) => {
  // Get post type from various possible attribute names
  const legacyPostType =
    legacyAttributes?.post_type_choose ??
    legacyAttributes?.post_type ??
    legacyAttributes?.post_type_choose_desktop ??
    legacyAttributes?.post_type_choose_tablet ??
    legacyAttributes?.post_type_choose_phone;

  const normalizePostTypes = (value) => {
    if (Array.isArray(value)) {
      return value.filter(Boolean);
    }

    if (typeof value === 'string' && value.trim() !== '') {
      const trimmed = value.trim();
      // If it contains comma or pipe, split it
      if (trimmed.includes(',') || trimmed.includes('|')) {
        return trimmed
          .split(/[,|]/)
          .map((item) => item.trim())
          .filter(Boolean);
      }
      // Single string value - return as array with single element
      return [trimmed];
    }

    return [];
  };

  const postTypeValues = normalizePostTypes(legacyPostType);

  const legacyLoopTemplate =
    typeof legacyAttributes?.loop_templates === 'string' &&
    legacyAttributes.loop_templates.trim() !== ''
      ? legacyAttributes.loop_templates
      : null;

  const legacySlug = resolveLegacySlug({
    legacyModuleInfo,
    legacyShortcode,
    shortcode,
    legacyAttributes,
  });

  const loopTemplateDefault = resolveLoopTemplateDefault(
    legacySlug,
    legacyAttributes,
  );

  // Determine final loop template value
  // If loopTemplateDefault is 'product-default' (for product loops), use it
  // unless user explicitly set a different template in D4
  // D4's default is 'divi-blog', so if legacyLoopTemplate is 'divi-blog' or empty,
  // we should use the smart default based on module type
  let finalLoopTemplate = loopTemplateDefault;
  if (legacyLoopTemplate && legacyLoopTemplate !== 'divi-blog') {
    // User explicitly chose a non-default template in D4, preserve it
    finalLoopTemplate = legacyLoopTemplate;
  }

  // Ensure post type is always set - callback return overrides conversion outline mapping
  // Default to 'product' for ArchiveLoop (matching Divi 4 default)
  return {
    post: {
      advanced: {
        type: {
          desktop: {
            value: postTypeValues.length > 0
              ? postTypeValues
              : ['product'],
          },
        },
      },
    },
    loop: {
      advanced: {
        loopTemplates: {
          desktop: {
            value: finalLoopTemplate,
          },
        },
      },
    },
  };
};
