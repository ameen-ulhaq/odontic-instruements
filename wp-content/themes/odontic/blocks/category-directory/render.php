<?php
/**
 * "Shop by category": chips, then one section per top-level category with subcategory tiles.
 */
$tree = odontic_menu_tree();
if ( ! $tree ) {
	return;
}
$arrow = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
$nm    = static function ( $t ) {
	return esc_html( html_entity_decode( $t->name ) );
};
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'odt-catdir' ) ); // phpcs:ignore ?>>
	<nav class="odt-catdir__chips" aria-label="<?php esc_attr_e( 'Categories', 'odontic' ); ?>">
		<?php foreach ( $tree as $g ) : $t = $g['term']; ?>
			<a class="odt-catdir__chip" href="#cat-<?php echo esc_attr( $t->slug ); ?>">
				<span class="odt-catdir__chipimg"><?php echo odontic_term_thumb( $t, 'thumbnail' ); // phpcs:ignore ?></span>
				<span><?php echo $nm( $t ); // phpcs:ignore ?></span>
			</a>
		<?php endforeach; ?>
	</nav>
	<?php foreach ( $tree as $g ) : $t = $g['term']; ?>
		<section class="odt-catdir__sec" id="cat-<?php echo esc_attr( $t->slug ); ?>" aria-labelledby="h-<?php echo esc_attr( $t->slug ); ?>">
			<div class="odt-catdir__head">
				<h2 id="h-<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->description ? html_entity_decode( $t->description ) : html_entity_decode( $t->name ) ); ?></h2>
				<a class="odt-catdir__all" href="<?php echo esc_url( get_term_link( $t ) ); ?>"><?php esc_html_e( 'View all', 'odontic' ); ?> <?php echo $arrow; // phpcs:ignore ?><span class="screen-reader-text"> <?php echo $nm( $t ); // phpcs:ignore ?></span></a>
			</div>
			<ul class="odt-catdir__grid">
				<?php foreach ( $g['kids'] as $k ) : ?>
					<li>
						<a class="odt-catdir__tile" href="<?php echo esc_url( get_term_link( $k ) ); ?>">
							<span class="odt-catdir__thumb"><?php echo odontic_term_thumb( $k, 'thumbnail' ); // phpcs:ignore ?></span>
							<span class="odt-catdir__txt">
								<span class="odt-catdir__name"><?php echo $nm( $k ); // phpcs:ignore ?></span>
								<?php if ( $k->description ) : ?><span class="odt-catdir__desc"><?php echo esc_html( html_entity_decode( $k->description ) ); ?></span><?php endif; ?>
							</span>
							<span class="odt-catdir__chev"><?php echo odontic_chevron( 'right', 18 ); // phpcs:ignore ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endforeach; ?>
</div>
