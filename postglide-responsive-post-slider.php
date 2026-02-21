<?php
/**
 * Plugin Name: PostGlide – Responsive Post Slider
 * Plugin URI: https://wpcorex.com/postglide
 * Description: A lightweight, responsive post slider to display WordPress posts in a modern carousel layout.
 * Version: 1.0.0
 * Author: Bilal Mahmood
 * Author URI: https://wpcorex.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: postglide-responsive-post-slider
 * Domain Path: /languages
 * Requires at least: 5.8
 * Tested up to: 6.9
 * Requires PHP: 8.0
 *
 * @package PostGlide_Responsive_Post_Slider
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'PGLD_VERSION', '1.0.0' );
define( 'PGLD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PGLD_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PGLD_PLUGIN_FILE', __FILE__ );
define( 'PGLD_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Include required files.
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-plugin.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-query.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-render.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-assets.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-shortcode.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-gutenberg.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-admin.php';
require_once PGLD_PLUGIN_DIR . 'includes/class-pgld-cpt.php';
require_once PGLD_PLUGIN_DIR . 'includes/helpers/pgld-functions.php';

/**
 * Main plugin class instance
 *
 * @return PGLD_Plugin Plugin instance.
 */
function pgld_get_instance() {
	return PGLD_Plugin::get_instance();
}

// Register shortcodes early (before init hook).
add_action( 'init', 'pgld_register_shortcodes_early', 1 );
function pgld_register_shortcodes_early() {
	if ( class_exists( 'PGLD_Shortcode' ) ) {
		new PGLD_Shortcode();
	}
}

// Initialize the plugin.
pgld_get_instance();