<?php
/**
 * Shared category data for the mega menu and the mobile drill-down.
 *
 * @package odontic
 */

function odontic_menu_tree() {
	$uncat = (int) get_option( 'default_product_cat' );
	$tops  = get_terms( array(
		'taxonomy'   => 'product_cat',
		'parent'     => 0,
		'hide_empty' => false,
		'exclude'    => array( $uncat ),
		'orderby'    => 'term_id',
	) );
	if ( is_wp_error( $tops ) ) {
		return array();
	}
	$tree = array();
	foreach ( $tops as $top ) {
		$kids = get_terms( array(
			'taxonomy'   => 'product_cat',
			'parent'     => $top->term_id,
			'hide_empty' => false,
			'orderby'    => 'term_id',
		) );
		$tree[] = array(
			'term' => $top,
			'kids' => is_wp_error( $kids ) ? array() : $kids,
		);
	}
	return $tree;
}

function odontic_term_thumb( $term, $size = 'woocommerce_thumbnail' ) {
	$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	return $id ? wp_get_attachment_image( $id, $size, false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '';
}

function odontic_chevron( $dir = 'right', $size = 18 ) {
	$path = 'left' === $dir ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6';
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $path . '"/></svg>';
}

/**
 * Full label for a top-level category in the mobile drawer ("Dental" -> "Dental Instruments").
 */
function odontic_full_label( $term ) {
	return 'dental' === $term->slug ? 'Dental Instruments' : html_entity_decode( $term->name );
}
