<?php
/**
 * Product page: data and page assembly. Buy box + gallery: pdp-buybox.php.
 * Tabs, reviews, related: product-sections.php. Rendered by the dynamic block odontic/product-page;
 * the native WooCommerce form stays in the markup as the no-JS fallback and is what the script submits.
 *
 * @package odontic
 */

require_once get_theme_file_path( 'inc/pdp-buybox.php' );

function odontic_money( $n ) {
	$sym = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
	$num = number_format( (float) $n, wc_get_price_decimals(), wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
	return sprintf( html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ), $sym, $num );
}

function odontic_icon( $name, $size = 18 ) {
	$p = array(
		'truck'  => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a1.8 1.8 0 100-3.6A1.8 1.8 0 007 19zm10 0a1.8 1.8 0 100-3.6 1.8 1.8 0 000 3.6z"/>',
		'return' => '<path d="M9 14L4 9l5-5M4 9h10a6 6 0 010 12h-3"/>',
		'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
		'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'chev'   => '<path d="M6 9l6 6 6-6"/>',
	);
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $p[ $name ] . '</svg>';
}

function odontic_stars( $avg ) {
	$w = max( 0, min( 100, round( (float) $avg / 5 * 100, 1 ) ) );
	$s = '<svg viewBox="0 0 95 18" width="90" height="17" aria-hidden="true" focusable="false">';
	for ( $i = 0; $i < 5; $i++ ) {
		$s .= '<path transform="translate(' . ( $i * 19 ) . ' 0)" d="M9 1l2.4 5.2 5.6.6-4.2 3.8 1.2 5.6L9 13.4 3.9 16.2l1.2-5.6L.9 6.8l5.6-.6z"/>';
	}
	$s .= '</svg>';
	return '<span class="pdp-stars" role="img" aria-label="' . esc_attr( sprintf( 'Rated %s out of 5', round( (float) $avg, 1 ) ) ) . '"><span class="pdp-stars__bg">' . $s . '</span><span class="pdp-stars__fg" style="width:' . $w . '%">' . $s . '</span></span>';
}

function odontic_img_data( $id ) {
	$full = wp_get_attachment_image_src( $id, 'large' );
	if ( ! $full ) {
		return null;
	}
	$th = wp_get_attachment_image_src( $id, 'thumbnail' );
	return array(
		'src'    => $full[0],
		'w'      => $full[1],
		'h'      => $full[2],
		'srcset' => (string) wp_get_attachment_image_srcset( $id, 'large' ),
		'thumb'  => $th ? $th[0] : $full[0],
		'alt'    => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
	);
}

function odontic_gallery_ids( $product ) {
	$ids = array();
	if ( $product->get_image_id() ) {
		$ids[] = (int) $product->get_image_id();
	}
	return array_values( array_unique( array_merge( $ids, array_map( 'intval', $product->get_gallery_image_ids() ) ) ) );
}

function odontic_variation_gallery_ids( $vid, $fallback ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $vid, '_odt_variation_gallery', true ) ) ) );
	if ( $ids ) {
		return array_values( $ids );
	}
	$v = wc_get_product( $vid );
	if ( $v && $v->get_image_id() ) {
		return array_values( array_unique( array_merge( array( $v->get_image_id() ), array_slice( $fallback, 1 ) ) ) );
	}
	return $fallback;
}

function odontic_sold_text( $n ) {
	$n = (int) $n;
	if ( $n < ODT_SOLD_MIN ) {
		return '';
	}
	return ( $n >= 1000 ? rtrim( rtrim( number_format( $n / 1000, 1 ), '0' ), '.' ) . 'k' : (string) $n ) . ' sold';
}

function odontic_var_row( $v ) {
	return array(
		'id'    => $v->get_id(),
		'attrs' => $v instanceof WC_Product_Variation ? $v->get_variation_attributes() : array(),
		'sku'   => $v->get_sku(),
		'price' => (float) wc_get_price_to_display( $v ),
		'reg'   => (float) wc_get_price_to_display( $v, array( 'price' => $v->get_regular_price() ) ),
		'sale'  => $v->is_on_sale(),
		'stock' => $v->get_stock_status(),
		'qty'   => $v->managing_stock() ? (int) $v->get_stock_quantity() : null,
		'back'  => $v->backorders_allowed(),
		'len'   => $v->get_length(),
		'wt'    => $v->get_weight(),
	);
}

function odontic_pdp_config( $product ) {
	$pid = $product->get_id();
	$cfg = array(
		'id' => $pid, 'variable' => $product->is_type( 'variable' ),
		'fmt' => html_entity_decode( get_woocommerce_price_format(), ENT_QUOTES, 'UTF-8' ),
		'sym' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
		'dec' => wc_get_price_decimals(), 'dsep' => wc_get_price_decimal_separator(), 'tsep' => wc_get_price_thousand_separator(),
		'tiers' => array(), 'applySale' => (bool) odontic_pdp_opt( 'apply_sale' ), 'low' => (int) odontic_pdp_opt( 'low_stock' ),
		'lenUnit' => get_option( 'woocommerce_dimension_unit' ), 'wtUnit' => get_option( 'woocommerce_weight_unit' ),
		'vars' => array(), 'gal' => array(), 'default' => 0,
	);
	foreach ( odontic_product_tiers( $pid ) as $n => $p ) {
		$cfg['tiers'][] = array( (int) $n, (float) $p );
	}
	$parent_ids      = odontic_gallery_ids( $product );
	$cfg['gal']['0'] = array_values( array_filter( array_map( 'odontic_img_data', $parent_ids ) ) );
	if ( $cfg['variable'] ) {
		$cfg['attrs'] = array();
		foreach ( $product->get_variation_attributes() as $name => $opts ) {
			$o = array();
			foreach ( $opts as $val ) {
				$t   = taxonomy_exists( $name ) ? get_term_by( 'slug', $val, $name ) : null;
				$o[] = array( $val, html_entity_decode( $t ? $t->name : $val, ENT_QUOTES, 'UTF-8' ) );
			}
			$cfg['attrs'][] = array( 'key' => 'attribute_' . sanitize_title( $name ), 'label' => wc_attribute_label( $name, $product ), 'options' => $o );
		}
		foreach ( $product->get_children() as $vid ) {
			$v = wc_get_product( $vid );
			if ( ! $v || ! $v->variation_is_visible() ) {
				continue;
			}
			$cfg['gal'][ (string) $vid ] = array_values( array_filter( array_map( 'odontic_img_data', odontic_variation_gallery_ids( $vid, $parent_ids ) ) ) );
			$cfg['vars'][]               = odontic_var_row( $v );
		}
		$d = $product->get_default_attributes();
		if ( $d && count( $d ) >= count( $cfg['attrs'] ) ) {
			foreach ( $cfg['vars'] as $v ) {
				$ok = true;
				foreach ( $d as $k => $val ) {
					$vk = 'attribute_' . sanitize_title( $k );
					if ( ( $v['attrs'][ $vk ] ?? '' ) !== '' && $v['attrs'][ $vk ] !== $val ) {
						$ok = false;
					}
				}
				if ( $ok ) {
					$cfg['default'] = $v['id'];
					break;
				}
			}
		}
	} else {
		$cfg['vars'][]  = odontic_var_row( $product );
		$cfg['default'] = $pid;
	}
	$in           = array_column( array_filter( $cfg['vars'], static function ( $v ) { return 'outofstock' !== $v['stock']; } ), 'price' );
	$all          = $in ?: array_column( $cfg['vars'], 'price' );
	$cfg['range'] = $all ? array( min( $all ), max( $all ) ) : array( 0, 0 );
	$cfg['sku']   = $product->get_sku();
	return $cfg;
}

function odontic_pdp_term_label( $t ) {
	return $t->parent ? html_entity_decode( $t->name ) : odontic_full_label( $t );
}

function odontic_pdp_crumbs( $product ) {
	$h = '<nav class="pdp-crumbs" aria-label="Breadcrumb"><ol><li><a href="' . esc_url( home_url( '/' ) ) . '">Home</a></li>';
	foreach ( odontic_cat_path( $product->get_id() ) as $t ) {
		$h .= '<li><a href="' . esc_url( get_term_link( $t ) ) . '">' . esc_html( odontic_pdp_term_label( $t ) ) . '</a></li>';
	}
	return $h . '</ol></nav>';
}

function odontic_render_product_page() {
	global $product;
	$product = wc_get_product( get_the_ID() );
	if ( ! $product ) {
		return '';
	}
	require_once get_theme_file_path( 'inc/product-sections.php' );
	$cfg = odontic_pdp_config( $product );
	if ( function_exists( 'WC' ) && WC()->structured_data ) {
		WC()->structured_data->generate_product_data();
	}
	$h  = '<div class="pdp" data-pdp data-cfg="' . esc_attr( wp_json_encode( $cfg ) ) . '">';
	$h .= '<div class="pdp-notices">' . ( function_exists( 'wc_print_notices' ) ? wc_print_notices( true ) : '' ) . '</div>';
	$h .= odontic_pdp_crumbs( $product );
	$h .= '<div class="pdp-top">' . odontic_pdp_gallery( $cfg ) . odontic_pdp_buybox( $product, $cfg ) . '</div>';
	$h .= odontic_pdp_tabs( $product, $cfg ) . odontic_pdp_reviews( $product ) . odontic_pdp_related( $product ) . odontic_pdp_sticky() . '</div>';
	return $h;
}

/** Open Graph: first gallery image. */
add_action( 'wp_head', function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}
	$p = wc_get_product( get_the_ID() );
	if ( ! $p || ! $p->get_image_id() ) {
		return;
	}
	echo '<meta property="og:type" content="product">' . "\n" . '<meta property="og:title" content="' . esc_attr( $p->get_name() ) . '">' . "\n" . '<meta property="og:image" content="' . esc_url( wp_get_attachment_image_url( $p->get_image_id(), 'large' ) ) . '">' . "\n";
}, 5 );
