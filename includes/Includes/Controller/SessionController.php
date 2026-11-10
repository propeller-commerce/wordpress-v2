<?php
namespace Propeller\Includes\Controller;

if ( ! defined( 'ABSPATH' ) ) exit;

class SessionController {
    /**
     * Harden the session cookie. Must run before the session_start() that issues it;
     * Secure follows is_ssl(), so a plain HTTP dev site keeps working.
     */
    public static function apply_cookie_params() {
        if (session_status() !== PHP_SESSION_NONE || headers_sent())
            return;

        $params = session_get_cookie_params();

        @session_set_cookie_params([
            'lifetime' => isset($params['lifetime']) ? $params['lifetime'] : 0,
            'path'     => empty($params['path']) ? '/' : $params['path'],
            'domain'   => isset($params['domain']) ? $params['domain'] : '',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function start() {
        $UserController = new UserController();

        self::apply_cookie_params();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();

            $time = (int) ini_get("session.gc_maxlifetime"); // Set expire time with secends.

            if (isset($_SESSION['timeout']) && (time() - $_SESSION['timeout']) > $time) {
                $UserController->logout(false);

                // exit();
            } else {
                $_SESSION['timeout'] = time();

                // TODO: see if we should really start a session for anonymous users?!?!
                $UserController->start_session();
                
                $UserController->refresh_access_token();

                if (!self::get(PROPELLER_CART)) {
                    self::set(PROPELLER_CART_INITIALIZED, false);
                    self::set(PROPELLER_CART_USER_SET, false);
                }
            }
        }
        else {
            $_SESSION['timeout'] = time();
            
            $UserController->refresh_access_token();
        }
    }

    public static function session_id() {
        return session_id();
    }

    public static function set($var_name, $value) {
        $_SESSION[$var_name] = $value;
    }

    /**
     * Remember where to return to after login.
     *
     * set() writes straight to $_SESSION, which is silently discarded when no
     * session is active - and init_propeller() deliberately starts none for a
     * first-time anonymous visitor, to keep page views cacheable. Every caller here
     * is about to redirect to the login page, so that request renders nothing
     * cacheable and may safely open a session.
     */
    public static function set_login_referrer($url) {
        if (session_status() === PHP_SESSION_NONE) {
            // Raw session_start() rather than start(), which also fires the startSession
            // mutation and refreshes the token - an API round trip this anonymous
            // redirect does not need. The cookie still has to be hardened the same way.
            self::apply_cookie_params();

            @session_start();
        }

        self::set('login_referrer', $url);
    }

    public static function get($var_name) {
        if (!self::has($var_name))
            return null;

        $value = $_SESSION[$var_name];

        if (!is_string($value))
            return $value;

        // Deliberately not sanitize_text_field(): it deletes percent-encoded
        // characters, which destroys every stored URL and opaque token.
        return wp_strip_all_tags(wp_check_invalid_utf8(wp_unslash($value)), true);
    }

    public static function has($var_name) {
        if (isset($_SESSION[$var_name]))
            return true;

        return false;
    }

    public static function remove($var_name) {
        if (isset($_SESSION[$var_name]))
            unset($_SESSION[$var_name]);
    }

    public static function get_user_id() {
        return absint($_SESSION[PROPELLER_USER_ID]);
    }

    public static function get_cart_id() {
        return sanitize_text_field(wp_unslash($_SESSION[PROPELLER_CART_ID]));
    }

    public static function remove_session_cookie() {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', 0, $params['path'], $params['domain'], $params['secure'], isset($params['httponly']));        
    }

    public static function regenerate_id($wipe_previous = false) {
        if (session_status() === PHP_SESSION_ACTIVE)
            session_regenerate_id($wipe_previous);
    }

    public static function end() {
        if (session_status() !== PHP_SESSION_ACTIVE)
            return;

        session_unset();

        session_destroy();
    }
}