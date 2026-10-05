<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php

$ref = 'Propeller\Custom\Includes\Controller\AddressAjaxController';

$AjaxAddress = class_exists($ref, true) 
                    ? new $ref() 
                    : new Propeller\Includes\Controller\AddressAjaxController();

add_filter('query_vars', 'address_query_vars');

add_action('wp_ajax_propel_add_address', array($AjaxAddress, 'create'));
add_action('wp_ajax_nopriv_propel_add_address', array($AjaxAddress, 'create'));

add_action('wp_ajax_propel_update_address', array($AjaxAddress, 'update'));
add_action('wp_ajax_nopriv_propel_update_address', array($AjaxAddress, 'update'));

add_action('wp_ajax_propel_delete_address', array($AjaxAddress, 'delete'));
add_action('wp_ajax_nopriv_propel_delete_address', array($AjaxAddress, 'delete'));

add_action('wp_ajax_propel_set_address_default', array($AjaxAddress, 'set_address_default'));
add_action('wp_ajax_nopriv_propel_set_address_default', array($AjaxAddress, 'set_address_default'));

function address_query_vars($qvars) {
    $qvars[] = 'action';
    
    return $qvars;
}