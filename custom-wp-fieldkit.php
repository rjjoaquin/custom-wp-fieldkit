<?php
/**
 * Plugin Name: Custom WP Fieldkit
 * Plugin URI: https://github.com/rjjoaquin/custom-wp-fieldkit
 * Description: Take advantage of metafields and custom fields that will give better functionality to your WordPress site. Homebrew, use at your own risk.
 * Version: 0.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Update URI: https://github.com/rjjoaquin/custom-wp-fieldkit
 * Text Domain: custom-wp-fieldkit
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/groups.php';
require_once __DIR__ . '/includes/values.php';

add_action( 'init', 'fieldkit_register_group_type' );
add_action( 'add_meta_boxes', 'fieldkit_register_meta_boxes', 10, 2 );
add_action( 'save_post_fieldkit_group', 'fieldkit_save_group' );
add_action( 'save_post', 'fieldkit_save_post_values', 10, 2 );
add_action( 'admin_enqueue_scripts', 'fieldkit_enqueue_editor' );
add_action( 'admin_notices', 'fieldkit_group_save_notice' );

function fieldkit_enqueue_editor() {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base ) {
		return;
	}

	$is_builder = 'fieldkit_group' === $screen->post_type;
	$groups     = $is_builder ? array() : fieldkit_get_groups( $screen->post_type );
	if ( ! $is_builder && ! $groups ) {
		return;
	}

	foreach ( $groups as $group ) {
		$fields = get_post_meta( $group->ID, '_fieldkit_fields', true );
		if ( fieldkit_has_image( is_array( $fields ) ? $fields : array() ) ) {
			if ( current_user_can( 'upload_files' ) ) {
				wp_enqueue_media();
			}
			break;
		}
	}

	wp_enqueue_script( 'fieldkit-editor', plugins_url( 'assets/editor.js', __FILE__ ), array(), '0.1.0', true );
	wp_enqueue_style( 'fieldkit-editor', plugins_url( 'assets/editor.css', __FILE__ ), array(), '0.1.0' );
}

function fieldkit_register_meta_boxes( $post_type, $post ) {
	if ( 'fieldkit_group' === $post_type ) {
		add_meta_box( 'fieldkit-definition', __( 'Field Group', 'custom-wp-fieldkit' ), 'fieldkit_render_group', $post_type, 'normal', 'high' );
		return;
	}

	foreach ( fieldkit_get_groups( $post_type ) as $group ) {
		add_meta_box(
			'fieldkit-values-' . $group->ID,
			esc_html( get_the_title( $group ) ),
			'fieldkit_render_values',
			$post_type,
			'normal',
			'default',
			array( 'group_id' => $group->ID )
		);
	}
}
