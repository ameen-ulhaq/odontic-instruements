<?php
/**
 * Product page: tabs (Description, Specifications, Shipping and returns), reviews, related products.
 *
 * @package odontic
 */

function odontic_term_values( $product, $tax ) {
	$names = wc_get_product_terms( $product->get_id(), $tax, array( 'fields' => 'names' ) );
	return implode( ', ', array_map( static function ( $n ) { return html_entity_decode( $n, ENT_QUOTES, 'UTF-8' ); }, $names ) );
}

/** Spec rows grouped: [ group => [ [label, value, key], ... ] ]. Hidden/empty groups dropped. */
function odontic_spec_rows( $product, $cfg ) {
	$map  = odontic_spec_groups();
	$rows = array();
	$cond = get_post_meta( $product->get_id(), '_odt_condition', true );
	if ( $cond ) {
		$rows['Product details'][] = array( 10, 'Condition', $cond, '' );
	}
	foreach ( $product->get_attributes() as $name => $attr ) {
		if ( ! $attr->get_visible() || $attr->get_variation() ) {
			continue;
		}
		if ( $attr->is_taxonomy() ) {
			$val = odontic_term_values( $product, $attr->get_name() );
			$key = str_replace( 'pa_', '', $attr->get_name() );
		} else {
			$val = implode( ', ', $attr->get_options() );
			$key = sanitize_title( $attr->get_name() );
		}
		if ( '' === trim( $val ) ) {
			continue;
		}
		$g                 = $map[ $key ] ?? array( 'group' => 'Other', 'order' => 100 );
		$rows[ $g['group'] ][] = array( (int) $g['order'] + 100, wc_attribute_label( $attr->get_name(), $product ), $val, '' );
	}
	$lens = array_filter( array_column( $cfg['vars'], 'len' ), 'strlen' );
	$wts  = array_filter( array_column( $cfg['vars'], 'wt' ), 'strlen' );
	$dp   = wc_get_price_decimal_separator();
	$one  = static function ( $x, $d ) use ( $dp ) { return number_format( (float) $x, $d, $dp, '' ); };
	$rng  = static function ( $a, $u, $d ) use ( $one ) {
		$a = array_map( 'floatval', $a );
		return min( $a ) === max( $a ) ? $one( min( $a ), $d ) . ' ' . $u : $one( min( $a ), $d ) . ' to ' . $one( max( $a ), $d ) . ' ' . $u;
	};
	$fmt  = static function ( $x, $d ) use ( $one ) { return $one( $x, $d ); };
	$sel = odontic_pdp_selected( $cfg );
	if ( $lens ) {
		$v = $sel && '' !== $sel['len'] ? $fmt( $sel['len'], 1 ) . ' ' . $cfg['lenUnit'] : $rng( $lens, $cfg['lenUnit'], 1 );
		$rows['Dimensions and packaging'][] = array( 1, 'Length', $v, 'len' );
	}
	if ( $wts ) {
		$v = $sel && '' !== $sel['wt'] ? (string) (float) $sel['wt'] . ' ' . $cfg['wtUnit'] : $rng( $wts, $cfg['wtUnit'], 0 );
		$rows['Dimensions and packaging'][] = array( 2, 'Weight', $v, 'wt' );
	}
	if ( has_term( 'wholesale-available', 'odt_type', $product->get_id() ) ) {
		$rows['Warranty and support'][] = array( 1000, 'Wholesale', 'Available, request a quote', '' );
	}
	$out = array();
	foreach ( array_merge( odontic_spec_group_names(), array( 'Other' ) ) as $g ) {
		if ( ! empty( $rows[ $g ] ) ) {
			usort( $rows[ $g ], static function ( $a, $b ) { return $a[0] <=> $b[0]; } );
			$out[ $g ] = $rows[ $g ];
		}
	}
	return $out;
}

function odontic_pdp_specs_html( $product, $cfg ) {
	$h = '';
	foreach ( odontic_spec_rows( $product, $cfg ) as $g => $rows ) {
		$h .= '<div class="pdp-spec"><h3 class="pdp-spec__t">' . esc_html( $g ) . '</h3><dl>';
		foreach ( $rows as $r ) {
			$h .= '<div><dt>' . esc_html( $r[1] ) . '</dt><dd' . ( $r[3] ? ' data-spec="' . $r[3] . '"' : '' ) . '>' . esc_html( $r[2] ) . '</dd></div>';
		}
		$h .= '</dl></div>';
	}
	return $h ? '<div class="pdp-specs">' . $h . '</div>' : '';
}

function odontic_pdp_shipping_html() {
	$p = get_page_by_path( 'shipping-and-returns-global', OBJECT, 'wp_block' );
	return $p ? do_blocks( $p->post_content ) : '';
}

function odontic_pdp_tabs( $product, $cfg ) {
	$desc = trim( (string) $product->get_description() );
	$tabs = array();
	if ( '' !== $desc ) {
		$tabs['description'] = array( 'Description', '<div class="pdp-desc">' . apply_filters( 'the_content', $desc ) . '</div>' );
	}
	$spec = odontic_pdp_specs_html( $product, $cfg );
	if ( $spec ) {
		$tabs['specifications'] = array( 'Specifications', $spec );
	}
	$ship = odontic_pdp_shipping_html();
	if ( $ship ) {
		$tabs['shipping'] = array( 'Shipping and returns', '<div class="pdp-ship">' . $ship . '</div>' );
	}
	if ( ! $tabs ) {
		return '';
	}
	$first = array_key_first( $tabs );
	$h     = '<section class="pdp-tabs" data-tabs aria-label="Product details"><h2 class="pdp-tabs__title">Product details</h2><div class="pdp-tablist" role="tablist">';
	foreach ( $tabs as $id => $t ) {
		$h .= sprintf( '<button type="button" role="tab" id="tab-%1$s" aria-controls="panel-%1$s" aria-selected="%2$s" tabindex="%3$d">%4$s</button>', $id, $id === $first ? 'true' : 'false', $id === $first ? 0 : -1, esc_html( $t[0] ) );
	}
	$h .= '</div>';
	foreach ( $tabs as $id => $t ) {
		$on = $id === $first;
		$h .= sprintf( '<button type="button" class="pdp-acc" aria-expanded="false" aria-controls="panel-%1$s" data-acc="%1$s"><span>%2$s</span>%3$s</button>', $id, esc_html( $t[0] ), odontic_icon( 'chev', 18 ) );
		$h .= sprintf( '<div class="pdp-panel%1$s" id="panel-%2$s" role="tabpanel" aria-labelledby="tab-%2$s" tabindex="0">%3$s</div>', $on ? ' is-on' : '', $id, $t[1] );
	}
	return $h . '</section>';
}

function odontic_pdp_reviews( $product ) {
	$pid   = $product->get_id();
	$cnt   = (int) $product->get_review_count();
	$avg   = (float) $product->get_average_rating();
	$h     = '<section class="pdp-reviews" id="reviews"><h2>Customer reviews</h2><div class="pdp-rev"><div class="pdp-rev__sum">';
	if ( $cnt > 0 ) {
		$counts = $product->get_rating_counts();
		$tot    = max( 1, array_sum( $counts ) );
		$h     .= '<div class="pdp-rev__avg"><span class="pdp-rev__num">' . esc_html( number_format( $avg, 1 ) ) . '</span><div>' . odontic_stars( $avg ) . '<div class="pdp-rev__cnt">Based on ' . esc_html( number_format_i18n( $cnt ) ) . ( 1 === $cnt ? ' review' : ' reviews' ) . '</div></div></div><div class="pdp-bars">';
		for ( $s = 5; $s >= 1; $s-- ) {
			$p  = (int) round( ( $counts[ $s ] ?? 0 ) / $tot * 100 );
			$h .= '<div class="pdp-bar"><span>' . $s . ' ★</span><div><i style="width:' . $p . '%"></i></div><span>' . $p . '%</span></div>';
		}
		$h .= '</div>';
	} else {
		$h .= '<p class="pdp-rev__empty">There are no reviews yet. Be the first to review this product.</p>';
	}
	$h .= odontic_pdp_review_form( $product ) . '</div><div class="pdp-rev__list">';
	if ( $cnt > 0 ) {
		$h .= odontic_pdp_review_list( $pid, $cnt );
	}
	return $h . '</div></div></section>';
}

function odontic_pdp_review_form( $product ) {
	if ( ! comments_open( $product->get_id() ) ) {
		return '<p class="pdp-note">Reviews are closed for this product.</p>';
	}
	if ( get_option( 'comment_registration' ) && ! is_user_logged_in() ) {
		return '<p class="pdp-note">Please <a href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">log in</a> to write a review.</p>';
	}
	if ( 'yes' === get_option( 'woocommerce_review_rating_verification_required' ) && ! wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) {
		return '<p class="pdp-note">Only logged-in customers who have purchased this product may leave a review.</p>';
	}
	$field = '';
	if ( wc_review_ratings_enabled() ) {
		$field .= '<div class="comment-form-rating"><label for="rating">Your rating</label><select name="rating" id="rating" required><option value="">Rate…</option><option value="5">Perfect</option><option value="4">Good</option><option value="3">Average</option><option value="2">Not that bad</option><option value="1">Very poor</option></select></div>';
	}
	$field .= '<p class="comment-form-title"><label for="odt_rtitle">Review title</label><input type="text" id="odt_rtitle" name="odt_review_title" maxlength="80"></p>';
	$field .= '<p class="comment-form-comment"><label for="comment">Your review</label><textarea id="comment" name="comment" cols="45" rows="6" required></textarea></p>';
	ob_start();
	comment_form( array( 'title_reply' => '', 'title_reply_before' => '', 'title_reply_after' => '', 'comment_notes_before' => '', 'comment_notes_after' => '', 'logged_in_as' => '', 'label_submit' => 'Submit review', 'class_submit' => 'pdp-btn', 'comment_field' => $field ), $product->get_id() );
	return '<details class="pdp-write" id="write-review"' . ( isset( $_GET['replytocom'] ) ? ' open' : '' ) . '><summary class="pdp-btn pdp-btn--ghost">Write a review</summary>' . ob_get_clean() . '</details>'; // phpcs:ignore WordPress.Security
}

function odontic_pdp_review_list( $pid, $cnt ) {
	$sort = isset( $_GET['rsort'] ) ? sanitize_key( $_GET['rsort'] ) : 'newest'; // phpcs:ignore WordPress.Security.NonceVerification
	$page = max( 1, (int) ( $_GET['rpage'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$per  = 3;
	$args = array( 'post_id' => $pid, 'status' => 'approve', 'parent' => 0, 'number' => $per, 'offset' => ( $page - 1 ) * $per );
	if ( in_array( $sort, array( 'highest', 'lowest' ), true ) ) {
		$args += array( 'meta_key' => 'rating', 'orderby' => 'meta_value_num', 'order' => 'highest' === $sort ? 'DESC' : 'ASC' ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	$list = get_comments( $args );
	$base = remove_query_arg( array( 'rpage' ), get_permalink( $pid ) );
	$h    = '<div class="pdp-sortrow"><span>' . esc_html( number_format_i18n( $cnt ) ) . ( 1 === $cnt ? ' review' : ' reviews' ) . '</span><div class="pdp-sort" role="group" aria-label="Sort reviews">';
	foreach ( array( 'newest' => 'Newest', 'highest' => 'Highest', 'lowest' => 'Lowest' ) as $k => $l ) {
		$h .= '<a href="' . esc_url( add_query_arg( 'rsort', $k, $base ) . '#reviews' ) . '"' . ( $sort === $k ? ' aria-current="true"' : '' ) . '>' . $l . '</a>';
	}
	$h .= '</div></div>';
	foreach ( $list as $c ) {
		$r  = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		$h .= '<article class="pdp-review" id="comment-' . (int) $c->comment_ID . '"><div class="pdp-review__top">' . ( $r ? odontic_stars( $r ) : '' ) . ( get_comment_meta( $c->comment_ID, 'odt_review_title', true ) ? '<strong class="pdp-review__t">' . esc_html( get_comment_meta( $c->comment_ID, 'odt_review_title', true ) ) . '</strong>' : '' ) . '</div><div class="pdp-review__body">' . wpautop( esc_html( $c->comment_content ) ) . '</div><div class="pdp-review__by"><strong>' . esc_html( $c->comment_author ) . '</strong>';
		if ( wc_review_is_from_verified_owner( $c->comment_ID ) ) {
			$h .= '<span class="pdp-verified">Verified buyer</span>';
		}
		$h .= '<time datetime="' . esc_attr( get_comment_date( 'c', $c ) ) . '">' . esc_html( get_comment_date( 'M j, Y', $c ) ) . '</time></div></article>';
	}
	$pages = (int) ceil( $cnt / $per );
	if ( $pages > 1 ) {
		$h .= '<nav class="pdp-pages" aria-label="Review pages">';
		for ( $i = 1; $i <= $pages; $i++ ) {
			$h .= '<a href="' . esc_url( add_query_arg( array( 'rsort' => $sort, 'rpage' => $i ), $base ) . '#reviews' ) . '"' . ( $i === $page ? ' aria-current="page"' : '' ) . '>' . $i . '</a>';
		}
		$h .= '</nav>';
	}
	return $h;
}

function odontic_pdp_related( $product ) {
	$ids = odontic_related_ids( $product );
	if ( ! $ids ) {
		return '';
	}
	$path = odontic_cat_path( $product->get_id() );
	$name = $path ? odontic_full_label( $path[0] ) : 'our store';
	$q    = array( 'perPage' => 4, 'pages' => 1, 'offset' => 0, 'postType' => 'product', 'order' => 'asc', 'orderBy' => 'title', 'search' => '', 'exclude' => array(), 'inherit' => false, 'taxQuery' => array(), 'isProductCollectionBlock' => true, 'woocommerceOnSale' => false, 'woocommerceStockStatus' => array( 'instock', 'outofstock', 'onbackorder' ), 'woocommerceAttributes' => array(), 'woocommerceHandPickedProducts' => $ids, 'filterable' => false );
	$attr = wp_json_encode( array( 'queryId' => 41, 'query' => $q, 'tagName' => 'div', 'displayLayout' => array( 'type' => 'flex', 'columns' => 4, 'shrinkColumns' => true ), 'collection' => 'woocommerce/product-collection/hand-picked', 'hideControls' => array( 'inherit', 'order', 'filterable' ), 'queryContextIncludes' => array( 'collection' ) ) );
	$blk  = '<!-- wp:woocommerce/product-collection ' . $attr . ' --><div class="wp-block-woocommerce-product-collection"><!-- wp:woocommerce/product-template -->' . odontic_card_markup() . '<!-- /wp:woocommerce/product-template --></div><!-- /wp:woocommerce/product-collection -->';
	return '<section class="pdp-related"><h2>More from ' . esc_html( $name ) . '</h2><div class="odt-shopgrid pdp-relgrid">' . do_blocks( $blk ) . '</div></section>';
}
