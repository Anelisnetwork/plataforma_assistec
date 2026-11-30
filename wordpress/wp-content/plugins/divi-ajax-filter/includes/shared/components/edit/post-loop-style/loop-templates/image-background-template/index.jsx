import React, { useEffect, useState } from "react";
import {phpToMomentFormat} from "../../../../../helpers";
import moment from 'moment';
export default function ImageBackgroundTemplate({ post, postSettings }) {

    const postID = post.id;
    const postTitle = post.title;
    const thumbnailSource = post.thumbnail_src;
    const authorName = post.author;
    const authorLink = post.author_link;
    const categories = post.categories;
    const date = post.date;
    const tags = post.tags;
    const content = post.content;
    const excerpt = post.excerpt;
    const commentCount = post.comment_count; 

    const showFeaturedImage = postSettings.featuredImage;
    const showAuthor = postSettings.author;
    const showDate = postSettings.date;
    const dateFormat = phpToMomentFormat(postSettings.dateFormat);
    const showCategories = postSettings.categories;
    const showCategoriesCount = postSettings.showCategoriesCount;
    const showCommentCount = postSettings.commentCount;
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
            <span>
                {post.comment_count}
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
    
    const PostContent = ({ contentVisibility, excerpt, content }) => {

        // if excerpt is not empty
        const trimmedExcerpt = trimWords(excerpt, excerptLength, excerptMoreText);

        return (
            contentVisibility !== 'never' && (
                <div className="post-content">
                    <div className="post-content-inner">
                        {contentDisplay === 'off' ? (
                        <div>{trimmedExcerpt}</div>
                        ) : (
                            <div>{content}</div>
                        )}
                    </div>
                    
                    {readMore == 'on' && (
                        <a href="#" className="more-link" style={{ textDecoration: 'none' }}>{readMoreText}</a>
                    )}
                </div>
            )
        );
    };

    let backgroundImage = thumbnailSource[0];
    const backgroundStyles = {
        backgroundImage: `url(${backgroundImage})`,
        backgroundSize: 'cover',
        backgroundPosition: 'center center',
        backgroundRepeat: 'no-repeat'
    };

    return (
        <article id={postID} className="et_pb_post clearfix grid-item">
            <div className="grid-item-cont">

            <div className="image_bg_content" style={backgroundStyles}></div>
                <div className="post-content_cont">
                    <div className="post-content-inner">
                        {showTitle == 'on' && (
                        <h2 className="entry-title">
                            <a href="" dangerouslySetInnerHTML={{ __html: postTitle }} />
                        </h2>
                        )}
                        <PostMeta />
                        <PostContent contentVisibility={contentVisibility} excerpt={excerpt} content={content} />

                    </div>
                </div>

            </div>
        </article>
    );
}
