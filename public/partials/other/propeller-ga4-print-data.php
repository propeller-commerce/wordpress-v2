<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$js = "window.ga4data = " . wp_json_encode($this->analytics->toJson($data_type)) . ";";
wp_print_inline_script_tag( $js );
