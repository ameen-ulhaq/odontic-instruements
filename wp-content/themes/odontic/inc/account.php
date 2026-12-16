<?php
/**
 * My account: menu, dashboard and login/register helpers.
 */
defined( 'ABSPATH' ) || exit;

add_filter( 'woocommerce_account_menu_items', function ( $items ) {
	unset( $items['downloads'], $items['payment-methods'] );
	return $items;
}, 20 );

add_filter( 'woocommerce_account_menu_item_classes', function ( $classes, $endpoint ) {
	$classes[] = 'odt-acc-' . sanitize_html_class( $endpoint );
	return $classes;
}, 10, 2 );

// Replace the default dashboard text.
function odt_account_dashboard() {
	$user   = wp_get_current_user();
	$name   = $user->first_name ? $user->first_name : $user->display_name;
	$orders = wc_get_orders( array( 'customer' => $user->ID, 'limit' => -1, 'return' => 'ids' ) );
	$cust   = new WC_Customer( $user->ID );
	$addr   = 0;
	if ( $cust->get_billing_address_1() ) { $addr++; }
	if ( $cust->get_shipping_address_1() ) { $addr++; }
	$recent = wc_get_orders( array( 'customer' => $user->ID, 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );
	?>
	<div class="odt-dash">
		<h2 class="odt-dash__hello"><?php echo esc_html( sprintf( __( 'Hello, %s', 'odontic' ), $name ) ); ?></h2>
		<p class="odt-dash__sub"><?php esc_html_e( 'From your account you can view orders, manage addresses and edit your details.', 'odontic' ); ?></p>
		<div class="odt-dash__stats">
			<div class="odt-dash__stat"><strong><?php echo (int) count( $orders ); ?></strong><span><?php esc_html_e( 'Orders placed', 'odontic' ); ?></span></div>
			<div class="odt-dash__stat"><strong><?php echo (int) $addr; ?></strong><span><?php esc_html_e( 'Saved addresses', 'odontic' ); ?></span></div>
		</div>
		<div class="odt-dash__recent">
			<div class="odt-dash__rhead"><h3><?php esc_html_e( 'Recent orders', 'odontic' ); ?></h3><a href="<?php echo esc_url( wc_get_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View all', 'odontic' ); ?></a></div>
			<?php if ( $recent ) : ?>
			<table class="odt-dash__table">
				<thead><tr><th><?php esc_html_e( 'Order', 'odontic' ); ?></th><th><?php esc_html_e( 'Date', 'odontic' ); ?></th><th><?php esc_html_e( 'Status', 'odontic' ); ?></th><th><?php esc_html_e( 'Total', 'odontic' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $recent as $o ) : ?>
					<tr>
						<td data-label="<?php esc_attr_e( 'Order', 'odontic' ); ?>"><strong>#<?php echo esc_html( $o->get_order_number() ); ?></strong></td>
						<td data-label="<?php esc_attr_e( 'Date', 'odontic' ); ?>"><?php echo esc_html( wc_format_datetime( $o->get_date_created() ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Status', 'odontic' ); ?>"><span class="odt-status odt-status--<?php echo esc_attr( $o->get_status() ); ?>"><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></span></td>
						<td data-label="<?php esc_attr_e( 'Total', 'odontic' ); ?>" class="odt-dash__total"><?php echo wp_kses_post( $o->get_formatted_order_total() ); ?></td>
						<td class="odt-dash__view"><a href="<?php echo esc_url( $o->get_view_order_url() ); ?>"><?php esc_html_e( 'View', 'odontic' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php else : ?>
			<p class="odt-dash__empty"><?php esc_html_e( 'No orders yet.', 'odontic' ); ?> <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Browse the shop', 'odontic' ); ?></a></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

// Swap the default dashboard template for the themed one.
add_filter( 'wc_get_template', function ( $template, $name ) {
	if ( 'myaccount/dashboard.php' === $name ) {
		return get_theme_file_path( 'inc/dashboard-template.php' );
	}
	return $template;
}, 10, 2 );

// Logged-out account page: titles and intro lines.
add_filter( 'render_block_core/heading', function ( $html ) {
	if ( is_account_page() && ! is_user_logged_in() && ! is_wc_endpoint_url() && false !== strpos( $html, 'odt-shop__title' ) ) {
		return str_replace( '>My account<', '>Log in or register<', $html );
	}
	if ( is_account_page() && ! is_user_logged_in() && is_wc_endpoint_url( 'lost-password' ) && false !== strpos( $html, 'odt-shop__title' ) ) {
		return str_replace( '>My account<', '>Reset password<', $html );
	}
	return $html;
} );

add_filter( 'gettext', function ( $text, $orig, $domain ) {
	if ( 'woocommerce' !== $domain || is_admin() ) {
		return $text;
	}
	$map = array(
		'Login'              => 'Log in',
		'Register'           => 'Create an account',
		'Username or email address' => 'Email',
		'Email address'      => 'Email',
		'Remember me'        => 'Remember me',
		'Lost your password?' => 'Forgot password?',
	);
	return $map[ $orig ] ?? $text;
}, 10, 3 );

add_action( 'woocommerce_login_form_start', function () {
	echo '<p class="odt-auth__sub">' . esc_html__( 'Welcome back. Enter your details to continue.', 'odontic' ) . '</p>';
} );
add_action( 'woocommerce_register_form_start', function () {
	echo '<p class="odt-auth__sub">' . esc_html__( 'Track orders, save addresses and check out faster.', 'odontic' ) . '</p>';
} );
