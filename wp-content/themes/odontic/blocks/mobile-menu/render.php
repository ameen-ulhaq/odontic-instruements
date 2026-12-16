<?php
/**
 * Mobile category drawer with drill-down panels.
 *
 * @package odontic
 */

$tree = odontic_menu_tree();
if ( ! $tree ) {
	return;
}
$wrapper = get_block_wrapper_attributes( array( 'class' => 'odt-mm' ) );
$shop    = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$account = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/my-account/' );
$close   = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
$chev    = odontic_chevron( 'right', 16 );

/**
 * One drill-down row (link or button).
 */
$row = function ( $term, $tag_attrs, $tag, $sub = '' ) use ( $chev ) {
	return '<' . $tag . ' class="odt-mm__row" ' . $tag_attrs . '>'
		. '<span class="odt-mm__thumb">' . odontic_term_thumb( $term ) . '</span>'
		. '<span class="odt-mm__name">' . esc_html( $term->parent ? $term->name : odontic_full_label( $term ) ) . ( $sub ? '<small>' . esc_html( $sub ) . '</small>' : '' ) . '</span>'
		. $chev . '</' . $tag . '>';
};
?>
<div <?php echo $wrapper; // phpcs:ignore ?>>
	<button type="button" class="odt-mm__open" aria-expanded="false" aria-controls="odt-mm-drawer" aria-label="<?php esc_attr_e( 'Open menu', 'odontic' ); ?>">
		<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
	</button>
	<div class="odt-mm__drawer" id="odt-mm-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Menu', 'odontic' ); ?>" hidden>
		<div class="odt-mm__track">
			<section class="odt-mm__panel odt-mm__panel--root">
				<div class="odt-mm__bar">
					<a class="odt-mm__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo do_blocks( '<!-- wp:pattern {"slug":"odontic/logo"} /-->' ); // phpcs:ignore ?></a>
					<button type="button" class="odt-mm__close" aria-label="<?php esc_attr_e( 'Close menu', 'odontic' ); ?>"><?php echo $close; // phpcs:ignore ?></button>
				</div>
				<div class="odt-mm__scroll">
					<form class="odt-mm__search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<input type="search" name="s" placeholder="<?php esc_attr_e( 'Search instruments, kits, SKU', 'odontic' ); ?>" aria-label="<?php esc_attr_e( 'Search products', 'odontic' ); ?>" />
						<input type="hidden" name="post_type" value="product" />
						<button type="submit" aria-label="<?php esc_attr_e( 'Search', 'odontic' ); ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg></button>
					</form>
					<a class="odt-mm__all" href="<?php echo esc_url( $shop ); ?>"><span><?php esc_html_e( 'All products', 'odontic' ); ?></span><?php echo $chev; // phpcs:ignore ?></a>
					<ul class="odt-mm__list">
						<?php foreach ( $tree as $i => $node ) : ?>
							<li>
								<?php
								if ( $node['kids'] ) {
									echo $row( $node['term'], 'data-target="odt-mm-' . (int) $i . '" aria-expanded="false" type="button"', 'button' ); // phpcs:ignore
								} else {
									echo $row( $node['term'], 'href="' . esc_url( get_term_link( $node['term'] ) ) . '"', 'a' ); // phpcs:ignore
								}
								?>
							</li>
						<?php endforeach; ?>
					</ul>
					<ul class="odt-mm__links">
						<li><a href="<?php echo esc_url( home_url( '/about/' ) ); ?>"><?php esc_html_e( 'About', 'odontic' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'Contact', 'odontic' ); ?></a></li>
						<li><a href="<?php echo esc_url( trailingslashit( $account ) . 'orders/' ); ?>"><?php esc_html_e( 'Track order', 'odontic' ); ?></a></li>
						<li><a href="<?php echo esc_url( $account ); ?>"><?php esc_html_e( 'Log in / Register', 'odontic' ); ?></a></li>
					</ul>
					<div class="odt-mm__currency"><span><?php esc_html_e( 'Currency', 'odontic' ); ?></span><?php echo do_shortcode( '[yaycurrency-switcher]' ); // phpcs:ignore ?></div>
				</div>
			</section>
			<?php foreach ( $tree as $i => $node ) : ?>
				<?php
				if ( ! $node['kids'] ) {
					continue;
				}
				$all_label = sprintf(
					/* translators: %s: category name */
					__( 'View all %s', 'odontic' ),
					preg_replace( '/ (Instruments|Tools)$/', '', odontic_full_label( $node['term'] ) )
				);
				?>
				<section class="odt-mm__panel odt-mm__panel--sub" id="odt-mm-<?php echo (int) $i; ?>" aria-hidden="true" inert>
					<div class="odt-mm__bar">
						<button type="button" class="odt-mm__back"><?php echo odontic_chevron( 'left', 16 ); // phpcs:ignore ?><span><?php esc_html_e( 'Menu', 'odontic' ); ?></span></button>
						<button type="button" class="odt-mm__close" aria-label="<?php esc_attr_e( 'Close menu', 'odontic' ); ?>"><?php echo $close; // phpcs:ignore ?></button>
					</div>
					<div class="odt-mm__scroll">
						<h2 class="odt-mm__title"><?php echo esc_html( odontic_full_label( $node['term'] ) ); ?></h2>
						<a class="odt-mm__all" href="<?php echo esc_url( get_term_link( $node['term'] ) ); ?>"><span><?php echo esc_html( $all_label ); ?></span><?php echo $chev; // phpcs:ignore ?></a>
						<ul class="odt-mm__list">
							<?php foreach ( $node['kids'] as $kid ) : ?>
								<li><?php echo $row( $kid, 'href="' . esc_url( get_term_link( $kid ) ) . '"', 'a', $kid->description ); // phpcs:ignore ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
</div>
