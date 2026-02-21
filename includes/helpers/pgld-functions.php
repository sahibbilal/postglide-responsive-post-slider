<?php
/**
 * Helper Functions
 *
 * @package PostGlide_Responsive_Post_Slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get plugin instance
 *
 * @return PGLD_Plugin Plugin instance.
 */
function pgld_get_plugin() {
	return PGLD_Plugin::get_instance();
}

/**
 * Get default attributes
 *
 * @return array Default attributes.
 */
function pgld_get_default_attributes() {
	return array(
		'posts'           => 6,
		'post_type'       => 'post',
		'category'        => '',
		'category_ids'    => '',
		'tag'             => '',
		'tag_ids'         => '',
		'orderby'         => 'date',
		'order'           => 'DESC',
		'layout'          => 'slider',
		'show_image'      => 'true',
		'show_title'      => 'true',
		'show_excerpt'    => 'true',
		'show_date'       => 'true',
		'show_readmore'   => 'false',
		'excerpt_length'  => 20,
		'image_size'      => 'medium',
		'arrows'           => 'true',
		'pagination'      => 'true',
		'autoplay'         => 'false',
		'speed'            => 3000,
		'loop'             => 'true',
		'slides_to_show'   => 3,
		'slides_to_scroll' => 1,
		'responsive'      => 'true',
		'breakpoint_md'    => 768,
		'breakpoint_lg'    => 1024,
	);
}