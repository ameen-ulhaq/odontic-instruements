<?php
/**
 * Newsletter signup (Fluent Forms FREE). Fixed form ID 7, referenced by parts/footer.html and odontic-core.
 * Created only when ID 7 does not exist. Never edits an existing form, its settings or its entries.
 *
 * Stable contract for a later CRM integration (see docs/NEWSLETTER.md):
 *   form id 7, field names `email` and `consent`.
 * Only free Fluent Forms elements are used: Email Address, GDPR Agreement (consent checkbox), submit button.
 * The notification goes to {wp.admin_email} (Settings > General), so it is a setting, not a literal address.
 */
global $wpdb;
$t  = $wpdb->prefix . 'fluentform_forms';
$id = 7;
if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE id = %d", $id ) ) ) {
	echo "exists $id\n";
	return;
}

$required = static function ( $msg ) {
	return [ 'value' => true, 'message' => $msg, 'global' => false ];
};

$email = [
	'index'          => 1,
	'element'        => 'input_email',
	'attributes'     => [ 'type' => 'email', 'name' => 'email', 'value' => '', 'id' => '', 'class' => '', 'placeholder' => 'Your email address', 'autocomplete' => 'email' ],
	'settings'       => [
		'container_class'   => 'odt-ff-email',
		'label'             => 'Email address',
		'label_placement'   => '',
		'help_message'      => '',
		'admin_field_label' => 'Email',
		'prefix_icon'       => '',
		'suffix_icon'       => '',
		'validation_rules'  => [
			'required' => $required( 'Enter your email address.' ),
			'email'    => [ 'value' => true, 'message' => 'Enter a valid email address.', 'global' => false ],
		],
		'conditional_logics' => [],
	],
	'editor_options' => [ 'title' => 'Email Address', 'icon_class' => 'ff-edit-email', 'template' => 'inputText' ],
	'uniqElKey'      => 'el_1700007001',
];

$consent = [
	'index'          => 2,
	'element'        => 'gdpr_agreement',
	'attributes'     => [ 'type' => 'checkbox', 'name' => 'consent', 'value' => false, 'class' => 'ff_gdpr_field' ],
	'settings'       => [
		'label'                  => 'Consent',
		'tnc_html'               => 'I agree to receive emails from Odontic Instruments. You can unsubscribe at any time.',
		'admin_field_label'      => 'Consent to receive emails',
		'has_checkbox'           => true,
		'container_class'        => 'odt-ff-consent',
		'validation_rules'       => [ 'required' => $required( 'Tick the box to agree before subscribing.' ) ],
		'required_field_message' => '',
		'conditional_logics'     => [],
	],
	'editor_options' => [ 'title' => 'GDPR Agreement', 'icon_class' => 'ff-edit-gdpr', 'template' => 'termsCheckbox' ],
	'uniqElKey'      => 'el_1700007002',
];

$form = [
	'fields'       => [ $email, $consent ],
	'submitButton' => [
		'uniqElKey'      => 'el_1700007999',
		'element'        => 'button',
		'attributes'     => [ 'type' => 'submit', 'class' => '' ],
		'settings'       => [
			'align' => 'left', 'button_style' => 'default', 'container_class' => 'odt-ff-submit', 'help_message' => '',
			'background_color' => '#01467B', 'button_size' => 'md', 'color' => '#ffffff',
			'button_ui' => [ 'type' => 'default', 'text' => 'Subscribe', 'img_url' => '' ],
			'normal_styles' => [], 'hover_styles' => [], 'current_state' => 'normal_styles',
		],
		'editor_options' => [ 'title' => 'Submit Button' ],
	],
];

$wpdb->insert(
	$t,
	[
		'id'                  => $id,
		'title'               => 'Newsletter signup',
		'status'              => 'published',
		'appearance_settings' => '',
		'form_fields'         => wp_json_encode( $form ),
		'has_payment'         => 0,
		'type'                => 'form',
		'conditions'          => '',
		'created_by'          => 1,
		'created_at'          => current_time( 'mysql' ),
		'updated_at'          => current_time( 'mysql' ),
	]
);
echo "form $id\n";

$m = $wpdb->prefix . 'fluentform_form_meta';
$wpdb->insert( $m, [ 'form_id' => $id, 'meta_key' => '_primary_email_field', 'value' => 'email' ] );
$wpdb->insert(
	$m,
	[
		'form_id'  => $id,
		'meta_key' => 'formSettings',
		'value'    => wp_json_encode(
			[
				'confirmation' => [ 'redirectTo' => 'samePage', 'messageToShow' => '<p>Thanks, you are signed up. We will only email you about instruments, offers and product updates.</p>', 'customPage' => null, 'samePageFormBehavior' => 'reset_form', 'customUrl' => null ],
				'restrictions' => [ 'limitNumberOfEntries' => [ 'enabled' => false ], 'scheduleForm' => [ 'enabled' => false ], 'requireLogin' => [ 'enabled' => false ], 'denyEmptySubmission' => [ 'enabled' => false ] ],
				'layout'       => [ 'labelPlacement' => 'top', 'helpMessagePlacement' => 'with_label', 'errorMessagePlacement' => 'stackToBottom', 'cssClassName' => 'odt-ff odt-ff--newsletter' ],
			]
		),
	]
);
$notif = [
	'name'         => 'Newsletter signup (admin)',
	'sendTo'       => [ 'type' => 'email', 'email' => '{wp.admin_email}', 'field' => '', 'routing' => [] ],
	'fromName'     => 'Odontic Instruments',
	'fromEmail'    => '',
	'replyTo'      => '{inputs.email}',
	'bcc'          => '',
	'subject'      => 'New newsletter signup: {inputs.email}',
	'message'      => '<p>New newsletter signup.</p><p>Email: {inputs.email}<br>Consent given: {inputs.consent}<br>Date: {submission.created_at}<br>Entry: {submission.admin_view_url}</p>',
	'status'       => true,
	'attachments'  => [],
	'conditionals' => [ 'status' => false, 'type' => 'all', 'conditions' => [] ],
];
$wpdb->insert( $m, [ 'form_id' => $id, 'meta_key' => 'notifications', 'value' => wp_json_encode( $notif ) ] );

// Free anti-spam: honeypot. The global setting is off on a fresh install, so switch it on only when it was never set.
$g = get_option( '_fluentform_global_form_settings' );
$g = is_array( $g ) ? $g : [];
if ( ! isset( $g['misc']['honeypotStatus'] ) ) {
	$g['misc']['honeypotStatus'] = 'yes';
	update_option( '_fluentform_global_form_settings', $g );
	echo "honeypot enabled\n";
}
