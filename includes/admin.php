<?php
/**
 * Admin: list columns, settings page, assets, plugin links.
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

/* ---------- List table columns ---------- */

add_filter( 'manage_' . ICBSCBKS_POST_TYPE . '_posts_columns', 'icbscbks_columns' );
/**
 * Add the Shortcode column after Title.
 *
 * @param array $columns Columns.
 * @return array
 */
function icbscbks_columns( $columns ) {
	$out = array();
	foreach ( $columns as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'title' === $key ) {
			$out['icbscbks_shortcode'] = __( 'Shortcode', 'include-content-by-shortcode' );
		}
	}
	return $out;
}

add_action( 'manage_' . ICBSCBKS_POST_TYPE . '_posts_custom_column', 'icbscbks_column_content', 10, 2 );
/**
 * Shortcode column cell.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function icbscbks_column_content( $column, $post_id ) {
	if ( 'icbscbks_shortcode' === $column ) {
		icbscbks_render_copy_field( icbscbks_shortcode_for( $post_id ) );
	}
}

/* ---------- Assets ---------- */

add_action( 'admin_enqueue_scripts', 'icbscbks_admin_assets' );
/**
 * Load admin CSS/JS on this plugin's screens only.
 */
function icbscbks_admin_assets() {
	$screen = get_current_screen();
	if ( ! $screen || ICBSCBKS_POST_TYPE !== $screen->post_type ) {
		return;
	}
	wp_enqueue_style( 'icbscbks-admin', ICBSCBKS_URL . 'assets/admin.css', array(), ICBSCBKS_VERSION );
	wp_enqueue_script( 'icbscbks-admin', ICBSCBKS_URL . 'assets/admin.js', array(), ICBSCBKS_VERSION, true );

	// Code editor (syntax highlighting) for the CSS and JS boxes, unless the user turned it off in their profile.
	if ( 'post' === $screen->base && icbscbks_user_can_edit_code() ) {
		$css = wp_enqueue_code_editor( array( 'type' => 'text/css' ) );
		$js  = wp_enqueue_code_editor( array( 'type' => 'text/javascript' ) );
		if ( false !== $css || false !== $js ) {
			wp_add_inline_script(
				'icbscbks-admin',
				'window.icbscbksCodeEditor = ' . wp_json_encode(
					array(
						'css' => $css,
						'js'  => $js,
					)
				) . ';',
				'before'
			);
		}
	}
}

/* ---------- Settings page ---------- */

add_action( 'admin_menu', 'icbscbks_admin_menu' );
/**
 * Settings / help page under the Included Content menu.
 */
function icbscbks_admin_menu() {
	add_submenu_page(
		'edit.php?post_type=' . ICBSCBKS_POST_TYPE,
		__( 'Included Content Settings', 'include-content-by-shortcode' ),
		__( 'Settings', 'include-content-by-shortcode' ),
		'manage_options',
		'include-content-by-shortcode',
		'icbscbks_render_settings_page'
	);
}

add_action( 'admin_init', 'icbscbks_register_settings' );
/**
 * Register the option with a sanitiser.
 */
function icbscbks_register_settings() {
	register_setting(
		'icbscbks_options',
		ICBSCBKS_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'icbscbks_sanitize_settings',
			'default'           => array(),
		)
	);
}

/**
 * Sanitise settings.
 *
 * @param mixed $input Submitted values.
 * @return array
 */
function icbscbks_sanitize_settings( $input ) {
	$input = is_array( $input ) ? $input : array();
	return array(
		'richeditor'  => empty( $input['richeditor'] ) ? 0 : 1,
		'js_position' => ( isset( $input['js_position'] ) && 'footer' === $input['js_position'] ) ? 'footer' : 'inline',
	);
}

/**
 * Settings page.
 */
function icbscbks_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = icbscbks_get_settings();
	$tab      = isset( $_GET['tab'] ) && 'help' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'help' : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$base     = admin_url( 'edit.php?post_type=' . ICBSCBKS_POST_TYPE . '&page=include-content-by-shortcode' );
	?>
	<div class="wrap icbscbks-settings">
		<h1><?php esc_html_e( 'Include Content By Shortcode', 'include-content-by-shortcode' ); ?></h1>
		<?php settings_errors(); ?>

		<nav class="nav-tab-wrapper">
			<a href="<?php echo esc_url( $base ); ?>" class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Settings', 'include-content-by-shortcode' ); ?></a>
			<a href="<?php echo esc_url( add_query_arg( 'tab', 'help', $base ) ); ?>" class="nav-tab <?php echo 'help' === $tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'How to use', 'include-content-by-shortcode' ); ?></a>
		</nav>

		<?php if ( 'settings' === $tab ) : ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'icbscbks_options' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Editor', 'include-content-by-shortcode' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="<?php echo esc_attr( ICBSCBKS_OPTION ); ?>[richeditor]" value="0" <?php checked( 0, (int) $settings['richeditor'] ); ?> /> <?php esc_html_e( 'HTML only (code stays exactly as typed)', 'include-content-by-shortcode' ); ?></label><br />
								<label><input type="radio" name="<?php echo esc_attr( ICBSCBKS_OPTION ); ?>[richeditor]" value="1" <?php checked( 1, (int) $settings['richeditor'] ); ?> /> <?php esc_html_e( 'Visual and HTML tabs', 'include-content-by-shortcode' ); ?></label>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Custom JS position', 'include-content-by-shortcode' ); ?></th>
						<td>
							<fieldset>
								<label><input type="radio" name="<?php echo esc_attr( ICBSCBKS_OPTION ); ?>[js_position]" value="inline" <?php checked( 'inline', $settings['js_position'] ); ?> /> <?php esc_html_e( 'Right after the content', 'include-content-by-shortcode' ); ?></label><br />
								<label><input type="radio" name="<?php echo esc_attr( ICBSCBKS_OPTION ); ?>[js_position]" value="footer" <?php checked( 'footer', $settings['js_position'] ); ?> /> <?php esc_html_e( 'In the page footer (runs after the whole page has loaded)', 'include-content-by-shortcode' ); ?></label>
								<p class="description"><?php esc_html_e( 'A single shortcode can override this with js_position="inline" or js_position="footer".', 'include-content-by-shortcode' ); ?></p>
							</fieldset>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		<?php else : ?>
			<h2><?php esc_html_e( 'Write once, include anywhere', 'include-content-by-shortcode' ); ?></h2>
			<ol>
				<li><?php esc_html_e( 'Go to Included Content → Add New, give it a title, write the content (and optional CSS / JS), then publish.', 'include-content-by-shortcode' ); ?></li>
				<li><?php esc_html_e( 'Copy its shortcode from the list or from the Shortcode box on the edit screen.', 'include-content-by-shortcode' ); ?></li>
				<li><?php esc_html_e( 'Paste it into any post, page or widget — or, in the block editor, add the "Included Content" block.', 'include-content-by-shortcode' ); ?></li>
			</ol>
			<h2><?php esc_html_e( 'Shortcode options', 'include-content-by-shortcode' ); ?></h2>
			<table class="widefat striped icbscbks-attrs">
				<thead><tr><th><?php esc_html_e( 'Option', 'include-content-by-shortcode' ); ?></th><th><?php esc_html_e( 'What it does', 'include-content-by-shortcode' ); ?></th></tr></thead>
				<tbody>
					<tr><td><code>slug="my-banner"</code></td><td><?php esc_html_e( 'Which content to include, by slug.', 'include-content-by-shortcode' ); ?></td></tr>
					<tr><td><code>id="123"</code></td><td><?php esc_html_e( 'Which content to include, by ID (used if both are given).', 'include-content-by-shortcode' ); ?></td></tr>
					<tr><td><code>css="false"</code></td><td><?php esc_html_e( 'Leave out the custom CSS here.', 'include-content-by-shortcode' ); ?></td></tr>
					<tr><td><code>js="false"</code></td><td><?php esc_html_e( 'Leave out the custom JS here.', 'include-content-by-shortcode' ); ?></td></tr>
					<tr><td><code>js_position="footer"</code></td><td><?php esc_html_e( 'Print the custom JS in the page footer instead of after the content.', 'include-content-by-shortcode' ); ?></td></tr>
					<tr><td><code>apply_filters="false"</code></td><td><?php esc_html_e( 'Skip WordPress content filters (fixes duplicated headers with some page builders). Shortcodes inside still work.', 'include-content-by-shortcode' ); ?></td></tr>
				</tbody>
			</table>
			<p><?php esc_html_e( 'Custom CSS and JS are printed once per page, however many times the content is used. Only published content shows to visitors; drafts show only to people who can edit them.', 'include-content-by-shortcode' ); ?></p>
		<?php endif; ?>

		<p class="icbscbks-footer">
			<?php
			printf(
				/* translators: %s: link to the support forum */
				esc_html__( 'Questions or ideas? Ask on the %s.', 'include-content-by-shortcode' ),
				'<a href="https://wordpress.org/support/plugin/include-content-by-shortcode/" target="_blank" rel="noopener">' . esc_html__( 'support forum', 'include-content-by-shortcode' ) . '</a>'
			);
			?>
		</p>
	</div>
	<?php
}

add_filter( 'plugin_action_links_' . plugin_basename( ICBSCBKS_FILE ), 'icbscbks_action_links' );
/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function icbscbks_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'edit.php?post_type=' . ICBSCBKS_POST_TYPE . '&page=include-content-by-shortcode' ) ),
			esc_html__( 'Settings', 'include-content-by-shortcode' )
		)
	);
	return $links;
}
