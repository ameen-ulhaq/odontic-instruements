<?php
global $wpdb;
$t = $wpdb->prefix . 'fluentform_forms';
$exists = $wpdb->get_var( "SELECT id FROM $t WHERE title='Wholesale quote'" );
if ( $exists ) { echo "exists $exists\n"; return; }
$n = 0;
function qf( $el, $name, $label, $ph, $req = false, $attrs = [] ) {
	global $n; $n++;
	$titles = [ 'input_text' => [ 'Text', 'ff-edit-text', 'inputText' ], 'input_email' => [ 'Email', 'ff-edit-email', 'inputText' ], 'input_number' => [ 'Numeric Field', 'ff-edit-numeric', 'inputText' ], 'textarea' => [ 'Text Area', 'ff-edit-textarea', 'inputTextarea' ], 'input_hidden' => [ 'Hidden Field', 'ff-edit-hidden', 'inputHidden' ] ];
	$tt = $titles[ $el ];
	$a = array_merge( [ 'type' => $el === 'input_email' ? 'email' : ( $el === 'input_number' ? 'number' : ( $el === 'input_hidden' ? 'hidden' : 'text' ) ), 'name' => $name, 'value' => '', 'id' => '', 'class' => '', 'placeholder' => $ph ], $attrs );
	if ( $el === 'textarea' ) { unset( $a['type'] ); $a['rows'] = 3; $a['cols'] = 2; }
	$s = [ 'container_class' => '', 'label' => $label, 'label_placement' => '', 'help_message' => '', 'admin_field_label' => $label, 'validation_rules' => [ 'required' => [ 'value' => $req, 'message' => 'This field is required' ] ], 'conditional_logics' => [] ];
	return [ 'index' => $n, 'element' => $el, 'attributes' => $a, 'settings' => $s, 'editor_options' => [ 'title' => $tt[0], 'icon_class' => $tt[1], 'template' => $tt[2] ], 'uniqElKey' => 'el_' . ( 1700001000 + $n ) ];
}
function qrow( $a, $b ) {
	global $n; $n++;
	$cols = [];
	foreach ( [ $a, $b ] as $x ) { $cols[] = [ 'width' => 50, 'fields' => [ $x ] ]; }
	return [ 'index' => $n, 'element' => 'container', 'attributes' => [], 'settings' => [ 'container_class' => '', 'conditional_logics' => [] ], 'editor_options' => [ 'title' => 'Two Column Container', 'icon_class' => 'ff-edit-column-2' ], 'columns' => $cols, 'uniqElKey' => 'el_' . ( 1700001100 + $n ) ];
}
$fields = [
	qf( 'input_text', 'full_name', 'Your name', 'Your name', true ),
	qrow( qf( 'input_number', 'quantity', 'Quantity needed', 'Quantity needed', true, [ 'min' => 1 ] ), qf( 'input_email', 'business_email', 'Business email', 'Business email', true ) ),
	qf( 'textarea', 'message', 'Message', 'Anything we should know? (optional)', false ),
	qf( 'input_hidden', 'product_title', 'Product', '', false, [ 'value' => '{embed_post.post_title}' ] ),
	qf( 'input_hidden', 'product_url', 'Product URL', '', false, [ 'value' => '{embed_post.permalink}' ] ),
];
$form = [ 'fields' => $fields, 'submitButton' => [ 'uniqElKey' => 'el_1700001999', 'element' => 'button', 'attributes' => [ 'type' => 'submit', 'class' => '' ], 'settings' => [ 'align' => 'left', 'button_style' => 'default', 'container_class' => '', 'help_message' => '', 'background_color' => '#0B7A52', 'button_size' => 'md', 'color' => '#ffffff', 'button_ui' => [ 'type' => 'default', 'text' => 'Request wholesale quote', 'img_url' => '' ], 'normal_styles' => [], 'hover_styles' => [], 'current_state' => 'normal_styles' ], 'editor_options' => [ 'title' => 'Submit Button' ] ] ];
$wpdb->insert( $t, [ 'id' => 4, 'title' => 'Wholesale quote', 'status' => 'published', 'appearance_settings' => '', 'form_fields' => wp_json_encode( $form ), 'has_payment' => 0, 'type' => 'form', 'conditions' => '', 'created_by' => 1, 'created_at' => current_time( 'mysql' ), 'updated_at' => current_time( 'mysql' ) ] );
$id = 4;
echo "form $id\n";
$m = $wpdb->prefix . 'fluentform_form_meta';
$wpdb->insert( $m, [ 'form_id' => $id, 'meta_key' => 'formSettings', 'value' => wp_json_encode( [ 'confirmation' => [ 'redirectTo' => 'samePage', 'messageToShow' => '<p>Thanks, your quote request has been received. We will reply within one business day.</p>', 'customPage' => null, 'samePageFormBehavior' => 'hide_form', 'customUrl' => null ], 'restrictions' => [ 'limitNumberOfEntries' => [ 'enabled' => false ], 'scheduleForm' => [ 'enabled' => false ], 'requireLogin' => [ 'enabled' => false ], 'denyEmptySubmission' => [ 'enabled' => false ] ], 'layout' => [ 'labelPlacement' => 'top', 'helpMessagePlacement' => 'with_label', 'errorMessagePlacement' => 'inline', 'cssClassName' => 'odt-ff' ] ] ) ] );
$notif = [ 'name' => 'Wholesale quote (admin)', 'sendTo' => [ 'type' => 'email', 'email' => get_option( 'admin_email' ), 'field' => '', 'routing' => [] ], 'fromName' => 'Odontic Instruements', 'fromEmail' => '', 'replyTo' => '{inputs.business_email}', 'bcc' => '', 'subject' => 'Wholesale quote request: {inputs.product_title}', 'message' => '<p>Name: {inputs.full_name}<br>Email: {inputs.business_email}<br>Quantity: {inputs.quantity}<br>Product: {inputs.product_title}<br>URL: {inputs.product_url}</p><p>{inputs.message}</p>', 'status' => true, 'attachments' => [], 'conditionals' => [ 'status' => false, 'type' => 'all', 'conditions' => [] ] ];
$wpdb->insert( $m, [ 'form_id' => $id, 'meta_key' => 'notifications', 'value' => wp_json_encode( $notif ) ] );
