<?php
/**
 * Gutenberg Block Class
 *
 * @package PostGlide_Responsive_Post_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gutenberg Block Class
 *
 * Handles Gutenberg block registration and rendering.
 */
class PGLD_Gutenberg {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_editor_script' ), 5 );
		add_action( 'init', array( $this, 'register_block' ), 10 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Register editor script and style early
	 */
	public function register_editor_script() {
		wp_register_script(
			'pgld-block-editor',
			PGLD_PLUGIN_URL . 'assets/js/block-editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n', 'wp-server-side-render' ),
			PGLD_VERSION,
			true
		);

		wp_register_style(
			'pgld-block-editor',
			PGLD_PLUGIN_URL . 'assets/css/block-editor.css',
			array( 'wp-edit-blocks' ),
			PGLD_VERSION
		);
	}

	/**
	 * Register Gutenberg block
	 */
	public function register_block() {
		// Check if Gutenberg is available.
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			'postglide-responsive-post-slider/post-slider',
			array(
				'editor_script'   => 'pgld-block-editor',
				'editor_style'    => 'pgld-block-editor',
				'render_callback' => array( $this, 'render_block' ),
				'attributes'      => $this->get_block_attributes(),
				'supports'        => array(
					'html' => false,
				),
			)
		);
	}

	/**
	 * Get block attributes schema
	 *
	 * @return array Block attributes.
	 */
	private function get_block_attributes() {
		return array(
			// Query attributes.
			'posts'              => array(
				'type'    => 'number',
				'default' => 6,
			),
			'postType'           => array(
				'type'    => 'string',
				'default' => 'post',
			),
			'category'           => array(
				'type'    => 'string',
				'default' => '',
			),
			'categoryIds'        => array(
				'type'    => 'string',
				'default' => '',
			),
			'categoryNotIn'      => array(
				'type'    => 'string',
				'default' => '',
			),
			'tag'                => array(
				'type'    => 'string',
				'default' => '',
			),
			'tagIds'             => array(
				'type'    => 'string',
				'default' => '',
			),
			'excludeIds'         => array(
				'type'    => 'string',
				'default' => '',
			),
			'offset'             => array(
				'type'    => 'number',
				'default' => 0,
			),
			'ignoreSticky'       => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'orderby'            => array(
				'type'    => 'string',
				'default' => 'date',
			),
			'order'              => array(
				'type'    => 'string',
				'default' => 'DESC',
			),
			// Display attributes.
			'layout'             => array(
				'type'    => 'string',
				'default' => 'slider',
			),
			'template'           => array(
				'type'    => 'string',
				'default' => 'default',
			),
			'showImage'          => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showTitle'          => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showExcerpt'        => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showDate'           => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showAuthor'         => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'showReadmore'       => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'excerptLength'      => array(
				'type'    => 'number',
				'default' => 20,
			),
			'excerptSource'      => array(
				'type'    => 'string',
				'default' => 'auto',
			),
			'stripShortcodes'    => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'titleLength'         => array(
				'type'    => 'number',
				'default' => 0,
			),
			'readmoreText'       => array(
				'type'    => 'string',
				'default' => '',
			),
			'imageSize'          => array(
				'type'    => 'string',
				'default' => 'medium',
			),
			'fallbackImage'      => array(
				'type'    => 'number',
				'default' => 0,
			),
			'aspectRatio'        => array(
				'type'    => 'string',
				'default' => '',
			),
			'arrows'             => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'pagination'         => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'autoplay'           => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'pauseOnHover'       => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'pauseOnFocus'       => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'pauseAutoplayButton' => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'speed'              => array(
				'type'    => 'number',
				'default' => 3000,
			),
			'loop'               => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'initialSlide'       => array(
				'type'    => 'number',
				'default' => 0,
			),
			'spaceBetween'       => array(
				'type'    => 'number',
				'default' => 20,
			),
			'slidesToShow'       => array(
				'type'    => 'number',
				'default' => 3,
			),
			'slidesToShowTablet' => array(
				'type'    => 'number',
				'default' => 2,
			),
			'slidesToShowMobile' => array(
				'type'    => 'number',
				'default' => 1,
			),
			'hideArrowsMobile'   => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'hideDotsMobile'     => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'slidesToScroll'     => array(
				'type'    => 'number',
				'default' => 1,
			),
			'responsive'         => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'breakpointMd'       => array(
				'type'    => 'number',
				'default' => 768,
			),
			'breakpointLg'       => array(
				'type'    => 'number',
				'default' => 1024,
			),
		);
	}

	/**
	 * Render block on frontend
	 *
	 * @param array $attributes Block attributes.
	 * @return string HTML output.
	 */
	/**
	 * Render block on frontend
	 *
	 * @param array $attributes Block attributes.
	 * @return string HTML output.
	 */
	/**
	 * Check if current request is REST API
	 *
	 * @return bool
	 */
	private function is_rest_request() {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return true;
		}
		if ( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) {
			return true;
		}
		return false;
	}

	/**
	 * Render block on frontend
	 *
	 * @param array    $attributes Block attributes.
	 * @param string   $content    Block content (not used).
	 * @param WP_Block $block      Block instance.
	 * @return string HTML output.
	 */
	public function render_block( $attributes, $content = '', $block = null ) {
		// Clean any output buffers to prevent interference with REST API.
		while ( ob_get_level() > 0 ) {
			ob_end_clean();
		}

		// Ensure attributes is an array.
		if ( ! is_array( $attributes ) ) {
			$attributes = array();
		}

		// Get plugin instance.
		$plugin = PGLD_Plugin::get_instance();
		if ( ! $plugin ) {
			return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'PostGlide plugin not initialized.', 'postglide-responsive-post-slider' ) . '</p></div>';
		}

		// Ensure components are initialized.
		if ( ! $plugin->query || ! $plugin->render ) {
			$plugin->init_components();
		}

		if ( ! $plugin->query || ! $plugin->render ) {
			return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'PostGlide components not available.', 'postglide-responsive-post-slider' ) . '</p></div>';
		}

		try {
			// Convert camelCase to snake_case for compatibility.
			$atts = $this->convert_attributes( $attributes );

			// Get posts.
			$query = $plugin->query->get_posts( $atts );

			// Ensure query is valid.
			if ( ! $query || ! is_a( $query, 'WP_Query' ) ) {
				return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'Invalid query object.', 'postglide-responsive-post-slider' ) . '</p></div>';
			}

			// Check if we have posts.
			if ( ! $query->have_posts() ) {
				return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'No posts found.', 'postglide-responsive-post-slider' ) . '</p></div>';
			}

			// Ensure REST_REQUEST is defined for render method.
			if ( ! defined( 'REST_REQUEST' ) ) {
				define( 'REST_REQUEST', true );
			}

			// Render output - the render method handles its own output buffering.
			$output = $plugin->render->render( $query, $atts );

			// Ensure we return a string.
			if ( ! is_string( $output ) ) {
				return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'Error rendering slider output.', 'postglide-responsive-post-slider' ) . '</p></div>';
			}

			// Clean any extra whitespace.
			$output = trim( $output );

			// Ensure output is not empty.
			if ( empty( $output ) ) {
				return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'No posts found.', 'postglide-responsive-post-slider' ) . '</p></div>';
			}

			// Wrap output in preview container.
			return '<div class="pgld-block-preview">' . $output . '</div>';

		} catch ( \Exception $e ) {
			// Log error but don't expose it to users.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'PostGlide Block Error: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine() . ' | Trace: ' . $e->getTraceAsString() );
			}
			return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'Error rendering slider. Please check your settings.', 'postglide-responsive-post-slider' ) . '</p></div>';
		} catch ( \Error $e ) {
			// Catch PHP 7+ errors.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'PostGlide Block Fatal Error: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine() . ' | Trace: ' . $e->getTraceAsString() );
			}
			return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'Error rendering slider. Please check your settings.', 'postglide-responsive-post-slider' ) . '</p></div>';
		} catch ( \Throwable $e ) {
			// Catch any other throwable (PHP 7+).
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'PostGlide Block Throwable Error: ' . $e->getMessage() . ' | File: ' . $e->getFile() . ' | Line: ' . $e->getLine() );
			}
			return '<div class="pgld-block-preview"><p class="pgld-empty">' . esc_html__( 'Error rendering slider. Please check your settings.', 'postglide-responsive-post-slider' ) . '</p></div>';
		}
	}

	/**
	 * Convert block attributes to shortcode format
	 *
	 * @param array $attributes Block attributes.
	 * @return array Converted attributes.
	 */
	private function convert_attributes( $attributes ) {
		if ( ! is_array( $attributes ) ) {
			$attributes = array();
		}

		$converted = array();

		foreach ( $attributes as $key => $value ) {
			// Skip null values.
			if ( null === $value ) {
				continue;
			}

			// Convert camelCase to snake_case.
			$snake_key = strtolower( preg_replace( '/([A-Z])/', '_$1', $key ) );
			$snake_key = ltrim( $snake_key, '_' );

			// Convert boolean to string.
			if ( is_bool( $value ) ) {
				$value = $value ? 'true' : 'false';
			}

			$converted[ $snake_key ] = $value;
		}

		// Merge with defaults to ensure all required attributes are present.
		$defaults = array(
			'posts'           => 6,
			'post_type'       => 'post',
			'category'        => '',
			'layout'          => 'slider',
			'show_image'      => 'true',
			'show_title'      => 'true',
			'show_excerpt'    => 'true',
			'show_date'       => 'true',
			'show_readmore'   => 'false',
			'excerpt_length'  => 20,
			'arrows'          => 'true',
			'pagination'      => 'true',
			'autoplay'        => 'false',
			'speed'           => 3000,
			'slides_to_show'  => 3,
		);

		return wp_parse_args( $converted, $defaults );
	}

	/**
	 * Enqueue editor assets
	 */
	public function enqueue_editor_assets() {
		wp_enqueue_script( 'pgld-block-editor' );
		wp_enqueue_style( 'pgld-block-editor' );
	}

	/**
	 * Dummy method to prevent fatal errors from cached hooks
	 * This can be removed after deactivating/reactivating the plugin
	 */
	public function register_rest_routes() {
		// This method is no longer needed but kept to prevent fatal errors
		// from cached WordPress hooks. Remove after plugin reactivation.
	}
}