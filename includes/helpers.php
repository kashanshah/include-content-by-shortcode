<?php
/**
 * Shared helpers.
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings merged with defaults.
 *
 * @return array{richeditor: int, js_position: string}
 */
function icbscbks_get_settings() {
	$defaults = array(
		'richeditor'  => 0,
		'js_position' => 'inline',
	);
	$saved    = get_option( ICBSCBKS_OPTION, array() );

	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

/**
 * The shortcode for one snippet, using its slug when it has one.
 *
 * @param WP_Post|int $post Snippet post or ID.
 * @return string
 */
function icbscbks_shortcode_for( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( '' !== $post->post_name ) {
		return sprintf( '[%s slug="%s"]', ICBSCBKS_SHORTCODE, $post->post_name );
	}
	return sprintf( '[%s id="%d"]', ICBSCBKS_SHORTCODE, $post->ID );
}

/**
 * Find a snippet by ID or slug. Returns null when it is missing or of another post type.
 *
 * @param int|string $id   Post ID.
 * @param string     $slug Post slug.
 * @return WP_Post|null
 */
function icbscbks_find_snippet( $id, $slug ) {
	$post = null;
	if ( '' !== (string) $id ) {
		$post = get_post( absint( $id ) );
	} elseif ( '' !== (string) $slug ) {
		$post = get_page_by_path( sanitize_title( $slug ), OBJECT, ICBSCBKS_POST_TYPE );
	}

	if ( ! $post instanceof WP_Post || ICBSCBKS_POST_TYPE !== $post->post_type ) {
		return null;
	}
	return $post;
}

/**
 * Whether the current visitor may see this snippet.
 * Published snippets are visible to all; drafts, pending and private ones only to people who can edit them (useful in previews).
 *
 * @param WP_Post $post Snippet post.
 * @return bool
 */
function icbscbks_can_view( WP_Post $post ) {
	if ( 'publish' === $post->post_status ) {
		return true;
	}
	if ( 'trash' === $post->post_status ) {
		return false;
	}
	return current_user_can( 'edit_post', $post->ID );
}

/**
 * Posts, pages and other snippets whose content references this snippet.
 *
 * @param WP_Post $post  Snippet post.
 * @param int     $limit Max results.
 * @return WP_Post[]
 */
function icbscbks_find_usages( WP_Post $post, $limit = 20 ) {
	global $wpdb;

	$like_tag  = '%' . $wpdb->esc_like( '[' . ICBSCBKS_SHORTCODE ) . '%';
	$like_slug = '%' . $wpdb->esc_like( $post->post_name ) . '%';
	$like_id   = '%' . $wpdb->esc_like( (string) $post->ID ) . '%';
	$like_blk  = '%' . $wpdb->esc_like( 'wp:icbscbks/included-content' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$candidates = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_content FROM {$wpdb->posts}
			WHERE post_status NOT IN ('trash','auto-draft','inherit')
			AND post_type NOT IN ('revision','nav_menu_item')
			AND ID <> %d
			AND ( post_content LIKE %s OR post_content LIKE %s )
			AND ( post_content LIKE %s OR post_content LIKE %s )
			LIMIT 200",
			$post->ID,
			$like_tag,
			$like_blk,
			$like_slug,
			$like_id
		)
	);

	$found = array();
	foreach ( $candidates as $row ) {
		if ( icbscbks_content_uses( $row->post_content, $post ) ) {
			$found[] = get_post( $row->ID );
			if ( count( $found ) >= $limit ) {
				break;
			}
		}
	}
	return array_filter( $found );
}

/**
 * Whether a piece of content includes the given snippet (shortcode or block).
 *
 * @param string  $content Post content.
 * @param WP_Post $post    Snippet post.
 * @return bool
 */
function icbscbks_content_uses( $content, WP_Post $post ) {
	if ( preg_match_all( '/<!--\s*wp:icbscbks\/included-content\s+(\{.*?\})\s*\/?-->/s', $content, $blocks ) ) {
		foreach ( $blocks[1] as $json ) {
			$attrs = json_decode( $json, true );
			if ( is_array( $attrs ) && isset( $attrs['id'] ) && (int) $attrs['id'] === (int) $post->ID ) {
				return true;
			}
		}
	}

	if ( ! preg_match_all( '/' . get_shortcode_regex( array( ICBSCBKS_SHORTCODE ) ) . '/', $content, $matches, PREG_SET_ORDER ) ) {
		return false;
	}
	foreach ( $matches as $match ) {
		$atts = shortcode_parse_atts( $match[3] );
		if ( ! is_array( $atts ) ) {
			continue;
		}
		if ( isset( $atts['id'] ) && (int) $atts['id'] === (int) $post->ID ) {
			return true;
		}
		if ( isset( $atts['slug'] ) && sanitize_title( $atts['slug'] ) === $post->post_name ) {
			return true;
		}
	}
	return false;
}
