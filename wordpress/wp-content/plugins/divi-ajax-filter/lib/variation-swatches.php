<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$mydata = get_option( 'divi-bodyshop-woo_options' );
$mydata = maybe_unserialize($mydata);

add_action( 'admin_enqueue_scripts', function( $hook ) {
	$screen = function_exists('get_current_screen') ? get_current_screen() : null;
	if ( ! $screen ) return;

	// Products → Attributes list
	$is_attributes_table =
		$screen->id === 'product_page_product_attributes'
		|| $screen->base === 'product_page_product_attributes'
		|| ( isset($_GET['page'], $_GET['post_type']) // phpcs:ignore WordPress.Security.NonceVerification
		     && $_GET['page'] === 'product_attributes' // phpcs:ignore WordPress.Security.NonceVerification
		     && $_GET['post_type'] === 'product' ); // phpcs:ignore WordPress.Security.NonceVerification

	// Configure terms for specific attribute (e.g. pa_color)
	$is_attribute_terms =
		in_array( $screen->base, array( 'edit-tags', 'term' ), true )
		&& ! empty( $screen->taxonomy )
		&& strpos( $screen->taxonomy, 'pa_' ) === 0;

	if ( ! ( $is_attributes_table || $is_attribute_terms ) ) return;

	// Assets
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_media();
	wp_enqueue_script( 'wp-color-picker' );

	wp_register_script( 'divi-ajax-filter-term-meta-ui', false, array( 'jquery', 'wp-color-picker' ), null, true );
	wp_enqueue_script( 'divi-ajax-filter-term-meta-ui' );

	wp_localize_script( 'divi-ajax-filter-term-meta-ui', 'DiviAjaxFilterPickerI18n', array(
		'media_title'  => esc_html__( 'Select Image', 'divi-ajax-filter' ),
		'button_title' => esc_html__( 'Use Image', 'divi-ajax-filter' ),
	) );

	$inline_js = "jQuery(function($){

  // Match both \"term_meta[...]\" and plain names on both add/edit forms
  var COLOR_SEL = 'input[name*=\"product_attribute_color\"]';
  var IMAGE_SEL = 'input[name*=\"product_attribute_image\"]';

  function initColorPickers(ctx){
    if (!$.fn.wpColorPicker) return;
    $(ctx).find(COLOR_SEL).each(function(){
      var \$i=$(this);
      if (\$i.hasClass('wp-color-picker') || \$i.data('daf-color-initialized')) return;
      \$i.wpColorPicker();
      \$i.data('daf-color-initialized', true);
    });
  }

  function addImageButtons(ctx){
    $(ctx).find(IMAGE_SEL).each(function(){
      var \$i=$(this);
      if (\$i.next('.daf-upload-wrap').length) return;
      var \$wrap=$('<span class=\"daf-upload-wrap\" style=\"margin-left:8px;\"></span>');
      var \$u=$('<button type=\"button\" class=\"button daf-upload\">Upload</button>');
      var \$c=$('<button type=\"button\" class=\"button daf-remove\" style=\"margin-left:4px;\">Clear</button>');
      \$wrap.append(\$u).append(\$c);
      \$i.after(\$wrap);
    });
  }

  var frame;
  $(document).on('click','.daf-upload',function(e){
    e.preventDefault();
    var \$input=$(this).closest('.daf-upload-wrap').prev(IMAGE_SEL);
    if (frame) frame.off('select');
    frame=wp.media({
      title:(window.DiviAjaxFilterPickerI18n&&DiviAjaxFilterPickerI18n.media_title)||'Select Image',
      button:{text:(window.DiviAjaxFilterPickerI18n&&DiviAjaxFilterPickerI18n.button_title)||'Use Image'},
      multiple:false
    });
    frame.on('select',function(){
      var a=frame.state().get('selection').first().toJSON();
      \$input.val(a.url).trigger('change');
    });
    frame.open();
  });

  $(document).on('click','.daf-remove',function(e){
    e.preventDefault();
    $(this).closest('.daf-upload-wrap').prev(IMAGE_SEL).val('').trigger('change');
  });

  // Lazy init on focus (covers the \"Add new\" form reliably)
  $(document).on('focus', COLOR_SEL, function(){
    var \$i=$(this);
    if (! \$i.hasClass('wp-color-picker')) {
      try { \$i.wpColorPicker(); } catch(e){}
    }
  });

  // Initial pass + slight delay for slow renders
  initColorPickers(document);
  addImageButtons(document);
  setTimeout(function(){ initColorPickers(document); addImageButtons(document); }, 100);

  // Guarded observer for UI injected later (modals, ajax, etc.)
  var target = document.body || document.documentElement;
  if (target && 'MutationObserver' in window){
    new MutationObserver(function(ms){
      ms.forEach(function(m){
        if(!m.addedNodes) return;
        m.addedNodes.forEach(function(n){
          if(n && n.nodeType===1){
            initColorPickers(n);
            addImageButtons(n);
          }
        });
      });
    }).observe(target,{childList:true,subtree:true});
  }
});";
	
	wp_add_inline_script( 'divi-ajax-filter-term-meta-ui', $inline_js );
});


if ( ! function_exists( 'divi_ajax_filter_get_all_image_sizes' ) ):
  function divi_ajax_filter_get_all_image_sizes() {
    return apply_filters( 'divi_ajax_filter_get_all_image_sizes', array_reduce( get_intermediate_image_sizes(), function ( $carry, $item ) {
      $carry[ $item ] = ucwords( str_ireplace( array( '-', '_' ), ' ', $item ) );

      return $carry;
    }, array() ) );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_available_attributes_types' ) ):
    function divi_ajax_filter_available_attributes_types( $type = false ) {
        $types = array();

        $types[ 'color' ] = array(
            'title'   => esc_html__( 'Color', 'divi-ajax-filter' ),
            'output'  => 'divi_ajax_filter_color_variation_attribute_options',
            'preview' => 'divi_ajax_filter_color_variation_attribute_preview'
        );

        $types[ 'image' ] = array(
            'title'   => esc_html__( 'Image', 'divi-ajax-filter' ),
            'output'  => 'divi_ajax_filter_image_variation_attribute_options',
            'preview' => 'divi_ajax_filter_image_variation_attribute_preview'
        );

        $types[ 'button' ] = array(
            'title'   => esc_html__( 'Label', 'divi-ajax-filter' ),
            'output'  => 'divi_ajax_filter_button_variation_attribute_options',
            'preview' => 'divi_ajax_filter_button_variation_attribute_preview'
        );

        if ( $type ) {
          return isset( $types[ $type ] ) ? $types[ $type ] : array();
        }

        return $types;
    }
endif;

if ( ! function_exists( 'divi_ajax_filter_color_variation_attribute_preview' ) ):
  function divi_ajax_filter_color_variation_attribute_preview( $term_id, $attribute, $fields ) {

    $key   = $fields[ 0 ][ 'id' ];
    $value = sanitize_hex_color( get_term_meta( $term_id, $key, TRUE ) );
    $color = get_term_meta( $term_id, 'product_attribute_color', TRUE );

    printf( '<div class="divi-ajax-filter-preview divi-ajax-filter-color-preview" style="width: 40px;height: 40px;background-color:%s;"></div>', esc_attr( $color ) );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_image_variation_attribute_preview' ) ):
  function divi_ajax_filter_image_variation_attribute_preview( $term_id, $attribute, $fields ) {

    $key           = $fields[ 0 ][ 'id' ];
    $attachment_id = absint( get_term_meta( $term_id, $key, TRUE ) );
    $image         = wp_get_attachment_image_url( $attachment_id );
    $image_url     = get_term_meta( $term_id, 'product_attribute_image', TRUE );

    printf( '<img src="%s" class="divi-ajax-filter-preview divi-ajax-filter-image-preview" style="width: 40px;"/>', esc_attr( $image_url ) );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_product_attributes_types' ) ):
  function divi_ajax_filter_product_attributes_types( $selector ) {
    if ( ! is_array( $selector ) ) {
      $selector = array();
    }

    foreach ( divi_ajax_filter_available_attributes_types() as $key => $options ) {
      $selector[ $key ] = $options[ 'title' ];
    }

    return $selector;
  }
endif;

if ( !function_exists( 'divi_ajax_filter_get_available_product_variations' ) ) :
function divi_ajax_filter_get_available_product_variations() {
		if ( is_ajax() && isset( $_GET[ 'product_id' ] ) ) {  // phpcs:ignore WordPress.Security.NonceVerification
			$product_id           = absint( sanitize_text_field( $_GET[ 'product_id' ] ) );  // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
			$product              = wc_get_product( $product_id );
			$available_variations = array_values( $product->get_available_variations() );

			wp_send_json_success( wp_json_encode( $available_variations ) );
		} else {
			wp_send_json_error();
		}
}
endif;

if ( ! function_exists( 'divi_ajax_filter_taxonomy_meta_fields' ) ):
  function divi_ajax_filter_taxonomy_meta_fields( $field_id = false ) {

    $fields = array();

    $fields[ 'color' ] = array(
      array(
        'label' => esc_html__( 'Color', 'divi-ajax-filter' ),
        'desc'  => esc_html__( 'Enter in the color code', 'divi-ajax-filter' ),
        'id'    => 'product_attribute_color',
        'type'  => 'color'
      )
    );

    $fields[ 'image' ] = array(
      array(
        'label' => esc_html__( 'Image', 'divi-ajax-filter' ),
        'desc'  => esc_html__( 'Enter Image URL Here', 'divi-ajax-filter' ),
        'id'    => 'product_attribute_image',
        'type'  => 'image'
      )
    );

    $fields = apply_filters( 'divi_ajax_filter_product_taxonomy_meta_fields', $fields );

    if ( $field_id ) {
      return isset( $fields[ $field_id ] ) ? $fields[ $field_id ] : array();
    }

    return $fields;

  }
endif;

if ( ! function_exists( 'divi_ajax_filter_is_color_attribute' ) ):
  function divi_ajax_filter_is_color_attribute( $attribute ) {
    if ( ! is_object( $attribute ) ) {
      return false;
    }

    return $attribute->attribute_type == 'color';
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_is_image_attribute' ) ):
  function divi_ajax_filter_is_image_attribute( $attribute ) {
    if ( ! is_object( $attribute ) ) {
      return false;
    }

    return $attribute->attribute_type == 'image';
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_is_button_attribute' ) ):
  function divi_ajax_filter_is_button_attribute( $attribute ) {
    if ( ! is_object( $attribute ) ) {
      return false;
    }

    return $attribute->attribute_type == 'button';
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_is_radio_attribute' ) ):
  function divi_ajax_filter_is_radio_attribute( $attribute ) {
    if ( ! is_object( $attribute ) ) {
      return false;
    }

    return $attribute->attribute_type == 'radio';
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_is_select_attribute' ) ):
  function divi_ajax_filter_is_select_attribute( $attribute ) {
    if ( ! is_object( $attribute ) ) {
      return false;
    }

    return $attribute->attribute_type == 'select';
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_get_product_attribute_color' ) ):
  function divi_ajax_filter_get_product_attribute_color( $term ) {
    if ( ! is_object( $term ) ) {
      return false;
    }

    return get_term_meta( $term->term_id, 'product_attribute_color', TRUE );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_get_product_attribute_image' ) ):
  function divi_ajax_filter_get_product_attribute_image( $term ) {
    if ( ! is_object( $term ) ) {
      return false;
    }

    return get_term_meta( $term->term_id, 'product_attribute_image', TRUE );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_add_product_taxonomy_meta' ) ) {
  function divi_ajax_filter_add_product_taxonomy_meta() {

    $fields         = divi_ajax_filter_taxonomy_meta_fields();
    $meta_added_for = apply_filters( 'divi_ajax_filter_product_taxonomy_meta_for', array_keys( $fields ) );

    if ( function_exists( 'wc_get_attribute_taxonomies' ) ):

      $attribute_taxonomies = wc_get_attribute_taxonomies();
      if ( $attribute_taxonomies ) :
        foreach ( $attribute_taxonomies as $tax ) :
          $product_attr      = wc_attribute_taxonomy_name( $tax->attribute_name );
          $product_attr_type = $tax->attribute_type;
          if ( in_array( $product_attr_type, $meta_added_for ) ) :
            divi_ajax_filter_add_term_meta( $product_attr, 'product', $fields[ $product_attr_type ] );

            do_action( 'divi_ajax_filter_wc_attribute_taxonomy_meta_added', $product_attr, $product_attr_type );
          endif;
        endforeach;
      endif;
    endif;
  }
}

if ( ! function_exists( 'divi_ajax_filter_product_option_terms' ) ) :
  function divi_ajax_filter_product_option_terms( $attribute_taxonomy, $i ) {

			global $post, $thepostid, $product_object;
			if ( in_array( $attribute_taxonomy->attribute_type, array_keys( divi_ajax_filter_available_attributes_types() ) ) ) {

				$taxonomy = wc_attribute_taxonomy_name( $attribute_taxonomy->attribute_name );

				$product_id = $thepostid;

				if ( is_null( $thepostid ) && isset( $_POST[ 'post_id' ] ) ) {  // phpcs:ignore WordPress.Security.NonceVerification
					$product_id = absint( sanitize_text_field( $_POST[ 'post_id' ] ) );  // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				}

				$args = array(
					'orderby'    => 'name',
					'hide_empty' => 0,
				);

				?>
        <select multiple="multiple"
                data-placeholder="<?php esc_attr_e( 'Select terms', 'divi-ajax-filter' ); ?>"
                class="multiselect attribute_values wc-enhanced-select"
                name="attribute_values[<?php echo esc_attr( $i ); ?>][]">
          <?php
            // Make sure args are filtered as WooCommerce expects.
            $args = apply_filters( 'woocommerce_product_attribute_terms', $args );

            // New-style get_terms(): taxonomy goes inside the args array.
            $args['taxonomy'] = $taxonomy;

            $all_terms = get_terms( $args );

            if ( $all_terms && ! is_wp_error( $all_terms ) ) :
              foreach ( $all_terms as $term ) :
                ?>
                <option value="<?php echo esc_attr( $term->term_id ); ?>"
                  <?php selected( has_term( absint( $term->term_id ), $taxonomy, $product_id ), true ); ?>>
                  <?php echo esc_html( apply_filters( 'woocommerce_product_attribute_term_name', $term->name, $term ) ); ?>
                </option>
                <?php
              endforeach;
            endif;
          ?>
        </select>
				<?php do_action( 'before_divi_ajax_filter_product_option_terms_button', $attribute_taxonomy, $taxonomy ); ?>
                <button class="button plus select_all_attributes"><?php esc_html_e( 'Select all', 'divi-ajax-filter' ); ?></button>
                <button class="button minus select_no_attributes"><?php esc_html_e( 'Select none', 'divi-ajax-filter' ); ?></button>

				<?php
				$fields = divi_ajax_filter_taxonomy_meta_fields( $attribute_taxonomy->attribute_type );

				  if ( ! empty( $fields ) ): ?>
            <button
                class="button fr plus divi-ajax-filter_add_new_attribute"
                data-dialog_title="<?php
                    printf(
                        /* translators: %s: Attribute label */
                        esc_html__( 'Add new %s', 'divi-ajax-filter' ),
                        esc_attr( $attribute_taxonomy->attribute_label )
                    );
                ?>"
            >
                <?php esc_html_e( 'Add new', 'divi-ajax-filter' ); ?>
            </button>
          <?php else: ?>
            <button class="button fr plus add_new_attribute">
                <?php esc_html_e( 'Add new', 'divi-ajax-filter' ); ?>
            </button>
          <?php endif; ?>
				<?php
				do_action( 'after_divi_ajax_filter_product_option_terms_button', $attribute_taxonomy, $taxonomy, $product_id );
			}
		}
endif;

if ( ! function_exists( 'divi_ajax_filter_get_wc_attribute_taxonomy' ) ):
  function divi_ajax_filter_get_wc_attribute_taxonomy( $attribute_name ) {

    $transient = sprintf( 'divi_ajax_filter_get_wc_attribute_taxonomy_%s', $attribute_name );

    if ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) || isset( $_GET[ 'divi_ajax_filter_clear_transient' ] ) ) {  // phpcs:ignore WordPress.Security.NonceVerification
      delete_transient( $transient );
    }

    if ( false === ( $attribute_taxonomy = get_transient( $transient ) ) ) {
      global $wpdb;

      $attribute_name     = str_replace( 'pa_', '', wc_sanitize_taxonomy_name( $attribute_name ) );
      $attribute_taxonomy = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . $wpdb->prefix . "woocommerce_attribute_taxonomies WHERE attribute_name=%s", $attribute_name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy query; TODO: review caching
      set_transient( $transient, $attribute_taxonomy );
    }

    return apply_filters( 'divi_ajax_filter_get_wc_attribute_taxonomy', $attribute_taxonomy, $attribute_name );
  }
endif;

add_action( 'woocommerce_attribute_updated', function ( $attribute_id, $attribute, $old_attribute_name ) {
  $transient     = sprintf( 'divi_ajax_filter_get_wc_attribute_taxonomy_%s', wc_attribute_taxonomy_name( $attribute[ 'attribute_name' ] ) );
  $old_transient = sprintf( 'divi_ajax_filter_get_wc_attribute_taxonomy_%s', wc_attribute_taxonomy_name( $old_attribute_name ) );
  delete_transient( $transient );
  delete_transient( $old_transient );
}, 20, 3 );

add_action( 'woocommerce_attribute_deleted', function ( $attribute_id, $attribute_name, $taxonomy ) {
  $transient = sprintf( 'divi_ajax_filter_get_wc_attribute_taxonomy_%s', $taxonomy );
  delete_transient( $transient );
}, 20, 3 );

if ( ! function_exists( 'divi_ajax_filter_wc_product_has_attribute_type' ) ):
  function divi_ajax_filter_wc_product_has_attribute_type( $type, $attribute_name ) {
    $attribute = divi_ajax_filter_get_wc_attribute_taxonomy( $attribute_name );

    return apply_filters( 'divi_ajax_filter_wc_product_has_attribute_type', ( isset( $attribute->attribute_type ) && ( $attribute->attribute_type == $type ) ), $type, $attribute_name, $attribute );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_variable_items_wrapper' ) ):
  function divi_ajax_filter_variable_items_wrapper( $contents, $type, $args, $saved_attribute = array() ) {

    $attribute = $args[ 'attribute' ];

    $css_classes = apply_filters( 'divi_ajax_filter_variable_items_wrapper_class', array( "{$type}-variable-wrapper" ), $type, $args, $saved_attribute );

    $data = sprintf(
      '<span class="active-option"></span><ul class="%s variable-items-wrapper %s" data-attribute_name="%s" data-attribute_name_title="%s">%s</ul>',
      esc_attr( wc_variation_attribute_name( $attribute ) ),
      implode( ' ', $css_classes ),
      esc_attr( wc_variation_attribute_name( $attribute ) ),
      esc_attr( wc_attribute_label( $attribute ) ),
      $contents
    );

    return apply_filters( 'divi_ajax_filter_variable_items_wrapper', $data, $contents, $type, $args, $saved_attribute );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_variable_item' ) ):
  function divi_ajax_filter_variable_item( $type, $options, $args, $saved_attribute = array() ) {

    $variation_label_width  = 32;
    $variation_label_height = 32;

    $variation_image_width  = 32;
    $variation_image_hieght = 32;

    $variation_color_width  = 32;
    $variation_color_height = 32;

    $product   = $args[ 'product' ];
    $attribute = $args[ 'attribute' ];
    $data      = '';

    if ( ! empty( $options ) ) {
      if ( $product && taxonomy_exists( $attribute ) ) {
        $terms = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );
        $name  = uniqid( wc_variation_attribute_name( $attribute ) );
        foreach ( $terms as $term ) {
          if ( in_array( $term->slug, $options ) ) {
            $selected_class = ( sanitize_title( $args[ 'selected' ] ) == $term->slug ) ? 'active-variation' : '';
            $tooltip        = trim( apply_filters( 'divi_ajax_filter_color_variable_item_tooltip', $term->name, $term, $args ) );

            $tooltip_html_attr = ! empty( $tooltip ) ? sprintf( 'data-bc-swatch-tooltip="%s"', esc_attr( $tooltip ) ) : '';

            if ( wp_is_mobile() ) {
              $tooltip_html_attr .= ! empty( $tooltip ) ? ' tabindex="2"' : '';
            }

            switch ( $type ):
              case 'color':
                $data .= sprintf( '<li %1$s class="variable-item %2$s-variable-item %2$s-variable-item-%3$s %4$s" title="%5$s" data-value="%3$s" style="width:%6$spx;height:%7$spx;">', $tooltip_html_attr, esc_attr( $type ), esc_attr( $term->slug ), esc_attr( $selected_class ), esc_html( $term->name ), $variation_color_width, $variation_color_height );

                $color = get_term_meta( $term->term_id, 'product_attribute_color', TRUE );
                $data .= sprintf( '<span class="variable-item-span variable-item-span-%s" style="background-color:%s;"></span>', esc_attr( $type ), esc_attr( $color ) );
                break;

              case 'image':
                $data .= sprintf( '<li %1$s class="variable-item image-variation %2$s-variable-item %2$s-variable-item-%3$s %4$s" title="%5$s" data-value="%3$s" style="width:%6$spx;height:%7$spx;">', $tooltip_html_attr, esc_attr( $type ), esc_attr( $term->slug ), esc_attr( $selected_class ), esc_html( $term->name ), $variation_image_width, $variation_image_hieght );

                $image_url = get_term_meta( $term->term_id, 'product_attribute_image', TRUE );
                $data     .= sprintf( '<span></span><img class="bc-variation-image" alt="%s" src="%s" width="%s" height="%s" style="width:%spx;height:%spx;"/>', esc_attr( $term->name ), esc_attr( $image_url ), $variation_image_width, $variation_image_hieght, $variation_image_width, $variation_image_hieght );
                break;

              case 'button':
                $data .= sprintf( '<li %1$s class="variable-item label-variation %2$s-variable-item %2$s-variable-item-%3$s %4$s" title="%5$s" data-value="%3$s" style="width:%6$spx;height:%7$spx;line-height:%7$spx;">', $tooltip_html_attr, esc_attr( $type ), esc_attr( $term->slug ), esc_attr( $selected_class ), esc_html( $term->name ), $variation_label_width, $variation_label_height );

                $data .= sprintf( '<span class="variable-item-span variable-item-span-%s">%s</span>', esc_attr( $type ), esc_html( $term->name ) );
                break;

              case 'radio':
                $data .= sprintf( '<li %1$s class="variable-item %2$s-variable-item %2$s-variable-item-%3$s %4$s" title="%5$s" data-value="%3$s">', $tooltip_html_attr, esc_attr( $type ), esc_attr( $term->slug ), esc_attr( $selected_class ), esc_html( $term->name ) );

                $id   = uniqid( $term->slug );
                $data .= sprintf( '<input name="%1$s" id="%2$s" class="divi-ajax-filter-radio-variable-item" %3$s  type="radio" value="%4$s" data-value="%4$s" /><label for="%2$s">%5$s</label>', $name, $id, checked( sanitize_title( $args[ 'selected' ] ), $term->slug, false ), esc_attr( $term->slug ), esc_html( $term->name ) );
                break;

              default:
                $data .= apply_filters( 'divi_ajax_filter_variable_default_item_content', '', $term, $args, $saved_attribute );
                break;
            endswitch;
            $data .= '</li>';
          }
        }
      }
    }

    return apply_filters( 'divi_ajax_filter_variable_item', $data, $type, $options, $args, $saved_attribute );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_color_variation_attribute_options' ) ) :
  function divi_ajax_filter_color_variation_attribute_options( $args = array() ) {

    $args = wp_parse_args( $args, array(
      'options'          => false,
      'attribute'        => false,
      'product'          => false,
      'selected'         => false,
      'name'             => '',
      'id'               => '',
      'class'            => '',
      'type'             => '',
      'show_option_none' => esc_html__( 'Choose an option', 'divi-ajax-filter' )
    ) );

    $type                  = $args[ 'type' ];
    $options               = $args[ 'options' ];
    $product               = $args[ 'product' ];
    $attribute             = $args[ 'attribute' ];
    $name                  = $args[ 'name' ] ? $args[ 'name' ] : wc_variation_attribute_name( $attribute );
    $id                    = $args[ 'id' ] ? $args[ 'id' ] : sanitize_title( $attribute );
    $class                 = $args[ 'class' ];
    $show_option_none      = $args[ 'show_option_none' ] ? TRUE : false;
    $show_option_none_text = $args[ 'show_option_none' ] ? $args[ 'show_option_none' ] : esc_html__( 'Choose an option', 'divi-ajax-filter' );

    if ( empty( $options ) && ! empty( $product ) && ! empty( $attribute ) ) {
      $attributes = $product->get_variation_attributes();
      $options    = $attributes[ $attribute ];
    }

    if ( $product && taxonomy_exists( $attribute ) ) {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . ' hide divi-ajax-filter-variation-raw-select divi-ajax-filter-variation-raw-type-' . esc_attr( $type ) . '" style="display:none" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    } else {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    }

    if ( $args[ 'show_option_none' ] ) {
      echo '<option value="">' . esc_html( $show_option_none_text ) . '</option>';
    }

    if ( ! empty( $options ) ) {
      if ( $product && taxonomy_exists( $attribute ) ) {
        $terms = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );

        foreach ( $terms as $term ) {
          if ( in_array( $term->slug, $options ) ) {
            echo '<option value="' . esc_attr( $term->slug ) . '" ' . selected( sanitize_title( $args[ 'selected' ] ), $term->slug, false ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $term->name ) ) . '</option>';
          }
        }
      } else {
        foreach ( $options as $option ) {
          $selected = sanitize_title( $args[ 'selected' ] ) === $args[ 'selected' ] ? selected( $args[ 'selected' ], sanitize_title( $option ), false ) : selected( $args[ 'selected' ], $option, false );
          echo '<option value="' . esc_attr( $option ) . '" ' . esc_attr( $selected ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $option ) ) . '</option>';
        }
      }
    }

    echo '</select>';

    $content = divi_ajax_filter_variable_item( $type, $options, $args );

    echo wp_kses_post(divi_ajax_filter_variable_items_wrapper( $content, $type, $args ));

  }
endif;

if ( ! function_exists( 'divi_ajax_filter_image_variation_attribute_options' ) ) :
  function divi_ajax_filter_image_variation_attribute_options( $args = array() ) {

    $args = wp_parse_args( $args, array(
      'options'          => false,
      'attribute'        => false,
      'product'          => false,
      'selected'         => false,
      'name'             => '',
      'id'               => '',
      'class'            => '',
      'type'             => '',
      'show_option_none' => esc_html__( 'Choose an option', 'divi-ajax-filter' )
    ) );

    $type                  = $args[ 'type' ];
    $options               = $args[ 'options' ];
    $product               = $args[ 'product' ];
    $attribute             = $args[ 'attribute' ];
    $name                  = $args[ 'name' ] ? $args[ 'name' ] : wc_variation_attribute_name( $attribute );
    $id                    = $args[ 'id' ] ? $args[ 'id' ] : sanitize_title( $attribute );
    $class                 = $args[ 'class' ];
    $show_option_none      = $args[ 'show_option_none' ] ? TRUE : false;
    $show_option_none_text = $args[ 'show_option_none' ] ? $args[ 'show_option_none' ] : esc_html__( 'Choose an option', 'divi-ajax-filter' );

    if ( empty( $options ) && ! empty( $product ) && ! empty( $attribute ) ) {
      $attributes = $product->get_variation_attributes();
      $options    = $attributes[ $attribute ];
    }

    if ( $product && taxonomy_exists( $attribute ) ) {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . ' hide divi-ajax-filter-variation-raw-select divi-ajax-filter-variation-raw-type-' . esc_attr( $type ) . '" style="display:none" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    } else {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    }

    if ( $args[ 'show_option_none' ] ) {
      echo '<option value="">' . esc_html( $show_option_none_text ) . '</option>';
    }

    if ( ! empty( $options ) ) {
      if ( $product && taxonomy_exists( $attribute ) ) {
        $terms = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );

        foreach ( $terms as $term ) {
          if ( in_array( $term->slug, $options ) ) {
            echo '<option value="' . esc_attr( $term->slug ) . '" ' . selected( sanitize_title( $args[ 'selected' ] ), $term->slug, false ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $term->name ) ) . '</option>';
          }
        }
      } else {
        foreach ( $options as $option ) {
          $selected = sanitize_title( $args[ 'selected' ] ) === $args[ 'selected' ] ? selected( $args[ 'selected' ], sanitize_title( $option ), false ) : selected( $args[ 'selected' ], $option, false );
          echo '<option value="' . esc_attr( $option ) . '" ' . esc_attr( $selected ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $option ) ) . '</option>';
        }
      }
    }

    echo '</select>';

    $content = divi_ajax_filter_variable_item( $type, $options, $args );

    echo wp_kses_post( divi_ajax_filter_variable_items_wrapper( $content, $type, $args ) );
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_button_variation_attribute_options' ) ) :
  function divi_ajax_filter_button_variation_attribute_options( $args = array() ) {

    $args = wp_parse_args( $args, array(
      'options'          => false,
      'attribute'        => false,
      'product'          => false,
      'selected'         => false,
      'name'             => '',
      'id'               => '',
      'class'            => '',
      'type'             => '',
      'show_option_none' => esc_html__( 'Choose an option', 'divi-ajax-filter' )
    ) );

    $type                  = $args[ 'type' ];
    $options               = $args[ 'options' ];
    $product               = $args[ 'product' ];
    $attribute             = $args[ 'attribute' ];
    $name                  = $args[ 'name' ] ? $args[ 'name' ] : wc_variation_attribute_name( $attribute );
    $id                    = $args[ 'id' ] ? $args[ 'id' ] : sanitize_title( $attribute );
    $class                 = $args[ 'class' ];
    $show_option_none      = $args[ 'show_option_none' ] ? TRUE : false;
    $show_option_none_text = $args[ 'show_option_none' ] ? $args[ 'show_option_none' ] : esc_html__( 'Choose an option', 'divi-ajax-filter' );

    if ( empty( $options ) && ! empty( $product ) && ! empty( $attribute ) ) {
      $attributes = $product->get_variation_attributes();
      $options    = $attributes[ $attribute ];
    }

    if ( $product && taxonomy_exists( $attribute ) ) {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . ' hide divi-ajax-filter-variation-raw-select divi-ajax-filter-variation-raw-type-' . esc_attr( $type ) . '" style="display:none" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    } else {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    }

    if ( $args[ 'show_option_none' ] ) {
      echo '<option value="">' . esc_html( $show_option_none_text ) . '</option>';
    }

    if ( ! empty( $options ) ) {
      if ( $product && taxonomy_exists( $attribute ) ) {
        $terms = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );

        foreach ( $terms as $term ) {
          if ( in_array( $term->slug, $options ) ) {
            echo '<option value="' . esc_attr( $term->slug ) . '" ' . selected( sanitize_title( $args[ 'selected' ] ), $term->slug, false ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $term->name ) ) . '</option>';
          }
        }
      } else {
        foreach ( $options as $option ) {
          $selected = sanitize_title( $args[ 'selected' ] ) === $args[ 'selected' ] ? selected( $args[ 'selected' ], sanitize_title( $option ), false ) : selected( $args[ 'selected' ], $option, false );
          echo '<option value="' . esc_attr( $option ) . '" ' . esc_attr( $selected ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $option ) ) . '</option>';
        }
      }
    }

    echo '</select>';

    $content = divi_ajax_filter_variable_item( $type, $options, $args );

    echo wp_kses_post(divi_ajax_filter_variable_items_wrapper( $content, $type, $args ));
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_radio_variation_attribute_options' ) ) :
  function divi_ajax_filter_radio_variation_attribute_options( $args = array() ) {

    $args = wp_parse_args( $args, array(
      'options'          => false,
      'attribute'        => false,
      'product'          => false,
      'selected'         => false,
      'name'             => '',
      'id'               => '',
      'class'            => '',
      'type'             => '',
      'show_option_none' => esc_html__( 'Choose an option', 'divi-ajax-filter' )
    ) );

    $type                  = $args[ 'type' ];
    $options               = $args[ 'options' ];
    $product               = $args[ 'product' ];
    $attribute             = $args[ 'attribute' ];
    $name                  = $args[ 'name' ] ? $args[ 'name' ] : wc_variation_attribute_name( $attribute );
    $id                    = $args[ 'id' ] ? $args[ 'id' ] : sanitize_title( $attribute );
    $class                 = $args[ 'class' ];
    $show_option_none      = $args[ 'show_option_none' ] ? TRUE : false;
    $show_option_none_text = $args[ 'show_option_none' ] ? $args[ 'show_option_none' ] : esc_html__( 'Choose an option', 'divi-ajax-filter' );

    if ( empty( $options ) && ! empty( $product ) && ! empty( $attribute ) ) {
      $attributes = $product->get_variation_attributes();
      $options    = $attributes[ $attribute ];
    }

    if ( $product && taxonomy_exists( $attribute ) ) {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . ' hide divi-ajax-filter-variation-raw-select divi-ajax-filter-variation-raw-type-' . esc_attr( $type ) . '" style="display:none" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    } else {
      echo '<select id="' . esc_attr( $id ) . '" class="' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" data-attribute_name="' . esc_attr( wc_variation_attribute_name( $attribute ) ) . '" data-show_option_none="' . ( $show_option_none ? 'yes' : 'no' ) . '">';
    }

    if ( $args[ 'show_option_none' ] ) {
      echo '<option value="">' . esc_html( $show_option_none_text ) . '</option>';
    }

    if ( ! empty( $options ) ) {
      if ( $product && taxonomy_exists( $attribute ) ) {
        $terms = wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) );

        foreach ( $terms as $term ) {
          if ( in_array( $term->slug, $options ) ) {
            echo '<option value="' . esc_attr( $term->slug ) . '" ' . selected( sanitize_title( $args[ 'selected' ] ), $term->slug, false ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $term->name ) ) . '</option>';
          }
        }
      } else {
        foreach ( $options as $option ) {
          $selected = sanitize_title( $args[ 'selected' ] ) === $args[ 'selected' ] ? selected( $args[ 'selected' ], sanitize_title( $option ), false ) : selected( $args[ 'selected' ], $option, false );
          echo '<option value="' . esc_attr( $option ) . '" ' . esc_attr( $selected ) . '>' . esc_html( apply_filters( 'woocommerce_variation_option_name', $option ) ) . '</option>';
        }
      }
    }

    echo '</select>';

    $content = divi_ajax_filter_variable_item( $type, $options, $args );

    echo wp_kses_post(divi_ajax_filter_variable_items_wrapper( $content, $type, $args ));
  }
endif;

if ( ! function_exists( 'divi_ajax_filter_variation_attribute_options_html' ) ):
  function divi_ajax_filter_variation_attribute_options_html( $html, $args ) {

    ob_start();

    $available_type_keys = array_keys( divi_ajax_filter_available_attributes_types() );
    $available_types     = divi_ajax_filter_available_attributes_types();
    $default             = TRUE;

    foreach ( $available_type_keys as $type ) {
      if ( divi_ajax_filter_wc_product_has_attribute_type( $type, $args[ 'attribute' ] ) ) {
        $output_callback = apply_filters( 'divi_ajax_filter_variation_attribute_options_callback', $available_types[ $type ][ 'output' ], $available_types, $type, $args, $html );
        $output_callback( apply_filters( 'divi_ajax_filter_variation_attribute_options_args', array(
          'options'    => $args[ 'options' ],
          'attribute'  => $args[ 'attribute' ],
          'product'    => $args[ 'product' ],
          'selected'   => $args[ 'selected' ],
          'type'       => $type,
          'is_archive' => ( isset( $args[ 'is_archive' ] ) && $args[ 'is_archive' ] )
        ) ) );
        $default = false;
      }
    }

    if ( $default ) {
      echo wp_kses_post( et_core_esc_previously( $html ) );
    }

    $data = ob_get_clean();

    return apply_filters( 'divi_ajax_filter_variation_attribute_options_html', $data, $args );
  }
endif;

if ( !function_exists( 'add_divi_ajax_filter_pro_preview_tab' ) ):
function add_divi_ajax_filter_pro_preview_tab( $tabs ) {
  $tabs[ 'divi-ajax-filter-variation-swatches-pro' ] = array(
    'label'    => esc_html__( 'Swatches Settings', 'divi-ajax-filter' ),
    'target'   => 'divi-ajax-filter-pro-product-variable-swatches-options',
    'class'    => array( 'show_if_variable', 'variations_tab' ),
    'priority' => 65,
  );

  return $tabs;
}
endif;

if ( !function_exists( 'variant_swatches_footer' ) && class_exists( 'DEBC_INIT' ) ):
add_action('wp_footer', 'variant_swatches_footer');
function variant_swatches_footer(){

    $variation_swatch_active_colour = "fade";
  
    $variant_options = get_option( '_transient_wc_attribute_taxonomies' );

   ?>

<script>
jQuery(document).ready(function( $ ) {

  <?php if ($variation_swatch_active_colour == "fade") { ?>
    $(document).on('touchstart click', ".reset_variations", function (event) {
      $('.variable-items-wrapper').each(function (i, obj) {
        $(this).find("li.variable-item").css("opacity","0.3");
    });
  });
  <?php } ?>

    $(".variations select.divi-ajax-filter-variation-raw-select").each(function(){
        var select_name = $(this).attr("data-attribute_name");
        var value = $(this).val();
<?php 
        if ($variation_swatch_active_colour == "fade") { 
?>
            $("."+select_name+" .variable-item").css("opacity","0.3");
            $(this).closest(".value").find(".variable-item[data-value='"+value+"']").addClass("active");
<?php 
        }
?>
    });
    $(".variable-item.outofstock").unbind("click");
        $(".reset_variations").click(function() {
            $(".variable-item").css("opacity","1");
        });
    });
</script>

<script>
jQuery(document).ready(function(a){
  a(document).on("click",".variable-item",function(){
    a(this).closest(".variations").find(".variable-item").addClass("outofstock"),
    a(this).closest(".variations_form").find(".variations select.divi-ajax-filter-variation-raw-select option").each(function(){
      var e=a(this).val();
      a(this).closest(".variations_form").find(".variable-item[data-value='"+e+"']").removeClass("outofstock");
      if(a(this).hasClass("enabled"))
      var t="instock";
      a(this).closest(".variations_form").find(".variable-item[data-value='"+e+"']").addClass(t)
    })
  })
});
</script>
<?php

}

endif;

add_action( 'wp_ajax_nopriv_divi_ajax_filter_get_available_variations', 'divi_ajax_filter_get_available_product_variations' );
add_action( 'wp_ajax_divi_ajax_filter_get_available_variations', 'divi_ajax_filter_get_available_product_variations' );

add_filter( 'product_attributes_type_selector', 'divi_ajax_filter_product_attributes_types', 10, 1 );

add_action( 'admin_init', 'divi_ajax_filter_add_product_taxonomy_meta' );
add_action( 'woocommerce_product_option_terms', 'divi_ajax_filter_product_option_terms', 10, 2 );

// add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'divi_ajax_filter_variation_attribute_options_html', 200, 2 );

if ( !function_exists( 'divi_ajax_filter_add_term_meta' ) ):
function divi_ajax_filter_add_term_meta( $taxonomy, $post_type, $fields ) {
	return new divifilter_Term_Meta( $taxonomy, $post_type, $fields );
}
endif;

if ( !function_exists( 'divifilter_admin_enqueue_scripts') && class_exists( 'DEBC_INIT' ) ):
add_action( 'admin_enqueue_scripts', 'divifilter_admin_enqueue_scripts'  );
function divifilter_admin_enqueue_scripts() {
    $suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';
    
    wp_localize_script( 'divi-ajax-filter-variation-swatches-admin', 'DiviAjaxFilterPluginObject', array(
        'media_title'   => esc_html__( 'Enter Image URL Here', 'divi-ajax-filter' ),
        'dialog_title'  => esc_html__( 'Add Attribute', 'divi-ajax-filter' ),
        'dialog_save'   => esc_html__( 'Add', 'divi-ajax-filter' ),
        'dialog_cancel' => esc_html__( 'Cancel', 'divi-ajax-filter' ),
        'button_title'  => esc_html__( 'Use Image', 'divi-ajax-filter' ),
        'add_media'     => esc_html__( 'Add Media', 'divi-ajax-filter' ),
        'ajaxurl'       => esc_url( admin_url( 'admin-ajax.php', 'relative' ) ),
        'nonce'         => wp_create_nonce( 'divi-ajax-filter_plugin_nonce' ),
    ) );
}
endif;

if ( !function_exists( 'variant_swatches_header' ) && class_exists( 'DEBC_INIT' ) ):
add_action('wp_head', 'variant_swatches_header');
function variant_swatches_header(){
  ?>
  <style>
.et_pb_wc_add_to_cart form.cart .variations td.value span:after {
  display: none !important;
}
</style>
<?php
}
endif;
