/**
 * Template Utilities
 * Additional helper functions for working with Archive Loop templates
 * Extends functionality from ../templates/template-config.js
 */

import {
  TEMPLATE_TYPES,
  DESIGN_TEMPLATE_IDS,
  QUERY_TEMPLATE_IDS,
} from '../templates/template-constants';

import {
  designTemplates,
  queryTemplates,
  getAllTemplates,
  getTemplatesByType,
  getTemplateById,
} from '../templates/template-config';

import { isWooCommerceActive, isPro } from '../templates/utils';

export {
  designTemplates,
  queryTemplates,
  getAllTemplates,
  getTemplatesByType,
  getTemplateById,
  TEMPLATE_TYPES,
  DESIGN_TEMPLATE_IDS,
  QUERY_TEMPLATE_IDS,
  isWooCommerceActive,
  isPro,
};

/**
 * Get templates filtered by category
 * @param {string} category - Category to filter by (e.g., 'blog', 'ecommerce', 'media')
 * @param {boolean} includeWooCommerce - Whether to include WooCommerce templates
 * @param {boolean} includePro - Whether to include Pro templates (default: auto-detect)
 * @returns {Array} Filtered templates
 */
export const getTemplatesByCategory = (category, includeWooCommerce = true, includePro = null) => {
  const shouldIncludePro = includePro !== null ? includePro : isPro();
  const allTemplates = getAllTemplates(includeWooCommerce, shouldIncludePro);
  
  return allTemplates.filter(template => template.metadata.category === category);
};

/**
 * Get all design templates
 * Convenience wrapper for getTemplatesByType(TEMPLATE_TYPES.DESIGN)
 * @param {boolean} includeWooCommerce - Whether to include WooCommerce templates
 * @param {boolean} includePro - Whether to include Pro templates (default: auto-detect)
 * @returns {Array} Design templates
 */
export const getAllDesignTemplates = (includeWooCommerce = true, includePro = null) => {
  const shouldIncludePro = includePro !== null ? includePro : isPro();
  return getTemplatesByType(TEMPLATE_TYPES.DESIGN, includeWooCommerce, shouldIncludePro);
};

/**
 * Get all query templates with optional WooCommerce filtering
 * Convenience wrapper for getTemplatesByType(TEMPLATE_TYPES.QUERY)
 * Automatically filters WooCommerce and Pro templates based on environment
 * @param {boolean} includeWooCommerce - Whether to include WooCommerce templates (default: auto-detect)
 * @param {boolean} includePro - Whether to include Pro templates (default: auto-detect)
 * @returns {Array} Query templates
 */
export const getAllQueryTemplates = (includeWooCommerce = null, includePro = null) => {
  const shouldIncludeWoo = includeWooCommerce !== null 
    ? includeWooCommerce 
    : isWooCommerceActive();
  
  const shouldIncludePro = includePro !== null ? includePro : isPro();
  
  return getTemplatesByType(TEMPLATE_TYPES.QUERY, shouldIncludeWoo, shouldIncludePro);
};

/**
 * Get template preview data
 * @param {string} templateId - Template ID
 * @returns {Object|null} Preview data object or null if template not found
 * @property {string} previewImage - Path to preview image
 * @property {string} name - Template name
 * @property {string} description - Template description
 * @property {string} category - Template category
 * @property {string} type - Template type ('design' or 'query')
 * @property {boolean} requiresWooCommerce - Whether template requires WooCommerce
 * @property {boolean} requiresPro - Whether template requires Pro version
 */
export const getTemplatePreview = (templateId) => {
  const template = getTemplateById(templateId);
  
  if (!template) {
    return null;
  }
  
  return {
    previewImage: template.metadata.previewImage,
    name: template.metadata.name,
    description: template.metadata.description,
    category: template.metadata.category,
    type: template.metadata.type,
    requiresWooCommerce: template.metadata.requiresWooCommerce || false,
    requiresPro: template.metadata.requiresPro || false,
  };
};

/**
 * Validate template structure
 * Checks if a template object has all required fields and proper structure
 * @param {Object} template - Template object to validate
 * @returns {Object} Validation result
 * @property {boolean} valid - Whether template is valid
 * @property {Array<string>} errors - Array of error messages
 */
export const validateTemplate = (template) => {
  const errors = [];
  
  if (!template) {
    return {
      valid: false,
      errors: ['Template is null or undefined'],
    };
  }
  
  if (!template.metadata) {
    errors.push('Template is missing metadata object');
  } else {
    const requiredMetadataFields = ['id', 'name', 'description', 'category', 'type'];
    requiredMetadataFields.forEach(field => {
      if (!template.metadata[field]) {
        errors.push(`Template metadata is missing required field: ${field}`);
      }
    });
    
    if (template.metadata.type && 
        template.metadata.type !== TEMPLATE_TYPES.DESIGN && 
        template.metadata.type !== TEMPLATE_TYPES.QUERY) {
      errors.push(`Invalid template type: ${template.metadata.type}. Must be 'design' or 'query'`);
    }
  }
  
  if (!template.settings) {
    errors.push('Template is missing settings object');
  } else {
    const settingGroups = Object.keys(template.settings);
    if (settingGroups.length === 0) {
      errors.push('Template settings object is empty');
    }
    
    settingGroups.forEach(groupName => {
      const settings = template.settings[groupName];
      if (!Array.isArray(settings)) {
        errors.push(`Settings group '${groupName}' is not an array`);
        return;
      }
      
      settings.forEach((setting, index) => {
        if (!setting.path) {
          errors.push(`Setting ${index} in group '${groupName}' is missing path object`);
        } else {
          if (!setting.path.diviPath) {
            errors.push(`Setting ${index} in group '${groupName}' is missing path.diviPath`);
          }
          if (!setting.path.gutenbergPath) {
            errors.push(`Setting ${index} in group '${groupName}' is missing path.gutenbergPath`);
          }
        }
        
        if (setting.value === undefined && setting.diviValue === undefined && setting.gutenbergValue === undefined) {
          errors.push(`Setting ${index} in group '${groupName}' is missing value (needs value, diviValue, or gutenbergValue)`);
        }
      });
    });
  }
  

  
  return {
    valid: errors.length === 0,
    errors,
  };
};
