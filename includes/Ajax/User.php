<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php

$ref = 'Propeller\Custom\Includes\Controller\UserAjaxController';

$AjaxUser = class_exists($ref, true)
    ? new $ref()
    : new Propeller\Includes\Controller\UserAjaxController();

add_filter('query_vars', 'user_query_vars');

add_action('wp_ajax_propel_load_mini_account', array($AjaxUser, 'load_mini_account'));
add_action('wp_ajax_nopriv_propel_load_mini_account', array($AjaxUser, 'load_mini_account'));

add_action('wp_ajax_propel_do_login', array($AjaxUser, 'do_login'));
add_action('wp_ajax_nopriv_propel_do_login', array($AjaxUser, 'do_login'));

add_action('wp_ajax_propel_do_register', array($AjaxUser, 'do_register'));
add_action('wp_ajax_nopriv_propel_do_register', array($AjaxUser, 'do_register'));

add_action('wp_ajax_propel_user_prices', array($AjaxUser, 'user_prices'));
add_action('wp_ajax_nopriv_propel_user_prices', array($AjaxUser, 'user_prices'));

add_action('wp_ajax_propel_forgot_password', array($AjaxUser, 'forgot_password'));
add_action('wp_ajax_nopriv_propel_forgot_password', array($AjaxUser, 'forgot_password'));

add_action('wp_ajax_propel_company_switch', array($AjaxUser, 'company_switch'));
add_action('wp_ajax_nopriv_propel_company_switch', array($AjaxUser, 'company_switch'));

add_action('wp_ajax_propel_purchase_authorizations', array($AjaxUser, 'purchase_authorizations'));
add_action('wp_ajax_nopriv_propel_purchase_authorizations', array($AjaxUser, 'purchase_authorizations'));

add_action('wp_ajax_propel_preview_authorization_request', array($AjaxUser, 'preview_authorization_request'));
add_action('wp_ajax_nopriv_propel_preview_authorization_request', array($AjaxUser, 'preview_authorization_request'));

add_action('wp_ajax_propel_delete_authorization_request', array($AjaxUser, 'delete_authorization_request'));
add_action('wp_ajax_nopriv_propel_delete_authorization_request', array($AjaxUser, 'delete_authorization_request'));

add_action('wp_ajax_propel_accept_authorization_request', array($AjaxUser, 'accept_authorization_request'));
add_action('wp_ajax_nopriv_propel_accept_authorization_request', array($AjaxUser, 'accept_authorization_request'));

add_action('wp_ajax_propel_create_purchase_authorization_config', array($AjaxUser, 'create_purchase_authorization_config'));
add_action('wp_ajax_nopriv_propel_create_purchase_authorization_config', array($AjaxUser, 'create_purchase_authorization_config'));

add_action('wp_ajax_propel_update_purchase_authorization_config', array($AjaxUser, 'update_purchase_authorization_config'));
add_action('wp_ajax_nopriv_propel_update_purchase_authorization_config', array($AjaxUser, 'update_purchase_authorization_config'));

add_action('wp_ajax_propel_delete_purchase_authorization_config', array($AjaxUser, 'delete_purchase_authorization_config'));
add_action('wp_ajax_nopriv_propel_delete_purchase_authorization_config', array($AjaxUser, 'delete_purchase_authorization_config'));

add_action('wp_ajax_propel_add_contact_to_company', array($AjaxUser, 'add_contact_to_company'));
add_action('wp_ajax_nopriv_propel_add_contact_to_company', array($AjaxUser, 'add_contact_to_company'));

add_action('wp_ajax_propel_create_contact_login', array($AjaxUser, 'create_contact_login'));
add_action('wp_ajax_nopriv_propel_create_contact_login', array($AjaxUser, 'create_contact_login'));

add_action('wp_ajax_propel_delete_contact_login', array($AjaxUser, 'delete_contact_login'));
add_action('wp_ajax_nopriv_propel_delete_contact_login', array($AjaxUser, 'delete_contact_login'));

function user_query_vars($qvars)
{
    $qvars[] = 'action';

    return $qvars;
}
