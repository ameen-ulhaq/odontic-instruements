<?php
/**
 * Policy pages: give level 2 headings an anchor id so the contents block can link to them.
 */
add_filter( 'render_block_core/heading', function ( $html, $block ) {
	if ( ! is_page() || ( (int) ( $block['attrs']['level'] ?? 2 ) ) !== 2 || false !== strpos( $html, ' id=' ) ) {
		return $html;
	}
	$text = trim( wp_strip_all_tags( $html ) );
	return $text ? preg_replace( '/^<h2/', '<h2 id="' . esc_attr( sanitize_title( $text ) ) . '"', $html, 1 ) : $html;
}, 10, 2 );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_page_template( 'page-policy' ) || 'page-policy' === get_page_template_slug() ) {
		wp_enqueue_script( 'odontic-toc', get_theme_file_uri( 'assets/js/toc.js' ), array(), filemtime( get_theme_file_path( 'assets/js/toc.js' ) ), true );
	}
} );

/* Core hides the "modified" date while it equals the publish date. Policy pages always show it. */
add_filter( 'render_block_core/post-date', function ( $html, $block ) {
	if ( '' !== trim( $html ) || ( $block['attrs']['displayType'] ?? '' ) !== 'modified' ) {
		return $html;
	}
	$format = $block['attrs']['format'] ?? get_option( 'date_format' );
	return '<div class="wp-block-post-date"><time datetime="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . esc_html( get_the_modified_date( $format ) ) . '</time></div>';
}, 10, 2 );
