/* Homepage hero: the team's tech icons float slowly in the gray area behind the photo.
 * Click (or tap) a visible icon and it bounces. Icons bump softly into each other and the edges.
 * Turn it off in Appearance > Customize > Hero > "Floating tech icons".
 * To remove it for good: delete this file and the lines marked "hero tech icons" in functions.php,
 * front-page.php, inc/customizer.php, assets/js/main.js and the end of assets/css/main.css.
 */
(function () {
	'use strict';

	window.ppHeroTech = function () {
		var box = document.querySelector('.pp-hero-tech');
		if (!box || box.getAttribute('data-on')) return;
		box.setAttribute('data-on', '1');
		var host = box.parentNode;
		var photo = host.querySelector('.personal-image img');
		var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
		var els = Array.prototype.slice.call(box.querySelectorAll('.pp-ht-item'));
		var W = 0, H = 0, S = 56, Y0 = 0, Y1 = 0, items = [], raf = 0, visible = true, last = 0;

		/* is the photo see-through at this screen point? (so clicks on a person don't bounce a hidden icon) */
		var alpha = null;
		function photoClear(x, y) {
			if (!photo || !photo.complete || !photo.naturalWidth) return true;
			var r = photo.getBoundingClientRect();
			if (x < r.left || x > r.right || y < r.top || y > r.bottom) return true;
			try {
				if (!alpha) {
					var c = document.createElement('canvas'), w = Math.min(600, photo.naturalWidth), h = Math.round(w * photo.naturalHeight / photo.naturalWidth);
					c.width = w; c.height = h;
					var cx = c.getContext('2d'); cx.drawImage(photo, 0, 0, w, h);
					alpha = { d: cx.getImageData(0, 0, w, h).data, w: w, h: h };
				}
				/* the photo is shown with object-fit: cover, so it is scaled and cropped inside its box */
				var sc = Math.max(r.width / alpha.w, r.height / alpha.h);
				var ox = r.left + (r.width - alpha.w * sc) / 2, oy = r.top + (r.height - alpha.h * sc) / 2;
				var px = Math.floor((x - ox) / sc), py = Math.floor((y - oy) / sc);
				if (px < 0 || py < 0 || px >= alpha.w || py >= alpha.h) return true;
				return alpha.d[(py * alpha.w + px) * 4 + 3] < 40;
			} catch (e) { return true; }
		}

		function size() {
			W = host.clientWidth; H = host.clientHeight;
			S = W < 768 ? 34 : 56;
			box.style.setProperty('--ht', S + 'px');
			/* float between the top menu and the big title (measured, so phones work too) */
			var title = host.querySelector('.pp-hero-title'), hr = host.getBoundingClientRect();
			Y1 = title ? title.getBoundingClientRect().top - hr.top - 12 : H * .72;
			Y0 = Math.min(80, Y1 * .15);
			if (Y1 - Y0 < S * 3) Y1 = Y0 + S * 3;
			var top = Y1;
			els.forEach(function (el, i) {
				var it = items[i];
				if (!it) {
					var a = Math.random() * 6.283, sp = .18 + Math.random() * .22;
					it = items[i] = { el: el, x: Math.random() * (W - S), y: Y0 + Math.random() * (top - S - Y0), vx: Math.cos(a) * sp, vy: Math.sin(a) * sp, rot: Math.random() * 30 - 15, vr: (Math.random() - .5) * .08 };
				}
				it.x = Math.min(Math.max(0, it.x), W - S); it.y = Math.min(Math.max(Y0, it.y), top - S);
			});
			place();
		}

		function place() { items.forEach(function (it) { it.el.style.transform = 'translate3d(' + it.x.toFixed(1) + 'px,' + it.y.toFixed(1) + 'px,0) rotate(' + it.rot.toFixed(1) + 'deg)'; }); }

		function frame(t) {
			raf = 0;
			if (!box.isConnected) return;
			var dt = last ? Math.min(3, (t - last) / 16.7) : 1; last = t;
			var top = Y1, i, j, a, b, dx, dy, d, min = S * 1.1, push;
			for (i = 0; i < items.length; i++) {
				a = items[i];
				var sp = Math.sqrt(a.vx * a.vx + a.vy * a.vy);
				if (sp > .4) { a.vx *= Math.pow(.985, dt); a.vy *= Math.pow(.985, dt); } /* a bounce kick calms back down */
				a.x += a.vx * dt; a.y += a.vy * dt; a.rot += a.vr * dt;
				if (a.x < 0) { a.x = 0; a.vx = Math.abs(a.vx); } else if (a.x > W - S) { a.x = W - S; a.vx = -Math.abs(a.vx); }
				if (a.y < Y0) { a.y = Y0; a.vy = Math.abs(a.vy); } else if (a.y > top - S) { a.y = top - S; a.vy = -Math.abs(a.vy); }
				if (a.rot > 18 || a.rot < -18) a.vr = -a.vr;
			}
			for (i = 0; i < items.length; i++) for (j = i + 1; j < items.length; j++) { /* soft bumps between icons */
				a = items[i]; b = items[j]; dx = b.x - a.x; dy = b.y - a.y; d = Math.sqrt(dx * dx + dy * dy) || 1;
				if (d < min) {
					push = (min - d) / 2; dx /= d; dy /= d;
					a.x -= dx * push; a.y -= dy * push; b.x += dx * push; b.y += dy * push;
					var va = a.vx * dx + a.vy * dy, vb = b.vx * dx + b.vy * dy;
					if (va - vb > 0) { a.vx += (vb - va) * dx; a.vy += (vb - va) * dy; b.vx += (va - vb) * dx; b.vy += (va - vb) * dy; }
				}
			}
			place();
			if (!reduce && visible && !document.hidden) raf = requestAnimationFrame(frame);
		}
		function play() { if (!raf && box.isConnected && !reduce) { last = 0; raf = requestAnimationFrame(frame); } }

		function hit(e) {
			if (e.target.closest && e.target.closest('a, button, input, .pp-hero-ctas, .pp-hero-bar')) return null;
			for (var i = items.length - 1; i >= 0; i--) {
				var r = items[i].el.getBoundingClientRect();
				if (e.clientX >= r.left && e.clientX <= r.right && e.clientY >= r.top && e.clientY <= r.bottom) return photoClear(e.clientX, e.clientY) ? items[i] : null;
			}
			return null;
		}

		host.addEventListener('click', function (e) {
			var it = hit(e); if (!it) return;
			var a = Math.random() * 6.283;
			it.vx += Math.cos(a) * 2.2; it.vy += -1.8 - Math.random(); it.vr = (Math.random() < .5 ? -1 : 1) * .6; /* a little jump away */
			var inner = it.el.firstElementChild;
			if (inner && inner.animate) inner.animate([
				{ transform: 'scale(1)' }, { transform: 'scale(1.28, .78)' }, { transform: 'scale(.86, 1.18)' },
				{ transform: 'scale(1.08, .94)' }, { transform: 'scale(.97, 1.03)' }, { transform: 'scale(1)' }
			], { duration: 650, easing: 'cubic-bezier(.34, 1.56, .64, 1)' });
			play();
			countClick();
		});

		/* ---------- every 5 icon clicks: a small "enjoying this?" popup with a call to action ----------
		   "Don't show this again" lasts until the page is reloaded (kept on window, not saved anywhere) */
		var EVERY = 5;
		var contactUrl = (document.querySelector('a[href*="/contact"]') || {}).href || '/contact/';
		function countClick() {
			if (window.ppHtNoPopup || document.querySelector('.pp-ht-pop')) return;
			window.ppHtClicks = (window.ppHtClicks || 0) + 1;
			if (window.ppHtClicks >= EVERY) { window.ppHtClicks = 0; setTimeout(openPop, 450); } /* let the bounce play first */
		}
		function openPop() {
			if (!box.isConnected) return;
			var pop = document.createElement('div');
			pop.className = 'pp-ht-pop';
			pop.innerHTML =
				'<div class="pp-ht-pop-card" role="dialog" aria-modal="true" aria-labelledby="pp-ht-pop-t">' +
					'<button type="button" class="pp-ht-pop-x" aria-label="Close">&times;</button>' +
					'<span class="pp-ht-pop-tag">Psst…</span>' +
					'<h3 id="pp-ht-pop-t">Enjoying this?</h3>' +
					'<p>That little bounce is the kind of detail we love building. We can turn your idea into an interactive system people actually enjoy using.</p>' +
					'<div class="pp-ht-pop-ctas">' +
						'<a class="pp-pill is-solid" href="' + contactUrl + '">Start your idea here <span class="pp-pill-arrow" aria-hidden="true">&#8599;</span></a>' +
						'<button type="button" class="pp-ht-pop-keep">Keep playing</button>' +
					'</div>' +
					'<label class="pp-ht-pop-check"><input type="checkbox"> Don\'t show this again</label>' +
				'</div>';
			(document.querySelector('main') || document.body).appendChild(pop);
			var chk = pop.querySelector('input'), prevFocus = document.activeElement;
			function close() {
				if (chk.checked) window.ppHtNoPopup = true;
				document.removeEventListener('keydown', onKey);
				pop.classList.remove('is-open');
				setTimeout(function () { if (pop.parentNode) pop.parentNode.removeChild(pop); }, 400);
				if (prevFocus && prevFocus.focus) try { prevFocus.focus({ preventScroll: true }); } catch (e) {}
			}
			function onKey(e) { if (e.key === 'Escape') close(); }
			pop.querySelector('.pp-ht-pop-x').addEventListener('click', close);
			pop.querySelector('.pp-ht-pop-keep').addEventListener('click', close);
			pop.querySelector('a').addEventListener('click', function () { if (chk.checked) window.ppHtNoPopup = true; });
			pop.addEventListener('click', function (e) { if (e.target === pop) close(); }); /* click outside the card */
			document.addEventListener('keydown', onKey);
			requestAnimationFrame(function () { pop.classList.add('is-open'); pop.querySelector('a').focus({ preventScroll: true }); });
		}
		host.addEventListener('pointermove', function (e) { host.classList.toggle('pp-ht-hover', !!hit(e)); }, { passive: true });

		size(); play();
		window.addEventListener('resize', function onR() { if (!box.isConnected) return window.removeEventListener('resize', onR); size(); play(); });
		document.addEventListener('visibilitychange', function onV() { if (!box.isConnected) return document.removeEventListener('visibilitychange', onV); if (!document.hidden) play(); });
		if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { visible = es[0].isIntersecting; if (visible) play(); }).observe(box);
	};
})();
