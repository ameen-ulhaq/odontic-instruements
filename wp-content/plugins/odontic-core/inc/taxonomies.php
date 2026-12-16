<?php
defined( 'ABSPATH' ) || exit;
/**
 * Shop filter taxonomies: Product Type and Product Highlights.
 * Public product taxonomies are picked up by WooCommerce's Product Filter: Taxonomy block.
 */
add_action( 'init', function () {
	$common = array(
		'public'             => true,
		'publicly_queryable' => false,
		'hierarchical'       => false,
		'show_ui'            => true,
		'show_in_rest'       => true,
		'show_admin_column'  => true,
		'rewrite'            => false,
		'query_var'          => false,
	);
	register_taxonomy( 'odt_type', 'product', array_merge( $common, array(
		'labels' => array( 'name' => 'Product Type', 'singular_name' => 'Product Type' ),
	) ) );
	register_taxonomy( 'odt_highlight', 'product', array_merge( $common, array(
		'labels' => array( 'name' => 'Product Highlights', 'singular_name' => 'Highlight' ),
	) ) );
}, 5 );

/**
 * On Sale filter: restrict the shop and product category archives to products on sale.
 */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || empty( $_GET['on_sale'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
		return;
	}
	$ids = wc_get_product_ids_on_sale();
	$cur = (array) $q->get( 'post__in' );
	$q->set( 'post__in', $cur ? array_values( array_intersect( $cur, $ids ) ) ?: array( 0 ) : ( $ids ?: array( 0 ) ) );
} );

/**
 * Category tree filter: ?odt_cat=slug,slug. Several subcategories are OR'd; the group is
 * AND'd with price, type, highlights and On Sale because those are separate query parts.
 */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() || empty( $_GET['odt_cat'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	if ( ! ( $q->is_post_type_archive( 'product' ) || $q->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
		return;
	}
	$slugs = array_filter( array_map( 'sanitize_title', explode( ',', wp_unslash( $_GET['odt_cat'] ) ) ) ); // phpcs:ignore
	if ( ! $slugs ) {
		return;
	}
	$tax   = (array) $q->get( 'tax_query' );
	$tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'slug', 'terms' => $slugs, 'operator' => 'IN', 'include_children' => true );
	$q->set( 'tax_query', $tax );
} );

/**
 * Products list: give the Product Type / Highlights columns a real width. WooCommerce sizes the
 * built-in columns in a fixed-layout table, so unsized taxonomy columns collapse to a few pixels
 * and wrap their text one character per line.
 */
add_action( 'admin_head-edit.php', function () {
	$s = get_current_screen();
	if ( ! $s || 'edit-product' !== $s->id ) {
		return;
	}
	echo '<style>.wp-list-table.posts .column-taxonomy-odt_type,.wp-list-table.posts .column-taxonomy-odt_highlight{width:10%}.wp-list-table.posts .column-product_cat,.wp-list-table.posts .column-product_tag,.wp-list-table.posts .column-taxonomy-product_brand{width:9%}.wp-list-table.posts th,.wp-list-table.posts td{overflow-wrap:anywhere;word-break:normal}</style>';
} );
