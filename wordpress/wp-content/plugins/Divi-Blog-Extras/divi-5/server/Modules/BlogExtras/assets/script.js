jQuery(document).ready(function($){

    let isFrontEnd = true;
    if ( 'undefined' !== typeof( window.et_builder_utils_params ) ) {
        if ( 'undefined' !== typeof( window.et_builder_utils_params.builderType ) ) {
            let isBuilderType = window.et_builder_utils_params.builderType;
            if ( 'fe' !== isBuilderType ) {
                isFrontEnd = false;
            }
        }
    } else {
        let isBuilder = 'object' === typeof window.ET_Builder;
        isFrontEnd = ! isBuilder;
    }

    if ( $('body').find( '.el-dbe-blog-extra-slider' ).length > 0 ) {
        $( '.el-dbe-blog-extra-slider' ).each( function() {
            dbe_init_blog_slider( $(this) );
        } );
    }

    if ( $('.el-dbe-blog-extra .el-isotope-container').length > 0 ) { 
        $('.el-dbe-blog-extra .el-isotope-container').isotope({
            // options
            itemSelector: '.el-isotope-item',
            layoutMode: 'masonry',
            percentPosition: true,
            resize: true,
            masonry: {
                columnWidth: '.el-isotope-item',
                gutter: '.el-isotope-item-gutter'
            }
        });
        
        $('.el-dbe-blog-extra .el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
            $('.el-dbe-blog-extra .el-isotope-container').isotope('layout');
            $('.el-dbe-blog-extra .el-isotope-container').isotope('reloadItems');
        });
    }

    $( 'body' ).on( 'click', '.el-dbe-category-mobile-menu, .el-dbe-mobile-active-category', function() {
        let $this = $(this);
        $this.parents( '.el-dbe-filterable-categories' ).find( '.el-dbe-post-categories' ).slideToggle();
    });

    $( 'body' ).on( 'click', '.el-dbe-filterable-categories.active .el-dbe-post-categories li', function() {
        let $this = $(this);
        $this.parents( '.el-dbe-post-categories' ).slideToggle();
    });

    if ( isFrontEnd ) {
        /* Category Filter */
        $('body').on('click', '.el-dbe-post-categories a', function(e) {
            e.preventDefault();

            if ( $(this).hasClass('el-dbe-active-category') || $(this).hasClass('el-dbe-disabled') ) {
                return false;
            }

            let $this                   = $(this),
                blog                    = $this.parents('.et_pb_blog_extras').find('.el-dbe-blog-extra'),
                href                    = $this.attr( 'href' ),
                termId                  = parseInt( $this.data( 'term-id' ) ),
                current_href            = window.location.href,
                module_classes          = $this.closest('.et_pb_module').attr('class').split(' '),
                module_class_processed  = '',
                animation_classes       = el_get_animation_classes(),
                $current_module;
            
            $this.parents('.el-dbe-filterable-categories').find('.el-dbe-mobile-active-category').text( $this.text() );
            $this.parents('.el-dbe-post-categories').find('a').removeClass('el-dbe-active-category');
            $this.addClass('el-dbe-active-category');
            $this.parents('.el-dbe-post-categories').find('a').addClass('el-dbe-disabled');

            $.each( module_classes, function(index, value) {
                // skip animation classes so no wrong href is formed afterwards
                if ( $.inArray( value, animation_classes ) !== -1 || 'et_had_animation' === value ) {
                    return;
                }
                if ( '' !== value.trim() ) {
                    module_class_processed += '.' + value;
                }
            });

            $current_module = $( module_class_processed );

            el_remove_animation( $current_module );

            blog.fadeTo( '300', 0.2, function() {

                let paginate = function (page) {
                    let $page    = jQuery(page);

                    let $content = $page.find(module_class_processed + ' .el-dbe-blog-extra').html();
                    
                    // Append current page with new one
                    if ( typeof $content === 'undefined' ) {
                        $content = $page.find( module_class_processed + ' .entry');
                    }

                    $current_module.find('.el-dbe-blog-extra').html($content);

                    if ( $current_module.find('.jetpack-lazy-image').length > 0 ) {
                        let jetpackLazyImagesLoadEvent;
                        try {
                            jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                bubbles: true,
                                cancelable: true
                            } );
                        } catch ( e ) {
                            jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                            jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                        }
                        jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                    }

                    if ( $current_module.find('.el-dbe-blog-extra .el-isotope-container').length > 0 ) {
                        $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope({
                            // options
                            itemSelector: '.el-isotope-item',
                            layoutMode: 'masonry',
                            percentPosition: true,
                            resize: true,
                            masonry: {
                                columnWidth: '.el-isotope-item',
                                gutter: '.el-isotope-item-gutter'
                            }
                        });
                        $current_module.find('.el-dbe-blog-extra .el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                           $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope('layout');
                           $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope('reloadItems');
                        });
                    }

                    blog.fadeTo( '300', 1 );
                    $this.parents('.el-dbe-post-categories').find('a').removeClass('el-dbe-disabled');
                    
                    let scrollTopAnimation = $this.parents('.et_pb_posts').data('scroll_top_animation');
                    if ( scrollTopAnimation.includes('filterable_categories') ) {
                        // scroll to the top of the module
                        let topHeaderHeight     = 0,
                            mainHeaderHeight    = 0,
                            tbHeaderHeight      = 0;

                        if ( $('body').find('#top-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            topHeaderHeight = parseFloat( $('#top-header').innerHeight() );
                        }
                        
                        if ( $('body').find('#main-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            mainHeaderHeight = parseFloat( $('#main-header').innerHeight() );
                        }

                        if ( $('body').find('.et-l--header').length > 0 && $('body').find('.et-l--header .et_builder_inner_content').hasClass('has_et_pb_sticky') ) {
                            tbHeaderHeight = parseFloat( $('.et-l--header').innerHeight() );
                        }

                        let headerHeight = topHeaderHeight + mainHeaderHeight + tbHeaderHeight + 50;
                        $( 'html, body' ).animate({
                            scrollTop: ( $current_module.offset().top - headerHeight )
                        });
                    }
                };

                jQuery.ajax({
                    type: "POST",
                    url: href,
                    data: {
                        post_category: termId,
                        el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                    },
                    success: paginate,
                    error: function (page) {
                        if (404 === page.status && jQuery('body.error404').length > 0) {
                            // Special case if module is being displayed on the 404 page.
                            //paginate(page.responseText);
                        }
                    }
                });

            });
        });

        /* Load More Pagination */
        $('body').on( 'click', '.el-load-more', function(e) {
            e.preventDefault();
            let elem                    = $(this);
            let blog                    = elem.parents('.el-dbe-blog-extra');
            let href                    = elem.attr('href');
            let current_href            = window.location.href;
            let module_classes          = elem.closest('.et_pb_module').attr('class').split(' ');
            let module_class_processed  = '';
            let color                   = elem.css('color');
            let animation_classes       = el_get_animation_classes();
            let termId                  = 0;
            let $current_module;

            elem.remove();

            if ( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').length > 0 ) {
                termId = parseInt( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').data('term-id') );
            }
            
            blog.find('.ajax-pagination').append('<span class="el-loader" style="color: '+color+';">Loading...</span>');

            // construct the selector for current module
            $.each(module_classes, function(index, value) {
                // skip animation classes so no wrong href is formed afterwards
                if ($.inArray(value, animation_classes) !== -1 || 'et_had_animation' === value) {
                    return;
                }
                if ('' !== value.trim()) {
                    module_class_processed += '.' + value;
                }
            });

            $current_module = $( module_class_processed );

            el_remove_animation( $current_module );

            let paginate = function (page) {
                let $page    = jQuery(page);
                let $content = '';
                
                blog.find('.el-loader').fadeOut('1500');
                blog.find('.ajax-pagination').remove();

                window.history.pushState(null, document.title, href);

                if ( $page.find(module_class_processed + ' .el-dbe-blog-extra .el-isotope-container').length > 0 ) {
                    $page.find(module_class_processed + ' .el-dbe-blog-extra .el-isotope-container').find('.el-isotope-item-gutter').remove();
                    let $masonry_content    = jQuery( $page.find(module_class_processed + ' .el-dbe-blog-extra .el-isotope-container').html() );
                    let $pagination         = '<div class="ajax-pagination">' + $page.find(module_class_processed + ' .el-dbe-blog-extra .ajax-pagination').html() + '</div>';
                    
                    // Append current page with new one
                    blog.find('.el-isotope-container').append( $masonry_content ).isotope( 'appended', $masonry_content );
                    blog.find('.el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                        blog.find('.el-isotope-container').isotope('layout');
                        blog.find('.el-isotope-container').isotope('reloadItems');
                    });
                    blog.append( $pagination );
                    if ( $current_module.find('.jetpack-lazy-image').length > 0 ) {
                        let jetpackLazyImagesLoadEvent;
                        try {
                            jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                bubbles: true,
                                cancelable: true
                            } );
                        } catch ( e ) {
                            jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                            jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                        }
                        jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                    }
                } else {
                    $content = $page.find(module_class_processed + ' .el-dbe-blog-extra').html();
                    // Append current page with new one
                    $current_module.find('.el-dbe-blog-extra').append($content);
                    if ( $current_module.find('.jetpack-lazy-image').length > 0 ) {
                        let jetpackLazyImagesLoadEvent;
                        try {
                            jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                bubbles: true,
                                cancelable: true
                            } );
                        } catch ( e ) {
                            jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                            jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                        }
                        jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                    }
                }
                
            };

            jQuery.ajax({
                type: "POST",
                url: href,
                data: {
                    post_category: termId,
                    el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                },
                success: paginate,
                error: function (page) {
                    if (404 === page.status && jQuery('body.error404').length > 0) {
                        // Special case if a blog module is being displayed on the 404 page.
                        //paginate(page.responseText);
                    }
                }
            });

            return false;
        });

        /* Show Few Pagination */
        $('body').on( 'click', '.el-show-less', function(e) {
            e.preventDefault();
            let elem                    = $(this);
            let blog                    = elem.parents('.el-dbe-blog-extra');
            let href                    = elem.attr('href');
            let current_href            = window.location.href;
            let module_classes          = elem.closest('.et_pb_module').attr('class').split(' ');
            let module_class_processed  = '';
            let color                   = elem.css('color');
            let animation_classes       = el_get_animation_classes();
            let termId                  = 0;
            let $current_module;

            elem.remove();

            if ( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').length > 0 ) {
                termId = parseInt( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').data('term-id') );
            }
            
            blog.find('.ajax-pagination').append('<span class="el-loader" style="color: '+color+';">Loading...</span>');

            // construct the selector for current module
            $.each(module_classes, function(index, value) {
                // skip animation classes so no wrong href is formed afterwards
                if ($.inArray(value, animation_classes) !== -1 || 'et_had_animation' === value) {
                    return;
                }
                if ('' !== value.trim()) {
                    module_class_processed += '.' + value;
                }
            });

            $current_module = $( module_class_processed );

            el_remove_animation( $current_module );

            $current_module.fadeTo( '300', 0.2, function() {
                let paginate = function (page) {
                    let $page    = jQuery(page);
                    let $content = $page.find(module_class_processed + ' .el-dbe-blog-extra');

                    window.history.pushState(null, document.title, href);
                    
                    // Replace current page with new one
                    $current_module.find('.el-dbe-blog-extra').replaceWith($content);
                    if ( $current_module.find('.jetpack-lazy-image').length > 0 ) {
                        let jetpackLazyImagesLoadEvent;
                        try {
                            jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                bubbles: true,
                                cancelable: true
                            } );
                        } catch ( e ) {
                            jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                            jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                        }
                        jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                    }
                    if ( $current_module.find('.el-dbe-blog-extra .el-isotope-container').length > 0 ) {
                        $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope({
                            // options
                            itemSelector: '.el-isotope-item',
                            layoutMode: 'masonry',
                            percentPosition: true,
                            resize: true,
                            masonry: {
                                columnWidth: '.el-isotope-item',
                                gutter: '.el-isotope-item-gutter'
                            }
                        });
                        $current_module.find('.el-dbe-blog-extra .el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                            $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope('layout');
                            $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope('reloadItems');
                        });
                    }
                    
                    $current_module.fadeTo( '300', 1 );

                    let scrollTopAnimation = $current_module.find('.et_pb_posts').data('scroll_top_animation');
                    if ( scrollTopAnimation.includes('ajax_load_more') ) {
                        // scroll to the top of the module
                        let topHeaderHeight     = 0,
                            mainHeaderHeight    = 0,
                            tbHeaderHeight      = 0;

                        if ( $('body').find('#top-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            topHeaderHeight = parseFloat( $('#top-header').innerHeight() );
                        }
                        
                        if ( $('body').find('#main-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            mainHeaderHeight = parseFloat( $('#main-header').innerHeight() );
                        }

                        if ( $('body').find('.et-l--header').length > 0 && $('body').find('.et-l--header .et_builder_inner_content').hasClass('has_et_pb_sticky') ) {
                            tbHeaderHeight = parseFloat( $('.et-l--header').innerHeight() );
                        }

                        let headerHeight = topHeaderHeight + mainHeaderHeight + tbHeaderHeight + 50;
                        $( 'html, body' ).animate({
                            scrollTop: ( $current_module.offset().top - headerHeight )
                        });
                    }
                };

                jQuery.ajax({
                    type: "POST",
                    url: href,
                    data: {
                        post_category: termId,
                        el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                    },
                    success: paginate,
                    error: function (page) {
                        if (404 === page.status && jQuery('body.error404').length > 0) {
                            // Special case if a blog module is being displayed on the 404 page.
                            //paginate(page.responseText);
                        }
                    }
                });
            });

            return false;
        });

        /* Numbered Pagination */
        $('body').on( 'click', '.el-blog-pagination .wp-pagenavi a,.el-blog-pagination a', function(e) {
            e.preventDefault();
            let elem                    = $(this);
            let href                    = elem.attr('href');
            let current_href            = window.location.href;
            let module_classes          = elem.closest('.et_pb_module').attr('class').split(' ');
            let module_class_processed  = '';
            let animation_classes       = el_get_animation_classes();
            let termId                  = 0;
            let $current_module;

            if ( elem.parents('.et_pb_blog_extras').find('.el-dbe-active-category').length > 0 ) {
                termId = parseInt( elem.parents('.et_pb_blog_extras').find('.el-dbe-active-category').data('term-id') );
            }

            // construct the selector for current module
            $.each(module_classes, function(index, value) {
                // skip animation classes so no wrong href is formed afterwards
                if ($.inArray(value, animation_classes) !== -1 || 'et_had_animation' === value) {
                    return;
                }
                if ( '' !== value.trim() ) {
                    module_class_processed += '.' + value;
                }
            });

            $current_module = $( module_class_processed );

            el_remove_animation( $current_module );

            $current_module.fadeTo( '300', 0.2, function() {
                let paginate = function (page) {
                    let $page    = jQuery(page);
                    // Find custom style
                    let $style   = $page.filter('#et-builder-module-design-cached-inline-styles');
                    // Make sure it's included in the new content
                    let $content = $page.find(module_class_processed + ' .el-dbe-blog-extra').prepend($style);

                    window.history.pushState(null, document.title, href);

                    el_remove_animation($content);
                    
                    // Replace current page with new one
                    $current_module.find('.el-dbe-blog-extra').replaceWith($content);

                    if ( $current_module.find('.jetpack-lazy-image').length > 0 ) {
                        let jetpackLazyImagesLoadEvent;
                        try {
                            jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                bubbles: true,
                                cancelable: true
                            } );
                        } catch ( e ) {
                            jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                            jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                        }
                        jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                    }
                    
                    if ( $current_module.find('.el-isotope-container').length > 0 ) {
                        // Append current page with new one
                        $current_module.find('.el-isotope-container').isotope({
                            // options
                            itemSelector: '.el-isotope-item',
                            layoutMode: 'masonry',
                            percentPosition: true,
                            resize: true,
                            masonry: {
                                columnWidth: '.el-isotope-item',
                                gutter: '.el-isotope-item-gutter'
                            }
                        });
                        $current_module.find('.el-dbe-blog-extra .el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                            $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope('layout');
                            $current_module.find('.el-dbe-blog-extra .el-isotope-container').isotope('reloadItems');
                        });
                    }

                    $current_module.fadeTo( '300', 1 );

                    let scrollTopAnimation = $current_module.find('.et_pb_posts').data('scroll_top_animation');
                    if ( scrollTopAnimation.includes('numbered_pagination') ) {
                        // scroll to the top of the module
                        let topHeaderHeight     = 0,
                            mainHeaderHeight    = 0,
                            tbHeaderHeight      = 0;

                        if ( $('body').find('#top-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            topHeaderHeight = parseFloat( $('#top-header').innerHeight() );
                        }
                        
                        if ( $('body').find('#main-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            mainHeaderHeight = parseFloat( $('#main-header').innerHeight() );
                        }

                        if ( $('body').find('.et-l--header').length > 0 && $('body').find('.et-l--header .et_builder_inner_content').hasClass('has_et_pb_sticky') ) {
                            tbHeaderHeight = parseFloat( $('.et-l--header').innerHeight() );
                        }

                        let headerHeight = topHeaderHeight + mainHeaderHeight + tbHeaderHeight + 50;
                        $( 'html, body' ).animate({
                            scrollTop: ( $current_module.offset().top - headerHeight )
                        });
                    }
                };

                jQuery.ajax({
                    type: "POST",
                    url: href,
                    data: {
                        post_category: termId,
                        el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                    },
                    success: paginate,
                    error: function (page) {
                        if (404 === page.status && jQuery('body.error404').length > 0) {
                            // Special case if a blog module is being displayed on the 404 page.
                            //paginate(page.responseText);
                        }
                    }
                });
            });

            return false;
        });
    } else {
        /* Category Filter */
        $( 'body' ).on('click', '.el-dbe-post-categories a', function(e) {
            e.preventDefault();

            if ( $(this).hasClass('el-dbe-active-category') || $(this).hasClass('el-dbe-disabled') ) {
                return false;
            }

            let $this       = $(this),
                blog        = $this.parents().find('.el-dbe-blog-extra');
                $termId     = $this.data('category'),
                blogProps   = blog.next('.el-blog-params').find('.divi-blog-extras-props').val();
            
            
            $this.parents('.el-dbe-filterable-categories').find('.el-dbe-mobile-active-category').text( $this.text() );
            $this.parents('.el-dbe-post-categories').find('a').removeClass('el-dbe-active-category');
            $this.addClass('el-dbe-active-category');
            $this.parents('.el-dbe-post-categories').find('a').addClass('el-dbe-disabled');

            blog.fadeTo( '300', 0.2, function() {
                $.ajax({
                    type: "POST",
                    url: DiviBlogExtrasFrontendData.ajaxurl,
                    data: {
                        action: 'el_load_posts',
                        el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                        props: blogProps,
                        post_category: $termId,
                    },
                    success: function ( response ) {
                        if ( response !== '' ){
                            $this.parents('.el-dbe-post-categories').find('a').removeClass('el-dbe-active-category');
                            $this.parents('.el-dbe-post-categories').find('a').removeClass('el-dbe-disabled');
                            $this.addClass('el-dbe-active-category' );

                            if ( blog.find('.el-isotope-container').length > 0 ) {
                                let $masonry_content = $( response[0] );
                                blog.find('.el-isotope-container').html($masonry_content);
                                blog.find('.el-isotope-container').html($masonry_content).isotope('layout').isotope('reloadItems');
                                blog.find('.el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                                    blog.find('.el-isotope-container').isotope('layout');
                                    blog.find('.el-isotope-container').isotope('reloadItems');
                                });
                                blog.find('.el-blog-pagination').remove();
                                blog.find('.ajax-pagination').remove();
                                blog.append( response[1] );
                                if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                                    let jetpackLazyImagesLoadEvent;
                                    try {
                                        jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                            bubbles: true,
                                            cancelable: true
                                        } );
                                    } catch ( e ) {
                                        jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                        jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                                    }
                                    jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                                }
                            } else {
                                blog.html(response[0] + response[1]);
                                if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                                    let jetpackLazyImagesLoadEvent;
                                    try {
                                        jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                            bubbles: true,
                                            cancelable: true
                                        } );
                                    } catch ( e ) {
                                        jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                        jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                                    }
                                    jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                                }
                            }
                            blog.fadeTo( '300', 1 );
                            let scrollTopAnimation = blog.parents('.et_pb_posts').data('scroll_top_animation');
                            if ( scrollTopAnimation.includes('filterable_categories') ) {
                                // scroll to the top of the module
                                let topHeaderHeight     = 0,
                                    mainHeaderHeight    = 0,
                                    tbHeaderHeight      = 0;

                                if ( $('body').find('#top-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                                    topHeaderHeight = parseFloat( $('#top-header').innerHeight() );
                                }
                                
                                if ( $('body').find('#main-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                                    mainHeaderHeight = parseFloat( $('#main-header').innerHeight() );
                                }

                                if ( $('body').find('.et-l--header').length > 0 && $('body').find('.et-l--header .et_builder_inner_content').hasClass('has_et_pb_sticky') ) {
                                    tbHeaderHeight = parseFloat( $('.et-l--header').innerHeight() );
                                }

                                let headerHeight = topHeaderHeight + mainHeaderHeight + tbHeaderHeight + 50;
                                $( 'html, body' ).animate({
                                    scrollTop: ( blog.parents('.et_pb_blog_extras').offset().top - headerHeight )
                                });
                            }
                        }
                    },
                    error: function () {
                    
                    }
                });
            });
        });

        /* Load More Pagination */
        $('body').on('click', '.el-load-more', function(e){
            e.preventDefault();
            let elem        = $(this);
            let blog        = elem.parents('.el-dbe-blog-extra');
            let href        = elem.attr('href');
            let page        = el_paginationListener(href);
            let blogProps   = blog.next('.el-blog-params').find('.divi-blog-extras-props').val();
            let color       = elem.css('color');
            let loader      = '<span class="el-loader" style="color:'+color+';">Loading...</span>';
            let $termId     = 0;

            if ( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').length > 0 ) {
                $termId     = blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').data('category');
            }

            elem.remove();
            
            blog.find('.ajax-pagination').append(loader);

            jQuery.ajax({
                type: "POST",
                url: DiviBlogExtrasFrontendData.ajaxurl,
                data: {
                    action: 'el_load_posts',
                    el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                    current_page: page,
                    props: blogProps,
                    post_category: $termId,
                },
                success: function (response) {
                    blog.find('.el-loader').fadeOut('1500');
                    blog.find('.ajax-pagination').remove();
                    if ( blog.find('.el-isotope-container').length > 0 ) {
                        let $masonry_content = $( response[0] );
                        blog.find('.el-isotope-container').append( $masonry_content ).isotope( 'appended', $masonry_content );
                        blog.find('.el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                            blog.find('.el-isotope-container').isotope('layout');
                            blog.find('.el-isotope-container').isotope('reloadItems');
                        });
                        blog.append( response[1] );
                        if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                            let jetpackLazyImagesLoadEvent;
                            try {
                                jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                    bubbles: true,
                                    cancelable: true
                                } );
                            } catch ( e ) {
                                jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                            }
                            jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                        }
                    } else {
                        blog.append( response[0] + response[1] );
                        if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                            let jetpackLazyImagesLoadEvent;
                            try {
                                jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                    bubbles: true,
                                    cancelable: true
                                } );
                            } catch ( e ) {
                                jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                            }
                            jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                        }
                    }
                },
                error: function (err) {
                    location.reload();
                }
            });
        });

        /* Show Few Pagination */
        $('body').on('click', '.el-show-less', function(e){
            e.preventDefault();
            let elem        = $(this);
            let blog        = elem.parents('.el-dbe-blog-extra');
            let href        = elem.attr('href');
            let page        = el_paginationListener(href);
            let blogProps   = blog.next('.el-blog-params').find('.divi-blog-extras-props').val();
            let color       = elem.css('color');
            let loader      = '<span class="el-loader" style="color:'+color+';">Loading...</span>';
            let $termId     = 0;

            if ( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').length > 0 ) {
                $termId     = blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').data('category');
            }

            elem.remove();
            
            blog.find('.ajax-pagination').append(loader);

            jQuery.ajax({
                type: "POST",
                url: DiviBlogExtrasFrontendData.ajaxurl,
                data: {
                    action: 'el_load_posts',
                    el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                    current_page: page,
                    props: blogProps,
                    post_category: $termId,
                },
                success: function (response) {
                    blog.find('.el-loader').fadeOut('1500');
                    blog.find('.ajax-pagination').remove();
                    if ( blog.find('.el-isotope-container').length > 0 ) {
                        let $masonry_content = $( response[0] );
                        blog.find('.el-isotope-container').html($masonry_content);
                        blog.find('.el-isotope-container').isotope('layout').isotope('reloadItems');
                        blog.find('.el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                            blog.find('.el-isotope-container').isotope('layout');
                            blog.find('.el-isotope-container').isotope('reloadItems');
                        });
                        blog.append( response[1] );
                        if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                            let jetpackLazyImagesLoadEvent;
                            try {
                                jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                    bubbles: true,
                                    cancelable: true
                                } );
                            } catch ( e ) {
                                jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                            }
                            jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                        }
                    } else {
                        blog.html( response[0] + response[1] );
                        if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                            let jetpackLazyImagesLoadEvent;
                            try {
                                jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                    bubbles: true,
                                    cancelable: true
                                } );
                            } catch ( e ) {
                                jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                            }
                            jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                        }
                    }

                    let scrollTopAnimation = blog.parents('.et_pb_posts').data('scroll_top_animation');
                    if ( scrollTopAnimation.includes('ajax_load_more') ) {
                        // scroll to the top of the module
                        let topHeaderHeight     = 0,
                            mainHeaderHeight    = 0,
                            tbHeaderHeight      = 0;

                        if ( $('body').find('#top-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            topHeaderHeight = parseFloat( $('#top-header').innerHeight() );
                        }
                        
                        if ( $('body').find('#main-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                            mainHeaderHeight = parseFloat( $('#main-header').innerHeight() );
                        }

                        if ( $('body').find('.et-l--header').length > 0 && $('body').find('.et-l--header .et_builder_inner_content').hasClass('has_et_pb_sticky') ) {
                            tbHeaderHeight = parseFloat( $('.et-l--header').innerHeight() );
                        }

                        let headerHeight = topHeaderHeight + mainHeaderHeight + tbHeaderHeight + 50;
                        $( 'html, body' ).animate({
                            scrollTop: ( blog.offset().top - headerHeight )
                        });
                    }
                },
                error: function (err) {
                    location.reload();
                }
            });
        });

        /* Numbered Pagination */
        $('body').on( 'click', '.el-blog-pagination .wp-pagenavi a,.el-blog-pagination a', function(e) {
            e.preventDefault();
            let elem            = $(this);
            let blog            = elem.parents('.el-dbe-blog-extra');
            let href            = elem.attr('href');
            let page            = el_paginationListener(href);
            let blogProps       = blog.next('.el-blog-params').find('.divi-blog-extras-props').val();
            var $current_module = elem.closest('.et_pb_module');
            let $termId     = 0;

            if ( blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').length > 0 ) {
                $termId     = blog.parents('.et_pb_blog_extras').find('.el-dbe-active-category').data('category');
            }

            $current_module.fadeTo( '300', 0.2, function() {
                jQuery.ajax({
                    type: "POST",
                    url: DiviBlogExtrasFrontendData.ajaxurl,
                    data: {
                        action: 'el_load_posts',
                        el_dbe_nonce: DiviBlogExtrasFrontendData.ajax_nonce,
                        current_page: page,
                        props: blogProps,
                        post_category: $termId,
                    },
                    success: function (response) {
                        blog.find('.el-blog-pagination').remove();
                        if ( blog.find('.el-isotope-container').length > 0 ) {
                            let $masonry_content = $( response[0] );
                            blog.find('.el-isotope-container').html($masonry_content);
                            blog.find('.el-isotope-container').html($masonry_content).isotope('layout').isotope('reloadItems');
                            blog.find('.el-isotope-container').imagesLoaded( { background: '.post-media' } ).progress( function() {
                                blog.find('.el-isotope-container').isotope('layout');
                                blog.find('.el-isotope-container').isotope('reloadItems');
                            });
                            blog.append( response[1] );
                            if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                                let jetpackLazyImagesLoadEvent;
                                try {
                                    jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                        bubbles: true,
                                        cancelable: true
                                    } );
                                } catch ( e ) {
                                    jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                    jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                                }
                                jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                            }
                        } else {
                            blog.html(response[0] + response[1]);
                            if ( blog.find('.jetpack-lazy-image').length > 0 ) {
                                let jetpackLazyImagesLoadEvent;
                                try {
                                    jetpackLazyImagesLoadEvent = new Event( 'jetpack-lazy-images-load', {
                                        bubbles: true,
                                        cancelable: true
                                    } );
                                } catch ( e ) {
                                    jetpackLazyImagesLoadEvent = document.createEvent( 'Event' )
                                    jetpackLazyImagesLoadEvent.initEvent( 'jetpack-lazy-images-load', true, true );
                                }
                                jQuery( 'body' ).get( 0 ).dispatchEvent( jetpackLazyImagesLoadEvent );
                            }
                        }
                        $current_module.fadeTo( '300', 1 );

                        let scrollTopAnimation = blog.parents('.et_pb_posts').data('scroll_top_animation');
                        if ( scrollTopAnimation.includes('numbered_pagination') ) {
                            // scroll to the top of the module
                            let topHeaderHeight     = 0,
                                mainHeaderHeight    = 0,
                                tbHeaderHeight      = 0;

                            if ( $('body').find('#top-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                                topHeaderHeight = parseFloat( $('#top-header').innerHeight() );
                            }
                            
                            if ( $('body').find('#main-header').length > 0 && $('body').hasClass('et_fixed_nav') ) {
                                mainHeaderHeight = parseFloat( $('#main-header').innerHeight() );
                            }

                            if ( $('body').find('.et-l--header').length > 0 && $('body').find('.et-l--header .et_builder_inner_content').hasClass('has_et_pb_sticky') ) {
                                tbHeaderHeight = parseFloat( $('.et-l--header').innerHeight() );
                            }

                            let headerHeight = topHeaderHeight + mainHeaderHeight + tbHeaderHeight + 50;
                            $( 'html, body' ).animate({
                                scrollTop: ( $current_module.offset().top - headerHeight )
                            });
                        }
                    },
                    error: function (err) {
                        location.reload();
                    }
                });
            });

            return false;
        });
    }
    
    if ( $('body').find('.el-dbe-blog-extra .post-categories a').length > 0 ) {
        $('body').on('mouseenter', '.el-dbe-blog-extra .post-categories a', function(){
            if ( $(this).data('color-hover') || $(this).data('bgcolor-hover') ) {
                var color   = $(this).data('color-hover').trim();
                var bgcolor = $(this).data('bgcolor-hover').trim();
                var style   = '';
                if( typeof(color) !== 'undefined' && color !== '' ){
                    color = color + ' !important;';
                    style += 'color:' + color;
                }
                if( typeof(bgcolor) !== 'undefined' && bgcolor !== '' ){
                    bgcolor = bgcolor + ' !important;';
                    style += 'background-color:' + bgcolor;
                    if( $(this).parents('.et_pb_post_extra').hasClass('el_dbe_block_extended') ){
                        style += 'border-color:' + bgcolor;
                    }
                }
                $(this).attr('style', style);
            }
        });
        $('body').on('mouseout', '.el-dbe-blog-extra .post-categories a', function(){
            if ( $(this).data('color') || $(this).data('bgcolor') ) {
                var color   = $(this).data('color').trim();
                var bgcolor = $(this).data('bgcolor').trim();
                var style   = '';
                if( typeof(color) !== 'undefined' && color !== '' ){
                    color = color + ' !important;';
                    style += 'color:' + color;
                }
                if( typeof(bgcolor) !== 'undefined' && bgcolor !== '' ){
                    bgcolor = bgcolor + ' !important;';
                    style += 'background-color:' + bgcolor;
                    if( $(this).parents('.et_pb_post_extra').hasClass('el_dbe_block_extended') ){
                        style += 'border-color:' + bgcolor;
                    }
                }
                $(this).attr('style', style);
            }
        });
    }
    
    $(window).resize( function() {
        let windowWidth = $(this).width();
        $( '.el-dbe-filterable-categories' ).each( function() {
            if ( 'on' === $(this).data('hamburger-filter') ) {
                if ( windowWidth > 980 ) {
                    $(this).removeClass( 'active' );
                    $(this).find( '.el-dbe-post-categories' ).css( 'display', 'block' );
                } else {
                    $(this).addClass( 'active' );
                    $(this).find( '.el-dbe-post-categories' ).css( 'display', 'none' );
                }
            }
        });
    });

});

function dbe_init_blog_slider( $wrapObj ) {
    if ( $wrapObj.find( '.swiper-container' ).length < 1 || $wrapObj.find( '.swiper-slide' ).length < 1 ) {
        return;
    }

    if ( ! $wrapObj.closest('.et_pb_blog_extras').find( '.et_pb_posts' ).data('slide_effect') ) {
        return;
    }

    let $orderClass   = $wrapObj.closest('.et_pb_blog_extras').prop('class').match(/(et_pb_blog_extras\_[^\s]*)/)[0],

        $slidesPerGroup             = 1,
        $slidesPerGroupIpad         = 1,
        $slidesPerGroupMobile       = 1,
        $slidesPerGroupSkip         = 0,
        $slidesPerGroupSkipIpad     = 0,
        $slidesPerGroupSkipMobile   = 0,
        $blogs_per_view             = 1,
        $blogs_per_view_ipad        = 1,
        $blogs_per_view_mobile      = 1,
        $blogs_space_between        = 0,
        $blogs_space_between_ipad   = 0,
        $blogs_space_between_mobile = 0;

    const dataObj = $wrapObj.closest('.et_pb_blog_extras').find( '.et_pb_posts' );
    let settings  = {
        'slide_effect'                : dataObj.attr( 'data-slide_effect' ),
        'show_arrow'                  : dataObj.attr( 'data-show_arrow' ),
        'show_control'                : dataObj.attr( 'data-show_control_dot' ),
        'loop'                        : dataObj.attr( 'data-slider_loop' ),
        'autoplay'                    : dataObj.attr( 'data-autoplay' ),
        'autoplay_speed'              : dataObj.attr( 'data-autoplay_speed' ),
        'transition_duration'         : dataObj.attr( 'data-transition_duration' ),
        'pause_on_hover'              : dataObj.attr( 'data-pause_on_hover' ),
        'equalize_slides_height'      : dataObj.attr( 'data-equalize_slides_height' ),
        'enable_coverflow_shadow'     : dataObj.attr( 'data-enable_coverflow_shadow' ),
        'coverflow_rotate'            : dataObj.attr( 'data-coverflow_rotate' ),
        'coverflow_depth'             : dataObj.attr( 'data-coverflow_depth' ),
        'dynamic_bullets'             : dataObj.attr( 'data-enable_dynamic_dots' ),
        'per_view'                    : dataObj.attr( 'data-per_view' ),
        'per_view_tablet'             : dataObj.attr( 'data-per_view_tablet' ),
        'per_view_phone'              : dataObj.attr( 'data-per_view_phone' ),
        'per_group'                   : dataObj.attr( 'data-per_group' ),
        'per_group_tablet'            : dataObj.attr( 'data-per_group_tablet' ),
        'per_group_phone'             : dataObj.attr( 'data-per_group_phone' ),
        'space_between_slides'        : dataObj.attr( 'data-space_between_slides' ),
        'space_between_slides_tablet' : dataObj.attr( 'data-space_between_slides_tablet' ),
        'space_between_slides_phone'  : dataObj.attr( 'data-space_between_slides_phone' ),
    };

    let slideEffect = ( settings.slide_effect ) ?? 'slide';
    if ( 'slide' === slideEffect || 'coverflow' === slideEffect ) {

        $blogs_per_view             = ( settings?.per_view ) ? settings.per_view : '3';
        $blogs_per_view_ipad        = ( settings?.per_view_tablet ) ? settings.per_view_tablet : $blogs_per_view;
        $blogs_per_view_mobile      = ( settings?.per_view_phone ) ? settings.per_view_phone : $blogs_per_view_ipad;

        $blogs_space_between        = ( settings?.space_between_slides ) ? settings.space_between_slides : '20px';
        $blogs_space_between_ipad   = ( settings?.space_between_slides_tablet ) ? settings.space_between_slides_tablet : $blogs_space_between;
        $blogs_space_between_mobile = ( settings?.space_between_slides_phone ) ? settings.space_between_slides_phone : $blogs_space_between_ipad;

        $slidesPerGroup             = ( settings?.per_group ) ? settings.per_group : '1';
        $slidesPerGroupIpad         = ( settings?.per_group_tablet ) ? settings.per_group_tablet : $slidesPerGroup;
        $slidesPerGroupMobile       = ( settings?.per_group_phone ) ? settings.per_group_phone : $slidesPerGroupIpad;

        if ( $blogs_per_view > $slidesPerGroup && 1 !== $slidesPerGroup ) {
            $slidesPerGroupSkip = parseInt( $blogs_per_view ) - parseInt( $slidesPerGroup );
        }
        if ( $blogs_per_view_ipad > $slidesPerGroupIpad && 1 !== $slidesPerGroupIpad ) {
            $slidesPerGroupSkipIpad = parseInt( $blogs_per_view_ipad ) - parseInt( $slidesPerGroupIpad );
        }
        if ( $blogs_per_view_mobile > $slidesPerGroupMobile && 1 !== $slidesPerGroupMobile ) {
            $slidesPerGroupSkipMobile = parseInt( $blogs_per_view_mobile ) - parseInt( $slidesPerGroupMobile );
        }
    }

    let autoplay_speed      = ( settings?.autoplay_speed ) ?? 3000,
        pause_on_hover      = ( settings?.pause_on_hover ) ?? 'on',
        transition_duration = ( settings?.transition_duration ) ?? 1000,
        loop_param          = ( 'on' === settings?.loop ) ? true : false,
        dynamic_bullets     = ( 'on' === settings?.dynamic_bullets ) ? true : false;

    let $sliderArrows = false;
    if ( 'on' === settings?.show_arrow ) {
        $sliderArrows = {    
            nextEl: '.' + $orderClass + ' .swiper-button-next',
            prevEl: '.' + $orderClass + ' .swiper-button-prev',
        };
    }
    let $show_control = false;
    if ( 'on' === settings?.show_control ) {
        $show_control = {
            el: '.' + $orderClass + ' .swiper-pagination',
            dynamicBullets: dynamic_bullets,
            clickable: true,
        }
    }
    let $autoplay_param = 0;
    if ( 'on' === settings?.autoplay ) {
        $autoplay_param = {
            delay: parseInt( autoplay_speed ),
            disableOnInteraction: ( 'on' === pause_on_hover ) ? true : false,
        };
    }
    let $slide_setting_cube = false;
    if ( 'cube' === slideEffect ) {
        $slide_setting_cube = {
            shadow: false,
            slideShadows: false,
        };
    }
    let $slide_setting_coverflow = false;
    if ( 'coverflow' === slideEffect ) {
        $slide_setting_coverflow = {
            rotate: ( settings?.coverflow_rotate ) ?? 40,
            stretch: 0,
            depth: ( settings?.coverflow_depth ) ?? 100,
            modifier: 1,
            slideShadows : ( settings?.enable_coverflow_shadow ) ?? false,
        };
        loop_param = true;
    }
    let $fade = false;
    if ( 'fade' === slideEffect ) {
        $fade = { crossFade: true };
    }

    // Remove the pagination clases.
    if ( $wrapObj.find( '.swiper-pagination' ).hasClass( 'swiper-pagination-bullets-dynamic' ) ) {
        $wrapObj.find( '.swiper-pagination' ).removeClass( 'swiper-pagination-bullets-dynamic' ).css( 'width', 'auto' );
    }

    var swipperSlider = new Swiper( '.' + $orderClass + ' .swiper-container', {
        slidesPerView: parseInt( $blogs_per_view ),
        autoplay: $autoplay_param,
        spaceBetween: parseInt( $blogs_space_between ),
        slidesPerGroup: parseInt( $slidesPerGroup ),
        slidesPerGroupSkip: parseInt( $slidesPerGroupSkip ),
        effect: slideEffect,
        cubeEffect: $slide_setting_cube,
        coverflowEffect: $slide_setting_coverflow,
        fadeEffect: $fade,
        speed: parseInt( transition_duration ),
        loop: loop_param,
        pagination: $show_control,
        navigation: $sliderArrows,
        grabCursor: true,
        breakpoints: {
            1080: {
                slidesPerView: parseInt( $blogs_per_view ),
                spaceBetween: parseInt( $blogs_space_between ),
                slidesPerGroup: parseInt( $slidesPerGroup ),
                slidesPerGroupSkip: parseInt( $slidesPerGroupSkip ),
            },
            767: {
                slidesPerView: parseInt( $blogs_per_view_ipad ),
                spaceBetween: parseInt( $blogs_space_between_ipad ),
                slidesPerGroup: parseInt( $slidesPerGroupIpad ),
                slidesPerGroupSkip: parseInt( $slidesPerGroupSkipIpad ),
            },
            0: {
                slidesPerView: parseInt( $blogs_per_view_mobile ),
                spaceBetween: parseInt( $blogs_space_between_mobile ),
                slidesPerGroup: parseInt( $slidesPerGroupMobile ),
                slidesPerGroupSkip: parseInt( $slidesPerGroupSkipMobile ),
            }
        }
    } );

    //$wrapObj.addClass( 'dipl-slider-initialized' );
    if ( 'on' === pause_on_hover && 'on' === settings?.autoplay ) {
        jQuery( '.' + $orderClass + ' .swiper-container' ).on( 'mouseleave', function(e) {
            if ( typeof swipperSlider.autoplay.start === "function" ) {
                swipperSlider.autoplay.start();
            }
        } );
        jQuery( '.' + $orderClass + ' .swiper-container' ).on( 'mouseenter', function(e) {
            if ( typeof swipperSlider.autoplay.stop === "function" ) {
                swipperSlider.autoplay.stop();
            }
        } );
    }
    if ( 'on' !== settings?.loop ) {
        swipperSlider.on( 'reachEnd', function() {
            swipperSlider.autoplay = false;
        } );
    }
}

function el_get_animation_classes() {
    return [
        'et_animated', 'infinite', 'et-waypoint',
        'fade', 'fadeTop', 'fadeRight', 'fadeBottom', 'fadeLeft',
        'slide', 'slideTop', 'slideRight', 'slideBottom', 'slideLeft',
        'bounce', 'bounceTop', 'bounceRight', 'bounceBottom', 'bounceLeft',
        'zoom', 'zoomTop', 'zoomRight', 'zoomBottom', 'zoomLeft',
        'flip', 'flipTop', 'flipRight', 'flipBottom', 'flipLeft',
        'fold', 'foldTop', 'foldRight', 'foldBottom', 'foldLeft',
        'roll', 'rollTop', 'rollRight', 'rollBottom', 'rollLeft', 'transformAnim',
    ];
}

function el_remove_animation( $element ) {
    var animation_classes = el_get_animation_classes();

    $element.removeClass( animation_classes.join(' ') );
    $element.css({
        'animation-delay'           : '',
        'animation-duration'        : '',
        'animation-timing-function' : '',
        'opacity'                   : '',
        'transform'                 : '',
    });

    // Prevent animation module with no explicit position property to be incorrectly positioned
    // after animation is clomplete and animation classname is removed because animation classname has
    // animation-name property which gives pseudo correct z-index. This class also works as a marker to prevent animating already animated objects.
    $element.addClass('et_had_animation');

    $element.find('.et_pb_post_extra').each(function(){
        jQuery(this).removeClass( animation_classes.join(' ') );
        jQuery(this).css({
            'animation-delay'           : '',
            'animation-duration'        : '',
            'animation-timing-function' : '',
            'opacity'                   : '',
            'transform'                 : '',
        });
        // Prevent animation module with no explicit position property to be incorrectly positioned
        // after animation is clomplete and animation classname is removed because animation classname has
        // animation-name property which gives pseudo correct z-index. This class also works as a marker to prevent animating already animated objects.
        jQuery(this).addClass('et_had_animation');
    });
}

function el_paginationListener(href) {
    let reg = new RegExp( '[?&]paged=([^&#]*)', 'i' );
    let queryString = reg.exec(href);
    return queryString ? queryString[1] : 1;
}