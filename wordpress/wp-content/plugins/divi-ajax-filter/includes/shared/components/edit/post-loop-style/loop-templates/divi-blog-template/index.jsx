import React, { useEffect, useState } from 'react';
import moment from 'moment';
import {phpToMomentFormat} from "../../../../../helpers";

export default function DiviBlogTemplate({ post, postSettings }) {
 
    const postID = post.id;
    const postTitle = post.title;
    const thumbnailSource = post.thumbnail_src;
    const thumbnailSrcset = post.thumbnail_srcset;
    const thumbnailSizes = post.thumbnail_sizes;
    const thumbnail = post.thumbnail;
    const thumbnailAlt = post.thumbnail_alt;
    const authorName = post.author;
    const authorLink = post.author_link;
    const categories = post.categories;
    const permalink = post.permalink;
    const date = post.date;
    const tags = post.tags;
    const content = post.content;
    const excerpt = post.excerpt;
    const commentCount = post.comment_count;

    const buttonFullwidth = postSettings.buttonFullwidth;

    const showFeaturedImage = postSettings.featuredImage;
    const showAuthor = postSettings.author;
    const showDate = postSettings.date;
    const dateFormat = phpToMomentFormat(postSettings.dateFormat);
    const showCategories = postSettings.categories;
    const showCommentCount = postSettings.commentCount;
    const showCategoriesCount = postSettings.showCategoriesCount;
    const metaSeparator = postSettings.metaSeparator;
    const contentVisibility = postSettings.contentVisibility;
    const excerptLength = postSettings.excerptLength;
    const excerptMoreText = postSettings.excerptMoreText;
    const readMore = postSettings.readMore;
    const readMoreText = postSettings.readMoreText;
    const contentDisplay = postSettings.contentDisplay; 
    const showTags = postSettings.enableTags;
    const showTitle = postSettings.enableTitle;
    
    const PostMeta = () => {

        const authorElement = showAuthor == 'on' && authorName && (
            <span className="author vcard">
                by <a href={authorLink}>{authorName}</a>
            </span>
        );

        const authorSeparator = showAuthor == 'on' && showDate == 'on' && authorName && metaSeparator && (
            <span className="meta-sep"> {metaSeparator} </span>
        );

        const dateElement = showDate == 'on' && post.date && (
            <span className="published">
                {moment(date,'MMMM D, YYYY').format(dateFormat)}
            </span>
        );

        const dateSeparator = (showAuthor == 'on' || showDate == 'on') && showCategories == 'on' && metaSeparator && (
            <span className="meta-sep"> {metaSeparator} </span>
        );

        const tagsElement =
        showTags === "on" && tags ? (
            <span dangerouslySetInnerHTML={{ __html: tags }}></span>
        ) : null;
        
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

        const categoriesSeparator = (showAuthor == 'on' || showDate == 'on' || showCategories == 'on') && showTags == 'on' && metaSeparator && (
            <span className="meta-sep"> {metaSeparator} </span>
        );

        const tagsSeparator = (showAuthor == 'on' || showDate == 'on' || showCategories == 'on' || showTags == 'on') && showCommentCount == 'on' && metaSeparator && (
            <span className="meta-sep"> {metaSeparator} </span>
        );

        const commentsElement = showCommentCount == 'on' && post.comment_count && (
            <span className="comment-counter">
                {commentCount}
            </span>
        );


        return (
            <div className="post-meta">
                {authorElement}
                {authorSeparator}
                {dateElement}
                {dateSeparator}
                {categoriesElement}
                {categoriesSeparator}
                {tagsElement}
                {tagsSeparator}
                {commentsElement}
            </div>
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

        // if excerpt is not empty
        const trimmedExcerpt = trimWords(excerpt, excerptLength, excerptMoreText);
        
        return (
            contentDisplay !== 'none' && (
                <div className="post-content">
                    <div className="post-content-inner">
                        {contentDisplay === 'off' ? trimmedExcerpt : content}
                    </div>
                </div>
            )
        );
    };

    return (
        <article className="grid-item" id={postID}>
            <div className="et_pb_post clearfix  grid-item-cont">
                {thumbnailSource && thumbnailSource !== "" && thumbnailSource !== false && showFeaturedImage == 'on' && (
                    <div className="et_pb_image_container">
                        <a href={permalink} className="entry-featured-image-url">
                        <img decoding="async" src={thumbnailSource[0]} alt={thumbnailAlt} srcset={thumbnailSrcset}  sizes={thumbnailSizes}  width="400" height="250" />
                        </a>
                    </div>
                )}
                <div className="post-content_cont">
                    {showTitle == 'on' && (
                    <h2 className="entry-title">
                        <a href="" dangerouslySetInnerHTML={{ __html: postTitle }} />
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
        </article>
    );
}
