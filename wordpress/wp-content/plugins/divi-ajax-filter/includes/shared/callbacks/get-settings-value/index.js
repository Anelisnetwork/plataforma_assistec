import { useState } from 'react';  // Make sure to import useState correctly

export const GetSettingsValue = (path, attrs, defaultSettingsAttrs) => {
    if (typeof path !== 'string') {
        return undefined;  // Or some other default/fallback value
    }

    // Split the path into keys
    const keys = path.split('.');

    // Use keys to access the final value in attrs
    let result = keys.reduce((acc, key) => acc?.[key], attrs);


    // If result is undefined, try to get the default setting
    if (result === undefined) {
        result = keys.reduce((acc, key) => acc?.[key], defaultSettingsAttrs);
    }


    return result;
}