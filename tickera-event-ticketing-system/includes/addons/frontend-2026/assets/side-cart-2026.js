/* Tickera 2026 - side cart drawer. */
(function ($) {
	'use strict';
	var C = window.tc26SideCart || {};
	var T = C.i18n || {};
	var root, panel, body, empty, foot, subtotal, checkout, lastFocus, busy = false;

	function q(sel, ctx) { return (ctx || document).querySelector(sel); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

	function setCount(n) {
		document.querySelectorAll('[data-tc26-sc-count]').forEach(function (el) { el.textContent = n; });
		var fab = q('[data-tc26-sc-open].tc26-sc-fab');
		if (fab) {
			if (n > 0) { fab.removeAttribute('data-empty'); } else { fab.setAttribute('data-empty', ''); }
		}
	}

	function render(data) {
		var items = (data && data.items) || [];
		setCount(data ? data.count : 0);
		if (data && data.cartUrl && checkout) { checkout.href = data.cartUrl; }
		if (!items.length) {
			body.innerHTML = '';
			body.hidden = true;
			empty.hidden = false;
			foot.hidden = true;
			return;
		}
		body.hidden = false;
		empty.hidden = true;
		foot.hidden = false;
		subtotal.textContent = data.subtotal;
		body.innerHTML = items.map(function (it) {
			var thumb = it.thumb ? ' style="background-image:url(\'' + encodeURI(it.thumb) + '\')"' : '';
			var ico = it.thumb ? '' : '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><g fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5V8a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v1.5a2.5 2.5 0 0 0 0 5V16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-1.5a2.5 2.5 0 0 0 0-5z"/><path d="M14.5 8v2M14.5 12v0M14.5 14v2"/></g></svg>';
			var ev = it.event ? (it.url ? '<a class="tc26-sc__event" href="' + esc(it.url) + '">' + esc(it.event) + '</a>' : '<span class="tc26-sc__event">' + esc(it.event) + '</span>') : '';
			var atMax = it.max && it.qty >= it.max;
			return '<div class="tc26-sc__item" data-id="' + it.id + '" data-qty="' + it.qty + '">' +
				'<span class="tc26-sc__thumb"' + thumb + '>' + ico + '</span>' +
				'<div><p class="tc26-sc__name">' + esc(it.title) + '</p>' + ev + (it.meta ? '<span class="tc26-sc__meta">' + esc(it.meta) + '</span>' : '') + '</div>' +
				'<span class="tc26-sc__line">' + esc(it.line) + '</span>' +
				'<div class="tc26-sc__row2">' +
					(it.editable === false ? '' :
					'<span class="tc26-sc__qty" role="group" aria-label="' + esc(T.qty || 'Quantity') + ': ' + esc(it.title) + '">' +
						'<button type="button" data-op="dec" aria-label="' + esc(T.decrease || 'Decrease quantity') + '"' + (it.qty <= 1 ? ' disabled' : '') + '>&minus;</button>' +
						'<output aria-live="polite">' + it.qty + '</output>' +
						'<button type="button" data-op="inc" aria-label="' + esc(T.increase || 'Increase quantity') + '"' + (atMax ? ' disabled' : '') + '>+</button>' +
					'</span>') +
					'<span class="tc26-sc__unit">' + esc(it.price) + ' &times; ' + it.qty + '</span>' +
					'<button type="button" class="tc26-sc__rm" data-op="rm">' + esc(T.remove || 'Remove') + '</button>' +
				'</div>' +
			'</div>';
		}).join('');
	}

	function call(params) {
		return $.post(C.ajaxUrl, $.extend({ action: 'tc26_side_cart', nonce: C.nonce }, params || {}));
	}

	function refresh() {
		return call({ op: 'get' }).done(function (r) { if (r && r.success) { render(r.data); } });
	}

	function focusables() {
		return Array.prototype.filter.call(panel.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'), function (el) {
			return el.offsetParent !== null;
		});
	}

	function open() {
		if (!root || root.classList.contains('is-open')) { return; }
		lastFocus = document.activeElement;
		root.hidden = false;
		document.body.classList.add('tc26-sc-lock');
		requestAnimationFrame(function () {
			root.classList.add('is-open');
			var f = focusables();
			(f[0] || panel).focus();
		});
		document.querySelectorAll('[data-tc26-sc-open]').forEach(function (b) { b.setAttribute('aria-expanded', 'true'); });
	}

	function close() {
		if (!root || !root.classList.contains('is-open')) { return; }
		root.classList.remove('is-open');
		document.body.classList.remove('tc26-sc-lock');
		document.querySelectorAll('[data-tc26-sc-open]').forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
		var done = function () { root.hidden = true; };
		var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (reduce) { done(); } else { setTimeout(done, 260); }
		if (lastFocus && lastFocus.focus) { try { lastFocus.focus(); } catch (e) {} }
	}

	function change(item, op) {
		if (busy) { return; }
		var id = item.getAttribute('data-id');
		var qty = parseInt(item.getAttribute('data-qty'), 10) || 1;
		var params = { ticket_id: id };
		if (op === 'rm') { params.op = 'remove'; }
		else { params.op = 'set'; params.qty = op === 'inc' ? qty + 1 : Math.max(1, qty - 1); }
		busy = true;
		item.classList.add('is-busy');
		call(params).done(function (r) {
			if (r && r.success) {
				render(r.data);
				var again = body.querySelector('.tc26-sc__item[data-id="' + id + '"] [data-op="' + op + '"]');
				if (again && !again.disabled) { again.focus(); } else { var f = focusables(); (f[0] || panel).focus(); }
				$(document.body).trigger('tc26_side_cart_updated', [r.data]);
			} else { fail(item); }
		}).fail(function () { fail(item); }).always(function () { busy = false; });
	}

	function fail(item) {
		if (item) { item.classList.remove('is-busy'); }
		var m = document.createElement('p');
		m.className = 'tc26-sc__msg';
		m.setAttribute('role', 'alert');
		m.textContent = T.error || 'Something went wrong.';
		body.appendChild(m);
		setTimeout(function () { m.remove(); }, 4000);
	}

	function init() {
		root = q('[data-tc26-sc]');
		if (!root) { return; }
		panel = q('.tc26-sc__panel', root);
		body = q('[data-tc26-sc-body]', root);
		empty = q('[data-tc26-sc-empty]', root);
		foot = q('[data-tc26-sc-foot]', root);
		subtotal = q('[data-tc26-sc-subtotal]', root);
		checkout = q('[data-tc26-sc-checkout]', root);

		document.addEventListener('click', function (e) {
			var o = e.target.closest('[data-tc26-sc-open], a[href="#tc-side-cart"]');
			if (o) { e.preventDefault(); refresh(); open(); return; }
			if (e.target.closest('[data-tc26-sc-close]') && root.contains(e.target)) { e.preventDefault(); close(); return; }
			var b = e.target.closest('.tc26-sc__item [data-op]');
			if (b && root.contains(b)) { change(b.closest('.tc26-sc__item'), b.getAttribute('data-op')); }
		});
		document.addEventListener('keydown', function (e) {
			if (!root.classList.contains('is-open')) { return; }
			if (e.key === 'Escape') { e.preventDefault(); close(); return; }
			if (e.key === 'Tab') {
				var f = focusables();
				if (!f.length) { e.preventDefault(); return; }
				var first = f[0], last = f[f.length - 1];
				if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
				else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
			}
		});

		/* Tickera's AJAX add-to-cart: refresh the drawer and slide it in. */
		$(document).ajaxComplete(function (ev, xhr, settings) {
			var d = settings && typeof settings.data === 'string' ? settings.data : '';
			if (!/(^|&)action=add_to_cart(&|$)/.test(d)) { return; }
			if (xhr && xhr.responseText === 'error') { return; }
			refresh().done(function () {
				var fab = q('.tc26-sc-fab');
				if (fab) { fab.classList.remove('is-bump'); void fab.offsetWidth; fab.classList.add('is-bump'); }
				if (C.autoOpen) { open(); }
			});
		});

		refresh();
	}

	$(init);
	window.tc26SideCartOpen = function () { refresh(); open(); };
})(jQuery);
