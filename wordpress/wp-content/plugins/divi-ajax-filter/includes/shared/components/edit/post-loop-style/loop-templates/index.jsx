import React, { useEffect, useRef } from "react";

import DiviBlogTempate from "./divi-blog-template";
import ImageBackgroundTemplate from "./image-background-template";
import ProductDefaultTemplate from "./product-default-template";
import MinimalListTemplate from "./minimal-list-template";
import CustomTemplate from "./custom-template";
import Macy from "macy";

export default function LoopTemplates({ posts, postSettings, loopTemplates, postQuery, loopTemplatesCustom, noResultsText, noResultsLayout }) {
    const customGutter = postSettings.customGutter;
    let gutter_row_column = 25;
    let gutter_row_gap = 25;
    if(customGutter == "on") {
      gutter_row_column = parseInt(postSettings.customGutterColumns);
      gutter_row_gap = parseInt(postSettings.customGutterGap);  
    }
    
    const columns_desktop = postSettings.columns;
    const columns_tablet = postSettings.columnsTablet;
    const columns_mobile = postSettings.columnsMobile;
    const gridStyle = postSettings.gridStyle;
    
    const gridRef = useRef(null);
    const macyInstanceRef = useRef(null);
   
   
    useEffect(() => {
    if (!gridRef.current || gridStyle !== 'masonry') return;
    
     const macy =  Macy({
        container: gridRef.current,
        trueOrder: false,
        waitForImages: true,
        margin: {
          x: gutter_row_column,
          y: gutter_row_gap
        },
        columns: columns_desktop,
        breakAt: {
          1200: columns_desktop,
          940: columns_tablet,
          520: columns_mobile,
        },
      });
       macyInstanceRef.current = macy;
       console.log('Macy initialized:', macy);
       return () => {
        macyInstanceRef.current?.recalculate(true); // Or destroy if needed
      };
  }, [postQuery,posts,postSettings,gridRef.current,gridStyle,columns_desktop,columns_tablet,columns_mobile,gutter_row_column,gutter_row_gap,customGutter]);
    const PostLoop = ({ cssClass, loopTemplates}) => {
    return (
    <>
      {Object.entries(posts).map(([groupName, groupPosts]) => (
        <React.Fragment key={groupName}>
          {groupName !== 'Ungrouped' && (
            <div className="groupping-term-title">{groupName}</div>
          )}

          {groupPosts.map((post) =>
            loopTemplates === 'product-default' ? (
              <ProductDefaultTemplate
                key={post.id}
                post={post}
                postSettings={postSettings}
              />
            ) : (
              <li
                key={post.id}
                className={`grid-col dmach-grid-item  de_loop_${loopTemplates} ${cssClass}`}
              >
                    {loopTemplates === 'divi-blog' && (
                      <DiviBlogTempate post={post} postSettings={postSettings} />
                    )}
                    {loopTemplates === 'image-background' && (
                      <ImageBackgroundTemplate
                        post={post}
                        postSettings={postSettings}
                      />
                    )}
                    {loopTemplates === 'minimal-list' && (
                      <MinimalListTemplate
                        post={post}
                        postSettings={postSettings}
                      />
                    )}
                    {loopTemplates === 'custom-template' && (
                      <CustomTemplate
                        postSettings={postQuery}
                        loopTemplatesCustom={loopTemplatesCustom}
                      />
                    )}
              </li>
            )
          )}
        </React.Fragment>
      ))}
    </>
  );
};

    // Check if posts is a valid array and render accordingly
    if ((Array.isArray(posts) && posts.length > 0) || (typeof posts === 'object' && posts !== null)) {

        let cssClass = '';
        
        if (loopTemplates === 'divi-blog') {
            cssClass += ' et_pb_blog_grid';
        }
        let productUlClass = loopTemplates === 'product-default' ? 'products et_pb_row_bodycommerce' : '';
        
        if (loopTemplates === 'image-background') {
          if (postSettings.sameHeight === 'on') { 
            cssClass += ' loop_template_same_height';
          }
          cssClass += ` loop_template_content_alignment_${postSettings.contentAlignment}`; 
          cssClass += ` content_visibility_${postSettings.contentVisibility}`; 
        }


        if (loopTemplates === 'custom-template') {
            return (
                <CustomTemplate postQuery={postQuery} loopTemplatesCustom={loopTemplatesCustom} />
            )
        } else {

            return (
                <>
                {productUlClass ? (
                    <ul ref={gridRef} className={`${productUlClass} grid-posts loop-grid`}>
                        <PostLoop cssClass={cssClass}  loopTemplates={loopTemplates}/>
                    </ul>):
                    (
                        <ul ref={gridRef} className="et_pb_row_bodycommerce grid-posts loop-grid">
                            <PostLoop cssClass={cssClass} loopTemplates={loopTemplates} />
                        </ul>
                    )
                    }
                </>
            );
        }

    } else {
        if(noResultsLayout !== 'none'){
            return <div dangerouslySetInnerHTML={{ __html: posts }}></div>;    
        }else{
            return <div>{noResultsText}</div>;    
        }
        
    }
}
