<?php
/**
 * Plugin Name:       Include Content By Shortcode
 * Plugin URI:        https://wordpress.org/plugins/include-content-by-shortcode/
 * Description:       Write a piece of content once (with its own CSS and JS) and include it anywhere with a shortcode or block. Edit it in one place and it updates everywhere.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Kashan Shah
 * Author URI:        https://www.kashanshah.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       include-content-by-shortcode
 *
 * @package IncludeContentByShortcode
 */

defined( 'ABSPATH' ) || exit;

define( 'ICBSCBKS_VERSION', '1.0.0' );
define( 'ICBSCBKS_FILE', __FILE__ );
define( 'ICBSCBKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'ICBSCBKS_URL', plugin_dir_url( __FILE__ ) );
define( 'ICBSCBKS_POST_TYPE', 'icbscbks' );
define( 'ICBSCBKS_SHORTCODE', 'includedcontentbyshortcode' );
define( 'ICBSCBKS_META_CSS', '_key_icbscbks_mb_css' );
define( 'ICBSCBKS_META_JS', '_key_icbscbks_mb_js' );
define( 'ICBSCBKS_OPTION', 'icbscbks_options' );

require_once ICBSCBKS_DIR . 'includes/helpers.php';
require_once ICBSCBKS_DIR . 'includes/post-type.php';
require_once ICBSCBKS_DIR . 'includes/meta-boxes.php';
require_once ICBSCBKS_DIR . 'includes/shortcode.php';
require_once ICBSCBKS_DIR . 'includes/block.php';

if ( is_admin() ) {
	require_once ICBSCBKS_DIR . 'includes/admin.php';
}
