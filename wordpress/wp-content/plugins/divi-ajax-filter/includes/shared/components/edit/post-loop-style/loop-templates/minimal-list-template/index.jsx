import React, { useState } from 'react';

export default function MinimalListTemplate({ post, postSettings }) {

    const postID = post.id;
    const postTitle = post.title;
    const thumbnailSource = post.thumbnail_src;
    const thumbnailSrcset = post.thumbnail_srcset;
    const thumbnailSizes = post.thumbnail_sizes;
    const thumbnailAlt = post.thumbnail_alt;
    const categories = post.categories;
    const permalink = post.permalink;
    const tags = post.tags;
    const content = post.content;
    const excerpt = post.excerpt;

    const buttonFullwidth = postSettings.buttonFullwidth;

    const showFeaturedImage = postSettings.featuredImage;
    const showTitle = postSettings.enableTitle;
    const showCategories = postSettings.categories;
    const showCategoriesCount = postSettings.showCategoriesCount;
    const showTags = postSettings.enableTags;
    const contentDisplay = postSettings.contentDisplay;
    const excerptLength = postSettings.excerptLength;
    const excerptMoreText = postSettings.excerptMoreText;
    const readMore = postSettings.readMore;
    const readMoreText = postSettings.readMoreText;

    const PostMeta = () => {
        const categoriesElement =
            showCategories === "on" &&
            categories &&
            categories.map((catStr, i) => (
                <span key={i}>
                    <a href={catStr.link} rel="tag">
                        {catStr.name}
                        {showCategoriesCount === "on" && catStr.count && (
                            <span className="count"> ({catStr.count})</span>
                        )}
                    </a>
                    {i < categories.length - 1 && <span className="comma">, </span>}
                </span>
            ));

        const metaSeparator = (showCategories === 'on' && categories && categories.length > 0) && showTags === 'on' && tags && (
            <span className="meta-separator"> | </span>
        );

        const tagsElement =
            showTags === "on" && tags ? (
                <span dangerouslySetInnerHTML={{ __html: tags }}></span>
            ) : null;

        return (
            (showCategories === 'on' || showTags === 'on') && (
                <div className="daf-minimal-list-meta">
                    {categoriesElement && <span className="daf-categories">{categoriesElement}</span>}
                    {metaSeparator}
                    {tagsElement && <span className="daf-tags">{tagsElement}</span>}
                </div>
            )
        );
    };

    const trimWords = (str, numWords, more = 'Read more') => {
        const [expanded, setExpanded] = useState(false);

        if (!str || typeof str !== 'string') return '';

        const wordsArray = str.split(' ');

        if (expanded || wordsArray.length <= numWords) {
            return (
                <>
                    {str}{" "}
                    {wordsArray.length > numWords && (
                        <span onClick={() => setExpanded(false)} className="excerpt-toggle">
                        </span>
                    )}
                </>
            );
        }

        const trimmed = wordsArray.slice(0, numWords).join(' ');

        return (
            <>
                {trimmed}{" "}
                <span onClick={() => setExpanded(true)} className="excerpt-toggle">
                    {more}
                </span>
            </>
        );
    };

    const PostContent = () => {
        const trimmedExcerpt = trimWords(excerpt, excerptLength, excerptMoreText);

        return (
            contentDisplay !== 'none' && (
                <div className="daf-minimal-list-description">
                    {contentDisplay === 'off' ? trimmedExcerpt : content}
                </div>
            )
        );
    };

    return (
        <article className="et_pb_post clearfix grid-item daf-minimal-list" id={postID}>
            <div className="grid-item-cont daf-minimal-list-container">
                <div className="daf-minimal-list-layout">
                    {thumbnailSource && thumbnailSource !== "" && thumbnailSource !== false && showFeaturedImage === 'on' && (
                        <div className="daf-minimal-list-image">
                            <a href={permalink} className="entry-featured-image-url">
                                <img 
                                    decoding="async" 
                                    src={thumbnailSource[0]} 
                                    alt={thumbnailAlt} 
                                    srcSet={thumbnailSrcset} 
                                    sizes={thumbnailSizes} 
                                />
                            </a>
                        </div>
                    )}

                    <div className="daf-minimal-list-content">
                        <div className="daf-minimal-list-content-inner">
                            {showTitle === 'on' && (
                                <h2 className="entry-title">
                                    <a href={permalink} dangerouslySetInnerHTML={{ __html: postTitle }} />
                                </h2>
                            )}

                            <PostMeta />

                            <PostContent />

                            {readMore === 'on' && (
                                <a
                                    href=""
                                    className={`et_pb_button more-link${buttonFullwidth === 'on' ? ' et_pb_button_fullwidth' : ''}`}
                                >
                                    {readMoreText}
                                </a>
                            )}
                        </div>
                    </div>
                </div>
            </div>
        </article>
    );
}
