<?php
/**
 * Product page: gallery and buy box markup.
 *
 * @package odontic
 */

function odontic_pdp_gallery( $cfg ) {
	$list = $cfg['gal'][ (string) $cfg['default'] ] ?? array();
	$list = $list ?: $cfg['gal']['0'];
	$h    = '<div class="pdp-gallery' . ( count( $list ) > 1 ? '' : ' is-single' ) . '" data-gallery>';
	$h   .= '<div class="pdp-thumbs" role="tablist" aria-label="Product images" data-thumbs' . ( count( $list ) > 1 ? '' : ' hidden' ) . '>';
	if ( count( $list ) > 1 ) {
		foreach ( $list as $i => $im ) {
			$h .= sprintf( '<button type="button" role="tab" class="pdp-thumb%s" aria-selected="%s" aria-label="Show image %d" tabindex="%d"><img src="%s" alt="" width="72" height="72" loading="lazy" decoding="async"></button>', 0 === $i ? ' is-on' : '', 0 === $i ? 'true' : 'false', $i + 1, 0 === $i ? 0 : -1, esc_url( $im['thumb'] ) );
		}
	}
	$h .= '</div><div class="pdp-main" data-main>';
	if ( $list ) {
		$im = $list[0];
		$h .= sprintf( '<img src="%s" srcset="%s" sizes="(min-width:1100px) 560px, 92vw" width="%d" height="%d" alt="%s" fetchpriority="high" decoding="async">', esc_url( $im['src'] ), esc_attr( $im['srcset'] ), (int) $im['w'], (int) $im['h'], esc_attr( $im['alt'] ?: get_the_title() ) );
	} else {
		$h .= '<img src="' . esc_url( wc_placeholder_img_src() ) . '" alt="">';
	}
	return $h . '</div></div>';
}

function odontic_pdp_selected( $cfg ) {
	foreach ( $cfg['vars'] as $v ) {
		if ( $v['id'] === $cfg['default'] ) {
			return $v;
		}
	}
	return null;
}

function odontic_pdp_priceline_html( $cfg, $sel ) {
	if ( ! $sel ) {
		return '<span class="pdp-price" data-price>' . esc_html( odontic_money( $cfg['range'][0] ) ) . ( $cfg['range'][1] > $cfg['range'][0] ? ' to ' . esc_html( odontic_money( $cfg['range'][1] ) ) : '' ) . '</span>';
	}
	$h = '';
	if ( $sel['sale'] && $sel['reg'] > $sel['price'] ) {
		$h .= '<del class="pdp-was">' . esc_html( odontic_money( $sel['reg'] ) ) . '</del>';
	}
	return $h . '<span class="pdp-price" data-price>' . esc_html( odontic_money( $sel['price'] ) ) . '</span><span class="pdp-per">per piece</span>';
}

function odontic_pdp_buybox( $product, $cfg ) {
	$pid  = $product->get_id();
	$sel  = odontic_pdp_selected( $cfg );
	$cnt  = (int) $product->get_review_count();
	$avg  = (float) $product->get_average_rating();
	$sold = odontic_sold_text( $product->get_total_sales() );
	$cond = get_post_meta( $pid, '_odt_condition', true );
	$sku  = $sel['sku'] ?? $cfg['sku'];
	$h    = '<div class="pdp-buy" data-buy><h1 class="pdp-title">' . esc_html( get_the_title( $pid ) ) . '</h1><div class="pdp-meta">';
	if ( $cnt > 0 ) {
		$h .= '<span class="pdp-rate">' . odontic_stars( $avg ) . '<strong>' . esc_html( number_format( $avg, 1 ) ) . '</strong></span><a class="pdp-revlink" href="#reviews">' . esc_html( sprintf( _n( '%s review', '%s reviews', $cnt, 'odontic' ), number_format_i18n( $cnt ) ) ) . '</a>';
	}
	if ( $sold ) {
		$h .= '<span>' . esc_html( $sold ) . '</span>';
	}
	$h .= '<span data-skuwrap' . ( $sku ? '' : ' hidden' ) . '>SKU <span data-sku>' . esc_html( $sku ) . '</span></span></div>';
	$h .= '<div class="pdp-priceline" data-priceline>' . odontic_pdp_priceline_html( $cfg, $sel ) . '</div><div class="pdp-stock" data-stock role="status"></div>';
	if ( $cond ) {
		$h .= '<div class="pdp-cond"><span>Condition:</span> <strong>' . esc_html( $cond ) . '</strong></div>';
	}
	$h .= '<form class="pdp-form cart" method="post" enctype="multipart/form-data" action="' . esc_url( get_permalink( $pid ) ) . '" data-form novalidate>';
	if ( $cfg['variable'] ) {
		foreach ( $cfg['attrs'] as $i => $a ) {
			$cur = $sel ? ( $sel['attrs'][ $a['key'] ] ?? '' ) : '';
			$h  .= '<div class="pdp-field" data-attr="' . esc_attr( $a['key'] ) . '"><div class="pdp-label" id="pdp-lbl-' . $i . '">' . esc_html( $a['label'] ) . '</div>';
			$h  .= '<select class="pdp-native" name="' . esc_attr( $a['key'] ) . '" data-native aria-label="' . esc_attr( $a['label'] ) . '"><option value="">Select</option>';
			foreach ( $a['options'] as $o ) {
				$h .= sprintf( '<option value="%s"%s>%s</option>', esc_attr( $o[0] ), selected( $cur, $o[0], false ), esc_html( $o[1] ) );
			}
			$h .= '</select>';
			if ( 0 === $i ) {
				$h .= '<div class="pdp-lb" data-lb hidden><button type="button" class="pdp-lb__btn" aria-haspopup="listbox" aria-expanded="false"><span>' . esc_html( $a['label'] ) . ': <strong data-lbval>Select</strong></span>' . odontic_icon( 'chev', 18 ) . '</button><div class="pdp-lb__list" role="listbox" tabindex="-1" aria-labelledby="pdp-lbl-0" hidden></div></div>';
			}
			$h .= '</div>';
		}
		$h .= '<input type="hidden" name="variation_id" value="' . esc_attr( $cfg['default'] ) . '" data-vid><input type="hidden" name="product_id" value="' . $pid . '">';
	}
	if ( $cfg['tiers'] ) {
		$h .= '<div class="pdp-field"><div class="pdp-label">Multi-buy savings</div><div class="pdp-mb"><div role="radiogroup" aria-label="Multi-buy quantity" data-mb></div></div><div class="pdp-note">Applies to all instruments of this product in your cart.</div></div>';
	}
	$h .= '<div class="pdp-addrow"><div class="pdp-qty"><button type="button" data-dec aria-label="Decrease quantity">−</button><input type="number" name="quantity" value="1" min="1" max="99" inputmode="numeric" aria-label="Quantity" data-qty><button type="button" data-inc aria-label="Increase quantity">+</button></div>';
	$h .= '<button type="submit" name="add-to-cart" value="' . $pid . '" class="pdp-add" data-add><span data-addlabel>Add to cart</span></button></div>';
	$h .= '<div class="pdp-err" data-err role="alert"></div><div class="pdp-save" data-save aria-live="polite"></div></form><div class="pdp-trust">';
	foreach ( array( 1 => 'truck', 2 => 'return', 3 => 'shield' ) as $n => $ic ) {
		$h .= '<div class="pdp-trust__i"><span>' . odontic_icon( $ic, 22 ) . '</span>' . esc_html( odontic_pdp_opt( 'trust' . $n ) ) . '</div>';
	}
	$h .= '</div>';
	if ( has_term( 'wholesale-available', 'odt_type', $pid ) ) {
		$h .= '<div class="pdp-quote"><div><div class="pdp-quote__t">Buying for a clinic or reseller?</div><div class="pdp-quote__s">Wholesale pricing available on larger orders.</div></div><button type="button" class="pdp-quote__btn" data-quote>Request a quote</button></div>' . odontic_pdp_quote_dialog( $product );
	}
	return $h . '<div class="pdp-about">' . odontic_pdp_about( $product ) . '</div></div>';
}

function odontic_pdp_about( $product ) {
	$items = array();
	if ( preg_match_all( '#<li[^>]*>(.*?)</li>#is', $product->get_short_description(), $m ) && $m[1] ) {
		$items = $m[1];
	} else {
		$f = wc_get_product_terms( $product->get_id(), 'pa_features', array( 'fields' => 'names' ) );
		if ( $f ) {
			$items = array_map( 'trim', explode( ',', html_entity_decode( $f[0] ) ) );
		}
	}
	if ( ! $items ) {
		return '';
	}
	$h = '<h2 class="pdp-about__t">About this item</h2><ul>';
	foreach ( array_slice( $items, 0, 6 ) as $i ) {
		$h .= '<li><span>' . odontic_icon( 'check', 16 ) . '</span><span>' . wp_kses_post( ucfirst( $i ) ) . '</span></li>';
	}
	return $h . '</ul>';
}

function odontic_pdp_quote_dialog( $product ) {
	$id = (int) odontic_pdp_opt( 'quote_form' );
	if ( ! $id || ! shortcode_exists( 'fluentform' ) ) {
		return '';
	}
	return '<dialog class="pdp-dialog" data-dialog aria-label="Request a quote"><button type="button" class="pdp-dialog__x" data-close aria-label="Close">×</button><div class="pdp-dialog__b odt-quote">' . do_shortcode( '[fluentform id="' . $id . '"]' ) . '</div></dialog>';
}

function odontic_pdp_sticky() {
	return '<div class="pdp-sticky" data-sticky hidden><div><div class="pdp-sticky__l">Total</div><div class="pdp-sticky__v" data-stickytotal></div></div><button type="button" class="pdp-add" data-stickyadd><span data-stickylabel>Add to cart</span></button></div>';
}
