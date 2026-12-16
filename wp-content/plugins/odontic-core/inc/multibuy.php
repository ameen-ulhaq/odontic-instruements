<?php
defined( 'ABSPATH' ) || exit;
/**
 * Multi-buy: tier pick across all instruments of one parent product.
 * unit = round( price x (1 - pct/100), 2 ); line total = unit x qty.
 * The discounted price is set on the cart-item product object only (never saved to the product).
 *
 * @package odontic-core
 */

/** Percent for $qty from a tiers array (qty => pct). */
function odontic_tier_pct( $tiers, $qty ) {
	$pct = 0;
	foreach ( $tiers as $n => $p ) {
		if ( $qty >= $n ) {
			$pct = $p;
		}
	}
	return (float) $pct;
}

function odontic_round_unit( $price, $pct ) {
	// Integer minor units, mirrored exactly by pdp.js (api.unit).
	$f = pow( 10, wc_get_price_decimals() );
	return round( round( (float) $price * $f ) * ( 1000 - round( $pct * 10 ) ) / 1000 + 1e-9 ) / $f;
}

add_action( 'woocommerce_before_calculate_totals', function ( $cart ) {
	if ( is_admin() && ! wp_doing_ajax() ) {
		return;
	}
	$qty = array();
	foreach ( $cart->get_cart() as $key => $item ) {
		$pid         = $item['data']->is_type( 'variation' ) ? $item['data']->get_parent_id() : $item['data']->get_id();
		$qty[ $pid ] = ( $qty[ $pid ] ?? 0 ) + (int) $item['quantity'];
	}
	$apply_sale = (int) odontic_pdp_opt( 'apply_sale' );
	foreach ( $cart->get_cart() as $key => $item ) {
		$prod = $item['data'];
		$pid  = $prod->is_type( 'variation' ) ? $prod->get_parent_id() : $prod->get_id();
		$pct  = odontic_tier_pct( odontic_product_tiers( $pid ), $qty[ $pid ] );
		if ( $pct > 0 && ! $apply_sale && $prod->is_on_sale() ) {
			$pct = 0;
		}
		$cart->cart_contents[ $key ]['odt_multibuy'] = $pct;
		if ( $pct > 0 ) {
			// Always start from a fresh product so repeated calculations never discount twice.
			$fresh = wc_get_product( $prod->get_id() );
			$base  = (float) ( $fresh ? $fresh->get_price() : $prod->get_price() );
			$prod->set_price( odontic_round_unit( $base, $pct ) );
			$prod->update_meta_data( '_odt_final', 1 ); // in memory only; tells YayCurrency the price is already converted.
		}
	}
}, 9999 );

/** Label in cart, mini cart and checkout (Cart/Checkout blocks show item data). */
add_filter( 'woocommerce_get_item_data', function ( $data, $item ) {
	if ( ! empty( $item['odt_multibuy'] ) ) {
		$data[] = array( 'key' => 'Multi-buy', 'value' => rtrim( rtrim( number_format( (float) $item['odt_multibuy'], 1 ), '0' ), '.' ) . '%' );
	}
	return $data;
}, 10, 2 );

add_action( 'woocommerce_checkout_create_order_line_item', function ( $order_item, $key, $values ) {
	if ( ! empty( $values['odt_multibuy'] ) ) {
		$order_item->add_meta_data( 'Multi-buy', rtrim( rtrim( number_format( (float) $values['odt_multibuy'], 1 ), '0' ), '.' ) . '%', true );
		$order_item->add_meta_data( '_odt_multibuy_pct', (float) $values['odt_multibuy'], true );
	}
}, 10, 3 );

/** Store API (Cart/Checkout blocks) builds items from the same cart, so prices already agree. */

/** The discounted unit price is computed from the already-converted price; stop YayCurrency converting it a second time. */
add_filter( 'yay_currency_is_original_product_price', function ( $flag, $price, $product ) {
	return ( $product instanceof WC_Product && $product->get_meta( '_odt_final' ) ) ? true : $flag;
}, 50, 3 );

/** Keep the internal percentage key out of the admin order screen (the readable "Multi-buy" label stays). */
add_filter( 'woocommerce_hidden_order_itemmeta', function ( $keys ) {
	$keys[] = '_odt_multibuy_pct';
	return $keys;
} );
