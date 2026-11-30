/**
 * Copy Module Attributes Utility
 * 
 * Simpler utility to just copy the current module's attrs to clipboard
 * Then you can manually create the template from the JSON
 * 
 * Usage in browser console:
 * 1. Select your configured Archive Loop module in Visual Builder
 * 2. Run: copyModuleAttrs()
 * 3. Paste into a text editor to manually create template
 */

/**
 * Copy current module attributes to clipboard
 * Run this in browser console with a module selected
 */
window.copyModuleAttrs = () => {
  if (window?.divi?.currentModule?.attrs) {
    const attrs = window.divi.currentModule.attrs;
    const json = JSON.stringify(attrs, null, 2);
    
    console.log('='.repeat(80));
    console.log('MODULE ATTRIBUTES');
    console.log('='.repeat(80));
    console.log(json);
    console.log('='.repeat(80));
    
    if (navigator.clipboard) {
      navigator.clipboard.writeText(json)
        .then(() => console.log('✅ Attributes copied to clipboard!'))
        .catch(err => console.error('❌ Could not copy:', err));
    }
    
    return attrs;
  }
  
  console.log(`
╔════════════════════════════════════════════════════════════════════════════╗
║                    MODULE ATTRIBUTES NOT FOUND                              ║
╚════════════════════════════════════════════════════════════════════════════╝

To manually extract module attributes:

1. Inspect the module element in browser DevTools
2. Look for data attributes or React props
3. Or use React DevTools to find the component props

Alternative: You can also log the 'attrs' prop in the Edit.jsx component:
- Add console.log('Module attrs:', attrs); in Edit.jsx
- Rebuild the module
- Check console for the logged attributes
  `);
};

/**
 * Helper to extract just the relevant settings for a template
 * This filters out unnecessary data and focuses on what changed from defaults
 */
window.extractTemplateSettings = (attrs, settingGroups = ['loop', 'grid', 'loopTemplates', 'post']) => {
  const filtered = {};
  
  settingGroups.forEach(group => {
    if (attrs[group]) {
      filtered[group] = attrs[group];
    }
  });
  
  const json = JSON.stringify(filtered, null, 2);
  console.log('='.repeat(80));
  console.log('FILTERED TEMPLATE SETTINGS');
  console.log('='.repeat(80));
  console.log('Groups:', settingGroups.join(', '));
  console.log('='.repeat(80));
  console.log(json);
  console.log('='.repeat(80));
  
  if (navigator.clipboard) {
    navigator.clipboard.writeText(json)
      .then(() => console.log('✅ Settings copied to clipboard!'))
      .catch(err => console.error('❌ Could not copy:', err));
  }
  
  return filtered;
};

console.log(`
╔════════════════════════════════════════════════════════════════════════════╗
║                   COPY MODULE ATTRS UTILITY LOADED                          ║
╚════════════════════════════════════════════════════════════════════════════╝

Available commands:

1. copyModuleAttrs()
   - Copies ALL module attributes to clipboard
   - Use when module is selected in Visual Builder

2. extractTemplateSettings(attrs, ['loop', 'grid'])
   - Extracts only specific setting groups
   - First get attrs with copyModuleAttrs(), then filter

Example workflow:
  const attrs = copyModuleAttrs();
  extractTemplateSettings(attrs, ['grid', 'loopTemplates']);
`);
