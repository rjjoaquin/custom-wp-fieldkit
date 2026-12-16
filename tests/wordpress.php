<?php
/**
 * Integration checks against an activated plugin and a disposable WordPress database.
 */

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) || ! is_file( $argv[1] . '/wp-load.php' ) ) {
	fwrite( STDERR, "Usage: php tests/wordpress.php /path/to/wordpress\n" );
	exit( 1 );
}

require $argv[1] . '/wp-load.php';

function fieldkit_expect( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		throw new RuntimeException( $label . "\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) );
	}
}

if ( ! function_exists( 'fieldkit_get_value' ) ) {
	throw new RuntimeException( 'Activate Custom WP Fieldkit on the test installation.' );
}

$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
if ( ! $admins ) {
	throw new RuntimeException( 'The test installation needs an administrator.' );
}

$original_user = get_current_user_id();
$original_post = $_POST;
$admin_id      = $admins[0]->ID;
$fixtures      = array();
$subscriber    = 0;
$test_status   = 0;

wp_set_current_user( $admin_id );

try {
	register_post_type( 'fieldkit_fixture', array( 'public' => true, 'show_ui' => true ) );

	$group = wp_insert_post( array( 'post_type' => 'fieldkit_group', 'post_status' => 'draft', 'post_title' => 'Fieldkit test group' ) );
	fieldkit_expect( true, $group > 0, 'Create group' );
	$fixtures[] = $group;

	$_POST = wp_slash(
		array(
			'fieldkit_group_nonce'    => wp_create_nonce( 'fieldkit_group_' . $group ),
			'fieldkit_group_complete' => '1',
			'fieldkit_post_types'     => array( 'post', 'fieldkit_fixture' ),
			'fieldkit_fields'         => array(
				array( 'name' => 'title', 'label' => 'Title', 'type' => 'text' ),
				array( 'name' => 'note', 'label' => 'Note', 'type' => 'textarea' ),
				array( 'name' => 'email', 'label' => 'Email', 'type' => 'email' ),
				array( 'name' => 'url', 'label' => 'URL', 'type' => 'url' ),
				array( 'name' => 'number', 'label' => 'Number', 'type' => 'number' ),
				array( 'name' => 'flags', 'label' => 'Flags', 'type' => 'checkbox', 'choices' => "One\n0\nOne\nTwo" ),
				array( 'name' => 'photo', 'label' => 'Photo', 'type' => 'image' ),
				array(
					'name'      => 'items',
					'label'     => 'Items',
					'type'      => 'repeater',
					'subfields' => array(
						array( 'name' => 'label', 'label' => 'Label', 'type' => 'text' ),
						array( 'name' => 'state', 'label' => 'State', 'type' => 'select', 'choices' => "Ready\nDone" ),
						array( 'name' => 'flag', 'label' => 'Flag', 'type' => 'toggle' ),
					),
				),
			),
		)
	);
	wp_update_post( array( 'ID' => $group, 'post_status' => 'publish' ) );
	$fields = get_post_meta( $group, '_fieldkit_fields', true );
	fieldkit_expect( 8, count( $fields ), 'Save group definitions through WordPress' );
	fieldkit_expect( array( 'One', '0', 'Two' ), $fields[5]['choices'], 'Keep zero and remove duplicate choices' );
	fieldkit_expect( true, in_array( $group, wp_list_pluck( fieldkit_get_groups( 'post' ), 'ID' ), true ), 'Assign to posts' );
	fieldkit_expect( true, in_array( $group, wp_list_pluck( fieldkit_get_groups( 'fieldkit_fixture' ), 'ID' ), true ), 'Assign to an existing custom post type' );
	fieldkit_expect( false, in_array( $group, wp_list_pluck( fieldkit_get_groups( 'page' ), 'ID' ), true ), 'Skip an unassigned post type' );
	fieldkit_expect( true, is_wp_error( fieldkit_clean_definitions( array( $fields[0], $fields[0] ) ) ), 'Reject duplicate names' );

	$_POST = array();
	$post  = wp_insert_post( array( 'post_type' => 'fieldkit_fixture', 'post_status' => 'publish', 'post_title' => 'Fieldkit test content' ) );
	$image = wp_insert_attachment( array( 'post_title' => 'Fieldkit image fixture', 'post_mime_type' => 'image/png' ) );
	fieldkit_expect( true, $post > 0 && $image > 0, 'Create a post and image fixture' );
	update_attached_file( $image, 'fieldkit-fixture-' . $image . '.png' );
	$fixtures[] = $post;
	$fixtures[] = $image;

	$nonce = wp_create_nonce( fieldkit_values_nonce_action( $post, $group, $fields ) );
	$input = array(
		'complete' => '1',
		'nonce'    => $nonce,
		'fields'   => array(
			'title'  => '<b>Foo</b> \\ Bar',
			'note'   => "First\nSecond",
			'email'  => 'example@example.com',
			'url'    => 'javascript:alert(1)',
			'number' => '-0.25',
			'flags'  => array( '0', 'Invalid', 'One', array( 'Two' ) ),
			'photo'  => (string) $image,
			'items'  => array(
				'new_5' => array( '_row' => '1', 'label' => 'Second', 'state' => 'Ready', 'flag' => '1' ),
				'0'     => array( '_row' => '1', 'label' => 'First', 'state' => 'Invalid' ),
			),
		),
	);
	$_POST = wp_slash( array( 'fieldkit_values' => array( $group => $input ) ) );
	wp_update_post( array( 'ID' => $post, 'post_title' => 'Fieldkit saved content' ) );

	$rows = array(
		array( 'label' => 'Second', 'state' => 'Ready', 'flag' => '1' ),
		array( 'label' => 'First', 'state' => '', 'flag' => '0' ),
	);
	fieldkit_expect( $rows, fieldkit_get_value( $group, 'items', $post ), 'Save rows in submitted order' );
	fieldkit_expect( 'Foo \\ Bar', fieldkit_get_value( $group, 'title', $post ), 'Strip markup and preserve backslashes' );
	fieldkit_expect( "First\nSecond", fieldkit_get_value( $group, 'note', $post ), 'Preserve textarea line breaks' );
	fieldkit_expect( 'example@example.com', fieldkit_get_value( $group, 'email', $post ), 'Save email' );
	fieldkit_expect( '', fieldkit_get_value( $group, 'url', $post ), 'Reject unsafe URL' );
	fieldkit_expect( '-0.25', fieldkit_get_value( $group, 'number', $post ), 'Save fractional number' );
	fieldkit_expect( array( 'One', '0' ), fieldkit_get_value( $group, 'flags', $post ), 'Keep only configured choices' );
	fieldkit_expect( (string) $image, fieldkit_get_value( $group, 'photo', $post ), 'Save an image attachment ID' );

	unset( $input['fields']['items'], $input['complete'] );
	$_POST = wp_slash( array( 'fieldkit_values' => array( $group => $input ) ) );
	wp_update_post( array( 'ID' => $post ) );
	fieldkit_expect( $rows, fieldkit_get_value( $group, 'items', $post ), 'Preserve values when the end of the form is missing' );

	$input['complete'] = '1';
	$input['nonce']    = 'invalid';
	$_POST             = wp_slash( array( 'fieldkit_values' => array( $group => $input ) ) );
	wp_update_post( array( 'ID' => $post ) );
	fieldkit_expect( $rows, fieldkit_get_value( $group, 'items', $post ), 'Reject invalid nonce' );

	$input['nonce'] = $nonce;
	$_POST          = wp_slash( array( 'fieldkit_values' => array( $group => $input ) ) );
	$subscriber     = wp_insert_user( array(
		'user_login' => 'fieldkit-test-' . wp_generate_password( 12, false ),
		'user_pass'  => wp_generate_password(),
		'role'       => 'subscriber',
	) );
	fieldkit_expect( true, is_int( $subscriber ), 'Create unauthorized user fixture' );
	wp_set_current_user( $subscriber );
	fieldkit_save_post_values( $post, get_post( $post ) );
	fieldkit_expect( $rows, fieldkit_get_value( $group, 'items', $post ), 'Reject users without edit permission even with a nonce' );

	wp_set_current_user( $admin_id );
	wp_update_post( array( 'ID' => $post ) );
	fieldkit_expect( array(), fieldkit_get_value( $group, 'items', $post ), 'Clear all rows on complete submission' );

	printf( "Fieldkit integration passed on WordPress %s and PHP %s.\n", get_bloginfo( 'version' ), PHP_VERSION );
} catch ( Throwable $error ) {
	fwrite( STDERR, $error->getMessage() . "\n" );
	$test_status = 1;
} finally {
	$_POST = array();
	wp_set_current_user( $admin_id );
	foreach ( array_reverse( $fixtures ) as $fixture ) {
		wp_delete_post( $fixture, true );
	}
	if ( is_int( $subscriber ) && $subscriber > 0 ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $subscriber );
	}
	wp_set_current_user( $original_user );
	$_POST = $original_post;
}

exit( $test_status );
