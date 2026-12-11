/* SIA Blog – front-end scripts (no jQuery). */
(function () {
	'use strict';

	var doc = document;
	var html = doc.documentElement;
	var body = doc.body;
	var data = window.siaData || {};

	function $(s, c) { return (c || doc).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || doc).querySelectorAll(s)); }

	function toast(msg) {
		var t = doc.createElement('div');
		t.className = 'sia-toast';
		t.setAttribute('role', 'status');
		t.textContent = msg;
		body.appendChild(t);
		setTimeout(function () { t.remove(); }, 2000);
	}

	/* ---------- Off-canvas menu ---------- */
	var oc = $('#offcanvas');
	var overlay = $('.offcanvas-overlay');
	var menuBtn = $('.menu-toggle');

	function openMenu() {
		if (!oc) { return; }
		overlay.hidden = false;
		oc.setAttribute('aria-hidden', 'false');
		requestAnimationFrame(function () { body.classList.add('oc-open'); });
		menuBtn.setAttribute('aria-expanded', 'true');
		var first = $('.oc-close', oc);
		if (first) { first.focus(); }
	}
	function closeMenu() {
		if (!oc) { return; }
		body.classList.remove('oc-open');
		oc.setAttribute('aria-hidden', 'true');
		menuBtn.setAttribute('aria-expanded', 'false');
		setTimeout(function () { overlay.hidden = true; }, 300);
		menuBtn.focus();
	}
	if (menuBtn) { menuBtn.addEventListener('click', openMenu); }
	if (overlay) { overlay.addEventListener('click', closeMenu); }
	var closeBtn = $('.oc-close');
	if (closeBtn) { closeBtn.addEventListener('click', closeMenu); }
	doc.addEventListener('keydown', function (e) {
		if (e.key === 'Escape') {
			if (body.classList.contains('oc-open')) { closeMenu(); }
			var sp = $('.share-pop');
			if (sp && !sp.hidden) { sp.hidden = true; }
		}
	});

	// Sub menus: the arrow button, or a parent link pointing to "#".
	$$('.oc-menu .menu-item-has-children').forEach(function (li) {
		if (li.classList.contains('current-menu-ancestor') || li.classList.contains('current-menu-parent')) {
			li.classList.add('open');
		}
		var btn = $('.sub-toggle', li);
		var link = $('a', li);
		function toggle(e) {
			e.preventDefault();
			var open = li.classList.toggle('open');
			if (btn) { btn.setAttribute('aria-expanded', open ? 'true' : 'false'); }
		}
		if (btn) {
			btn.setAttribute('aria-expanded', li.classList.contains('open') ? 'true' : 'false');
			btn.addEventListener('click', toggle);
		}
		if (link && (link.getAttribute('href') === '#' || !link.getAttribute('href'))) {
			link.addEventListener('click', toggle);
		}
	});

	/* ---------- Dark mode ---------- */
	var sw = $('.js-dark');
	function setDark(on, save) {
		html.classList.toggle('dark', on);
		if (sw) { sw.setAttribute('aria-checked', on ? 'true' : 'false'); }
		if (save) {
			try { localStorage.setItem('siaDark', on ? '1' : '0'); } catch (e) { /* storage off */ }
		}
	}
	setDark(html.classList.contains('dark'), false);
	if (sw) {
		sw.addEventListener('click', function () { setDark(!html.classList.contains('dark'), true); });
		var label = $('.toggle-name');
		if (label) { label.addEventListener('click', function () { sw.click(); }); }
	}

	/* ---------- Mobile search ---------- */
	var st = $('.search-toggle');
	if (st) {
		st.addEventListener('click', function () {
			var header = $('.site-header');
			var open = header.classList.toggle('search-open');
			st.setAttribute('aria-expanded', open ? 'true' : 'false');
			if (open) { $('.header-search .search-field').focus(); }
		});
	}

	/* ---------- Featured posts slider ---------- */
	$$('.sia-slider').forEach(function (slider) {
		var track = $('.slider-track', slider);
		var dotsWrap = $('.slider-dots', slider);
		var slides = $$('.slide', track);
		var timer = null;

		function perView() {
			var w = slides[0] ? slides[0].getBoundingClientRect().width : 1;
			return Math.max(1, Math.round(track.clientWidth / (w + 1)));
		}
		function pages() { return Math.max(1, Math.ceil(slides.length / perView())); }
		function current() {
			var max = track.scrollWidth - track.clientWidth;
			if (max <= 0) { return 0; }
			return Math.round((track.scrollLeft / max) * (pages() - 1));
		}
		function go(i) {
			var max = track.scrollWidth - track.clientWidth;
			var n = pages();
			var left = n > 1 ? (max / (n - 1)) * i : 0;
			if (getComputedStyle(track).direction === 'rtl') { left = -left; }
			track.scrollTo({ left: left, behavior: 'smooth' });
		}
		function buildDots() {
			dotsWrap.innerHTML = '';
			var n = pages();
			if (n < 2) { return; }
			for (var i = 0; i < n; i++) {
				var b = doc.createElement('button');
				b.type = 'button';
				b.setAttribute('role', 'tab');
				b.setAttribute('aria-label', 'Slide ' + (i + 1));
				b.addEventListener('click', (function (k) { return function () { go(k); restart(); }; })(i));
				dotsWrap.appendChild(b);
			}
			mark();
		}
		function mark() {
			var c = current();
			$$('button', dotsWrap).forEach(function (b, i) { b.setAttribute('aria-selected', i === c ? 'true' : 'false'); });
		}
		function next() {
			var n = pages();
			go((current() + 1) % n);
		}
		function restart() {
			if (slider.getAttribute('data-autoplay') !== '1') { return; }
			clearInterval(timer);
			timer = setInterval(next, 5000);
		}

		var raf;
		track.addEventListener('scroll', function () {
			cancelAnimationFrame(raf);
			raf = requestAnimationFrame(mark);
		}, { passive: true });
		slider.addEventListener('mouseenter', function () { clearInterval(timer); });
		slider.addEventListener('mouseleave', restart);
		slider.addEventListener('focusin', function () { clearInterval(timer); });
		track.addEventListener('touchstart', function () { clearInterval(timer); }, { passive: true });

		var rt;
		window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(buildDots, 200); });
		buildDots();
		if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) { restart(); }
	});

	/* ---------- Share & copy ---------- */
	var pop = $('.share-pop');
	$$('.js-share').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var d = { title: btn.getAttribute('data-title'), url: btn.getAttribute('data-url') };
			if (navigator.share) {
				navigator.share(d).catch(function () {});
			} else if (pop) {
				pop.hidden = false;
				$('.share-close', pop).focus();
			}
		});
	});
	if (pop) {
		pop.addEventListener('click', function (e) {
			if (e.target === pop || e.target.closest('.share-close')) { pop.hidden = true; }
		});
	}

	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) { return navigator.clipboard.writeText(text); }
		return new Promise(function (resolve) {
			var ta = doc.createElement('textarea');
			ta.value = text;
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			body.appendChild(ta);
			ta.select();
			try { doc.execCommand('copy'); } catch (e) { /* ignore */ }
			ta.remove();
			resolve();
		});
	}
	$$('.js-copy').forEach(function (btn) {
		btn.addEventListener('click', function () {
			copyText(btn.getAttribute('data-url')).then(function () { toast(data.copied || 'Link copied!'); });
		});
	});

	/* ---------- Comment form toggle ---------- */
	var cOpen = $('.comment-open');
	var cWrap = $('#respond-wrap');
	function showForm() {
		if (!cWrap) { return; }
		cWrap.hidden = false;
		if (cOpen) { cOpen.hidden = true; cOpen.setAttribute('aria-expanded', 'true'); }
	}
	if (cOpen) {
		cOpen.addEventListener('click', function () {
			showForm();
			var f = $('#comment');
			if (f) { f.focus(); }
		});
	}
	$$('.comment-reply-link').forEach(function (a) { a.addEventListener('click', showForm); });
	if (location.hash === '#respond' || /^#comment-/.test(location.hash) && $('.comment-awaiting-moderation')) { showForm(); }

	/* ---------- Back to top ---------- */
	var top = $('.back-top');
	if (top) {
		var ticking = false;
		window.addEventListener('scroll', function () {
			if (ticking) { return; }
			ticking = true;
			requestAnimationFrame(function () {
				top.classList.toggle('show', window.scrollY > 600);
				ticking = false;
			});
		}, { passive: true });
		top.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
	}
})();
