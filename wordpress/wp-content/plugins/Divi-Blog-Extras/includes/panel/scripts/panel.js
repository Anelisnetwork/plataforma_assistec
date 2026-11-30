jQuery(document).ready(function($){
        
    $('.el-settings-panel-mainmenu-tab span').on('click', function(){
        if( $(this).parent('.el-settings-panel-mainmenu-tab').hasClass('el-settings-panel-active-tab') ){
            return false;
        }
        $('.el-settings-panel-mainmenu-tab').removeClass('el-settings-panel-active-tab');
        $(this).parent('.el-settings-panel-mainmenu-tab').addClass('el-settings-panel-active-tab');
        var group = $(this).attr('data-href');
        $('.el-settings-panel-group').removeClass('el-settings-panel-active-group');
        $(group).addClass('el-settings-panel-active-group');
    });
    
    $('.el-settings-panel-submenu-tab span').on('click', function(){
        if( $(this).parent('.el-settings-panel-submenu-tab').hasClass('el-settings-panel-active-tab') ){
            return false;
        }
        $(this).parents('.el-settings-panel-group').find('.el-settings-panel-submenu-tab').removeClass('el-settings-panel-active-tab');
        $(this).parent('.el-settings-panel-submenu-tab').addClass('el-settings-panel-active-tab');
        var section = $(this).attr('data-href');
        $(this).parents('.el-settings-panel-group').find('.el-settings-panel-section').removeClass('el-settings-panel-active-section');
        $(section).addClass('el-settings-panel-active-section');
    });
    
    $('body').on('click', '.el-settings-panel-toggle-field', function(){
        if( $(this).prop('checked') === true ){
            $(this).val('on');
        }else{
            $(this).val('off');
        }
    });
    
    $('body').on('input', '.el-settings-panel-range-slider-field', function(){
        $(this).next('.el-settings-panel-range-slider-field-value').html( $(this).val() );
    });
    
    $('body').on('click', '.el-settings-panel-checkbox-field', function(){
        var selected = new Array();
        $(this).parents('.el-settings-panel-multiple-checkboxes').find('.el-settings-panel-checkbox-field:checked').each(function(){
            selected.push($(this).val());
        });
        $(this).parents('.el-settings-panel-multiple-checkboxes').find('.el-settings-panel-value-field').val(selected);
    });
    
    $('.el-dependency-control').each(function(){
        var ids = $(this).attr('data-dependent').split(',');
        if( $(this).prop('checked') === true ) {
            $.each(ids, function (i) {
                var flag = 1;
                var dependsOn = $('#'+ids[i]).attr('data-depends-on').split(',');
                $.each(dependsOn, function (i) {
                    if ( $('#'+dependsOn[i]).prop('checked') === false ) {
                        flag = 0;
                    }
                });
                if ( flag === 1 ) {
                    $('#'+ids[i]).parents('tr').css('display', 'block');
                }
            });
        }else{
            $.each(ids, function (i) {
                $('#'+ids[i]).parents('tr').css('display', 'none');
            });
        }
    });
    
    $('body').on('click', '.el-dependency-control', function(){
        var ids = $(this).attr('data-dependent').split(',');
        if( $(this).prop('checked') === true ) {
            $.each(ids, function (i) {
                var flag = 1;
                var dependsOn = $('#'+ids[i]).attr('data-depends-on').split(',');
                $.each(dependsOn, function (i) {
                    if ( $('#'+dependsOn[i]).prop('checked') === false ) {
                        flag = 0;
                    }
                });
                if ( flag === 1 ) {
                    $('#'+ids[i]).parents('tr').slideDown(300);
                }
            });
        }else{
            $.each(ids, function (i) {
                $('#'+ids[i]).parents('tr').slideUp(300);
            });
        }
    });
    
    $('body').on('click', '.el-setting-help', function() {
        if ( $(this).parent('div').find('label').length > 0 ) {
            $('.info-section h3').text( $(this).parent('div').find('label').text() );
        } else {
            $('.info-section h3').text( $(this).parents('tr').find('th').text() );
        }
        $('.info-section p').text( $(this).next('.el-setting-info').text() );
        $('.info-section').addClass('active');
    });
    
    $('body').on('click', '.info-section .close-info', function() {
        $(this).parents('.info-section').removeClass('active')
    });
    
    $('body').on('click', '.add-row', function(){
        var $this       = $(this);
        var $repeater   = $this.parents('.el-settings-panel-repeater');
        if ( ! $this.parents('.repeater-controls').find('.remove-row').length > 0 ) {
            $this.parents('.repeater-controls').prepend('<span class="remove-row row-control">-</span>');
        }
        
        //increment the value of our counter
        $repeater.find('.row-counter').val( Number( $repeater.find('.row-counter').val() ) + 1 );
        var repeaterValue   = $repeater.find('.el-settings-panel-repeater-value').val();
        var repeaterObj     = JSON.parse( repeaterValue );
        repeaterObj.counter = $repeater.find('.row-counter').val();
        $repeater.find('.el-settings-panel-repeater-value').val( JSON.stringify( repeaterObj ) );
        
        //clone the last row
        var newRow = $repeater.find('.repeater-field-rows').find('.repeater-field-row:first-child').clone();
        
        //recursively set our id, name, and for attributes properly
        childRecursive(newRow, 
            // Remember, the recursive function expects to be able to pass in
            // one parameter, the element.
            function(e){
                setCloneAttr(e, $repeater.find('.row-counter').val() );
        });
        
        // Finally, add the new div to the end
        newRow.hide();
        newRow.find('.repeater-controls').hide();
        newRow.insertAfter( $this.parents('.repeater-field-row') ).slideDown(300, function(){
            newRow.find('.repeater-controls').show();
            newRow.closest('.el-settings-panel-repeater').find('.el-settings-panel-repeater-value').trigger('change');
        });
    });
    
    $('.el-settings-panel-repeater').parents('tr').find('th').css({'vertical-align':'top', 'padding-top':'15px'});
    $('.el-settings-panel-fieldset').parents('tr').find('th').css({'vertical-align':'top', 'padding-top':'15px'});
    
    $('body').on('click', '.repeater-controls .remove-row', function() {
        var $this       = $(this);
        var $repeater   = $this.parents('.el-settings-panel-repeater');
        $this.parent('.repeater-controls').hide();
        if ( $repeater.find('.repeater-field-row').length <= 2 ) {
            $repeater.find('.row-counter').val( Number( $repeater.find('.row-counter').val() ) - 1 );
            var repeaterValue   = $repeater.find('.el-settings-panel-repeater-value').val();
            var repeaterObj     = JSON.parse( repeaterValue );
            repeaterObj.counter = $repeater.find('.row-counter').val();
            $repeater.find('.el-settings-panel-repeater-value').val( JSON.stringify( repeaterObj ) );
            $this.parents('.repeater-field-row').slideUp(300, 'linear', function(){
                $(this).remove();
                $repeater.find('.repeater-field-rows .repeater-field-row').each(function(i) {
                    childRecursive($(this),
                    function(e){
                        setCloneAttr(e, (i+1) );
                    });
                });
                $repeater.find('.repeater-field-row:last-child .remove-row').remove();
                $repeater.find('.el-settings-panel-repeater-value').trigger('change');
            });
        } else {
            $repeater.find('.row-counter').val( Number( $repeater.find('.row-counter').val() ) - 1 );
            var repeaterValue   = $repeater.find('.el-settings-panel-repeater-value').val();
            var repeaterObj     = JSON.parse( repeaterValue );
            repeaterObj.counter = $repeater.find('.row-counter').val();
            $repeater.find('.el-settings-panel-repeater-value').val( JSON.stringify( repeaterObj ) );
            $this.parents('.repeater-field-row').slideUp(300, 'linear', function(){
                $(this).remove();
                $repeater.find('.el-settings-panel-repeater-value').trigger('change');
                $repeater.find('.repeater-field-rows .repeater-field-row').each(function(i) {
                    childRecursive($(this),
                    function(e){
                        setCloneAttr(e, (i+1) );
                    });
                });
            });
        }
    });
    
    $('.el-settings-panel-save-btn').on('click', function(){
        $('#el-settings-panel-ajax-saving').css('display', 'block');
        var options = [];
        $('.el-settings-panel-content').find('.el-settings-panel-field').each(function(){
            var $input  = $(this).find('.el-settings-panel-value-field');
            var type    = $input.attr('data-type');
            var name    = $input.attr('name');
            var value   = $input.val();
            var params  = { 'type' : type, 'name' : name, 'value' : value }
            options.push(params);
        });
        $.ajax({
            type: "POST",
            url: el_blog_panel_ajax_object.ajaxurl,
            data: {
                action: 'el_blog_panel_save_settings',
                nonce: el_blog_panel_ajax_object.ajaxnonce,
                options: options,
            },
            success: function (response) {
                $('#el-settings-panel-ajax-saving').addClass('success-animation');
                localStorage.removeItem('et_pb_templates_et_pb_blog_extras');
                setTimeout(function(){
                    $('#el-settings-panel-ajax-saving').css('display', 'none');
                    $('#el-settings-panel-ajax-saving').removeClass('success-animation');
                },1000);
            },
            error: function () {
              alert('Oops!! Something went wrong!! Try later!');
            }
        });
    });

    // Save on change of the module or multi checkbox with toggle.
    let changeSelectors  = '.el-settings-panel-value-field, .el-settings-panel-repeater-value, .el-settings-panel-checkbox-field';
    $( document ).on( 'change', changeSelectors, function() {

        var $this     = $( this );
        var targetVal = $this.attr( 'data-value-target-id' );
        
        // Get input type.
        var $input = $( this );
        if ( targetVal && '' !== targetVal && $( '#' + targetVal ).length > 0 ) {
            $input = $( '#' + targetVal );
        }
        
        // var $input = $( '#el-dipl-modules' );
        var type   = $input.attr('data-type');
        var name   = $input.attr('name');
        var value  = $input.val();

        let options = [ { 'type' : type, 'name' : name, 'value' : value } ];

        $( '#el-settings-panel-ajax-saving' ).css( 'display', 'block' );
        $.ajax( {
            type: "POST",
            url: el_blog_panel_ajax_object.ajaxurl,
            data: {
                action: 'el_blog_panel_save_settings',
                nonce: el_blog_panel_ajax_object.ajaxnonce,
                options: options,
            },
            success: function (response) {
                $( '#el-settings-panel-ajax-saving' ).addClass( 'success-animation' );
                setTimeout( function() {
                    $( '#el-settings-panel-ajax-saving' ).css( 'display', 'none' );
                    $( '#el-settings-panel-ajax-saving' ).removeClass( 'success-animation' );
                }, 1000 );
            },
            error: function () {
              alert( 'Oops!! Something went wrong!! Try later!' );
            }
        } );
    } );

    
    $('.el-settings-panel-reset-button').on('click', function(){
        $(this).parents('.el-settings-panel-field').find('.el-settings-panel-value-field').val('');
    });
    
    var menu = getUriAttributes('menu');
    if( menu !== '' && typeof(menu) !== undefined ) {
        var submenu = getUriAttributes('submenu');
        $('.el-settings-panel-mainmenu-tab span[data-href=#el-settings-panel-'+menu+'-wrap]').trigger('click');
        $('.el-settings-panel-submenu-tab span[data-href=#el-settings-panel-'+menu+'-'+submenu+'-section]').trigger('click');
    }
    
    function getNewAttr( str, newNum ) {
        return str.replace( /\d/g, newNum );
    }
    
    function childRecursive( element, func ) {
        // Applies that function to the given element.
        func( element );
        var children = element.children();
        if ( children.length > 0 ) {
            children.each( function () {
                // Applies that function to all children recursively
                childRecursive( $(this), func );
            });
        }
    }
    
    function setCloneAttr( element, value ) {
        // Check to see if the element has an id attribute
        if ( element.attr('id') !== undefined ) {
            // If so, increment it
            element.attr( 'id', getNewAttr( element.attr('id'), value ) );
        } else { /*If for some reason you want to handle an else, here you go */}
        // Do the same with name...
        if( element.attr('name') !== undefined ) {
            element.attr( 'name', getNewAttr( element.attr('name'), value ) );
        } else {}
        // And don't forget to show some love to your labels.
        if ( element.attr('for') !== undefined ) {
            element.attr( 'for', getNewAttr( element.attr('for'), value ) );
        } else {}
    }

    // Sets an element's value to ''
    function clearCloneValues( element ) {
        if ( element.attr( 'value' ) !== undefined ) {
            element.val('');
        }
    }
    
});

function getUriAttributes( att ) {
    var uri     = decodeURIComponent( window.location.search.substring(1) );
    var atts    = uri.split('&');
    var params  = [];
    var i       = '';
    
    for (i = 0; i < atts.length; i++) {
        params = atts[i].split('=');

        if (params[0] === att) {
            return params[1] === undefined ? true : params[1];
        }
    }
}

