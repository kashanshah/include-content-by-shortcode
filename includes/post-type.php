<?php
/**
 * The "Included Content" post type.
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'icbscbks_register_post_type' );
/**
 * Register the post type. Snippets have no public URL of their own; they only appear where they are included.
 */
function icbscbks_register_post_type() {
	register_post_type(
		ICBSCBKS_POST_TYPE,
		array(
			'labels'              => array(
				'name'               => __( 'Included Contents', 'include-content-by-shortcode' ),
				'singular_name'      => __( 'Included Content', 'include-content-by-shortcode' ),
				'menu_name'          => __( 'Included Content', 'include-content-by-shortcode' ),
				'add_new'            => __( 'Add New', 'include-content-by-shortcode' ),
				'add_new_item'       => __( 'Add New Included Content', 'include-content-by-shortcode' ),
				'edit_item'          => __( 'Edit Included Content', 'include-content-by-shortcode' ),
				'new_item'           => __( 'New Included Content', 'include-content-by-shortcode' ),
				'view_item'          => __( 'View Included Content', 'include-content-by-shortcode' ),
				'search_items'       => __( 'Search Included Content', 'include-content-by-shortcode' ),
				'not_found'          => __( 'Nothing found', 'include-content-by-shortcode' ),
				'not_found_in_trash' => __( 'Nothing found in Trash', 'include-content-by-shortcode' ),
				'all_items'          => __( 'All Included Content', 'include-content-by-shortcode' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => true,
			'show_in_rest'        => false, // Keeps snippets out of the public REST API; the block gets its list from the editor script.
			'menu_icon'           => 'dashicons-format-aside',
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'editor', 'revisions', 'author' ),
		)
	);
}

add_filter( 'user_can_richedit', 'icbscbks_maybe_disable_visual_editor' );
/**
 * Use the plain HTML editor for snippets unless the visual editor is turned on in Settings.
 *
 * @param bool $can Whether the visual editor is allowed.
 * @return bool
 */
function icbscbks_maybe_disable_visual_editor( $can ) {
	if ( ICBSCBKS_POST_TYPE !== get_post_type() ) {
		return $can;
	}
	$settings = icbscbks_get_settings();
	return (int) $settings['richeditor'] === 1 ? $can : false;
}

add_filter( 'post_updated_messages', 'icbscbks_updated_messages' );
/**
 * Messages without "View post" links, since snippets have no page of their own.
 *
 * @param array $messages Messages by post type.
 * @return array
 */
function icbscbks_updated_messages( $messages ) {
	$saved                                = __( 'Included Content saved.', 'include-content-by-shortcode' );
	$messages[ ICBSCBKS_POST_TYPE ]       = array_fill( 1, 10, $saved );
	$messages[ ICBSCBKS_POST_TYPE ][0]    = '';
	$messages[ ICBSCBKS_POST_TYPE ][6]    = __( 'Included Content published.', 'include-content-by-shortcode' );
	$messages[ ICBSCBKS_POST_TYPE ][8]    = __( 'Included Content submitted.', 'include-content-by-shortcode' );
	$messages[ ICBSCBKS_POST_TYPE ][10]   = __( 'Included Content draft updated.', 'include-content-by-shortcode' );
	return $messages;
}
