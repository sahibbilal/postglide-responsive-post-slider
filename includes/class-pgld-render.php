<?php
/**
 * Renderer Class
 *
 * @package pgld_post_slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renderer Class
 *
 * Handles rendering of post sliders with Swiper.js integration.
 */
class PGLD_Render {

	/**
	 * Render slider output
	 *
	 * @param WP_Query $query Query object.
	 * @param array     $atts  Attributes.
	 * @return string HTML output.
	 */
	public function render( $query, $atts ) {
		if ( ! $query->have_posts() ) {
			return $this->render_empty();
		}

		// Parse and sanitize display attributes.
		$atts = $this->parse_display_attributes( $atts );

		// Generate unique ID for this slider instance.
		$slider_id = 'pgld-' . uniqid();

		/**
		 * Action before slider render
		 *
		 * @param string $slider_id Slider ID.
		 * @param array  $atts      Attributes.
		 * @param object $query     Query object.
		 */
		do_action( 'pgld_before_render', $slider_id, $atts, $query );

		// Start output buffering.
		ob_start();

		// Render slider wrapper.
		$this->render_wrapper_start( $slider_id, $atts );

		// Render slider container.
		$this->render_slider_container( $query, $atts, $slider_id );

		// Render navigation.
		if ( 'true' === $atts['arrows'] || '1' === $atts['arrows'] || true === $atts['arrows'] ) {
			$this->render_arrows( $slider_id, $atts );
		}

		// Render pagination.
		if ( 'true' === $atts['pagination'] || '1' === $atts['pagination'] || true === $atts['pagination'] ) {
			$this->render_pagination( $slider_id, $atts );
		}

		// Render pause autoplay button if enabled.
		if ( 'true' === $atts['pause_autoplay_button'] || '1' === $atts['pause_autoplay_button'] || true === $atts['pause_autoplay_button'] ) {
			$this->render_pause_button( $slider_id );
		}

		// Close wrapper.
		$this->render_wrapper_end();

		// Render slider initialization script (skip in REST API/ServerSideRender).
		if ( ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			$this->render_script( $slider_id, $atts );
		}

		// Custom CSS for this slider (if any).
		if ( ! empty( $atts['custom_css'] ) ) {
			$css = wp_kses( wp_unslash( $atts['custom_css'] ), array() );
			if ( ! empty( $css ) ) {
				printf(
					'<style id="%1$s-style">%2$s</style>',
					esc_attr( $slider_id . '-style' ),
					$css
				);
			}
		}

		$output = ob_get_clean();

		/**
		 * Action after slider render
		 *
		 * @param string $slider_id Slider ID.
		 * @param array  $atts      Attributes.
		 * @param object $query     Query object.
		 */
		do_action( 'pgld_after_render', $slider_id, $atts, $query );

		/**
		 * Filter slider output
		 *
		 * @param string $output    HTML output.
		 * @param string $slider_id Slider ID.
		 * @param array  $atts      Attributes.
		 * @param object $query     Query object.
		 */
		$output = apply_filters( 'pgld_slider_output', $output, $slider_id, $atts, $query );

		// Enqueue assets (skip in REST API/ServerSideRender).
		if ( ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			$this->enqueue_assets();
		}

		return $output;
	}

	/**
	 * Parse display attributes
	 *
	 * @param array $atts Raw attributes.
	 * @return array Parsed attributes.
	 */
	private function parse_display_attributes( $atts ) {
		$defaults = array(
			'layout'                => 'slider',
			'template'              => 'default',
			'show_image'            => 'true',
			'show_title'            => 'true',
			'show_excerpt'          => 'true',
			'show_author'           => 'false',
			'show_date'             => 'true',
			'show_readmore'         => 'false',
			'excerpt_length'        => 20,
			'excerpt_source'        => 'auto',
			'strip_shortcodes'      => 'false',
			'title_length'          => 0,
			'readmore_text'         => '',
			'image_size'            => 'medium',
			'fallback_image'        => '',
			'aspect_ratio'          => '',
			'arrows'                => 'true',
			'pagination'            => 'true',
			'autoplay'              => 'false',
			'pause_on_hover'        => 'false',
			'pause_on_focus'        => 'true',
			'pause_autoplay_button' => 'false',
			'speed'                 => 3000,
			'loop'                  => 'true',
			'initial_slide'         => 0,
			'space_between'         => 20,
			'slides_to_show'        => 3,
			'slides_to_show_tablet' => 2,
			'slides_to_show_mobile' => 1,
			'slides_to_scroll'      => 1,
			'hide_arrows_mobile'    => 'false',
			'hide_dots_mobile'      => 'false',
			'responsive'            => 'true',
			'breakpoint_md'         => 768,
			'breakpoint_lg'         => 1024,
			// Extended options from CPT.
			'slider_type'           => 'posts',
			'image_ids'             => '',
			'design_preset'         => 'default',
			'arrows_style'          => 'default',
			'pagination_style'       => 'dots',
			'thumbnail_nav'         => 'false',
			'custom_css'            => '',
			'advanced_swiper'       => '',
		);

		return shortcode_atts( $defaults, $atts, 'pgld_post_slider' );
	}

	/**
	 * Render wrapper start
	 *
	 * @param string $slider_id Unique slider ID.
	 * @param array  $atts      Attributes.
	 */
	private function render_wrapper_start( $slider_id, $atts ) {
		$classes = array(
			'pgld-slider-wrapper',
			'pgld-layout-' . esc_attr( $atts['layout'] ),
		);

		// Template class.
		if ( ! empty( $atts['template'] ) ) {
			$classes[] = 'pgld-template-' . sanitize_html_class( $atts['template'] );
		}

		// Design-related classes.
		if ( ! empty( $atts['design_preset'] ) ) {
			$classes[] = 'pgld-design-' . sanitize_html_class( $atts['design_preset'] );
		}
		if ( ! empty( $atts['arrows_style'] ) ) {
			$classes[] = 'pgld-arrows-' . sanitize_html_class( $atts['arrows_style'] );
		}
		if ( ! empty( $atts['pagination_style'] ) ) {
			$classes[] = 'pgld-pagination-' . sanitize_html_class( $atts['pagination_style'] );
		}
		if ( 'true' === $atts['thumbnail_nav'] ) {
			$classes[] = 'pgld-has-thumbnails';
		}

		// Add RTL class if needed.
		if ( is_rtl() ) {
			$classes[] = 'pgld-rtl';
		}

		/**
		 * Filter wrapper classes
		 *
		 * @param array  $classes CSS classes.
		 * @param string $slider_id Slider ID.
		 * @param array  $atts Attributes.
		 */
		$classes = apply_filters( 'pgld_wrapper_classes', $classes, $slider_id, $atts );

		printf(
			'<div id="%s" class="%s" data-pgld-config=\'%s\' role="region" aria-label="%s\">',
			esc_attr( $slider_id ),
			esc_attr( implode( ' ', $classes ) ),
			wp_json_encode( $this->get_slider_config( $atts ) ),
			esc_attr__( 'Post slider', 'postglide-responsive-post-slider' )
		);
	}

	/**
	 * Get slider configuration for JavaScript
	 *
	 * @param array $atts Attributes.
	 * @return array Configuration array.
	 */
	private function get_slider_config( $atts ) {
		$is_autoplay        = 'true' === $atts['autoplay'] || '1' === $atts['autoplay'] || true === $atts['autoplay'];
		$is_loop            = 'true' === $atts['loop'] || '1' === $atts['loop'] || true === $atts['loop'];
		$is_arrows          = 'true' === $atts['arrows'] || '1' === $atts['arrows'] || true === $atts['arrows'];
		$is_pagination      = 'true' === $atts['pagination'] || '1' === $atts['pagination'] || true === $atts['pagination'];
		$pause_on_hover    = 'true' === $atts['pause_on_hover'] || '1' === $atts['pause_on_hover'] || true === $atts['pause_on_hover'];
		$pause_on_focus     = 'true' === $atts['pause_on_focus'] || '1' === $atts['pause_on_focus'] || true === $atts['pause_on_focus'];
		$hide_arrows_mobile = 'true' === $atts['hide_arrows_mobile'] || '1' === $atts['hide_arrows_mobile'] || true === $atts['hide_arrows_mobile'];
		$hide_dots_mobile   = 'true' === $atts['hide_dots_mobile'] || '1' === $atts['hide_dots_mobile'] || true === $atts['hide_dots_mobile'];

		$autoplay_config = false;
		if ( $is_autoplay ) {
			$autoplay_config = array( 'delay' => absint( $atts['speed'] ) );
			if ( $pause_on_hover ) {
				$autoplay_config['pauseOnMouseEnter'] = true;
			}
			if ( $pause_on_focus ) {
				$autoplay_config['pauseOnKeyboardFocus'] = true;
			}
			$autoplay_config['disableOnInteraction'] = false;
		}

		$config = array(
			'layout'        => sanitize_text_field( $atts['layout'] ),
			'autoplay'      => $autoplay_config,
			'loop'          => $is_loop,
			'slidesPerView' => absint( $atts['slides_to_show'] ),
			'spaceBetween'  => absint( $atts['space_between'] ),
			'initialSlide'  => absint( $atts['initial_slide'] ),
			// Swiper navigation: use default button classes when enabled.
			'navigation'    => $is_arrows ? array(
				'nextEl' => '.swiper-button-next',
				'prevEl' => '.swiper-button-prev',
			) : false,
			'pagination'     => $is_pagination ? array( 'clickable' => true ) : false,
			'breakpoints'   => array(
				320 => array(
					'slidesPerView' => absint( $atts['slides_to_show_mobile'] ),
					'spaceBetween'  => 10,
					'navigation'    => $hide_arrows_mobile ? false : ( $is_arrows ? array(
						'nextEl' => '.swiper-button-next',
						'prevEl' => '.swiper-button-prev',
					) : false ),
					'pagination'    => $hide_dots_mobile ? false : ( $is_pagination ? array( 'clickable' => true ) : false ),
				),
				absint( $atts['breakpoint_md'] ) => array(
					'slidesPerView' => absint( $atts['slides_to_show_tablet'] ),
					'spaceBetween'  => 15,
				),
				absint( $atts['breakpoint_lg'] ) => array(
					'slidesPerView' => absint( $atts['slides_to_show'] ),
					'spaceBetween'  => absint( $atts['space_between'] ),
				),
			),
			'keyboard'      => array(
				'enabled' => true,
			),
			'a11y'          => array(
				'prevSlideMessage'  => __( 'Previous slide', 'postglide-responsive-post-slider' ),
				'nextSlideMessage'  => __( 'Next slide', 'postglide-responsive-post-slider' ),
				'firstSlideMessage' => __( 'This is the first slide', 'postglide-responsive-post-slider' ),
				'lastSlideMessage'  => __( 'This is the last slide', 'postglide-responsive-post-slider' ),
			),
		);

		// Merge advanced Swiper options (JSON) if provided.
		if ( ! empty( $atts['advanced_swiper'] ) ) {
			$raw_json = wp_unslash( $atts['advanced_swiper'] );
			$extra    = json_decode( $raw_json, true );

			if ( is_array( $extra ) ) {
				$config = array_replace_recursive( $config, $extra );
			}
		}

		return $config;
	}

	/**
	 * Render slider container
	 *
	 * @param WP_Query $query     Query object.
	 * @param array     $atts      Attributes.
	 * @param string    $slider_id Slider ID.
	 */
	private function render_slider_container( $query, $atts, $slider_id ) {
		$layout = sanitize_text_field( $atts['layout'] );

		if ( 'grid' === $layout ) {
			$this->render_grid_container( $query, $atts );
		} else {
			$this->render_swiper_container( $query, $atts, $slider_id );
		}
	}

	/**
	 * Render Swiper container (for slider/carousel)
	 *
	 * @param WP_Query $query     Query object.
	 * @param array     $atts      Attributes.
	 * @param string    $slider_id Slider ID.
	 */
	private function render_swiper_container( $query, $atts, $slider_id ) {
		?>
		<div class="swiper" id="<?php echo esc_attr( $slider_id . '-swiper' ); ?>">
			<div class="swiper-wrapper">
				<?php
				while ( $query->have_posts() ) {
					$query->the_post();
					$this->render_slide( $atts );
				}
				wp_reset_postdata();
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render grid container
	 *
	 * @param WP_Query $query Query object.
	 * @param array     $atts  Attributes.
	 */
	private function render_grid_container( $query, $atts ) {
		$slides_to_show = absint( $atts['slides_to_show'] );
		$grid_class     = 'pgld-grid pgld-grid-' . $slides_to_show;
		?>
		<div class="<?php echo esc_attr( $grid_class ); ?>">
			<?php
			while ( $query->have_posts() ) {
				$query->the_post();
				$this->render_slide( $atts );
			}
			wp_reset_postdata();
			?>
		</div>
		<?php
	}

	/**
	 * Render single slide
	 *
	 * @param array $atts Attributes.
	 */
	private function render_slide( $atts ) {
		$layout = sanitize_text_field( $atts['layout'] );
		$slide_class = 'grid' === $layout ? 'pgld-grid-item' : 'swiper-slide';
		?>
		<div class="<?php echo esc_attr( $slide_class ); ?>">
			<article class="pgld-slide-content" role="article">
				<?php
				// Featured image.
				if ( 'true' === $atts['show_image'] || '1' === $atts['show_image'] || true === $atts['show_image'] ) {
					$this->render_image( $atts['image_size'], $atts );
				}

				// Content wrapper.
				?>
				<div class="pgld-slide-body">
					<?php
					// Title.
					if ( 'true' === $atts['show_title'] || '1' === $atts['show_title'] || true === $atts['show_title'] ) {
						$this->render_title( $atts );
					}

					// Author.
					if ( 'true' === $atts['show_author'] || '1' === $atts['show_author'] || true === $atts['show_author'] ) {
						$this->render_author();
					}

					// Date.
					if ( 'true' === $atts['show_date'] || '1' === $atts['show_date'] || true === $atts['show_date'] ) {
						$this->render_date();
					}

					// Excerpt.
					if ( 'true' === $atts['show_excerpt'] || '1' === $atts['show_excerpt'] || true === $atts['show_excerpt'] ) {
						$this->render_excerpt( absint( $atts['excerpt_length'] ), $atts );
					}

					// Read more link.
					if ( 'true' === $atts['show_readmore'] || '1' === $atts['show_readmore'] || true === $atts['show_readmore'] ) {
						$this->render_readmore( $atts );
					}
					?>
				</div>
			</article>
		</div>
		<?php
	}

	/**
	 * Render featured image
	 *
	 * @param string $size Image size.
	 * @param array  $atts Attributes.
	 */
	private function render_image( $size, $atts = array() ) {
		$image_id   = get_post_thumbnail_id();
		$image_url  = '';
		$image_alt  = '';
		$image_data = null;

		// Get featured image if available.
		if ( $image_id ) {
			$image_url  = wp_get_attachment_image_url( $image_id, $size );
			$image_alt  = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
			$image_data = wp_get_attachment_image_src( $image_id, $size );
		}

		// Use fallback image if no featured image.
		if ( empty( $image_url ) && ! empty( $atts['fallback_image'] ) ) {
			$fallback_id = absint( $atts['fallback_image'] );
			if ( $fallback_id ) {
				$image_url  = wp_get_attachment_image_url( $fallback_id, $size );
				$image_alt  = get_post_meta( $fallback_id, '_wp_attachment_image_alt', true );
				$image_data = wp_get_attachment_image_src( $fallback_id, $size );
			}
		}

		// Skip if still no image.
		if ( empty( $image_url ) ) {
			return;
		}

		if ( empty( $image_alt ) ) {
			$image_alt = get_the_title();
		}

		// Aspect ratio class.
		$aspect_class = '';
		if ( ! empty( $atts['aspect_ratio'] ) ) {
			$aspect_class = 'pgld-aspect-' . sanitize_html_class( $atts['aspect_ratio'] );
		}

		?>
		<div class="pgld-slide-image <?php echo esc_attr( $aspect_class ); ?>">
			<a href="<?php echo esc_url( get_permalink() ); ?>" aria-label="<?php echo esc_attr( get_the_title() ); ?>">
				<img 
					src="<?php echo esc_url( $image_url ); ?>" 
					alt="<?php echo esc_attr( $image_alt ); ?>"
					loading="lazy"
					class="pgld-image"
					width="<?php echo esc_attr( $image_data[1] ?? '' ); ?>"
					height="<?php echo esc_attr( $image_data[2] ?? '' ); ?>"
				/>
			</a>
		</div>
		<?php
	}

	/**
	 * Render post title
	 *
	 * @param array $atts Attributes.
	 */
	private function render_title( $atts = array() ) {
		$title = get_the_title();
		
		// Apply title length limit if set.
		if ( ! empty( $atts['title_length'] ) && absint( $atts['title_length'] ) > 0 ) {
			$title_length = absint( $atts['title_length'] );
			$title        = wp_trim_words( $title, $title_length, '...' );
		}
		
		?>
		<h3 class="pgld-slide-title">
			<a href="<?php echo esc_url( get_permalink() ); ?>">
				<?php echo esc_html( $title ); ?>
			</a>
		</h3>
		<?php
	}

	/**
	 * Render post date
	 */
	private function render_date() {
		?>
		<div class="pgld-slide-date">
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
				<?php echo esc_html( get_the_date() ); ?>
			</time>
		</div>
		<?php
	}

	/**
	 * Render post author
	 */
	private function render_author() {
		$author_name = get_the_author();
		if ( empty( $author_name ) ) {
			return;
		}
		?>
		<div class="pgld-slide-author">
			<?php
			printf(
				/* translators: %s: author name */
				esc_html__( 'By %s', 'postglide-responsive-post-slider' ),
				esc_html( $author_name )
			);
			?>
		</div>
		<?php
	}

	/**
	 * Render post excerpt
	 *
	 * @param int   $length Excerpt length.
	 * @param array $atts   Attributes.
	 */
	private function render_excerpt( $length, $atts = array() ) {
		$excerpt_source = isset( $atts['excerpt_source'] ) ? $atts['excerpt_source'] : 'auto';
		$strip_shortcodes = isset( $atts['strip_shortcodes'] ) && ( 'true' === $atts['strip_shortcodes'] || '1' === $atts['strip_shortcodes'] || true === $atts['strip_shortcodes'] );

		// Get excerpt based on source.
		if ( 'manual' === $excerpt_source ) {
			$excerpt = get_the_excerpt();
		} else {
			// Auto: try excerpt first, then content.
			$excerpt = get_the_excerpt();
			if ( empty( $excerpt ) ) {
				$excerpt = get_the_content();
			}
		}

		// Strip shortcodes if requested.
		if ( $strip_shortcodes ) {
			$excerpt = strip_shortcodes( $excerpt );
		}

		// Apply filter for excerpt length.
		$length = apply_filters( 'pgld_excerpt_length', $length, $atts );

		// Trim to length.
		$excerpt = wp_trim_words( $excerpt, $length, '...' );

		// Apply filter for excerpt content.
		$excerpt = apply_filters( 'pgld_excerpt_content', $excerpt, $length, $atts );

		?>
		<div class="pgld-slide-excerpt">
			<?php echo wp_kses_post( $excerpt ); ?>
		</div>
		<?php
	}

	/**
	 * Render read more link
	 *
	 * @param array $atts Attributes.
	 */
	private function render_readmore( $atts = array() ) {
		$readmore_text = ! empty( $atts['readmore_text'] ) ? sanitize_text_field( $atts['readmore_text'] ) : __( 'Read More', 'postglide-responsive-post-slider' );
		?>
		<div class="pgld-slide-readmore">
			<a href="<?php echo esc_url( get_permalink() ); ?>" class="pgld-readmore-link">
				<?php echo esc_html( $readmore_text ); ?>
				<span class="screen-reader-text"><?php echo esc_html( get_the_title() ); ?></span>
			</a>
		</div>
		<?php
	}

	/**
	 * Render navigation arrows
	 *
	 * @param string $slider_id Slider ID.
	 * @param array  $atts      Attributes.
	 */
	private function render_arrows( $slider_id, $atts = array() ) {
		?>
		<button 
			class="swiper-button-prev" 
			aria-label="<?php esc_attr_e( 'Previous slide', 'postglide-responsive-post-slider' ); ?>"
			type="button"
			role="button"
			tabindex="0"
		>
			<span class="screen-reader-text"><?php esc_html_e( 'Previous', 'postglide-responsive-post-slider' ); ?></span>
		</button>
		<button 
			class="swiper-button-next" 
			aria-label="<?php esc_attr_e( 'Next slide', 'postglide-responsive-post-slider' ); ?>"
			type="button"
			role="button"
			tabindex="0"
		>
			<span class="screen-reader-text"><?php esc_html_e( 'Next', 'postglide-responsive-post-slider' ); ?></span>
		</button>
		<?php
	}

	/**
	 * Render pagination dots
	 *
	 * @param string $slider_id Slider ID.
	 * @param array  $atts      Attributes.
	 */
	private function render_pagination( $slider_id, $atts = array() ) {
		$pagination_type = isset( $atts['pagination_style'] ) ? $atts['pagination_style'] : 'dots';
		$pagination_class = 'swiper-pagination';
		if ( 'fraction' === $pagination_type ) {
			$pagination_class .= ' swiper-pagination-fraction';
		} elseif ( 'progress' === $pagination_type ) {
			$pagination_class .= ' swiper-pagination-progressbar';
		}
		?>
		<div class="<?php echo esc_attr( $pagination_class ); ?>" role="tablist" aria-label="<?php esc_attr_e( 'Slide pagination', 'postglide-responsive-post-slider' ); ?>"></div>
		<?php
	}

	/**
	 * Render pause autoplay button
	 *
	 * @param string $slider_id Slider ID.
	 */
	private function render_pause_button( $slider_id ) {
		?>
		<button 
			class="pgld-pause-autoplay" 
			aria-label="<?php esc_attr_e( 'Pause autoplay', 'postglide-responsive-post-slider' ); ?>"
			type="button"
			role="button"
			tabindex="0"
			data-slider-id="<?php echo esc_attr( $slider_id ); ?>"
		>
			<span class="pgld-pause-icon" aria-hidden="true">â¸</span>
			<span class="pgld-play-icon" aria-hidden="true" style="display:none;">â–¶</span>
			<span class="screen-reader-text"><?php esc_html_e( 'Pause autoplay', 'postglide-responsive-post-slider' ); ?></span>
		</button>
		<?php
	}

	/**
	 * Render wrapper end
	 */
	private function render_wrapper_end() {
		?>
		</div>
		<?php
	}

	/**
	 * Render slider initialization script
	 *
	 * @param string $slider_id Slider ID.
	 * @param array  $atts      Attributes.
	 */
	private function render_script( $slider_id, $atts ) {
		$layout = sanitize_text_field( $atts['layout'] );
		if ( 'grid' === $layout ) {
			return; // Grid doesn't need Swiper initialization.
		}

		?>
		<script>
		(function() {
			if (typeof Swiper !== 'undefined') {
				var sliderEl = document.getElementById('<?php echo esc_js( $slider_id ); ?>');
				var config = sliderEl ? sliderEl.getAttribute('data-pgld-config') : null;
				if (config) {
					try {
						var swiperConfig = JSON.parse(config);
						var swiperEl = document.getElementById('<?php echo esc_js( $slider_id . '-swiper' ); ?>');
						if (swiperEl) {
							new Swiper(swiperEl, swiperConfig);
						}
					} catch(e) {
						// Silently fail - configuration error handled
					}
				}
			}
		})();
		</script>
		<?php
	}

	/**
	 * Render empty state
	 *
	 * @return string Empty message.
	 */
	private function render_empty() {
		return '<p class="pgld-empty">' . esc_html__( 'No posts found.', 'postglide-responsive-post-slider' ) . '</p>';
	}

	/**
	 * Enqueue assets
	 */
	private function enqueue_assets() {
		$plugin = PGLD_Plugin::get_instance();
		if ( $plugin && $plugin->assets ) {
			$plugin->assets->enqueue_frontend();
		}
	}
}