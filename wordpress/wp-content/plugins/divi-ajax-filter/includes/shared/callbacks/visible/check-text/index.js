export function checkTextVisible(attrs, defaultSettingsAttrs, field, value) {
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

    // Use a fallback to determine visibility
    const textCheck = attrsPath ?? defaultAttrsPath;

    return textCheck === value;
}
