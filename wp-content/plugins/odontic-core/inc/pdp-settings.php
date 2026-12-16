<?php
defined( 'ABSPATH' ) || exit;
/**
 * Product page settings, spec groups, product edit fields (Condition, multi-buy, variation gallery).
 *
 * @package odontic-core
 */

const ODT_SOLD_MIN = 50; // "N sold" shows only above this many sales.

function odontic_pdp_defaults() {
	return array(
		'tier2'       => 3,
		'tier3'       => 5,
		'tier4'       => 7,
		'apply_sale'  => 1,
		'trust1'      => 'Ships in 1 to 2 days',
		'trust2'      => '30-day returns',
		'trust3'      => '12-month warranty',
		'quote_form'  => 4,
		'low_stock'   => 5,
	);
}

function odontic_pdp_opt( $key ) {
	$o = wp_parse_args( (array) get_option( 'odontic_pdp', array() ), odontic_pdp_defaults() );
	return $o[ $key ] ?? null;
}

/** Global tiers: qty => percent. */
function odontic_global_tiers() {
	return array( 2 => (float) odontic_pdp_opt( 'tier2' ), 3 => (float) odontic_pdp_opt( 'tier3' ), 4 => (float) odontic_pdp_opt( 'tier4' ) );
}

/** Tiers for one product: qty => percent (empty when multi-buy is off). */
function odontic_product_tiers( $product_id ) {
	$mode = get_post_meta( $product_id, '_odt_mb_mode', true ) ?: 'inherit';
	if ( 'off' === $mode ) {
		return array();
	}
	if ( 'custom' === $mode ) {
		return array(
			2 => (float) get_post_meta( $product_id, '_odt_mb_2', true ),
			3 => (float) get_post_meta( $product_id, '_odt_mb_3', true ),
			4 => (float) get_post_meta( $product_id, '_odt_mb_4', true ),
		);
	}
	return odontic_global_tiers();
}

function odontic_sync_multibuy_meta( $product_id ) {
	$t = odontic_product_tiers( $product_id );
	update_post_meta( $product_id, '_odt_multibuy_max_pct', $t ? max( $t ) : 0 );
}

add_action( 'update_option_odontic_pdp', function () {
	$ids = get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any' ) );
	foreach ( $ids as $id ) {
		odontic_sync_multibuy_meta( $id );
	}
} );

/** Specification groups: attribute slug => [group, order]. */
function odontic_spec_group_names() {
	return array( 'Product details', 'Material and finish', 'Dimensions and packaging', 'Warranty and support' );
}

function odontic_spec_groups_default() {
	$g = array(
		'Product details'          => array( 'brand', 'model', 'mpn', 'item-type', 'instrument-group', 'intended-use', 'features' ),
		'Material and finish'      => array( 'material', 'finish', 'reusable', 'supplied-sterile', 'sterilisation', 'corrosion-resistance' ),
		'Dimensions and packaging' => array( 'packaging', 'package-contents' ),
		'Warranty and support'     => array( 'warranty' ),
	);
	$out = array();
	foreach ( $g as $name => $slugs ) {
		foreach ( $slugs as $i => $s ) {
			$out[ $s ] = array( 'group' => $name, 'order' => ( $i + 1 ) * 10 );
		}
	}
	return $out;
}

function odontic_spec_groups() {
	$saved = get_option( 'odontic_spec_groups', null );
	return is_array( $saved ) ? $saved + odontic_spec_groups_default() : odontic_spec_groups_default();
}

add_action( 'admin_menu', function () {
	add_submenu_page( 'options-general.php', 'Odontic: Product page', 'Odontic: Product page', 'manage_options', 'odontic-product-page', 'odontic_render_pdp_settings' );
	add_submenu_page( 'options-general.php', 'Odontic: Specification groups', 'Odontic: Specification groups', 'manage_options', 'odontic-spec-groups', 'odontic_render_spec_settings' );
} );

add_action( 'admin_init', function () {
	register_setting( 'odontic_pdp', 'odontic_pdp', array( 'sanitize_callback' => function ( $in ) {
		$d = odontic_pdp_defaults();
		$o = array();
		foreach ( array( 'tier2', 'tier3', 'tier4' ) as $k ) {
			$o[ $k ] = max( 0, min( 50, (float) ( $in[ $k ] ?? $d[ $k ] ) ) );
		}
		$o['apply_sale'] = empty( $in['apply_sale'] ) ? 0 : 1;
		foreach ( array( 'trust1', 'trust2', 'trust3' ) as $k ) {
			$o[ $k ] = sanitize_text_field( $in[ $k ] ?? $d[ $k ] );
		}
		$o['quote_form'] = absint( $in['quote_form'] ?? 4 );
		$o['low_stock']  = max( 1, absint( $in['low_stock'] ?? 5 ) );
		return $o;
	} ) );
	register_setting( 'odontic_spec', 'odontic_spec_groups', array( 'sanitize_callback' => function ( $in ) {
		$out = array();
		foreach ( (array) $in as $slug => $row ) {
			$g = sanitize_text_field( $row['group'] ?? '' );
			$out[ sanitize_key( $slug ) ] = array( 'group' => $g ?: 'Other', 'order' => (int) ( $row['order'] ?? 100 ) );
		}
		return $out;
	} ) );
} );

function odontic_render_pdp_settings() {
	$o = wp_parse_args( (array) get_option( 'odontic_pdp', array() ), odontic_pdp_defaults() );
	echo '<div class="wrap"><h1>Product page</h1>';
	$ship = get_page_by_path( 'shipping-and-returns-global', OBJECT, 'wp_block' );
	echo '<p>The third tab on every product page (Shipping and returns) comes from one synced pattern. ';
	if ( $ship ) {
		echo '<a class="button button-primary" href="' . esc_url( get_edit_post_link( $ship->ID, 'raw' ) ) . '">Edit Shipping and returns content</a>';
	} else {
		echo '<em>The pattern "Shipping and returns (global)" was not found (slug shipping-and-returns-global).</em>';
	}
	echo '</p><form method="post" action="options.php">';
	settings_fields( 'odontic_pdp' );
	echo '<h2>Multi-buy (global defaults)</h2><table class="form-table">';
	foreach ( array( 2 => 'Buy 2', 3 => 'Buy 3', 4 => 'Buy 4 or more' ) as $n => $l ) {
		printf( '<tr><th>%s, saving (%%)</th><td><input type="number" step="0.5" min="0" max="50" name="odontic_pdp[tier%d]" value="%s"></td></tr>', esc_html( $l ), (int) $n, esc_attr( $o[ 'tier' . $n ] ) );
	}
	printf( '<tr><th>Apply multi-buy to items already on sale</th><td><label><input type="checkbox" name="odontic_pdp[apply_sale]" value="1" %s> Yes</label></td></tr>', checked( $o['apply_sale'], 1, false ) );
	echo '</table><h2>Trust icons</h2><table class="form-table">';
	foreach ( array( 1, 2, 3 ) as $n ) {
		printf( '<tr><th>Icon %d text</th><td><input type="text" class="regular-text" name="odontic_pdp[trust%d]" value="%s"></td></tr>', (int) $n, (int) $n, esc_attr( $o[ 'trust' . $n ] ) );
	}
	echo '</table><h2>Other</h2><table class="form-table">';
	printf( '<tr><th>Quote form ID (Fluent Forms)</th><td><input type="number" name="odontic_pdp[quote_form]" value="%d"></td></tr>', (int) $o['quote_form'] );
	printf( '<tr><th>Low-stock threshold</th><td><input type="number" min="1" name="odontic_pdp[low_stock]" value="%d"> <span class="description">Shows "Only N left" at or below this number.</span></td></tr>', (int) $o['low_stock'] );
	echo '</table>';
	submit_button();
	echo '</form></div>';
}

function odontic_render_spec_settings() {
	$groups = odontic_spec_groups();
	$names  = array_merge( odontic_spec_group_names(), array( 'Other' ) );
	echo '<div class="wrap"><h1>Specification groups</h1><p>Choose the group and sort order for each global attribute. Attributes without a group show under "Other", last. Only attributes marked "Visible on the product page" are listed on a product.</p><form method="post" action="options.php">';
	settings_fields( 'odontic_spec' );
	echo '<table class="widefat striped" style="max-width:720px"><thead><tr><th>Attribute</th><th>Group</th><th>Order</th></tr></thead><tbody>';
	foreach ( wc_get_attribute_taxonomies() as $t ) {
		if ( 'instrument' === $t->attribute_name ) {
			continue;
		}
		$row = $groups[ $t->attribute_name ] ?? array( 'group' => 'Other', 'order' => 100 );
		printf( '<tr><td>%s</td><td><select name="odontic_spec_groups[%s][group]">', esc_html( $t->attribute_label ), esc_attr( $t->attribute_name ) );
		foreach ( $names as $n ) {
			printf( '<option %s>%s</option>', selected( $row['group'], $n, false ), esc_html( $n ) );
		}
		printf( '</select></td><td><input type="number" style="width:80px" name="odontic_spec_groups[%s][order]" value="%d"></td></tr>', esc_attr( $t->attribute_name ), (int) $row['order'] );
	}
	echo '</tbody></table>';
	submit_button();
	echo '</form></div>';
}

/* Product edit screen: Condition + multi-buy (General tab), variation gallery. */
add_action( 'woocommerce_product_options_general_product_data', function () {
	global $post;
	woocommerce_wp_text_input( array( 'id' => '_odt_condition', 'label' => 'Condition', 'placeholder' => 'New', 'desc_tip' => true, 'description' => 'Shown on the product page and in Specifications.' ) );
	woocommerce_wp_select( array(
		'id'      => '_odt_mb_mode',
		'label'   => 'Multi-buy',
		'options' => array( 'inherit' => 'Inherit global tiers', 'custom' => 'Custom tiers', 'off' => 'No multi-buy' ),
		'value'   => get_post_meta( $post->ID, '_odt_mb_mode', true ) ?: 'inherit',
	) );
	foreach ( array( 2 => 'Buy 2', 3 => 'Buy 3', 4 => 'Buy 4 or more' ) as $n => $l ) {
		woocommerce_wp_text_input( array( 'id' => '_odt_mb_' . $n, 'label' => $l . ' saving (%)', 'type' => 'number', 'custom_attributes' => array( 'step' => '0.5', 'min' => '0', 'max' => '50' ), 'wrapper_class' => 'odt-mb-custom' ) );
	}
} );

add_action( 'woocommerce_process_product_meta', function ( $id ) {
	// phpcs:disable WordPress.Security.NonceVerification
	update_post_meta( $id, '_odt_condition', sanitize_text_field( wp_unslash( $_POST['_odt_condition'] ?? '' ) ) );
	$mode = sanitize_key( $_POST['_odt_mb_mode'] ?? 'inherit' );
	update_post_meta( $id, '_odt_mb_mode', in_array( $mode, array( 'inherit', 'custom', 'off' ), true ) ? $mode : 'inherit' );
	foreach ( array( 2, 3, 4 ) as $n ) {
		update_post_meta( $id, '_odt_mb_' . $n, max( 0, min( 50, (float) ( $_POST[ '_odt_mb_' . $n ] ?? 0 ) ) ) );
	}
	// phpcs:enable
	odontic_sync_multibuy_meta( $id );
}, 20 );

add_action( 'admin_footer', function () {
	$s = get_current_screen();
	if ( ! $s || 'product' !== $s->id ) {
		return;
	}
	?>
	<script>
	jQuery(function($){
		function t(){ $('.odt-mb-custom').toggle($('#_odt_mb_mode').val()==='custom'); }
		$(document).on('change','#_odt_mb_mode',t); t();
		function pick(btn){
			var f=wp.media({title:'Variation gallery',multiple:true,library:{type:'image'}}), box=btn.closest('.odt-vg');
			f.on('select',function(){ var ids=box.find('input').val()?box.find('input').val().split(','):[]; f.state().get('selection').each(function(a){ ids.push(a.id); render(box,ids,a.attributes.sizes&&a.attributes.sizes.thumbnail?a.attributes.sizes.thumbnail.url:a.attributes.url); }); sync(box); });
			f.open();
		}
		function render(box,ids,url){ box.find('ul').append('<li draggable="true" data-id="'+ids[ids.length-1]+'"><img src="'+url+'" width="56" height="56"><a href="#" class="odt-vg-x" aria-label="Remove">×</a></li>'); }
		function sync(box){ var v=box.find('li').map(function(){return $(this).data('id');}).get().join(','); box.find('input').val(v).trigger('change'); box.closest('.woocommerce_variation').addClass('variation-needs-update'); $('button.save-variation-changes, button.cancel-variation-changes').prop('disabled',false); }
		$(document).on('click','.odt-vg-add',function(e){e.preventDefault();pick($(this));});
		$(document).on('click','.odt-vg-x',function(e){e.preventDefault();var b=$(this).closest('.odt-vg');$(this).parent().remove();sync(b);});
		var drag;
		$(document).on('dragstart','.odt-vg li',function(){drag=this;}).on('dragover','.odt-vg li',function(e){e.preventDefault();}).on('drop','.odt-vg li',function(e){e.preventDefault(); if(drag&&drag!==this){ $(this).before(drag); sync($(this).closest('.odt-vg')); }});
	});
	</script>
	<style>.odt-vg ul{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0;padding:0}.odt-vg li{position:relative;margin:0;cursor:move}.odt-vg li img{display:block;border:1px solid #c3c4c7}.odt-vg-x{position:absolute;top:-6px;right:-6px;background:#b32d2e;color:#fff;border-radius:50%;width:18px;height:18px;text-align:center;line-height:18px;text-decoration:none}</style>
	<?php
} );

add_action( 'admin_enqueue_scripts', function () {
	wp_enqueue_media();
} );

add_action( 'woocommerce_variation_options_pricing', function ( $loop, $data, $variation ) {
	$ids = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $variation->ID, '_odt_variation_gallery', true ) ) ) );
	echo '<div class="form-row form-row-full odt-vg"><label>Variation gallery (first image is the main photo; drag to reorder)</label><ul>';
	foreach ( $ids as $id ) {
		printf( '<li draggable="true" data-id="%d">%s<a href="#" class="odt-vg-x" aria-label="Remove">×</a></li>', (int) $id, wp_get_attachment_image( $id, array( 56, 56 ) ) );
	}
	printf( '</ul><input type="hidden" name="odt_vg[%d]" value="%s"><button class="button odt-vg-add">Add images</button></div>', (int) $loop, esc_attr( implode( ',', $ids ) ) );
}, 10, 3 );

add_action( 'woocommerce_save_product_variation', function ( $variation_id, $i ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	$v = isset( $_POST['odt_vg'][ $i ] ) ? implode( ',', array_filter( array_map( 'absint', explode( ',', wp_unslash( $_POST['odt_vg'][ $i ] ) ) ) ) ) : '';
	update_post_meta( $variation_id, '_odt_variation_gallery', $v );
}, 10, 2 );
