/**
 * Template Configuration System
 * Defines design and query templates for Archive Loop module
 * Supports both Divi 5 (nested paths) and Gutenberg (flat paths)
 */

import { TEMPLATE_TYPES, DESIGN_TEMPLATE_IDS, QUERY_TEMPLATE_IDS } from './template-constants.js';

import { blogGridTemplate } from './design/blog-grid.js';
import { productShowcaseTemplate } from './design/product-showcase.js';
import { imageGalleryTemplate } from './design/image-gallery.js';
import { minimalListTemplate } from './design/minimal-list.js';
import { magazineLayoutTemplate } from './design/magazine-layout.js';

import { recentPostsTemplate } from './query/recent-posts.js';
import { categoryFilterTemplate } from './query/category-filter.js';
import { dateRangeTemplate } from './query/date-range.js';
import { postsByAuthorTemplate } from './query/posts-by-author.js';
import { woocommerceOnSaleTemplate } from './query/woocommerce-on-sale.js';
import { woocommerceFeaturedTemplate } from './query/woocommerce-featured.js';

/**
 * Design Templates - Control visual presentation and layout
 */
export const designTemplates = [
  blogGridTemplate,
  productShowcaseTemplate,
  imageGalleryTemplate,
  minimalListTemplate,
  magazineLayoutTemplate,
];

/**
 * Query Templates - Control content filtering and selection
 */
export const queryTemplates = [
  recentPostsTemplate,
  categoryFilterTemplate,
  dateRangeTemplate,
  postsByAuthorTemplate,
  woocommerceOnSaleTemplate,
  woocommerceFeaturedTemplate,
];

/**
 * Get all templates (both design and query)
 * @param {boolean} includeWooCommerce - Whether to include WooCommerce templates
 * @param {boolean} includePro - Whether to include Pro templates
 * @returns {Array} Combined array of all templates
 */
export const getAllTemplates = (includeWooCommerce = true, includePro = true) => {
  let allTemplates = [...designTemplates, ...queryTemplates];
  
  if (!includeWooCommerce) {
    allTemplates = allTemplates.filter(template => !template.metadata.requiresWooCommerce);
  }
  
  if (!includePro) {
    allTemplates = allTemplates.filter(template => !template.metadata.requiresPro);
  }
  
  return allTemplates;
};

/**
 * Get templates by type
 * @param {'design'|'query'} type - Template type
 * @param {boolean} includeWooCommerce - Whether to include WooCommerce templates
 * @param {boolean} includePro - Whether to include Pro templates
 * @returns {Array} Filtered templates
 */
export const getTemplatesByType = (type, includeWooCommerce = true, includePro = true) => {
  let templates = type === TEMPLATE_TYPES.DESIGN ? designTemplates : queryTemplates;
  
  if (!includeWooCommerce) {
    templates = templates.filter(template => !template.metadata.requiresWooCommerce);
  }
  
  if (!includePro) {
    templates = templates.filter(template => !template.metadata.requiresPro);
  }
  
  return templates;
};

/**
 * Get template by ID
 * @param {string} id - Template ID
 * @returns {Object|null} Template or null if not found
 */
export const getTemplateById = (id) => {
  return getAllTemplates().find(template => template.metadata.id === id) || null;
};
