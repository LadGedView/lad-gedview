/* fix20: mobile behaviour for PhpGedView (only active at <= 768px). Desktop is untouched. */
(function () {
	'use strict';
	var mq = window.matchMedia ? window.matchMedia('(max-width: 768px)') : null;
	function isMobile() { return mq ? mq.matches : (window.innerWidth <= 768); }
	function addClass(el, c) { if (el && (' ' + el.className + ' ').indexOf(' ' + c + ' ') < 0) el.className += ' ' + c; }
	function removeClass(el, c) { if (el) el.className = (' ' + el.className + ' ').replace(' ' + c + ' ', ' ').replace(/^\s+|\s+$/g, ''); }
	function hasClass(el, c) { return el && (' ' + el.className + ' ').indexOf(' ' + c + ' ') >= 0; }

	/* ---------- hamburger menu built from the existing menubar ---------- */
	function setupMenu() {
		var header = document.getElementById('header');
		if (!header || document.getElementById('pgv_m_toggle')) return;
		var items = header.querySelectorAll('.menuitem, .menuitem_rtl');
		if (!items.length) return;
		var table = items[0];
		while (table && table.tagName != 'TABLE') table = table.parentNode;
		// outermost table whose cells are the top menu items: the table directly holding the item cells
		var td = items[0].parentNode;
		while (td && td.tagName != 'TD') td = td.parentNode;
		if (td && td.parentNode) {
			var tr = td.parentNode;
			if (tr.parentNode && tr.parentNode.tagName == 'TBODY') tr = tr.parentNode;
			if (tr.parentNode && tr.parentNode.tagName == 'TABLE') table = tr.parentNode;
		}
		if (!table) return;
		addClass(table, 'pgv_m_menutable');
		// fix22: wrapper table of the menu + hamburger button (see css/mobile.css)
		var wrapTd = table.parentNode;
		while (wrapTd && wrapTd.tagName != 'TD' && wrapTd.tagName != 'BODY') wrapTd = wrapTd.parentNode;
		if (wrapTd && wrapTd.tagName == 'TD') {
			var wrapTr = wrapTd.parentNode;
			var wrapTable = wrapTr ? wrapTr.parentNode : null;
			if (wrapTable && wrapTable.tagName == 'TBODY') wrapTable = wrapTable.parentNode;
			if (wrapTable && wrapTable.tagName == 'TABLE') addClass(wrapTable, 'pgv_m_menuwrap');
		}
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.id = 'pgv_m_toggle';
		btn.className = 'pgv_m_toggle';
		btn.setAttribute('aria-controls', 'pgv_m_menu');
		btn.setAttribute('aria-expanded', 'false');
		table.id = table.id || 'pgv_m_menu';
		btn.setAttribute('aria-controls', table.id);
		var label = window.PGV_MOBILE_MENU_LABEL || 'Menu';
		btn.innerHTML = '<span class="pgv_m_bars">&#9776;</span>';
		btn.appendChild(document.createTextNode(label));
		table.parentNode.insertBefore(btn, table);
		btn.onclick = function () {
			var open = !hasClass(table, 'pgv_m_open');
			if (open) addClass(table, 'pgv_m_open'); else removeClass(table, 'pgv_m_open');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		};
		// arrows to open submenus (touch screens have no hover)
		for (var i = 0; i < items.length; i++) {
			(function (item) {
				var sub = null, kids = item.children || item.childNodes;
				for (var k = 0; k < kids.length; k++) {
					var c = kids[k];
					if (c.nodeType != 1) continue;
					if (hasClass(c, 'submenu') || hasClass(c, 'submenu_rtl')) sub = c;
					else if (c.tagName == 'DIV') {
						var s2 = c.querySelector ? c.querySelector('.submenu, .submenu_rtl') : null;
						if (s2) sub = c;
					}
				}
				if (!sub) return;
				var arrow = document.createElement('span');
				arrow.className = 'pgv_m_subtoggle';
				arrow.setAttribute('role', 'button');
				arrow.innerHTML = '&#9662;';
				arrow.onclick = function (e) {
					e.preventDefault(); e.stopPropagation();
					if (hasClass(item, 'pgv_m_subopen')) { removeClass(item, 'pgv_m_subopen'); arrow.innerHTML = '&#9662;'; }
					else { addClass(item, 'pgv_m_subopen'); arrow.innerHTML = '&#9652;'; }
					return false;
				};
				item.appendChild(arrow);
			})(items[i]);
		}
	}


	/* ---------- header: stack cells of header tables (not the menu) ---------- */
	function setupHeader() {
		var header = document.getElementById('header');
		if (!header) return;
		var tables = header.getElementsByTagName('table');
		for (var i = 0; i < tables.length; i++) {
			var t = tables[i];
			if (hasClass(t, 'pgv_m_menutable') || (t.querySelector && t.querySelector('.pgv_m_menutable, .menuitem, .menuitem_rtl'))) continue;
			if (t.parentNode && t.parentNode.closest && t.parentNode.closest('.pgv_m_menutable')) continue;
			var rows = t.rows;
			for (var r = 0; r < rows.length; r++) {
				var cells = rows[r].cells;
				if (cells.length < 2) continue;
				for (var c = 0; c < cells.length; c++) {
					if (cells[c].querySelector && cells[c].querySelector('.menuitem, .menuitem_rtl')) continue;
					if (cells[c].getElementsByTagName('table').length && cells.length > 3) continue;
					addClass(cells[c], 'pgv_m_stack');
				}
			}
		}
	}

	/* ---------- charts: scrollable container ---------- */
	var CHART_IDS = ['pedigree_chart', 'pedigree_chart_rtl', 'hourglass_chart', 'hourglass_chart_rtl',
		'timeline_chart', 'relationship_chart', 'relationship_chart_rtl', 'outerDiv'];
	var CHART_PAGES = /\/(descendancy|ancestry|compact|familybook|fanchart|relationship|timeline|lifespan|hourglass|pedigree)\.php/;
	function setupCharts() {
		var found = [];
		for (var i = 0; i < CHART_IDS.length; i++) {
			var el = document.getElementById(CHART_IDS[i]);
			if (el) found.push(el);
		}
		if (!found.length && CHART_PAGES.test(location.pathname)) {
			// table-based charts: wrap the widest content table of #content (after the options form)
			var content = document.getElementById('content');
			if (content) {
				var tables = content.getElementsByTagName('table'), best = null;
				for (var t = 0; t < tables.length; t++) {
					if (tables[t].scrollWidth > content.clientWidth + 4 && (!best || tables[t].scrollWidth > best.scrollWidth)) {
						// skip tables that contain the best candidate later; prefer outermost wide table
						if (best && best.contains(tables[t])) continue;
						best = tables[t];
					}
				}
				if (best) {
					var wrap = document.createElement('div');
					wrap.className = 'pgv_m_chart pgv_m_chartwrap';
					best.parentNode.insertBefore(wrap, best);
					wrap.appendChild(best);
					found.push(wrap);
				}
			}
		}
		for (var f = 0; f < found.length; f++) {
			addClass(found[f], 'pgv_m_chart');
			fitChart(found[f]);
		}
	}
	// absolutely positioned boxes do not extend their container: give the container the real chart size
	function fitChart(el) {
		var id = el.id || '';
		if (id.indexOf('pedigree_chart') != 0 && id.indexOf('hourglass_chart') != 0 && id.indexOf('timeline_chart') != 0 && id.indexOf('relationship_chart') == -1) return;
		if (id.indexOf('relationship_chart_options') == 0) return;
		var base = el.getBoundingClientRect(), maxB = 0, maxR = 0;
		var nodes = el.getElementsByTagName('*');
		for (var i = 0; i < nodes.length; i++) {
			var r = nodes[i].getBoundingClientRect();
			if (!r.width && !r.height) continue;
			maxB = Math.max(maxB, r.bottom - base.top + el.scrollTop);
			maxR = Math.max(maxR, r.right - base.left + el.scrollLeft);
		}
		if (maxB > 0) el.style.minHeight = Math.ceil(maxB + 10) + 'px';
	}

	/* ---------- wide tables: scroll inside a container ---------- */
	function wrapTables() {
		var content = document.getElementById('content') || document.body;
		var tables = content.getElementsByTagName('table');
		var list = [];
		for (var i = 0; i < tables.length; i++) list.push(tables[i]);
		var cw = content.clientWidth || document.documentElement.clientWidth;
		for (var j = 0; j < list.length; j++) {
			var tb = list[j];
			if (!tb.parentNode || hasClass(tb.parentNode, 'pgv_m_scroll') || hasClass(tb.parentNode, 'pgv_m_chart')) continue;
			if (tb.closest && tb.closest('.pgv_m_chart, .pgv_m_scroll, #header')) continue;
			if (tb.scrollWidth > cw + 2 && tb.offsetWidth > cw + 2 || tb.getBoundingClientRect().right > document.documentElement.clientWidth + 2) {
				var w = document.createElement('div');
				w.className = 'pgv_m_scroll';
				tb.parentNode.insertBefore(w, tb);
				w.appendChild(tb);
			}
		}
	}

	function run() {
		if (!isMobile()) return;
		try { setupMenu(); } catch (e) {}
		try { setupHeader(); } catch (e) {}
		try { setupCharts(); } catch (e) {}
		try { wrapTables(); } catch (e) {}
	}
	if (document.readyState == 'loading') document.addEventListener('DOMContentLoaded', run); else run();
	window.addEventListener('load', run);
	var rt = null;
	window.addEventListener('resize', function () { if (rt) clearTimeout(rt); rt = setTimeout(run, 150); });
	window.addEventListener('orientationchange', function () { setTimeout(run, 300); });
})();
