<?php
/**
 * Custom CSS / JS, shortcode and "Used on" meta boxes.
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_' . ICBSCBKS_POST_TYPE, 'icbscbks_add_meta_boxes' );
/**
 * Register the meta boxes on the snippet edit screen.
 *
 * @param WP_Post $post Snippet post.
 */
function icbscbks_add_meta_boxes( $post ) {
	add_meta_box( 'icbscbks_mb_shortcode', __( 'Shortcode', 'include-content-by-shortcode' ), 'icbscbks_render_shortcode_box', ICBSCBKS_POST_TYPE, 'side', 'high' );
	add_meta_box( 'icbscbks_mb_css', __( 'Custom CSS', 'include-content-by-shortcode' ), 'icbscbks_render_css_box', ICBSCBKS_POST_TYPE, 'normal' );
	add_meta_box( 'icbscbks_mb_js', __( 'Custom JS', 'include-content-by-shortcode' ), 'icbscbks_render_js_box', ICBSCBKS_POST_TYPE, 'normal' );
	if ( 'auto-draft' !== $post->post_status ) {
		add_meta_box( 'icbscbks_mb_usage', __( 'Used on', 'include-content-by-shortcode' ), 'icbscbks_render_usage_box', ICBSCBKS_POST_TYPE, 'side' );
	}
}

/**
 * Shortcode box with a copy button.
 *
 * @param WP_Post $post Snippet post.
 */
function icbscbks_render_shortcode_box( $post ) {
	if ( 'auto-draft' === $post->post_status ) {
		echo '<p>' . esc_html__( 'Save this content to get its shortcode.', 'include-content-by-shortcode' ) . '</p>';
		return;
	}
	icbscbks_render_copy_field( icbscbks_shortcode_for( $post ) );
	printf(
		'<p class="description">%s <code>[%s id="%d"]</code></p>',
		esc_html__( 'Or by ID:', 'include-content-by-shortcode' ),
		esc_html( ICBSCBKS_SHORTCODE ),
		(int) $post->ID
	);
}

/**
 * A read-only input with a copy button.
 *
 * @param string $value Text to copy.
 */
function icbscbks_render_copy_field( $value ) {
	printf(
		'<span class="icbscbks-copy"><input type="text" class="icbscbks-copy__input" value="%1$s" readonly aria-label="%2$s" /><button type="button" class="button icbscbks-copy__btn" data-copied="%3$s">%4$s</button></span>',
		esc_attr( $value ),
		esc_attr__( 'Shortcode', 'include-content-by-shortcode' ),
		esc_attr__( 'Copied', 'include-content-by-shortcode' ),
		esc_html__( 'Copy', 'include-content-by-shortcode' )
	);
}

/**
 * Whether the current user may write raw CSS/JS. Matches WordPress's own rule for raw HTML and scripts.
 *
 * @return bool
 */
function icbscbks_user_can_edit_code() {
	return current_user_can( 'unfiltered_html' );
}

/**
 * Shared renderer for the CSS and JS boxes.
 *
 * @param WP_Post $post        Snippet post.
 * @param string  $field       Field name.
 * @param string  $meta_key    Meta key.
 * @param string  $placeholder Placeholder text.
 * @param string  $help        Help text below the box.
 */
function icbscbks_render_code_box( $post, $field, $meta_key, $placeholder, $help ) {
	$value    = (string) get_post_meta( $post->ID, $meta_key, true );
	$can_edit = icbscbks_user_can_edit_code();

	if ( 'icbscbks_mb_css' === $field ) {
		wp_nonce_field( 'icbscbks_save_code', 'icbscbks_nonce' );
	}

	printf(
		'<textarea name="%1$s" id="%1$s_field" class="icbscbks-code large-text code" rows="12" spellcheck="false" placeholder="%2$s"%3$s>%4$s</textarea>',
		esc_attr( $field ),
		esc_attr( $placeholder ),
		$can_edit ? '' : ' readonly',
		esc_textarea( $value )
	);
	echo '<p class="description">' . esc_html( $help ) . '</p>';
	if ( ! $can_edit ) {
		echo '<p class="description"><strong>' . esc_html__( 'Only users who can post unfiltered HTML (usually Administrators and Editors) can change this.', 'include-content-by-shortcode' ) . '</strong></p>';
	}
}

/**
 * Custom CSS box.
 *
 * @param WP_Post $post Snippet post.
 */
function icbscbks_render_css_box( $post ) {
	icbscbks_render_code_box(
		$post,
		'icbscbks_mb_css',
		ICBSCBKS_META_CSS,
		'.my-banner { color: #c00; }',
		__( 'Printed once per page wherever this content is included. Do not wrap it in <style> tags. Turn it off per use with css="false".', 'include-content-by-shortcode' )
	);
}

/**
 * Custom JS box.
 *
 * @param WP_Post $post Snippet post.
 */
function icbscbks_render_js_box( $post ) {
	icbscbks_render_code_box(
		$post,
		'icbscbks_mb_js',
		ICBSCBKS_META_JS,
		"document.querySelector('.my-banner')...",
		__( 'Printed once per page wherever this content is included. Do not wrap it in <script> tags. Turn it off per use with js="false"; move it to the footer with js_position="footer".', 'include-content-by-shortcode' )
	);
}

/**
 * Where this snippet is used.
 *
 * @param WP_Post $post Snippet post.
 */
function icbscbks_render_usage_box( $post ) {
	$usages = icbscbks_find_usages( $post );
	if ( ! $usages ) {
		echo '<p>' . esc_html__( 'Not found in any post or page yet. (Widgets, theme files and page-builder data are not checked.)', 'include-content-by-shortcode' ) . '</p>';
		return;
	}
	echo '<ul class="icbscbks-usage">';
	foreach ( $usages as $used_on ) {
		$title = get_the_title( $used_on );
		$link  = get_edit_post_link( $used_on->ID );
		printf(
			'<li>%s <span class="description">(%s)</span></li>',
			$link ? sprintf( '<a href="%s">%s</a>', esc_url( $link ), esc_html( $title ? $title : __( '(no title)', 'include-content-by-shortcode' ) ) ) : esc_html( $title ),
			esc_html( get_post_type_object( $used_on->post_type )->labels->singular_name )
		);
	}
	echo '</ul>';
}

add_action( 'save_post_' . ICBSCBKS_POST_TYPE, 'icbscbks_save_code', 10, 2 );
/**
 * Save CSS / JS. Requires a valid nonce, permission to edit the post, and the unfiltered_html capability.
 *
 * @param int     $post_id Post ID.
 * @param WP_Post $post    Post.
 */
function icbscbks_save_code( $post_id, $post ) {
	if ( ! isset( $_POST['icbscbks_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['icbscbks_nonce'] ) ), 'icbscbks_save_code' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) || ! icbscbks_user_can_edit_code() ) {
		return;
	}

	$fields = array(
		'icbscbks_mb_css' => ICBSCBKS_META_CSS,
		'icbscbks_mb_js'  => ICBSCBKS_META_JS,
	);
	foreach ( $fields as $field => $meta_key ) {
		if ( ! isset( $_POST[ $field ] ) ) {
			continue;
		}
		// Raw CSS/JS from a user trusted with unfiltered_html; it is stored as written.
		$value = (string) wp_unslash( $_POST[ $field ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === trim( $value ) ) {
			delete_post_meta( $post_id, $meta_key );
		} else {
			update_post_meta( $post_id, $meta_key, wp_slash( $value ) );
		}
	}
}
