(function () {
	'use strict';

/* ======================================================================
   Page swap without reload (like the reference site): the curtain and the
   word stay on screen the whole time, only <main> is replaced underneath.
   ppInit() sets up one page; destroy() tears it down before the next.
   ====================================================================== */
function ppInit(isSwap) {
	var $ = function (s, c) { return (c || document).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
	var hasGsap = typeof gsap !== 'undefined';
	if (hasGsap && typeof ScrollTrigger !== 'undefined') gsap.registerPlugin(ScrollTrigger);
	var main = $('main');
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var fine = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
	var loco = null;
	var alive = true; /* false once this page is swapped out: stops its animation loops */
	var smooth = fine && window.innerWidth > 1024 && !reduce && typeof LocomotiveScroll !== 'undefined';

	function setVh() { document.documentElement.style.setProperty('--vh', (window.innerHeight / 100) + 'px'); }
	setVh(); window.addEventListener('resize', setVh);

	/* Burger appears early; hero arrow tilts downward while scrolling */
	var heroArrow = $('.home-header .arrow.big svg');
	function onScrollY(y) {
		main.classList.toggle('scrolled', y > window.innerHeight * 0.15);
		if (heroArrow) heroArrow.style.transform = 'rotate(' + (Math.min(1, y / (window.innerHeight * 0.8)) * 35) + 'deg)';
	}

	/* Same smooth scroll library the original uses (Locomotive Scroll) */
	if (smooth) {
		main.classList.remove('touch'); main.classList.add('no-touch');
		loco = new LocomotiveScroll({ el: $('[data-scroll-container]'), smooth: true, lerp: 0.08, multiplier: 1 });
		loco.on('scroll', function (a) { onScrollY(a.scroll.y); });
		window.addEventListener('load', function () { loco.update(); });
		if (window.ResizeObserver) new ResizeObserver(function () { loco.update(); }).observe($('[data-scroll-container]'));
		$$('a[href*="#work"]').forEach(function (a) {
			a.addEventListener('click', function (e) {
				var u = new URL(a.href, location.href);
				if (u.pathname === location.pathname && $('#work')) { e.preventDefault(); loco.scrollTo('#work'); }
			});
		});
	}

	/* Reveal helper (works with both native and Locomotive scrolling) */
	function reveal(els, vars, opts) {
		if (!hasGsap || reduce) return;
		opts = opts || {};
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (!en.isIntersecting) return;
				io.unobserve(en.target);
				var t = opts.children ? $$(opts.children, en.target) : en.target;
				gsap.fromTo(t, vars.from, Object.assign({}, vars.to, { delay: opts.delay || 0 }));
			});
		}, { threshold: 0.1 });
		els.forEach(function (el) {
			gsap.set(opts.children ? $$(opts.children, el) : el, vars.from);
			io.observe(el);
		});
	}

	/* ---------- Loader ---------- */
	function finishLoader() {
		var lc = $('.loading-container');
		if (lc) lc.style.display = 'none';
		try { sessionStorage.setItem('ppSeen', '1'); } catch (e) {}
		intro();
	}
	function loader() {
		if (document.documentElement.classList.contains('pp-transition-in')) return transitionIn();
		var lc = $('.loading-container');
		if (!lc || document.documentElement.classList.contains('pp-skip-loader') || !hasGsap || reduce) { return finishLoader(); }
		var words = $$('.loading-words h2', lc), screen = $('.loading-screen', lc), wrap = $('.loading-words', lc);
		var bottom = $('.rounded-div-wrap.bottom', lc);
		document.body.style.overflow = 'hidden'; if (loco) loco.stop();
		wrap.style.opacity = 1;
		var i = 0;
		words[0].classList.add('active');
		var tick = setInterval(function () {
			words[i].classList.remove('active');
			i++;
			if (i >= words.length) { clearInterval(tick); return slideUp(); }
			words[i].classList.add('active');
		}, i === 0 ? 300 : 190);
		function slideUp() {
			entranceDelay = .35; heroSync = { delay: .15, duration: .9 }; /* same timing as the loader lift below */ intro(); /* first-screen entrance starts while the loader lifts */
			var tl = gsap.timeline({ onComplete: function () { document.body.style.overflow = ''; if (loco) loco.start(); finishLoader(); } });
			tl.to(wrap, { opacity: 0, duration: .3 }, 0)
			  .to(bottom, { height: '12vh', duration: .4, ease: 'power2.in' }, 0)
			  .to(screen, { top: '-100%', duration: .9, ease: 'power3.inOut' }, .15)
			  .to(bottom, { height: '0vh', duration: .5 }, .6);
		}
	}

	/* ---------- Page transition curtain (Work / About / Contact / Home) ---------- */
	var tr = $('.pp-transition'), trScreen = tr && $('.pp-transition-screen', tr), trWords = tr && $('.pp-transition-words h2', tr);
	var trLabel = tr && $('.pp-transition-label', tr), trTop = tr && $('.pp-curve.top', tr), trBottom = tr && $('.pp-curve.bottom', tr);
	var trBusy = false;
	function normPath(p) { return (p || '/').replace(/\/index\.php$/, '/').replace(/\/+$/, '') || '/'; }

	/* Curves are animated with scaleY (GPU transform) instead of height, so nothing re-lays out mid-animation */
	function trReset(y) {
		gsap.set(trScreen, { y: 0, yPercent: y, force3D: true });
		gsap.set(trTop, { scaleY: 0, transformOrigin: '50% 100%', force3D: true });
		gsap.set(trBottom, { scaleY: 0, transformOrigin: '50% 0%', force3D: true });
	}

	/* Whole-page shift: moves the page with the curtain (the CSS "translate" property composes with the
	   scroll library's own transform, so they never fight). Distance is in vh. */
	var SHIFT = 18;
	function pageShift(el, from, to, vars) {
		var o = { v: from };
		el.style.translate = '0 ' + from + 'vh';
		return gsap.to(o, Object.assign({ v: to, onUpdate: function () { el.style.translate = '0 ' + o.v + 'vh'; } }, vars));
	}

	/* Sections visible on screen right now (they move as one block, so nothing overlaps) */
	function trInView() {
		return $$('.main-wrap > [data-scroll-section], .main-wrap > .case-top-wrap > [data-scroll-section]').filter(function (el) {
			var r = el.getBoundingClientRect(); return r.bottom > 0 && r.top < window.innerHeight;
		});
	}
	var cameByTransition = false, lastLeave = null;

	/* ---------- First-screen entrance: each block rises in with its own small delay ---------- */
	/* Elements on the first screen, in reading order. Nav bar is left alone; heading lines are split;
	   forms are split into fields; blocks with their own reveal (data-pp-lines / .fade-in) are skipped. */
	function entranceItems() {
		var vh = window.innerHeight, out = [];
		var SEL = '.hanger, .big-name, .flex-col > *, .pp-content > *';
		trInView().forEach(function (sec) {
			var c = $$(SEL, sec).filter(function (el) { return !el.closest('.nav-bar, .fixed-nav'); });
			c = c.filter(function (el) { return !c.some(function (o) { return o !== el && o.contains(el); }); });
			c.forEach(function (el) {
				if (el.matches('[data-pp-lines], .fade-in, script, style, input, noscript') || el.querySelector('[data-pp-lines], .fade-in')) return;
				if (el.tagName === 'FORM') { $$('.form-col, .btn', el).forEach(function (f) { push(f); }); return; }
				if (/^H[1-3]$/.test(el.tagName)) {
					var lines = $$(':scope > span', el).filter(function (sp) { return getComputedStyle(sp).display === 'block'; });
					if (lines.length > 1) { lines.forEach(push); return; }
				}
				push(el);
			});
		});
		function push(el) {
			var r = el.getBoundingClientRect();
			if ((!r.width && !r.height) || r.top > vh || r.bottom < 0) return;
			out.push(el);
		}
		return out;
	}
	/* Elements moved by the scroll libraries only fade (moving them would fight the parallax) */
	function isLocked(el) { return el.matches('[data-scroll], [data-pp-speed], [data-pp-speed-x]'); }
	function playEntrance(delay) {
		if (!hasGsap || reduce) return;
		entranceItems().forEach(function (el, i) {
			var v = { opacity: 0, duration: .9, ease: 'expo.out', delay: delay + i * 0.07, clearProps: 'transform,opacity' };
			if (!isLocked(el)) {
				if (el.classList.contains('stripe')) { v.scaleX = 0; v.transformOrigin = '0% 50%'; v.opacity = 1; v.duration = 1.1; v.ease = 'expo.inOut'; }
				else if (el.classList.contains('digital-ball')) { v.scale = 0; v.rotation = -90; v.duration = .9; v.ease = 'back.out(1.4)'; }
				else if (el.classList.contains('arrow')) { v.y = '+=40'; v.rotation = '-=45'; }
				else if (el.classList.contains('profile-picture')) { v.scale = .6; }
				else { v.y = '+=70'; v.rotation = 1.5; v.transformOrigin = '0% 100%'; }
			}
			gsap.from(el, v);
		});
	}
	/* Leaving: the same blocks lift up and fade, a touch staggered, while the curtain rises */
	function leaveEntrance() {
		var tl = gsap.timeline(), items = entranceItems();
		lastLeave = items;
		items.forEach(function (el, i) {
			var at = i * 0.03;
			tl.to(el, { opacity: 0, duration: .45, ease: 'power3.in' }, at); /* fade: as it was originally */
			if (!isLocked(el)) tl.to(el, { y: '-=70', duration: .7, ease: 'power2.inOut' }, at); /* movement: soft in-out */
		});
		return tl;
	}

	/* New page: curtain already covers the screen. The page name fades in, holds,
	   fades out, then the curtain slides up off the top (same motion as the Hello intro) */
	function transitionIn() {
		window.ppTransitionHandled = true;
		try { sessionStorage.removeItem('ppTransition'); } catch (e) {}
		var html = document.documentElement, pageEl = $('.main-wrap');
		function done() {
			if (pageEl) pageEl.style.translate = '';
			if (tr) { tr.classList.remove('is-active'); if (hasGsap) gsap.set([trScreen, trWords, trTop, trBottom], { clearProps: 'all' }); }
			html.classList.remove('pp-transition-in');
			if (loco) { loco.update(); loco.start(); }
			if (!introDone) finishLoader();
		}
		var introDone = false;
		if (!tr || !hasGsap || reduce) return done();
		tr.classList.add('is-active');
		if (loco) loco.stop();
		trReset(0);
		if (pageEl) pageEl.style.translate = '0 ' + SHIFT + 'vh';
		cameByTransition = true;

		/* word is already showing (it faded in on the previous page) — no waiting, no fade */
		gsap.set(trWords, { opacity: 1, y: 0, force3D: true });
		var shownAt = Date.now(), left = false;
		requestAnimationFrame(tryLeave);
		function tryLeave() {
			if (left) return;
			left = true;
			var wait = Math.max(0, 250 - (Date.now() - shownAt)); /* word stays readable this long (ms) */ /* word stays readable this long (ms) */
			setTimeout(function () {
				requestAnimationFrame(function () {
					introDone = true; finishLoader(); /* page's own entrance animations play while the curtain lifts */
					gsap.timeline({ onComplete: done })
						.add(pageEl ? pageShift(pageEl, SHIFT, 0, { duration: .7, ease: 'power2.inOut' }) : gsap.to({}, { duration: 0 }), .1)
						.to(trWords, { opacity: 0, y: -24, duration: .25, ease: 'power2.in' }, 0)
						.to(trBottom, { scaleY: 1.2, duration: .3, ease: 'power2.in' }, .05)
						.to(trScreen, { yPercent: -100, duration: .7, ease: 'power3.inOut' }, .1)
						.to(trBottom, { scaleY: 0, duration: .35, ease: 'power2.out' }, .45);
				});
			}, wait);
		}
	}

	/* Leaving: curtain rises from the bottom, the word fades in, and the next page is swapped in
	   underneath without reloading, so the curtain and word never disappear */
	function transitionOut(href, label, isPop) {
		if (trBusy) return; trBusy = true;
		var canSwap = !!(window.fetch && window.DOMParser && window.ppSwap && history.pushState);
		function hardGo() {
			try { sessionStorage.setItem('ppTransition', label); } catch (e) {}
			if (isPop) location.reload(); else location.href = href;
		}
		if (!tr || !hasGsap || reduce) return hardGo();
		trLabel.textContent = label;
		document.documentElement.classList.add('pp-transitioning');
		if (loco) loco.stop();
		var html = null, failed = !canSwap, covered = false;
		if (canSwap) window.ppGetPage(href).then(function (t) { html = t; next(); }, function () { failed = true; next(); });
		function next() {
			if (!covered) return;
			if (failed) return hardGo();
			if (html === null) return; /* still loading — curtain just waits, word stays */
			/* swap outside the animation callback (killing tweens from inside a GSAP callback can stall it) */
			setTimeout(function () {
				try { if (!window.ppSwap(href, html, label, isPop)) hardGo(); }
				catch (err) { console.error('[pp] page swap failed:', err); hardGo(); }
			}, 0);
		}
		trReset(100); gsap.set(trWords, { opacity: 0, y: 24, force3D: true });
		tr.classList.add('is-active');
		requestAnimationFrame(function () {
			gsap.timeline({ onComplete: function () { covered = true; next(); } })
				.to(trTop, { scaleY: 1.2, duration: .3, ease: 'power2.in' }, 0)
				.to(trScreen, { yPercent: 0, duration: .6, ease: 'power3.inOut' }, .05)
				.to(trTop, { scaleY: 0, duration: .35, ease: 'power2.out' }, .35)
				.to(trWords, { opacity: 1, y: 0, duration: .35, ease: 'power3.out', force3D: true }, .3)
				.add(leaveEntrance(), 0)
				.add($('.main-wrap') ? pageShift($('.main-wrap'), 0, -SHIFT, { duration: .7, ease: 'power2.inOut' }) : gsap.to({}, { duration: 0 }), .05);
		});
	}

	/* Which URLs get the curtain: every nav link (top bar + menu) and the logo, labelled with their menu text */
	var trTargets = {};
	$$('.nav-bar .links-wrap a, .fixed-nav .links-wrap a').forEach(function (a) {
		var t = $('.btn-text-inner', a), u = new URL(a.href, location.href);
		if (t && u.origin === location.origin) trTargets[normPath(u.pathname)] = t.textContent.trim();
	});
	$$('.btn-left-top a').forEach(function (a) { /* logo -> Home */
		var u = new URL(a.href, location.href), k = normPath(u.pathname);
		if (u.origin === location.origin && !trTargets[k]) trTargets[k] = 'Home';
	});
	/* Project links (work list, tiles, Next case): same curtain, labelled with the project title */
	var PROJECT_LINK = '.work-items a[href], .work-tiles a[href], .next-case-btn[href]';
	function projectLabel(a) {
		if (!a.matches || !a.matches(PROJECT_LINK)) return '';
		var t = $('h4, h2', a);
		return ((t && t.textContent) || a.textContent || '').replace(/\s+/g, ' ').trim() || 'Project';
	}
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
		var a = e.target.closest && e.target.closest('a[href]');
		if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) return;
		var u = new URL(a.href, location.href);
		if (u.origin !== location.origin) return;
		var label = trTargets[normPath(u.pathname)] || projectLabel(a);
		if (!label) return;
		if (u.hash && normPath(u.pathname) === normPath(location.pathname)) return; /* in-page anchor */
		e.preventDefault();
		transitionOut(u.href, label);
	});
	/* Load the nav pages ahead of time (idle after load + on hover/touch) so the switch is instant */
	function prefetch(url) {
		if (url === location.href.split('#')[0] || !window.fetch || !window.ppGetPage) return;
		window.ppGetPage(url).catch(function () {});
	}
	function trUrlFor(a) {
		var u = new URL(a.href, location.href);
		return (u.origin === location.origin && (trTargets[normPath(u.pathname)] || projectLabel(a))) ? u.href.split('#')[0] : null;
	}
	window.addEventListener('load', function () {
		(window.requestIdleCallback || function (f) { setTimeout(f, 300); })(function () {
			$$('.nav-bar .links-wrap a, .fixed-nav .links-wrap a').forEach(function (a) { var u = trUrlFor(a); if (u) prefetch(u); });
		});
	});
	['mouseover', 'touchstart'].forEach(function (ev) {
		document.addEventListener(ev, function (e) {
			var a = e.target.closest && e.target.closest('a[href]'); if (!a) return;
			var u = trUrlFor(a); if (u) prefetch(u);
		}, { passive: true });
	});

	/* Back/forward cache: make sure the curtain isn't left covering the page */
	window.addEventListener('pageshow', function (e) {
		if (!e.persisted || !tr) return;
		trBusy = false; tr.classList.remove('is-active');
		document.documentElement.classList.remove('pp-transition-in', 'pp-transitioning');
		if (hasGsap) { gsap.set([trScreen, trWords, trTop, trBottom], { clearProps: 'all' }); if (lastLeave) gsap.set(lastLeave, { clearProps: 'transform,opacity' }); }
		if (loco) { loco.update(); loco.start(); }
	});

	/* ---------- Intro animation + scroll effects ---------- */
	var introRan = false, entranceDelay = .1, heroSync = null;
	function intro() {
		if (introRan || !hasGsap || reduce) return;
		introRan = true;
		/* arriving through the curtain: start as the curtain is half-way up; otherwise right away */
		playEntrance(cameByTransition ? .3 : entranceDelay);
		/* home hero photo: slides up from the bottom and settles from big to normal size, starting with the curtain / loader */
		var heroImg = $('.home-header .personal-image img');
		var hs = heroSync || (cameByTransition ? { delay: .1, duration: .7 } : { delay: entranceDelay, duration: 1.1 }); /* matches the curtain: starts with it, same length, same ease */
		if (heroImg) {
			/* Hero photo: one straight move up (no scaling, no second phase). Same duration + ease as the curtain,
			   so it travels with it. The image is horizontally centred in CSS (no transform), so nothing snaps at the end. */
			/* Through the curtain the whole page already rises (see pageShift), so the photo only needs a small extra lift. */
			var Y0 = window.innerHeight * (cameByTransition ? .09 : .16);
			var yDur = cameByTransition ? Math.max(hs.duration, 1.1) : hs.duration; /* settles a little after the curtain has lifted */
			gsap.set(heroImg, { y: Y0, opacity: 0, force3D: true });
			var riseStarted = false;
			var rise = function () {
				if (riseStarted) return; riseStarted = true;
				/* soft in-out curve for the movement (the fade is unchanged) */
				gsap.to(heroImg, { y: 0, duration: yDur, delay: hs.delay, ease: 'power2.inOut', force3D: true, overwrite: true,
					onComplete: function () { gsap.set(heroImg, { clearProps: 'transform' }); } });
				gsap.to(heroImg, { opacity: 1, duration: Math.min(.5, hs.duration * .6), delay: hs.delay, ease: 'power1.out', onComplete: function () { gsap.set(heroImg, { clearProps: 'opacity' }); } });
			};
			/* never animate a half-loaded photo (that is what looked like jumping) */
			if (heroImg.complete && heroImg.naturalWidth) rise();
			else { heroImg.addEventListener('load', rise, { once: true }); heroImg.addEventListener('error', rise, { once: true }); setTimeout(rise, 1200); }
		}

		if (!smooth && typeof ScrollTrigger !== 'undefined') {
			$$('[data-pp-speed]').forEach(function (el) {
				var sp = parseFloat(el.getAttribute('data-pp-speed')) || 0;
				if (el.closest('footer')) {
					gsap.fromTo(el, { y: Math.abs(sp) * 40 }, { y: 0, ease: 'none', scrollTrigger: { trigger: '.footer-wrap', start: 'top bottom', end: 'bottom bottom', scrub: true } });
					return;
				}
				gsap.to(el, { y: sp * 40, ease: 'none', scrollTrigger: { trigger: el.closest('section, header, footer') || el, start: 'top bottom', end: 'bottom top', scrub: true } });
			});
			$$('[data-pp-speed-x]').forEach(function (el) {
				var sp = parseFloat(el.getAttribute('data-pp-speed-x')) || 0;
				gsap.to(el, { x: sp * -60, ease: 'none', scrollTrigger: { trigger: '.home-header', start: 'top top', end: 'bottom top', scrub: true } });
			});
		}
		$$('[data-pp-lines]').forEach(function (h) {
			reveal([h], { from: { yPercent: 110 }, to: { yPercent: 0, duration: .9, stagger: .035, ease: 'power3.out' } }, { children: '.span-line-inner' });
		});
		reveal($$('.pp-timeline'), { from: { y: 40, opacity: 0 }, to: { y: 0, opacity: 1, duration: .9, stagger: .12, ease: 'power3.out' } }, { children: '.pp-tl-item' });
		reveal($$('.fade-in'), { from: { y: 30, opacity: 0 }, to: { y: 0, opacity: 1, duration: 1, ease: 'power3.out' } });
		reveal($$('.work-items li'), { from: { y: 24, opacity: 0 }, to: { y: 0, opacity: 1, duration: .8, ease: 'power3.out' } });
		reveal($$('.work-tiles ul li'), { from: { y: 60, opacity: 0 }, to: { y: 0, opacity: 1, duration: 1, ease: 'power3.out' } });
		reveal($$('.pp-svc-grid, .pp-steps, .pp-team-grid, .pp-edu-grid, .pp-offer-grid, .person-offers-grid'), { from: { y: 40, opacity: 0 }, to: { y: 0, opacity: 1, duration: .9, stagger: .12, ease: 'power3.out' } }, { children: '.pp-ri' });
	}

	/* ---------- Hamburger / full-screen nav ---------- */
	var burger = $('.btn-hamburger');
	function setNav(open) {
		main.classList.toggle('nav-active', open);
		document.body.classList.toggle('nav-active', open);
		if (burger) burger.classList.toggle('active', open);
	}
	if (burger) burger.addEventListener('click', function () { setNav(!main.classList.contains('nav-active')); });
	$$('.btn-menu').forEach(function (b) { b.addEventListener('click', function () { setNav(true); }); });
	var back = $('.fixed-nav-back');
	if (back) back.addEventListener('click', function () { setNav(false); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
	$$('.fixed-nav a').forEach(function (a) { a.addEventListener('click', function () { setNav(false); }); });
	function onScroll() { onScrollY(window.scrollY); }
	if (!smooth) { window.addEventListener('scroll', onScroll, { passive: true }); onScroll(); }

	/* ---------- Button fill + magnetic ---------- */
	if (hasGsap && fine) {
		$$('.btn-click').forEach(function (btn) {
			var fill = $('.btn-fill', btn), text = $('.btn-text', btn);
			var sx = parseFloat(btn.getAttribute('data-strength')) || 0;
			var st = parseFloat(btn.getAttribute('data-strength-text')) || 0;
			var ti = $('.btn-text-inner', btn), origColor = ti ? getComputedStyle(ti).color : null;
			var side = function (e) { var r = btn.getBoundingClientRect(); return e.clientY < r.top + r.height / 2 ? -1 : 1; };
			btn.addEventListener('mouseenter', function (e) {
				if (!fill) return;
				gsap.killTweensOf(fill);
				gsap.set(fill, { yPercent: side(e) * 76 });          /* start below (or above) the button */
				gsap.to(fill, { yPercent: 0, duration: .55, ease: 'power3.out' });
				if (ti) gsap.to(ti, { color: '#fff', duration: .25, overwrite: true });
			});
			btn.addEventListener('mouseleave', function (e) {
				if (fill) {
					gsap.killTweensOf(fill);
					gsap.to(fill, { yPercent: side(e) * 76, duration: .5, ease: 'power3.inOut' });   /* leave out the side the mouse exits */
					if (ti) gsap.to(ti, { color: origColor, duration: .3, overwrite: true, onComplete: function () { ti.style.color = ''; } });
				}
				gsap.to(btn, { x: 0, y: 0, duration: .8, ease: 'elastic.out(1,.4)' });
				if (text) gsap.to(text, { x: 0, y: 0, duration: .8, ease: 'elastic.out(1,.4)' });
			});
			btn.addEventListener('mousemove', function (e) {
				var r = btn.getBoundingClientRect();
				var rx = (e.clientX - (r.left + r.width / 2)) / r.width, ry = (e.clientY - (r.top + r.height / 2)) / r.height;
				gsap.to(btn, { x: rx * sx, y: ry * sx, duration: .4, ease: 'power3.out' });
				if (text) gsap.to(text, { x: rx * st, y: ry * st, duration: .4, ease: 'power3.out' });
			});
		});
		$$('.btn-fill').forEach(function (f) { f.style.transform = 'none'; gsap.set(f, { yPercent: -76 }); });
	}

	/* ---------- Work list: floating hover image + "View" bubble ---------- */
	var float = $('.mouse-pos-list-image'), bounce = $('.mouse-pos-list-image-bounce', float || document);
	var imgWrap = $('.float-image-wrap', float || document), bubble = $('.mouse-pos-list-span'), circle = $('.mouse-pos-list-btn');
	var items = $$('.mouse-pos-list-image-wrap > li');
	if (float && fine && hasGsap && items.length && $$('.mouse-pos-list-image-inner', float).length) {
		var mx = 0, my = 0, cx = 0, cy = 0, bx = 0, by = 0, on = false, started = false;
		window.addEventListener('mousemove', function (e) {
			mx = e.clientX; my = e.clientY;
			if (!started) { cx = bx = mx; cy = by = my; started = true; }
		});
		(function loop() {
			/* image follows slowly, the "View" circle follows the mouse closely, so it moves around inside the image */
			cx += (mx - cx) * .1; cy += (my - cy) * .1;
			bx += (mx - bx) * .32; by += (my - by) * .32;
			float.style.left = cx + 'px'; float.style.top = cy + 'px';
			if (bubble) { bubble.style.left = bx + 'px'; bubble.style.top = by + 'px'; }
			if (circle) { circle.style.left = bx + 'px'; circle.style.top = by + 'px'; }
			if (alive) requestAnimationFrame(loop);
		})();
		items.forEach(function (li, idx) {
			li.addEventListener('mouseenter', function () {
				on = true; imgWrap.style.transform = 'translateY(' + (-(idx * 100 / Math.max(1, $$('.mouse-pos-list-image-inner', imgWrap).length))) + '%)';
				imgWrap.style.transition = 'transform .5s cubic-bezier(.65,0,.35,1)';
				float.classList.add('active'); if (bounce) bounce.classList.add('active'); if (bubble) bubble.classList.add('active'); if (circle) circle.classList.add('active');
			});
			li.addEventListener('mouseleave', function () {
				on = false; float.classList.remove('active'); if (bounce) bounce.classList.remove('active'); if (bubble) bubble.classList.remove('active'); if (circle) circle.classList.remove('active');
			});
		});
		/* press feedback: the circle squeezes slightly on click, then springs back */
		function press(on) { [bubble, circle].forEach(function (el) { if (el) el.classList.toggle('pressed', on); }); }
		items.forEach(function (li) { li.addEventListener('mousedown', function (e) { if (e.button === 0) press(true); }); });
		window.addEventListener('mouseup', function () { press(false); });
		$$('.work-items > li .stripe').forEach(function (s) { s.style.opacity = 1; });
	}

	/* ---------- Footer curve: flattens as the footer scrolls into view ---------- */
	var curveBox = $('.footer-rounded-div'), curve = curveBox && $('.rounded-div-wrap', curveBox);
	if (curve) {
		(function flatten() {
			var vh = window.innerHeight, top = curveBox.getBoundingClientRect().top;
			var base = (window.innerWidth <= 720 ? 7.5 : 10) * vh / 100;
			var p = Math.min(1, Math.max(0, (vh - top) / (vh * 0.75)));
			curve.style.height = (base * (1 - p)) + 'px';
			if (alive) requestAnimationFrame(flatten);
		})();
	}

	/* ---------- "View" circle that follows the mouse over the next-case image ---------- */
	var vc = $('.pp-view-cursor'), vcLabel = vc && $('span', vc);
	var vcTargets = $$('.next-case-btn .tile-image-wrap, [data-pp-view]');
	if (vc && fine && hasGsap && vcTargets.length) {
		gsap.set(vc, { xPercent: -50, yPercent: -50, scale: 0, force3D: true });
		var vcX = gsap.quickTo(vc, 'x', { duration: .5, ease: 'power3' }), vcY = gsap.quickTo(vc, 'y', { duration: .5, ease: 'power3' });
		var vcShown = false;
		window.addEventListener('mousemove', function (e) { vcX(e.clientX); vcY(e.clientY); });
		vcTargets.forEach(function (t) {
			t.addEventListener('mouseenter', function (e) {
				if (!vcShown) { gsap.set(vc, { x: e.clientX, y: e.clientY }); vcX(e.clientX); vcY(e.clientY); } /* grow right at the mouse */
				vcShown = true;
				gsap.to(vc, { scale: 1, duration: .55, ease: 'back.out(1.6)', overwrite: 'auto' });
				gsap.fromTo(vcLabel, { scale: .3, opacity: 0 }, { scale: 1, opacity: 1, duration: .45, delay: .08, ease: 'power3.out', overwrite: 'auto' });
			});
			t.addEventListener('mouseleave', function () {
				vcShown = false;
				gsap.to(vc, { scale: 0, duration: .4, ease: 'power3.inOut', overwrite: 'auto' });
			});
		});
	}

	/* ---------- Image parallax: image drifts slower than the page (works with smooth + normal scroll) ---------- */
	var plx = $$('[data-pp-parallax]');
	if (plx.length && !reduce) {
		(function parallax() {
			if (!alive) return;
			var vh = window.innerHeight;
			plx.forEach(function (el) {
				var box = el.parentNode.getBoundingClientRect();
				if (box.bottom < -50 || box.top > vh + 50) return;
				var p = (box.top + box.height / 2 - vh / 2) / (vh / 2 + box.height / 2);
				p = Math.max(-1, Math.min(1, p));
				var amt = parseFloat(el.getAttribute('data-pp-parallax')) || 11;
				el.style.transform = 'translate3d(0,' + (-p * amt).toFixed(3) + '%,0)';
			});
			requestAnimationFrame(parallax);
		})();
	}

	/* ---------- About intro arrow: turns to point at the paragraph as you scroll, then keeps nudging toward it ---------- */
	$$('.about-image').forEach(function (sec) {
		var svg = $('.arrow svg', sec), para = $('.flex-col p', sec);
		if (!svg) return;
		svg.style.transformOrigin = '50% 50%';
		if (reduce) { svg.style.transform = 'rotate(45deg)'; return; }
		(function tick(t) {
			if (!alive) return;
			var vh = window.innerHeight, r = sec.getBoundingClientRect();
			if (r.bottom > -100 && r.top < vh + 100) {
				var p = Math.max(0, Math.min(1, (vh * .9 - r.top) / (vh * .55)));
				p = p * p * (3 - 2 * p);
				var nudge = Math.sin(t / 420) * 4 * p;
				var d = 14 * p + nudge;
				svg.style.transform = 'translate3d(' + (d * .7).toFixed(2) + 'px,' + (d * .7).toFixed(2) + 'px,0) rotate(' + (p * 45).toFixed(2) + 'deg)';
			}
			requestAnimationFrame(tick);
		})(0);
	});

	/* ---------- Education timeline: horizontal scroll (drag, arrows, trackpad) ---------- */
	$$('.person-edu').forEach(function (box) {
		var tl = $('.pp-timeline', box), prev = $('.pp-tl-prev', box), next = $('.pp-tl-next', box);
		if (!tl) return;
		function state() {
			var max = tl.scrollWidth - tl.clientWidth;
			box.classList.toggle('can-scroll', max > 4);
			box.classList.toggle('at-end', tl.scrollLeft >= max - 4);
			if (prev) prev.disabled = tl.scrollLeft <= 4;
			if (next) next.disabled = tl.scrollLeft >= max - 4;
		}
		function step(dir) {
			var item = $('.pp-tl-item', tl), w = item ? item.getBoundingClientRect().width : tl.clientWidth * .8;
			tl.scrollBy({ left: dir * w, behavior: 'smooth' });
		}
		if (prev) prev.addEventListener('click', function () { step(-1); });
		if (next) next.addEventListener('click', function () { step(1); });
		tl.addEventListener('scroll', state, { passive: true });
		window.addEventListener('resize', state);
		/* sideways trackpad / shift+wheel scrolls the timeline, not the page */
		tl.addEventListener('wheel', function (e) {
			var dx = Math.abs(e.deltaX) > Math.abs(e.deltaY) ? e.deltaX : (e.shiftKey ? e.deltaY : 0);
			if (!dx || !box.classList.contains('can-scroll')) return;
			e.preventDefault(); e.stopPropagation();
			tl.scrollLeft += dx;
		}, { passive: false });
		/* drag with the mouse */
		var down = false, startX = 0, startL = 0, moved = false;
		tl.addEventListener('pointerdown', function (e) {
			if (e.pointerType !== 'mouse' || e.button !== 0) return;
			down = true; moved = false; startX = e.clientX; startL = tl.scrollLeft;
		});
		window.addEventListener('pointermove', function (e) {
			if (!down) return;
			var d = e.clientX - startX;
			if (!moved && Math.abs(d) > 4) { moved = true; tl.classList.add('is-dragging'); }
			if (moved) tl.scrollLeft = startL - d;
		});
		window.addEventListener('pointerup', function () {
			if (!down) return; down = false;
			if (moved) setTimeout(function () { tl.classList.remove('is-dragging'); }, 0);
		});
		state(); setTimeout(state, 400);
	});

	/* ---------- Project videos: play only while visible ---------- */
	var vids = $$('.playpauze video');
	vids.forEach(function (v) { v.muted = true; });
	if (vids.length && 'IntersectionObserver' in window) {
		var vio = new IntersectionObserver(function (es) {
			es.forEach(function (e) {
				var v = e.target;
				if (e.isIntersecting) { var pr = v.play(); if (pr && pr.catch) pr.catch(function () {}); } else { v.pause(); }
			});
		}, { threshold: 0.25 });
		vids.forEach(function (v) { vio.observe(v); });
	}

	/* ---------- Certificates: full-screen lightbox ---------- */
	var lb = null, lbItems = [], lbIndex = 0;
	function lbRender() {
		var a = lbItems[lbIndex];
		$('img', lb).src = a.getAttribute('data-full');
		$('.cap strong', lb).textContent = a.getAttribute('data-title') || '';
		$('.cap span', lb).textContent = a.getAttribute('data-meta') || '';
		var link = a.getAttribute('data-link'), l = $('.cap a', lb);
		l.style.display = link ? '' : 'none'; if (link) l.href = link;
		$('.lb-prev', lb).style.display = $('.lb-next', lb).style.display = lbItems.length > 1 ? '' : 'none';
	}
	function lbClose() {
		if (!lb) return;
		if (document.fullscreenElement && document.exitFullscreen) document.exitFullscreen();
		lb.parentNode.removeChild(lb); lb = null;
		document.body.classList.remove('pp-lb-open');
		if (loco) loco.start();
		document.removeEventListener('keydown', lbKey);
	}
	function lbStep(d) { lbIndex = (lbIndex + d + lbItems.length) % lbItems.length; lbRender(); }
	function lbKey(e) { if (e.key === 'Escape') lbClose(); if (e.key === 'ArrowRight') lbStep(1); if (e.key === 'ArrowLeft') lbStep(-1); }
	function lbOpen(a) {
		var group = a.closest('.person-certs-grid');
		lbItems = $$('.pp-cert[data-full]', group || document);
		lbIndex = Math.max(0, lbItems.indexOf(a));
		lb = document.createElement('div');
		lb.className = 'pp-lightbox';
		lb.innerHTML = '<button class="lb-full" aria-label="Full screen" title="Full screen">⤢</button><button class="lb-close" aria-label="Close">✕</button><button class="lb-prev" aria-label="Previous">‹</button><button class="lb-next" aria-label="Next">›</button><img alt=""><div class="cap"><strong></strong><span></span><br><a target="_blank" rel="noopener">Open credential ↗</a></div>';
		document.body.appendChild(lb);
		document.body.classList.add('pp-lb-open');
		if (loco) loco.stop();
		$('.lb-close', lb).addEventListener('click', lbClose);
		$('.lb-prev', lb).addEventListener('click', function () { lbStep(-1); });
		$('.lb-next', lb).addEventListener('click', function () { lbStep(1); });
		$('.lb-full', lb).addEventListener('click', function () {
			if (document.fullscreenElement) document.exitFullscreen(); else if (lb.requestFullscreen) lb.requestFullscreen();
		});
		lb.addEventListener('click', function (e) { if (e.target === lb) lbClose(); });
		document.addEventListener('keydown', lbKey);
		lbRender();
	}
	$$('.pp-cert[data-full]').forEach(function (a) {
		a.addEventListener('click', function (e) { e.preventDefault(); lbOpen(a); });
	});

	/* ---------- Certificates: "+N" expands the hidden ones ---------- */
	$$('.pp-certs-more').forEach(function (btn) {
		var wrap = btn.closest('.person-certs');
		var extras = $$('.pp-cert-extra', wrap);
		var n = btn.querySelector('.n'), t = btn.querySelector('.t');
		var moreN = btn.getAttribute('data-more'), moreT = t.textContent, lessT = btn.getAttribute('data-less');
		btn.addEventListener('click', function () {
			var open = btn.getAttribute('aria-expanded') === 'true';
			extras.forEach(function (el) {
				if (open) { el.hidden = true; el.classList.remove('pp-cert-in'); }
				else { el.hidden = false; el.classList.add('pp-cert-in'); }
			});
			btn.setAttribute('aria-expanded', open ? 'false' : 'true');
			n.textContent = open ? moreN : '−';
			t.textContent = open ? moreT : lessT;
			if (typeof loco !== 'undefined' && loco && loco.update) setTimeout(function () { loco.update(); }, 50);
			if (window.ScrollTrigger) setTimeout(function () { ScrollTrigger.refresh(); }, 80);
		});
	});

	/* ---------- In-page anchors (team buttons, /about/#name links) ---------- */
	function scrollToHash(h) {
		var el = h && h.length > 1 ? document.querySelector(h) : null;
		if (!el) return false;
		if (loco) loco.scrollTo(el); else el.scrollIntoView({ behavior: 'smooth' });
		return true;
	}
	$$('a.pp-anchor').forEach(function (a) {
		a.addEventListener('click', function (e) { if (scrollToHash(a.getAttribute('href'))) e.preventDefault(); });
	});
	if (location.hash) window.addEventListener('load', function () { setTimeout(function () { scrollToHash(location.hash); }, 900); });

	/* ---------- About page: person navigator on the right (previous / current / next) ---------- */
	var pnPeople = $$('section.person[id]');
	if (pnPeople.length) {
		var pnIntro = $('.team-intro'), pnAfter = pnPeople[pnPeople.length - 1].nextElementSibling;
		var pnNav = document.createElement('nav');
		pnNav.className = 'pp-pnav'; pnNav.setAttribute('aria-label', 'Team members');
		/* one vertical track: ↑, every person, ↓. The track slides so the current person sits in the middle. */
		var pnItems = [{ label: '↑', title: 'Back to the team list', el: pnIntro, arrow: true }];
		pnPeople.forEach(function (s) { var h = $('h2', s); pnItems.push({ label: h ? h.textContent.trim() : s.id, title: '', el: s }); });
		pnItems.push({ label: '↓', title: 'Past the team', el: pnAfter, arrow: true });
		var pnTrack = document.createElement('div'); pnTrack.className = 'pp-pnav-track';
		pnItems.forEach(function (it, i) {
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'pp-pnav-item' + (it.arrow ? ' is-arrow' : '');
			b.textContent = it.label; if (it.title) b.setAttribute('aria-label', it.title);
			b.addEventListener('click', function () {
				if (!it.el) return;
				if (loco) loco.scrollTo(it.el); else it.el.scrollIntoView({ behavior: 'smooth' });
			});
			it.btn = b; pnTrack.appendChild(b);
		});
		pnNav.appendChild(pnTrack);
		(main || document.body).appendChild(pnNav);

		/* quiet mode: after 5 s without using it, the navigator fades back (still visible); it wakes up on hover,
		   on a click, and briefly whenever the current person changes */
		var pnIdleT = 0;
		var pnWake = function () {
			pnNav.classList.remove('is-idle');
			clearTimeout(pnIdleT);
			pnIdleT = setTimeout(function () { if (!pnNav.matches(':hover')) pnNav.classList.add('is-idle'); }, 5000);
		};
		pnNav.addEventListener('mouseenter', function () { clearTimeout(pnIdleT); pnNav.classList.remove('is-idle'); });
		pnNav.addEventListener('mouseleave', pnWake);
		pnNav.addEventListener('click', pnWake);
		pnNav.addEventListener('focusin', pnWake);

		var pnCur = -1;
		var pnUpdate = function () {
			if (!pnNav.isConnected) return;
			var mid = window.innerHeight / 2, idx = -1;
			pnPeople.forEach(function (s, i) { var r = s.getBoundingClientRect(); if (r.top <= mid && r.bottom > mid) idx = i; });
			pnNav.classList.toggle('is-on', idx > -1);
			if (idx < 0 || idx === pnCur) return;
			pnCur = idx;
			pnWake();
			var c = idx + 1; /* position in the track (0 is the ↑ arrow) */
			pnItems.forEach(function (it, i) {
				var d = i - c;
				it.btn.classList.toggle('is-cur', d === 0);
				it.btn.classList.toggle('is-near', Math.abs(d) === 1);
				it.btn.tabIndex = Math.abs(d) <= 1 && d !== 0 ? 0 : -1;
				if (d === 0) it.btn.setAttribute('aria-current', 'true'); else it.btn.removeAttribute('aria-current');
			});
			var cb = pnItems[c].btn;
			pnTrack.style.transform = 'translateY(' + (-(cb.offsetTop + cb.offsetHeight / 2)) + 'px)';
		};
		setInterval(pnUpdate, 120);
		pnUpdate();
	}

	/* ---------- Contact form: floating label state ---------- */
	$$('.form .form-col .field').forEach(function (f) {
		var col = f.closest('.form-col');
		var upd = function () { col.classList.toggle('not-empty', f.value.trim() !== ''); };
		f.addEventListener('input', upd); upd();
	});

	/* ---------- Homepage hero: network lines (hero network) ---------- */
	if (window.ppHeroNet) window.ppHeroNet();
	if (window.ppHeroTech) window.ppHeroTech(); /* hero tech icons */

	/* ---------- Contact form: result message + keep what was typed ---------- */
	var cForm = $('form.form[action*="admin-post.php"]');
	if (cForm) {
		var cKey = 'ppContactDraft', cMsg = new URLSearchParams(location.search).get('msg');
		var cFields = ['name', 'email', 'company', 'service', 'message'];
		/* the message shows once; drop ?msg= from the address so a refresh gives a clean form */
		if (cMsg) {
			var cUrl = new URL(location.href); cUrl.searchParams.delete('msg');
			try { history.replaceState(history.state, '', cUrl.pathname + cUrl.search + cUrl.hash); } catch (e) {}
		}
		try {
			if (cMsg === 'sent') sessionStorage.removeItem(cKey);
			else if (cMsg) { /* sending failed: put the visitor's text back */
				var cDraft = JSON.parse(sessionStorage.getItem(cKey) || 'null');
				if (cDraft) cFields.forEach(function (k) {
					var el = cForm.elements[k];
					if (el && cDraft[k]) { el.value = cDraft[k]; el.dispatchEvent(new Event('input')); }
				});
			}
		} catch (e) {}
		cForm.addEventListener('submit', function (e) {
			if (e.defaultPrevented) return;
			var d = {}; cFields.forEach(function (k) { if (cForm.elements[k]) d[k] = cForm.elements[k].value; });
			try { sessionStorage.setItem(cKey, JSON.stringify(d)); } catch (err) {}
		});
	}

	/* ---------- Contact form: Cloudflare Turnstile spam check ---------- */
	var tsBox = $('.form .pp-turnstile');
	if (tsBox) {
		var tsForm = tsBox.closest('form'), tsNote = $('.pp-turnstile-note', tsForm);
		var tsSay = function (t) { if (tsNote) tsNote.textContent = t; };
		var tsMount = function () {
			if (!tsBox.isConnected || !window.turnstile) return;
			/* the page swap removes the old form: forget its widget before drawing a new one */
			if (window.ppTsId != null) { try { window.turnstile.remove(window.ppTsId); } catch (e) {} }
			window.ppTsId = window.turnstile.render(tsBox, {
				sitekey: tsBox.getAttribute('data-sitekey'),
				appearance: tsBox.getAttribute('data-appearance') || 'interaction-only',
				theme: 'dark',
				size: 'flexible',
				callback: function () { tsSay(''); },
				'error-callback': function () { tsSay('The spam check could not confirm you. Please reload the page and try again.'); },
				'expired-callback': function () { tsSay('The spam check expired. It will refresh by itself; then send again.'); }
			});
		};
		if (window.turnstile) tsMount();
		else {
			window.ppTsReady = function () { var f = window.ppTsMount; if (f) f(); };
			if (!document.getElementById('pp-ts-api')) {
				var tsS = document.createElement('script');
				tsS.id = 'pp-ts-api'; tsS.async = true;
				tsS.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=ppTsReady';
				tsS.onerror = function () { tsSay('The spam check could not load. Check your internet connection and reload the page.'); };
				document.head.appendChild(tsS);
			}
		}
		window.ppTsMount = tsMount;
		/* stop the send (and keep what was typed) until the check has passed */
		tsForm.addEventListener('submit', function (e) {
			var tok = tsForm.querySelector('[name="cf-turnstile-response"]');
			if (!tok || !tok.value) { e.preventDefault(); tsSay('One moment: please finish the spam check above, then send again.'); }
		});
	}

	/* ---------- Local time ---------- */
	var ts = $('#timeSpan');
	if (ts) {
		var tz = ts.getAttribute('data-tz') || undefined;
		var fmt = function () {
			try {
				ts.textContent = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', timeZone: tz, timeZoneName: 'short' });
			} catch (e) { ts.textContent = new Date().toLocaleTimeString(); }
		};
		fmt(); setInterval(fmt, 30000);
	}

	/* ---------- Top-left brand: measure text so the hover slide fits any wording ---------- */
	function brandVars() {
		$$('.btn-left-top').forEach(function (b) {
			var ds = $('.dennis-span', b), sn = $('.snellenberg', b);
			if (!ds || !sn) return;
			b.style.setProperty('--cbw', '-0.21em');
			b.style.setProperty('--dw', ds.getBoundingClientRect().width + 'px');
			b.style.setProperty('--snw', sn.scrollWidth + 'px');
		});
	}
	(document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(brandVars);
	window.addEventListener('load', brandVars);
	window.addEventListener('resize', brandVars);

	/* ---------- Work page: type filters + rows/columns toggle ---------- */
	function refreshScroll() { if (loco) { setTimeout(function () { loco.update(); }, 60); setTimeout(function () { loco.update(); }, 700); } }
	var fbtns = $$('.work-filters .toggle-row .btn'), clearBtn = $('.work-filters .filter-clear-x');
	function applyFilter(b) {
		var f = b.getAttribute('data-filter') || 'all';
		fbtns.forEach(function (x) { x.classList.toggle('active', x === b); });
		$$('.section-wrap-work li').forEach(function (li) {
			li.classList.toggle('visible', f === 'all' || li.classList.contains(f));
		});
		var wi = $('.work-items'); if (wi) wi.classList.toggle('all-active', f === 'all');
		if (clearBtn) clearBtn.classList.toggle('is-visible', f !== 'all');
		if (f === 'all' && /[?&]by=/.test(location.search)) { try { history.replaceState(history.state, '', location.pathname + location.hash); } catch (e) {} }
		refreshScroll();
	}
	if (clearBtn) {
		var clearAll = function () { var all = fbtns.filter(function (b) { return (b.getAttribute('data-filter') || 'all') === 'all'; })[0]; if (all) applyFilter(all); };
		clearBtn.addEventListener('click', clearAll);
	}
	fbtns.forEach(function (b) { b.addEventListener('click', function () { applyFilter(b); }); });
	/* /work/?by=person-slug (the "Works" button on the About page) opens with that person's filter on */
	try {
		var byParam = new URLSearchParams(location.search).get('by');
		var byBtn = byParam && fbtns.filter(function (b) { return b.getAttribute('data-filter') === 'by-' + byParam; })[0];
		if (byBtn) applyFilter(byBtn);
	} catch (e) {}
	var rowsPart = $('.grid-rows-part'), colsPart = $('.grid-columns-part'), rowsBtn = $('.rows-btn'), colsBtn = $('.columns-btn');
	function showGrid(rows) {
		if (!rowsPart || !colsPart) return;
		var show = rows ? rowsPart : colsPart, hide = rows ? colsPart : rowsPart;
		if (rowsBtn) rowsBtn.classList.toggle('active', rows);
		if (colsBtn) colsBtn.classList.toggle('active', !rows);
		hide.classList.remove('visible'); show.classList.add('visible');
		refreshScroll();
	}
	if (rowsBtn) rowsBtn.addEventListener('click', function () { showGrid(true); });
	if (colsBtn) colsBtn.addEventListener('click', function () { showGrid(false); });

	/* ---------- Big name: endless idle marquee (scroll movement still adds on top) ---------- */
	var nameTween = null, nameTimer = null;
	function buildMarquee() {
		var h = $('.name-h1');
		if (!h || !hasGsap || reduce) return;
		if (nameTween) { nameTween.kill(); nameTween = null; }
		$$('.name-wrap[data-clone]', h).forEach(function (c) { c.parentNode.removeChild(c); });
		var base = $('.name-wrap', h);
		gsap.set($$('.name-wrap', h), { x: 0, flex: '0 0 auto' });
		var w = base.getBoundingClientRect().width;
		if (!w) return;
		var total = Math.ceil((window.innerWidth * 2) / w) + 1;
		for (var i = 1; i < total; i++) {
			var c = base.cloneNode(true); c.setAttribute('data-clone', '1'); c.setAttribute('aria-hidden', 'true');
			h.appendChild(c);
		}
		nameTween = gsap.to($$('.name-wrap', h), { x: -w, duration: w / 110, ease: 'none', repeat: -1 });
		if (loco) loco.update();
	}
	(document.fonts && document.fonts.ready ? document.fonts.ready : Promise.resolve()).then(buildMarquee);
	window.addEventListener('load', buildMarquee);
	window.addEventListener('resize', function () { clearTimeout(nameTimer); nameTimer = setTimeout(buildMarquee, 250); });

	/* Tear this page down before the next one is swapped in */
	function destroy() {
		function safe(f) { try { f(); } catch (e) { console.warn('[pp] teardown step failed:', e); } }
		safe(function () { if (loco) loco.destroy(); });
		if (hasGsap) {
			safe(function () { if (typeof ScrollTrigger !== 'undefined') ScrollTrigger.getAll().forEach(function (t) { t.kill(); }); });
			/* stop every page animation except the curtain itself */
			safe(function () {
				var keep = [trScreen, trWords, trTop, trBottom];
				gsap.globalTimeline.getChildren(false, true, true).forEach(function (t) {
					var tg = t.targets ? t.targets() : [];
					if (tg.some(function (x) { return keep.indexOf(x) > -1; })) return;
					t.kill();
				});
			});
		}
		alive = false;
		if (vc && hasGsap) safe(function () { gsap.killTweensOf(vc); gsap.set(vc, { scale: 0 }); });
		if (lb && lb.parentNode) lb.parentNode.removeChild(lb);
		document.body.classList.remove('pp-lb-open');
		document.body.style.overflow = '';
	}

	loader();
	return {
		destroy: destroy,
		go: function (href, label, isPop) { transitionOut(href, label, isPop); },
		labelFor: function (u) { return trTargets[normPath(new URL(u, location.href).pathname)] || ''; }
	};
}

/* ---------- Page loader: nav pages are fetched ahead of time so the swap is instant ---------- */
var pageCache = {};
function getPage(url) {
	var c = pageCache[url];
	if (c && Date.now() - c.t < 120000) return c.p;
	var pr = fetch(url, { credentials: 'same-origin' }).then(function (r) {
		if (!r.ok || !/text\/html/.test(r.headers.get('content-type') || '')) throw new Error('not html');
		return r.text();
	});
	pageCache[url] = { p: pr, t: Date.now() };
	pr.catch(function () { delete pageCache[url]; });
	return pr;
}
window.ppGetPage = getPage;

/* Run ppInit while remembering every window/document listener and interval it adds, so they can be removed */
var current = null;
function boot(isSwap) {
	var reg = [], wAdd = window.addEventListener, dAdd = document.addEventListener, sInt = window.setInterval;
	window.addEventListener = function (t, f, o) {
		if (isSwap && t === 'load' && document.readyState === 'complete') { setTimeout(f, 30); return; } /* load already happened */
		reg.push([window, t, f, o]); return wAdd.call(window, t, f, o);
	};
	document.addEventListener = function (t, f, o) { reg.push([document, t, f, o]); return dAdd.call(document, t, f, o); };
	window.setInterval = function () { var id = sInt.apply(window, arguments); reg.push([null, id]); return id; };
	var api;
	try { api = ppInit(isSwap); }
	finally { window.addEventListener = wAdd; document.addEventListener = dAdd; window.setInterval = sInt; } /* restore the originals (never delete: setInterval lives on window itself) */
	return {
		api: api,
		destroy: function () {
			reg.forEach(function (r) { if (r[0]) r[0].removeEventListener(r[1], r[2], r[3]); else clearInterval(r[1]); });
			if (api && api.destroy) api.destroy();
		}
	};
}

/* Replace the page content under the covering curtain. Returns false if the page can't be swapped. */
var swapId = 0;
window.ppSwap = function (href, html, label, isPop) {
	var doc = new DOMParser().parseFromString(html, 'text/html');
	var nm = doc.querySelector('main.main'), om = document.querySelector('main.main');
	if (!nm || !om) return false;
	/* the theme's JS or CSS changed since this tab loaded: do a full page load so the new code runs */
	var stale = ['script#pp-main-js', 'link#pp-main-css'].some(function (sel) {
		var a = document.querySelector(sel), b = doc.querySelector(sel);
		return a && b && (a.getAttribute('src') || a.getAttribute('href')) !== (b.getAttribute('src') || b.getAttribute('href'));
	});
	if (stale) return false;
	if (current) current.destroy();
	om.parentNode.replaceChild(document.importNode(nm, true), om);
	document.title = doc.title;
	document.body.className = doc.body.className;
	var st = doc.body.getAttribute('style'); if (st) document.body.setAttribute('style', st); else document.body.removeAttribute('style');
	if (!isPop) history.pushState({ pp: 1, label: label }, '', href);
	window.scrollTo(0, 0);
	lastPath = location.pathname;
	var h = document.documentElement;
	h.classList.remove('pp-transitioning'); h.classList.add('pp-transition-in');
	try { current = boot(true); }
	catch (err) { console.error('[pp] new page failed to start:', err); location.reload(); return true; }
	/* safety net: the curtain must never stay down */
	var myId = ++swapId;
	setTimeout(function () {
		if (myId === swapId && h.classList.contains('pp-transition-in')) {
			console.error('[pp] curtain did not lift after the page swap - loading the page normally');
			try { sessionStorage.setItem('ppTransition', label); } catch (e) {}
			location.reload();
		}
	}, 3500);
	return true;
};

/* Back / forward buttons: same curtain, same swap */
var lastPath = location.pathname;
if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
window.addEventListener('popstate', function (e) {
	if (location.pathname === lastPath) return; /* only a #hash changed */
	if (e.state && e.state.pp && current && current.api) current.api.go(location.href, e.state.label || current.api.labelFor(location.href) || document.title, true);
	else location.reload();
});

current = boot(false);
try { history.replaceState({ pp: 1, label: (current.api && current.api.labelFor(location.href)) || 'Home' }, '', location.href); } catch (e) {}
})();
