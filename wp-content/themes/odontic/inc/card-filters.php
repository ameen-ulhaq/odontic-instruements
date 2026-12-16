<?php
/**
 * Product card render filters: one (child) category and the review count.
 *
 * @package odontic
 */

/**
 * Deepest assigned product category of a product (the child, or the parent when alone).
 */
function odontic_card_term( $product_id ) {
	$terms = get_the_terms( $product_id, 'product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return null;
	}
	$best = null;
	foreach ( $terms as $term ) {
		if ( ! $best || count( get_ancestors( $term->term_id, 'product_cat' ) ) > count( get_ancestors( $best->term_id, 'product_cat' ) ) ) {
			$best = $term;
		}
	}
	return $best;
}

/**
 * Currency switcher: show "USD $" (code first) as in the design.
 */
add_filter( 'do_shortcode_tag', function ( $output, $tag ) {
	if ( 'yaycurrency-switcher' !== $tag ) {
		return $output;
	}
	return preg_replace( '#(<br\s*/?>\s*|\t|>\s*)([^\sA-Z<>]{1,3})\s+([A-Z]{3})(\s*<)#u', '$1$3 $2$4', $output );
}, 10, 3 );

/**
 * On Cart and Checkout the Mini-Cart block renders a static, empty shell.
 * Fill the badge and amount from the server so the header matches the design.
 */
add_filter( 'render_block_woocommerce/mini-cart', function ( $html ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart || ! ( is_cart() || is_checkout() ) ) {
		return $html;
	}
	$count = (int) WC()->cart->get_cart_contents_count();
	$total = wc_price( (float) WC()->cart->get_subtotal() + (float) WC()->cart->get_subtotal_tax() );
	$amount = wp_strip_all_tags( $total );
	$html   = str_replace( '</svg>', '</svg><span class="wc-block-mini-cart__badge">' . $count . '</span>', $html );
	$html   = preg_replace_callback( '/(<span class="wc-block-mini-cart__amount"[^>]*>)(<\/span>)/', function ( $m ) use ( $amount ) {
		return $m[1] . $amount . $m[2];
	}, $html, 1 );
	$html = preg_replace( '/<button class="wc-block-mini-cart__button"[^>]*>(.*?)<\/button>/s', '<a class="wc-block-mini-cart__button" href="' . esc_url( wc_get_cart_url() ) . '" aria-label="' . esc_attr__( 'View cart', 'odontic' ) . '">$1</a>', $html, 1 );
	$html = str_replace( ' style="visibility:hidden" aria-hidden="true"', '', $html );
	return $html;
} );

/**
 * Shop sidebar, Category filter: top-level categories only, plus an "All products" row.
 */
add_filter( 'render_block_woocommerce/product-filter-taxonomy', function ( $html, $block ) {
	if ( 'product_cat' !== ( $block['attrs']['taxonomy'] ?? 'product_cat' ) ) {
		return $html;
	}
	// 1. Drop the child categories from the server-rendered list.
	$html = preg_replace( '#<div\s+class="wc-block-product-filter-checkbox-list__item"[^>]*"parent":\d+[^>]*>.*?</label>\s*</div>#s', '', $html );
	// 2. And from the interactivity context, so the client does not bring them back.
	$html = preg_replace_callback( '/data-wp-context="(\{&quot;activeLabelTemplate.*?)"/s', function ( $m ) {
		$data = json_decode( html_entity_decode( $m[1], ENT_QUOTES ), true );
		if ( ! is_array( $data ) || empty( $data['items'] ) ) {
			return $m[0];
		}
		$data['items'] = array_values( array_filter( $data['items'], function ( $i ) {
			return empty( $i['parent'] );
		} ) );
		return 'data-wp-context="' . esc_attr( wp_json_encode( $data ) ) . '"';
	}, $html, 1 );
	$html = str_replace(
		array( '"label":"Dental"', '"ariaLabel":"Dental"', 'aria-label="Dental"', '>Dental</span>', '&quot;label&quot;:&quot;Dental&quot;', '&quot;ariaLabel&quot;:&quot;Dental&quot;' ),
		array( '"label":"Dental Instruments"', '"ariaLabel":"Dental Instruments"', 'aria-label="Dental Instruments"', '>Dental Instruments</span>', '&quot;label&quot;:&quot;Dental Instruments&quot;', '&quot;ariaLabel&quot;:&quot;Dental Instruments&quot;' ),
		$html
	);
	// 3. "All products" row, active when no category is selected.
	$total   = (int) wp_count_posts( 'product' )->publish;
	$active  = empty( $_GET['filter_product_cat'] ) && empty( $_GET['categories'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$all_url = remove_query_arg( array( 'filter_product_cat', 'categories', 'paged' ), wc_get_page_permalink( 'shop' ) . ( ! empty( $_SERVER['QUERY_STRING'] ) ? '?' . sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '' ) );
	$row     = '<a class="odt-cat-all' . ( $active ? ' is-active' : '' ) . '" href="' . esc_url( $all_url ) . '"><span>' . esc_html__( 'All products', 'odontic' ) . '</span><span class="odt-cat-all__count">' . $total . '</span></a>';
	return preg_replace( '#(<div class="wc-block-product-filter-checkbox-list__items">)#', $row . '$1', $html, 1 );
}, 10, 3 );

/**
 * Mobile filter sheet: "Filters" button label, and a footer with Clear + live result count.
 */
add_filter( 'render_block_woocommerce/product-filters', function ( $html ) {
	if ( false === strpos( $html, 'wc-block-product-filters__overlay-footer"' ) ) {
		return $html;
	}
	global $wp_query;
	$found = $wp_query instanceof WP_Query ? (int) $wp_query->found_posts : 0;
	$html  = str_replace( '<span>Filter products</span>', '<span>Filters</span>', $html );
	$html  = preg_replace( '#(<header\s+class="wc-block-product-filters__overlay-header"\s*>)#', '$1<span class="odt-filters-title">' . esc_html__( 'Filters', 'odontic' ) . '</span>', $html, 1 );
	$html  = str_replace( '<span>Apply</span>', '<span>Show ' . $found . ' results</span>', $html );
	$clear = '<a class="odt-filters-clear wp-element-button" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Clear', 'odontic' ) . '</a>';
	$html  = preg_replace( '#(<footer\s+class="wc-block-product-filters__overlay-footer"\s*>)#', '$1' . $clear, $html, 1 );
	return $html;
} );

/* ---- Shop toolbar, breadcrumb, badges ---- */
add_filter( 'loop_shop_per_page', function () {
	return 12;
}, 20 );

add_filter( 'woocommerce_catalog_orderby', function ( $opts ) {
	$map = array(
		'menu_order' => 'Featured',
		'popularity' => 'Popularity',
		'rating'     => 'Average rating',
		'date'       => 'Newest',
		'price'      => 'Price: low to high',
		'price-desc' => 'Price: high to low',
	);
	foreach ( $map as $k => $v ) {
		if ( isset( $opts[ $k ] ) ) {
			$opts[ $k ] = $v;
		}
	}
	return $opts;
} );

add_filter( 'woocommerce_default_catalog_orderby', function () {
	return 'popularity';
} );

add_filter( 'render_block_woocommerce/product-results-count', function ( $html ) {
	global $wp_query;
	$n = (int) ( $wp_query->found_posts ?? 0 );
	if ( 1 === $n ) {
		$html = preg_replace( '#Showing the single result#', 'Showing <strong>1</strong> of <strong>1</strong> products', $html );
	}
	$html = preg_replace( '#Showing all (\d+) results#', 'Showing <strong>1–$1</strong> of <strong>$1</strong> products', $html );
	return preg_replace_callback( '/Showing\s+(\S+?)(?:&ndash;|–)(\S+?)\s+of\s+(\d+)\s+results?/u', function ( $m ) {
		return 'Showing <strong>' . $m[1] . '–' . $m[2] . '</strong> of <strong>' . $m[3] . '</strong> products';
	}, $html );
} );

add_filter( 'render_block_woocommerce/catalog-sorting', function ( $html ) {
	return preg_replace( '#(<form[^>]*class="woocommerce-ordering"[^>]*>)#', '$1<label class="odt-sort__label" for="odt-orderby">' . esc_html__( 'Sort by', 'odontic' ) . '</label>', str_replace( 'class="orderby"', 'class="orderby" id="odt-orderby"', $html ), 1 );
} );

add_filter( 'render_block_woocommerce/breadcrumbs', function ( $html ) {
	// Separator and current page: "Home / <strong>All products</strong>".
	$html = str_replace( '&nbsp;&#47;&nbsp;', '<span class="odt-bc-sep" aria-hidden="true">/</span>', $html );
	return preg_replace( '#(</span>|</a>)([^<]+)(</nav>)#', '$1<span class="odt-bc-current" aria-current="page">$2</span>$3', $html, 1 );
} );

/**
 * Empty state: body class (hides count, sort, pagination) and link targets.
 */
add_filter( 'body_class', function ( $classes ) {
	global $wp_query;
	if ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) && $wp_query && 0 === (int) $wp_query->found_posts ) {
		$classes[] = 'odt-empty-results';
	}
	return $classes;
} );

add_filter( 'render_block_woocommerce/product-collection-no-results', function ( $html ) {
	$shop = wc_get_page_permalink( 'shop' );
	$here = remove_query_arg( array_keys( $_GET ), ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . strtok( $_SERVER['REQUEST_URI'] ?? '/', '?' ) ); // phpcs:ignore
	if ( is_search() ) {
		$here = $shop;
		$term = get_search_query();
		$html = str_replace( 'No products found', sprintf( /* translators: %s: search term */ esc_html__( 'No results for “%s”', 'odontic' ), esc_html( $term ) ), $html );
	}
	$html = str_replace( 'href="/shop/">Clear all filters', 'href="' . esc_url( $here ) . '">Clear all filters', $html );
	return str_replace( 'href="/shop/">All products', 'href="' . esc_url( $shop ) . '">All products', $html );
} );
