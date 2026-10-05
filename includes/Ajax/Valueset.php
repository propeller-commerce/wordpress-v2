<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php

$ref = 'Propeller\Custom\Includes\Controller\ValuesetAjaxController';

$AjaxValueset = class_exists($ref, true)
                    ? new $ref()
                    : new Propeller\Includes\Controller\ValuesetAjaxController();

add_action('wp_ajax_propel_do_enum_valueset', array($AjaxValueset, 'do_enum_valueset'));
add_action('wp_ajax_nopriv_propel_do_enum_valueset', array($AjaxValueset, 'do_enum_valueset'));
