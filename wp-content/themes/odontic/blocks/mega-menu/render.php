<?php
/**
 * Desktop category mega menu.
 *
 * @package odontic
 */

$tree = odontic_menu_tree();
if ( ! $tree ) {
	return;
}
$wrapper = get_block_wrapper_attributes( array( 'class' => 'odt-mega' ) );
?>
<nav <?php echo $wrapper; // phpcs:ignore ?> aria-label="<?php esc_attr_e( 'Product categories', 'odontic' ); ?>">
	<ul class="odt-mega__tabs">
		<?php foreach ( $tree as $i => $node ) : ?>
			<li>
				<a class="odt-mega__tab" href="<?php echo esc_url( get_term_link( $node['term'] ) ); ?>" data-panel="odt-panel-<?php echo (int) $i; ?>" aria-expanded="false" aria-controls="odt-panel-<?php echo (int) $i; ?>"><?php echo esc_html( $node['term']->name ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php foreach ( $tree as $i => $node ) : ?>
		<div class="odt-mega__panel" id="odt-panel-<?php echo (int) $i; ?>" hidden>
			<div class="odt-mega__inner">
				<div class="odt-mega__head">
					<span class="odt-mega__title"><?php echo esc_html( $node['term']->description ?: $node['term']->name ); ?></span>
					<a class="odt-mega__all" href="<?php echo esc_url( get_term_link( $node['term'] ) ); ?>"><?php esc_html_e( 'View all', 'odontic' ); ?></a>
				</div>
				<ul class="odt-mega__grid">
					<?php foreach ( $node['kids'] as $kid ) : ?>
						<li>
							<a class="odt-mega__tile" href="<?php echo esc_url( get_term_link( $kid ) ); ?>">
								<span class="odt-mega__thumb"><?php echo odontic_term_thumb( $kid ); // phpcs:ignore ?></span>
								<span class="odt-mega__name"><?php echo esc_html( $kid->name ); ?></span>
								<?php if ( $kid->description ) : ?>
									<span class="odt-mega__desc"><?php echo esc_html( $kid->description ); ?></span>
								<?php endif; ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	<?php endforeach; ?>
</nav>
