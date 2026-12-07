<?php
/**
 * "Included Content" block for the block editor. Server-rendered through the same code as the shortcode.
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'icbscbks_register_block' );
/**
 * Register the block.
 */
function icbscbks_register_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'icbscbks-block',
		ICBSCBKS_URL . 'assets/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
		ICBSCBKS_VERSION,
		true
	);
	wp_set_script_translations( 'icbscbks-block', 'include-content-by-shortcode' );

	register_block_type(
		'icbscbks/included-content',
		array(
			'api_version'     => 2,
			'editor_script'   => 'icbscbks-block',
			'render_callback' => 'icbscbks_render_block',
			'attributes'      => array(
				'id'           => array(
					'type'    => 'number',
					'default' => 0,
				),
				'css'          => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'js'           => array(
					'type'    => 'boolean',
					'default' => true,
				),
				'applyFilters' => array(
					'type'    => 'boolean',
					'default' => true,
				),
			),
		)
	);
}

add_action( 'enqueue_block_editor_assets', 'icbscbks_block_editor_data' );
/**
 * Give the block the list of snippets (titles and IDs only), so the post type does not need to be in the public REST API.
 */
function icbscbks_block_editor_data() {
	$posts = get_posts(
		array(
			'post_type'      => ICBSCBKS_POST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 500,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		)
	);

	$options = array();
	foreach ( $posts as $post ) {
		$title     = '' !== $post->post_title ? $post->post_title : sprintf( '#%d', $post->ID );
		$options[] = array(
			'value' => $post->ID,
			'label' => 'publish' === $post->post_status ? $title : sprintf( '%s (%s)', $title, $post->post_status ),
		);
	}

	wp_add_inline_script(
		'icbscbks-block',
		'window.icbscbksBlock = ' . wp_json_encode(
			array(
				'snippets' => $options,
				'addNew'   => admin_url( 'post-new.php?post_type=' . ICBSCBKS_POST_TYPE ),
				'editBase' => admin_url( 'post.php?action=edit&post=' ),
			)
		) . ';',
		'before'
	);
}

/**
 * Block render callback.
 *
 * @param array $attributes Block attributes.
 * @return string
 */
function icbscbks_render_block( $attributes ) {
	$id = isset( $attributes['id'] ) ? absint( $attributes['id'] ) : 0;
	if ( ! $id ) {
		return '';
	}
	$settings = icbscbks_get_settings();

	return icbscbks_render(
		array(
			'id'            => $id,
			'slug'          => '',
			'css'           => empty( $attributes['css'] ) ? 'false' : 'true',
			'js'            => empty( $attributes['js'] ) ? 'false' : 'true',
			'apply_filters' => empty( $attributes['applyFilters'] ) ? 'false' : 'true',
			'js_position'   => $settings['js_position'],
		)
	);
}
