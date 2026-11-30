import React, { useEffect } from 'react';
import {sanitizeHtml} from "../../../../../helpers";

export default function ProductDefaultTemplate({ post, postSettings }) {

    const postID = post.id;
    const postTitle = post.title;
    const thumbnailSource = post.thumbnail_src;
    const thumbnailAlt = post.thumbnail_alt;
    const authorName = post.author;
    const categories = post.categories;
    const permalink = post.permalink;
    const date = post.date;
    const tags = post.tags;
    const content = post.content;
    const excerpt = post.excerpt;
    const onsale = post.onsale;
    const commentCount = post.comment_count;
    const price = sanitizeHtml(post.price);
    const rating = sanitizeHtml(post.rating);
    const button = sanitizeHtml(post.button);
    const variation = sanitizeHtml(post.variation);

    const buttonFullwidth = postSettings.buttonFullwidth;

    const enablePrice = postSettings.enablePrice;
    const enableRating = postSettings.enableRating;
    const enableExcerpt = postSettings.enableExcerpt;
    const showExcerptListView = postSettings.showExcerptListView;
    const enableAddToCart = postSettings.enableAddToCart;
    const enableVariations = postSettings.enableVariations;
    const featuredImage = postSettings.featuredImage;
    const showAuthor = postSettings.author;
    const showDate = postSettings.date;
    const dateFormat = postSettings.dateFormat;
    const showCategories = postSettings.categories;
    const showCategoriesCount = postSettings.showCategoriesCount;
    const showCommentCount = postSettings.commentCount;
    const metaSeparator = postSettings.metaSeparator;
    const contentVisibility = postSettings.contentVisibility;
    const excerptLength = postSettings.excerptLength;
    const excerptMoreText = postSettings.excerptMoreText;
    const readMore = postSettings.readMore;
    const readMoreText = postSettings.readMoreText;
    const showTitle = postSettings.enableTitle;

    return (
        <li className={`grid-col dmach-grid-item post_id_${post.id}`}>
            <div key={post.id} className={`${post.product_class}`}>
            <div className="grid-item-cont">
            {
                featuredImage == 'on' &&
                <div className="et_pb_image_container">     
                <a href={permalink} className="woocommerce-LoopProduct-link woocommerce-loop-product__link">
                    { onsale == true && <span class="onsale">Sale!</span> }
                    <span className="et_shop_image">
                        <img 
                            fetchpriority="high" 
                            decoding="async" 
                            width="300" 
                            height="300" 
                            src={thumbnailSource[0]}
                            className="attachment-woocommerce_thumbnail size-woocommerce_thumbnail" 
                            alt={thumbnailAlt} 
                        />
                        <span className="et_overlay"></span>
                    </span>
                </a>
                </div>
            }
                <div className="post-content_cont">
                <div className="de_db_product_details">
                        {showTitle == 'on' && (
                        <h2 className="woocommerce-loop-product__title" dangerouslySetInnerHTML={{ __html: postTitle }} />
                        )}
                        { rating != 'null' && rating !== '' && enableRating == 'on' && <div dangerouslySetInnerHTML={{ __html: rating }} /> }

                        { price != 'null' && price !== '' && enablePrice == 'on' && <span className="price" dangerouslySetInnerHTML={{ __html: price }} /> }
                        {showCategories === 'on' && Array.isArray(categories) && (
                          <div className="woocommerce-loop-category__title">
                            {categories.map((catStr, i) => {
                              //if (typeof catStr !== 'string') return null; // skip invalid values

                              //const [name, count] = catStr.split('|');

                              return (
                                <>
                                  {catStr.name}
                                  {showCategoriesCount === 'on' && catStr.count && (
                                    <span className="count"> ({catStr.count})</span>
                                  )}
                                  {i < categories.length - 1 && <span className="comma">, </span>}
                                </>
                              );
                            })}
                          </div>
                        )}
                        { enableExcerpt == 'on' && excerpt !== '' && <div class="product-short-description">{excerpt}</div> }
                    
                    {button !== 'null' && button !== '' && enableAddToCart === 'on' && enableVariations === 'off' && (
                      <div
                        dangerouslySetInnerHTML={{
                          __html:
                            buttonFullwidth === 'on'
                              ? button.replace(
                                  /class=["']([^"']*)["']/,
                                  (match, classes) => `class="${classes} et_pb_button_fullwidth"`
                                )
                              : button,
                        }}
                      />
                    )}
                </div>
            </div>
            </div>
            </div>
        </li>
    );
}
