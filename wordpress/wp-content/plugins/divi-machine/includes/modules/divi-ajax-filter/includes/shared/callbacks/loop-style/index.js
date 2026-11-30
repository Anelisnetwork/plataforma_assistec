export function getLoopStyle(attrs, defaultSettingsAttrs) {
    
    const loopStyle = attrs?.loop?.advanced?.loopStyle?.desktop?.value 
      ?? defaultSettingsAttrs?.loop?.advanced?.loopStyle?.desktop?.value; // Fall back to default.

    return loopStyle;
}
