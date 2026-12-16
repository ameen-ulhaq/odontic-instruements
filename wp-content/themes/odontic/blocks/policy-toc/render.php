<?php
/**
 * Page contents: lists the H2 headings of the current page. Anchors are added by inc/policy.php.
 */
$post_id = (int) ( $block->context['postId'] ?? get_the_ID() );
$content = $post_id ? get_post_field( 'post_content', $post_id ) : '';
$items   = array();
foreach ( parse_blocks( $content ) as $b ) {
	if ( 'core/heading' === $b['blockName'] && ( (int) ( $b['attrs']['level'] ?? 2 ) ) === 2 ) {
		$text = trim( wp_strip_all_tags( $b['innerHTML'] ) );
		if ( $text ) {
			$items[] = array( 'id' => ! empty( $b['attrs']['anchor'] ) ? $b['attrs']['anchor'] : sanitize_title( $text ), 'text' => $text );
		}
	}
}
if ( ! $items ) {
	return;
}
$list = '<ol class="odt-toc__list">';
foreach ( $items as $i ) {
	$list .= '<li><a href="#' . esc_attr( $i['id'] ) . '">' . esc_html( $i['text'] ) . '</a></li>';
}
$list .= '</ol>';
?>
<nav <?php echo get_block_wrapper_attributes( array( 'class' => 'odt-toc', 'aria-label' => 'Page contents' ) ); // phpcs:ignore ?>>
	<p class="odt-toc__title">Contents</p>
	<?php echo $list; // phpcs:ignore ?>
	<details class="odt-toc__m">
		<summary>On this page</summary>
		<?php echo $list; // phpcs:ignore ?>
	</details>
</nav>
