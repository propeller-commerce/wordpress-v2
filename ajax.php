<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php

use Propeller\Includes\Controller\SessionController;
use Propeller\Includes\Controller\UserController;
use Propeller\Propeller as Propeller;

if (wp_doing_ajax()) {
    // A PHP session marks the visitor as uncacheable, so starting one on every
    // admin-ajax.php hit would opt the whole site out of Nginx/Varnish caching -
    // including for other plugins' AJAX. Start one only for this plugin's own
    // actions. Nonces are session-bound (see propel_nonce_session_scope in
    // filters.php), so any action that verifies a nonce must be covered here.
    $propel_ajax_action = isset($_REQUEST['action'])
        ? sanitize_key(wp_unslash($_REQUEST['action']))
        : '';

    /**
     * Filters whether a Propeller PHP session is required for this AJAX action.
     *
     * Extensions registering their own actions through custom-ajax.php must opt
     * in here, otherwise their nonce checks will fail.
     *
     * @param bool   $needs_session Whether to start a session.
     * @param string $action        The sanitized AJAX action name.
     */
    $propel_needs_session = (bool) apply_filters(
        'propel_ajax_needs_session',
        '' !== $propel_ajax_action
            && (str_starts_with($propel_ajax_action, 'propel_')
                || str_starts_with($propel_ajax_action, 'firebase_')),
        $propel_ajax_action
    );

    if ($propel_needs_session) {
        // Raw session_start() here rather than SessionController::start(), which does
        // far more, but the cookie still has to be hardened the same way.
        SessionController::apply_cookie_params();

        session_start();
    }

    Propeller::register_pages();
    Propeller::register_settings();
    Propeller::register_behavior();

    if (!defined('PROPELLER_LANG')) {
        if (wp_doing_ajax() && isset($_REQUEST['lang'])) {
            // The API treats the language as a case-sensitive enum, so a lowercase
            // value silently returned an empty result set inside a normal HTTP 200.
            // Normalise and validate here rather than forwarding raw request input.
            $propel_req_lang = strtoupper(sanitize_text_field(wp_unslash($_REQUEST['lang'])));

            if (preg_match('/^[A-Z]{2}([_-][A-Z]{2})?$/', $propel_req_lang))
                define('PROPELLER_LANG', $propel_req_lang);

            unset($propel_req_lang);
        }

        if (!defined('PROPELLER_LANG') && SessionController::has(PROPELLER_SESSION_LANG)) {
            define('PROPELLER_LANG', SessionController::get(PROPELLER_SESSION_LANG));
        }
    }

    if (!defined('PROPELLER_LANG')) {
        define('PROPELLER_LANG', PROPELLER_FALLBACK_LANG);
    }

    // init_propeller() refreshes the access token on page loads, but it is never
    // registered during AJAX - admin-ajax.php is is_admin(). Without this, a session
    // older than the token's hour reaches the API with an expired bearer.
    if ($propel_needs_session && SessionController::has(PROPELLER_REFRESH_TOKEN)) {
        $propel_user_controller = new UserController();
        $propel_user_controller->refresh_access_token();
    }
}

require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/BaseAjax.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/ShoppingCart.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Category.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/User.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Product.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Address.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Order.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Machine.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/PriceRequest.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Favorite.php');
require_once(PROPELLER_PLUGIN_DIR . 'includes/Ajax/Valueset.php');

if (defined('PROPELLER_PLUGIN_EXTEND_DIR') && file_exists(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'custom-ajax.php')) {
    require_once(PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'custom-ajax.php');
}
