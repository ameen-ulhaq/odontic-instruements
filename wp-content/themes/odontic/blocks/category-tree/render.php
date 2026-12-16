<?php
/**
 * Category tree filter. Plain links, so it works without JavaScript; the chevron
 * button only shows or hides a branch. State lives in the URL (?odt_cat=a,b).
 */
$sel = array_filter( array_map( 'sanitize_title', explode( ',', (string) ( $_GET['odt_cat'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
$top = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_product_cat' ) ), 'orderby' => 'term_id' ) );
if ( is_wp_error( $top ) || ! $top ) {
	return;
}
$base = remove_query_arg( array( 'odt_cat', 'paged' ) );
$base = preg_replace( '#/page/\d+/?#', '/', $base );
$cur  = is_tax( 'product_cat' ) ? get_queried_object() : null;
$cnt  = static function ( $t ) {
	$n = get_term_meta( $t->term_id, 'product_count_product_cat', true );
	return '' === $n ? (int) $t->count : (int) $n;
};
$all   = new WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => false,
	'tax_query' => array( array( 'taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => array( 'exclude-from-catalog' ), 'operator' => 'NOT IN' ) ) ) );
$total = (int) $all->found_posts;

// Branches that open: every one holding a selection or the current archive; else the first.
$open = array();
foreach ( $top as $t ) {
	$kids = wp_list_pluck( get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $t->term_id, 'hide_empty' => false ) ), 'slug' );
	if ( array_intersect( $sel, $kids ) || ( $cur && ( $cur->term_id === $t->term_id || (int) $cur->parent === $t->term_id ) ) ) {
		$open[] = (int) $t->term_id;
	}
}
if ( ! $open ) {
	$open[] = (int) $top[0]->term_id;
}
$uid = wp_unique_id( 'odt-cattree-' );
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'odt-filter odt-cattree' ) ); // phpcs:ignore ?>>
	<h3 class="wp-block-heading odt-filter__h"><?php echo esc_html( $attributes['heading'] ); ?></h3>
	<ul class="odt-cattree__list">
		<li class="odt-cattree__all<?php echo $sel ? '' : ' is-active'; ?>">
			<a href="<?php echo esc_url( $base ); ?>"<?php echo $sel ? '' : ' aria-current="true"'; ?>><span><?php esc_html_e( 'All products', 'odontic' ); ?></span><span class="odt-cattree__count"><?php echo (int) $total; ?></span></a>
		</li>
		<?php foreach ( $top as $t ) :
			$kids = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => $t->term_id, 'hide_empty' => false, 'orderby' => 'term_id' ) );
			$isop = in_array( (int) $t->term_id, $open, true );
			$pid  = $uid . '-' . $t->term_id;
			?>
			<li class="odt-cattree__top">
				<div class="odt-cattree__row">
					<a class="odt-cattree__name" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php echo esc_html( html_entity_decode( $t->name ) ); ?></a>
					<span class="odt-cattree__count"><?php echo (int) $cnt( $t ); ?></span>
					<?php if ( $kids ) : ?>
						<button type="button" class="odt-cattree__toggle" aria-expanded="<?php echo $isop ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $pid ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: category */ __( 'Show %s subcategories', 'odontic' ), html_entity_decode( $t->name ) ) ); ?>">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
						</button>
					<?php endif; ?>
				</div>
				<?php if ( $kids ) : ?>
					<ul class="odt-cattree__subs" id="<?php echo esc_attr( $pid ); ?>"<?php echo $isop ? '' : ' hidden'; ?>>
						<?php foreach ( $kids as $k ) :
							$on   = in_array( $k->slug, $sel, true );
							$next = $on ? array_values( array_diff( $sel, array( $k->slug ) ) ) : array_merge( $sel, array( $k->slug ) );
							$url  = $next ? add_query_arg( 'odt_cat', implode( ',', $next ), $base ) : $base;
							?>
							<li class="odt-cattree__sub">
								<a class="odt-cattree__check<?php echo $on ? ' is-checked' : ''; ?>" data-slug="<?php echo esc_attr( $k->slug ); ?>" href="<?php echo esc_url( $url ); ?>" role="checkbox" aria-checked="<?php echo $on ? 'true' : 'false'; ?>">
									<span class="odt-cattree__box" aria-hidden="true"></span>
									<span class="odt-cattree__label"><?php echo esc_html( html_entity_decode( $k->name ) ); ?></span>
									<span class="odt-cattree__count"><?php echo (int) $cnt( $k ); ?></span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
