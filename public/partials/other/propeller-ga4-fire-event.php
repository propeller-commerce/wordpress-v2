<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ($data_type && $data_type != '') {
    $js = "var dataLayer = window.dataLayer || [];\n";
    $js .= "dataLayer.push({ ecommerce: null });\n";
    $js .= "dataLayer.push(" . wp_json_encode($this->analytics->toJson($data_type)) . ");";
    wp_print_inline_script_tag( $js );
}
