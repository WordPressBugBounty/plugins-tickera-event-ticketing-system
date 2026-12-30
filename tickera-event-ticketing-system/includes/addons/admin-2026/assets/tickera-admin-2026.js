/**
 * Tickera Admin 2026 — Add-Ons page enhancements.
 *
 * Reshapes the Freemius add-ons grid into a premium marketing-catalog layout
 * (gradient icon, real tagline, "Explore" link) and injects the bundle banner —
 * mirroring the Venuera add-ons screen, in Tickera brand colors. Also removes
 * deprecated add-ons from the grid.
 */
(function () {
	'use strict';

	var REMOVE = ['barcode reader', 'event timetable', 'paypal chained payments'];

	function removeDeprecated() {
		document.querySelectorAll('.fs-card.fs-addon').forEach(function (card) {
			var titleEl = card.querySelector('.fs-title');
			var t = (titleEl ? titleEl.textContent : card.textContent || '').trim().toLowerCase();
			for (var i = 0; i < REMOVE.length; i++) {
				if (t.indexOf(REMOVE[i]) === 0 || t === REMOVE[i]) { card.style.setProperty('display', 'none', 'important'); return; }
			}
		});
	}

	function injectBanner() {
		if (document.querySelector('.tc-bundle-cta')) { return; }
		var list = document.querySelector('#fs_addons .fs-cards-list') || document.querySelector('#fs_addons');
		if (!list) { return; }
		var b = document.createElement('div');
		b.className = 'tc-bundle-cta';
		b.innerHTML =
			'<div class="vb-txt"><b>Get every add-on with the Bundle Package</b>' +
			'<span>All official Tickera add-ons &mdash; one bundle, one price.</span></div>' +
			'<a class="vb-btn" href="https://tickera.com/pricing/" target="_blank" rel="noopener">View pricing &rarr;</a>';
		list.parentNode.insertBefore(b, list);
	}

	function reshape() {
		var cards = document.querySelectorAll('.fs-card.fs-addon');
		if (!cards.length) { return false; }
		cards.forEach(function (card) {
			var inner  = card.querySelector('.fs-inner');
			var ul     = card.querySelector('.fs-inner > ul');
			var title  = card.querySelector('.fs-title');
			var desc   = card.querySelector('.fs-description');
			var btn    = card.querySelector('.fs-cta .button, .fs-cta .button-primary');

			function fix(el) {
				if (!el) { return; }
				el.style.setProperty('height', 'auto', 'important');
				el.style.setProperty('min-height', '0', 'important');
				el.style.setProperty('max-height', 'none', 'important');
				el.style.setProperty('flex', 'none', 'important');
			}
			// NB: do NOT fix() the card or its .fs-inner — let the CSS grid stretch the
			// card to fill its row, and let .fs-inner flex-grow so the CTA sits at the
			// bottom. Otherwise the page background shows beneath shorter cards.
			fix(ul); fix(desc); fix(title);
			if (title) { title.style.setProperty('overflow', 'visible', 'important'); title.style.setProperty('white-space', 'normal', 'important'); title.style.setProperty('padding', '0', 'important'); }
			if (desc) { desc.style.setProperty('padding', '0', 'important'); }
			if (ul) { ul.style.position = 'static'; }
			if (btn) {
				btn.style.position = 'static';
				if (/view details/i.test(btn.textContent || '')) { btn.textContent = 'Explore'; }
			}
			// NOTE: the add-on banner icons are the real Freemius assets — left untouched.
		});
		return true;
	}

	function run() {
		if (!document.getElementById('fs_addons')) { return; }
		removeDeprecated();
		injectBanner();
		if (reshape()) { return; }
		var tries = 0, iv = setInterval(function () {
			removeDeprecated();
			if (reshape() || ++tries > 20) { clearInterval(iv); injectBanner(); }
		}, 150);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', run);
	} else {
		run();
	}
	window.addEventListener('load', run);
})();

/**
 * Settings: Yes/No radio pairs become switches.
 * The radios stay in the form (hidden), so saving and conditional fields work as before.
 */
(function () {
	'use strict';
	var YES = /^(yes|1|true|on)$/i, NO = /^(no|0|false|off)$/i;
	/* Only a real Yes/No choice becomes a switch. A choice whose words mean something
	   else (e.g. Mode: "Sandbox / Test" or "Live" stored as 0 / 1) keeps its own control,
	   or the switch would hide what each side means. */
	var PLAIN = /^(yes|no|on|off|true|false|enabled?|disabled?)$/i;
	var plain = function (t) { t = (t || '').replace(/\s+/g, ' ').trim(); return t === '' || PLAIN.test(t); };
	var radioText = function (r) {
		var l = r.closest('label');
		if (l) { return l.textContent; }
		var n = r.nextSibling;
		return n && n.nodeType === 3 ? n.nodeValue : '';
	};

	function enhance(td) {
		if (td.getAttribute('data-tc26-switch')) { return; }
		var radios = td.querySelectorAll('input[type="radio"]');
		if (radios.length !== 2 || radios[0].name !== radios[1].name) { return; }
		var yes = YES.test(radios[0].value) ? radios[0] : (YES.test(radios[1].value) ? radios[1] : null);
		var no = NO.test(radios[0].value) ? radios[0] : (NO.test(radios[1].value) ? radios[1] : null);
		if (!yes || !no || yes === no) { return; }
		if (!plain(radioText(yes)) || !plain(radioText(no))) { return; }
		td.setAttribute('data-tc26-switch', '1');
		var row = td.closest('tr');
		var th = row ? row.querySelector('th') : null;
		var label = th ? th.textContent.replace(/\s+/g, ' ').trim() : '';
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'tc26-switch';
		btn.setAttribute('role', 'switch');
		if (label) { btn.setAttribute('aria-label', label); }
		btn.innerHTML = '<span aria-hidden="true"></span>';
		var sync = function () {
			var on = yes.checked;
			btn.setAttribute('aria-checked', on ? 'true' : 'false');
			btn.disabled = yes.disabled && no.disabled;
		};
		btn.addEventListener('click', function () {
			var target = yes.checked ? no : yes;
			target.checked = true;
			target.dispatchEvent(new Event('click', { bubbles: true }));
			target.dispatchEvent(new Event('change', { bubbles: true }));
			if (window.jQuery) { window.jQuery(target).trigger('change'); }
			sync();
		});
		[yes, no].forEach(function (r) {
			r.addEventListener('change', sync);
			var l = r.closest('label');
			(l || r).classList.add('tc26-switch-src');
		});
		/* Radios without a <label>: hide the loose "Yes" / "No" words too. */
		Array.prototype.slice.call(td.childNodes).forEach(function (n) {
			if (n.nodeType === 3 && /^\s*(yes|no|on|off)\s*$/i.test(n.nodeValue)) {
				var sp = document.createElement('span');
				sp.className = 'tc26-switch-src';
				n.parentNode.insertBefore(sp, n);
				sp.appendChild(n);
			}
		});
		td.insertBefore(btn, td.firstChild);
		sync();
	}

	/* A Yes/No <select> (two options) becomes a switch too; the select stays in the form. */
	function enhanceSelect(td) {
		if (td.getAttribute('data-tc26-switch')) { return; }
		var sels = td.querySelectorAll('select');
		if (sels.length !== 1 || sels[0].multiple) { return; }
		var sel = sels[0];
		var opts = Array.prototype.slice.call(sel.options);
		if (opts.length !== 2) { return; }
		var yes = opts.filter(function (o) { return YES.test(o.value); })[0];
		var no = opts.filter(function (o) { return NO.test(o.value); })[0];
		if (!yes || !no) { return; }
		if (!plain(yes.textContent) || !plain(no.textContent)) { return; }
		td.setAttribute('data-tc26-switch', '1');
		var th = td.closest('tr') && td.closest('tr').querySelector('th');
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'tc26-switch';
		btn.setAttribute('role', 'switch');
		if (th) { btn.setAttribute('aria-label', th.textContent.replace(/\s+/g, ' ').trim()); }
		btn.innerHTML = '<span aria-hidden="true"></span>';
		var sync = function () { btn.setAttribute('aria-checked', sel.value === yes.value ? 'true' : 'false'); btn.disabled = sel.disabled; };
		btn.addEventListener('click', function () {
			sel.value = sel.value === yes.value ? no.value : yes.value;
			sel.dispatchEvent(new Event('change', { bubbles: true }));
			if (window.jQuery) { window.jQuery(sel).trigger('change'); }
			sync();
		});
		sel.addEventListener('change', sync);
		sel.classList.add('tc26-switch-src');
		td.insertBefore(btn, td.firstChild);
		sync();
	}

	function run() {
		document.querySelectorAll('.tc_outside_wrap .form-table td, .tc_wrap .form-table td').forEach(function (td) { enhance(td); enhanceSelect(td); });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/**
 * Settings > E-mail (and any tab with many "Enable" cards): cards fold into a
 * scannable list. Header shows On/Off; click to open. A card opens by itself
 * when it contains the field a search or a validation error points to.
 */
(function () {
	'use strict';
	function run() {
		var wrap = document.querySelector('.tc_outside_wrap .tc_wrap');
		if (!wrap || document.body.classList.contains('tc26-settings')) { return; }
		var boxes = Array.prototype.slice.call(wrap.querySelectorAll('.postbox')).filter(function (box) {
			var th = box.querySelector('.form-table th');
			return th && /^\s*enable\b/i.test(th.textContent);
		});
		if (boxes.length < 3) { return; }
		boxes.forEach(function (box, i) {
			var head = box.querySelector(':scope > h3, :scope > .hndle, :scope > .postbox-header');
			var inside = box.querySelector(':scope > .inside');
			if (!head || !inside) { return; }
			box.classList.add('tc26-fold');
			var id = 'tc26-fold-' + i;
			inside.id = inside.id || id;
			head.setAttribute('role', 'button');
			head.setAttribute('tabindex', '0');
			head.setAttribute('aria-controls', inside.id);
			var pill = document.createElement('span');
			pill.className = 'tc26-fold-state';
			head.appendChild(pill);
			var sw = box.querySelector('.tc26-switch');
			var sync = function () {
				var on = sw ? sw.getAttribute('aria-checked') === 'true' : null;
				pill.textContent = on === null ? '' : (on ? 'On' : 'Off');
				pill.classList.toggle('on', !!on);
			};
			var set = function (open) {
				box.classList.toggle('is-open', open);
				head.setAttribute('aria-expanded', open ? 'true' : 'false');
			};
			head.addEventListener('click', function () { set(!box.classList.contains('is-open')); });
			head.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); set(!box.classList.contains('is-open')); } });
			if (sw) { sw.addEventListener('click', function () { setTimeout(sync, 0); }); }
			box.addEventListener('invalid', function () { set(true); }, true);
			sync();
			set(false);
		});
		/* The options search opens the card that holds a match. */
		var search = document.getElementById('tc_options_search_val');
		if (search) {
			search.addEventListener('input', function () {
				var q = search.value.trim().toLowerCase();
				boxes.forEach(function (box) {
					if (q.length > 1 && box.textContent.toLowerCase().indexOf(q) > -1) { box.classList.add('is-open'); }
				});
			});
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { setTimeout(run, 0); }
})();

/**
 * Tickera tables with separate "Edit" / "Delete" columns (API keys, discount codes...):
 * merge them into one actions column on the right, confirm deletes, and add a copy
 * button to API key cells.
 */
(function () {
	'use strict';
	function idx(ths, id) { for (var i = 0; i < ths.length; i++) { if (ths[i].id === id) { return i; } } return -1; }
	function run() {
		document.querySelectorAll('.tc_wrap table.shadow-table, .tc_wrap table.widefat').forEach(function (table) {
			if (table.closest('.tc_forms_wrap') || table.getAttribute('data-tc26-merged')) { return; }
			var ths = table.querySelectorAll('thead tr > *');
			var e = idx(ths, 'edit'), d = idx(ths, 'delete'), k = idx(ths, 'api_key');
			if (e < 0 || d < 0) { return; }
			table.setAttribute('data-tc26-merged', '1');
			ths[e].textContent = '';
			ths[e].classList.add('tc26-col-actions');
			ths[d].parentNode.removeChild(ths[d]);
			table.querySelectorAll('tbody tr').forEach(function (tr) {
				var cells = tr.children;
				if (cells.length <= Math.max(e, d)) { return; }
				var ec = cells[e], dc = cells[d];
				ec.classList.add('tc26-col-actions');
				var ea = ec.querySelector('a'), da = dc.querySelector('a');
				if (ea) { ea.classList.add('tc26-act'); }
				if (da) { da.classList.add('tc26-act', 'tc26-del'); ec.appendChild(da); }
				dc.parentNode.removeChild(dc);
				if (k > -1 && cells[k] && !cells[k].querySelector('.tc26-copy')) {
					var code = cells[k].textContent.trim();
					if (code) {
						cells[k].innerHTML = '';
						var b = document.createElement('button');
						b.type = 'button';
						b.className = 'tc26-copy';
						b.title = 'Copy';
						b.setAttribute('aria-label', 'Copy API key ' + code);
						b.innerHTML = '<code></code><span aria-hidden="true"></span>';
						b.querySelector('code').textContent = code;
						b.addEventListener('click', function () {
							var done = function () { b.classList.add('ok'); setTimeout(function () { b.classList.remove('ok'); }, 1400); };
							if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(code).then(done); }
							else { var ta = document.createElement('textarea'); ta.value = code; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); done(); } catch (x) {} ta.remove(); }
						});
						cells[k].appendChild(b);
					}
				}
			});
			/* API keys: the username goes under the key title instead of its own column. */
			var hs = table.querySelectorAll('thead tr > *');
			var u = idx(hs, 'api_username'), tt = idx(hs, 'api_key_name');
			if (u > -1 && tt > -1) {
				hs[u].parentNode.removeChild(hs[u]);
				table.querySelectorAll('tbody tr').forEach(function (tr) {
					var c = tr.children;
					if (c.length <= Math.max(u, tt)) { return; }
					var who = c[u].textContent.trim();
					if (who) { var sm = document.createElement('small'); sm.className = 'tc26-under'; sm.textContent = who; c[tt].appendChild(sm); }
					c[u].parentNode.removeChild(c[u]);
				});
			}
			table.addEventListener('click', function (ev) {
				var a = ev.target.closest('a.tc26-del');
				if (a && !window.confirm('Delete this item? This cannot be undone.')) { ev.preventDefault(); }
			});
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/* Legacy tc_wrap screens (Barcode Reader, ...): page title when the screen has none. */
(function () {
	function run() {
		var w = document.querySelector('#wpbody-content > .wrap.tc_wrap');
		/* Screens that draw their own header (tc26-tool) skip this. */
		if (w && !document.body.classList.contains('tc26-tool') && !w.querySelector(':scope > h1, :scope > h2')) {
			var cur = document.querySelector('#adminmenu .wp-submenu li.current a');
			if (cur) {
				var h = document.createElement('h1');
				h.className = 'tc26-page-title';
				h.textContent = cur.textContent.trim();
				w.insertBefore(h, w.firstChild);
			}
		}

	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();


/* Page header in the tickera.com style (eyebrow, title with an italic word, one line
 * of description, primary action on the right) for screens that describe themselves
 * through PHP (core) or the `tickera_admin_2026_page_head` filter (add-ons). */
(function () {
	var H = window.tc26Head;
	if (!H || !H.title) { return; }
	var PLUS = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>';
	var BACK = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>';
	function run() {
		if (document.body.classList.contains('tc26-settings')) { return; }
		var wrap = document.querySelector('#wpbody-content > .wrap');
		if (!wrap || wrap.dataset.tc26Head) { return; }
		wrap.dataset.tc26Head = '1';
		document.body.classList.add('tc26-has-head');
		var old = wrap.querySelector(':scope > h1, :scope > h2');
		var head = document.createElement('header');
		head.className = 'tc26-ph';
		var main = document.createElement('div');
		main.className = 'tc26-ph-main';
		if (H.eyebrow) {
			var eb = document.createElement('div');
			eb.className = 'tc26-ph-eyebrow';
			eb.innerHTML = '<span class="line" aria-hidden="true"></span><span></span>';
			eb.lastChild.textContent = H.eyebrow;
			main.appendChild(eb);
		}
		var h1 = document.createElement('h1');
		h1.className = 'tc26-ph-title';
		h1.textContent = H.title + (H.em && !/-$/.test(H.title) ? ' ' : '');
		if (H.em) { var em = document.createElement('em'); em.textContent = H.em; h1.appendChild(em); }
		main.appendChild(h1);
		if (H.desc) { var p = document.createElement('p'); p.className = 'tc26-ph-desc'; p.textContent = H.desc; main.appendChild(p); }
		head.appendChild(main);
		var side = document.createElement('div');
		side.className = 'tc26-ph-side';
		wrap.querySelectorAll(':scope > .page-title-action, :scope > a.add-new-h2, :scope > h1 > a.add-new-h2, :scope > h2 > a.add-new-h2, :scope > h1 > .page-title-action, :scope > h2 > .page-title-action').forEach(function (a) {
			a.classList.add('tc26-ph-btn');
			/* "Add / New / Create" get a plus; anything else (Back...) is a quieter link-button. */
			var adds = /add|new|create/i.test(a.textContent) || /post-new\.php|action=add/i.test(a.getAttribute('href') || '');
			if (!adds) {
				a.classList.add('is-secondary');
				if (!a.querySelector('svg')) { a.insertAdjacentHTML('afterbegin', BACK); }
			} else if (!a.querySelector('svg')) { a.insertAdjacentHTML('afterbegin', PLUS); }
			side.appendChild(a);
		});
		if (side.children.length) { head.appendChild(side); }
		if (old) { wrap.insertBefore(head, old); old.classList.add('tc26-hidden'); old.setAttribute('aria-hidden', 'true'); }
		else { wrap.insertBefore(head, wrap.firstChild); }
		/* Notices go under the header. */
		var end = wrap.querySelector(':scope > hr.wp-header-end');
		if (end) { wrap.insertBefore(end, head.nextSibling); }
		/* WordPress moves notices next to the first heading, which can now be ours. */
		var tidy = function () {
			var found = head.querySelectorAll('.notice, .updated, div.error, .fs-notice');
			if (!found.length) { return; }
			var frag = document.createDocumentFragment();
			found.forEach(function (n) { frag.appendChild(n); });
			wrap.insertBefore(frag, (end && end.parentNode === wrap) ? end.nextSibling : head.nextSibling);
		};
		if (window.jQuery) { window.jQuery(function () { setTimeout(tidy, 0); }); }
		window.addEventListener('load', tidy);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/* Page-level legacy lists (Ticket Templates, Custom Forms...): one card with the count and
 * search on top, the table, then paging; names link to their editor; raw dates read as dates. */
(function () {
	var SEARCH = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4.5 4.5"/></svg>';
	function run() {
		var wrap = document.querySelector('#wpbody-content > .wrap.tc_wrap');
		if (!wrap || wrap.dataset.tc26List) { return; }
		var table = wrap.querySelector(':scope > table.shadow-table');
		if (!table) { return; }
		wrap.dataset.tc26List = '1';
		var navs = wrap.querySelectorAll(':scope > .tablenav');
		var topNav = null, bottomNav = null;
		navs.forEach(function (n) {
			if (n.compareDocumentPosition(table) & Node.DOCUMENT_POSITION_FOLLOWING) { topNav = topNav || n; } else { bottomNav = n; }
		});
		var card = document.createElement('div');
		card.className = 'tc26-lc';
		var head = document.createElement('div');
		head.className = 'tc26-lc-head';
		var count = document.createElement('div');
		count.className = 'tc26-lc-count';
		var num = bottomNav && bottomNav.querySelector('.displaying-num');
		/* "12 Templates" -> "Templates" with the number in a pill (reads right for 1 too). */
		var nm = num ? num.textContent.trim().match(/^([\d.,\s]+)\s*(.*)$/) : null;
		if (nm) { count.appendChild(document.createElement('span')).textContent = nm[2]; count.appendChild(document.createElement('b')).textContent = nm[1].trim(); }
		else if (num) { count.textContent = num.textContent.trim(); }
		head.appendChild(count);
		var form = topNav && topNav.querySelector('form.search-form');
		if (form) {
			var q = form.querySelector('input[name="s"]:not([type="hidden"])');
			var b = form.querySelector('input[type="submit"]');
			var lab = form.querySelector('label.screen-reader-text');
			if (q) {
				var w = document.createElement('label');
				w.className = 'tc26-lc-search';
				w.innerHTML = SEARCH;
				q.parentNode.insertBefore(w, q);
				w.appendChild(q);
				var ph = lab ? lab.textContent.replace(/\s*:\s*$/, '').trim() : '';
				if (ph) { q.placeholder = ph; q.setAttribute('aria-label', ph); }
			}
			if (b && window.tc26Head && window.tc26Head.search) { b.value = window.tc26Head.search; }
			head.appendChild(form);
		}
		card.appendChild(head);
		wrap.insertBefore(card, table);
		card.appendChild(table);
		if (topNav && !topNav.querySelector('input, select, a')) { topNav.remove(); }
		if (bottomNav) {
			var links = bottomNav.querySelector('.pagination-links');
			if (links && links.textContent.trim()) { bottomNav.classList.add('tc26-lc-pager'); card.appendChild(bottomNav); }
			else { bottomNav.classList.add('tc26-hidden'); }
		}
		/* Upsell line under the card, quietly. */
		wrap.querySelectorAll(':scope > p > a.tc_link').forEach(function (a) { a.parentNode.classList.add('tc26-lc-note'); wrap.appendChild(a.parentNode); });

		var ths = table.querySelectorAll('thead th');
		var col = function (id) { for (var i = 0; i < ths.length; i++) { if (ths[i].id === id) { return i; } } return -1; };
		var ti = col('post_title'), di = col('post_date');
		if (ths[0] && ths[0].id === 'ID') { card.classList.add('tc26-lc-has-id'); }
		var rows = table.querySelectorAll('tbody tr');
		rows.forEach(function (tr) {
			var cells = tr.children;
			var edit = tr.querySelector('a.templates_edit_link:not(.tc_delete_link)');
			if (ti > -1 && cells[ti] && edit && !cells[ti].querySelector('a')) {
				var a = document.createElement('a');
				a.className = 'row-title tc26-lc-name';
				a.href = edit.href;
				a.textContent = cells[ti].textContent.trim();
				cells[ti].textContent = '';
				cells[ti].appendChild(a);
			}
			if (di > -1 && cells[di]) {
				var raw = cells[di].textContent.trim();
				var m = raw.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
				if (m) {
					var d = new Date(+m[1], +m[2] - 1, +m[3], +m[4], +m[5]);
					cells[di].textContent = d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
					cells[di].title = raw;
					cells[di].classList.add('tc26-lc-date');
				}
			}
		});
		if (!rows.length || (rows.length === 1 && rows[0].children.length === 1)) { card.classList.add('is-empty'); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();

/* Add-Ons: filter (All / Active / Not installed) and search above the grid. */
(function () {
	function run() {
		var list = document.querySelector('#fs_addons .fs-cards-list');
		if (!list || list.dataset.tc26f) { return; }
		var cards = Array.prototype.slice.call(list.querySelectorAll('.fs-card.fs-addon')).filter(function (c) { return c.style.display !== 'none'; });
		if (cards.length < 6) { return; }
		list.dataset.tc26f = '1';
		var I = (window.tc26Head && window.tc26Head.i18n) || {};
		var t = function (k, d) { return I[k] || d; };
		var stateOf = function (c) {
			var b = c.querySelector('.fs-badge');
			if (!b || !b.textContent.trim()) { return 'available'; }
			return c.querySelector('.fs-cta a[href*="action=activate"]') ? 'inactive' : 'active';
		};
		var n = { all: cards.length, active: 0, inactive: 0, available: 0 };
		cards.forEach(function (c) { n[stateOf(c)]++; });
		var bar = document.createElement('div');
		bar.className = 'tc26-af';
		var seg = document.createElement('div');
		seg.className = 'tc26-af-seg';
		seg.setAttribute('role', 'group');
		seg.setAttribute('aria-label', t('filter', 'Show add-ons'));
		var cur = 'all';
		['all', 'active', 'inactive', 'available'].forEach(function (k) {
			if (k !== 'all' && !n[k]) { return; }
			var b = document.createElement('button');
			b.type = 'button';
			b.dataset.k = k;
			b.setAttribute('aria-pressed', k === cur ? 'true' : 'false');
			b.innerHTML = '<span></span><b></b>';
			b.firstChild.textContent = t(k, k);
			b.lastChild.textContent = n[k];
			seg.appendChild(b);
		});
		var s = document.createElement('label');
		s.className = 'tc26-af-search';
		s.innerHTML = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.5 16.5 4.5 4.5"/></svg><input type="search" autocomplete="off">';
		var q = s.querySelector('input');
		q.placeholder = t('findAddon', 'Find an add-on');
		q.setAttribute('aria-label', q.placeholder);
		bar.appendChild(seg);
		bar.appendChild(s);
		var empty = document.createElement('p');
		empty.className = 'tc26-af-empty';
		empty.hidden = true;
		list.parentNode.insertBefore(bar, list);
		list.parentNode.insertBefore(empty, list.nextSibling);
		var apply = function () {
			var term = q.value.trim().toLowerCase(), shown = 0;
			cards.forEach(function (c) {
				var ok = (cur === 'all' || stateOf(c) === cur) && (!term || c.textContent.toLowerCase().indexOf(term) !== -1);
				c.classList.toggle('tc26-hidden', !ok);
				if (ok) { shown++; }
			});
			empty.hidden = shown > 0;
			empty.textContent = term ? t('noAddon', 'No add-on matches "%s".').replace('%s', q.value.trim()) : '';
		};
		seg.addEventListener('click', function (e) {
			var b = e.target.closest('button[data-k]');
			if (!b) { return; }
			cur = b.dataset.k;
			seg.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
			apply();
		});
		q.addEventListener('input', apply);
		/* The bundle banner already says this; drop the duplicate Freemius note. */
		if (document.querySelector('.tc-bundle-cta')) {
			document.querySelectorAll('#wpbody-content > .wrap > .updated').forEach(function (u) { if (/bundle/i.test(u.textContent)) { u.classList.add('tc26-hidden'); } });
		}
	}
	/* The grid is reshaped on load by the code at the top of this file. */
	if (document.readyState === 'complete') { setTimeout(run, 0); } else { window.addEventListener('load', function () { setTimeout(run, 50); }); }
})();

/* Empty list tables: a real empty state (what this is, what to do, the main action)
 * instead of one grey line between two table headers. Filtered or searched lists
 * that come back empty keep their filters and only get the calmer message. */
(function () {
	function run() {
		var cell = document.querySelector('.wp-list-table tbody tr.no-items td');
		if (!cell || cell.dataset.tc26) { return; }
		cell.dataset.tc26 = '1';
		var H = window.tc26Head || {};
		var params = new URLSearchParams(location.search);
		['post_type', 'taxonomy', 'page', 'paged', 'orderby', 'order'].forEach(function (k) { params.delete(k); });
		var filtered = Array.from(params.keys()).length > 0;
		var box = document.createElement('div');
		box.className = 'tc26-empty';
		box.innerHTML = '<span class="tc26-empty-ico" aria-hidden="true"></span><strong></strong>';
		box.querySelector('strong').textContent = cell.textContent.trim();
		if (!filtered && H.empty) { box.appendChild(document.createElement('p')).textContent = H.empty; }
		var btn = !filtered && document.querySelector('.tc26-ph-side a.tc26-ph-btn');
		if (btn) { var c = btn.cloneNode(true); c.classList.add('tc26-empty-btn'); box.appendChild(c); }
		cell.textContent = '';
		cell.appendChild(box);
		cell.classList.add('tc26-empty-cell');
		if (!filtered) {
			document.body.classList.add('tc26-list-empty');
			/* The list is empty but other views still hold items (e.g. Trash (1) after the last
			 * event was trashed): keep the views bar, it is the only way to reach them. */
			var views = document.querySelector('#wpbody-content .subsubsub');
			if (views && views.querySelector('li:not(.all):not(.mine) a')) { document.body.classList.add('tc26-list-has-views'); }
		}
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { setTimeout(run, 0); }); } else { setTimeout(run, 0); }
})();

/* A views bar whose every link is hidden only leaves a stray dot behind. */
(function () {
	function run() {
		document.querySelectorAll('#wpbody-content .subsubsub').forEach(function (u) {
			var any = Array.prototype.some.call(u.querySelectorAll('li'), function (li) { return getComputedStyle(li).display !== 'none'; });
			if (!any) { u.classList.add('tc26-hidden'); }
		});
	}
	window.addEventListener('load', run);
})();

/* List search fields say what they search ("Search events") instead of being blank. */
(function () {
	function run() {
		document.querySelectorAll('#wpbody-content p.search-box').forEach(function (p) {
			var q = p.querySelector('input[type="search"], input[type="text"][name="s"]');
			var lab = p.querySelector('label.screen-reader-text');
			if (!q || q.placeholder || !lab) { return; }
			q.placeholder = lab.textContent.replace(/\s*:\s*$/, '').trim();
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();


/**
 * Delete confirmation in the 2026 style. Replaces the browser's own "Please confirm..." box
 * for every Tickera "Delete" link (.tc_delete_link) and for bulk delete of API keys. Runs
 * before Tickera's own handler (capture phase), so that one is not reached.
 */
(function () {
	'use strict';

	var L = window.tc26Confirm;
	if (!L) { return; }

	function modal(text, onOk) {
		var back = document.createElement('div');
		back.className = 'tc26-confirm';
		back.innerHTML = '<div class="tc26-confirm-box" role="alertdialog" aria-modal="true" aria-labelledby="tc26-confirm-t" aria-describedby="tc26-confirm-d">' +
			'<div class="tc26-confirm-ico" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/></svg></div>' +
			'<h2 id="tc26-confirm-t"></h2><p id="tc26-confirm-d"></p>' +
			'<div class="tc26-confirm-actions"><button type="button" class="tc26-confirm-cancel"></button><button type="button" class="tc26-confirm-ok"></button></div></div>';
		back.querySelector('h2').textContent = L.title;
		back.querySelector('p').textContent = text;
		var cancel = back.querySelector('.tc26-confirm-cancel');
		var ok = back.querySelector('.tc26-confirm-ok');
		cancel.textContent = L.cancel;
		ok.textContent = L['delete'];
		var before = document.activeElement;
		function close() {
			document.removeEventListener('keydown', key, true);
			back.remove();
			if (before && before.focus) { before.focus(); }
		}
		function key(e) {
			if ('Escape' === e.key) { e.preventDefault(); close(); }
			if ('Tab' === e.key) {
				// Keep the focus inside the box.
				e.preventDefault();
				(document.activeElement === ok ? cancel : ok).focus();
			}
		}
		cancel.addEventListener('click', close);
		back.addEventListener('mousedown', function (e) { if (e.target === back) { close(); } });
		ok.addEventListener('click', function () {
			ok.disabled = true;
			cancel.disabled = true;
			onOk();
		});
		document.addEventListener('keydown', key, true);
		document.body.appendChild(back);
		cancel.focus();
	}

	/* First line of a cell (a title cell can show the user under the title). */
	function firstLine(el) {
		var lines = (el.innerText || el.textContent || '').split(/\n+/);
		for (var i = 0; i < lines.length; i++) {
			var t = lines[i].replace(/\s+/g, ' ').trim();
			if (t) { return t; }
		}
		return '';
	}

	/* What is being deleted: the "title"/"name" cell of the row, else its first text cell. */
	function nameOf(link) {
		var tr = link.closest('tr');
		if (!tr) { return ''; }
		var table = tr.closest('table');
		var heads = table ? table.querySelectorAll('thead th, thead td') : [];
		var cells = tr.children;
		for (var i = 0; i < heads.length && i < cells.length; i++) {
			if (/title|name/i.test(heads[i].textContent || '') && /\S/.test(cells[i].textContent || '')) {
				return firstLine(cells[i].querySelector('a, strong, b') || cells[i]);
			}
		}
		for (var j = 0; j < cells.length; j++) {
			var t = firstLine(cells[j]);
			if (t && !cells[j].querySelector('input[type=checkbox]') && !/^(edit|delete|-)$/i.test(t)) { return t; }
		}
		return '';
	}

	function fmt(s, v) { return String(s).replace('%s', v).replace('%d', v); }

	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('a.tc_delete_link') : null;
		if (!a || 0 !== e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
		e.preventDefault();
		e.stopImmediatePropagation();
		var name = nameOf(a);
		var api = /[?&]tab=api(&|$)/.test(a.getAttribute('href') || '');
		var text = name ? fmt(api ? L.apiKey : L.named, name) : L.plain;
		modal(text, function () { window.location.href = a.href; });
	}, true);

	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!f || 'tc-api-keys-bulk-form' !== f.id || f.getAttribute('data-tc26-ok')) { return; }
		var action = f.querySelector('#tc-api-keys-bulk-action, [name="bulk_action"]');
		var n = document.querySelectorAll('.tc-api-key-select:checked').length;
		if (!action || 'delete' !== action.value || !n) { return; }
		e.preventDefault();
		e.stopImmediatePropagation();
		var one = document.querySelector('.tc-api-key-select:checked');
		var text = 1 === n ? fmt(L.apiKey, nameOf(one) || '#' + one.value) : fmt(L.apiKeys, n);
		modal(text, function () {
			f.setAttribute('data-tc26-ok', '1');
			HTMLFormElement.prototype.submit.call(f);
		});
	}, true);
}());
