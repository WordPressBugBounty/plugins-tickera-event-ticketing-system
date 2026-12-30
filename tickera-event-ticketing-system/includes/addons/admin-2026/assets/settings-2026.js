/**
 * Tickera 2026 - Settings screen.
 * Builds the new shell around Tickera's (and add-ons') settings markup without
 * touching their forms: page header, grouped navigation with icons, help text
 * in place of "?" tooltips, a save bar that knows about unsaved changes, and a
 * list + editor layout for the E-mail tab. Every field stays in its form, so
 * saving, conditional fields and add-on hooks work as before.
 */
(function () {
	'use strict';
	var L = window.tc26Settings || {};
	var T = L.i18n || {};
	var t = function (k, d) { return T[k] || d; };

	/* Groups are core's; which tab goes where (and its icon and description) comes from
	 * `tickera_settings_menu_meta`: core describes its own tabs, each add-on its own.
	 * A tab nobody describes gets the generic add-on icon in the "Add-ons" group. */
	var GROUPS = [
		{ id: 'store', label: t('gStore', 'Store') },
		{ id: 'sell', label: t('gSell', 'Selling') },
		{ id: 'checkin', label: t('gCheckin', 'Check-in') },
		{ id: 'connect', label: t('gConnect', 'Integrations') },
		{ id: 'addons', label: t('gAddons', 'Add-ons') },
		{ id: 'tools', label: t('gTools', 'Tools') }
	];
	var META = L.meta || {};
	var DEFAULT_ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4h4v3a2 2 0 1 0 4 0V4h2v6h-3a2 2 0 1 0 0 4h3v6h-6v-3a2 2 0 1 0-4 0v3H4v-6h3a2 2 0 1 0 0-4H4V4z"/></svg>';
	function metaOf(k) { return META[k] || {}; }
	function iconOf(k) { var i = metaOf(k).icon; return (typeof i === 'string' && /^\s*<svg[\s>]/i.test(i)) ? i : DEFAULT_ICON; }
	function groupOf(k) { var g = metaOf(k).group; return GROUPS.some(function (x) { return x.id === g; }) ? g : 'addons'; }

	/* In a horizontally scrolling strip (small screens), bring the active item into view
	 * without moving the page. */
	function centerX(strip, item) {
		if (!strip || !item || strip.scrollWidth <= strip.clientWidth + 2) { return; }
		strip.scrollLeft = item.offsetLeft - (strip.clientWidth - item.offsetWidth) / 2;
	}

	function el(tag, cls, html) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (html != null) { e.innerHTML = html; } return e; }
	function tabKey(a) { try { return new URL(a.href, location.href).searchParams.get('tab') || ''; } catch (e) { return ''; } }

	function buildNav(wrap, links, current) {
		var byKey = {};
		links.forEach(function (a) { byKey[tabKey(a)] = a; });
		var used = {};
		var nav = el('nav', 'tc26-snav');
		nav.setAttribute('aria-label', t('nav', 'Settings sections'));
		/* Small screens: the whole list folds into one "current section" button. */
		var menu = el('div', 'tc26-snav-menu');
		menu.id = 'tc26-snav-menu';
		var cur = byKey[current] || links[0];
		var tog = el('button', 'tc26-snav-toggle');
		tog.type = 'button';
		tog.setAttribute('aria-expanded', 'false');
		tog.setAttribute('aria-controls', menu.id);
		tog.innerHTML = '<span class="tc26-snav-ico">' + iconOf(current) + '</span><span class="tc26-snav-txt"></span><span class="tc26-snav-chev" aria-hidden="true"></span>';
		tog.querySelector('.tc26-snav-txt').textContent = cur ? cur.textContent.trim() : '';
		nav.appendChild(tog);
		nav.appendChild(menu);
		var setOpen = function (open) { nav.classList.toggle('is-open', open); tog.setAttribute('aria-expanded', open ? 'true' : 'false'); };
		tog.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
		document.addEventListener('click', function (e) { if (!nav.contains(e.target)) { setOpen(false); } });
		nav.addEventListener('keydown', function (e) { if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); tog.focus(); } });
		var keys = links.map(tabKey);
		var groups = GROUPS.map(function (g) { return { label: g.label, keys: keys.filter(function (k) { return groupOf(k) === g.id; }) }; });
		groups.forEach(function (g) {
			if (!g.keys.length) { return; }
			var sec = el('div', 'tc26-snav-group');
			sec.appendChild(el('div', 'tc26-snav-label', '')).textContent = g.label;
			var ul = el('ul');
			g.keys.forEach(function (k) {
				if (used[k]) { return; }
				used[k] = 1;
				var src = byKey[k];
				var li = el('li');
				var a = el('a', 'tc26-snav-item' + (k === current ? ' is-active' : ''));
				a.href = src.href;
				if (k === current) { a.setAttribute('aria-current', 'page'); }
				a.innerHTML = '<span class="tc26-snav-ico">' + iconOf(k) + '</span><span class="tc26-snav-txt"></span>';
				a.querySelector('.tc26-snav-txt').textContent = src.textContent.trim();
				li.appendChild(a);
				ul.appendChild(li);
			});
			sec.appendChild(ul);
			menu.appendChild(sec);
		});
		return nav;
	}

	function buildHeader(wrap, label, key) {
		var h2 = wrap.querySelector(':scope > h2');
		var head = el('header', 'tc26-sh');
		var main = el('div', 'tc26-sh-main');
		var eb = el('div', 'tc26-eyebrow', '<span class="line" aria-hidden="true"></span><span></span>');
		eb.lastChild.textContent = t('settings', 'Settings');
		var h1 = el('h1', 'tc26-sh-title');
		h1.textContent = label + ' ';
		var em = el('em');
		em.textContent = t('settingsWord', 'settings');
		h1.appendChild(em);
		main.appendChild(eb);
		main.appendChild(h1);
		if (metaOf(key).desc) { var p = el('p', 'tc26-sh-sub'); p.textContent = metaOf(key).desc; main.appendChild(p); }
		head.appendChild(main);
		var search = h2 && h2.querySelector('.tc_options_search');
		if (search) { var side = el('div', 'tc26-sh-side'); side.appendChild(search); head.appendChild(side); }
		if (h2) { h2.classList.add('tc26-hidden'); h2.parentNode.insertBefore(head, h2); }
		else { wrap.insertBefore(head, wrap.firstChild); }
	}

	/* Tooltip text sometimes carries a little markup (<strong>, <br>, links): keep
	 * those few tags, turn everything else into plain text. */
	function safeHtml(target, html) {
		var tpl = document.createElement('template');
		tpl.innerHTML = html;
		var ok = { STRONG: 1, B: 1, EM: 1, I: 1, BR: 1, A: 1, CODE: 1 };
		var walk = function (src, dst) {
			Array.prototype.forEach.call(src.childNodes, function (n) {
				if (n.nodeType === 3) { dst.appendChild(document.createTextNode(n.nodeValue)); return; }
				if (n.nodeType !== 1) { return; }
				if (!ok[n.tagName]) { walk(n, dst); return; }
				var c = document.createElement(n.tagName.toLowerCase());
				if (n.tagName === 'A') {
					var href = n.getAttribute('href') || '';
					if (/^(https?:|\/|#)/i.test(href)) { c.setAttribute('href', href); }
					c.setAttribute('target', '_blank');
					c.setAttribute('rel', 'noopener');
				}
				walk(n, c);
				dst.appendChild(c);
			});
		};
		walk(tpl.content, target);
	}

	/* Payment gateway cards: images that are not the usual logo sprite are shown whole. */
	function gatewayLogos(scope) {
		scope.querySelectorAll('#tc_gateways .check-image img').forEach(function (img) {
			var mark = function () {
				var w = img.naturalWidth, h = img.naturalHeight;
				if (w && h && !(w === 150 && (h === 371 || h === 185))) { img.parentNode.classList.add('is-plain'); }
			};
			if (img.complete) { mark(); } else { img.addEventListener('load', mark); }
		});
	}

	/* "?" tooltips become a visible line of help under the label. */
	function helpText(scope) {
		/* On/off rows: the explanation sits under the label, the switch alone at the end of the row. */
		scope.querySelectorAll('.form-table td > .tc26-switch').forEach(function (sw) {
			var td = sw.parentNode, th = td.parentNode.querySelector(':scope > th');
			if (!th) { return; }
			/* Also inside the fieldset that payment gateway settings wrap their fields in. */
			td.querySelectorAll(':scope > .description, :scope > p.description, :scope > span.description, :scope > fieldset > .description').forEach(function (d) {
				/* An empty description (some Yes/No fields print one) must not stand in for the "?" help below. */
				if (!d.textContent.trim() && !d.querySelector('img, a')) { d.remove(); return; }
				var p = el('p', 'tc26-help');
				while (d.firstChild) { p.appendChild(d.firstChild); }
				th.appendChild(p);
				d.remove();
			});
		});
		scope.querySelectorAll('a.tc_tooltip[title], span.tc_tooltip[title]').forEach(function (tip) {
			var text = (tip.getAttribute('title') || '').trim();
			if (!text) { return; }
			var cell = tip.closest('th, td') || tip.parentNode;
			var had = cell.querySelector(':scope > .tc26-help');
			if (had && had.textContent.trim()) { tip.remove(); return; }
			if (had) { had.remove(); }
			/* Same text already shown as a description in this row: don't say it twice. */
			var row = tip.closest('tr');
			var norm = function (x) { return x.replace(/\s+/g, ' ').trim().toLowerCase(); };
			if (row && Array.prototype.some.call(row.querySelectorAll('.description'), function (d) { return norm(d.textContent) === norm(text.replace(/<[^>]+>/g, '')); })) { tip.remove(); return; }
			var p = el('p', 'tc26-help');
			safeHtml(p, text);
			cell.appendChild(p);
			tip.remove();
		});
	}

	function saveBar(wrap) {
		var sub = Array.prototype.slice.call(wrap.querySelectorAll('.tc_wrap form p.submit')).filter(function (p) { return !p.closest('.postbox'); }).pop();
		if (!sub) { return; }
		var form = sub.closest('form');
		var bar = el('div', 'tc26-savebar');
		var st = el('span', 'tc26-savebar-state');
		st.setAttribute('aria-live', 'polite');
		var discard = el('button', 'tc26-savebar-discard');
		discard.type = 'button';
		discard.textContent = t('discard', 'Discard');
		discard.addEventListener('click', function () { dirty = false; location.reload(); });
		sub.parentNode.insertBefore(bar, sub);
		bar.appendChild(st);
		bar.appendChild(discard);
		bar.appendChild(sub);
		var dirty = false;
		var mark = function (e) {
			if (dirty || (e && e.target && e.target.id === 'tc_options_search_val')) { return; }
			dirty = true;
			bar.classList.add('is-dirty');
			st.textContent = t('unsaved', 'Unsaved changes');
		};
		form.addEventListener('input', mark);
		form.addEventListener('change', mark);
		form.addEventListener('click', function (e) { if (e.target.closest('.tc26-switch')) { mark(); } });
		if (window.jQuery) { window.jQuery(document).on('tinymce-editor-init', function (ev, ed) { ed.on('change input', function () { if (form.contains(ed.getElement())) { mark(); } }); }); }
		form.addEventListener('submit', function () { dirty = false; });
		window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	}

	/* E-mail tab: list of messages on the left, the selected message on the right. */
	function emailLayout(wrap) {
		var holder = wrap.querySelector('.tc_wrap #poststuff') || wrap.querySelector('.tc_wrap');
		var boxes = Array.prototype.slice.call(holder.querySelectorAll('.postbox'));
		if (boxes.length < 3) { return; }
		var first = boxes[0];
		var md = el('div', 'tc26-md');
		var grid = el('div', 'tc26-md-grid');
		var side = el('div', 'tc26-md-side');
		var mtog = el('button', 'tc26-md-toggle');
		mtog.type = 'button';
		mtog.setAttribute('aria-expanded', 'false');
		mtog.innerHTML = '<span class="tc26-md-name"></span><span class="tc26-md-state"></span><span class="tc26-snav-chev" aria-hidden="true"></span>';
		var list = el('div', 'tc26-md-list');
		list.id = 'tc26-md-list';
		mtog.setAttribute('aria-controls', list.id);
		list.setAttribute('role', 'tablist');
		list.setAttribute('aria-orientation', 'vertical');
		var pane = el('div', 'tc26-md-pane');
		first.parentNode.insertBefore(md, first);
		md.appendChild(grid);
		grid.appendChild(side);
		side.appendChild(mtog);
		side.appendChild(list);
		grid.appendChild(pane);
		var setOpen = function (open) { side.classList.toggle('is-open', open); mtog.setAttribute('aria-expanded', open ? 'true' : 'false'); };
		mtog.addEventListener('click', function () { setOpen(!side.classList.contains('is-open')); });
		document.addEventListener('click', function (e) { if (!side.contains(e.target)) { setOpen(false); } });
		side.addEventListener('keydown', function (e) { if (e.key === 'Escape' && side.classList.contains('is-open')) { setOpen(false); mtog.focus(); } });
		var groups = [
			{ re: /^attendee/i, label: t('toAttendees', 'To attendees') },
			{ re: /^client|^buyer|^customer/i, label: t('toBuyers', 'To buyers') },
			{ re: /^admin/i, label: t('toYou', 'To you') }
		];
		var buckets = groups.map(function () { return []; });
		var other = [];
		var items = [];
		boxes.forEach(function (box, i) {
			var head = box.querySelector(':scope > h3, :scope > .hndle, :scope > .postbox-header');
			var title = head ? head.textContent.replace(/\s+/g, ' ').trim() : ('#' + (i + 1));
			var gi = -1;
			groups.forEach(function (g, j) { if (gi < 0 && g.re.test(title)) { gi = j; } });
			var item = { box: box, title: title, id: box.id || ('tc26-mail-' + i) };
			box.id = item.id;
			(gi > -1 ? buckets[gi] : other).push(item);
			items.push(item);
			pane.appendChild(box);
			box.classList.add('tc26-md-box');
			box.setAttribute('role', 'tabpanel');
		});
		var renderGroup = function (label, arr) {
			if (!arr.length) { return; }
			list.appendChild(el('div', 'tc26-md-label')).textContent = label;
			arr.forEach(function (it) {
				var b = el('button', 'tc26-md-item');
				b.type = 'button';
				b.setAttribute('role', 'tab');
				b.setAttribute('aria-controls', it.id);
				b.id = it.id + '-tab';
				var name = it.title.replace(/^(attendee|client|admin|buyer|customer)\s+/i, '');
				name = name.charAt(0).toUpperCase() + name.slice(1);
				b.innerHTML = '<span class="tc26-md-name"></span><span class="tc26-md-state"></span>';
				b.querySelector('.tc26-md-name').textContent = name;
				it.btn = b;
				it.sw = it.box.querySelector('.tc26-switch');
				list.appendChild(b);
				it.box.setAttribute('aria-labelledby', b.id);
			});
		};
		groups.forEach(function (g, j) { renderGroup(g.label, buckets[j]); });
		renderGroup(t('general', 'General'), other);
		var sync = function (it) {
			var st = it.btn.querySelector('.tc26-md-state');
			if (!it.sw) { st.textContent = ''; st.className = 'tc26-md-state'; return; }
			var on = it.sw.getAttribute('aria-checked') === 'true';
			st.textContent = on ? t('on', 'On') : t('off', 'Off');
			st.className = 'tc26-md-state ' + (on ? 'on' : 'off');
		};
		var show = function (it, focus) {
			items.forEach(function (x) {
				var sel = x === it;
				x.box.hidden = !sel;
				x.btn.classList.toggle('is-active', sel);
				x.btn.setAttribute('aria-selected', sel ? 'true' : 'false');
				x.btn.tabIndex = sel ? 0 : -1;
			});
			try { sessionStorage.setItem('tc26-mail', it.id); } catch (e) {}
			if (history.replaceState) { history.replaceState(null, '', '#mail=' + it.id); }
			window.dispatchEvent(new Event('resize'));
			mtog.querySelector('.tc26-md-name').textContent = it.title;
			var ms = mtog.querySelector('.tc26-md-state'), is = it.btn.querySelector('.tc26-md-state');
			ms.textContent = is.textContent;
			ms.className = is.className;
			if (side.classList.contains('is-open') && !focus) { setOpen(false); }
			if (focus) { it.btn.focus(); }
		};
		items.forEach(function (it) {
			sync(it);
			if (it.sw) { it.sw.addEventListener('click', function () { setTimeout(function () { sync(it); if (it.btn.classList.contains('is-active')) { var ms = mtog.querySelector('.tc26-md-state'), is = it.btn.querySelector('.tc26-md-state'); ms.textContent = is.textContent; ms.className = is.className; } }, 0); }); }
			it.btn.addEventListener('click', function () { show(it); });
			it.box.addEventListener('invalid', function () { show(it); }, true);
		});
		list.addEventListener('keydown', function (e) {
			var i = items.findIndex(function (x) { return x.btn === document.activeElement; });
			if (i < 0) { return; }
			var order = Array.prototype.slice.call(list.querySelectorAll('.tc26-md-item'));
			var pos = order.indexOf(items[i].btn);
			var next = null;
			if (e.key === 'ArrowDown') { next = order[Math.min(order.length - 1, pos + 1)]; }
			if (e.key === 'ArrowUp') { next = order[Math.max(0, pos - 1)]; }
			if (e.key === 'Home') { next = order[0]; }
			if (e.key === 'End') { next = order[order.length - 1]; }
			if (next) { e.preventDefault(); show(items.filter(function (x) { return x.btn === next; })[0], true); }
		});
		var want = (location.hash || '').replace(/^#(mail=)?/, '');
		try { want = want || sessionStorage.getItem('tc26-mail') || ''; } catch (e) {}
		var start = items.filter(function (x) { return x.id === want; })[0];
		if (!start) {
			var order = Array.prototype.slice.call(list.querySelectorAll('.tc26-md-item'));
			start = items.filter(function (x) { return x.btn === order[0]; })[0];
		}
		show(start);
		var search = document.getElementById('tc_options_search_val');
		if (search) {
			search.addEventListener('input', function () {
				var q = search.value.trim().toLowerCase();
				if (q.length < 2) { return; }
				var hit = items.filter(function (x) { return x.box.textContent.toLowerCase().indexOf(q) > -1; })[0];
				if (hit) { show(hit); }
			});
		}
	}

	/* API Access: a clear "connect the app" card (URL with copy, Add API key) above the keys list. */
	function apiLayout(wrap) {
		var actions = wrap.querySelector('.tc-api-actions .postbox');
		if (actions && !actions.dataset.tc26) {
			actions.dataset.tc26 = '1';
			actions.classList.add('tc26-api-connect');
			var add = actions.querySelector('#add_new_api_key');
			var link = actions.querySelector('td a[href]');
			var desc = actions.querySelector('td .description');
			var box = el('div', 'tc26-api-conn');
			var txt = el('div', 'tc26-api-conn-txt');
			var h = el('h3', 'tc26-api-conn-title');
			h.textContent = t('apiConnTitle', 'Connect the check-in app');
			txt.appendChild(h);
			var p = el('p', 'tc26-help');
			p.textContent = desc ? desc.textContent.trim() : '';
			if (link) {
				var url = link.getAttribute('href');
				var copy = el('button', 'tc26-copy tc26-copy-url');
				copy.type = 'button';
				copy.setAttribute('aria-label', t('copyUrl', 'Copy URL'));
				copy.innerHTML = '<code></code><span aria-hidden="true"></span>';
				copy.querySelector('code').textContent = url;
				copy.addEventListener('click', function () {
					var done = function () { copy.classList.add('ok'); setTimeout(function () { copy.classList.remove('ok'); }, 1400); };
					if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url).then(done); }
					else { var ta = document.createElement('textarea'); ta.value = url; document.body.appendChild(ta); ta.select(); try { document.execCommand('copy'); done(); } catch (e) {} ta.remove(); }
				});
				var lbl = el('div', 'tc26-api-conn-url');
				var l = el('span', 'tc26-api-conn-label');
				l.textContent = t('yourUrl', 'Your site URL');
				lbl.appendChild(l);
				lbl.appendChild(copy);
				txt.appendChild(lbl);
			}
			if (p.textContent) { txt.appendChild(p); }
			box.appendChild(txt);
			if (add) { add.value = t('addKey', 'Add API key'); box.appendChild(add); }
			var table = actions.querySelector('table');
			if (table) { table.classList.add('tc26-hidden'); }
			actions.insertBefore(box, actions.firstChild);
		}
		/* Keys list: blank event cells say what they mean, pagination looks like the rest. */
		var list = wrap.querySelector('.tc-api-keys table.widefat');
		if (list) {
			list.querySelectorAll('tbody tr').forEach(function (tr) {
				var c = tr.children[2];
				if (c && !c.textContent.trim()) { c.innerHTML = '<span class="tc26-muted">-</span>'; c.classList.add('tc26-empty-cell'); }
			});
		}
		var q = wrap.querySelector('.tc-api-keys form.search-form input[type="text"]');
		if (q && !q.placeholder) { q.placeholder = t('searchKeys', 'Search API keys'); q.setAttribute('aria-label', q.placeholder); }
		var qb = wrap.querySelector('.tc-api-keys form.search-form input[type="submit"]');
		if (qb) { qb.value = t('search', 'Search'); }
		wrap.querySelectorAll('.tc-api-keys .tablenav-pages').forEach(function (tp) { tp.closest('.tablenav').classList.add('tc26-pager'); });
	}

	function run() {
		var wrap = document.querySelector('.wrap.tc_outside_wrap');
		if (!wrap || wrap.dataset.tc26) { return; }
		wrap.dataset.tc26 = '1';
		var links = Array.prototype.slice.call(wrap.querySelectorAll('.nav-tab-wrapper a.nav-tab'));
		if (!links.length) { return; }
		var active = links.filter(function (a) { return a.classList.contains('nav-tab-active'); })[0] || links[0];
		var key = tabKey(active) || 'general';
		document.body.classList.add('tc26-settings-' + key.replace(/[^a-z0-9_-]/gi, ''));
		buildHeader(wrap, active.textContent.trim(), key);
		var oldNav = wrap.querySelector(':scope > .sticky-wrapper') || active.closest('.nav-tab-wrapper');
		var nav = buildNav(wrap, links, key);
		if (oldNav) { oldNav.classList.add('tc26-hidden'); oldNav.parentNode.insertBefore(nav, oldNav); }
		var content = wrap.querySelector(':scope > .tc_wrap') || wrap.querySelector('.tc_wrap');
		/* WordPress moves admin notices next to the first heading; keep them at the top of the content column. */
		var box = el('div', 'tc26-notices');
		var collect = function () {
			wrap.querySelectorAll('.tc26-sh .notice, .tc26-sh .updated, .tc26-sh .error, .tc26-sh .fs-notice, :scope > .notice, :scope > .updated, :scope > div.error, :scope > .fs-notice, :scope > #message').forEach(function (n) { box.appendChild(n); });
		};
		if (content) { content.insertBefore(box, content.firstChild); collect(); if (window.jQuery) { window.jQuery(collect); } window.addEventListener('load', collect); }
		if (content) {
			content.classList.add('tc26-scontent');
			helpText(content);
			gatewayLogos(content);
			/* System info style rows: label | help | value -> label with help under it | value. */
			content.querySelectorAll('.form-table > tbody > tr').forEach(function (tr) {
				var cells = tr.children;
				if (cells.length !== 3 || cells[1].tagName !== 'TD') { return; }
				var help = cells[1];
				if (help.textContent.trim() && !help.querySelector(':scope > .tc26-help')) { return; }
				if (help.querySelector('input, select, textarea, button')) { return; }
				Array.prototype.slice.call(help.querySelectorAll('.tc26-help')).forEach(function (h) { cells[0].appendChild(h); });
				help.remove();
				tr.classList.add('tc26-info-row');
			});
			/* A lone on/off checkbox reads better as a switch (except where it marks something for deletion). */
			if (key !== 'tickera_delete_info') {
				content.querySelectorAll('.form-table td').forEach(function (td) {
					if (td.querySelector('.tc26-switch')) { return; }
					var boxes = td.querySelectorAll('input[type="checkbox"]');
					if (boxes.length !== 1 || td.querySelector('input:not([type="checkbox"]):not([type="hidden"]), select, textarea')) { return; }
					var cb = boxes[0];
					if (/delete/i.test(cb.name || '')) { return; }
					var th = td.parentNode.querySelector(':scope > th');
					var btn = el('button', 'tc26-switch');
					btn.type = 'button';
					btn.setAttribute('role', 'switch');
					if (th) { btn.setAttribute('aria-label', th.textContent.replace(/\s+/g, ' ').trim()); }
					btn.innerHTML = '<span aria-hidden="true"></span>';
					var sync = function () { btn.setAttribute('aria-checked', cb.checked ? 'true' : 'false'); btn.disabled = cb.disabled; };
					btn.addEventListener('click', function () { cb.click(); sync(); });
					cb.addEventListener('change', sync);
					var lab = cb.closest('label');
					(lab && lab.parentNode === td ? lab : cb).classList.add('tc26-switch-src');
					td.insertBefore(btn, td.firstChild);
					sync();
					if (th) {
						/* Also inside the fieldset that payment gateway settings wrap their fields in. */
			td.querySelectorAll(':scope > .description, :scope > p.description, :scope > span.description, :scope > fieldset > .description').forEach(function (d) {
							var p = el('p', 'tc26-help');
							while (d.firstChild) { p.appendChild(d.firstChild); }
							th.appendChild(p);
							d.remove();
						});
					}
				});
			}
			/* Long lists of checkboxes (export columns...) flow in two columns. */
			content.querySelectorAll('.form-table td').forEach(function (td) {
				var box = td.querySelector(':scope > fieldset') || td;
				if (box.querySelectorAll(':scope > label > input[type="checkbox"], :scope > input[type="checkbox"]').length >= 4) { box.classList.add('tc26-checks'); }
			});
			/* Spacer rows with nothing in them only draw double lines. */
			content.querySelectorAll('.form-table > tbody > tr').forEach(function (tr) {
				if (!tr.textContent.trim() && !tr.querySelector('input:not([type="hidden"]), select, textarea, button, img, iframe, .wp-editor-wrap')) { tr.classList.add('tc26-empty-row'); }
			});
		}
		saveBar(wrap);
		if (key === 'email') { emailLayout(wrap); }
		if (key === 'api') { apiLayout(wrap); }
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
