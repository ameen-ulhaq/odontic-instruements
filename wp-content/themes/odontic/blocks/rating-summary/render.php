<?php
/**
 * Rating summary: average, stars, "Based on N reviews" and the 5..1 bars.
 * Read-only from WooCommerce review data.
 */
$product_id = (int) ( $block->context['postId'] ?? get_the_ID() );
$product    = $product_id ? wc_get_product( $product_id ) : null;
if ( ! $product ) {
	return;
}
$count   = (int) $product->get_review_count();
$average = (float) $product->get_average_rating();
$counts  = $product->get_rating_counts();
$total   = array_sum( $counts );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'odt-rs' ) ); // phpcs:ignore ?>>
	<?php if ( $count < 1 ) : ?>
		<p class="odt-rs__empty">No reviews yet. Be the first to review this product.</p>
	<?php else : ?>
		<div class="odt-rs__top">
			<span class="odt-rs__avg"><?php echo esc_html( number_format_i18n( $average, 1 ) ); ?></span>
			<span class="odt-rs__meta">
				<span class="odt-rs__stars" role="img" aria-label="<?php echo esc_attr( sprintf( 'Rated %s out of 5', number_format_i18n( $average, 1 ) ) ); ?>"><span style="width:<?php echo esc_attr( min( 100, round( $average / 5 * 100 ) ) ); ?>%"></span></span>
				<span class="odt-rs__based"><?php echo esc_html( sprintf( _n( 'Based on %s review', 'Based on %s reviews', $count, 'odontic' ), number_format_i18n( $count ) ) ); ?></span>
			</span>
		</div>
		<ul class="odt-rs__bars">
			<?php
			for ( $i = 5; $i >= 1; $i-- ) :
				$n   = (int) ( $counts[ $i ] ?? 0 );
				$pct = $total ? round( $n / $total * 100 ) : 0;
				?>
				<li class="odt-rs__row">
					<span class="odt-rs__n"><?php echo (int) $i; ?><span class="odt-rs__star" aria-hidden="true"></span></span>
					<span class="odt-rs__bar"><span style="width:<?php echo esc_attr( $pct ); ?>%"></span></span>
					<span class="odt-rs__pct"><?php echo esc_html( $pct ); ?>%</span>
				</li>
			<?php endfor; ?>
		</ul>
	<?php endif; ?>
	<a class="odt-rs__write" href="#review_form"><span>Write a review</span></a>
</div>
