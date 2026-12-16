<?php
/**
 * Cart, checkout and account helpers.
 */

/* Cart lines: show the product category instead of the short description. */
add_filter( 'rest_request_after_callbacks', function ( $response, $handler, $request ) {
	if ( ! $response instanceof WP_REST_Response ) {
		return $response;
	}
	$route = $request->get_route();
	if ( 0 !== strpos( $route, '/wc/store/v1/cart' ) && 0 !== strpos( $route, '/wc/store/v1/batch' ) && 0 !== strpos( $route, '/wc/store/v1/checkout' ) ) {
		return $response;
	}
	$data = $response->get_data();
	$fix  = function ( &$cart ) {
		if ( empty( $cart['items'] ) || ! is_array( $cart['items'] ) ) {
			return;
		}
		foreach ( $cart['items'] as &$item ) {
			$pid   = ! empty( $item['id'] ) ? (int) $item['id'] : 0;
			$prod  = $pid ? wc_get_product( $pid ) : null;
			$cats  = $prod ? get_the_terms( $prod->get_parent_id() ?: $pid, 'product_cat' ) : array();
			$names = array();
			if ( $cats && ! is_wp_error( $cats ) ) {
				foreach ( $cats as $c ) {
					if ( 'uncategorized' !== $c->slug && 0 !== $c->parent ) {
						$names[] = $c->name;
					}
				}
				if ( ! $names ) {
					foreach ( $cats as $c ) {
						if ( 'uncategorized' !== $c->slug ) {
							$names[] = $c->name;
						}
					}
				}
			}
			$item['short_description'] = $names ? '<p>' . esc_html( implode( ' · ', array_slice( $names, 0, 1 ) ) ) . '</p>' : '';
			$item['description']       = '';
		}
	};
	if ( isset( $data['items'] ) ) {
		$fix( $data );
		$response->set_data( $data );
	} elseif ( isset( $data['responses'] ) && is_array( $data['responses'] ) ) {
		foreach ( $data['responses'] as &$r ) {
			if ( isset( $r['body']['items'] ) ) {
				$fix( $r['body'] );
			}
		}
		$response->set_data( $data );
	}
	return $response;
}, 10, 3 );

/* Cart and checkout scripts: relabel "Estimated total", live item count in the cart heading. */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_cart() || is_checkout() || is_account_page() ) {
		wp_enqueue_script( 'odontic-shopflow', get_theme_file_uri( 'assets/js/shopflow.js' ), array( 'wp-i18n', 'wp-data' ), filemtime( get_theme_file_path( 'assets/js/shopflow.js' ) ), true );
	}
} );

/* Same, for the data the page preloads: swap the short description while a cart route builds its response. */
$GLOBALS['odt_cart_route'] = false;
add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	$GLOBALS['odt_cart_route'] = (bool) preg_match( '#^/wc/store/v1/(cart|checkout|batch)#', $request->get_route() );
	return $result;
}, 1, 3 );
add_filter( 'woocommerce_product_get_short_description', function ( $desc, $product ) {
	if ( empty( $GLOBALS['odt_cart_route'] ) ) {
		return $desc;
	}
	$id    = $product->get_parent_id() ?: $product->get_id();
	$cats  = get_the_terms( $id, 'product_cat' );
	$name  = '';
	if ( $cats && ! is_wp_error( $cats ) ) {
		foreach ( $cats as $c ) {
			if ( 'uncategorized' !== $c->slug && 0 !== $c->parent ) {
				$name = $c->name;
				break;
			}
		}
		if ( ! $name ) {
			foreach ( $cats as $c ) {
				if ( 'uncategorized' !== $c->slug ) {
					$name = $c->name;
					break;
				}
			}
		}
	}
	return $name;
}, 10, 2 );

add_filter( 'pre_render_block', function ( $pre, $block ) {
	if ( in_array( $block['blockName'], array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
		$GLOBALS['odt_cart_route'] = true;
	}
	return $pre;
}, 10, 2 );
add_filter( 'render_block', function ( $html, $block ) {
	if ( in_array( $block['blockName'], array( 'woocommerce/cart', 'woocommerce/checkout' ), true ) ) {
		$GLOBALS['odt_cart_route'] = false;
	}
	return $html;
}, 10, 2 );

/* Relabel a few WooCommerce block strings to match the design copy. Runs right after wp-i18n loads. */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! ( is_cart() || is_checkout() ) ) {
		return;
	}
	$map = array(
		'Estimated total'      => 'Total',
		'Cart totals'          => 'Order summary',
		'Proceed to Checkout'  => 'Proceed to checkout',
		'Add coupons'          => 'Add a coupon',
		'Contact information'  => 'Contact',
		'Shipping options'     => 'Shipping method',
		'Payment options'      => 'Payment',
		'Delivery'             => 'Shipping',
		'Add a note to your order' => 'Add order notes (optional)',
		'Email address'        => 'Email',
		'ZIP Code'             => 'Postal code',
		'Place Order'          => 'Place order',
	);
	$data = array( '' => array( 'domain' => 'woocommerce', 'lang' => 'en_US' ) );
	foreach ( $map as $k => $v ) {
		$data[ $k ] = array( $v );
	}
	wp_add_inline_script( 'wp-i18n', 'wp.i18n.setLocaleData(' . wp_json_encode( $data ) . ', "woocommerce");', 'after' );
}, 20 );
