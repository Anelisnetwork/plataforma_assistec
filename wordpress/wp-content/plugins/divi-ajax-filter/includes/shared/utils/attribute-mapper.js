/**
 * Attribute Mapper
 * Functions to map template settings to module attributes for both platforms
 * Handles Divi's nested structure and Gutenberg's flat structure
 */

import { getAttributeValue, setAttributeValue } from '../templates/utils';
import { validateTemplate } from './template-utils';

/**
 * Detect current platform based on browser environment
 * @returns {'divi'|'gutenberg'} Current platform
 */
export const detectPlatform = () => {
  if (typeof window !== 'undefined' && window.divi) {
    return 'divi';
  }
  
  return 'gutenberg';
};

/**
 * Convert value for platform-specific format
 * Handles type conversions between Divi and Gutenberg
 * @param {*} value - Value to convert
 * @param {'divi'|'gutenberg'} platform - Target platform
 * @returns {*} Converted value
 */
export const convertValueForPlatform = (value, platform) => {
  if (platform === 'divi') {
    if (typeof value === 'boolean') {
      return value ? 'on' : 'off';
    }
    if (typeof value === 'number') {
      return String(value);
    }
  } else {
    if (typeof value === 'string' && !isNaN(value) && value !== '') {
      return Number(value);
    }
    if (Array.isArray(value) && value.length === 1) {
      return value[0];
    }
  }
  
  return value;
};

/**
 * Apply settings from a template to attributes
 * Internal helper function
 * @param {Array} settings - Array of template settings
 * @param {'divi'|'gutenberg'} platform - Target platform
 * @param {Object} currentAttrs - Current attributes
 * @returns {Object} Updated attributes
 */
const applySettings = (settings, platform, currentAttrs) => {
  let newAttrs = { ...currentAttrs };
  const isDivi = platform === 'divi';
  
  settings.forEach(setting => {
    if (setting.platform) {
      if (setting.platform === 'divi' && !isDivi) {
        return;
      }
      if (setting.platform === 'gutenberg' && isDivi) {
        return;
      }
    }
    
    let valueToUse = setting.value;
    
    if (isDivi && setting.diviValue !== undefined) {
      valueToUse = setting.diviValue;
    } else if (!isDivi && setting.gutenbergValue !== undefined) {
      valueToUse = setting.gutenbergValue;
    }
    
    const convertedValue = convertValueForPlatform(valueToUse, platform);
    
    newAttrs = setAttributeValue(
      newAttrs,
      setting.path.diviPath,
      setting.path.gutenbergPath,
      convertedValue,
      isDivi
    );
  });
  
  return newAttrs;
};

/**
 * Map design template settings to attributes
 * @param {Object} templateSettings - Design template settings object
 * @param {'divi'|'gutenberg'} platform - Target platform
 * @param {Object} currentAttrs - Current attributes object
 * @returns {Object} Updated attributes with design settings applied
 */
export const mapDesignTemplate = (templateSettings, platform, currentAttrs) => {
  let newAttrs = { ...currentAttrs };

  Object.keys(templateSettings).forEach(groupName => {
    if (Array.isArray(templateSettings[groupName])) {
      newAttrs = applySettings(templateSettings[groupName], platform, newAttrs);
    }
  });
  
  return newAttrs;
};

/**
 * Map query template settings to attributes
 * @param {Object} templateSettings - Query template settings object
 * @param {'divi'|'gutenberg'} platform - Target platform
 * @param {Object} currentAttrs - Current attributes object
 * @returns {Object} Updated attributes with query settings applied
 */
export const mapQueryTemplate = (templateSettings, platform, currentAttrs) => {
  let newAttrs = { ...currentAttrs };
  
  const settingGroups = ['post', 'sorting', 'filters'];
  
  settingGroups.forEach(groupName => {
    if (templateSettings[groupName]) {
      newAttrs = applySettings(templateSettings[groupName], platform, newAttrs);
    }
  });
  
  return newAttrs;
};

/**
 * Map Divi attributes (nested structure)
 * Internal convenience wrapper
 * @param {Object} templateSettings - Template settings object
 * @param {Object} currentAttrs - Current attributes
 * @returns {Object} Updated attributes
 */
export const mapDiviAttributes = (templateSettings, currentAttrs) => {
  let newAttrs = { ...currentAttrs };
  
  Object.keys(templateSettings).forEach(groupName => {
    const settings = templateSettings[groupName];
    if (Array.isArray(settings)) {
      newAttrs = applySettings(settings, 'divi', newAttrs);
    }
  });
  
  return newAttrs;
};

/**
 * Map Gutenberg attributes (flat structure)
 * Internal convenience wrapper
 * @param {Object} templateSettings - Template settings object
 * @param {Object} currentAttrs - Current attributes
 * @returns {Object} Updated attributes
 */
export const mapGutenbergAttributes = (templateSettings, currentAttrs) => {
  let newAttrs = { ...currentAttrs };
  
  Object.keys(templateSettings).forEach(groupName => {
    const settings = templateSettings[groupName];
    if (Array.isArray(settings)) {
      newAttrs = applySettings(settings, 'gutenberg', newAttrs);
    }
  });
  
  return newAttrs;
};

/**
 * Deep merge helper function
 * @param {Object} target - Target object
 * @param {Object} source - Source object
 * @returns {Object} Merged object
 */
const deepMerge = (target, source) => {
  const output = { ...target };
  
  if (isObject(target) && isObject(source)) {
    Object.keys(source).forEach(key => {
      if (isObject(source[key])) {
        if (!(key in target)) {
          output[key] = source[key];
        } else {
          output[key] = deepMerge(target[key], source[key]);
        }
      } else {
        // For non-objects (including arrays, primitives), source always overrides target
        output[key] = source[key];
      }
    });
  }
  
  return output;
};

/**
 * Check if value is an object
 * @param {*} item - Value to check
 * @returns {boolean} True if object
 */
const isObject = (item) => {
  return item && typeof item === 'object' && !Array.isArray(item);
};

/**
 * Merge template attributes with default attributes
 * @param {Object} templateAttrs - Attributes from template
 * @param {Object} defaultAttrs - Default attributes
 * @param {'divi'|'gutenberg'} platform - Current platform
 * @returns {Object} Merged attributes
 */
export const mergeWithDefaults = (templateAttrs, defaultAttrs, platform) => {
  if (platform === 'divi') {
    // Deep merge for Divi's nested structure
    return deepMerge(defaultAttrs, templateAttrs);
  } else {
    return {
      ...defaultAttrs,
      ...templateAttrs,
    };
  }
};

/**
 * Combine design and query templates
 * Applies both design and query template settings to attributes
 * @param {Object} designTemplate - Design template object
 * @param {Object} queryTemplate - Query template object
 * @param {'divi'|'gutenberg'} platform - Target platform
 * @param {Object} currentAttrs - Current attributes object
 * @param {Object} defaultAttrs - Default attributes object
 * @param {Object} configurationValues - Configuration values from configuration step
 * @returns {Object} Result object
 * @property {boolean} success - Whether operation succeeded
 * @property {Object} attrs - Updated attributes
 * @property {Array<string>} errors - Error messages if any
 */
export const combineTemplates = (designTemplate, queryTemplate, platform, currentAttrs, defaultAttrs, configurationValues = {}) => {
  const errors = [];
  let attrs = { ...currentAttrs };
  
  if (designTemplate) {
    const validation = validateTemplate(designTemplate);
    if (!validation.valid) {
      errors.push(`Design template validation failed: ${validation.errors.join(', ')}`);
      return { success: false, attrs: currentAttrs, errors };
    }
    
    try {
      attrs = mapDesignTemplate(designTemplate.settings, platform, attrs);
    } catch (error) {
      errors.push(`Failed to apply design template: ${error.message}`);
      return { success: false, attrs: currentAttrs, errors };
    }
  }
  
  if (queryTemplate) {
    const validation = validateTemplate(queryTemplate);
    if (!validation.valid) {
      errors.push(`Query template validation failed: ${validation.errors.join(', ')}`);
      return { success: false, attrs: currentAttrs, errors };
    }
    
    try {
      attrs = mapQueryTemplate(queryTemplate.settings, platform, attrs);
      
      if (queryTemplate.metadata.configurationFields && Object.keys(configurationValues).length > 0) {
        queryTemplate.metadata.configurationFields.forEach(field => {
          const value = configurationValues[field.name];
          if (value !== undefined && field.applyTo) {
            const isDivi = platform === 'divi';
            
            console.group(`[AttrMapper][ConfigMerge] ${field.name}`);
            console.log('applyTo', field.applyTo);
            console.log('raw value', value, 'type:', typeof value);
            
            const defaultVal = defaultAttrs
              ? getAttributeValue(defaultAttrs, field.applyTo.diviPath, field.applyTo.gutenbergPath, isDivi)
              : undefined;
            
            const existingVal = getAttributeValue(attrs, field.applyTo.diviPath, field.applyTo.gutenbergPath, isDivi);
            
            const targetIsArray = Array.isArray(defaultVal) || Array.isArray(existingVal);
            
            console.log('defaultVal', defaultVal, 'isArray:', Array.isArray(defaultVal));
            console.log('existingVal', existingVal, 'isArray:', Array.isArray(existingVal));
            console.log('targetIsArray', targetIsArray);
            
            let normalizedValue = value;
            if (targetIsArray && !Array.isArray(normalizedValue)) {
              normalizedValue = [normalizedValue];
            }
            console.log('normalizedValue', normalizedValue, 'isArray:', Array.isArray(normalizedValue));
            
            if (isDivi && Array.isArray(normalizedValue)) {
              normalizedValue = normalizedValue.map(String);
            }
            
            const convertedValue = convertValueForPlatform(normalizedValue, platform);
            console.log('convertedValue', convertedValue, 'type:', typeof convertedValue);
            
            const beforeVal = getAttributeValue(
              attrs,
              field.applyTo.diviPath,
              field.applyTo.gutenbergPath,
              isDivi
            );
            console.log('value@target BEFORE set', beforeVal);
            
            attrs = setAttributeValue(
              attrs,
              field.applyTo.diviPath,
              field.applyTo.gutenbergPath,
              convertedValue,
              isDivi
            );
            
            const afterVal = getAttributeValue(
              attrs,
              field.applyTo.diviPath,
              field.applyTo.gutenbergPath,
              isDivi
            );
            console.log('value@target AFTER set', afterVal);
            console.groupEnd();
          }
        });
      }
    } catch (error) {
      errors.push(`Failed to apply query template: ${error.message}`);
      return { success: false, attrs: currentAttrs, errors };
    }
  }
  
  if (defaultAttrs) {
    attrs = mergeWithDefaults(attrs, defaultAttrs, platform);
  }
  
  return {
    success: true,
    attrs,
    errors: [],
  };
};

/**
 * Map complete template to attributes
 * Main entry point for applying a template to module attributes
 * @param {Object} template - Template object (design or query)
 * @param {'divi'|'gutenberg'} platform - Target platform (optional, auto-detected)
 * @param {Object} currentAttrs - Current attributes object
 * @param {Object} defaultAttrs - Default attributes object (optional)
 * @returns {Object} Result object
 * @property {boolean} success - Whether operation succeeded
 * @property {Object} attrs - Updated attributes
 * @property {Array<string>} errors - Error messages if any
 */
export const mapTemplateToAttributes = (template, platform = null, currentAttrs = {}, defaultAttrs = null) => {
  const errors = [];
  
  const targetPlatform = platform || detectPlatform();
  
  const validation = validateTemplate(template);
  if (!validation.valid) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Template validation failed: ${validation.errors.join(', ')}`],
    };
  }
  
  let attrs = { ...currentAttrs };
  
  try {
    if (template.metadata.type === 'design') {
      attrs = mapDesignTemplate(template.settings, targetPlatform, attrs);
    } else if (template.metadata.type === 'query') {
      attrs = mapQueryTemplate(template.settings, targetPlatform, attrs);
    } else {
      return {
        success: false,
        attrs: currentAttrs,
        errors: [`Unknown template type: ${template.metadata.type}`],
      };
    }
    
    if (defaultAttrs) {
      attrs = mergeWithDefaults(attrs, defaultAttrs, targetPlatform);
    }
    
    return {
      success: true,
      attrs,
      errors: [],
    };
  } catch (error) {
    return {
      success: false,
      attrs: currentAttrs,
      errors: [`Failed to apply template: ${error.message}`],
    };
  }
};
