<?php
/**
 * Main Plugin Class
 *
 * @package PostGlide_Responsive_Post_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Class
 *
 * Handles plugin initialization and component management.
 */
class PGLD_Plugin {

	/**
	 * Instance of this class
	 *
	 * @var PGLD_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Query builder instance
	 *
	 * @var PGLD_Query|null
	 */
	public $query = null;

	/**
	 * Renderer instance
	 *
	 * @var PGLD_Render|null
	 */
	public $render = null;

	/**
	 * Assets manager instance
	 *
	 * @var PGLD_Assets|null
	 */
	public $assets = null;

	/**
	 * CPT manager instance
	 *
	 * @var PGLD_CPT|null
	 */
	public $cpt = null;

	/**
	 * Admin instance
	 *
	 * @var PGLD_Admin|null
	 */
	public $admin = null;

	/**
	 * Track if components are initialized
	 *
	 * @var bool
	 */
	private $components_initialized = false;

	/**
	 * Get instance of this class
	 *
	 * @return PGLD_Plugin Instance of the class.
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		// Load text domain.
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );

		// Initialize components after plugins loaded.
		add_action( 'plugins_loaded', array( $this, 'init_components' ), 20 );
	}

	/**
	 * Load plugin text domain
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'postglide-responsive-post-slider',
			false,
			dirname( PGLD_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Initialize plugin components
	 */
	public function init_components() {
		// Prevent double initialization.
		if ( $this->components_initialized ) {
			return;
		}

		// Initialize admin (must be first for menu registration).
		$this->admin = new PGLD_Admin();

		// Initialize query builder.
		$this->query = new PGLD_Query();

		// Initialize renderer.
		$this->render = new PGLD_Render();

		// Initialize assets manager.
		$this->assets = new PGLD_Assets();

		// Initialize custom post type for sliders.
		$this->cpt = new PGLD_CPT();

		// Initialize shortcode handler (may already be registered early).
		if ( ! class_exists( 'PGLD_Shortcode' ) ) {
			new PGLD_Shortcode();
		} elseif ( ! shortcode_exists( 'pgld_post_slider' ) ) {
			// Re-register if not already registered.
			new PGLD_Shortcode();
		}

		// Initialize Gutenberg block (only if Gutenberg is available).
		if ( function_exists( 'register_block_type' ) ) {
			if ( class_exists( 'PGLD_Gutenberg' ) ) {
				new PGLD_Gutenberg();
			}
		}

		// Mark as initialized.
		$this->components_initialized = true;
	}
}