<?php
/**
 * On Sale toggle. A link, so it works without JavaScript and keeps the other filters.
 */
$active = ! empty( $_GET['on_sale'] ); // phpcs:ignore WordPress.Security.NonceVerification
$base   = remove_query_arg( array( 'on_sale', 'paged' ) );
$base   = preg_replace( '#/page/\d+/?#', '/', $base );
$url    = $active ? $base : add_query_arg( 'on_sale', '1', $base );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'odt-onsale' . ( $active ? ' is-on' : '' ) ) ); // phpcs:ignore ?>>
	<a class="odt-onsale__link" href="<?php echo esc_url( $url ); ?>" role="switch" aria-checked="<?php echo $active ? 'true' : 'false'; ?>">
		<span class="odt-onsale__text">
			<span class="odt-onsale__label"><?php echo esc_html( $attributes['label'] ); ?></span>
			<span class="odt-onsale__hint"><?php echo esc_html( $attributes['hint'] ); ?></span>
		</span>
		<span class="odt-onsale__track" aria-hidden="true"><span class="odt-onsale__knob"></span></span>
	</a>
</div>
