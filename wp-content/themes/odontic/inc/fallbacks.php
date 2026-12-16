<?php
/**
 * Safe fallbacks so the theme never fatals when the odontic-core plugin is inactive,
 * plus an admin notice. Every function here is defined by the plugin when it is active.
 *
 * @package odontic
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ODT_SOLD_MIN' ) ) {
	define( 'ODT_SOLD_MIN', 50 );
}
if ( ! function_exists( 'odontic_pdp_opt' ) ) {
	function odontic_pdp_opt( $key ) {
		return '';
	}
}
if ( ! function_exists( 'odontic_product_tiers' ) ) {
	function odontic_product_tiers( $product_id ) {
		return array();
	}
}
if ( ! function_exists( 'odontic_spec_groups' ) ) {
	function odontic_spec_groups() {
		return array();
	}
}
if ( ! function_exists( 'odontic_spec_group_names' ) ) {
	function odontic_spec_group_names() {
		return array();
	}
}
if ( ! function_exists( 'odontic_related_ids' ) ) {
	function odontic_related_ids( $product ) {
		return array();
	}
}
if ( ! function_exists( 'odontic_cat_path' ) ) {
	function odontic_cat_path( $product_id ) {
		return array();
	}
}

add_action( 'admin_notices', function () {
	if ( defined( 'ODONTIC_CORE_VERSION' ) || ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>Odontic theme:</strong> the <em>Odontic Core</em> plugin is not active. Multi-buy, product filters, order currency data and the product page settings are off until it is activated.</p></div>';
} );

/* The header and mobile menu print [yaycurrency-switcher]. Without YayCurrency, print nothing instead of the raw tag. */
add_action( 'init', function () {
	if ( ! shortcode_exists( 'yaycurrency-switcher' ) ) {
		add_shortcode( 'yaycurrency-switcher', '__return_empty_string' );
	}
}, 99 );
