/**
 * Check if WooCommerce is active
 * Uses the global window object populated by WordPress
 * @returns {boolean} True if WooCommerce is active
 */
export const isWooCommerceActive = () => {
  return window?.d5_filter_ajax_object?.isWooActive === true;
};

/**
 * Check if Pro version is active
 * Uses the global window object populated by WordPress
 * @returns {boolean} True if Pro version is active
 */
export const isPro = () => {
  return window?.d5_filter_ajax_object?.isPro === true;
};

/**
 * Get attribute value for the current platform
 * Handles nested Divi paths and flat Gutenberg paths
 * @param {Object} attrs - Current attributes object
 * @param {string} diviPath - Nested Divi path (e.g., 'loop.advanced.loopTemplates.desktop.value')
 * @param {string} gutenbergPath - Flat Gutenberg path (e.g., 'loopTemplates')
 * @param {boolean} isDivi - Whether using Divi platform
 * @returns {*} Attribute value
 */
export const getAttributeValue = (attrs, diviPath, gutenbergPath, isDivi = true) => {
  if (isDivi) {
    const pathParts = diviPath.split('.');
    let value = attrs;
    for (const part of pathParts) {
      value = value?.[part];
      if (value === undefined) break;
    }
    return value;
  } else {
    return attrs?.[gutenbergPath];
  }
};

/**
 * Set attribute value for the current platform
 * @param {Object} attrs - Current attributes object
 * @param {string} diviPath - Nested Divi path
 * @param {string} gutenbergPath - Flat Gutenberg path
 * @param {*} value - Value to set
 * @param {boolean} isDivi - Whether using Divi platform
 * @returns {Object} Updated attributes
 */
export const setAttributeValue = (attrs, diviPath, gutenbergPath, value, isDivi = true) => {
  const newAttrs = { ...attrs };
  
  if (isDivi) {
    const pathParts = diviPath.split('.');
    let current = newAttrs;
    
    for (let i = 0; i < pathParts.length - 1; i++) {
      const part = pathParts[i];
      current[part] = current[part] ? { ...current[part] } : {};
      current = current[part];
    }
    
    current[pathParts[pathParts.length - 1]] = value;
  } else {
    newAttrs[gutenbergPath] = value;
  }
  
  return newAttrs;
};
