<?php
/**
 * Odontic theme functions.
 *
 * @package odontic
 */

require_once get_theme_file_path( 'inc/fallbacks.php' );
require_once get_theme_file_path( 'inc/menu-data.php' );
require_once get_theme_file_path( 'inc/card-filters.php' );
require_once get_theme_file_path( 'inc/card.php' );
require_once get_theme_file_path( 'inc/product-page.php' );
require_once get_theme_file_path( 'inc/policy.php' );
require_once get_theme_file_path( 'inc/shopflow.php' );
require_once get_theme_file_path( 'inc/account.php' );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style(
		'odontic-style',
		get_parent_theme_file_uri( 'style.css' ),
		array(),
		filemtime( get_theme_file_path( 'style.css' ) )
	);
} );

add_action( 'after_setup_theme', function () {
	add_editor_style( 'style.css' );
	add_editor_style( 'assets/css/editor.css' ); // editor-only fixes (logo size, shortcode label, block placeholders)
} );

// Client-side placeholders for the server-rendered blocks (editor only). Registered before the blocks.
add_action( 'init', function () {
	wp_register_script(
		'odontic-editor-blocks',
		get_theme_file_uri( 'assets/js/editor-blocks.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor' ),
		filemtime( get_theme_file_path( 'assets/js/editor-blocks.js' ) ),
		true
	);
}, 5 );

// Custom part 1: mega menu.
add_action( 'init', function () {
	register_block_type( get_theme_file_path( 'blocks/mega-menu' ) );
	register_block_type( get_theme_file_path( 'blocks/mobile-menu' ) );
	register_block_type( get_theme_file_path( 'blocks/on-sale-filter' ) );
	register_block_type( get_theme_file_path( 'blocks/category-tree' ) );
	register_block_type( get_theme_file_path( 'blocks/category-directory' ) );
	register_block_type( get_theme_file_path( 'blocks/rating-summary' ) );
	register_block_type( get_theme_file_path( 'blocks/policy-toc' ) );
	register_block_type( get_theme_file_path( 'blocks/product-page' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
		wp_enqueue_script( 'odontic-listbox', get_theme_file_uri( 'assets/js/listbox.js' ), array(), wp_get_theme()->get( 'Version' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_script( 'odontic-filter-sheet', get_theme_file_uri( 'assets/js/filter-sheet.js' ), array(), wp_get_theme()->get( 'Version' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$v = (string) filemtime( get_theme_file_path( 'assets/js/pdp.js' ) );
		wp_enqueue_script( 'odontic-pdp', get_theme_file_uri( 'assets/js/pdp.js' ), array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_script( 'odontic-pdp-ui', get_theme_file_uri( 'assets/js/pdp-ui.js' ), array( 'odontic-pdp' ), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
} );

/* Font loading: preload the variable font and give the swap a metric-matched fallback so text does not reflow. */
add_action( 'wp_head', function () {
	echo '<link rel="preload" href="' . esc_url( get_theme_file_uri( 'assets/fonts/Montserrat-Variable.woff2' ) ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<style id="odontic-font-fallback">/* measured with fontTools from Montserrat-Variable.woff2 vs Arial / Arial Bold over the home page text */@font-face{font-family:"Montserrat Fallback";src:local("Arial");font-weight:100 599;size-adjust:112.5%;ascent-override:86%;descent-override:22.3%;line-gap-override:0%}@font-face{font-family:"Montserrat Fallback";src:local("Arial Bold"),local("Arial-BoldMT");font-weight:600 900;size-adjust:110.5%;ascent-override:87.6%;descent-override:22.7%;line-gap-override:0%}</style>' . "\n";
}, 1 );
