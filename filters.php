<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>
<?php

/**
 * Bind nonces to the Propeller session.
 *
 * Propeller customers are not WordPress users - they live in the PHP session - so
 * WordPress sees every shopper, including an authenticated B2B buyer placing an
 * order, as logged out. wp_create_nonce() then hashes uid 0 with an empty session
 * token, which means every visitor and every attacker share one nonce value, and
 * propel_get_nonce (nopriv) hands it to anyone who asks. Core applies this filter
 * inside both wp_create_nonce() and wp_verify_nonce() whenever the uid is 0, which
 * is the supported way to make nonces per-session for logged-out visitors.
 *
 * The scope token is stored in session DATA, not derived from session_id(), because
 * session_regenerate_id() on login changes the id but preserves the data - keying on
 * the id would invalidate every outstanding nonce the moment a customer logs in.
 *
 * Scoped to Propeller's own nonce action only. Other plugins render their nonces
 * straight into the page, which a full-page cache may store and replay to other
 * visitors, so binding those to this session would break them for everyone else.
 *
 * @param int|string $uid
 * @param string     $action
 *
 * @return int|string
 */
function propel_nonce_session_scope( $uid, $action ) {
	if ( $uid )
		return $uid;

	// Only Propeller's own action. Other plugins render their nonces into markup a
	// full-page cache may store, so scoping those to this session breaks them.
	if ( ! defined( 'PROPELLER_NONCE_KEY_FRONTEND' ) || PROPELLER_NONCE_KEY_FRONTEND !== $action )
		return $uid;

	if ( session_status() !== PHP_SESSION_ACTIVE )
		return $uid;

	if ( empty( $_SESSION['propel_nonce_scope'] ) )
		$_SESSION['propel_nonce_scope'] = wp_generate_password( 32, false );

	return $_SESSION['propel_nonce_scope'];
}

add_filter( 'nonce_user_logged_out', 'propel_nonce_session_scope', 10, 2 );

if ( defined( 'PROPELLER_PLUGIN_EXTEND_DIR' ) ) {
	if (file_exists( PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'custom-filters.php' ) )
		require_once( PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'custom-filters.php' );

	if (file_exists( PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'custom-shortcodes.php' ) )
		require_once( PROPELLER_PLUGIN_EXTEND_DIR . DIRECTORY_SEPARATOR . 'custom-shortcodes.php' );
}