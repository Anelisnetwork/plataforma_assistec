/**
 * Template Generator Utility
 * 
 * This utility helps auto-generate template configuration files from current module settings.
 * Can be run from browser console in Divi Visual Builder.
 * 
 * Usage in browser console:
 * 
 * 1. Configure your Archive Loop module with desired settings in Visual Builder
 * 2. Open browser console
 * 3. Run: generateTemplate('blog-grid-v2', 'design', 'Blog Grid V2', 'Updated blog grid layout')
 * 4. Copy the output and save to includes/shared/templates/design/blog-grid-v2.js
 */

import { TEMPLATE_TYPES } from '../templates/template-constants';

/**
 * Get the current module attributes from Visual Builder
 * Assumes you have the module selected
 */
const getCurrentModuleAttrs = () => {
  if (window?.divi?.currentModule?.attrs) {
    return window.divi.currentModule.attrs;
  }
  
  const selectedModule = document.querySelector('.et-fb-module--selected');
  if (selectedModule) {
    const moduleId = selectedModule.getAttribute('data-module-id');
    console.log('Found selected module ID:', moduleId);
  }
  
  console.error('Could not find current module attrs');
  console.log('Please ensure you have an Archive Loop module selected in Visual Builder');
  return null;
};

/**
 * Extract only the settings that differ from defaults
 * @param {Object} attrs - Current module attributes
 * @param {Object} defaultAttrs - Default module attributes
 * @returns {Object} - Only the changed settings
 */
const extractChangedSettings = (attrs, defaultAttrs) => {
  const changed = {};
  
  const relevantGroups = ['loop', 'grid', 'loopTemplates', 'post', 'loadMore', 'resultCount'];
  
  relevantGroups.forEach(group => {
    if (attrs[group]) {
      changed[group] = attrs[group];
    }
  });
  
  return changed;
};

/**
 * Map Divi 5 nested structure to template format
 * @param {string} attrGroup - Attribute group name (e.g., 'grid', 'loop')
 * @param {Object} groupAttrs - Attributes for that group
 * @returns {Array} - Array of setting objects for template
 */
const mapAttrGroupToSettings = (attrGroup, groupAttrs) => {
  const settings = [];
  
  const extractValues = (obj, basePath = '') => {
    if (!obj || typeof obj !== 'object') return;
    
    Object.keys(obj).forEach(key => {
      const value = obj[key];
      const currentPath = basePath ? `${basePath}.${key}` : key;
      
      if (key === 'desktop' && value && typeof value === 'object' && value.value !== undefined) {
        const fullPath = `${attrGroup}.${currentPath}.value`;
        
        const setting = {
          path: {
            diviPath: fullPath,
            gutenbergPath: generateGutenbergPath(attrGroup, basePath),
          },
        };
        
        const val = value.value;
        if (typeof val === 'string' && (val === 'on' || val === 'off')) {
          setting.diviValue = val;
          setting.gutenbergValue = val === 'on';
        } else {
          setting.value = val;
        }
        
        settings.push(setting);
      } else if (typeof value === 'object' && value !== null) {
        extractValues(value, currentPath);
      }
    });
  };
  
  if (groupAttrs.advanced) {
    extractValues(groupAttrs.advanced, 'advanced');
  }
  
  return settings;
};

/**
 * Generate Gutenberg path from Divi path
 * This is a simplified version - you may need to adjust based on actual mappings
 */
const generateGutenbergPath = (group, path) => {
  const cleanPath = path.replace('advanced.', '');
  
  
  return cleanPath.split('.')[0] || cleanPath;
};

/**
 * Generate template configuration from current module settings
 * 
 * @param {string} id - Template ID (e.g., 'blog-grid')
 * @param {'design'|'query'} type - Template type
 * @param {string} name - Display name (e.g., 'Blog Grid')
 * @param {string} description - Template description
 * @param {Object} options - Additional options
 * @param {string} options.category - Template category (default: 'blog')
 * @param {boolean} options.requiresWooCommerce - Requires WooCommerce (default: false)
 * @param {boolean} options.requiresPro - Requires Pro version (default: false)
 * @param {Object} options.currentAttrs - Manually provide attrs (optional)
 * @returns {string} - JavaScript code for template file
 */
export const generateTemplate = (id, type, name, description, options = {}) => {
  const {
    category = 'blog',
    requiresWooCommerce = false,
    requiresPro = false,
    currentAttrs = null,
  } = options;
  
  const attrs = currentAttrs || getCurrentModuleAttrs();
  
  if (!attrs) {
    return '// Error: Could not get module attributes';
  }
  
  console.log('Generating template from attrs:', attrs);
  
  const settingGroups = {};
  
  if (type === TEMPLATE_TYPES.DESIGN) {
    if (attrs.loop) {
      settingGroups.loopTemplate = mapAttrGroupToSettings('loop', attrs.loop);
    }
    if (attrs.grid) {
      settingGroups.grid = mapAttrGroupToSettings('grid', attrs.grid);
    }
    if (attrs.loopTemplates) {
      settingGroups.elements = mapAttrGroupToSettings('loopTemplates', attrs.loopTemplates);
    }
  } else if (type === TEMPLATE_TYPES.QUERY) {
    if (attrs.post) {
      settingGroups.post = mapAttrGroupToSettings('post', attrs.post);
    }
  }
  
  const template = {
    metadata: {
      id,
      name,
      description,
      previewImage: `/images/templates/${id}.png`,
      category,
      type,
      ...(requiresWooCommerce && { requiresWooCommerce: true }),
      ...(requiresPro && { requiresPro: true }),
    },
    settings: settingGroups,
  };
  
  const fileContent = `import { TEMPLATE_TYPES } from '../template-constants';

/**
 * ${name}
 * ${description}
 */
export const ${id.replace(/-/g, '_')} = ${JSON.stringify(template, null, 2)};
`;
  
  return fileContent;
};

/**
 * Console-friendly version that outputs the template
 * Run this in browser console when you have a module configured
 */
window.generateArchiveLoopTemplate = (id, type, name, description, options) => {
  const result = generateTemplate(id, type, name, description, options);
  console.log('='.repeat(80));
  console.log('GENERATED TEMPLATE');
  console.log('='.repeat(80));
  console.log(result);
  console.log('='.repeat(80));
  console.log('Copy the above code and save to:');
  console.log(`includes/shared/templates/${type}/${id}.js`);
  console.log('='.repeat(80));
  
  if (navigator.clipboard) {
    navigator.clipboard.writeText(result)
      .then(() => console.log('✅ Template code copied to clipboard!'))
      .catch(err => console.log('❌ Could not copy to clipboard:', err));
  }
  
  return result;
};

console.log(`
╔════════════════════════════════════════════════════════════════════════════╗
║                      TEMPLATE GENERATOR LOADED                              ║
╚════════════════════════════════════════════════════════════════════════════╝

Usage:
1. Configure your Archive Loop module in Visual Builder with desired settings
2. Open browser console
3. Run one of these commands:

   generateArchiveLoopTemplate(
     'my-template',           // ID (kebab-case)
     'design',                // Type: 'design' or 'query'
     'My Template',           // Display name
     'Description here',      // Description
     { category: 'blog' }     // Options (optional)
   );

   generateArchiveLoopTemplate(
     'my-query',
     'query',
     'My Query',
     'Custom query template'
   );

4. The generated code will be logged and copied to clipboard
5. Save to: includes/shared/templates/[design|query]/[id].js
6. Import in includes/shared/templates/index.js

Options:
{
  category: 'blog' | 'ecommerce' | 'media',
  requiresWooCommerce: boolean,
  requiresPro: boolean,
  currentAttrs: object  // Manually provide attrs instead of auto-detecting
}
`);
