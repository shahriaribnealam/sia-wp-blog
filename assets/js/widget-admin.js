/* Media picker for SIA widgets (About Me photo, Image Banner). */
(function ($) {
	'use strict';
	$(document).on('click', '.sia-media-btn', function (e) {
		e.preventDefault();
		var input = $(this).closest('.sia-media').find('.sia-media-url');
		var frame = wp.media({ title: 'Choose image', multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			input.val(a.url).trigger('change');
		});
		frame.open();
	});
})(jQuery);
