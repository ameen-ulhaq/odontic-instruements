<?php
/**
 * Staging protection. The auth gate is active ONLY when wp_get_environment_type() is "staging".
 *
 * - Every non-production environment sends "X-Robots-Tag: noindex, nofollow".
 * - On staging, if ODONTIC_STAGING_USER and ODONTIC_STAGING_PASS_HASH are defined in wp-config.php,
 *   the whole site asks for HTTP basic auth. The hash is a WordPress password hash (wp_hash_password).
 *   scripts/staging-lock writes these constants from environment variables; nothing is stored in git.
 * - Production never runs the auth gate, whatever is defined.
 *
 * Exempt from the gate (so staging keeps working): WP-CLI, cron, and payment webhooks (wc-api).
 *
 * @package odontic-core
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'send_headers',
	function () {
		if ( 'production' !== wp_get_environment_type() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}
);

/**
 * Whether the basic auth gate applies to this request.
 *
 * @return bool
 */
function odontic_staging_gate_active() {
	if ( 'staging' !== wp_get_environment_type() ) {
		return false;
	}
	if ( ! defined( 'ODONTIC_STAGING_USER' ) || ! defined( 'ODONTIC_STAGING_PASS_HASH' ) ) {
		return false;
	}
	if ( ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron() ) {
		return false;
	}
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore
	if ( false !== strpos( $uri, 'wc-api' ) || false !== strpos( $uri, 'wp-cron.php' ) ) {
		return false;
	}
	return true;
}

add_action(
	'plugins_loaded',
	function () {
		if ( ! odontic_staging_gate_active() ) {
			return;
		}
		$user = isset( $_SERVER['PHP_AUTH_USER'] ) ? (string) $_SERVER['PHP_AUTH_USER'] : ''; // phpcs:ignore
		$pass = isset( $_SERVER['PHP_AUTH_PW'] ) ? (string) $_SERVER['PHP_AUTH_PW'] : ''; // phpcs:ignore
		if ( '' === $user && ! empty( $_SERVER['HTTP_AUTHORIZATION'] ) && 0 === stripos( $_SERVER['HTTP_AUTHORIZATION'], 'basic ' ) ) { // phpcs:ignore
			$decoded = explode( ':', (string) base64_decode( substr( $_SERVER['HTTP_AUTHORIZATION'], 6 ) ), 2 ); // phpcs:ignore
			$user    = $decoded[0];
			$pass    = isset( $decoded[1] ) ? $decoded[1] : '';
		}
		if ( hash_equals( (string) ODONTIC_STAGING_USER, $user ) && '' !== $pass && wp_check_password( $pass, ODONTIC_STAGING_PASS_HASH ) ) {
			return;
		}
		header( 'WWW-Authenticate: Basic realm="Staging", charset="UTF-8"' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		status_header( 401 );
		echo 'Authentication required.';
		exit;
	},
	1
);
