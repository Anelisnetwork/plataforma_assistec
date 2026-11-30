/**
 * Template metadata shared by both design and query templates
 * @typedef {Object} TemplateMetadata
 * @property {string} id - Unique template identifier
 * @property {string} name - Display name
 * @property {string} description - Template description
 * @property {string} previewImage - Path to preview image
 * @property {string} category - Template category (e.g., 'blog', 'ecommerce', 'media')
 * @property {'design'|'query'} type - Template type
 * @property {boolean} [requiresWooCommerce] - Whether template requires WooCommerce
 * @property {boolean} [requiresPro] - Whether template requires Pro version
 */

/**
 * Attribute path mapping for cross-platform compatibility
 * @typedef {Object} AttributePath
 * @property {string} diviPath - Nested path for Divi 5 (e.g., 'loop.advanced.loopTemplates.desktop.value')
 * @property {string} gutenbergPath - Flat path for Gutenberg (e.g., 'loopTemplates')
 */

/**
 * Template setting with platform-specific paths
 * @typedef {Object} TemplateSetting
 * @property {AttributePath} path - Attribute paths for both platforms
 * @property {*} value - Setting value
 * @property {'common'|'divi'|'gutenberg'} [platform] - Platform constraint (defaults to 'common')
 */

/**
 * Design template configuration
 * @typedef {Object} DesignTemplate
 * @property {TemplateMetadata} metadata - Template metadata
 * @property {Object.<string, TemplateSetting[]>} settings - Grouped settings (grid, loopTemplate, etc.)
 */

/**
 * Query template configuration
 * @typedef {Object} QueryTemplate
 * @property {TemplateMetadata} metadata - Template metadata
 * @property {Object.<string, TemplateSetting[]>} settings - Grouped settings (post, sorting, etc.)
 */

export {};
