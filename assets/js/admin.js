/**
 * PostGlide – Responsive Post Slider - Admin JavaScript
 *
 * @package PostGlide_Responsive_Post_Slider
 */

(function($) {
	'use strict';

	$(document).ready(function() {
		// Initialize Select2 for dropdowns.
		if ($.fn.select2) {
			$('.pgld-select2').select2({
				placeholder: 'Select options...',
				allowClear: true,
				width: '100%'
			});
		}

		// Copy shortcode to clipboard.
		$('.pgld-copy-shortcode').on('click', function(e) {
			e.preventDefault();
			var shortcode = $(this).data('shortcode');
			var $temp = $('<input>');
			$('body').append($temp);
			$temp.val(shortcode).select();
			document.execCommand('copy');
			$temp.remove();

			// Show feedback.
			var $button = $(this);
			var originalText = $button.text();
			$button.text('Copied!');
			setTimeout(function() {
				$button.text(originalText);
			}, 2000);
		});

		// Fallback image selector.
		$('.pgld-select-fallback-image').on('click', function(e) {
			e.preventDefault();

			var $button = $(this);
			var $input = $('#pgld_fallback_image');
			var $preview = $button.next('img');

			var frame = wp.media({
				title: 'Select Fallback Image',
				button: {
					text: 'Use this image'
				},
				multiple: false,
				library: {
					type: 'image'
				}
			});

			frame.on('select', function() {
				var attachment = frame.state().get('selection').first().toJSON();
				$input.val(attachment.id);
				if ($preview.length) {
					$preview.attr('src', attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url);
				} else {
					$button.after('<img src="' + (attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url) + '" alt="" style="max-width: 100px; margin-left: 10px; vertical-align: middle;" />');
				}
			});

			frame.open();
		});

		// Delete slider.
		$('.pgld-delete-slider').on('click', function(e) {
			e.preventDefault();

			if (!confirm('Are you sure you want to delete this slider?')) {
				return;
			}

			var $button = $(this);
			var sliderId = $button.data('id');

			$.ajax({
				url: pgldAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'pgld_delete_slider',
					slider_id: sliderId,
					nonce: pgldAdmin.nonce
				},
				success: function(response) {
					if (response.success) {
						$button.closest('tr').fadeOut(300, function() {
							$(this).remove();
							// Reload page if no sliders left.
							if ($('tbody tr').length === 0) {
								location.reload();
							}
						});
					} else {
						alert(response.data.message || 'Error deleting slider.');
					}
				},
				error: function() {
					alert('Error deleting slider. Please try again.');
				}
			});
		});

		// Toggle fields based on content source (posts vs images).
		function pgldToggleContentSource() {
			var source = $('#pgld_slider_type').val();
			if (!source) {
				return;
			}

			if (source === 'images') {
				$('.pgld-source-posts').hide();
				$('.pgld-source-images').show();
			} else {
				$('.pgld-source-posts').show();
				$('.pgld-source-images').hide();
			}
		}

		$('#pgld_slider_type').on('change', pgldToggleContentSource);
		pgldToggleContentSource();

		// Media frame for selecting multiple images.
		var pgldImageFrame;
		$(document).on('click', '.pgld-select-images', function(e) {
			e.preventDefault();

			var $input = $('#pgld_image_ids');
			var $list = $('.pgld-image-list');

			if (pgldImageFrame) {
				pgldImageFrame.open();
				return;
			}

			pgldImageFrame = wp.media({
				title: 'Select Images',
				library: { type: 'image' },
				multiple: true
			});

			pgldImageFrame.on('open', function() {
				var selection = pgldImageFrame.state().get('selection');
				var existing = $input.val();
				if (!existing) {
					return;
				}
				var ids = existing.split(',');
				ids.forEach(function(id) {
					id = parseInt(id, 10);
					if (!id) {
						return;
					}
					var attachment = wp.media.attachment(id);
					attachment.fetch();
					selection.add(attachment ? [attachment] : []);
				});
			});

			pgldImageFrame.on('select', function() {
				var selection = pgldImageFrame.state().get('selection');
				var ids = [];
				var html = '';

				selection.each(function(attachment) {
					attachment = attachment.toJSON();
					ids.push(attachment.id);
					if (attachment.sizes && attachment.sizes.thumbnail) {
						html += '<li data-id=\"' + attachment.id + '\"><img src=\"' + attachment.sizes.thumbnail.url + '\" alt=\"\" /></li>';
					} else if (attachment.url) {
						html += '<li data-id=\"' + attachment.id + '\"><img src=\"' + attachment.url + '\" alt=\"\" /></li>';
					}
				});

				$input.val(ids.join(','));
				$list.html(html);
			});

			pgldImageFrame.open();
		});
	});
})(jQuery);

