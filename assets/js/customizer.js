/* Live preview for simple Customizer settings. */
(function (api) {
	'use strict';
	api('blogname', function (value) {
		value.bind(function (to) {
			document.querySelectorAll('.site-title a, .oc-title').forEach(function (el) { el.textContent = to; });
		});
	});
})(wp.customize);
