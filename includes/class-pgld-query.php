<?php
/**
 * Query Builder Class
 *
 * @package PostGlide_Responsive_Post_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Query Builder Class
 *
 * Handles building WP_Query arguments for post sliders.
 */
class PGLD_Query {

	/**
	 * Build query arguments from attributes
	 *
	 * @param array $atts Shortcode/block attributes.
	 * @return array WP_Query arguments.
	 */
	public function build_args( $atts ) {
		// Parse and sanitize attributes.
		$atts = $this->parse_attributes( $atts );

		// Handle post types (can be comma-separated).
		$post_types = ! empty( $atts['post_type'] ) ? explode( ',', $atts['post_type'] ) : array( 'post' );
		$post_types = array_map( 'trim', $post_types );
		$post_types = array_filter( $post_types, 'post_type_exists' );
		if ( empty( $post_types ) ) {
			$post_types = array( 'post' );
		}

		// Start building query args.
		$args = array(
			'post_type'           => count( $post_types ) === 1 ? $post_types[0] : $post_types,
			'posts_per_page'      => absint( $atts['posts'] ),
			'post_status'         => 'publish',
			'orderby'             => $atts['orderby'],
			'order'               => $atts['order'],
			'ignore_sticky_posts' => $atts['ignore_sticky'],
		);

		// Add offset.
		if ( ! empty( $atts['offset'] ) && $atts['offset'] > 0 ) {
			$args['offset'] = absint( $atts['offset'] );
		}

		// Add category filter (by slug).
		if ( ! empty( $atts['category'] ) ) {
			$args['category_name'] = sanitize_text_field( $atts['category'] );
		}

		// Add category IDs filter (include).
		if ( ! empty( $atts['category_ids'] ) ) {
			$category_ids = array_map( 'absint', explode( ',', $atts['category_ids'] ) );
			$category_ids = array_filter( $category_ids );
			if ( ! empty( $category_ids ) ) {
				if ( count( $category_ids ) === 1 ) {
					$args['cat'] = $category_ids[0];
				} else {
					$args['category__in'] = $category_ids;
				}
			}
		}

		// Add category__in (explicit include).
		if ( ! empty( $atts['category__in'] ) ) {
			$cat_in = array_map( 'absint', explode( ',', $atts['category__in'] ) );
			$cat_in = array_filter( $cat_in );
			if ( ! empty( $cat_in ) ) {
				$args['category__in'] = isset( $args['category__in'] ) ? array_merge( $args['category__in'], $cat_in ) : $cat_in;
			}
		}

		// Add category__not_in (exclude).
		if ( ! empty( $atts['category__not_in'] ) ) {
			$cat_not_in = array_map( 'absint', explode( ',', $atts['category__not_in'] ) );
			$cat_not_in = array_filter( $cat_not_in );
			if ( ! empty( $cat_not_in ) ) {
				$args['category__not_in'] = $cat_not_in;
			}
		}

		// Add tag filter (by slug).
		if ( ! empty( $atts['tag'] ) ) {
			$args['tag'] = sanitize_text_field( $atts['tag'] );
		}

		// Add tag IDs filter (include).
		if ( ! empty( $atts['tag_ids'] ) ) {
			$tag_ids = array_map( 'absint', explode( ',', $atts['tag_ids'] ) );
			$tag_ids = array_filter( $tag_ids );
			if ( ! empty( $tag_ids ) ) {
				$args['tag__in'] = $tag_ids;
			}
		}

		// Add tag__in (explicit include).
		if ( ! empty( $atts['tag__in'] ) ) {
			$tag_in = array_map( 'absint', explode( ',', $atts['tag__in'] ) );
			$tag_in = array_filter( $tag_in );
			if ( ! empty( $tag_in ) ) {
				$args['tag__in'] = isset( $args['tag__in'] ) ? array_merge( $args['tag__in'], $tag_in ) : $tag_in;
			}
		}

		// Add tag__not_in (exclude).
		if ( ! empty( $atts['tag__not_in'] ) ) {
			$tag_not_in = array_map( 'absint', explode( ',', $atts['tag__not_in'] ) );
			$tag_not_in = array_filter( $tag_not_in );
			if ( ! empty( $tag_not_in ) ) {
				$args['tag__not_in'] = $tag_not_in;
			}
		}

		// Add post IDs filter.
		if ( ! empty( $atts['post_ids'] ) ) {
			$post_ids = array_map( 'absint', explode( ',', $atts['post_ids'] ) );
			$post_ids = array_filter( $post_ids );
			if ( ! empty( $post_ids ) ) {
				$args['post__in'] = $post_ids;
				$args['orderby']  = 'post__in';
			}
		}

		// Add exclude posts (legacy support).
		if ( ! empty( $atts['exclude'] ) ) {
			$exclude_ids = array_map( 'absint', explode( ',', $atts['exclude'] ) );
			$exclude_ids = array_filter( $exclude_ids );
			if ( ! empty( $exclude_ids ) ) {
				$args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( $args['post__not_in'], $exclude_ids ) : $exclude_ids;
			}
		}

		// Add exclude_ids (new explicit exclude).
		if ( ! empty( $atts['exclude_ids'] ) ) {
			$exclude_ids = array_map( 'absint', explode( ',', $atts['exclude_ids'] ) );
			$exclude_ids = array_filter( $exclude_ids );
			if ( ! empty( $exclude_ids ) ) {
				$args['post__not_in'] = isset( $args['post__not_in'] ) ? array_merge( $args['post__not_in'], $exclude_ids ) : $exclude_ids;
			}
		}

		// Add author filter.
		if ( ! empty( $atts['author'] ) ) {
			$args['author'] = absint( $atts['author'] );
		}

		// Add author__in.
		if ( ! empty( $atts['author__in'] ) ) {
			$author_in = array_map( 'absint', explode( ',', $atts['author__in'] ) );
			$author_in = array_filter( $author_in );
			if ( ! empty( $author_in ) ) {
				$args['author__in'] = $author_in;
			}
		}

		// Add author__not_in.
		if ( ! empty( $atts['author__not_in'] ) ) {
			$author_not_in = array_map( 'absint', explode( ',', $atts['author__not_in'] ) );
			$author_not_in = array_filter( $author_not_in );
			if ( ! empty( $author_not_in ) ) {
				$args['author__not_in'] = $author_not_in;
			}
		}

		// Add meta query if meta_key is provided.
		if ( ! empty( $atts['meta_key'] ) ) {
			$meta_query = array(
				'key'     => sanitize_text_field( $atts['meta_key'] ),
				'compare' => sanitize_text_field( $atts['meta_compare'] ),
			);

			if ( ! empty( $atts['meta_value'] ) ) {
				$meta_query['value'] = sanitize_text_field( $atts['meta_value'] );
			}

			$args['meta_query'] = array( $meta_query );
		}

		/**
		 * Filter query arguments before execution
		 *
		 * @param array $args WP_Query arguments.
		 * @param array $atts Original attributes.
		 */
		$args = apply_filters( 'pgld_query_args', $args, $atts );

		return $args;
	}

	/**
	 * Parse and sanitize attributes
	 *
	 * @param array $atts Raw attributes.
	 * @return array Parsed attributes.
	 */
	private function parse_attributes( $atts ) {
		$defaults = array(
			'posts'              => 6,
			'post_type'          => 'post',
			'category'           => '',
			'category_ids'       => '',
			'category__in'       => '',
			'category__not_in'   => '',
			'tag'                => '',
			'tag_ids'            => '',
			'tag__in'            => '',
			'tag__not_in'        => '',
			'post_ids'           => '',
			'exclude'            => '',
			'exclude_ids'       => '',
			'author'             => '',
			'author__in'         => '',
			'author__not_in'     => '',
			'offset'             => 0,
			'ignore_sticky'      => 'true',
			'orderby'             => 'date',
			'order'               => 'DESC',
			'meta_key'           => '',
			'meta_value'          => '',
			'meta_compare'       => '=',
		);

		$atts = shortcode_atts( $defaults, $atts, 'pgld_post_slider' );

		// Sanitize post type.
		$atts['post_type'] = sanitize_text_field( $atts['post_type'] );
		if ( ! post_type_exists( $atts['post_type'] ) ) {
			$atts['post_type'] = 'post';
		}

		// Sanitize orderby.
		$allowed_orderby = array( 'date', 'title', 'menu_order', 'rand', 'comment_count', 'modified', 'ID', 'author', 'name', 'type', 'parent', 'meta_value', 'meta_value_num' );
		if ( ! in_array( $atts['orderby'], $allowed_orderby, true ) ) {
			$atts['orderby'] = 'date';
		}

		// Sanitize order.
		$atts['order'] = strtoupper( $atts['order'] );
		if ( ! in_array( $atts['order'], array( 'ASC', 'DESC' ), true ) ) {
			$atts['order'] = 'DESC';
		}

		// Sanitize numeric values.
		$atts['posts']  = absint( $atts['posts'] );
		$atts['offset'] = absint( $atts['offset'] );

		// Sanitize boolean.
		$atts['ignore_sticky'] = 'true' === $atts['ignore_sticky'] || '1' === $atts['ignore_sticky'] || true === $atts['ignore_sticky'];

		return $atts;
	}

	/**
	 * Execute query and return posts
	 *
	 * @param array $atts Attributes.
	 * @return WP_Query Query object.
	 */
	public function get_posts( $atts ) {
		$args = $this->build_args( $atts );
		return new WP_Query( $args );
	}
}