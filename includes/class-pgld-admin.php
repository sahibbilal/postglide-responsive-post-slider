<?php
/**
 * Admin Class
 *
 * @package pgld_post_slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Class
 *
 * Handles admin menu, pages, and slider management.
 */
class PGLD_Admin {

	/**
	 * Option name for storing sliders
	 *
	 * @var string
	 */
	private $option_name = 'pgld_sliders';

	/**
	 * Track if menu is registered
	 *
	 * @var bool
	 */
	private static $menu_registered = false;

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_form_submission' ) );
		add_action( 'wp_ajax_pgld_delete_slider', array( $this, 'ajax_delete_slider' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		// Prevent duplicate menu registration.
		if ( self::$menu_registered ) {
			return;
		}

		// Top-level menu pointing to the custom post type list screen.
		add_menu_page(
			__( 'Post Sliders', 'postglide-responsive-post-slider' ),
			__( 'Post Sliders', 'postglide-responsive-post-slider' ),
			'manage_options',
			'edit.php?post_type=pgld_slider',
			'',
			'dashicons-slides',
			30
		);

		self::$menu_registered = true;
	}

	// Legacy methods below (handle_form_submission, custom list/edit screens, option-based storage)
	// are no longer used now that sliders are a proper custom post type.
	// They are kept only for potential backward compatibility and can be safely removed in a future major version.

	/**
	 * Handle form submission
	 */
	public function handle_form_submission() {
		if ( ! isset( $_POST['pgld_save_slider'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_POST['pgld_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['pgld_nonce'] ) ), 'pgld_save_slider' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'postglide-responsive-post-slider' ) );
		}

		// Check permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to perform this action.', 'postglide-responsive-post-slider' ) );
		}

		// Get slider ID.
		$slider_id = isset( $_POST['slider_id'] ) ? absint( $_POST['slider_id'] ) : 0;

		// Get all sliders.
		$sliders = $this->get_all_sliders();

		// Prepare slider data.
		$post_types = isset( $_POST['post_type'] ) ? $_POST['post_type'] : array();
		if ( ! is_array( $post_types ) ) {
			$post_types = array( sanitize_text_field( wp_unslash( $post_types ) ) );
		} else {
			$post_types = array_map( 'sanitize_text_field', array_map( 'wp_unslash', $post_types ) );
		}
		$post_type_value = ! empty( $post_types ) ? implode( ',', $post_types ) : 'post';

		$category_ids = isset( $_POST['category_ids'] ) ? $_POST['category_ids'] : array();
		if ( ! is_array( $category_ids ) ) {
			$category_ids = ! empty( $category_ids ) ? array( absint( $category_ids ) ) : array();
		} else {
			$category_ids = array_map( 'absint', array_map( 'wp_unslash', $category_ids ) );
		}
		$category_ids_value = ! empty( $category_ids ) ? implode( ',', $category_ids ) : '';

		$slider_data = array(
			'name'           => isset( $_POST['slider_name'] ) ? sanitize_text_field( wp_unslash( $_POST['slider_name'] ) ) : '',
			'posts'          => isset( $_POST['posts'] ) ? absint( $_POST['posts'] ) : 6,
			'post_type'      => $post_type_value,
			'category'       => isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '',
			'category_ids'   => $category_ids_value,
			'tag'            => isset( $_POST['tag'] ) ? sanitize_text_field( wp_unslash( $_POST['tag'] ) ) : '',
			'orderby'        => isset( $_POST['orderby'] ) ? sanitize_text_field( wp_unslash( $_POST['orderby'] ) ) : 'date',
			'order'          => isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : 'DESC',
			'layout'         => isset( $_POST['layout'] ) ? sanitize_text_field( wp_unslash( $_POST['layout'] ) ) : 'slider',
			'show_image'     => isset( $_POST['show_image'] ) ? 'true' : 'false',
			'show_title'     => isset( $_POST['show_title'] ) ? 'true' : 'false',
			'show_excerpt'   => isset( $_POST['show_excerpt'] ) ? 'true' : 'false',
			'show_date'      => isset( $_POST['show_date'] ) ? 'true' : 'false',
			'show_readmore'  => isset( $_POST['show_readmore'] ) ? 'true' : 'false',
			'excerpt_length' => isset( $_POST['excerpt_length'] ) ? absint( $_POST['excerpt_length'] ) : 20,
			'image_size'     => isset( $_POST['image_size'] ) ? sanitize_text_field( wp_unslash( $_POST['image_size'] ) ) : 'medium',
			'arrows'         => isset( $_POST['arrows'] ) ? 'true' : 'false',
			'pagination'     => isset( $_POST['pagination'] ) ? 'true' : 'false',
			'autoplay'        => isset( $_POST['autoplay'] ) ? 'true' : 'false',
			'speed'           => isset( $_POST['speed'] ) ? absint( $_POST['speed'] ) : 3000,
			'loop'            => isset( $_POST['loop'] ) ? 'true' : 'false',
			'slides_to_show'  => isset( $_POST['slides_to_show'] ) ? absint( $_POST['slides_to_show'] ) : 3,
			'created_at'      => current_time( 'mysql' ),
		);

		// If editing, update existing slider.
		if ( $slider_id > 0 && isset( $sliders[ $slider_id ] ) ) {
			$slider_data['created_at'] = $sliders[ $slider_id ]['created_at'];
			$sliders[ $slider_id ] = $slider_data;
		} else {
			// Add new slider.
			$slider_id = time();
			$sliders[ $slider_id ] = $slider_data;
		}

		// Save sliders.
		update_option( $this->option_name, $sliders );

		// Redirect with success message.
		wp_safe_redirect( add_query_arg( array( 'page' => 'pgld-sliders', 'pgld_message' => 'saved' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render sliders page
	 */
	public function render_sliders_page() {
		$action = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : 'list';
		$slider_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

		if ( 'edit' === $action && $slider_id > 0 ) {
			$this->render_edit_form( $slider_id );
		} elseif ( 'add' === $action ) {
			$this->render_edit_form( 0 );
		} else {
			$this->render_sliders_list();
		}
	}

	/**
	 * Render sliders list
	 */
	private function render_sliders_list() {
		$sliders = $this->get_all_sliders();
		$message = isset( $_GET['pgld_message'] ) ? sanitize_text_field( wp_unslash( $_GET['pgld_message'] ) ) : '';

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">
				<?php esc_html_e( 'Post Sliders', 'postglide-responsive-post-slider' ); ?>
			</h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=pgld-sliders&action=add' ) ); ?>" class="page-title-action">
				<?php esc_html_e( 'Add New', 'postglide-responsive-post-slider' ); ?>
			</a>
			<hr class="wp-header-end">

			<?php if ( 'saved' === $message ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Slider saved successfully!', 'postglide-responsive-post-slider' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( 'deleted' === $message ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><?php esc_html_e( 'Slider deleted successfully!', 'postglide-responsive-post-slider' ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( empty( $sliders ) ) : ?>
				<div class="wps-empty-state">
					<p><?php esc_html_e( 'No sliders found. Create your first slider!', 'postglide-responsive-post-slider' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=pgld-sliders&action=add' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Add New Slider', 'postglide-responsive-post-slider' ); ?>
					</a>
				</div>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<th scope="col" class="manage-column column-name"><?php esc_html_e( 'Name', 'postglide-responsive-post-slider' ); ?></th>
							<th scope="col" class="manage-column column-shortcode"><?php esc_html_e( 'Shortcode', 'postglide-responsive-post-slider' ); ?></th>
							<th scope="col" class="manage-column column-layout"><?php esc_html_e( 'Layout', 'postglide-responsive-post-slider' ); ?></th>
							<th scope="col" class="manage-column column-posts"><?php esc_html_e( 'Posts', 'postglide-responsive-post-slider' ); ?></th>
							<th scope="col" class="manage-column column-actions"><?php esc_html_e( 'Actions', 'postglide-responsive-post-slider' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $sliders as $id => $slider ) : ?>
							<tr>
								<td class="column-name">
									<strong><?php echo esc_html( $slider['name'] ); ?></strong>
								</td>
								<td class="column-shortcode">
									<code>[pgld_post_slider id="<?php echo esc_attr( $id ); ?>"]</code>
									<button type="button" class="button-link wps-copy-shortcode" data-shortcode='[pgld_post_slider id="<?php echo esc_attr( $id ); ?>"]'>
										<?php esc_html_e( 'Copy', 'postglide-responsive-post-slider' ); ?>
									</button>
								</td>
								<td class="column-layout">
									<?php echo esc_html( ucfirst( $slider['layout'] ) ); ?>
								</td>
								<td class="column-posts">
									<?php echo esc_html( $slider['posts'] ); ?>
								</td>
								<td class="column-actions">
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=pgld-sliders&action=edit&id=' . $id ) ); ?>" class="button button-small">
										<?php esc_html_e( 'Edit', 'postglide-responsive-post-slider' ); ?>
									</a>
									<button type="button" class="button button-small button-link-delete wps-delete-slider" data-id="<?php echo esc_attr( $id ); ?>">
										<?php esc_html_e( 'Delete', 'postglide-responsive-post-slider' ); ?>
									</button>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render edit form
	 *
	 * @param int $slider_id Slider ID (0 for new).
	 */
	private function render_edit_form( $slider_id ) {
		$sliders = $this->get_all_sliders();
		$slider = ( $slider_id > 0 && isset( $sliders[ $slider_id ] ) ) ? $sliders[ $slider_id ] : $this->get_default_slider_data();

		?>
		<div class="wrap">
			<h1><?php echo $slider_id > 0 ? esc_html__( 'Edit Slider', 'postglide-responsive-post-slider' ) : esc_html__( 'Add New Slider', 'postglide-responsive-post-slider' ); ?></h1>

			<form method="post" action="">
				<?php wp_nonce_field( 'pgld_save_slider', 'pgld_nonce' ); ?>
				<input type="hidden" name="slider_id" value="<?php echo esc_attr( $slider_id ); ?>">

				<div class="wps-form-wrapper">
					<div class="wps-form-section">
						<h2><?php esc_html_e( 'Basic Settings', 'postglide-responsive-post-slider' ); ?></h2>
						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="slider_name"><?php esc_html_e( 'Slider Name', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<input type="text" id="slider_name" name="slider_name" value="<?php echo esc_attr( $slider['name'] ); ?>" class="regular-text" required>
									<p class="description"><?php esc_html_e( 'A name to identify this slider.', 'postglide-responsive-post-slider' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="layout"><?php esc_html_e( 'Layout', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<select id="layout" name="layout">
										<option value="slider" <?php selected( $slider['layout'], 'slider' ); ?>><?php esc_html_e( 'Slider', 'postglide-responsive-post-slider' ); ?></option>
										<option value="carousel" <?php selected( $slider['layout'], 'carousel' ); ?>><?php esc_html_e( 'Carousel', 'postglide-responsive-post-slider' ); ?></option>
										<option value="grid" <?php selected( $slider['layout'], 'grid' ); ?>><?php esc_html_e( 'Grid', 'postglide-responsive-post-slider' ); ?></option>
									</select>
								</td>
							</tr>
						</table>
					</div>

					<div class="wps-form-section">
						<h2><?php esc_html_e( 'Query Settings', 'postglide-responsive-post-slider' ); ?></h2>
						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="posts"><?php esc_html_e( 'Number of Posts', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<input type="number" id="posts" name="posts" value="<?php echo esc_attr( $slider['posts'] ); ?>" min="1" max="50" class="small-text">
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="post_type"><?php esc_html_e( 'Post Type', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<?php
									$selected_post_types = ! empty( $slider['post_type'] ) ? explode( ',', $slider['post_type'] ) : array( 'post' );
									$post_types = get_post_types( array( 'public' => true ), 'objects' );
									?>
									<select id="post_type" name="post_type[]" class="wps-select2" multiple="multiple" style="width: 100%;">
										<?php foreach ( $post_types as $post_type ) : ?>
											<option value="<?php echo esc_attr( $post_type->name ); ?>" <?php selected( in_array( $post_type->name, $selected_post_types, true ) ); ?>>
												<?php echo esc_html( $post_type->label ); ?>
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Select one or more post types. Default: post', 'postglide-responsive-post-slider' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="category_ids"><?php esc_html_e( 'Categories', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<?php
									$selected_categories = ! empty( $slider['category_ids'] ) ? explode( ',', $slider['category_ids'] ) : array();
									$categories = get_categories( array( 'hide_empty' => false ) );
									?>
									<select id="category_ids" name="category_ids[]" class="wps-select2" multiple="multiple" style="width: 100%;">
										<?php foreach ( $categories as $category ) : ?>
											<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( in_array( (string) $category->term_id, $selected_categories, true ) ); ?>>
												<?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
											</option>
										<?php endforeach; ?>
									</select>
									<p class="description"><?php esc_html_e( 'Select one or more categories (optional)', 'postglide-responsive-post-slider' ); ?></p>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="orderby"><?php esc_html_e( 'Order By', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<select id="orderby" name="orderby">
										<option value="date" <?php selected( $slider['orderby'], 'date' ); ?>><?php esc_html_e( 'Date', 'postglide-responsive-post-slider' ); ?></option>
										<option value="title" <?php selected( $slider['orderby'], 'title' ); ?>><?php esc_html_e( 'Title', 'postglide-responsive-post-slider' ); ?></option>
										<option value="rand" <?php selected( $slider['orderby'], 'rand' ); ?>><?php esc_html_e( 'Random', 'postglide-responsive-post-slider' ); ?></option>
									</select>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="order"><?php esc_html_e( 'Order', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<select id="order" name="order">
										<option value="DESC" <?php selected( $slider['order'], 'DESC' ); ?>><?php esc_html_e( 'Descending', 'postglide-responsive-post-slider' ); ?></option>
										<option value="ASC" <?php selected( $slider['order'], 'ASC' ); ?>><?php esc_html_e( 'Ascending', 'postglide-responsive-post-slider' ); ?></option>
									</select>
								</td>
							</tr>
						</table>
					</div>

					<div class="wps-form-section">
						<h2><?php esc_html_e( 'Display Settings', 'postglide-responsive-post-slider' ); ?></h2>
						<table class="form-table">
							<tr>
								<th scope="row"><?php esc_html_e( 'Show Elements', 'postglide-responsive-post-slider' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="show_image" value="1" <?php checked( $slider['show_image'], 'true' ); ?>>
										<?php esc_html_e( 'Featured Image', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="show_title" value="1" <?php checked( $slider['show_title'], 'true' ); ?>>
										<?php esc_html_e( 'Title', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="show_excerpt" value="1" <?php checked( $slider['show_excerpt'], 'true' ); ?>>
										<?php esc_html_e( 'Excerpt', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="show_date" value="1" <?php checked( $slider['show_date'], 'true' ); ?>>
										<?php esc_html_e( 'Date', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="show_readmore" value="1" <?php checked( $slider['show_readmore'], 'true' ); ?>>
										<?php esc_html_e( 'Read More Link', 'postglide-responsive-post-slider' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="excerpt_length"><?php esc_html_e( 'Excerpt Length', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<input type="number" id="excerpt_length" name="excerpt_length" value="<?php echo esc_attr( $slider['excerpt_length'] ); ?>" min="10" max="100" class="small-text">
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="slides_to_show"><?php esc_html_e( 'Slides to Show', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<input type="number" id="slides_to_show" name="slides_to_show" value="<?php echo esc_attr( $slider['slides_to_show'] ); ?>" min="1" max="6" class="small-text">
								</td>
							</tr>
						</table>
					</div>

					<div class="wps-form-section">
						<h2><?php esc_html_e( 'Slider Controls', 'postglide-responsive-post-slider' ); ?></h2>
						<table class="form-table">
							<tr>
								<th scope="row"><?php esc_html_e( 'Controls', 'postglide-responsive-post-slider' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="arrows" value="1" <?php checked( $slider['arrows'], 'true' ); ?>>
										<?php esc_html_e( 'Navigation Arrows', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="pagination" value="1" <?php checked( $slider['pagination'], 'true' ); ?>>
										<?php esc_html_e( 'Pagination Dots', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="autoplay" value="1" <?php checked( $slider['autoplay'], 'true' ); ?>>
										<?php esc_html_e( 'Autoplay', 'postglide-responsive-post-slider' ); ?>
									</label><br>
									<label>
										<input type="checkbox" name="loop" value="1" <?php checked( $slider['loop'], 'true' ); ?>>
										<?php esc_html_e( 'Loop', 'postglide-responsive-post-slider' ); ?>
									</label>
								</td>
							</tr>
							<tr>
								<th scope="row">
									<label for="speed"><?php esc_html_e( 'Autoplay Speed (ms)', 'postglide-responsive-post-slider' ); ?></label>
								</th>
								<td>
									<input type="number" id="speed" name="speed" value="<?php echo esc_attr( $slider['speed'] ); ?>" min="1000" max="10000" step="500" class="small-text">
								</td>
							</tr>
						</table>
					</div>

					<p class="submit">
						<?php submit_button( __( 'Save Slider', 'postglide-responsive-post-slider' ), 'primary', 'pgld_save_slider', false ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=pgld-sliders' ) ); ?>" class="button">
							<?php esc_html_e( 'Cancel', 'postglide-responsive-post-slider' ); ?>
						</a>
					</p>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Get all sliders
	 *
	 * @return array Sliders array.
	 */
	private function get_all_sliders() {
		$sliders = get_option( $this->option_name, array() );
		return is_array( $sliders ) ? $sliders : array();
	}

	/**
	 * Get default slider data
	 *
	 * @return array Default data.
	 */
	private function get_default_slider_data() {
		return array(
			'name'           => '',
			'posts'          => 6,
			'post_type'      => 'post',
			'category'       => '',
			'category_ids'   => '',
			'tag'            => '',
			'orderby'        => 'date',
			'order'          => 'DESC',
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
		);
	}

	/**
	 * AJAX handler for deleting slider
	 */
	public function ajax_delete_slider() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'pgld-admin-nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'postglide-responsive-post-slider' ) ) );
		}

		// Check permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'postglide-responsive-post-slider' ) ) );
		}

		$slider_id = isset( $_POST['slider_id'] ) ? absint( $_POST['slider_id'] ) : 0;

		if ( $slider_id <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'Invalid slider ID.', 'postglide-responsive-post-slider' ) ) );
		}

		$sliders = $this->get_all_sliders();

		if ( isset( $sliders[ $slider_id ] ) ) {
			unset( $sliders[ $slider_id ] );
			update_option( $this->option_name, $sliders );
			wp_send_json_success( array( 'message' => __( 'Slider deleted successfully.', 'postglide-responsive-post-slider' ) ) );
		}

		wp_send_json_error( array( 'message' => __( 'Slider not found.', 'postglide-responsive-post-slider' ) ) );
	}
}