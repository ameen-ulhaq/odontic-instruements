<?php
/**
 * Catalogue data helpers: category path, related products, review title meta.
 *
 * @package odontic-core
 */

defined( 'ABSPATH' ) || exit;

function odontic_cat_path( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return array();
	}
	$best = null;
	$bd   = -1;
	foreach ( $terms as $t ) {
		$d = count( get_ancestors( $t->term_id, 'product_cat' ) );
		if ( $d > $bd && 'uncategorized' !== $t->slug ) {
			$best = $t;
			$bd   = $d;
		}
	}
	if ( ! $best ) {
		return array();
	}
	$out = array();
	foreach ( array_reverse( get_ancestors( $best->term_id, 'product_cat' ) ) as $a ) {
		$out[] = get_term( $a, 'product_cat' );
	}
	$out[] = $best;
	return $out;
}

/**
 * Related products, deterministic and cached: same subcategory first, then the same top-level category,
 * then store-wide bestsellers. Each tier is ordered by sales (popularity), then ID. No randomness.
 * Cached per product in a transient; WooCommerce bumps the "product_query" version when products change.
 */
function odontic_related_ids( $product ) {
	$pid   = $product->get_id();
	$ver   = class_exists( 'WC_Cache_Helper' ) ? WC_Cache_Helper::get_transient_version( 'product_query' ) : '1';
	$key   = 'odt_rel_' . $pid . '_' . $ver;
	$saved = get_transient( $key );
	if ( is_array( $saved ) ) {
		return $saved;
	}
	$ids  = array();
	$path = odontic_cat_path( $pid );
	$tiers = array();
	if ( $path ) {
		$tiers[] = end( $path )->slug;
		if ( count( $path ) > 1 ) {
			$tiers[] = $path[0]->slug;
		}
	}
	$tiers[] = ''; // bestsellers
	foreach ( $tiers as $slug ) {
		if ( count( $ids ) >= 4 ) {
			break;
		}
		$args = array( 'limit' => 4 - count( $ids ), 'return' => 'ids', 'status' => 'publish', 'visibility' => 'catalog', 'orderby' => 'popularity', 'order' => 'DESC', 'exclude' => array_merge( $ids, array( $pid ) ) );
		if ( $slug ) {
			$args['category'] = array( $slug );
		}
		$ids = array_merge( $ids, array_map( 'intval', wc_get_products( $args ) ) );
	}
	$ids = array_slice( $ids, 0, 4 );
	set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
	return $ids;
}

add_action( 'comment_post', static function ( $cid ) {
	if ( ! empty( $_POST['odt_review_title'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		add_comment_meta( $cid, 'odt_review_title', sanitize_text_field( wp_unslash( $_POST['odt_review_title'] ) ), true ); // phpcs:ignore WordPress.Security.NonceVerification
	}
} );
