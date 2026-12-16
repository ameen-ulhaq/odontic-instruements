<?php
/**
 * Plugin Name: Odontic Core
 * Description: Store logic for the Odontic theme: multi-buy pricing, order currency meta, product type and highlight taxonomies, product page settings, related products.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: odontic-core
 *
 * @package odontic-core
 */

defined( 'ABSPATH' ) || exit;

define( 'ODONTIC_CORE_VERSION', '1.0.0' );

// Same load order the theme used before the move.
foreach ( array( 'taxonomies', 'highlights', 'pdp-settings', 'multibuy', 'currency', 'catalog-data', 'staging', 'newsletter' ) as $odontic_core_file ) {
	require_once __DIR__ . '/inc/' . $odontic_core_file . '.php';
}
unset( $odontic_core_file );
