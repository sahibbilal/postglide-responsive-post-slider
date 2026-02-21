<?php
/**
 * Shortcode Handler Class
 *
 * @package PostGlide_Responsive_Post_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode Handler Class
 *
 * Handles shortcode registration and rendering.
 */
class PGLD_Shortcode {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Register shortcodes (only if not already registered).
		if ( ! shortcode_exists( 'pgld_post_slider' ) ) {
			add_shortcode( 'pgld_post_slider', array( $this, 'render' ) );
		}
		if ( ! shortcode_exists( 'pgld' ) ) {
			add_shortcode( 'pgld', array( $this, 'render' ) ); // Alias.
		}
		
		// Enable shortcodes in widgets.
		add_filter( 'widget_text', 'do_shortcode', 11 );
	}

	/**
	 * Render shortcode
	 *
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Shortcode content (unused).
	 * @return string HTML output.
	 */
	public function render( $atts = array(), $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Required by WordPress hook signature.
		// Ensure attributes is an array.
		if ( ! is_array( $atts ) ) {
			$atts = array();
		}

		$plugin = PGLD_Plugin::get_instance();

		if ( ! $plugin ) {
			return '<!-- PostGlide: Plugin not initialized -->';
		}

		// Ensure components are initialized.
		if ( ! $plugin->query || ! $plugin->render ) {
			$plugin->init_components();
		}

		if ( ! $plugin->query || ! $plugin->render ) {
			return '<!-- PostGlide: Components not available -->';
		}

		// Check if using saved slider ID (Custom Post Type first).
		if ( isset( $atts['id'] ) && ! empty( $atts['id'] ) ) {
			$slider_id = absint( $atts['id'] );

			if ( $slider_id && 'pgld_slider' === get_post_type( $slider_id ) ) {
				$settings = get_post_meta( $slider_id, '_pgld_slider_settings', true );
				$design   = get_post_meta( $slider_id, '_pgld_slider_design', true );
				if ( ! is_array( $settings ) ) {
					$settings = array();
				}
				if ( ! is_array( $design ) ) {
					$design = array();
				}
				$atts = array_merge( $settings, $design, $atts );
			} else {
				// Fallback to legacy option-based sliders if present.
				$sliders = get_option( 'pgld_sliders', array() );
				if ( isset( $sliders[ $slider_id ] ) ) {
					$atts = array_merge( $sliders[ $slider_id ], $atts );
				}
			}
		}

		// Get posts or images based on slider type.
		if ( isset( $atts['slider_type'] ) && 'images' === $atts['slider_type'] && ! empty( $atts['image_ids'] ) ) {
			$image_ids = array_map( 'absint', array_map( 'trim', explode( ',', $atts['image_ids'] ) ) );
			$image_ids = array_filter( $image_ids );

			if ( ! empty( $image_ids ) ) {
				$query = new WP_Query(
					array(
						'post_type'      => 'attachment',
						'post_status'    => 'inherit',
						'posts_per_page' => -1,
						'post__in'       => $image_ids,
						'orderby'        => 'post__in',
					)
				);
			} else {
				$query = $plugin->query->get_posts( $atts );
			}
		} else {
			$query = $plugin->query->get_posts( $atts );
		}

		// Merge query attributes with display attributes.
		$display_atts = shortcode_atts(
			array(
				'layout'         => 'slider',
				'show_image'     => 'true',
				'show_title'     => 'true',
				'show_excerpt'   => 'true',
				'show_date'      => 'true',
				'show_readmore'  => 'false',
				'excerpt_length' => 20,
				'image_size'     => 'medium',
				'arrows'         => 'true',
				'pagination'     => 'true',
				'autoplay'        => 'false',
				'speed'           => 3000,
				'loop'            => 'true',
				'slides_to_show'  => 3,
				'slides_to_scroll' => 1,
				'responsive'      => 'true',
				'breakpoint_md'   => 768,
				'breakpoint_lg'   => 1024,
			),
			$atts,
			'pgld_post_slider'
		);

		// Render output.
		$output = $plugin->render->render( $query, $display_atts );
		
		// Return output (WordPress will handle escaping).
		return $output;
	}
}