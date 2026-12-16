<?php
/**
 * The one shared product card (Shop, category archives, search, Home).
 *
 * odontic_card_markup() is echoed by patterns/shop.php and patterns/home.php
 * inside a woocommerce/product-template, so the markup lives in one place.
 * The render filters below add the pieces blocks cannot: one badge, the
 * "Parent · Subcategory" line, the "$X to $Y" range and the multi-buy line.
 *
 * @package odontic
 */

function odontic_card_markup() {
	return '<!-- wp:group {"className":"odt-card","layout":{"type":"default"}} -->
<div class="wp-block-group odt-card"><!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"thumbnail","aspectRatio":"1/1"} /-->

<!-- wp:group {"className":"odt-card__body","layout":{"type":"default"}} -->
<div class="wp-block-group odt-card__body"><!-- wp:post-terms {"term":"product_cat","separator":" · ","className":"odt-card__cat","fontSize":"x-small"} /-->

<!-- wp:post-title {"level":3,"isLink":true,"className":"odt-card__title","fontSize":"medium","__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->

<!-- wp:woocommerce/product-rating {"className":"odt-card__rating"} /-->

<!-- wp:woocommerce/product-price {"textColor":"blue","fontSize":"large","className":"odt-card__price"} /-->

<!-- wp:woocommerce/product-button {"fontSize":"x-small","className":"odt-card__btn"} /--></div>
<!-- /wp:group --></div>
<!-- /wp:group -->';
}

/**
 * Category line: top-level category, then the deepest category.
 */
function odontic_card_cat_line( $product_id ) {
	$term = odontic_card_term( $product_id );
	if ( ! $term ) {
		return '';
	}
	$parts = array();
	$anc   = array_reverse( get_ancestors( $term->term_id, 'product_cat' ) );
	foreach ( $anc as $aid ) {
		$a = get_term( $aid, 'product_cat' );
		if ( $a && ! is_wp_error( $a ) ) {
			$parts[] = '<a href="' . esc_url( get_term_link( $a ) ) . '" rel="tag">' . esc_html( $a->name ) . '</a>';
		}
	}
	$parts[] = '<a href="' . esc_url( get_term_link( $term ) ) . '" rel="tag">' . esc_html( $term->name ) . '</a>';
	return '<div class="taxonomy-product_cat odt-card__cat wp-block-post-terms">' . implode( '<span class="wp-block-post-terms__separator"> · </span>', $parts ) . '</div>';
}

/**
 * One badge at most. Precedence: Sale, then Best seller, then New.
 * Both highlight badges read the same odt_highlight terms the Shop filter uses.
 */
function odontic_card_badge( $product_id ) {
	$p = wc_get_product( $product_id );
	if ( $p && $p->is_on_sale() ) {
		return array( 'sale', __( 'Sale', 'odontic' ) );
	}
	if ( has_term( 'best-seller', 'odt_highlight', $product_id ) ) {
		return array( 'best', __( 'Best seller', 'odontic' ) );
	}
	if ( has_term( 'new-arrival', 'odt_highlight', $product_id ) ) {
		return array( 'new', __( 'New', 'odontic' ) );
	}
	return null;
}

add_filter( 'render_block', function ( $html, $block, $instance ) {
	$name = $block['blockName'] ?? '';
	$id   = (int) ( $instance->context['postId'] ?? 0 );
	if ( ! $id ) {
		return $html;
	}
	$class = (string) ( $block['attrs']['className'] ?? '' );

	if ( 'core/post-terms' === $name && false !== strpos( $class, 'odt-card__cat' ) ) {
		return odontic_card_cat_line( $id );
	}

	if ( 'woocommerce/product-image' === $name && ( ! is_singular( 'product' ) || ! empty( $instance->context['query'] ) ) ) {
		$badge = odontic_card_badge( $id );
		if ( $badge ) {
			$span = '<span class="odt-badge odt-badge--' . $badge[0] . '">' . esc_html( $badge[1] ) . '</span>';
			$html = preg_replace( '#(<div[^>]*class="[^"]*wc-block-components-product-image[^"]*"[^>]*>)#', '$1' . $span, $html, 1 );
		}
		return $html;
	}

	if ( 'woocommerce/product-rating' === $name && false !== strpos( $class, 'odt-card__rating' ) ) {
		$p = wc_get_product( $id );
		$n = $p ? (int) $p->get_review_count() : 0;
		if ( $n < 1 ) {
			return '';
		}
		return preg_replace( '#</div>\s*$#', '<span class="odt-rating-count">(' . $n . ')</span></div>', trim( $html ), 1 );
	}

	if ( 'woocommerce/product-price' === $name && false !== strpos( $class, 'odt-card__price' ) ) {
		$html = preg_replace( '#\s*(?:&ndash;|–)\s*#u', ' <span class="odt-card__to">to</span> ', $html );
		$pct  = (float) get_post_meta( $id, '_odt_multibuy_max_pct', true );
		if ( $pct > 0 ) {
			/* translators: %s: percentage */
			$html .= '<div class="odt-card__multibuy">' . esc_html( sprintf( __( 'Save up to %s%% with multi-buy', 'odontic' ), rtrim( rtrim( number_format( $pct, 1 ), '0' ), '.' ) ) ) . '</div>';
		}
		return $html;
	}
	return $html;
}, 12, 3 );
