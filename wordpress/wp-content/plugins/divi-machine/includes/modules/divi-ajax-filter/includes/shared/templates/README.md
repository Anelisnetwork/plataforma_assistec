# Archive Loop Template System

This directory contains the template configuration system for the Archive Loop module. Templates provide preset configurations for both **design** (visual presentation) and **query** (content filtering) settings.

## Overview

The template system supports two types of templates:

1. **Design Templates**: Control visual presentation (layout, grid, styling, visual elements)
2. **Query Templates**: Control content filtering (post types, categories, sorting, relationships)

Templates work across both:
- **Divi 5 Visual Builder** (nested attribute structure)
- **Gutenberg Blocks** (flat attribute structure)

## File Structure

```
includes/shared/templates/
├── template-config.js    # Main template definitions
├── types.js              # JSDoc type definitions
├── utils.js              # Utility functions (WooCommerce detection, path mapping)
├── index.js              # Export aggregator
└── README.md             # This file
```

## Template Types

### Design Templates

Design templates preset visual presentation settings:

- **Loop Template Selection**: Which base template to use (divi-blog, product-default, image-background)
- **Grid Settings**: Layout style (grid, list, masonry), columns, gutters
- **Element Settings**: Which visual elements to display (featured image, author, date, categories, excerpt, etc.)

**Available Design Templates:**
1. `blog-grid` - Classic blog post grid
2. `product-showcase` - WooCommerce product grid
3. `image-gallery` - Image-focused masonry layout
4. `minimal-list` - Simple list view
5. `magazine-layout` - Mixed grid with rich content

### Query Templates

Query templates preset content filtering settings:

- **Post Selection**: Post type, status, count, offset
- **Taxonomy Filters**: Categories, tags, custom taxonomies
- **Sorting**: Sort order, order by, ACF fields, date pickers
- **Relationships**: Related posts, post objects, ACF field matches
- **Sticky Posts**: Include/exclude/only sticky posts

**Available Query Templates:**
1. `recent-posts` - Latest published posts
2. `category-filter` - Posts from specific categories
3. `date-range` - Posts from last 7/30 days
4. `featured-posts` - Sticky posts only
5. `related-posts` - Posts with shared categories/tags
6. `woocommerce-on-sale` - On sale products (requires WooCommerce)
7. `woocommerce-featured` - Featured products (requires WooCommerce)

## Template Structure

Each template follows this structure:

```javascript
{
  metadata: {
    id: 'template-id',                    // Unique identifier
    name: 'Template Name',                // Display name
    description: 'Template description',  // User-facing description
    previewImage: '/path/to/preview.jpg', // Preview image path
    category: 'blog',                     // Category (blog, ecommerce, media, etc.)
    type: 'design',                       // 'design' or 'query'
    requiresWooCommerce: false,           // Optional: requires WooCommerce
  },
  settings: {
    // Grouped by setting category
    loopTemplate: [/* settings */],
    grid: [/* settings */],
    elements: [/* settings */],
    post: [/* settings */],
    sorting: [/* settings */],
  }
}
```

### Setting Structure

Each setting includes dual path mapping for platform compatibility:

```javascript
{
  path: {
    diviPath: 'loop.advanced.loopTemplates.desktop.value',  // Nested Divi path
    gutenbergPath: 'loopTemplates',                         // Flat Gutenberg path
  },
  value: 'divi-blog',                                       // Setting value
  platform: 'common',                                       // Optional: 'common', 'divi', or 'gutenberg'
}
```

## Usage Examples

### Import Templates

```javascript
import {
  designTemplates,
  queryTemplates,
  getAllTemplates,
  getTemplatesByType,
  getTemplateById,
  TEMPLATE_TYPES,
} from './templates';
```

### Get All Templates

```javascript
// Get all templates (including WooCommerce and Pro)
const allTemplates = getAllTemplates();

// Get all templates (excluding WooCommerce)
const allTemplates = getAllTemplates(false);

// Get all templates (excluding both WooCommerce and Pro)
const allTemplates = getAllTemplates(false, false);
```

### Get Templates by Type

```javascript
// Get only design templates
const designTemplates = getTemplatesByType(TEMPLATE_TYPES.DESIGN);

// Get only query templates (excluding WooCommerce)
const queryTemplates = getTemplatesByType(TEMPLATE_TYPES.QUERY, false);

// Get only query templates (excluding both WooCommerce and Pro)
const queryTemplates = getTemplatesByType(TEMPLATE_TYPES.QUERY, false, false);
```

### Get Specific Template

```javascript
import { getTemplateById, DESIGN_TEMPLATE_IDS } from './templates';

const blogGrid = getTemplateById(DESIGN_TEMPLATE_IDS.BLOG_GRID);
```

### Apply Template Settings

```javascript
import { setAttributeValue, isWooCommerceActive, isPro } from './templates';

// Check if WooCommerce is active
if (isWooCommerceActive()) {
  // Show WooCommerce templates
}

// Check if Pro version is active
if (isPro()) {
  // Show Pro templates
}

// Apply template settings to attributes
const template = getTemplateById('blog-grid');
let attrs = { ...currentAttrs };

template.settings.loopTemplate.forEach(setting => {
  attrs = setAttributeValue(
    attrs,
    setting.path.diviPath,
    setting.path.gutenbergPath,
    setting.value,
    isDivi // boolean: true for Divi, false for Gutenberg
  );
});
```

## Adding New Templates

### Design Template Example

```javascript
{
  metadata: {
    id: 'my-design-template',
    name: 'My Design Template',
    description: 'Custom design template description',
    previewImage: '/images/templates/my-template-preview.jpg',
    category: 'blog',
    type: TEMPLATE_TYPES.DESIGN,
  },
  settings: {
    loopTemplate: [
      {
        path: {
          diviPath: 'loop.advanced.loopTemplates.desktop.value',
          gutenbergPath: 'loopTemplates',
        },
        value: 'divi-blog',
      },
    ],
    grid: [
      {
        path: {
          diviPath: 'grid.advanced.style.desktop.value',
          gutenbergPath: 'gridStyle',
        },
        value: 'grid',
      },
      {
        path: {
          diviPath: 'grid.advanced.columns.desktop.value',
          gutenbergPath: 'columns',
        },
        value: '3',
      },
    ],
    elements: [
      // Add element settings...
    ],
  },
}
```

### Query Template Example

```javascript
{
  metadata: {
    id: 'my-query-template',
    name: 'My Query Template',
    description: 'Custom query template description',
    previewImage: '/images/templates/my-query-preview.jpg',
    category: 'filter',
    type: TEMPLATE_TYPES.QUERY,
  },
  settings: {
    post: [
      {
        path: {
          diviPath: 'post.advanced.type.desktop.value',
          gutenbergPath: 'postType',
        },
        value: ['post'],
      },
      {
        path: {
          diviPath: 'post.advanced.status.desktop.value',
          gutenbergPath: 'postStatus',
        },
        value: 'publish',
      },
    ],
    sorting: [
      {
        path: {
          diviPath: 'post.advanced.sortOrder.desktop.value',
          gutenbergPath: 'postSortOrder',
        },
        value: 'date',
      },
      {
        path: {
          diviPath: 'post.advanced.orderBy.desktop.value',
          gutenbergPath: 'postOrderBy',
        },
        value: 'DESC',
      },
    ],
  },
}
```

## Platform-Specific Settings

Some settings may only apply to Divi or Gutenberg:

```javascript
{
  path: {
    diviPath: 'grid.advanced.customGutter.desktop.value',
    gutenbergPath: 'customGutter',
  },
  value: 'on',
  platform: 'divi', // Only apply to Divi
}
```

Platform values:
- `'common'` (default): Apply to both platforms
- `'divi'`: Apply only to Divi
- `'gutenberg'`: Apply only to Gutenberg

## Attribute Path Reference

### Divi 5 (Nested Structure)

Divi uses nested paths with responsive breakpoints:
```
{category}.advanced.{setting}.desktop.value
```

Examples:
- `loop.advanced.loopTemplates.desktop.value`
- `grid.advanced.style.desktop.value`
- `post.advanced.sortOrder.desktop.value`

### Gutenberg (Flat Structure)

Gutenberg uses flat attribute names:
```
{setting}
```

Examples:
- `loopTemplates`
- `gridStyle`
- `postSortOrder`

## WooCommerce and Pro Detection

### WooCommerce Templates

Templates marked with `requiresWooCommerce: true` should only be shown when WooCommerce is active:

```javascript
import { isWooCommerceActive } from './templates';

if (isWooCommerceActive()) {
  // Show WooCommerce templates
} else {
  // Hide WooCommerce templates
}
```

The utility checks `window.d5_filter_ajax_object.isWooActive` which is populated by WordPress.

### Pro Templates

Templates marked with `requiresPro: true` should only be shown when the Pro version is active:

```javascript
import { isPro } from './templates';

if (isPro()) {
  // Show Pro templates
} else {
  // Hide Pro templates or show upgrade prompts
}
```

The utility checks `window.d5_filter_ajax_object.isPro` which is set to `true` by the Pro plugin via a WordPress filter hook.

## Future Enhancements

Potential future additions:
- User-created custom templates
- Template versioning for backward compatibility
- Template preview rendering
- Template categories and filtering
- Import/export template configurations
- Template combinations (design + query)
