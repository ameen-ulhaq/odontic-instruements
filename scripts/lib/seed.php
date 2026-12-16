<?php
/**
 * Sample products and dev data. NEVER for production. Every record carries _dev_sample=1.
 * wp eval-file scripts/lib/seed.php [purge]   (via scripts/seed)
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to run: WP_ENVIRONMENT_TYPE is production.' );
}
if ( ! function_exists( 'odontic_pdp_defaults' ) || ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'Activate WooCommerce and odontic-core first.' );
}
$purge = isset( $args[0] ) && 'purge' === $args[0];

/* ---------- purge: remove everything flagged _dev_sample ---------- */
if ( $purge ) {
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key='_dev_sample'" ); // phpcs:ignore
	foreach ( $ids as $id ) {
		$t = get_post_type( $id );
		if ( 'product' === $t ) {
			$p = wc_get_product( $id );
			if ( $p && $p->is_type( 'variable' ) ) {
				foreach ( $p->get_children() as $c ) {
					wp_delete_post( $c, true );
				}
			}
		}
		if ( $t ) {
			wp_delete_post( $id, true );
		}
	}
	foreach ( $wpdb->get_col( "SELECT DISTINCT comment_id FROM {$wpdb->commentmeta} WHERE meta_key='_dev_sample'" ) as $cid ) { // phpcs:ignore
		wp_delete_comment( $cid, true );
	}
	WP_CLI::success( 'Purged ' . count( $ids ) . ' sample posts.' );
	return;
}

/* ---------- seed ---------- */
update_option( 'woocommerce_coming_soon', 'no' ); // dev/staging only: show the storefront to test it (setup never changes this)
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

if ( get_posts( array( 'post_type' => 'product', 'meta_key' => '_dev_sample', 'numberposts' => 1, 'fields' => 'ids' ) ) ) { // phpcs:ignore
	WP_CLI::success( 'Sample products already exist. Run "scripts/seed purge" first to rebuild.' );
	return;
}

$img = function ( $file, $parent ) {
	$src = get_theme_file_path( 'assets/img/' . $file );
	$tmp = wp_tempnam( $src );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $file, 'tmp_name' => $tmp ), $parent );
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	update_post_meta( $id, '_dev_sample', 1 );
	return $id;
};
$cat = function ( $slug ) {
	$t = get_term_by( 'slug', $slug, 'product_cat' );
	return $t ? array( (int) $t->term_id ) : array();
};
$simple = function ( $name, $sku, $price, $slug, $extra = array() ) use ( $img, $cat ) {
	$p = new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_sku( $sku );
	$p->set_regular_price( $price );
	$p->set_category_ids( $cat( $slug ) );
	$p->set_manage_stock( false );
	$p->set_stock_status( $extra['stock'] ?? 'instock' );
	if ( isset( $extra['sale'] ) ) {
		$p->set_sale_price( $extra['sale'] );
	}
	$id = $p->save();
	update_post_meta( $id, '_dev_sample', 1 );
	$p->set_image_id( $img( 'product-forceps.jpg', $id ) );
	$p->save();
	update_post_meta( $id, '_odt_condition', 'New' );
	update_post_meta( $id, '_dev_sample', 1 );
	odontic_sync_multibuy_meta( $id );
	return $id;
};

/* Flagship variable product: pa_instrument variations. */
$sets = array( array( 'Upper universal', 'upper-universal', 34.5, 'UU' ), array( 'Upper molar, left', 'upper-molar-left', 36, 'UML' ), array( 'Upper molar, right', 'upper-molar-right', 36, 'UMR' ) );
$attr = new WC_Product_Attribute();
$attr->set_id( wc_attribute_taxonomy_id_by_name( 'instrument' ) );
$attr->set_name( 'pa_instrument' );
$tids = array();
foreach ( $sets as $s ) {
	$e      = term_exists( $s[1], 'pa_instrument' ) ?: wp_insert_term( $s[0], 'pa_instrument', array( 'slug' => $s[1] ) );
	$tids[] = (int) ( is_array( $e ) ? $e['term_id'] : $e );
}
$attr->set_options( $tids );
$attr->set_visible( true );
$attr->set_variation( true );
$v = new WC_Product_Variable();
$v->set_name( 'Extraction Forceps' );
$v->set_sku( 'ODX-EXF' );
$v->set_attributes( array( $attr ) );
$v->set_default_attributes( array( 'pa_instrument' => 'upper-universal' ) );
$v->set_category_ids( $cat( 'extraction-instruments' ) );
$pid = $v->save();
update_post_meta( $pid, '_dev_sample', 1 ); // flag first so a failed run is still purgeable
$v->set_image_id( $img( 'product-forceps.jpg', $pid ) );
$v->save();
foreach ( $sets as $s ) {
	$var = new WC_Product_Variation();
	$var->set_parent_id( $pid );
	$var->set_attributes( array( 'pa_instrument' => $s[1] ) );
	$var->set_regular_price( $s[2] );
	$var->set_sku( 'ODX-EXF-' . $s[3] );
	$var->set_manage_stock( false );
	$var->set_stock_status( 'instock' );
	$vid = $var->save();
	update_post_meta( $vid, '_dev_sample', 1 );
}
WC_Product_Variable::sync( $pid );
update_post_meta( $pid, '_odt_condition', 'New' );
update_post_meta( $pid, '_dev_sample', 1 );
odontic_sync_multibuy_meta( $pid );

$simple( 'Mouth Mirror Handle', 'ODX-MMH', 12, 'diagnostic-instruments' );
$simple( 'Periodontal Scaler Set', 'ODX-PSS', 48, 'periodontal-instruments', array( 'sale' => 39 ) );
$simple( 'Endodontic File Organiser', 'ODX-EFO', 22, 'endodontic-instruments', array( 'stock' => 'outofstock' ) );
$simple( 'Orthodontic Pliers', 'ODX-OPL', 64, 'orthodontic-instruments' );

/* A few reviews on the flagship. */
foreach ( array( array( 5, 'Solid and well balanced.' ), array( 4, 'Good grip, arrived well packed.' ), array( 5, 'Exactly as described.' ) ) as $i => $r ) {
	$cid = wp_insert_comment( array( 'comment_post_ID' => $pid, 'comment_author' => 'Sample reviewer ' . ( $i + 1 ), 'comment_author_email' => 'reviewer' . ( $i + 1 ) . '@example.invalid', 'comment_content' => $r[1], 'comment_type' => 'review', 'comment_approved' => 1 ) );
	add_comment_meta( $cid, 'rating', $r[0] );
	add_comment_meta( $cid, '_dev_sample', 1 );
}
wc_delete_product_transients( $pid );
WC_Comments::get_rating_counts_for_product( wc_get_product( $pid ) );
WP_CLI::success( 'Sample data created (flagged _dev_sample).' );
