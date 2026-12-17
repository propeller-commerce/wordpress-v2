<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php

$ref = 'Propeller\Custom\Includes\Controller\OrderAjaxController';

$AjaxOrder = class_exists($ref, true)
    ? new $ref()
    : new Propeller\Includes\Controller\OrderAjaxController();

add_action('wp_ajax_propel_change_order_status', array($AjaxOrder, 'change_order_status'));
add_action('wp_ajax_nopriv_propel_change_order_status', array($AjaxOrder, 'change_order_status'));

add_action('wp_ajax_propel_check_payment_status', array($AjaxOrder, 'check_payment_status'));
add_action('wp_ajax_nopriv_propel_check_payment_status', array($AjaxOrder, 'check_payment_status'));

add_action('wp_ajax_propel_get_orders', array($AjaxOrder, 'get_orders'));
add_action('wp_ajax_nopriv_propel_get_orders', array($AjaxOrder, 'get_orders'));

add_action('wp_ajax_propel_get_quotes', array($AjaxOrder, 'get_quotes'));
add_action('wp_ajax_nopriv_propel_get_quotes', array($AjaxOrder, 'get_quotes'));

add_action('wp_ajax_propel_return_request', array($AjaxOrder, 'return_request'));
add_action('wp_ajax_nopriv_propel_return_request', array($AjaxOrder, 'return_request'));

add_action('wp_ajax_propel_download_order_pdf', array($AjaxOrder, 'download_order_pdf'));
add_action('wp_ajax_nopriv_propel_download_order_pdf', array($AjaxOrder, 'download_order_pdf'));

add_action('wp_ajax_propel_delete_order_pdf', array($AjaxOrder, 'delete_order_pdf'));
add_action('wp_ajax_nopriv_propel_delete_order_pdf', array($AjaxOrder, 'delete_order_pdf'));

add_action('wp_ajax_propel_download_secure_attachment', array($AjaxOrder, 'download_secure_attachment'));
add_action('wp_ajax_nopriv_propel_download_secure_attachment', array($AjaxOrder, 'download_secure_attachment'));

add_action('wp_ajax_propel_delete_attachment', array($AjaxOrder, 'delete_attachment'));
add_action('wp_ajax_nopriv_propel_delete_attachment', array($AjaxOrder, 'delete_attachment'));

add_action('wp_ajax_propel_view_shipment_details', array($AjaxOrder, 'view_shipment_details'));
add_action('wp_ajax_nopriv_propel_view_shipment_details', array($AjaxOrder, 'view_shipment_details'));
