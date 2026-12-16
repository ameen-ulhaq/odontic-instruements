<?php
defined( 'ABSPATH' ) || exit;
/**
 * Currency symbols: USD "$", CAD "CA$", EUR "€".
 */
add_filter( 'woocommerce_currency_symbol', function ( $symbol, $currency ) {
	$map = array( 'USD' => '$', 'CAD' => 'CA$', 'EUR' => '€' );
	return isset( $map[ $currency ] ) ? $map[ $currency ] : $symbol;
}, 20, 2 );

/** Same symbols for plugins that read the full symbol list (YayCurrency does). */
add_filter( 'woocommerce_currency_symbols', function ( $symbols ) {
	return array_merge( $symbols, array( 'USD' => '$', 'CAD' => 'CA$', 'EUR' => '€' ) );
} );

/** Record the store (base) currency, the rate used and the base-currency total on every order, for reports and refunds. */
function odontic_record_fx( $order ) {
	$base = get_option( 'woocommerce_currency' );
	$cur  = $order->get_currency();
	$rate = 1.0;
	if ( $cur !== $base && class_exists( '\Yay_Currency\Helpers\YayCurrencyHelper' ) ) {
		$apply = \Yay_Currency\Helpers\YayCurrencyHelper::get_currency_by_currency_code( $cur );
		if ( $apply && ! empty( $apply['rate'] ) ) {
			$rate = (float) $apply['rate'];
		}
	}
	$order->update_meta_data( '_odt_base_currency', $base );
	$order->update_meta_data( '_odt_fx_rate', $rate );
	$order->update_meta_data( '_odt_base_total', wc_format_decimal( $rate ? (float) $order->get_total() / $rate : (float) $order->get_total(), 2 ) );
}
add_action( 'woocommerce_checkout_create_order', 'odontic_record_fx', 20 );
add_action( 'woocommerce_store_api_checkout_update_order_meta', 'odontic_record_fx', 20 );
