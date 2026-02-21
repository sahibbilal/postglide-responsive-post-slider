<?php
/**
 * Custom Post Type Class
 *
 * @package pgld_post_slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the `pgld_slider` custom post type and its meta boxes.
 */
class PGLD_CPT {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_meta_boxes' ) );
		add_action( 'save_post_pgld_slider', array( $this, 'save_meta_boxes' ) );
		add_filter( 'manage_pgld_slider_posts_columns', array( $this, 'add_shortcode_column' ) );
		add_action( 'manage_pgld_slider_posts_custom_column', array( $this, 'render_shortcode_column' ), 10, 2 );
	}

	/**
	 * Register the custom post type.
	 */
	public function register_post_type() {
		$labels = array(
			'name'                  => __( 'Post Sliders', 'postglide-responsive-post-slider' ),
			'singular_name'         => __( 'Post Slider', 'postglide-responsive-post-slider' ),
			'menu_name'             => __( 'Post Sliders', 'postglide-responsive-post-slider' ),
			'name_admin_bar'        => __( 'Post Slider', 'postglide-responsive-post-slider' ),
			'add_new'               => __( 'Add New', 'postglide-responsive-post-slider' ),
			'add_new_item'          => __( 'Add New Slider', 'postglide-responsive-post-slider' ),
			'new_item'              => __( 'New Slider', 'postglide-responsive-post-slider' ),
			'edit_item'             => __( 'Edit Slider', 'postglide-responsive-post-slider' ),
			'view_item'             => __( 'View Slider', 'postglide-responsive-post-slider' ),
			'all_items'             => __( 'All Sliders', 'postglide-responsive-post-slider' ),
			'search_items'          => __( 'Search Sliders', 'postglide-responsive-post-slider' ),
			'not_found'             => __( 'No sliders found.', 'postglide-responsive-post-slider' ),
			'not_found_in_trash'    => __( 'No sliders found in Trash.', 'postglide-responsive-post-slider' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => false,
			'show_ui'            => true,
			'show_in_menu'       => false, // We add a custom top-level menu in PGLD_Admin.
			'show_in_admin_bar'  => true,
			'show_in_nav_menus'  => false,
			'exclude_from_search'=> true,
			'publicly_queryable' => false,
			'has_archive'        => false,
			'rewrite'            => false,
			'supports'           => array( 'title' ),
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
		);

		register_post_type( 'pgld_slider', $args );
	}

	/**
	 * Register meta boxes.
	 */
	public function register_meta_boxes() {
		add_meta_box(
			'pgld_slider_settings',
			__( 'Slider Settings', 'postglide-responsive-post-slider' ),
			array( $this, 'render_settings_meta_box' ),
			'pgld_slider',
			'normal',
			'high'
		);

		add_meta_box(
			'pgld_slider_design',
			__( 'Design & Advanced', 'postglide-responsive-post-slider' ),
			array( $this, 'render_design_meta_box' ),
			'pgld_slider',
			'normal',
			'default'
		);
	}

	/**
	 * Get default slider settings.
	 *
	 * @return array
	 */
	private function get_default_settings() {
		return array(
			'layout'                => 'slider',
			'template'              => 'default',
			'posts'                 => 6,
			'post_type'             => 'post',
			'category'              => '',
			'category_ids'          => '',
			'category__not_in'      => '',
			'tag'                   => '',
			'exclude_ids'           => '',
			'offset'                => 0,
			'ignore_sticky'         => 'true',
			'orderby'               => 'date',
			'order'                 => 'DESC',
			'show_image'            => 'true',
			'show_title'            => 'true',
			'show_excerpt'          => 'true',
			'show_date'             => 'true',
			'show_author'           => 'false',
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
			'hide_arrows_mobile'    => 'false',
			'hide_dots_mobile'      => 'false',
			'slider_type'           => 'posts',
			'image_ids'             => '',
		);
	}

	/**
	 * Get default design settings.
	 *
	 * @return array
	 */
	private function get_default_design() {
		return array(
			'design_preset'    => 'default',
			'arrows_style'     => 'default',
			'pagination_style' => 'dots',
			'thumbnail_nav'    => 'false',
			'custom_css'       => '',
			'advanced_swiper'  => '',
		);
	}

	/**
	 * Render settings meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_settings_meta_box( $post ) {
		wp_nonce_field( 'pgld_save_slider_meta', 'pgld_slider_meta_nonce' );

		$settings = get_post_meta( $post->ID, '_pgld_slider_settings', true );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$settings = wp_parse_args( $settings, $this->get_default_settings() );

		$post_types         = get_post_types( array( 'public' => true ), 'objects' );
		$selected_post_type = ! empty( $settings['post_type'] ) ? explode( ',', $settings['post_type'] ) : array( 'post' );

		$categories         = get_categories( array( 'hide_empty' => false ) );
		$selected_cats      = ! empty( $settings['category_ids'] ) ? explode( ',', $settings['category_ids'] ) : array();
		?>
		<table class="form-table">
			<tr class="wps-source-common">
				<th scope="row">
					<label for="wps_layout"><?php esc_html_e( 'Layout', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_layout" name="pgld_slider_settings[layout]">
						<option value="slider" <?php selected( $settings['layout'], 'slider' ); ?>><?php esc_html_e( 'Slider', 'postglide-responsive-post-slider' ); ?></option>
						<option value="carousel" <?php selected( $settings['layout'], 'carousel' ); ?>><?php esc_html_e( 'Carousel', 'postglide-responsive-post-slider' ); ?></option>
						<option value="grid" <?php selected( $settings['layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="wps-source-common">
				<th scope="row">
					<label for="wps_template"><?php esc_html_e( 'Template', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_template" name="pgld_slider_settings[template]">
						<option value="default" <?php selected( $settings['template'], 'default' ); ?>><?php esc_html_e( 'Default', 'postglide-responsive-post-slider' ); ?></option>
						<option value="card" <?php selected( $settings['template'], 'card' ); ?>><?php esc_html_e( 'Card', 'postglide-responsive-post-slider' ); ?></option>
						<option value="list" <?php selected( $settings['template'], 'list' ); ?>><?php esc_html_e( 'List', 'postglide-responsive-post-slider' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Choose a template layout style.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_posts"><?php esc_html_e( 'Number of Posts', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_posts" name="pgld_slider_settings[posts]" value="<?php echo esc_attr( $settings['posts'] ); ?>" min="1" max="50" class="small-text">
				</td>
			</tr>
			<tr class="wps-source-common">
				<th scope="row">
					<label for="pgld_slider_type"><?php esc_html_e( 'Content Source', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="pgld_slider_type" name="pgld_slider_settings[slider_type]">
						<option value="posts" <?php selected( $settings['slider_type'], 'posts' ); ?>><?php esc_html_e( 'Posts', 'postglide-responsive-post-slider' ); ?></option>
						<option value="images" <?php selected( $settings['slider_type'], 'images' ); ?>><?php esc_html_e( 'Images (Media Library)', 'postglide-responsive-post-slider' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'Choose whether to show posts or images from the media library.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_post_type"><?php esc_html_e( 'Post Types', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_post_type" name="pgld_slider_settings[post_type][]" class="wps-select2" multiple="multiple" style="width:100%;">
						<?php foreach ( $post_types as $post_type ) : ?>
							<option value="<?php echo esc_attr( $post_type->name ); ?>" <?php selected( in_array( $post_type->name, $selected_post_type, true ) ); ?>>
								<?php echo esc_html( $post_type->label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Select one or more post types. Default: post.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_category_ids"><?php esc_html_e( 'Categories', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_category_ids" name="pgld_slider_settings[category_ids][]" class="wps-select2" multiple="multiple" style="width:100%;">
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( in_array( (string) $category->term_id, $selected_cats, true ) ); ?>>
								<?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Select one or more categories (optional).', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_tag"><?php esc_html_e( 'Tag Slug', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="text" id="wps_tag" name="pgld_slider_settings[tag]" value="<?php echo esc_attr( $settings['tag'] ); ?>" class="regular-text">
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_orderby"><?php esc_html_e( 'Order By', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_orderby" name="pgld_slider_settings[orderby]">
						<option value="date" <?php selected( $settings['orderby'], 'date' ); ?>><?php esc_html_e( 'Date', 'postglide-responsive-post-slider' ); ?></option>
						<option value="title" <?php selected( $settings['orderby'], 'title' ); ?>><?php esc_html_e( 'Title', 'postglide-responsive-post-slider' ); ?></option>
						<option value="rand" <?php selected( $settings['orderby'], 'rand' ); ?>><?php esc_html_e( 'Random', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_order"><?php esc_html_e( 'Order', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_order" name="pgld_slider_settings[order]">
						<option value="DESC" <?php selected( $settings['order'], 'DESC' ); ?>><?php esc_html_e( 'Descending', 'postglide-responsive-post-slider' ); ?></option>
						<option value="ASC" <?php selected( $settings['order'], 'ASC' ); ?>><?php esc_html_e( 'Ascending', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_category_not_in"><?php esc_html_e( 'Exclude Categories', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_category_not_in" name="pgld_slider_settings[category__not_in][]" class="wps-select2" multiple="multiple" style="width:100%;">
						<?php foreach ( $categories as $category ) : ?>
							<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( in_array( (string) $category->term_id, explode( ',', $settings['category__not_in'] ), true ) ); ?>>
								<?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
							</option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Select categories to exclude (optional).', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_exclude_ids"><?php esc_html_e( 'Exclude Post IDs', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="text" id="wps_exclude_ids" name="pgld_slider_settings[exclude_ids]" value="<?php echo esc_attr( $settings['exclude_ids'] ); ?>" class="regular-text" placeholder="123, 456, 789">
					<p class="description"><?php esc_html_e( 'Comma-separated post IDs to exclude.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_offset"><?php esc_html_e( 'Offset', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_offset" name="pgld_slider_settings[offset]" value="<?php echo esc_attr( $settings['offset'] ); ?>" min="0" class="small-text">
					<p class="description"><?php esc_html_e( 'Number of posts to skip.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row"><?php esc_html_e( 'Ignore Sticky Posts', 'postglide-responsive-post-slider' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="pgld_slider_settings[ignore_sticky]" value="true" <?php checked( $settings['ignore_sticky'], 'true' ); ?>>
						<?php esc_html_e( 'Ignore sticky posts in query', 'postglide-responsive-post-slider' ); ?>
					</label>
				</td>
			</tr>
			<tr class="wps-source-images">
				<th scope="row">
					<label for="wps_image_ids"><?php esc_html_e( 'Images', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<?php
					$image_ids = array();
					if ( ! empty( $settings['image_ids'] ) ) {
						$image_ids = array_map( 'absint', explode( ',', $settings['image_ids'] ) );
						$image_ids = array_filter( $image_ids );
					}
					?>
					<input type="hidden" id="wps_image_ids" name="pgld_slider_settings[image_ids]" value="<?php echo esc_attr( $settings['image_ids'] ); ?>" />
					<button type="button" class="button wps-select-images"><?php esc_html_e( 'Select Images', 'postglide-responsive-post-slider' ); ?></button>
					<ul class="wps-image-list">
						<?php
						if ( ! empty( $image_ids ) ) {
							$attachments = get_posts(
								array(
									'post_type'      => 'attachment',
									'post__in'       => $image_ids,
									'orderby'        => 'post__in',
									'posts_per_page' => -1,
								)
							);
							foreach ( $attachments as $attachment ) {
								$thumb = wp_get_attachment_image_src( $attachment->ID, 'thumbnail' );
								if ( $thumb ) {
									echo '<li data-id="' . esc_attr( $attachment->ID ) . '"><img src="' . esc_url( $thumb[0] ) . '" alt="" /></li>';
								}
							}
						}
						?>
					</ul>
					<p class="description"><?php esc_html_e( 'Select one or more images from the Media Library when Content Source is set to Images.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row"><?php esc_html_e( 'Show Elements', 'postglide-responsive-post-slider' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="pgld_slider_settings[show_image]" value="true" <?php checked( $settings['show_image'], 'true' ); ?>>
						<?php esc_html_e( 'Featured Image', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[show_title]" value="true" <?php checked( $settings['show_title'], 'true' ); ?>>
						<?php esc_html_e( 'Title', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[show_author]" value="true" <?php checked( $settings['show_author'], 'true' ); ?>>
						<?php esc_html_e( 'Author', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[show_excerpt]" value="true" <?php checked( $settings['show_excerpt'], 'true' ); ?>>
						<?php esc_html_e( 'Excerpt', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[show_date]" value="true" <?php checked( $settings['show_date'], 'true' ); ?>>
						<?php esc_html_e( 'Date', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[show_readmore]" value="true" <?php checked( $settings['show_readmore'], 'true' ); ?>>
						<?php esc_html_e( 'Read More Link', 'postglide-responsive-post-slider' ); ?>
					</label>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_excerpt_length"><?php esc_html_e( 'Excerpt Length (words)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_excerpt_length" name="pgld_slider_settings[excerpt_length]" value="<?php echo esc_attr( $settings['excerpt_length'] ); ?>" min="5" max="100" class="small-text">
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_excerpt_source"><?php esc_html_e( 'Excerpt Source', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_excerpt_source" name="pgld_slider_settings[excerpt_source]">
						<option value="auto" <?php selected( $settings['excerpt_source'], 'auto' ); ?>><?php esc_html_e( 'Auto (excerpt or content)', 'postglide-responsive-post-slider' ); ?></option>
						<option value="manual" <?php selected( $settings['excerpt_source'], 'manual' ); ?>><?php esc_html_e( 'Manual excerpt only', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row"><?php esc_html_e( 'Strip Shortcodes from Excerpt', 'postglide-responsive-post-slider' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="pgld_slider_settings[strip_shortcodes]" value="true" <?php checked( $settings['strip_shortcodes'], 'true' ); ?>>
						<?php esc_html_e( 'Remove shortcodes from excerpt text', 'postglide-responsive-post-slider' ); ?>
					</label>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_title_length"><?php esc_html_e( 'Title Length (words)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_title_length" name="pgld_slider_settings[title_length]" value="<?php echo esc_attr( $settings['title_length'] ); ?>" min="0" class="small-text" placeholder="0 = no limit">
					<p class="description"><?php esc_html_e( 'Limit title length in words (0 = no limit).', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr class="wps-source-posts">
				<th scope="row">
					<label for="wps_readmore_text"><?php esc_html_e( 'Read More Text', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="text" id="wps_readmore_text" name="pgld_slider_settings[readmore_text]" value="<?php echo esc_attr( $settings['readmore_text'] ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Read More', 'postglide-responsive-post-slider' ); ?>">
					<p class="description"><?php esc_html_e( 'Custom text for read more link (leave empty for default).', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_image_size"><?php esc_html_e( 'Image Size', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_image_size" name="pgld_slider_settings[image_size]">
						<?php
						$image_sizes = array( 'thumbnail', 'medium', 'medium_large', 'large', 'full' );
						foreach ( $image_sizes as $size ) {
							$size_info = '';
							if ( function_exists( 'wp_get_registered_image_subsizes' ) ) {
								$sizes = wp_get_registered_image_subsizes();
								if ( isset( $sizes[ $size ] ) ) {
									$size_info = ' (' . $sizes[ $size ]['width'] . 'Ã—' . $sizes[ $size ]['height'] . ')';
								}
							}
							?>
							<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $settings['image_size'], $size ); ?>>
								<?php echo esc_html( ucfirst( str_replace( '_', ' ', $size ) ) . $size_info ); ?>
							</option>
							<?php
						}
						?>
					</select>
					<p class="description"><?php esc_html_e( 'Select a registered image size.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_fallback_image"><?php esc_html_e( 'Fallback Image', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<?php
					$fallback_id = ! empty( $settings['fallback_image'] ) ? absint( $settings['fallback_image'] ) : 0;
					$fallback_url = $fallback_id ? wp_get_attachment_image_url( $fallback_id, 'thumbnail' ) : '';
					?>
					<input type="hidden" id="wps_fallback_image" name="pgld_slider_settings[fallback_image]" value="<?php echo esc_attr( $fallback_id ); ?>" />
					<button type="button" class="button wps-select-fallback-image"><?php esc_html_e( 'Select Image', 'postglide-responsive-post-slider' ); ?></button>
					<?php if ( $fallback_url ) : ?>
						<img src="<?php echo esc_url( $fallback_url ); ?>" alt="" style="max-width: 100px; margin-left: 10px; vertical-align: middle;" />
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Image to use when post has no featured image.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_aspect_ratio"><?php esc_html_e( 'Aspect Ratio', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_aspect_ratio" name="pgld_slider_settings[aspect_ratio]">
						<option value="" <?php selected( $settings['aspect_ratio'], '' ); ?>><?php esc_html_e( 'Default', 'postglide-responsive-post-slider' ); ?></option>
						<option value="16-9" <?php selected( $settings['aspect_ratio'], '16-9' ); ?>>16:9</option>
						<option value="4-3" <?php selected( $settings['aspect_ratio'], '4-3' ); ?>>4:3</option>
						<option value="1-1" <?php selected( $settings['aspect_ratio'], '1-1' ); ?>>1:1</option>
					</select>
					<p class="description"><?php esc_html_e( 'Force a specific aspect ratio for images.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Slider Controls', 'postglide-responsive-post-slider' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="pgld_slider_settings[arrows]" value="true" <?php checked( $settings['arrows'], 'true' ); ?>>
						<?php esc_html_e( 'Navigation Arrows', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[pagination]" value="true" <?php checked( $settings['pagination'], 'true' ); ?>>
						<?php esc_html_e( 'Pagination Dots', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[autoplay]" value="true" <?php checked( $settings['autoplay'], 'true' ); ?>>
						<?php esc_html_e( 'Autoplay', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[pause_on_hover]" value="true" <?php checked( $settings['pause_on_hover'], 'true' ); ?>>
						<?php esc_html_e( 'Pause on Hover', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[pause_on_focus]" value="true" <?php checked( $settings['pause_on_focus'], 'true' ); ?>>
						<?php esc_html_e( 'Pause on Focus (Accessibility)', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[pause_autoplay_button]" value="true" <?php checked( $settings['pause_autoplay_button'], 'true' ); ?>>
						<?php esc_html_e( 'Show Pause Autoplay Button', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[loop]" value="true" <?php checked( $settings['loop'], 'true' ); ?>>
						<?php esc_html_e( 'Loop Slides', 'postglide-responsive-post-slider' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_speed"><?php esc_html_e( 'Autoplay Speed (ms)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_speed" name="pgld_slider_settings[speed]" value="<?php echo esc_attr( $settings['speed'] ); ?>" class="small-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_slides_to_show"><?php esc_html_e( 'Slides to Show (Desktop)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_slides_to_show" name="pgld_slider_settings[slides_to_show]" value="<?php echo esc_attr( $settings['slides_to_show'] ); ?>" min="1" max="6" class="small-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_slides_to_show_tablet"><?php esc_html_e( 'Slides to Show (Tablet)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_slides_to_show_tablet" name="pgld_slider_settings[slides_to_show_tablet]" value="<?php echo esc_attr( $settings['slides_to_show_tablet'] ); ?>" min="1" max="4" class="small-text">
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_slides_to_show_mobile"><?php esc_html_e( 'Slides to Show (Mobile)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_slides_to_show_mobile" name="pgld_slider_settings[slides_to_show_mobile]" value="<?php echo esc_attr( $settings['slides_to_show_mobile'] ); ?>" min="1" max="2" class="small-text">
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Hide on Mobile', 'postglide-responsive-post-slider' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="pgld_slider_settings[hide_arrows_mobile]" value="true" <?php checked( $settings['hide_arrows_mobile'], 'true' ); ?>>
						<?php esc_html_e( 'Hide Arrows on Mobile', 'postglide-responsive-post-slider' ); ?>
					</label><br>
					<label>
						<input type="checkbox" name="pgld_slider_settings[hide_dots_mobile]" value="true" <?php checked( $settings['hide_dots_mobile'], 'true' ); ?>>
						<?php esc_html_e( 'Hide Dots on Mobile', 'postglide-responsive-post-slider' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_initial_slide"><?php esc_html_e( 'Initial Slide', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_initial_slide" name="pgld_slider_settings[initial_slide]" value="<?php echo esc_attr( $settings['initial_slide'] ); ?>" min="0" class="small-text">
					<p class="description"><?php esc_html_e( 'Index of the slide to start from (0 = first slide).', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_space_between"><?php esc_html_e( 'Space Between Slides (px)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<input type="number" id="wps_space_between" name="pgld_slider_settings[space_between]" value="<?php echo esc_attr( $settings['space_between'] ); ?>" min="0" max="100" class="small-text">
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Render design meta box.
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_design_meta_box( $post ) {
		$design = get_post_meta( $post->ID, '_pgld_slider_design', true );
		if ( ! is_array( $design ) ) {
			$design = array();
		}
		$design = wp_parse_args( $design, $this->get_default_design() );
		?>
		<table class="form-table">
			<tr>
				<th scope="row">
					<label for="wps_design_preset"><?php esc_html_e( 'Design Preset', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_design_preset" name="pgld_slider_design[design_preset]">
						<option value="default" <?php selected( $design['design_preset'], 'default' ); ?>><?php esc_html_e( 'Default', 'postglide-responsive-post-slider' ); ?></option>
						<option value="minimal" <?php selected( $design['design_preset'], 'minimal' ); ?>><?php esc_html_e( 'Minimal', 'postglide-responsive-post-slider' ); ?></option>
						<option value="dark" <?php selected( $design['design_preset'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_arrows_style"><?php esc_html_e( 'Arrow Style', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_arrows_style" name="pgld_slider_design[arrows_style]">
						<option value="default" <?php selected( $design['arrows_style'], 'default' ); ?>><?php esc_html_e( 'Default', 'postglide-responsive-post-slider' ); ?></option>
						<option value="minimal" <?php selected( $design['arrows_style'], 'minimal' ); ?>><?php esc_html_e( 'Minimal', 'postglide-responsive-post-slider' ); ?></option>
						<option value="round" <?php selected( $design['arrows_style'], 'round' ); ?>><?php esc_html_e( 'Round', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_pagination_style"><?php esc_html_e( 'Pagination Style', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<select id="wps_pagination_style" name="pgld_slider_design[pagination_style]">
						<option value="dots" <?php selected( $design['pagination_style'], 'dots' ); ?>><?php esc_html_e( 'Dots', 'postglide-responsive-post-slider' ); ?></option>
						<option value="fraction" <?php selected( $design['pagination_style'], 'fraction' ); ?>><?php esc_html_e( 'Fraction', 'postglide-responsive-post-slider' ); ?></option>
						<option value="progress" <?php selected( $design['pagination_style'], 'progress' ); ?>><?php esc_html_e( 'Progress Bar', 'postglide-responsive-post-slider' ); ?></option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Thumbnail Navigation', 'postglide-responsive-post-slider' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="pgld_slider_design[thumbnail_nav]" value="true" <?php checked( $design['thumbnail_nav'], 'true' ); ?>>
						<?php esc_html_e( 'Enable thumbnail navigation (for future enhancements).', 'postglide-responsive-post-slider' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_custom_css"><?php esc_html_e( 'Custom CSS', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<textarea
						id="wps_custom_css"
						name="pgld_slider_design[custom_css]"
						rows="6"
						class="large-text code"
						placeholder="<?php echo esc_attr( ".wps-slider-wrapper { margin-bottom: 40px; }\n.wps-slide-title { font-weight: 600; }" ); ?>"
					><?php echo esc_textarea( $design['custom_css'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Optional custom CSS applied on the front-end for this slider. It is scoped by wrapper classes like .wps-slider-wrapper and .wps-design-*.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<label for="wps_advanced_swiper"><?php esc_html_e( 'Advanced Swiper Options (JSON)', 'postglide-responsive-post-slider' ); ?></label>
				</th>
				<td>
					<textarea
						id="wps_advanced_swiper"
						name="pgld_slider_design[advanced_swiper]"
						rows="6"
						class="large-text code"
						placeholder="<?php echo esc_attr( "{\n  \"spaceBetween\": 40,\n  \"centeredSlides\": true,\n  \"breakpoints\": {\n    \"768\": { \"slidesPerView\": 2 },\n    \"1024\": { \"slidesPerView\": 4 }\n  }\n}" ); ?>"
					><?php echo esc_textarea( $design['advanced_swiper'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Optional JSON object merged into the slider configuration (for advanced responsive/behavior tweaks).', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row">
					<?php esc_html_e( 'Shortcode', 'postglide-responsive-post-slider' ); ?>
				</th>
				<td>
					<?php
					$shortcode = sprintf( '[pgld_post_slider id="%d"]', (int) $post->ID );
					?>
					<input
						type="text"
						class="regular-text code"
						readonly
						value="<?php echo esc_attr( $shortcode ); ?>"
						onfocus="this.select();"
					/>
					<p class="description"><?php esc_html_e( 'Copy this shortcode to display this slider on any page or post.', 'postglide-responsive-post-slider' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save meta box data.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_meta_boxes( $post_id ) {
		// Check nonce.
		if ( ! isset( $_POST['pgld_slider_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pgld_slider_meta_nonce'] ) ), 'pgld_save_slider_meta' ) ) {
			return;
		}

		// Check autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Settings.
		$settings      = isset( $_POST['pgld_slider_settings'] ) ? (array) $_POST['pgld_slider_settings'] : array();
		$defaults      = $this->get_default_settings();
		$boolean_keys  = array( 'show_image', 'show_title', 'show_author', 'show_excerpt', 'show_date', 'show_readmore', 'arrows', 'pagination', 'autoplay', 'loop', 'ignore_sticky', 'strip_shortcodes', 'pause_on_hover', 'pause_on_focus', 'pause_autoplay_button', 'hide_arrows_mobile', 'hide_dots_mobile' );

		// Sanitize settings.
		$clean = array();
		foreach ( $defaults as $key => $default ) {
			// Special handling for checkbox/boolean fields so unchecked values are saved as 'false'.
			if ( in_array( $key, $boolean_keys, true ) ) {
				$value         = isset( $settings[ $key ] ) ? $settings[ $key ] : 'false';
				$clean[ $key ] = 'true' === $value ? 'true' : 'false';
				continue;
			}

			if ( ! isset( $settings[ $key ] ) ) {
				$clean[ $key ] = $default;
				continue;
			}

			$value = $settings[ $key ];

			switch ( $key ) {
				case 'posts':
				case 'excerpt_length':
				case 'speed':
				case 'slides_to_show':
				case 'slides_to_show_tablet':
				case 'slides_to_show_mobile':
				case 'offset':
				case 'title_length':
				case 'initial_slide':
				case 'space_between':
					$clean[ $key ] = absint( $value );
					break;
				case 'fallback_image':
					$clean[ $key ] = absint( $value );
					break;
				case 'post_type':
					$post_types = is_array( $value ) ? $value : array( $value );
					$post_types = array_map( 'sanitize_text_field', array_map( 'wp_unslash', $post_types ) );
					$clean[ $key ] = implode( ',', $post_types );
					break;
				case 'category_ids':
					$cat_ids = is_array( $value ) ? $value : array( $value );
					$cat_ids = array_map( 'absint', array_map( 'wp_unslash', $cat_ids ) );
					$cat_ids = array_filter( $cat_ids );
					$clean[ $key ] = implode( ',', $cat_ids );
					break;
				case 'image_ids':
					$ids = array_map( 'absint', array_map( 'trim', explode( ',', wp_unslash( $value ) ) ) );
					$ids = array_filter( $ids );
					$clean[ $key ] = implode( ',', $ids );
					break;
				default:
					$clean[ $key ] = sanitize_text_field( wp_unslash( $value ) );
					break;
			}
		}

		update_post_meta( $post_id, '_pgld_slider_settings', $clean );

		// Design.
		$design   = isset( $_POST['pgld_slider_design'] ) ? (array) $_POST['pgld_slider_design'] : array();
		$defaults = $this->get_default_design();
		$clean_d  = array();

		foreach ( $defaults as $key => $default ) {
			if ( ! isset( $design[ $key ] ) ) {
				$clean_d[ $key ] = $default;
				continue;
			}

			$value = $design[ $key ];

			switch ( $key ) {
				case 'thumbnail_nav':
					$clean_d[ $key ] = 'true' === $value ? 'true' : 'false';
					break;
				case 'custom_css':
				case 'advanced_swiper':
					$clean_d[ $key ] = wp_kses_post( wp_unslash( $value ) );
					break;
				default:
					$clean_d[ $key ] = sanitize_text_field( wp_unslash( $value ) );
					break;
			}
		}

		update_post_meta( $post_id, '_pgld_slider_design', $clean_d );
	}

	/**
	 * Add shortcode column to sliders list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_shortcode_column( $columns ) {
		// Insert shortcode column after title if possible.
		$new_columns = array();
		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;
			if ( 'title' === $key ) {
				$new_columns['wps_shortcode'] = __( 'Shortcode', 'postglide-responsive-post-slider' );
			}
		}

		// Fallback if title not found.
		if ( ! isset( $new_columns['wps_shortcode'] ) ) {
			$new_columns['wps_shortcode'] = __( 'Shortcode', 'postglide-responsive-post-slider' );
		}

		return $new_columns;
	}

	/**
	 * Render shortcode column content.
	 *
	 * @param string $column  Column name.
	 * @param int    $post_id Post ID.
	 */
	public function render_shortcode_column( $column, $post_id ) {
		if ( 'wps_shortcode' !== $column ) {
			return;
		}

		$shortcode = sprintf( '[pgld_post_slider id="%d"]', (int) $post_id );
		?>
		<input
			type="text"
			class="regular-text code wps-shortcode-field"
			readonly
			value="<?php echo esc_attr( $shortcode ); ?>"
			onfocus="this.select();"
		/>
		<?php
	}
}