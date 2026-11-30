export function checkSelectVisible(attrs, defaultSettingsAttrs, field, value, match = true) {
    // Helper function to traverse a nested object based on a list of keys
    const getPathValue = (obj, keys) => {
        if (!obj) return undefined; // Handle undefined/null base object

        // Traverse each key in the keys array
        for (let key of keys) {
            if (!(key in obj)) return undefined; // Return undefined if key not found
            obj = obj[key];
        }

        return obj; // Return the final value found
    };

    // Split the field string into an array of keys
    const fieldKeys = field.split('.');

    // Traverse attrs and defaultSettingsAttrs using the split keys
    const attrsPath = getPathValue(attrs, fieldKeys)?.desktop?.value;
    const defaultAttrsPath = getPathValue(defaultSettingsAttrs, fieldKeys)?.desktop?.value;

    // Select the first non-null value
    const selectedValue = attrsPath ?? defaultAttrsPath;

    // if value has comma, make value into array
    if (value.includes(',')) {
        // remove spaces before making into array
        value = value.replace(/\s/g, '');
        value = value.split(',');
    }

    const normalizedSelectedValue = Array.isArray(selectedValue) ? selectedValue : [selectedValue];
    
    let normalizedValue;
    if (Array.isArray(value)) {
        normalizedValue = value;
    } else if (typeof value === 'string' && value.includes(',')) {
        normalizedValue = value.split(',').map(v => v.trim());
    } else {
        normalizedValue = [value];
    }
    
    // Check if any value in normalizedValue matches any value in normalizedSelectedValue
    let result;
    result = match 
        ? normalizedValue.some(v => normalizedSelectedValue.includes(v)) 
        : !normalizedValue.some(v => normalizedSelectedValue.includes(v));
    
    return result;
}
