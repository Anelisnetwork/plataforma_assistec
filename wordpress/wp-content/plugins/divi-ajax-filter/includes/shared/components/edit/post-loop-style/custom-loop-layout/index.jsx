import React, { useState, useEffect, useRef } from 'react';
import { siteApiUrl } from "../../../../helpers";
import Macy from "macy";

export default function CustomLoopLayout({ postSettings, postQuery, loopLayout, noResultsText, noResultsLayout }) {
  const [isLoading, setLoading] = useState(true);
  const [postLoop, setPostLoop] = useState('Loading Custom Loop Layout...');
  const [posts, setPosts] = useState(false);

  const customGutter = postSettings.customGutter;
  let gutter_row_column = 25;
  let gutter_row_gap = 25;
  if (customGutter == "on") {
    gutter_row_column = parseInt(postSettings.customGutterColumns);
    gutter_row_gap = parseInt(postSettings.customGutterGap);
  }

  const columns_desktop = parseInt(postSettings.columns);
  const columns_tablet = parseInt(postSettings.columnsTablet);
  const columns_mobile = parseInt(postSettings.columnsMobile);
  const gridStyle = postSettings.gridStyle;

  const gridRef = useRef(null);
  const macyInstanceRef = useRef(null);

  // Fetch posts
  useEffect(() => {
    setLoading(true);
    const url = siteApiUrl('divi-ajax-filter/v1/get-custom-loop-layout');

    fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 
          'Content-Type': 'application/json',
          'X-WP-Nonce': window.DAF_API?.nonce || window.wpApiSettings?.nonce || ''
      },
      body: JSON.stringify({ postQuery, loopLayout, noResultsText, noResultsLayout })
    })
      .then(response => response.json())
      .then(data => {
        if (data.html) setPostLoop(data.html);
        setPosts(data.posts);
        setLoading(false);
      })
      .catch(() => {
        setPostLoop('Error fetching custom loop layout');
        setLoading(false);
      });
  }, [postQuery, loopLayout]);

  // Init Macy after posts are loaded and rendered
  useEffect(() => {
    if (isLoading || !posts || gridStyle !== "masonry") return;

    const initMacy = () => {
      if (!gridRef.current) {
        console.warn("gridRef.current is null — retrying...");
        requestAnimationFrame(initMacy);
        return;
      }

      // Clean up previous instance if exists
      if (macyInstanceRef.current) {
        macyInstanceRef.current.remove();
      }

      macyInstanceRef.current = Macy({
        container: gridRef.current,
        trueOrder: false,
        waitForImages: true,
        margin: {
          x: gutter_row_column,
          y: gutter_row_gap,
        },
        columns: columns_desktop,
        breakAt: {
          1200: columns_desktop,
          940: columns_tablet,
          520: columns_mobile,
        },
      });
    };

    requestAnimationFrame(initMacy);

    // Cleanup on re-render
    return () => {
      if (macyInstanceRef.current) {
        macyInstanceRef.current.remove();
        macyInstanceRef.current = null;
      }
    };
  }, [
    isLoading, // added dependency
    posts,     // added dependency
    gridStyle,
    columns_desktop,
    columns_tablet,
    columns_mobile,
    gutter_row_column,
    gutter_row_gap,
    customGutter
  ]);

  const Loading = () => (
    <div className="de-loading-cont">
      <div className="et-fb-page-preloading"></div>
    </div>
  );

  return (
    <>
      {isLoading ? (
        <Loading />
      ) : posts ? (
        <ul
          ref={gridRef}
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
