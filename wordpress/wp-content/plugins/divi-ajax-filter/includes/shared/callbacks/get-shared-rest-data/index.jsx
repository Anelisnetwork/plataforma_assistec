import { useState, useEffect } from 'react';
import {siteApiUrl} from "../../helpers";

const useFetchData = (endpoint, componentType, dynamicData, shouldFetch = true) => {


    if (endpoint === undefined) {
        return;
    }

    const defaultCheckboxOptions = [
        {
            label: 'Auto Detect',
            value: 'auto-detect',
        },
        {
            label: 'Loading Post Types...',
            value: 'loading',
        }
    ];

    

    const [data, setData] = useState(componentType === 'CheckboxesContainer' ? defaultCheckboxOptions : { loading: { label: 'Loading...' } });

    useEffect(() => {

        if (!shouldFetch) return;
        const url = siteApiUrl(`divi-ajax-filter/v1/${endpoint}`, {componentType, dynamicData});

        fetch(url, { 
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
            }
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                setData(data);
            })
            .catch(error => {
                console.error(`Error fetching ${endpoint}:`, error);
                setData({ error: { label: `Failed to load ${endpoint}` } });
            });

    }, [endpoint, componentType, dynamicData, shouldFetch]);

    return data;
};

export default useFetchData;
