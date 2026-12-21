/* Homepage hero: soft "network" of floating points joined by thin lines, drawn behind the team photo.
 * Points near the mouse (or a finger on phones) link up to it and drift gently away from it.
 * Turn it off in Appearance > Customize > Hero > "Network lines behind the hero photo".
 * To remove it for good: delete this file and the lines marked "hero network" in functions.php,
 * front-page.php, inc/customizer.php, assets/js/main.js and the end of assets/css/main.css.
 */
(function () {
	'use strict';

	var LINE  = '52, 56, 58'; /* darker gray than the hero background (#999d9e), no other colors */
	var REACH = 180;          /* px: how far the mouse reaches */
	var GLOW  = '20, 21, 23'; /* near-black, slightly bolder lines on the branch under the mouse */

	window.ppHeroNet = function () {
		var cv = document.querySelector('.pp-hero-net');
		if (!cv || cv.getAttribute('data-on')) return;
		cv.setAttribute('data-on', '1');
		var ctx = cv.getContext('2d'), host = cv.parentNode;
		var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
		var W = 0, H = 0, dpr = 1, link = 230, pts = [], raf = 0, visible = true, last = 0;
		var mouse = { x: 0, y: 0, on: false, a: 0 }, touchTimer = 0; /* a = 0..1, fades the mouse effect in and out */

		function size() {
			dpr = Math.min(window.devicePixelRatio || 1, 2);
			W = host.clientWidth; H = host.clientHeight;
			cv.width = Math.round(W * dpr); cv.height = Math.round(H * dpr);
			ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var small = W < 768; /* phones: the photo covers more of the gray, so use more points and shorter lines */
			link = small ? 150 : 230;
			var want = Math.max(28, Math.min(small ? 70 : 90, Math.round(W * H / (small ? 6500 : 20000))));
			while (pts.length < want) {
				var vx = (Math.random() - .5) * .28, vy = (Math.random() - .5) * .28;
				pts.push({ x: Math.random() * W, y: Math.random() * H, vx: vx, vy: vy, ex: 0, ey: 0, r: Math.random() * 1.3 + 1 });
			}
			pts.length = want;
		}

		function frame(t) {
			raf = 0;
			if (!cv.isConnected) return;              /* page changed: stop for good */
			var dt = last ? Math.min(3, (t - last) / 16.7) : 1; last = t;
			mouse.a += ((mouse.on ? 1 : 0) - mouse.a) * Math.min(1, .12 * dt);
			ctx.clearRect(0, 0, W, H);
			var i, j, a, b, dx, dy, d, d2, max2 = link * link, r2 = REACH * REACH, k;

			for (i = 0; i < pts.length; i++) {
				a = pts[i];
				if (mouse.a > .01) { /* soft push away from the mouse; the extra speed fades out by itself */
					dx = a.x - mouse.x; dy = a.y - mouse.y; d2 = dx * dx + dy * dy;
					/* only points very close to the mouse are nudged, so the rest stay in reach and link to it */
					if (d2 < r2 * .25 && d2 > 1) { d = Math.sqrt(d2); k = (1 - d / (REACH * .5)) * .015 * mouse.a * dt; a.ex += dx / d * k; a.ey += dy / d * k; }
				}
				a.ex *= Math.pow(.94, dt); a.ey *= Math.pow(.94, dt);
				if (!reduce) { a.x += (a.vx + a.ex) * dt; a.y += (a.vy + a.ey) * dt; }
				if (a.x < -20) a.x = W + 20; else if (a.x > W + 20) a.x = -20;
				if (a.y < -20) a.y = H + 20; else if (a.y > H + 20) a.y = -20;
			}

			/* heat: 0..1, how close each point is to the mouse (fades in and out with mouse.a) */
			for (i = 0; i < pts.length; i++) {
				a = pts[i]; a.h = 0;
				if (mouse.a > .01) { dx = a.x - mouse.x; dy = a.y - mouse.y; d2 = dx * dx + dy * dy; if (d2 < r2) a.h = mouse.a * (1 - Math.sqrt(d2) / REACH); }
			}

			/* 1. the whole network in gray; branches near the mouse are kept for the glow pass */
			var hot = [], fade, heat;
			ctx.lineWidth = .9;
			for (i = 0; i < pts.length; i++) {
				a = pts[i];
				for (j = i + 1; j < pts.length; j++) {
					b = pts[j]; dx = a.x - b.x; dy = a.y - b.y; d2 = dx * dx + dy * dy;
					if (d2 < max2) {
						fade = 1 - Math.sqrt(d2) / link;
						ctx.strokeStyle = 'rgba(' + LINE + ',' + (.75 * fade).toFixed(3) + ')';
						ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
						heat = Math.min(a.h, b.h);
						if (heat > .02) hot.push(a, b, fade * heat);
					}
				}
			}
			ctx.fillStyle = 'rgba(' + LINE + ',.85)';
			for (i = 0; i < pts.length; i++) { a = pts[i]; ctx.beginPath(); ctx.arc(a.x, a.y, a.r, 0, 6.283); ctx.fill(); }

			/* 2. the branch under the mouse: darker and slightly bolder */
			if (mouse.a > .01) {
				ctx.save();
				ctx.lineWidth = 1.5; /* no glow, just a little bolder */
				for (i = 0; i < hot.length; i += 3) {
					ctx.strokeStyle = 'rgba(' + GLOW + ',' + Math.min(1, hot[i + 2] * 1.6).toFixed(3) + ')';
					ctx.beginPath(); ctx.moveTo(hot[i].x, hot[i].y); ctx.lineTo(hot[i + 1].x, hot[i + 1].y); ctx.stroke();
				}
				for (i = 0; i < pts.length; i++) { /* lines from the mouse to the points around it */
					a = pts[i]; if (a.h <= .02) continue;
					ctx.strokeStyle = 'rgba(' + GLOW + ',' + Math.min(1, a.h * 1.1).toFixed(3) + ')';
					ctx.beginPath(); ctx.moveTo(mouse.x, mouse.y); ctx.lineTo(a.x, a.y); ctx.stroke();
				}
				for (i = 0; i < pts.length; i++) { /* darker points */
					a = pts[i]; if (a.h <= .02) continue;
					ctx.fillStyle = 'rgba(' + GLOW + ',' + Math.min(1, a.h * 1.5).toFixed(3) + ')';
					ctx.beginPath(); ctx.arc(a.x, a.y, a.r + 1.2 * a.h, 0, 6.283); ctx.fill();
				}
				ctx.restore();
			}

			var settling = mouse.a > .01 && mouse.a < .99;
			if ((!reduce || mouse.on || settling) && visible && !document.hidden) raf = requestAnimationFrame(frame);
		}

		function play() { if (!raf && cv.isConnected) { last = 0; raf = requestAnimationFrame(frame); } }

		function point(e) {
			var r = cv.getBoundingClientRect();
			mouse.x = e.clientX - r.left; mouse.y = e.clientY - r.top; mouse.on = true;
			clearTimeout(touchTimer);
			if (e.pointerType && e.pointerType !== 'mouse') touchTimer = setTimeout(function () { mouse.on = false; play(); }, 1400); /* finger: let go after a moment */
			play();
		}
		host.addEventListener('pointermove', point, { passive: true });
		host.addEventListener('pointerdown', point, { passive: true });
		host.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') { mouse.on = false; play(); } });

		size(); play();
		window.addEventListener('resize', function onR() { if (!cv.isConnected) return window.removeEventListener('resize', onR); size(); play(); });
		document.addEventListener('visibilitychange', function onV() { if (!cv.isConnected) return document.removeEventListener('visibilitychange', onV); if (!document.hidden) play(); });
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (es) { visible = es[0].isIntersecting; if (visible) play(); }).observe(cv); /* pause while scrolled away */
		}
	};
})();
