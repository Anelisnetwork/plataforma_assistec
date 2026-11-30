// initalise
import React, { useEffect, useState } from "react";
import { __ } from '@wordpress/i18n';

const {
  SelectContainer,
  TextContainer,
  ToggleContainer,
  RangeContainer,
} = window?.divi?.fieldLibrary;

const {
    FieldContainer: BaseFieldContainer,
} = window?.divi?.module;

const {
  GroupContainer,
} = window?.divi?.modal;

const nonResponsiveFeatures = {
  hover: false,
  responsive: false,
  sticky: false,
};

const FieldContainer = (props) => (
  <BaseFieldContainer
    {...props}
    features={{ ...nonResponsiveFeatures, ...(props.features || {}) }}
  />
);

export default function LoopTemplateSettings({ defaultSettingsAttrs, attrs, checkSelectVisible, checkToggleVisible,checkCheckboxVisible  }) {
  return (
    <React.Fragment>
        <GroupContainer id="loopTemplateSettings" title="Loop Template Settings">
            <FieldContainer
            label={__("Enable Overlay", "divi-ajax-filter")}
            description={__('Enable this setting to show the overlay.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.enableOverlay"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.enableOverlay}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);
                console.log(checkLoopStyle+"checkLoopStyle");
                console.log(checkLoopTemplates+"checkLoopTemplates");
                console.log("attrs",attrs);
                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>
            <FieldContainer
            label={__("Enable Price", "divi-ajax-filter")}
            description={__('Enable this setting to show the price.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.enablePrice"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.enablePrice}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Rating", "divi-ajax-filter")}
            description={__('Enable this setting to show the rating.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.enableRating"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.enableRating}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Excerpt", "divi-ajax-filter")}
            description={__('Enable this setting to show the excerpt.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.enableExcerpt"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.enableExcerpt}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Show Excerpt in List View Only", "divi-ajax-filter")}
            description={__('Show product short description on product loop when on list view.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.showExcerptListView"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.showExcerptListView}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);
                const checkGridList = checkSelectVisible(attrs, defaultSettingsAttrs, 'grid.advanced.style', 'grid_list', true);
                const checkExcerpt = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.enableExcerpt');

                return checkLoopStyle && checkLoopTemplates && checkExcerpt && checkGridList;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Add To Cart Button", "divi-ajax-filter")}
            description={__('Enable this setting to show the add to cart button.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.enableAddToCart"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.enableAddToCart}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>
            <FieldContainer
            label={__("Enable Variations", "divi-ajax-filter")}
            description={__('Enable this setting to show the variations.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.enableVariations"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.enableVariations}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'product-default', true);
                const checkPostType = checkCheckboxVisible(attrs, defaultSettingsAttrs, 'post.advanced.type', 'product');
                const enableAddToCart = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.enableAddToCart', 'product');

                return checkLoopStyle && checkLoopTemplates && checkPostType && enableAddToCart;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>
            
            <FieldContainer
            label={__("Enable Featured Image", "divi-ajax-filter")}
            description={__('Enable this setting to show the featured image.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.featuredImage"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.featuredImage}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,minimal-list', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Featured Image Size", "divi-ajax-filter")}
            description={__('Choose the image size to use for the featured image.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.featuredImageSize"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.featuredImageSize}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,minimal-list', true);
                const checkFeaturedImage = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.featuredImage');

                return checkLoopStyle && checkLoopTemplates && checkFeaturedImage;
                }
            }
            >
                <SelectContainer
                    options={{
                        thumbnail: { label: __("Thumbnail", "divi-ajax-filter")},
                        medium: { label: __("Medium", "divi-ajax-filter")},
                        medium_large: { label: __("Medium Large", "divi-ajax-filter")},
                        large: { label: __("Large", "divi-ajax-filter")},
                        full: { label: __("Full Size", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Post Title", "divi-ajax-filter")}
            description={__('Enable this setting to show the post title.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.postTitle"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.postTitle}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,image-background,minimal-list', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            

            <FieldContainer
            label={__("Enable Read More Button", "divi-ajax-filter")}
            description={__('Enable this setting to show the read more link.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.readMore"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.readMore}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,minimal-list', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Read More Text", "divi-ajax-filter")}
            description={__('Enter the text to display on the read more link.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.readMoreText"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.readMoreText}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,minimal-list', true);

                return  checkLoopStyle && checkLoopTemplates;
            }}            
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Fullwidth Button", "divi-ajax-filter")}
            description={__('Enable this setting to make the button fullwidth.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.buttonFullwidth"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.buttonFullwidth}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,minimal-list', true);
                const checkAddToCart = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.enableAddToCart');
                const checkReadMore = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.readMore');

                return checkLoopStyle && checkLoopTemplates && (checkAddToCart || checkReadMore);
            }}            
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Author", "divi-ajax-filter")}
            description={__('Enable this setting to show the author.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.author"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.author}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Date", "divi-ajax-filter")}
            description={__('Enable this setting to show the date.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.date"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.date}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Date Format", "divi-ajax-filter")}
            description={__('Choose the date format to display.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.dateFormat"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.dateFormat}
            visible={({ attrs }) => {
                const checkDate = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.date');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background', true);
                
                return checkDate && checkLoopStyle && checkLoopTemplates;
            }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Categories", "divi-ajax-filter")}
            description={__('Enable this setting to show the categories.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.categories"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.categories}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,image-background,minimal-list', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Categories Count", "divi-ajax-filter")}
            description={__('Enable this setting to show the categories.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.showCategoriesCount"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.showCategoriesCount}
            visible={({ attrs }) => {
                const checkCat = checkToggleVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.categories');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,product-default,image-background,minimal-list', true);

                return checkCat && checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Tags", "divi-ajax-filter")}
            description={__('Enable this setting to show the tags.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.tags"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.tags}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background,minimal-list', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Content Display", "divi-ajax-filter")}
            description={__('Choose the content display. Showing the content will not truncate, showing the excerpt will only display your excerpt text.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.contentDisplay"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.contentDisplay}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background,minimal-list', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <SelectContainer
                    options={{
                        off: { label: __("Excerpt", "divi-ajax-filter")},
                        on: { label: __("Content", "divi-ajax-filter")},
                        none: { label: __("No Content", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Excerpt Length (words)", "divi-ajax-filter")}
            description={__('Enter how many words in the excerpt you want displayed.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.excerptLength"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.excerptLength}
            visible={({ attrs }) => {
                const checkContentDisplay = checkSelectVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.contentDisplay', 'off');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background,minimal-list', true);

                return checkContentDisplay && checkLoopStyle && checkLoopTemplates;
            }}
            >
                <RangeContainer
                    min={1}
                    max={1000}
                    step={1}
                    defaultUnit=""
                    allowedUnits={['']}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Excerpt More Text", "divi-ajax-filter")} 
            description={__('Enter the text to display for expanding the excerpt when clicked.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.excerptMoreText"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.excerptMoreText}
            visible={({ attrs }) => {
                const checkContentDisplay = checkSelectVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.contentDisplay', 'off');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background,minimal-list', true);

                return checkContentDisplay && checkLoopStyle && checkLoopTemplates;
            }}
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Excerpt Click Action", "divi-ajax-filter")}
            description={__('Choose what happens when the excerpt more text is clicked.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.excerptFunctionality"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.excerptFunctionality}
            visible={({ attrs }) => {
                const checkContentDisplay = checkSelectVisible(attrs, defaultSettingsAttrs, 'loopTemplates.advanced.contentDisplay', 'off');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background,minimal-list', true);

                return checkContentDisplay && checkLoopStyle && checkLoopTemplates;
            }}
            >
                <SelectContainer
                    options={{
                        expand: { label: __("Expand Text", "divi-ajax-filter")},
                        link: { label: __("Go to Post", "divi-ajax-filter")},
                        nothing: { label: __("No Action", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Enable Comment Count", "divi-ajax-filter")}
            description={__('Enable this setting to show the comments.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.commentCount"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.commentCount}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog,image-background', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <ToggleContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Meta Separator", "divi-ajax-filter")}
            description={__('Enter the separator for the meta.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.metaSeparator"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.metaSeparator}
            visible={({ attrs }) => {
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);
                const checkLoopTemplates = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'divi-blog', true);

                return checkLoopStyle && checkLoopTemplates;
                }
            }
            >
                <TextContainer />
            </FieldContainer>

            <FieldContainer
            label={__("Post Content Visibility", "divi-ajax-filter")}
            description={__('Choose the post content visibility.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.contentVisibility"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.contentVisibility}
            visible={({ attrs }) => {
                const loopTemplate = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'image-background');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);

                return loopTemplate && checkLoopStyle;
            
            }
            }
            >
                <SelectContainer
                    options={{
                        hover: { label: __("Show on Hover", "divi-ajax-filter")},
                        always: { label: __("Always Show", "divi-ajax-filter")},
                        never: { label: __("Never Show", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Image Hover Animation", "divi-ajax-filter")}
            description={__('Choose the image hover animation.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.imageHoverAnimation"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.imageHoverAnimation}
            visible={({ attrs }) => {
                const loopTemplate = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'image-background');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);

                return loopTemplate && checkLoopStyle;
            }}
            >
                <SelectContainer
                    options={{
                        none: { label: __("None", "divi-ajax-filter")},
                        zoomIn: { label: __("Zoom In", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Content Alignment", "divi-ajax-filter")}
            description={__('Choose the content alignment.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.contentAlignment"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.contentAlignment}
            visible={({ attrs }) => {
                const loopTemplate = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'image-background');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);

                return loopTemplate && checkLoopStyle;
            }}
            >
                <SelectContainer
                    options={{
                        none: { label: __("None", "divi-ajax-filter")},
                        center_center: { label: __("Center Center", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

            <FieldContainer
            label={__("Color Theme", "divi-ajax-filter")}
            description={__('Choose the color theme.', "divi-ajax-filter")}
            attrName="loopTemplates.advanced.colorTheme"
            defaultAttr={defaultSettingsAttrs?.loopTemplates?.advanced?.colorTheme}
            visible={({ attrs }) => {
                const loopTemplate = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopTemplates', 'image-background');
                const checkLoopStyle = checkSelectVisible(attrs, defaultSettingsAttrs, 'loop.advanced.loopStyle', 'on', true);

                return loopTemplate && checkLoopStyle;
            }}
            >
                <SelectContainer
                    options={{
                        light: { label: __("Light", "divi-ajax-filter")},
                        dark: { label: __("Dark", "divi-ajax-filter")},
                    }}
                />
            </FieldContainer>

        </GroupContainer>
        
    </React.Fragment>    
  );
}
