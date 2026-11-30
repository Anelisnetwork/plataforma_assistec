import React, { useState, useEffect } from 'react';
import {siteApiUrl} from "../../../../helpers";

export default function ShortcodeLayout({ postQuery, shortcodeName ,noResultsText,noResultsLayout}) {
    const [isLoading, setLoading] = useState(true);
    const [postLoop, setPostLoop] = useState('Loading Shortcode Layout...');

    useEffect(() => {
            setLoading(true);
            const url = siteApiUrl('divi-ajax-filter/v1/get-loop-shortcode-template');

            fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
                },
                body: JSON.stringify({ postQuery, shortcodeName })
            })
            .then(response => response.json())
            .then(data => {
                if (data.html) {
                    setPostLoop(data.html);
                } else {
                    setPostLoop('');
                }
                setLoading(false);
            })
            .catch(error => {
                setPostLoop('Error fetching shortcode layout');
                setLoading(false);
            });
    }, [shortcodeName,postQuery]);
    const Loading = () => (
        <div className="de-loading-cont">
          <div className="et-fb-page-preloading"></div>
        </div>
      );
    return (
  <>
    {isLoading ? (
          <Loading />
        ) : postLoop ? (
          <ul
            className="products et_pb_row_bodycommerce loop-grid grid-posts"
            dangerouslySetInnerHTML={{ __html: postLoop }}
          />
        ) : noResultsLayout !== "none" ? (
          <div dangerouslySetInnerHTML={{ __html: postLoop }} />
        ) : (
          <div>{noResultsText}</div>
        )}
      </>
    );
}
