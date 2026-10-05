<?php

namespace Propeller\Includes\Extra\Sso\Firebase;

if ( ! defined( 'ABSPATH' ) ) exit;

use Propeller\Includes\Controller\AuthController;
use Propeller\Includes\Enum\SsoProviders;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Propeller\Includes\Controller\SessionController;
use Exception;
use Propeller\Includes\Controller\UserController;

class PropellerFirebase {
    const SIGNING_KEYS_URL = 'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com';
    const SIGNING_KEYS_TRANSIENT = 'propeller_firebase_signing_keys';

    private static $instance;
    private $config_data;

    public static function instance(): self {
        return self::$instance ??= new self();
    }

    /**
     * Fallback auth nonce embedded in the page.
     *
     * Nonces are bound to the Propeller session (propel_nonce_session_scope in
     * filters.php) and verified in admin-ajax.php, where a session is always
     * active. This value is minted during page render, where a first-time
     * anonymous visitor has none - so it only verifies for visitors who already
     * had a session. firebase-auth.js therefore prefers window.newnonce, which
     * propel_get_nonce mints inside the session; this stays as the fallback for
     * the case where that fetch has not resolved yet.
     *
     * Starting a session here is not an option: printFirebaseScripts runs on
     * wp_footer, long after headers are sent, so the session cookie could never
     * reach the browser.
     *
     * Uses PROPELLER_NONCE_KEY_FRONTEND rather than a Firebase-specific action
     * so that window.newnonce is a valid substitute. Nonce actions are not a
     * permission boundary here - every storefront action is nopriv, and the
     * CSRF protection comes from the session binding.
     */
    private function auth_nonce(): string {
        return wp_create_nonce(PROPELLER_NONCE_KEY_FRONTEND);
    }

    public function __construct() {
        $this->config_data = $this->getFirebaseConfigData();
        
        // Register AJAX handlers for Firebase authentication
        add_action('wp_ajax_firebase_auth_callback', [$this, 'handleAuthCallback']);
        add_action('wp_ajax_nopriv_firebase_auth_callback', [$this, 'handleAuthCallback']);

        add_action('wp_ajax_firebase_store_token', [$this, 'storeRefreshedToken']);
        add_action('wp_ajax_nopriv_firebase_store_token', [$this, 'storeRefreshedToken']);
    }

    /**
     * Check if Firebase is properly configured
     */
    public function isConfigured(): bool {
        return !empty($this->config_data) && 
               !empty($this->config_data->apiKey) && 
               !empty($this->config_data->authDomain) && 
               !empty($this->config_data->projectId) && 
               !empty($this->config_data->providerId);
    }

    /**
     * Get Firebase configuration data from database
     */
    private function getFirebaseConfigData() {
        global $table_prefix, $wpdb;
        
        $behavior_result = $wpdb->get_row($wpdb->prepare("SELECT * FROM %i", $table_prefix . PROPELLER_BEHAVIOR_TABLE));

        if ($behavior_result && $behavior_result->use_sso && 
            !empty($behavior_result->sso_provider) && 
            $behavior_result->sso_provider == SsoProviders::FIREBASE) {
            return $behavior_result->sso_data ? json_decode($behavior_result->sso_data) : null;
        }
        
        return null;
    }

    /**
     * Enqueue Firebase scripts
     */
    public function enqueueFirebaseScripts() {
        if (!$this->isConfigured()) {
            return;
        }

        // Check if scripts are already enqueued to avoid duplicates
        if (wp_script_is('propeller-firebase-auth', 'enqueued')) {
            return;
        }

        // Firebase core libraries
        wp_enqueue_script(
            'firebase-app',
            plugin_dir_url(__FILE__) . 'firebase-app-compat.js',
            [],
            '9.0.0',
            true
        );

        wp_enqueue_script(
            'firebase-auth',
            plugin_dir_url(__FILE__) . 'firebase-auth-compat.js',
            ['firebase-app'],
            '9.0.0',
            true
        );

        // Custom Firebase auth script
        wp_enqueue_script(
            'propeller-firebase-auth',
            plugin_dir_url(__FILE__) . 'firebase-auth.js',
            ['firebase-app', 'firebase-auth', 'jquery'],
            '1.0.1',
            true
        );

        // Pass Firebase config to JavaScript
        wp_localize_script('propeller-firebase-auth', 'propellerFirebaseConfig', [
            'apiKey' => $this->config_data->apiKey,
            'authDomain' => $this->config_data->authDomain,
            'projectId' => $this->config_data->projectId,
            'providerId' => $this->config_data->providerId ?? '',
            // 'appId' => $this->config_data->appId,
            'tenantId' => $this->config_data->tenantId ?? '',
            // 'azureTenantId' => $this->config_data->azureTenantId ?? '',
            // 'oktaDomain' => $this->config_data->oktaDomain ?? '',
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => $this->auth_nonce()
        ]);
    }

    /**
     * Render the sign-in interface
     */
    public function renderSignIn(): string {
        if (!$this->isConfigured()) {
            // Debug: Show more specific error message
            $config_status = [];
            if (empty($this->config_data)) {
                $config_status[] = 'No configuration data found';
            } else {
                if (empty($this->config_data->apiKey)) $config_status[] = 'Missing API Key';
                if (empty($this->config_data->authDomain)) $config_status[] = 'Missing Auth Domain';
                if (empty($this->config_data->projectId)) $config_status[] = 'Missing Project ID';
                if (empty($this->config_data->providerId)) $config_status[] = 'Missing Provider ID';
            }
            
            return '<p>Firebase SSO is not properly configured.<br><small>Missing: ' . esc_html(implode(', ', $config_status)) . '</small></p>';
        }

        // Register and enqueue Firebase SSO stylesheet (printed in footer via printFirebaseScripts)
        wp_register_style('propeller-firebase-sso', plugin_dir_url(__FILE__) . 'views/sign-in-splash.css', [], null);
        wp_enqueue_style('propeller-firebase-sso');

        // Add Firebase scripts to footer for this page
        add_action('wp_footer', [$this, 'printFirebaseScripts'], 20);

        ob_start();
        include __DIR__ . '/views/sign-in-splash.php';
        return ob_get_clean();
    }

    /**
     * Print Firebase scripts directly in footer
     */
    public function printFirebaseScripts() {
        if (!$this->isConfigured()) {
            return;
        }

        // Check if scripts are already printed to avoid duplicates
        static $scripts_printed = false;
        if ($scripts_printed) {
            return;
        }
        $scripts_printed = true;

        $config = [
            'apiKey' => $this->config_data->apiKey,
            'authDomain' => $this->config_data->authDomain,
            'projectId' => $this->config_data->projectId,
            'providerId' => $this->config_data->providerId,
            'tenantId' => $this->config_data->tenantId ?? '',
            // 'azureTenantId' => $this->config_data->azureTenantId ?? '',
            // 'oktaDomain' => $this->config_data->oktaDomain ?? '',
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => $this->auth_nonce()
        ];

        // Print Firebase SSO styles if not already printed in head
        wp_print_styles('propeller-firebase-sso');

        /* Firebase Authentication Scripts */
        $src = plugin_dir_url(__FILE__) . 'firebase-app-compat.js';
        wp_enqueue_script('firebase-app-compat', $src, array(), null, false);

        $src = plugin_dir_url(__FILE__) . 'firebase-auth-compat.js';
        wp_enqueue_script('firebase-auth-compat', $src, array(), null, false);
        
        apply_filters('propel_firebase_auth_scripts', $config, plugin_dir_url(__FILE__));

        $src = plugin_dir_url(__FILE__) . 'firebase-auth.js?v=1.0.1';

        wp_enqueue_script('propeller-firebase-auth', $src, array(), null, false);
    }

    /**
     * Verify a Firebase ID token and return its verified claims.
     *
     * Firebase ID tokens are RS256 JWTs signed by Google. Without checking the
     * signature, issuer, audience and expiry, anyone can POST a self-made token
     * and be treated as any user - that token is then sent upstream as an
     * Authorization: Bearer credential.
     *
     * Signing keys are fetched with the WordPress HTTP API and cached; Google
     * rotates them roughly daily and publishes the lifetime in Cache-Control.
     *
     * @param string $jwt Raw token from the request.
     * @return object|null Verified claims, or null when not trustworthy.
     */
    private function verify_id_token(string $jwt): ?object {
        if ('' === $jwt || empty($this->config_data->projectId))
            return null;

        $keys = $this->firebase_signing_keys();

        if (!$keys)
            return null;

        try {
            $claims = JWT::decode($jwt, $keys);
        } catch (\Throwable $e) {
            // Covers bad signature, unknown kid, expired and malformed tokens.
            propel_log('Firebase: ID token rejected - ' . $e->getMessage());
            return null;
        }

        $project = (string) $this->config_data->projectId;

        // JWT::decode verifies the signature and exp/nbf/iat. Issuer, audience
        // and subject are ours to check: a validly signed token from a different
        // Firebase project would otherwise be accepted.
        if (($claims->aud ?? '') !== $project)
            return null;

        if (($claims->iss ?? '') !== 'https://securetoken.google.com/' . $project)
            return null;

        if (empty($claims->sub))
            return null;

        return $claims;
    }

    /**
     * Google's current Firebase token-signing certificates as JWT Key objects.
     *
     * @return array Keyed by kid; empty when unavailable.
     */
    private function firebase_signing_keys(): array {
        $certs = get_transient(self::SIGNING_KEYS_TRANSIENT);

        if (!is_array($certs) || !$certs) {
            $response = wp_remote_get(self::SIGNING_KEYS_URL, ['timeout' => 10]);

            if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
                propel_log('Firebase: could not fetch signing keys');
                return [];
            }

            $certs = json_decode(wp_remote_retrieve_body($response), true);

            if (!is_array($certs) || !$certs)
                return [];

            // Respect Google's own rotation window rather than guessing a TTL.
            $ttl = HOUR_IN_SECONDS;
            if (preg_match('/max-age=(\d+)/', (string) wp_remote_retrieve_header($response, 'cache-control'), $mm))
                $ttl = max(MINUTE_IN_SECONDS, (int) $mm[1]);

            set_transient(self::SIGNING_KEYS_TRANSIENT, $certs, $ttl);
        }

        $keys = [];

        foreach ($certs as $kid => $cert) {
            $public = openssl_pkey_get_public($cert);

            if ($public)
                $keys[$kid] = new Key($public, 'RS256');
        }

        return $keys;
    }


    /**
     * Handle Firebase authentication callback
     */
    public function handleAuthCallback() {
        // Verify nonce for security
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'] ?? '')), PROPELLER_NONCE_KEY_FRONTEND)) {
            wp_die('Security check failed');
        }

        $firebase_token = sanitize_text_field(wp_unslash($_POST['idToken'] ?? ''));
        $display_name = sanitize_text_field(wp_unslash($_POST['displayName'] ?? ''));

        if (empty($firebase_token)) {
            wp_send_json_error(['message' => 'Missing required authentication data']);
            return;
        }

        $claims = $this->verify_id_token($firebase_token);

        if (null === $claims) {
            wp_send_json_error(['message' => 'Invalid authentication token']);
            return;
        }

        // Identity comes from the verified token, never from the request body.
        // Reading email/uid from $_POST would let a caller pair any token with
        // any account, which makes signature verification pointless.
        $email = sanitize_email($claims->email ?? '');
        $uid = sanitize_text_field($claims->sub);

        if (empty($email)) {
            wp_send_json_error(['message' => 'Authentication token carries no email address']);
            return;
        }

        try {
            SessionController::set(PROPELLER_ID_TOKEN, $firebase_token);
            
            // Call reset_claims method from AuthController
            $auth_controller = new AuthController();
            $result = $auth_controller->reset_claims($email, $uid);

            SessionController::remove(PROPELLER_ID_TOKEN);

            if ($result) {
                // Claims reset successful, user is now authenticated
                wp_send_json_success([
                    'message' => 'Authentication successful',
                    'user' => [
                        'email' => $email,
                        'uid' => $uid,
                        'displayName' => $display_name
                    ],
                    'redirect' => home_url('/')
                ]);
            } else {
                wp_send_json_error(['message' => 'Claims reset failed']);
            }

        } catch (Exception $e) {
            error_log('Firebase authentication error: ' . $e->getMessage());
            wp_send_json_error(['message' => 'Authentication failed: ' . $e->getMessage()]);
        }
    }

    public function storeRefreshedToken() {
        if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'] ?? '')), PROPELLER_NONCE_KEY_FRONTEND)) {
            wp_die('Security check failed');
        }

        $refreshedToken = sanitize_text_field(wp_unslash($_POST['refreshedToken'] ?? ''));

        // This value becomes the Authorization: Bearer credential on every
        // subsequent API call, so it has to be a token Google actually signed
        // for this project - not merely a string someone posted here.
        if (null === $this->verify_id_token($refreshedToken)) {
            wp_send_json_error(['message' => 'Invalid authentication token']);
            return;
        }

        SessionController::set(PROPELLER_ACCESS_TOKEN, $refreshedToken);

        $userController = new UserController();
        
        wp_send_json_success($userController->firebase_sso_login());
    }

    /**
     * Get Firebase configuration for frontend use
     */
    public function getClientConfig(): array {
        if (!$this->isConfigured()) {
            return [];
        }

        return [
            'apiKey' => $this->config_data->apiKey,
            'authDomain' => $this->config_data->authDomain,
            'projectId' => $this->config_data->projectId,
            // 'appId' => $this->config_data->appId,
            'tenantId' => $this->config_data->tenantId ?? '',
        ];
    }
}