<?php

defined( 'ABSPATH' ) || exit;

function fieldkit_meta_key( $group_id, $name ) {
	return '_fieldkit_' . $group_id . '_' . $name;
}

/**
 * Read a saved value. Pass a post ID to read outside the current post.
 *
 * @param int    $group_id   Field group ID.
 * @param string $name       Field name.
 * @param int    $post_id    Optional post ID.
 * @return mixed An array for a saved repeater or checkbox, a string for a saved
 *               scalar field, or an empty string when the field has no value.
 */
function fieldkit_get_value( $group_id, $name, $post_id = 0 ) {
	$group_id = absint( $group_id );
	$post_id  = $post_id ? absint( $post_id ) : get_the_ID();
	if ( ! $group_id || ! $post_id || ! is_string( $name ) || ! preg_match( '/\A[a-z][a-z0-9_]{0,63}\z/', $name ) ) {
		return '';
	}
	return get_post_meta( $post_id, fieldkit_meta_key( $group_id, $name ), true );
}

function fieldkit_has_image( array $fields ) {
	foreach ( $fields as $field ) {
		if ( 'image' === $field['type'] || ( 'repeater' === $field['type'] && fieldkit_has_image( $field['subfields'] ) ) ) {
			return true;
		}
	}
	return false;
}

function fieldkit_values_nonce_action( $post_id, $group_id, array $fields ) {
	return 'fieldkit_values_' . $post_id . '_' . $group_id . '_' . md5( serialize( $fields ) );
}

function fieldkit_render_values( $post, $box ) {
	$group_id = $box['args']['group_id'];
	$fields   = get_post_meta( $group_id, '_fieldkit_fields', true );
	if ( ! is_array( $fields ) || ! $fields ) {
		return;
	}

	$prefix = 'fieldkit_values[' . $group_id . ']';
	wp_nonce_field( fieldkit_values_nonce_action( $post->ID, $group_id, $fields ), $prefix . '[nonce]', false );
	foreach ( $fields as $field ) {
		$name  = $field['name'];
		$value = fieldkit_get_value( $group_id, $name, $post->ID );
		fieldkit_render_value( $field, $prefix . '[fields][' . $name . ']', $value );
	}
	?>
	<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[complete]" value="1">
	<?php
}

function fieldkit_render_value( array $field, $name, $value ) {
	$type = $field['type'];
	?>
	<div class="fieldkit-value">
		<?php if ( 'repeater' === $type ) : ?>
			<fieldset>
				<legend><strong><?php echo esc_html( $field['label'] ); ?></strong></legend>
				<?php fieldkit_render_repeater( $field, $name, is_array( $value ) ? $value : array() ); ?>
			</fieldset>
		<?php elseif ( 'checkbox' === $type ) : ?>
			<fieldset>
				<legend><strong><?php echo esc_html( $field['label'] ); ?></strong></legend>
				<?php foreach ( $field['choices'] as $choice ) : ?>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[]" value="<?php echo esc_attr( $choice ); ?>"
							<?php checked( is_array( $value ) && in_array( $choice, $value, true ) ); ?>>
						<?php echo esc_html( $choice ); ?>
					</label>
				<?php endforeach; ?>
			</fieldset>
		<?php elseif ( 'image' === $type ) : ?>
			<fieldset data-fieldkit-image>
				<legend><strong><?php echo esc_html( $field['label'] ); ?></strong></legend>
				<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( absint( $value ) ?: '' ); ?>">
				<?php
				$preview = wp_get_attachment_image_url( absint( $value ), 'thumbnail' );
				?>
				<img class="fieldkit-image" <?php if ( $preview ) : ?>src="<?php echo esc_url( $preview ); ?>"<?php else : ?>hidden<?php endif; ?> alt="">
				<?php if ( current_user_can( 'upload_files' ) ) : ?>
					<div class="fieldkit-actions">
						<button type="button" class="button" data-fieldkit-image-action="choose"><?php esc_html_e( 'Choose image', 'custom-wp-fieldkit' ); ?></button>
						<button type="button" class="button" data-fieldkit-image-action="remove" <?php disabled( ! $value ); ?>><?php esc_html_e( 'Remove image', 'custom-wp-fieldkit' ); ?></button>
					</div>
				<?php endif; ?>
			</fieldset>
		<?php elseif ( 'toggle' === $type ) : ?>
			<label>
				<input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( '1' === (string) $value ); ?>>
				<?php echo esc_html( $field['label'] ); ?>
			</label>
		<?php else : ?>
			<label class="fieldkit-control">
				<strong><?php echo esc_html( $field['label'] ); ?></strong>
				<?php if ( 'select' === $type ) : ?>
					<select name="<?php echo esc_attr( $name ); ?>" aria-label="<?php echo esc_attr( $field['label'] ); ?>">
						<option value=""><?php esc_html_e( 'Select an option', 'custom-wp-fieldkit' ); ?></option>
						<?php foreach ( $field['choices'] as $choice ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $choice ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php elseif ( 'textarea' === $type ) : ?>
					<textarea rows="4" name="<?php echo esc_attr( $name ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
				<?php else : ?>
					<input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
						<?php echo 'number' === $type ? 'step="any"' : ''; ?>>
				<?php endif; ?>
			</label>
		<?php endif; ?>
	</div>
	<?php
}

function fieldkit_render_repeater( array $field, $name, array $rows ) {
	?>
	<div data-fieldkit-list data-fieldkit-token="__row__">
		<div data-fieldkit-items>
			<?php foreach ( $rows as $index => $row ) : ?>
				<?php fieldkit_render_row( $field['subfields'], $name . '[' . $index . ']', (array) $row ); ?>
			<?php endforeach; ?>
		</div>
		<template data-fieldkit-template><?php fieldkit_render_row( $field['subfields'], $name . '[__row__]', array() ); ?></template>
		<button type="button" class="button" data-fieldkit-action="add"><?php esc_html_e( 'Add row', 'custom-wp-fieldkit' ); ?></button>
	</div>
	<?php
}

function fieldkit_render_row( array $subfields, $prefix, array $row ) {
	?>
	<div class="fieldkit-card" data-fieldkit-item>
		<input type="hidden" name="<?php echo esc_attr( $prefix ); ?>[_row]" value="1">
		<?php foreach ( $subfields as $subfield ) : ?>
			<?php fieldkit_render_value( $subfield, $prefix . '[' . $subfield['name'] . ']', $row[ $subfield['name'] ] ?? '' ); ?>
		<?php endforeach; ?>
		<?php fieldkit_render_item_buttons( __( 'Remove row', 'custom-wp-fieldkit' ) ); ?>
	</div>
	<?php
}

function fieldkit_clean_value( array $field, $value ) {
	$type = $field['type'];
	if ( 'repeater' === $type ) {
		$rows = array();
		foreach ( is_array( $value ) ? $value : array() as $input ) {
			if ( ! is_array( $input ) || '1' !== ( $input['_row'] ?? null ) ) {
				continue;
			}
			$row = array();
			foreach ( $field['subfields'] as $subfield ) {
				$name         = $subfield['name'];
				$row[ $name ] = fieldkit_clean_value( $subfield, $input[ $name ] ?? null );
			}
			$rows[] = $row;
		}
		return $rows;
	}
	if ( 'checkbox' === $type ) {
		$selected = is_array( $value ) ? array_filter( $value, 'is_string' ) : array();
		return array_values( array_intersect( $field['choices'], $selected ) );
	}

	$value = is_string( $value ) ? trim( $value ) : '';
	switch ( $type ) {
		case 'number':
			return is_numeric( $value ) && is_finite( (float) $value ) ? $value : '';
		case 'email':
			return is_email( $value ) ? $value : '';
		case 'url':
			return esc_url_raw( $value, array( 'http', 'https' ) );
		case 'select':
			return in_array( $value, $field['choices'], true ) ? $value : '';
		case 'toggle':
			return '1' === $value ? '1' : '0';
		case 'image':
			$id = ctype_digit( $value ) ? (int) $value : 0;
			return $id && wp_attachment_is_image( $id ) && current_user_can( 'read_post', $id ) ? (string) $id : '';
		case 'textarea':
			return sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

function fieldkit_save_post_values( $post_id, $post ) {
	if ( ! isset( $_POST['fieldkit_values'] ) || ! is_array( $_POST['fieldkit_values'] )
		|| 'fieldkit_group' === $post->post_type
		|| ! current_user_can( 'edit_post', $post_id )
		|| wp_is_post_autosave( $post_id )
		|| wp_is_post_revision( $post_id ) ) {
		return;
	}

	$submitted = wp_unslash( $_POST['fieldkit_values'] );
	foreach ( fieldkit_get_groups( $post->post_type ) as $group ) {
		$input = $submitted[ $group->ID ] ?? array();
		if ( ! is_array( $input ) || '1' !== ( $input['complete'] ?? null ) || ! is_string( $input['nonce'] ?? null ) ) {
			continue;
		}

		$fields = get_post_meta( $group->ID, '_fieldkit_fields', true );
		if ( ! is_array( $fields ) || ! wp_verify_nonce( $input['nonce'], fieldkit_values_nonce_action( $post_id, $group->ID, $fields ) ) ) {
			continue;
		}

		foreach ( $fields as $field ) {
			$name  = $field['name'];
			$value = fieldkit_clean_value( $field, $input['fields'][ $name ] ?? null );
			update_post_meta( $post_id, fieldkit_meta_key( $group->ID, $name ), wp_slash( $value ) );
		}
	}
}
