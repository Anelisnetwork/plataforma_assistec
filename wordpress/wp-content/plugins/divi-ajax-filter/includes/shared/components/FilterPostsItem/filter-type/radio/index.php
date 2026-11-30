<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


$radio_choice = $radioSettings["diviStyle"]["desktop"]["value"] ?? 'radio';

$empty_class = '';
if ( $radio_show_empty == 'on' ){
    $empty_class = 'show-empty';
}

if ($radio_select == "checkbox") {
    $checkboxtype = "divi-checkboxmulti";
} else {
    $checkboxtype = "divi-checkboxsingle";
}

// Ensure radio_select_type is set with a default value
$radio_select_type = isset($radio_select_type) ? $radio_select_type : '';

if ( $radio_style == 'select') {
    if ($radio_select_type == 'fake') {
        require 'radio-type-select-fake.php';
    } else {
        require 'radio-type-select.php';
    }
} else {
    require 'radio-type-normal.php';
}