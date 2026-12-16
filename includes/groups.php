<?php

defined( 'ABSPATH' ) || exit;

function fieldkit_register_group_type() {
	$capabilities = array(
		'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts',
		'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts',
		'delete_published_posts', 'delete_others_posts', 'edit_private_posts',
		'edit_published_posts', 'create_posts',
	);

	register_post_type(
		'fieldkit_group',
		array(
			'labels'       => array(
				'name'          => __( 'Field Groups', 'custom-wp-fieldkit' ),
				'singular_name' => __( 'Field Group', 'custom-wp-fieldkit' ),
				'menu_name'     => __( 'Fieldkit', 'custom-wp-fieldkit' ),
				'add_new_item'  => __( 'Add Field Group', 'custom-wp-fieldkit' ),
				'edit_item'     => __( 'Edit Field Group', 'custom-wp-fieldkit' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'rewrite'      => false,
			'query_var'    => false,
			'supports'     => array( 'title' ),
			'menu_icon'    => 'dashicons-feedback',
			'capabilities' => array_fill_keys( $capabilities, 'manage_options' ),
			'map_meta_cap' => false,
		)
	);
}

function fieldkit_field_types() {
	return array(
		'text'     => __( 'Text', 'custom-wp-fieldkit' ),
		'textarea' => __( 'Textarea', 'custom-wp-fieldkit' ),
		'number'   => __( 'Number', 'custom-wp-fieldkit' ),
		'email'    => __( 'Email', 'custom-wp-fieldkit' ),
		'url'      => __( 'URL', 'custom-wp-fieldkit' ),
		'select'   => __( 'Select', 'custom-wp-fieldkit' ),
		'checkbox' => __( 'Checkbox', 'custom-wp-fieldkit' ),
		'toggle'   => __( 'True / False', 'custom-wp-fieldkit' ),
		'image'    => __( 'Image', 'custom-wp-fieldkit' ),
		'repeater' => __( 'Repeater', 'custom-wp-fieldkit' ),
	);
}

function fieldkit_supported_post_types() {
	$types = get_post_types( array( 'show_ui' => true ), 'objects' );
	unset( $types['fieldkit_group'] );
	return array_filter(
		$types,
		static function ( $type ) {
			return ! $type->_builtin || in_array( $type->name, array( 'post', 'page' ), true );
		}
	);
}

function fieldkit_get_groups( $post_type ) {
	return get_posts(
		array(
			'post_type'      => 'fieldkit_group',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title ID',
			'order'          => 'ASC',
			'meta_key'       => '_fieldkit_post_types',
			'meta_value'     => '"' . $post_type . '"',
			'meta_compare'   => 'LIKE',
		)
	);
}

function fieldkit_render_group( $group ) {
	$fields = get_post_meta( $group->ID, '_fieldkit_fields', true );
	$types  = (array) get_post_meta( $group->ID, '_fieldkit_post_types', true );
	wp_nonce_field( 'fieldkit_group_' . $group->ID, 'fieldkit_group_nonce' );
	?>
	<fieldset class="fieldkit-locations">
		<legend><strong><?php esc_html_e( 'Post types', 'custom-wp-fieldkit' ); ?></strong></legend>
		<?php foreach ( fieldkit_supported_post_types() as $type ) : ?>
			<label>
				<input type="checkbox" name="fieldkit_post_types[]" value="<?php echo esc_attr( $type->name ); ?>" <?php checked( in_array( $type->name, $types, true ) ); ?>>
				<?php echo esc_html( $type->label ); ?>
			</label>
		<?php endforeach; ?>
	</fieldset>
	<p><?php echo esc_html( sprintf( __( 'Group ID: %d', 'custom-wp-fieldkit' ), $group->ID ) ); ?></p>
	<div data-fieldkit-list data-fieldkit-token="__field__">
		<div data-fieldkit-items>
			<?php foreach ( (array) $fields as $index => $field ) : ?>
				<?php if ( is_array( $field ) ) : ?>
					<?php fieldkit_render_definition( $field, 'fieldkit_fields[' . $index . ']' ); ?>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<template data-fieldkit-template><?php fieldkit_render_definition( array(), 'fieldkit_fields[__field__]' ); ?></template>
		<button type="button" class="button" data-fieldkit-action="add"><?php esc_html_e( 'Add field', 'custom-wp-fieldkit' ); ?></button>
	</div>
	<input type="hidden" name="fieldkit_group_complete" value="1">
	<?php
}

function fieldkit_render_definition( array $field, $prefix, $is_subfield = false ) {
	$type        = $field['type'] ?? 'text';
	$has_choices = 'select' === $type || 'checkbox' === $type;
	$types       = fieldkit_field_types();
	if ( $is_subfield ) {
		unset( $types['repeater'] );
	}
	?>
	<div class="fieldkit-card" data-fieldkit-item data-fieldkit-definition>
		<div class="fieldkit-definition">
			<label>
				<?php esc_html_e( 'Label', 'custom-wp-fieldkit' ); ?>
				<input type="text" name="<?php echo esc_attr( $prefix ); ?>[label]" value="<?php echo esc_attr( $field['label'] ?? '' ); ?>">
			</label>
			<label>
				<?php esc_html_e( 'Field name', 'custom-wp-fieldkit' ); ?>
				<input type="text" name="<?php echo esc_attr( $prefix ); ?>[name]" value="<?php echo esc_attr( $field['name'] ?? '' ); ?>" pattern="[a-z][a-z0-9_]*" maxlength="64"
					title="<?php esc_attr_e( 'Start with a lowercase letter. Use lowercase letters, digits, and underscores.', 'custom-wp-fieldkit' ); ?>">
			</label>
			<label>
				<?php esc_html_e( 'Type', 'custom-wp-fieldkit' ); ?>
				<select name="<?php echo esc_attr( $prefix ); ?>[type]" aria-label="<?php esc_attr_e( 'Type', 'custom-wp-fieldkit' ); ?>" data-fieldkit-type>
					<?php foreach ( $types as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $type, $value ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
		<fieldset data-fieldkit-choices <?php disabled( ! $has_choices ); ?> <?php echo $has_choices ? '' : 'hidden'; ?>>
			<label>
				<?php esc_html_e( 'Choices, one per line', 'custom-wp-fieldkit' ); ?>
				<textarea rows="3" name="<?php echo esc_attr( $prefix ); ?>[choices]"><?php echo esc_textarea( implode( "\n", $field['choices'] ?? array() ) ); ?></textarea>
			</label>
		</fieldset>
		<?php if ( ! $is_subfield ) : ?>
			<fieldset class="fieldkit-subfields" data-fieldkit-subfields <?php disabled( 'repeater' !== $type ); ?> <?php echo 'repeater' === $type ? '' : 'hidden'; ?>>
				<legend><strong><?php esc_html_e( 'Subfields', 'custom-wp-fieldkit' ); ?></strong></legend>
				<div data-fieldkit-list data-fieldkit-token="__subfield__">
					<div data-fieldkit-items>
						<?php foreach ( $field['subfields'] ?? array() as $index => $subfield ) : ?>
							<?php fieldkit_render_definition( $subfield, $prefix . '[subfields][' . $index . ']', true ); ?>
						<?php endforeach; ?>
					</div>
					<template data-fieldkit-template><?php fieldkit_render_definition( array(), $prefix . '[subfields][__subfield__]', true ); ?></template>
					<button type="button" class="button" data-fieldkit-action="add"><?php esc_html_e( 'Add subfield', 'custom-wp-fieldkit' ); ?></button>
				</div>
			</fieldset>
		<?php endif; ?>
		<?php fieldkit_render_item_buttons( __( 'Remove field', 'custom-wp-fieldkit' ) ); ?>
	</div>
	<?php
}

function fieldkit_render_item_buttons( $remove_label ) {
	?>
	<div class="fieldkit-actions">
		<button type="button" class="button" data-fieldkit-action="up"><?php esc_html_e( 'Move up', 'custom-wp-fieldkit' ); ?></button>
		<button type="button" class="button" data-fieldkit-action="down"><?php esc_html_e( 'Move down', 'custom-wp-fieldkit' ); ?></button>
		<button type="button" class="button" data-fieldkit-action="remove"><?php echo esc_html( $remove_label ); ?></button>
	</div>
	<?php
}

function fieldkit_clean_definitions( array $definitions, $is_subfield = false ) {
	$types  = fieldkit_field_types();
	$fields = array();
	foreach ( $definitions as $definition ) {
		$name  = $definition['name'] ?? '';
		$label = sanitize_text_field( $definition['label'] ?? '' );
		$type  = $definition['type'] ?? '';
		if ( ! is_string( $name ) || ! preg_match( '/\A[a-z][a-z0-9_]{0,63}\z/', $name ) || '' === $label || isset( $fields[ $name ] ) ) {
			return new WP_Error( 'name', __( 'Field names must be unique within their list and use lowercase letters, digits, and underscores. Each field needs a label.', 'custom-wp-fieldkit' ) );
		}
		if ( ! is_string( $type ) || ! isset( $types[ $type ] ) || ( $is_subfield && 'repeater' === $type ) ) {
			return new WP_Error( 'type', __( 'One of the field types is invalid.', 'custom-wp-fieldkit' ) );
		}
		$field = array( 'name' => $name, 'label' => $label, 'type' => $type );
		if ( 'select' === $type || 'checkbox' === $type ) {
			$choices          = sanitize_textarea_field( $definition['choices'] ?? '' );
			$field['choices'] = array_values( array_unique( array_filter( array_map( 'trim', explode( "\n", $choices ) ), 'strlen' ) ) );
			if ( ! $field['choices'] ) {
				return new WP_Error( 'choices', __( 'Select and checkbox fields need at least one choice.', 'custom-wp-fieldkit' ) );
			}
		}
		if ( 'repeater' === $type ) {
			$subfields = fieldkit_clean_definitions( (array) ( $definition['subfields'] ?? array() ), true );
			if ( is_wp_error( $subfields ) ) {
				return $subfields;
			}
			if ( ! $subfields ) {
				return new WP_Error( 'subfields', __( 'Each repeater needs at least one subfield.', 'custom-wp-fieldkit' ) );
			}
			$field['subfields'] = $subfields;
		}
		$fields[ $name ] = $field;
	}
	return array_values( $fields );
}

function fieldkit_save_group( $group_id ) {
	if ( ! isset( $_POST['fieldkit_group_nonce'], $_POST['fieldkit_group_complete'] )
		|| '1' !== $_POST['fieldkit_group_complete']
		|| ! is_string( $_POST['fieldkit_group_nonce'] )
		|| ! wp_verify_nonce( wp_unslash( $_POST['fieldkit_group_nonce'] ), 'fieldkit_group_' . $group_id )
		|| ! current_user_can( 'edit_post', $group_id )
		|| wp_is_post_autosave( $group_id )
		|| wp_is_post_revision( $group_id ) ) {
		return;
	}

	$fields = fieldkit_clean_definitions( (array) wp_unslash( $_POST['fieldkit_fields'] ?? array() ) );
	if ( is_wp_error( $fields ) ) {
		add_filter(
			'redirect_post_location',
			static function ( $location ) use ( $fields ) {
				return add_query_arg( 'fieldkit_error', rawurlencode( $fields->get_error_message() ), $location );
			}
		);
		return;
	}

	$types = array_intersect(
		array_keys( fieldkit_supported_post_types() ),
		array_filter( (array) wp_unslash( $_POST['fieldkit_post_types'] ?? array() ), 'is_string' )
	);
	update_post_meta( $group_id, '_fieldkit_post_types', array_values( $types ) );
	update_post_meta( $group_id, '_fieldkit_fields', wp_slash( $fields ) );
}

function fieldkit_group_save_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'fieldkit_group' !== $screen->post_type || ! isset( $_GET['fieldkit_error'] ) || ! is_string( $_GET['fieldkit_error'] ) ) {
		return;
	}
	printf(
		'<div class="notice notice-error"><p>%s %s</p></div>',
		esc_html__( 'Field settings were not saved.', 'custom-wp-fieldkit' ),
		esc_html( wp_unslash( $_GET['fieldkit_error'] ) )
	);
}
