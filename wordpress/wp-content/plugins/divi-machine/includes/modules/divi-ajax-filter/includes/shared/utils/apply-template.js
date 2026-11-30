/**
 * Apply Template Utility
 * Main application logic for applying template settings to module attributes
 * Handles both design and query templates, either separately or combined
 */

import { getTemplateById } from '../templates/template-config';
import { validateTemplate } from './template-utils';
import { 
  mapDesignTemplate, 
  mapQueryTemplate, 
  combineTemplates,
  detectPlatform,
  convertValueForPlatform 
} from './attribute-mapper';

/**
 * Apply a design template to module attributes
 * @param {string|Object} template - Template ID or template object
 * @param {Object} currentAttrs - Current module attributes
 * @param {'divi'|'gutenberg'} platform - Target platform (optional, auto-detected)
 * @returns {Object} Result object
 * @property {boolean} success - Whether application succeeded
 * @property {Object} attrs - Updated attributes
 * @property {Array<string>} errors - Error messages if any
 * @property {Object} template - The template that was applied
 */
export const applyDesignTemplate = (template, currentAttrs, platform = null) => {
  const targetPlatform = platform || detectPlatform();
  const templateObj = typeof template === 'string' ? getTemplateById(template) : template;
  
  if (!templateObj) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: ['Template not found'],
      template: null,
    };
  }
  
  const validation = validateTemplate(templateObj);
  if (!validation.valid) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: validation.errors,
      template: templateObj,
    };
  }
  
  if (templateObj.metadata.type !== 'design') {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Template ${templateObj.metadata.id} is not a design template`],
      template: templateObj,
    };
  }
  
  try {
    const updatedAttrs = mapDesignTemplate(
      templateObj.settings,
      targetPlatform,
      currentAttrs
    );
    
    return {
      success: true,
      attrs: updatedAttrs,
      errors: [],
      template: templateObj,
    };
  } catch (error) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Failed to apply design template: ${error.message}`],
      template: templateObj,
    };
  }
};

/**
 * Apply a query template to module attributes
 * @param {string|Object} template - Template ID or template object
 * @param {Object} currentAttrs - Current module attributes
 * @param {'divi'|'gutenberg'} platform - Target platform (optional, auto-detected)
 * @returns {Object} Result object
 * @property {boolean} success - Whether application succeeded
 * @property {Object} attrs - Updated attributes
 * @property {Array<string>} errors - Error messages if any
 * @property {Object} template - The template that was applied
 */
export const applyQueryTemplate = (template, currentAttrs, platform = null) => {
  const targetPlatform = platform || detectPlatform();
  const templateObj = typeof template === 'string' ? getTemplateById(template) : template;
  
  if (!templateObj) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: ['Template not found'],
      template: null,
    };
  }
  
  const validation = validateTemplate(templateObj);
  if (!validation.valid) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: validation.errors,
      template: templateObj,
    };
  }
  
  if (templateObj.metadata.type !== 'query') {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Template ${templateObj.metadata.id} is not a query template`],
      template: templateObj,
    };
  }
  
  try {
    const updatedAttrs = mapQueryTemplate(
      templateObj.settings,
      targetPlatform,
      currentAttrs
    );
    
    return {
      success: true,
      attrs: updatedAttrs,
      errors: [],
      template: templateObj,
    };
  } catch (error) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Failed to apply query template: ${error.message}`],
      template: templateObj,
    };
  }
};

/**
 * Apply both design and query templates to module attributes
 * Main entry point for template application
 * @param {string|Object} designTemplate - Design template ID or object (optional)
 * @param {string|Object} queryTemplate - Query template ID or object (optional)
 * @param {Object} currentAttrs - Current module attributes
 * @param {'divi'|'gutenberg'} platform - Target platform (optional, auto-detected)
 * @returns {Object} Result object
 * @property {boolean} success - Whether application succeeded
 * @property {Object} attrs - Updated attributes
 * @property {Array<string>} errors - Error messages if any
 * @property {Object} appliedTemplates - Templates that were applied
 */
export const applyTemplates = (designTemplate, queryTemplate, currentAttrs, platform = null) => {
  const targetPlatform = platform || detectPlatform();
  const errors = [];
  const appliedTemplates = {};
  
  let designTemplateObj = null;
  let queryTemplateObj = null;
  
  if (designTemplate) {
    designTemplateObj = typeof designTemplate === 'string' 
      ? getTemplateById(designTemplate) 
      : designTemplate;
      
    if (!designTemplateObj) {
      errors.push('Design template not found');
    }
  }
  
  if (queryTemplate) {
    queryTemplateObj = typeof queryTemplate === 'string' 
      ? getTemplateById(queryTemplate) 
      : queryTemplate;
      
    if (!queryTemplateObj) {
      errors.push('Query template not found');
    }
  }
  
  if (errors.length > 0) {
    return {
      success: false,
      attrs: currentAttrs,
      errors,
      appliedTemplates: {},
    };
  }
  
  const result = combineTemplates(
    designTemplateObj,
    queryTemplateObj,
    targetPlatform,
    currentAttrs,
    null
  );
  
  if (result.success) {
    if (designTemplateObj) {
      appliedTemplates.design = designTemplateObj;
    }
    if (queryTemplateObj) {
      appliedTemplates.query = queryTemplateObj;
    }
  }
  
  return {
    ...result,
    appliedTemplates,
  };
};

/**
 * Apply template by ID
 * Convenience function to apply a single template by its ID
 * Automatically detects whether it's a design or query template
 * @param {string} templateId - Template ID
 * @param {Object} currentAttrs - Current module attributes
 * @param {'divi'|'gutenberg'} platform - Target platform (optional, auto-detected)
 * @returns {Object} Result object
 */
export const applyTemplateById = (templateId, currentAttrs, platform = null) => {
  const template = getTemplateById(templateId);
  
  if (!template) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Template ${templateId} not found`],
      template: null,
    };
  }
  
  if (template.metadata.type === 'design') {
    return applyDesignTemplate(template, currentAttrs, platform);
  } else if (template.metadata.type === 'query') {
    return applyQueryTemplate(template, currentAttrs, platform);
  } else {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Unknown template type: ${template.metadata.type}`],
      template,
    };
  }
};

/**
 * Get a preview of what attributes would be changed by a template
 * Does not modify the current attributes
 * @param {string|Object} template - Template ID or object
 * @param {Object} currentAttrs - Current module attributes
 * @param {'divi'|'gutenberg'} platform - Target platform (optional, auto-detected)
 * @returns {Object} Preview object
 * @property {boolean} success - Whether preview generation succeeded
 * @property {Object} changes - Object mapping attribute paths to new values
 * @property {Array<string>} errors - Error messages if any
 */
export const previewTemplateChanges = (template, currentAttrs, platform = null) => {
  const targetPlatform = platform || detectPlatform();
  const templateObj = typeof template === 'string' ? getTemplateById(template) : template;
  
  if (!templateObj) {
    return {
      success: false,
      changes: {},
      errors: ['Template not found'],
    };
  }
  
  const validation = validateTemplate(templateObj);
  if (!validation.valid) {
    return {
      success: false,
      changes: {},
      errors: validation.errors,
    };
  }
  
  const changes = {};
  const isDivi = targetPlatform === 'divi';
  
  try {
    const settingGroups = Object.keys(templateObj.settings);
    
    settingGroups.forEach(groupName => {
      const settings = templateObj.settings[groupName];
      if (Array.isArray(settings)) {
        settings.forEach(setting => {
          const path = isDivi ? setting.path.diviPath : setting.path.gutenbergPath;
          const convertedValue = convertValueForPlatform(setting.value, targetPlatform);
          changes[path] = convertedValue;
        });
      }
    });
    
    return {
      success: true,
      changes,
      errors: [],
    };
  } catch (error) {
    return {
      success: false,
      changes: {},
      errors: [`Failed to preview template changes: ${error.message}`],
    };
  }
};
