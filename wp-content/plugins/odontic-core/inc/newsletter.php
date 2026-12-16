<?php
/**
 * Newsletter signup: no-JavaScript fallback for Fluent Forms form 7 (free version).
 *
 * Fluent Forms submits over AJAX only. With JavaScript off, the browser POSTs the form to the current page.
 * This hands that POST to Fluent Forms' own submission service (same validation, honeypot, entry storage and
 * notification as the AJAX path), then redirects back to the footer band with a short status message
 * (post, redirect, get). With JavaScript on, none of this runs.
 *
 * @package odontic-core
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'ODONTIC_NEWSLETTER_FORM_ID' ) ) {
	define( 'ODONTIC_NEWSLETTER_FORM_ID', 7 );
}

/**
 * Status messages shown after a no-JS submit. Keys are the only values accepted in ?odt_nl=.
 *
 * @return array<string,string>
 */
function odontic_newsletter_messages() {
	return array(
		'ok'      => __( 'Thanks, you are signed up. We will only email you about instruments, offers and product updates.', 'odontic-core' ),
		'email'   => __( 'Enter a valid email address.', 'odontic-core' ),
		'consent' => __( 'Tick the box to agree before subscribing.', 'odontic-core' ),
		'error'   => __( 'Sorry, we could not sign you up. Please try again.', 'odontic-core' ),
	);
}

add_action(
	'template_redirect',
	function () {
		global $wp;
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		$id    = (int) ODONTIC_NEWSLETTER_FORM_ID;
		$nonce = '_fluentform_' . $id . '_fluentformnonce';
		// Only the plain POST of this form. Fluent Forms' own AJAX goes to admin-ajax.php and never reaches here.
		if ( ! isset( $_POST[ $nonce ] ) || ! class_exists( '\FluentForm\App\Services\Form\SubmissionHandlerService' ) ) {
			return;
		}

		$data                     = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Fluent Forms verifies its own nonce.
		$data['_wp_http_referer'] = '';
		$status                   = 'ok';
		try {
			( new \FluentForm\App\Services\Form\SubmissionHandlerService() )->handleSubmission( $data, $id );
		} catch ( \FluentForm\Framework\Validator\ValidationException $e ) {
			$errors = (array) $e->errors();
			if ( isset( $errors['errors'] ) && is_array( $errors['errors'] ) ) {
				$errors = $errors['errors']; // Fluent Forms wraps field errors in an "errors" key.
			}
			$status = isset( $errors['email'] ) ? 'email' : ( isset( $errors['consent'] ) ? 'consent' : 'error' );
		} catch ( \Throwable $e ) {
			$status = 'error';
		}

		$back = home_url( '' !== $wp->request ? '/' . trailingslashit( $wp->request ) : '/' );
		wp_safe_redirect( add_query_arg( 'odt_nl', $status, $back ) . '#newsletter' );
		exit;
	},
	1
);

/**
 * With JavaScript, show Fluent Forms' inline messages instead of the browser's pop-up.
 * Without JavaScript this never runs, so the browser's own check stays as the fallback.
 */
function odontic_newsletter_novalidate() {
	wp_print_inline_script_tag( "document.querySelectorAll('form.fluent_form_" . (int) ODONTIC_NEWSLETTER_FORM_ID . "').forEach(function(f){f.noValidate=true;});" );
}

// Print the status line above the form after a no-JS submit.
add_action(
	'fluentform/before_form_render',
	function ( $form ) {
		if ( ! isset( $form->id ) || (int) $form->id !== (int) ODONTIC_NEWSLETTER_FORM_ID ) {
			return;
		}
		add_action( 'wp_footer', 'odontic_newsletter_novalidate', 100 );
		$key      = isset( $_GET['odt_nl'] ) ? sanitize_key( wp_unslash( $_GET['odt_nl'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag.
		$messages = odontic_newsletter_messages();
		if ( '' === $key || ! isset( $messages[ $key ] ) ) {
			return;
		}
		printf(
			'<p class="odt-nl-notice odt-nl-notice--%1$s" role="status">%2$s</p>',
			'ok' === $key ? 'ok' : 'error',
			esc_html( $messages[ $key ] )
		);
	}
);
