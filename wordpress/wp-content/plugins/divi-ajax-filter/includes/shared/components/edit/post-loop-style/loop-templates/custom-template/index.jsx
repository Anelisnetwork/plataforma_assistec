import React, { useState, useEffect } from 'react';
import {siteApiUrl} from "../../../../../helpers";

// todo: Visual Builder for custom loop template
export default function CustomTemplate({ postQuery, loopTemplatesCustom }) {

    const [postLoop, setPostLoop] = useState('Loading Custom Template...');

    useEffect(() => {
            const url = siteApiUrl('divi-ajax-filter/v1/get-loop-templates-custom-template');

            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
                },
                body: JSON.stringify({ postQuery, loopTemplatesCustom })
            })
            .then(response => response.json())
            .then(data => {
                if (data.html) {
                    setPostLoop(data.html);
                } else {
                    setPostLoop('Error fetching custom loop layout');
                }
            })
            .catch(error => {
                setPostLoop('Error fetching custom loop layout');
            });
    }, [loopTemplatesCustom]);

    return (
        <div className="grid-posts loop-grid" dangerouslySetInnerHTML={{ __html: postLoop }} />
    );

}
