/**
 * Tickera Attendees 2026: attendee detail drawer on the Attendees & Tickets list.
 */
(function () {
	'use strict';
	var stats = document.querySelector( '.tc26-att-stats' );
	var hend = document.querySelector( '.wp-header-end' );
	if ( stats && hend ) { hend.parentNode.insertBefore( stats, hend.nextSibling ); }
	var C = window.tcAttendees2026;
	if (!C) { return; }
	var T = C.i18n, drawer, body, current = 0;

	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function row(label, value) { return value ? '<dt>' + esc(label) + '</dt><dd>' + value + '</dd>' : ''; }

	function build() {
		drawer = document.createElement('div');
		drawer.className = 'tc26-drawer';
		drawer.setAttribute('role', 'dialog');
		drawer.setAttribute('aria-modal', 'true');
		drawer.innerHTML = '<div class="tc26-scrim" data-close></div><aside class="tc26-panel" tabindex="-1"><div class="tc26-body"></div></aside>';
		document.body.appendChild(drawer);
		body = drawer.querySelector('.tc26-body');
		drawer.addEventListener('click', function (e) {
			if (e.target.closest('[data-close]')) { close(); }
			var b = e.target.closest('[data-checkin]');
			if (b && !b.disabled) { checkin(b); }
			var c = e.target.closest('[data-copy]');
			if (c && navigator.clipboard) {
				navigator.clipboard.writeText(c.getAttribute('data-copy')).then(function () {
					c.classList.add('is-copied');
					c.setAttribute('title', T.copied || 'Copied');
					setTimeout(function () { c.classList.remove('is-copied'); c.setAttribute('title', T.copy || 'Copy'); }, 1400);
				});
			}
		});
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && drawer.classList.contains('on')) { close(); } });
	}

	function post(action, id) {
		var f = new FormData();
		f.append('action', action); f.append('nonce', C.nonce); f.append('id', id);
		return fetch(C.ajax, { method: 'POST', credentials: 'same-origin', body: f }).then(function (r) { return r.json(); });
	}

	var ICON = {
		cal: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>',
		pin: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
		check: '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
		dl: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v11"/><path d="m7 10 5 5 5-5"/><path d="M5 20h14"/></svg>',
		order: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>',
		edit: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m14 6 4 4"/></svg>'
	};

	function initials(name) {
		var p = String(name || '').trim().split(/\s+/);
		return ((p[0] || '').charAt(0) + (p.length > 1 ? p[p.length - 1].charAt(0) : '')).toUpperCase();
	}

	function render(d) {
		var o = d.order, h = '';
		var ins = d.history.filter(function (x) { return x.direction !== 'out' && /pass/i.test(x.status); });
		var inNow = d.checkins > 0;
		var last = ins.length ? ins[ins.length - 1].date : '';

		h += '<header class="tc26-h">' +
			'<span class="tc26-av tc26-av-lg" aria-hidden="true">' + esc(initials(d.name)) + '</span>' +
			'<div class="tc26-h-who"><h2>' + esc(d.name) + '</h2>' +
			(d.email ? '<p>' + esc(d.email) + '</p>' : '') + '</div>' +
			'<button type="button" class="tc26-x" data-close aria-label="' + esc(T.close) + '">×</button></header>';

		h += '<div class="tc26-state ' + (inNow ? 'in' : '') + '"><span aria-hidden="true"></span><b>' + esc(inNow ? T.checkedIn : T.notChecked) + '</b>' + (inNow && last ? '<em>' + esc(last) + '</em>' : '') + '</div>';

		// The ticket: what, when, where.
		h += '<section class="tc26-ticket"><div class="tc26-ticket-top"><span class="tc26-ticket-type">' + esc(d.type || T.ticket) + '</span>' +
			(d.code ? '<button type="button" class="tc26-codechip" data-copy="' + esc(d.code) + '" title="' + esc(T.copy) + '"><code>' + esc(d.code) + '</code></button>' : '') + '</div>' +
			'<div class="tc26-ticket-event">' + (d.event_link ? '<a href="' + esc(d.event_link) + '">' + esc(d.event) + '</a>' : esc(d.event)) + '</div>' +
			(d.event_date ? '<div class="tc26-ticket-line">' + ICON.cal + '<span>' + esc(d.event_date) + '</span></div>' : '') +
			(d.location ? '<div class="tc26-ticket-line">' + ICON.pin + '<span>' + esc(d.location) + '</span></div>' : '') +
			'</section>';

		if (o) {
			h += '<section><h3>' + esc(T.order) + '</h3><dl>' +
				row(T.order, '<a href="' + esc(o.link) + '">#' + esc(o.number) + '</a> <span class="tc26-pill s-' + esc(o.state) + '">' + esc(o.status) + '</span>') +
				row(T.buyer, esc(o.buyer) + (o.email ? '<small>' + esc(o.email) + '</small>' : '')) +
				row(T.gateway, esc(o.gateway)) + row(T.date, esc(o.date)) + '</dl></section>';
		}
		if (d.answers.length) {
			h += '<section><h3>' + esc(T.answers) + '</h3><dl>' + d.answers.map(function (a) { return row(a[0], esc(a[1])); }).join('') + '</dl></section>';
		}
		h += '<section><h3>' + esc(T.history) + '</h3>' + (d.history.length ? '<ul class="tc26-hist">' + d.history.slice().reverse().map(function (x) {
			var ok = /pass/i.test(x.status);
			return '<li class="' + (ok ? 'ok' : 'bad') + '"><div><b>' + esc(x.status) + ' · ' + esc(x.direction === 'out' ? T.checkinOut : T.checkinIn) + '</b><span>' + (x.api_key ? esc(T.apiKey) + ': ' + (x.api_key_link ? '<a href="' + esc(x.api_key_link) + '">' + esc(x.api_key_name || x.api_key) + '</a>' : esc(x.api_key_name || x.api_key)) : esc(T.byAdmin)) + '</span></div><time>' + esc(x.date) + '</time></li>';
		}).join('') + '</ul>' : '<p class="tc26-d-empty">' + esc(T.noHistory) + '</p>') + '</section>';

		h += '<footer class="tc26-f">' +
			(d.can_checkin ? '<button type="button" class="tc26-btn tc26-btn-primary" data-checkin>' + ICON.check + '<span>' + esc(T.checkinBtn) + '</span></button>' : '') +
			'<div class="tc26-f-row">' +
			(d.download ? '<a class="tc26-btn" href="' + esc(d.download) + '" target="_blank" rel="noopener">' + ICON.dl + '<span>' + esc(T.download) + '</span></a>' : '') +
			(o ? '<a class="tc26-btn" href="' + esc(o.link) + '">' + ICON.order + '<span>' + esc(T.openOrder) + '</span></a>' : '') +
			'<a class="tc26-btn" href="' + esc(d.edit) + '">' + ICON.edit + '<span>' + esc(T.edit) + '</span></a>' +
			'</div></footer>';
		body.innerHTML = h;
	}

	function open(id) {
		if (!drawer) { build(); }
		current = id;
		body.innerHTML = '<p class="tc26-loading">' + esc(T.loading) + '</p>';
		drawer.classList.add('on');
		document.documentElement.classList.add('tc26-lock');
		drawer.querySelector('.tc26-panel').focus();
		markRow(id);
		post('tc_2026_attendee', id).then(function (r) {
			if (current !== id) { return; }
			if (r && r.success) { render(r.data); } else { body.innerHTML = '<p class="tc26-loading">' + esc((r && r.data && r.data.message) || T.error) + '</p>'; }
		}).catch(function () { body.innerHTML = '<p class="tc26-loading">' + esc(T.error) + '</p>'; });
	}

	function close() {
		drawer.classList.remove('on');
		document.documentElement.classList.remove('tc26-lock');
		markRow(0);
		current = 0;
	}

	/* A check-in the rules refused: say why, above the actions. */
	function refusal(text) {
		var old = body.querySelector('.tc26-refusal');
		if (old) { old.remove(); }
		if (!text) { return; }
		var p = document.createElement('p');
		p.className = 'tc26-refusal';
		p.setAttribute('role', 'alert');
		p.textContent = text;
		var foot = body.querySelector('.tc26-f');
		if (foot) { foot.insertBefore(p, foot.firstChild); } else { body.appendChild(p); }
	}

	function checkin(btn) {
		btn.disabled = true;
		refusal('');
		post('tc_2026_attendee_checkin', current).then(function (r) {
			if (r && r.success) {
				render(r.data);
				var cell = document.querySelector('#post-' + current + ' td.column-ID, #post-' + current + ' td[data-colname="Check-ins"]');
				if (cell) { cell.classList.add('tc26-flash'); }
			} else {
				btn.disabled = false;
				refusal((r && r.data && r.data.message) || T.checkinError);
			}
		}).catch(function () { btn.disabled = false; refusal(T.checkinError); });
	}

	function markRow(id) {
		document.querySelectorAll('.tc26-row-on').forEach(function (r) { r.classList.remove('tc26-row-on'); });
		if (id) { var tr = document.getElementById('post-' + id); if (tr) { tr.classList.add('tc26-row-on'); } }
	}

	var table = document.querySelector('.wp-list-table');
	if (!table) { return; }
	table.classList.add('tc26-clickable');
	table.addEventListener('click', function (e) {
		var tr = e.target.closest('tbody tr[id^="post-"]');
		if (!tr) { return; }
		// Leave checkboxes, row actions and the real links alone, except the attendee name link.
		var link = e.target.closest('a');
		if (e.target.closest('input, label, .row-actions, button')) { return; }
		if (link && !link.classList.contains('row-title')) { return; }
		if (e.metaKey || e.ctrlKey || e.shiftKey) { return; }
		e.preventDefault();
		open(parseInt(tr.id.replace('post-', ''), 10));
	});
})();
