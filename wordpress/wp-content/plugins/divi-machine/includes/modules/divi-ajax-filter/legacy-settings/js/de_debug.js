jQuery(document).ready(function($) {
    if ( $('.debug_panel').length > 0 ) {
        $('<div class="debug_panel_toggle"><span class="dashicons dashicons-visibility"></span></div>').appendTo('body');
        $('.debug_panel_toggle').click(function() {
            if ( de_debug.show_in_module === 'yes' ) {
                $('.debug_panel').toggleClass('active');
                $('.debug_panel').closest('.et_pb_module_inner').toggleClass('de_debug_active');
            } else {
                if ( $('.full_debug_panel').length > 0 ) { 
                    $('.full_debug_panel').toggleClass('active');
                    $('.full_debug_panel').removeClass('minimized');
                    $('.full_debug_panel .window_control').addClass('dashicons-minus').removeClass('dashicons-external');
                    if ( !$('.full_debug_panel').hasClass('active') ) {
                        $('.debug_panel').closest('.et_pb_module_inner').removeClass('de_debug_active');
                        $('.debug_panel').removeClass('active');
                    }
                } else {
                    var full_debug_panel = $('<div class="full_debug_panel normal_height normal_width"></div>');
                    var panel_times_arr = [];
                    $('.debug_panel .debug_content').each(function(){
                        var timing_type = $(this).attr('data-type');
                        var module_time = $(this).attr('data-time');
                        var module_name = $(this).attr('data-module_name');
                        var module_class = $(this).attr('data-module_class');
                        var module_type = $(this).attr('data-module_type');
                        var debug_content = $(this).html();
                        panel_times_arr.push({
                            'type': timing_type,
                            'module_type': module_type,
                            'time': module_time,
                            'name': module_name,
                            'class': module_class,
                            'content': debug_content
                        });
                    });

                    // Sort panel_times_arr by module_time from highest to lowest
                    panel_times_arr.sort(function(a, b) {
                        return parseFloat(b.time) - parseFloat(a.time);
                    });

                    // Add panel times to full_debug_panel
                    // Add table to full_debug_panel with module name, time, and content
                    var panel_times_table = '<table class="panel_times_table" spacing="2"><thead><tr><th>Module</th><th>Time</th><th>Data</th></tr></thead><tbody>';
                    for ( var i = 0; i < panel_times_arr.length; i++ ) {
                        var module_name = panel_times_arr[i].name;
                        var module_time = panel_times_arr[i].time;
                        var module_class = panel_times_arr[i].class;
                        var module_content = panel_times_arr[i].content;
                        var module_type = panel_times_arr[i].module_type;
                        if ( module_type === 'ArchiveLoop' || module_type === 'MachineLoop' || module_type === 'FilterPosts' ) {
                            if ( panel_times_arr[i].type ) {
                                module_name = module_name + ' (' + panel_times_arr[i].type + ')';
                            }                            
                        }
                        panel_times_table += '<tr data-class="' + module_class + '"><td><span class="module_name">' + module_name + '</span></td><td>' + module_time + 's</td><td>' + module_content + '</td></tr>';
                    }
                    panel_times_table += '</tbody></table>';

                    full_debug_panel.append('<div class="panel_wrapper">' + panel_times_table + '</div>');
                    full_debug_panel.find('h4').remove();
                    full_debug_panel.append('<div class="panel_control">\
                        <div class="height_control"><span class="decrease dashicons dashicons-arrow-down-alt2"></span><span class="increase dashicons dashicons-arrow-up-alt2"></span></div>\
                        <div class="width_control"><span class="decrease dashicons dashicons-arrow-right-alt2"></span><span class="increase dashicons dashicons-arrow-left-alt2"></span></div>\
                        <span class="window_control dashicons dashicons-minus"></span></div>');
                    full_debug_panel.appendTo('body');
                    $('.full_debug_panel').toggleClass('active');
                }                
            }
        });

        $(document).on('click', '.panel_times_table .module_name', function() {
            $(this).closest('tr').siblings().removeClass('active');
            $(this).closest('tr').toggleClass('active');
            if ( $(this).closest('tr').hasClass('active') ) {
                var module_class = $(this).closest('tr').attr('data-class');
                $('.debug_panel').closest('.et_pb_module_inner').removeClass('de_debug_active');
                $('.debug_panel').removeClass('active');
                // scroll to $('.' + module_class)
                $('html, body').animate({
                    scrollTop: $('.' + module_class).offset().top + $('.' + module_class).height() - 300
                }, 500, function(){
                    $('.' + module_class).find('.et_pb_module_inner').eq(0).addClass('de_debug_active');
                    $('.' + module_class).find(' > .et_pb_module_inner > .debug_panel').addClass('active');
                });
            } else {
                $('.debug_panel').closest('.et_pb_module_inner').removeClass('de_debug_active');
                $('.debug_panel').removeClass('active');
            }
        });

        $(document).on('click', '.full_debug_panel .height_control span', function() {
            if ( $('.full_debug_panel').hasClass('normal_height') ) {
                $('.full_debug_panel').removeClass('normal_height');
                if ( $(this).hasClass('increase') ) {
                    $('.full_debug_panel').addClass('max_height');
                } else if ( $(this).hasClass('decrease') ) {
                    $('.full_debug_panel').addClass('min_height');
                }
            } else{
                $('.full_debug_panel').removeClass('max_height').removeClass('min_height').addClass('normal_height');
            }
        });

        $(document).on('click', '.full_debug_panel .width_control span', function() {
            if ( $('.full_debug_panel').hasClass('normal_width') ) {
                $('.full_debug_panel').removeClass('normal_width');
                if ( $(this).hasClass('increase') ) {
                    $('.full_debug_panel').addClass('max_width');
                } else if ( $(this).hasClass('decrease') ) {
                    $('.full_debug_panel').addClass('min_width');
                }
            } else{
                $('.full_debug_panel').removeClass('max_width').removeClass('min_width').addClass('normal_width');
            }
        });

        $(document).on('click', '.full_debug_panel .window_control', function() {
            $('.full_debug_panel').toggleClass('minimized');
            $(this).toggleClass('dashicons-minus').toggleClass('dashicons-external');
        });
    }
});