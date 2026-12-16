<?php
defined( 'ABSPATH' ) || exit;
/**
 * Rules for the odt_highlight and odt_type terms (no manual tagging).
 *
 * - new-arrival : published within ODT_NEW_DAYS days.
 * - best-seller : top ODT_BEST_TOP products by _total_sales (above 0), plus any
 *                 product with the "Always show as Best seller" box ticked.
 * - odt_type    : a product in a "Kits & Sets" category is "set"; everything else
 *                 is "single-piece" unless it already has "set". "wholesale-available"
 *                 is never touched here, it is set per product.
 * The badge on cards and the Shop filter both read these terms.
 *
 * @package odontic-core
 */

// Change these two numbers to change the rules.
if ( ! defined( 'ODT_NEW_DAYS' ) ) {
	define( 'ODT_NEW_DAYS', 30 );
}
if ( ! defined( 'ODT_BEST_TOP' ) ) {
	define( 'ODT_BEST_TOP', 20 );
}

add_action( 'init', function () {
	foreach ( array(
		array( 'odt_highlight', 'new-arrival', 'New Arrivals' ),
		array( 'odt_highlight', 'best-seller', 'Best Sellers' ),
		array( 'odt_type', 'single-piece', 'Single Piece' ),
		array( 'odt_type', 'set', 'Set' ),
		array( 'odt_type', 'wholesale-available', 'Wholesale Available' ),
	) as $t ) {
		if ( ! term_exists( $t[1], $t[0] ) ) {
			wp_insert_term( $t[2], $t[0], array( 'slug' => $t[1] ) );
		}
	}
}, 20 );

/** Sync one product (or all when no id is given). */
function odontic_sync_highlights( $only_id = 0 ) {
	$cutoff = gmdate( 'Y-m-d H:i:s', time() - ODT_NEW_DAYS * DAY_IN_SECONDS );
	$ids    = $only_id ? array( (int) $only_id ) : get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	// Top sellers across the whole catalogue.
	$top = get_posts( array(
		'post_type'      => 'product',
		'post_status'    => 'publish',
		'posts_per_page' => ODT_BEST_TOP,
		'fields'         => 'ids',
		'meta_key'       => 'total_sales',
		'orderby'        => 'meta_value_num',
		'order'          => 'DESC',
		'meta_query'     => array( array( 'key' => 'total_sales', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ) ),
	) );

	foreach ( $ids as $id ) {
		if ( get_post_status( $id ) !== 'publish' ) {
			continue;
		}
		$date = get_post_field( 'post_date_gmt', $id );
		$new  = $date && $date >= $cutoff;
		$best = in_array( $id, $top, true ) || '1' === (string) get_post_meta( $id, '_odt_best_seller_force', true );
		odontic_toggle_term( $id, 'new-arrival', 'odt_highlight', $new );
		odontic_toggle_term( $id, 'best-seller', 'odt_highlight', $best );
		odontic_sync_type( $id );
	}
}

function odontic_toggle_term( $id, $slug, $tax, $on ) {
	$has = has_term( $slug, $tax, $id );
	if ( $on && ! $has ) {
		wp_set_object_terms( $id, $slug, $tax, true );
	} elseif ( ! $on && $has ) {
		wp_remove_object_terms( $id, $slug, $tax );
	}
}

function odontic_sync_type( $id ) {
	$in_kit = false;
	foreach ( (array) wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'slugs' ) ) as $slug ) {
		if ( preg_match( '/kits-sets$/', $slug ) ) {
			$in_kit = true;
		}
	}
	$has_set = has_term( 'set', 'odt_type', $id );
	if ( $in_kit ) {
		odontic_toggle_term( $id, 'set', 'odt_type', true );
		odontic_toggle_term( $id, 'single-piece', 'odt_type', false );
	} elseif ( $has_set ) {
		odontic_toggle_term( $id, 'single-piece', 'odt_type', false );
	} else {
		odontic_toggle_term( $id, 'single-piece', 'odt_type', true );
	}
}

// On product save (runs after meta is saved), and every day.
add_action( 'woocommerce_update_product', 'odontic_sync_highlights_one', 30 );
add_action( 'woocommerce_new_product', 'odontic_sync_highlights_one', 30 );
function odontic_sync_highlights_one( $id ) {
	static $busy = false;
	if ( $busy ) {
		return;
	}
	$busy = true;
	odontic_sync_highlights( $id );
	$busy = false;
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'odontic_daily_highlights' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'odontic_daily_highlights' );
	}
} );
add_action( 'odontic_daily_highlights', 'odontic_sync_highlights' );

// After an order is paid, sales change: refresh the top list.
add_action( 'woocommerce_order_status_completed', function () {
	odontic_sync_highlights();
} );

/** Product edit screen: override checkbox and multi-buy percentage. */
add_action( 'woocommerce_product_options_general_product_data', function () {
	echo '<div class="options_group">';
	woocommerce_wp_checkbox( array(
		'id'          => '_odt_best_seller_force',
		'label'       => __( 'Best seller', 'odontic-core' ),
		'description' => __( 'Always show as Best seller (otherwise the top sellers are picked automatically).', 'odontic-core' ),
	) );
	woocommerce_wp_text_input( array(
		'id'                => '_odt_multibuy_max_pct',
		'label'             => __( 'Multi-buy saving (%)', 'odontic-core' ),
		'description'       => __( 'Shown on cards as "Save up to X% with multi-buy". Leave empty or 0 to hide.', 'odontic-core' ),
		'desc_tip'          => true,
		'type'              => 'number',
		'custom_attributes' => array( 'min' => '0', 'max' => '100', 'step' => '0.5' ),
	) );
	echo '</div>';
} );

add_action( 'woocommerce_process_product_meta', function ( $id ) {
	// phpcs:disable WordPress.Security.NonceVerification
	update_post_meta( $id, '_odt_best_seller_force', isset( $_POST['_odt_best_seller_force'] ) ? '1' : '' );
	$pct = isset( $_POST['_odt_multibuy_max_pct'] ) ? (float) wp_unslash( $_POST['_odt_multibuy_max_pct'] ) : 0;
	update_post_meta( $id, '_odt_multibuy_max_pct', $pct > 0 ? $pct : '' );
	// phpcs:enable
} );
