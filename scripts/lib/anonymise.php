<?php
/**
 * Anonymise a COPY of production data. Refuses to run on production.
 * wp eval-file scripts/lib/anonymise.php [dry-run]   (via scripts/anonymise)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to run: WP_ENVIRONMENT_TYPE is production.' );
}
if ( isset( $args[0] ) && 'dry-run' === $args[0] ) {
	$u = count( get_users( array( 'role__not_in' => array( 'administrator' ), 'fields' => 'ID' ) ) );
	$o = count( wc_get_orders( array( 'limit' => -1, 'type' => 'shop_order', 'return' => 'ids' ) ) );
	WP_CLI::success( "Dry run: would anonymise $u users and $o orders. Nothing changed." );
	return;
}
$n = 0;
// Customers (keep administrators).
foreach ( get_users( array( "role__not_in" => array( "administrator" ) ) ) as $u ) {
	wp_update_user( array( "ID" => $u->ID, "user_email" => "user" . $u->ID . "@example.invalid", "first_name" => "Customer", "last_name" => (string) $u->ID, "display_name" => "Customer " . $u->ID ) );
	foreach ( array( "billing_first_name", "billing_last_name", "billing_company", "billing_address_1", "billing_address_2", "billing_phone", "billing_email", "shipping_first_name", "shipping_last_name", "shipping_company", "shipping_address_1", "shipping_address_2", "shipping_phone" ) as $k ) {
		delete_user_meta( $u->ID, $k );
	}
	$n++;
}
// Orders (HPOS or posts).
foreach ( wc_get_orders( array( "limit" => -1, "type" => "shop_order", "return" => "ids" ) ) as $oid ) {
	$o = wc_get_order( $oid );
	foreach ( array( "billing", "shipping" ) as $t ) {
		foreach ( array( "first_name" => "Customer", "last_name" => "#" . $oid, "company" => "", "address_1" => "1 Test Street", "address_2" => "", "phone" => "" ) as $f => $v ) {
			if ( is_callable( array( $o, "set_{$t}_{$f}" ) ) ) {
				$o->{"set_{$t}_{$f}"}( $v );
			}
		}
	}
	$o->set_billing_email( "order" . $oid . "@example.invalid" );
	$o->set_customer_note( "" );
	$o->set_customer_ip_address( "0.0.0.0" );
	$o->save();
	foreach ( wc_get_order_notes( array( "order_id" => $oid ) ) as $note ) {
		wc_delete_order_note( $note->id );
	}
}
// Comments and reviews.
global $wpdb;
$wpdb->query( "UPDATE {$wpdb->comments} SET comment_author_email = CONCAT('c', comment_ID, '@example.invalid'), comment_author_IP = '0.0.0.0'" ); // phpcs:ignore
// Gateways and mail must not work on copies.
foreach ( array( "woocommerce_stripe_settings", "woocommerce_ppcp-gateway_settings", "woocommerce_ppcp-data-common" ) as $opt ) {
	delete_option( $opt );
}
update_option( "blog_public", 0 );
echo "anonymised $n users\n";
