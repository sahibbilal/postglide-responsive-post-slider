/**
 * PostGlide – Responsive Post Slider - Gutenberg Block Editor
 *
 * @package PostGlide_Responsive_Post_Slider
 */

(function() {
	'use strict';

	const { registerBlockType } = wp.blocks;
	const { InspectorControls, useBlockProps, ServerSideRender } = wp.blockEditor;
	const { PanelBody, RangeControl, ToggleControl, SelectControl, TextControl } = wp.components;
	const { __ } = wp.i18n;

	registerBlockType('postglide-responsive-post-slider/post-slider', {
		title: __('Post Slider', 'postglide-responsive-post-slider'),
		icon: 'slides',
		category: 'widgets',
		attributes: {
			posts: {
				type: 'number',
				default: 6,
			},
			postType: {
				type: 'string',
				default: 'post',
			},
			category: {
				type: 'string',
				default: '',
			},
			layout: {
				type: 'string',
				default: 'slider',
			},
			showImage: {
				type: 'boolean',
				default: true,
			},
			showTitle: {
				type: 'boolean',
				default: true,
			},
			showExcerpt: {
				type: 'boolean',
				default: true,
			},
			showDate: {
				type: 'boolean',
				default: true,
			},
			showReadmore: {
				type: 'boolean',
				default: false,
			},
			excerptLength: {
				type: 'number',
				default: 20,
			},
			arrows: {
				type: 'boolean',
				default: true,
			},
			pagination: {
				type: 'boolean',
				default: true,
			},
			autoplay: {
				type: 'boolean',
				default: false,
			},
			speed: {
				type: 'number',
				default: 3000,
			},
			slidesToShow: {
				type: 'number',
				default: 3,
			},
		},
		edit: function(props) {
			const { attributes, setAttributes } = props;
			const blockProps = useBlockProps({
				className: 'pgld-block-editor-preview'
			});

			return wp.element.createElement(wp.element.Fragment, {},
				wp.element.createElement(InspectorControls, {},
					wp.element.createElement(PanelBody, { title: __('Query Settings', 'postglide-responsive-post-slider'), initialOpen: true },
						wp.element.createElement(RangeControl, {
							label: __('Number of Posts', 'postglide-responsive-post-slider'),
							value: attributes.posts,
							onChange: (value) => setAttributes({ posts: value }),
							min: 1,
							max: 20,
						}),
						wp.element.createElement(TextControl, {
							label: __('Post Type', 'postglide-responsive-post-slider'),
							value: attributes.postType,
							onChange: (value) => setAttributes({ postType: value }),
						}),
						wp.element.createElement(TextControl, {
							label: __('Category', 'postglide-responsive-post-slider'),
							value: attributes.category,
							onChange: (value) => setAttributes({ category: value }),
						}),
					),
					wp.element.createElement(PanelBody, { title: __('Display Settings', 'postglide-responsive-post-slider') },
						wp.element.createElement(SelectControl, {
							label: __('Layout', 'postglide-responsive-post-slider'),
							value: attributes.layout,
							options: [
								{ label: __('Slider', 'postglide-responsive-post-slider'), value: 'slider' },
								{ label: __('Carousel', 'postglide-responsive-post-slider'), value: 'carousel' },
								{ label: __('Grid', 'postglide-responsive-post-slider'), value: 'grid' },
							],
							onChange: (value) => setAttributes({ layout: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Show Image', 'postglide-responsive-post-slider'),
							checked: attributes.showImage,
							onChange: (value) => setAttributes({ showImage: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Show Title', 'postglide-responsive-post-slider'),
							checked: attributes.showTitle,
							onChange: (value) => setAttributes({ showTitle: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Show Excerpt', 'postglide-responsive-post-slider'),
							checked: attributes.showExcerpt,
							onChange: (value) => setAttributes({ showExcerpt: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Show Date', 'postglide-responsive-post-slider'),
							checked: attributes.showDate,
							onChange: (value) => setAttributes({ showDate: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Show Read More', 'postglide-responsive-post-slider'),
							checked: attributes.showReadmore,
							onChange: (value) => setAttributes({ showReadmore: value }),
						}),
						wp.element.createElement(RangeControl, {
							label: __('Excerpt Length', 'postglide-responsive-post-slider'),
							value: attributes.excerptLength,
							onChange: (value) => setAttributes({ excerptLength: value }),
							min: 10,
							max: 100,
						}),
					),
					wp.element.createElement(PanelBody, { title: __('Slider Settings', 'postglide-responsive-post-slider') },
						wp.element.createElement(ToggleControl, {
							label: __('Navigation Arrows', 'postglide-responsive-post-slider'),
							checked: attributes.arrows,
							onChange: (value) => setAttributes({ arrows: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Pagination Dots', 'postglide-responsive-post-slider'),
							checked: attributes.pagination,
							onChange: (value) => setAttributes({ pagination: value }),
						}),
						wp.element.createElement(ToggleControl, {
							label: __('Autoplay', 'postglide-responsive-post-slider'),
							checked: attributes.autoplay,
							onChange: (value) => setAttributes({ autoplay: value }),
						}),
						wp.element.createElement(RangeControl, {
							label: __('Autoplay Speed (ms)', 'postglide-responsive-post-slider'),
							value: attributes.speed,
							onChange: (value) => setAttributes({ speed: value }),
							min: 1000,
							max: 10000,
							step: 500,
							disabled: !attributes.autoplay,
						}),
						wp.element.createElement(RangeControl, {
							label: __('Slides to Show', 'postglide-responsive-post-slider'),
							value: attributes.slidesToShow,
							onChange: (value) => setAttributes({ slidesToShow: value }),
							min: 1,
							max: 6,
						}),
					),
				),
				wp.element.createElement('div', blockProps,
					wp.element.createElement(ServerSideRender, {
						block: 'postglide-responsive-post-slider/post-slider',
						attributes: attributes
					})
				)
			);
		},
		save: function() {
			// Server-side rendering
			return null;
		},
	});
})();

