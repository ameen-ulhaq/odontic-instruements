<?php
/**
 * Idempotent site setup. Run with: wp eval-file scripts/lib/setup.php (via scripts/setup).
 *
 * Rules:
 *  - Create only what is missing. Never overwrite anything a client can edit.
 *  - Safe to run on every deploy, in every environment.
 *  - No sample data here (see scripts/seed) and no secrets.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$root = dirname( __DIR__ ) . '/';
$say  = function ( $m ) {
	WP_CLI::log( $m );
};

if ( ! function_exists( 'odontic_pdp_defaults' ) ) {
	WP_CLI::error( 'odontic-core is not active. Activate it first (scripts/setup does this).' );
}

/* 1. Taxonomies and their fixed terms are registered/created by odontic-core on init. Confirm. */
foreach ( array( 'odt_type', 'odt_highlight' ) as $tax ) {
	if ( ! taxonomy_exists( $tax ) ) {
		WP_CLI::error( "Taxonomy $tax is missing." );
	}
}

/* 2. Global product attributes (labels only; terms belong to products). */
$n = 0;
foreach ( json_decode( file_get_contents( $root . 'content/attributes.json' ), true ) as $a ) {
	if ( ! taxonomy_exists( wc_attribute_taxonomy_name( $a['slug'] ) ) && ! wc_attribute_taxonomy_id_by_name( $a['slug'] ) ) {
		$r = wc_create_attribute( array( 'name' => $a['name'], 'slug' => $a['slug'], 'type' => $a['type'], 'order_by' => $a['orderby'], 'has_archives' => (bool) $a['public'] ) );
		if ( is_wp_error( $r ) ) {
			WP_CLI::warning( 'Attribute ' . $a['slug'] . ': ' . $r->get_error_message() );
		} else {
			$n++;
		}
	}
}
$say( "attributes created: $n" );

/* 3. Category tree (parents come first in the file). Names/descriptions are never changed once the term exists. */
$n = 0;
foreach ( json_decode( file_get_contents( $root . 'content/categories.json' ), true ) as $c ) {
	if ( term_exists( $c['slug'], 'product_cat' ) ) {
		continue;
	}
	$parent = $c['parent'] ? (int) ( get_term_by( 'slug', $c['parent'], 'product_cat' )->term_id ?? 0 ) : 0;
	$r      = wp_insert_term( $c['name'], 'product_cat', array( 'slug' => $c['slug'], 'parent' => $parent, 'description' => $c['description'] ) );
	if ( is_wp_error( $r ) ) {
		WP_CLI::warning( 'Category ' . $c['slug'] . ': ' . $r->get_error_message() );
	} else {
		$n++;
	}
}
$say( "categories created: $n" );

/* 4. Options: only if the option is missing. */
$n = 0;
foreach ( array(
	'odontic_pdp'         => odontic_pdp_defaults(),
	'odontic_spec_groups' => odontic_spec_groups_default(),
) as $k => $v ) {
	if ( false === get_option( $k, false ) ) {
		add_option( $k, $v );
		$n++;
	}
}
$say( "options added: $n" );

/* 5. First-run store defaults. Applied once (marker option), so later changes in wp-admin stick. */
if ( false === get_option( 'odontic_setup_done', false ) ) {
	if ( ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
	}
	foreach ( array(
		'woocommerce_enable_myaccount_registration' => 'yes',
		'woocommerce_registration_generate_password' => 'yes',
		'woocommerce_enable_checkout_login_reminder' => 'yes',
		'woocommerce_enable_guest_checkout'          => 'yes',
		'woocommerce_enable_reviews'                 => 'yes',
		'woocommerce_calc_taxes'                     => 'no',
		'woocommerce_currency_pos'                   => 'left',
	) as $k => $v ) {
		update_option( $k, $v );
	}
	add_option( 'odontic_setup_done', gmdate( 'c' ) );
	$say( 'first-run defaults applied' );
}

/* 6. Pages: written once, then owned by the client (marker meta _odt_content_seeded). */
$tokens = array( '@@THEME@@' => untrailingslashit( get_template_directory_uri() ), '@@HOME@@' => untrailingslashit( home_url() ) );
$pages  = array(
	'about'                => array( 'About us', 'page-no-title', '' ),
	'contact'              => array( 'Contact us', 'page-no-title', '' ),
	'categories'           => array( 'Categories', 'page-no-title', 'Browse all categories and subcategories.' ),
	'privacy-policy'       => array( 'Privacy Policy', 'page-policy', 'How we collect, use and protect your information.' ),
	'terms-and-conditions' => array( 'Terms & Conditions', 'page-policy', 'The terms that apply when you browse and buy from our store.' ),
	'shipping-returns'     => array( 'Shipping & Returns', 'page-policy', 'How we ship your order and how returns and refunds work.' ),
	'cart'                 => array( 'Cart', 'page-cart', '' ),
	'checkout'             => array( 'Checkout', 'page-checkout', '' ),
);
foreach ( $pages as $slug => $p ) {
	$page = get_page_by_path( $slug );
	if ( $page && get_post_meta( $page->ID, '_odt_content_seeded', true ) ) {
		continue;
	}
	$html = strtr( file_get_contents( $root . 'content/pages/' . $slug . '.html' ), $tokens );
	$data = array( 'post_title' => $p[0], 'post_name' => $slug, 'post_type' => 'page', 'post_status' => 'publish', 'post_content' => wp_slash( $html ), 'post_excerpt' => $p[2] );
	if ( $page ) {
		$data['ID'] = $page->ID;
		$id         = wp_update_post( $data );
	} else {
		$id = wp_insert_post( $data );
	}
	update_post_meta( $id, '_wp_page_template', $p[1] );
	update_post_meta( $id, '_odt_content_seeded', 1 );
	$say( "page written: $slug ($id)" );
}
// WooCommerce creates Shop and My account; only attach the template when none is set.
$acct = (int) get_option( 'woocommerce_myaccount_page_id' );
if ( $acct && ! get_post_meta( $acct, '_wp_page_template', true ) ) {
	update_post_meta( $acct, '_wp_page_template', 'page-account' );
}

/* 7. "Shipping and returns (global)" synced pattern: create if missing, never overwrite. */
$exists = get_posts( array( 'post_type' => 'wp_block', 'name' => 'shipping-and-returns-global', 'post_status' => 'any', 'numberposts' => 1 ) );
if ( ! $exists ) {
	$id = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Shipping and returns (global)', 'post_name' => 'shipping-and-returns-global', 'post_content' => wp_slash( file_get_contents( $root . 'content/shipping-and-returns.html' ) ) ) );
	$say( "pattern created: shipping-and-returns-global ($id)" );
}

/* Flush rewrites last. */
flush_rewrite_rules( false );
$say( 'setup finished' );
