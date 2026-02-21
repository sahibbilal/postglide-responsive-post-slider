/**
 * PostGlide – Responsive Post Slider - Frontend JavaScript
 *
 * @package PostGlide_Responsive_Post_Slider
 */

(function() {
	'use strict';

	// Store Swiper instances for pause button control.
	const swiperInstances = new Map();

	/**
	 * Initialize all sliders on page
	 */
	function initSliders() {
		const sliders = document.querySelectorAll('.pgld-slider-wrapper[data-pgld-config]');
		
		sliders.forEach(function(slider) {
			const configAttr = slider.getAttribute('data-pgld-config');
			if (!configAttr) {
				return;
			}

			try {
				const config = JSON.parse(configAttr);
				const swiperEl = slider.querySelector('.swiper');
				const sliderId = slider.id;
				
				if (swiperEl && typeof Swiper !== 'undefined') {
					// Initialize Swiper.
					const swiper = new Swiper(swiperEl, config);
					
					// Store instance for pause button control.
					if (sliderId) {
						swiperInstances.set(sliderId, swiper);
					}
				}
			} catch(e) {
				console.error('PostGlide: Invalid configuration', e);
			}
		});

		// Initialize pause buttons.
		initPauseButtons();
	}

	/**
	 * Initialize pause autoplay buttons
	 */
	function initPauseButtons() {
		const pauseButtons = document.querySelectorAll('.pgld-pause-autoplay');
		
		pauseButtons.forEach(function(button) {
			const sliderId = button.getAttribute('data-slider-id');
			if (!sliderId) {
				return;
			}

			const swiper = swiperInstances.get(sliderId);
			if (!swiper) {
				return;
			}

			// Check if autoplay is enabled.
			if (!swiper.autoplay || !swiper.autoplay.running) {
				button.style.display = 'none';
				return;
			}

			// Toggle pause/play on click.
			button.addEventListener('click', function(e) {
				e.preventDefault();
				e.stopPropagation();

				if (swiper.autoplay.running) {
					swiper.autoplay.pause();
					button.querySelector('.pgld-pause-icon').style.display = 'none';
					button.querySelector('.pgld-play-icon').style.display = 'inline';
					button.setAttribute('aria-label', button.getAttribute('aria-label').replace('Pause', 'Play'));
				} else {
					swiper.autoplay.resume();
					button.querySelector('.pgld-pause-icon').style.display = 'inline';
					button.querySelector('.pgld-play-icon').style.display = 'none';
					button.setAttribute('aria-label', button.getAttribute('aria-label').replace('Play', 'Pause'));
				}
			});

			// Update button state when autoplay stops/starts.
			swiper.on('autoplayStop', function() {
				button.querySelector('.pgld-pause-icon').style.display = 'none';
				button.querySelector('.pgld-play-icon').style.display = 'inline';
			});

			swiper.on('autoplayStart', function() {
				button.querySelector('.pgld-pause-icon').style.display = 'inline';
				button.querySelector('.pgld-play-icon').style.display = 'none';
			});
		});
	}

	// Initialize on DOM ready.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initSliders);
	} else {
		initSliders();
	}

	// Re-initialize for dynamically loaded content (AJAX).
	if (typeof jQuery !== 'undefined') {
		jQuery(document).on('pgld-slider-loaded', initSliders);
	}
})();

