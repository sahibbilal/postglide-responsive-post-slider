<?php
/**
 * Assets Manager Class
 *
 * @package PostGlide_Responsive_Post_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Assets Manager Class
 *
 * Handles enqueuing CSS and JavaScript assets with conditional loading.
 */
class PGLD_Assets {

	/**
	 * Track if assets have been enqueued
	 *
	 * @var bool
	 */
	private $assets_enqueued = false;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_assets' ) );
		add_action( 'enqueue_block_assets', array( $this, 'enqueue_block_assets' ) );
		add_action( 'init', array( $this, 'check_for_shortcode' ) );
	}

	/**
	 * Register assets
	 */
	public function register_assets() {
		// Register Swiper CSS.
		wp_register_style(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
			array(),
			'11.0.0'
		);

		// Register plugin CSS.
		wp_register_style(
			'pgld-style',
			PGLD_PLUGIN_URL . 'assets/css/style.css',
			array( 'swiper' ),
			PGLD_VERSION
		);

		// Register Swiper JS.
		wp_register_script(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
			array(),
			'11.0.0',
			true
		);

		// Register plugin JS.
		wp_register_script(
			'pgld-script',
			PGLD_PLUGIN_URL . 'assets/js/slider.js',
			array( 'swiper' ),
			PGLD_VERSION,
			true
		);

		// Localize script.
		wp_localize_script(
			'pgld-script',
			'pgldConfig',
			array(
				'pluginUrl' => PGLD_PLUGIN_URL,
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'pgld-nonce' ),
			)
		);
	}

	/**
	 * Register admin assets
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function register_admin_assets( $hook ) {
		// Only load on our custom post type screens.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'pgld_slider' !== $screen->post_type ) {
			return;
		}

		// Ensure media library scripts are available for image selection.
		if ( function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		// Enqueue Select2 from CDN (WordPress no longer includes it by default).
		wp_enqueue_style(
			'select2',
			'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
			array(),
			'4.1.0'
		);
		wp_enqueue_script(
			'select2',
			'https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js',
			array( 'jquery' ),
			'4.1.0',
			true
		);

		// Enqueue admin styles.
		wp_enqueue_style(
			'pgld-admin',
			PGLD_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			PGLD_VERSION
		);

		wp_enqueue_script(
			'pgld-admin',
			PGLD_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'select2' ),
			PGLD_VERSION,
			true
		);

		// Get post types and categories for dropdowns.
		$post_types = get_post_types( array( 'public' => true ), 'objects' );
		$post_types_array = array();
		foreach ( $post_types as $post_type ) {
			$post_types_array[] = array(
				'value' => $post_type->name,
				'label' => $post_type->label,
			);
		}

		$categories = get_categories( array( 'hide_empty' => false ) );
		$categories_array = array();
		foreach ( $categories as $category ) {
			$categories_array[] = array(
				'value' => $category->term_id,
				'label' => $category->name . ' (' . $category->count . ')',
			);
		}

		wp_localize_script(
			'pgld-admin',
			'pgldAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'pgld-admin-nonce' ),
				'postTypes'  => $post_types_array,
				'categories' => $categories_array,
			)
		);
	}

	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend() {
		if ( $this->assets_enqueued ) {
			return;
		}

		wp_enqueue_style( 'pgld-style' );
		wp_enqueue_script( 'pgld-script' );

		$this->assets_enqueued = true;
	}

	/**
	 * Enqueue block editor assets
	 */
	public function enqueue_block_editor_assets() {
		wp_enqueue_script(
			'pgld-block-editor',
			PGLD_PLUGIN_URL . 'assets/js/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-api-fetch' ),
			PGLD_VERSION,
			true
		);

		wp_enqueue_style(
			'pgld-block-editor',
			PGLD_PLUGIN_URL . 'assets/css/block-editor.css',
			array( 'wp-edit-blocks' ),
			PGLD_VERSION
		);

		// Enqueue frontend styles for preview in editor.
		wp_enqueue_style(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
			array(),
			'11.0.0'
		);

		wp_enqueue_style(
			'pgld-style',
			PGLD_PLUGIN_URL . 'assets/css/style.css',
			array( 'swiper' ),
			PGLD_VERSION
		);
	}

	/**
	 * Enqueue block assets (frontend and editor)
	 */
	public function enqueue_block_assets() {
		// Only enqueue if block is present on page.
		if ( has_block( 'postglide-responsive-post-slider/post-slider' ) ) {
			$this->enqueue_frontend();
		}
	}

	/**
	 * Check for shortcode in content
	 */
	public function check_for_shortcode() {
		// Check if we're on a page/post that might have the shortcode.
		if ( is_singular() || is_home() || is_archive() ) {
			global $post;
			if ( $post && has_shortcode( $post->post_content, 'pgld_post_slider' ) ) {
				add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ), 20 );
			}
		}
	}
}