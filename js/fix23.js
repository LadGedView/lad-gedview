/* fix23: Cookie Policy block to the bottom, "Mobile version" install link, person page opens at the top on phones. */
(function () {
	'use strict';
	var L = window.PGV_FIX23_LANG || {};
	function isMobile() { return window.matchMedia ? window.matchMedia('(max-width: 768px)').matches : window.innerWidth <= 768; }

	/* ---------- 4. Cookie Policy block and the demo "Find relatives" banner -> very bottom of the page ----------
	   Charts (pedigree ...) use absolutely positioned boxes that take no space in the normal flow, so anything
	   left inside #content can end up under the chart. Both blocks are therefore moved after the footer and the
	   attribution line, to the end of <body>. Works whether the banner was printed inside #content (older
	   versions) or after the footer. */
	function moveToPageBottom() {
		var body = document.body;
		if (!body) return;
		var banner = document.querySelector('.lad-demo-banner');
		var cookie = document.getElementById('cookie_policy');
		if (banner && banner.parentNode !== body) { body.appendChild(banner); }
		if (banner) { banner.style.clear = 'both'; banner.style.position = 'relative'; }
		if (cookie && (cookie.parentNode !== body || cookie.nextSibling)) { body.appendChild(cookie); }
		if (cookie) {
			cookie.setAttribute('data-pgv-moved', '1');
			cookie.style.clear = 'both';
			cookie.style.position = 'relative';
			cookie.style.width = 'auto';
			cookie.style.margin = '12px 6px';
		}
	}

	/* ---------- 4b. Make #content tall enough for absolutely positioned chart boxes ----------
	   pedigree.php sets #content height from its own layout, but on phones the boxes can reach lower
	   (larger fonts / wrapping), and the boxes then cover the footer and what follows. */
	function isShown(el, stop) {
		for (var a = el; a && a !== stop; a = a.parentElement) {
			var cs = window.getComputedStyle(a);
			if (cs.display === 'none' || cs.visibility === 'hidden') return false;
		}
		return true;
	}
	function fitContentToChart() {
		var content = document.getElementById('content');
		if (!content) return;
		var cTop = content.getBoundingClientRect().top + window.scrollY;
		var maxBottom = 0;
		var all = content.getElementsByTagName('*');
		for (var i = 0; i < all.length; i++) {
			var el = all[i];
			if (window.getComputedStyle(el).position !== 'absolute') continue;
			var r = el.getBoundingClientRect();
			if (r.width < 2 || r.height < 2) continue;
			if (!isShown(el, content)) continue;
			var b = r.bottom + window.scrollY - cTop;
			if (b > maxBottom) maxBottom = b;
		}
		if (maxBottom <= 0) return;
		var cur = content.getBoundingClientRect().height;
		if (maxBottom + 20 > cur + 1) content.style.height = Math.ceil(maxBottom + 20) + 'px';
	}

	/* ---------- 5. "Mobile version" link: install the web app ---------- */
	var deferredPrompt = null;
	window.addEventListener('beforeinstallprompt', function (e) {
		e.preventDefault();
		deferredPrompt = e;
	});
	window.addEventListener('appinstalled', function () { deferredPrompt = null; hideInstallLink(); });
	function isStandalone() {
		try {
			if (window.matchMedia && (window.matchMedia('(display-mode: standalone)').matches || window.matchMedia('(display-mode: fullscreen)').matches || window.matchMedia('(display-mode: minimal-ui)').matches)) return true;
		} catch (e) {}
		return window.navigator.standalone === true;
	}
	function hideInstallLink() { var a = document.getElementById('pgv_install_link'); if (a && a.parentNode) a.parentNode.style.display = 'none'; }
	function isIOS() {
		var ua = navigator.userAgent || '';
		return /iPad|iPhone|iPod/.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
	}
	function closeBox() { var b = document.getElementById('pgv_install_box'); if (b && b.parentNode) b.parentNode.removeChild(b); }
	function showInstructions() {
		closeBox();
		var box = document.createElement('div');
		box.id = 'pgv_install_box';
		box.setAttribute('role', 'dialog');
		var txt;
		if (isIOS()) txt = L.ios || 'iPhone / iPad (Safari): tap Share, then "Add to Home Screen".';
		else if (/Android/i.test(navigator.userAgent || '')) txt = L.android || 'Android (Chrome): tap the menu ⋮, then "Install app" or "Add to Home screen".';
		else txt = L.desktop || 'On the phone: Android (Chrome) menu ⋮ → "Install app". iPhone (Safari): Share → "Add to Home Screen".';
		box.innerHTML = '<div class="pgv_install_title"></div><div class="pgv_install_text"></div><button type="button" class="pgv_install_close"></button>';
		box.querySelector('.pgv_install_title').textContent = L.link || 'Mobile version';
		box.querySelector('.pgv_install_text').textContent = txt;
		var cb = box.querySelector('.pgv_install_close');
		cb.textContent = L.close || 'Close';
		cb.onclick = closeBox;
		document.body.appendChild(box);
	}
	function onInstallClick(e) {
		if (e && e.preventDefault) e.preventDefault();
		if (deferredPrompt) {
			var p = deferredPrompt;
			deferredPrompt = null;
			p.prompt();
			if (p.userChoice && p.userChoice.then) p.userChoice.then(function () {}, function () {});
		} else {
			showInstructions();
		}
		return false;
	}
	function addInstallLink() {
		if (document.getElementById('pgv_install_link')) return;
		if (isStandalone()) return; // already running as the installed app
		var header = document.getElementById('header');
		if (!header) return;
		var a = document.createElement('a');
		a.id = 'pgv_install_link';
		a.href = '#';
		a.className = 'link pgv_install_link';
		a.textContent = L.link || 'Mobile version';
		a.onclick = onInstallClick;
		// above the date in the header
		var dateEl = header.querySelector('.date');
		var holder = null;
		if (dateEl) holder = dateEl;
		else {
			// theme without <span class="date">: the date is printed in the top row of the header, usually right side
			var cells = header.querySelectorAll('td div[style*="float"]');
			for (var i = 0; i < cells.length; i++) {
				if (/\d{4}/.test(cells[i].textContent) && cells[i].getElementsByTagName('a').length <= 2) { holder = cells[i]; break; }
			}
		}
		var wrap = document.createElement('div');
		wrap.className = 'pgv_install_wrap';
		wrap.appendChild(a);
		if (holder && dateEl) {
			dateEl.parentNode.insertBefore(wrap, dateEl.parentNode.firstChild);
		} else if (holder) {
			holder.insertBefore(wrap, holder.firstChild);
		} else {
			var lang = header.querySelector('.lang_form');
			if (lang && lang.parentNode) lang.parentNode.insertBefore(wrap, lang);
			else header.appendChild(wrap);
		}
	}

	/* ---------- 6. person page on phones: open at the top ---------- */
	var userMoved = false;
	function markMoved() { userMoved = true; }
	function personTop() {
		if (!isMobile()) return;
		if (!/\/(individual|family)\.php/.test(location.pathname)) return;
		if (location.hash) return;
		if (userMoved) return;
		if (window.scrollY > 0) window.scrollTo(0, 0);
	}
	if (/\/(individual|family)\.php/.test(location.pathname)) {
		try { if ('scrollRestoration' in history && !location.hash) history.scrollRestoration = 'manual'; } catch (e) {}
		window.addEventListener('touchstart', markMoved, { passive: true });
		window.addEventListener('wheel', markMoved, { passive: true });
		window.addEventListener('keydown', markMoved);
		personTop();
		window.addEventListener('load', function () { personTop(); setTimeout(personTop, 300); setTimeout(personTop, 1200); });
		window.addEventListener('pageshow', function () { personTop(); });
	}

	function run() {
		try { fitContentToChart(); } catch (e) {}
		try { moveToPageBottom(); } catch (e) {}
		try { addInstallLink(); } catch (e) {}
	}
	if (document.readyState == 'loading') document.addEventListener('DOMContentLoaded', run); else run();
	window.addEventListener('load', run);
	var rt = null;
	window.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(run, 200); });
	window.addEventListener('orientationchange', function () { setTimeout(run, 300); });
})();
