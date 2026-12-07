<?php
/**
 * The [includedcontentbyshortcode] shortcode.
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( ICBSCBKS_SHORTCODE, 'icbscbks_func' );

/**
 * Shortcode handler. The function name is kept from earlier versions so code calling it directly keeps working.
 *
 * Attributes:
 * - id / slug        Which content to include (id wins when both are given).
 * - css, js          "false" leaves out the content's custom CSS / JS.
 * - apply_filters    "false" skips the_content filters (avoids duplicated output with some page builders). Nested shortcodes still run.
 * - js_position      "inline" (default from Settings) or "footer".
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function icbscbks_func( $atts ) {
	$settings = icbscbks_get_settings();
	$atts     = shortcode_atts(
		array(
			'slug'          => '',
			'id'            => '',
			'css'           => 'true',
			'js'            => 'true',
			'apply_filters' => 'true',
			'js_position'   => $settings['js_position'],
		),
		$atts,
		ICBSCBKS_SHORTCODE
	);

	return icbscbks_render( $atts );
}

/**
 * Render one included content. Shared by the shortcode and the block.
 *
 * @param array $atts Normalised attributes (see icbscbks_func()).
 * @return string
 */
function icbscbks_render( array $atts ) {
	static $rendering = array();

	if ( '' === (string) $atts['id'] && '' === (string) $atts['slug'] ) {
		return '<!-- Include Content By Shortcode: add a slug or id to the shortcode -->';
	}

	$post = icbscbks_find_snippet( $atts['id'], $atts['slug'] );
	if ( ! $post ) {
		return '' !== (string) $atts['id']
			? '<!-- Include Content By Shortcode: no content with this id -->'
			: '<!-- Include Content By Shortcode: no content with this slug -->';
	}
	if ( ! icbscbks_can_view( $post ) ) {
		return '<!-- Include Content By Shortcode: content is not published -->';
	}

	// Stop a content from including itself, directly or through another content.
	if ( isset( $rendering[ $post->ID ] ) ) {
		return '<!-- Include Content By Shortcode: skipped a loop (content includes itself) -->';
	}
	$rendering[ $post->ID ] = true;

	$content = $post->post_content;
	if ( wp_validate_boolean( $atts['apply_filters'] ) ) {
		$content = apply_filters( 'the_content', $content );
	} else {
		$content = do_shortcode( $content );
	}

	unset( $rendering[ $post->ID ] );

	if ( wp_validate_boolean( $atts['css'] ) ) {
		$content .= icbscbks_css_once( $post );
	}
	if ( wp_validate_boolean( $atts['js'] ) ) {
		$content .= icbscbks_js_once( $post, 'footer' === $atts['js_position'] ? 'footer' : 'inline' );
	}

	/**
	 * Filter the rendered output of an included content.
	 *
	 * @param string  $content Rendered HTML.
	 * @param WP_Post $post    The included content.
	 * @param array   $atts    Attributes used.
	 */
	return apply_filters( 'icbscbks_output', $content, $post, $atts );
}

/**
 * The content's CSS as a <style> tag, the first time it is used on the page.
 *
 * @param WP_Post $post Snippet post.
 * @return string
 */
function icbscbks_css_once( WP_Post $post ) {
	static $printed = array();

	$css = trim( (string) get_post_meta( $post->ID, ICBSCBKS_META_CSS, true ) );
	if ( '' === $css || isset( $printed[ $post->ID ] ) ) {
		return '';
	}
	$printed[ $post->ID ] = true;

	return sprintf( "\n<style id=\"icbscbks-css-%d\">\n%s\n</style>\n", $post->ID, $css );
}

/**
 * The content's JS, the first time it is used on the page. Inline returns the tag; footer queues it for wp_footer.
 *
 * @param WP_Post $post     Snippet post.
 * @param string  $position "inline" or "footer".
 * @return string
 */
function icbscbks_js_once( WP_Post $post, $position ) {
	static $printed = array();

	$js = trim( (string) get_post_meta( $post->ID, ICBSCBKS_META_JS, true ) );
	if ( '' === $js || isset( $printed[ $post->ID ] ) ) {
		return '';
	}

	if ( 'footer' === $position && ! did_action( 'wp_footer' ) ) {
		$printed[ $post->ID ] = true;
		icbscbks_footer_scripts( $post->ID, $js );
		return '';
	}

	$printed[ $post->ID ] = true;
	return sprintf( "\n<script id=\"icbscbks-js-%d\">\n%s\n</script>\n", $post->ID, $js );
}

/**
 * Collect footer scripts, and print them on wp_footer.
 *
 * @param int|null    $id Snippet ID to queue, or null to print the queue.
 * @param string|null $js Script body.
 */
function icbscbks_footer_scripts( $id = null, $js = null ) {
	static $queue = array();

	if ( null !== $id ) {
		if ( ! $queue ) {
			add_action( 'wp_footer', 'icbscbks_footer_scripts', 20, 0 );
		}
		$queue[ $id ] = $js;
		return;
	}

	foreach ( $queue as $snippet_id => $script ) {
		printf( "\n<script id=\"icbscbks-js-%d\">\n%s\n</script>\n", (int) $snippet_id, $script ); // phpcs:ignore WordPress.Security.EscapeOutput -- Script saved by a user with unfiltered_html.
	}
	$queue = array();
}
