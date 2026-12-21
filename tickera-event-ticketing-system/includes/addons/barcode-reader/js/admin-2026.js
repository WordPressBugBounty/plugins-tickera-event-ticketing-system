/**
 * Tickera Barcode Reader - 2026 screen.
 * A check-in station: choose the key, scan into one big field, see the result at once,
 * keep a log of this session. The scan itself is still done by js/admin.js
 * (same field, same AJAX call); this file only arranges and reports.
 */
(function ($) {
	'use strict';
	var L = window.tc26Barcode || {};
	var T = L.i18n || {};
	var t = function (k, d) { return T[k] || d; };
	function el(tag, cls, html) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (html != null) { e.innerHTML = html; } return e; }
	var ICON_SCAN = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M8 9v6M11 9v6M14 9v6M17 9v6"/></svg>';
	var ICON_KEY = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 8.2-8.2M17 6l2 2M14 9l2 2"/></svg>';

	function build() {
		var wrap = document.querySelector('.wrap.tc_wrap');
		var holder = document.querySelector('.barcode_holder');
		var input = document.getElementById('barcode');
		var status = holder && holder.querySelector('.barcode_status');
		if (!wrap || !holder || !input || !status || wrap.dataset.tc26br) { return; }
		wrap.dataset.tc26br = '1';
		document.body.classList.add('tc26-br-on');

		var keysBox = wrap.querySelector('.barcode_api_keys');
		var select = document.getElementById('api_key');
		var promo = keysBox && keysBox.querySelector('a.tc_checkinera_link');

		var grid = el('div', 'tc26-br');
		var main = el('section', 'tc26-br-card tc26-br-main');
		var side = el('aside', 'tc26-br-side');
		grid.appendChild(main);
		grid.appendChild(side);
		(keysBox || holder).parentNode.insertBefore(grid, keysBox || holder);

		/* 1. Which key this station uses */
		var top = el('div', 'tc26-br-key');
		var keyTxt = el('div', 'tc26-br-keytxt');
		keyTxt.appendChild(el('span', 'tc26-br-keyico', ICON_KEY));
		var kl = el('div');
		kl.appendChild(el('label', 'tc26-br-keylabel')).textContent = t('keyLabel', 'Check-in key');
		kl.firstChild.setAttribute('for', 'api_key');
		kl.appendChild(el('p', 'tc26-br-keyhelp')).textContent = t('keyHelp', 'Only tickets for the events this key covers are accepted.');
		keyTxt.appendChild(kl);
		top.appendChild(keyTxt);
		if (select) {
			var sw = el('div', 'tc26-br-keysel');
			sw.appendChild(select);
			var chosen = document.getElementById('api_key_chosen');
			if (chosen) { sw.appendChild(chosen); }
			top.appendChild(sw);
		}
		main.appendChild(top);
		/* More fields from add-ons (e.g. the date of a recurring event). */
		if (keysBox) {
			Array.prototype.forEach.call(keysBox.querySelectorAll('.tc-barcode-extra'), function (x) { main.appendChild(x); });
		}

		/* 2. The scan field */
		var scan = el('div', 'tc26-br-scan');
		var field = el('label', 'tc26-br-field');
		field.appendChild(el('span', 'tc26-br-ico', ICON_SCAN));
		field.appendChild(input);
		/* A real button: does what Enter does (people read a "key" here as something to press). */
		var go = el('button', 'tc26-br-go');
		go.type = 'button';
		go.textContent = t('checkIn', 'Check in');
		go.title = t('checkInHelp', 'Same as pressing Enter');
		// Keep the focus in the field while the button is pressed: otherwise the field blurs, the
		// "Click here, then scan" cover appears under the pointer and takes the click.
		go.addEventListener('mousedown', function (e) { e.preventDefault(); });
		go.addEventListener('click', function (e) {
			e.preventDefault();
			var code = input.value.trim();
			input.focus();
			if (!code) { return; }
			pending = code;
			$(input).trigger($.Event('keypress', { which: 13, keyCode: 13 }));
		});
		field.appendChild(go);
		input.placeholder = t('placeholder', 'Scan a ticket or type its code');
		input.setAttribute('autocomplete', 'off');
		input.setAttribute('spellcheck', 'false');
		input.setAttribute('aria-label', t('fieldLabel', 'Ticket code'));
		scan.appendChild(field);
		var idle = el('button', 'tc26-br-idle');
		idle.type = 'button';
		idle.textContent = t('idle', 'Click here, then scan');
		idle.addEventListener('click', function () { input.focus(); });
		scan.appendChild(idle);
		main.appendChild(scan);

		/* 3. The result */
		var result = el('div', 'tc26-br-result is-ready');
		var rIco = el('span', 'tc26-br-ricon');
		rIco.setAttribute('aria-hidden', 'true');
		var rBody = el('div', 'tc26-br-rbody');
		var rTitle = el('strong', 'tc26-br-rtitle');
		var rCode = el('code', 'tc26-br-rcode');
		rBody.appendChild(rTitle);
		rBody.appendChild(status);
		rBody.appendChild(rCode);
		result.appendChild(rIco);
		result.appendChild(rBody);
		main.appendChild(result);
		status.id = 'tc26-barcode-status';
		status.setAttribute('role', 'status');
		status.setAttribute('aria-live', 'polite');
		input.setAttribute('aria-describedby', status.id);
		rTitle.textContent = t('ready', 'Ready to scan');
		status.textContent = t('readyHelp', 'Scan the code on a ticket, or type it and press Enter or Check in.');

		/* No key yet: say what to do. */
		if (!select) {
			main.classList.add('no-key');
			top.innerHTML = '';
			var nk = el('div', 'tc26-br-nokey');
			nk.appendChild(el('strong')).textContent = t('noKeyTitle', 'Create a check-in key first');
			nk.appendChild(el('p')).textContent = t('noKeyHelp', 'A check-in key decides which events this station can check people in for. It takes a few seconds in Settings > API Access.');
			var a = el('a', 'tc26-br-btn');
			a.href = L.apiUrl || '#';
			a.textContent = t('noKeyBtn', 'Create a key');
			nk.appendChild(a);
			top.appendChild(nk);
		}

		/* Side: this session */
		var sess = el('section', 'tc26-br-card tc26-br-sess');
		sess.innerHTML = '<h2 class="tc26-br-h"></h2><div class="tc26-br-stats"><div class="ok"><b>0</b><span></span></div><div class="bad"><b>0</b><span></span></div></div><ul class="tc26-br-log"></ul><p class="tc26-br-empty"></p>';
		sess.querySelector('.tc26-br-h').textContent = t('session', 'This session');
		sess.querySelector('.ok span').textContent = t('checkedIn', 'Checked in');
		sess.querySelector('.bad span').textContent = t('problems', 'Problems');
		sess.querySelector('.tc26-br-empty').textContent = t('emptyLog', 'Scans from this page show up here.');
		var log = sess.querySelector('.tc26-br-log');
		log.setAttribute('aria-label', t('recent', 'Recent scans'));
		var nOk = sess.querySelector('.ok b'), nBad = sess.querySelector('.bad b');
		side.appendChild(sess);

		if (promo) {
			var tip = el('section', 'tc26-br-card tc26-br-tip');
			tip.appendChild(el('h2', 'tc26-br-h')).textContent = t('tipTitle', 'Checking in at the door?');
			tip.appendChild(el('p')).textContent = t('tipText', 'The Checkinera app turns any phone into a scanner, works offline and syncs with this site.');
			promo.className = 'tc26-br-link';
			promo.textContent = t('tipLink', 'See Checkinera');
			promo.setAttribute('rel', 'noopener');
			tip.appendChild(promo);
			side.appendChild(tip);
		}
		if (keysBox) { keysBox.classList.add('tc26-hidden'); }
		holder.classList.add('tc26-hidden');

		/* Keep the field ready: scanners type into whatever has focus. */
		var setIdle = function () { scan.classList.toggle('is-idle', document.activeElement !== input && document.activeElement !== go); };
		input.addEventListener('focus', setIdle);
		input.addEventListener('blur', function () { setTimeout(setIdle, 0); });
		main.addEventListener('click', function (e) { if (!e.target.closest('a, button, select, input, .chosen-container')) { input.focus(); } });
		if (select) { $(select).on('change', function () { setTimeout(function () { input.focus(); }, 50); }); }
		setTimeout(function () { try { input.focus(); } catch (e) {} setIdle(); }, 250);

		/* Report each result in the big panel and the log. */
		var pending = null;
		input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && input.value.trim()) { pending = input.value.trim(); } });
		var STATES = {
			default: ['is-busy', t('checking', 'Checking...')],
			success: ['is-ok', t('ok', 'Checked in')],
			error: ['is-bad', t('notOk', 'Not checked in')],
			error_exists: ['is-bad', t('notFound', 'Ticket not found')]
		};
		new MutationObserver(function () {
			var cls = (status.className.match(/\b(default|success|error_exists|error)\b/) || [])[1];
			if (!cls) { return; }
			var st = STATES[cls];
			result.className = 'tc26-br-result ' + st[0];
			rTitle.textContent = st[1];
			if (cls === 'default') { rCode.textContent = pending || ''; return; }
			if (pending) {
				rCode.textContent = pending;
				var li = el('li', cls === 'success' ? 'ok' : 'bad');
				li.innerHTML = '<span class="d" aria-hidden="true"></span><code></code><span class="m"></span><time></time>';
				li.querySelector('code').textContent = pending;
				li.querySelector('.m').textContent = cls === 'success' ? t('ok', 'Checked in') : (cls === 'error' && status.textContent ? status.textContent : st[1]);
				var d = new Date();
				li.querySelector('time').textContent = d.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
				log.insertBefore(li, log.firstChild);
				while (log.children.length > 12) { log.removeChild(log.lastChild); }
				if (cls === 'success') { nOk.textContent = +nOk.textContent + 1; } else { nBad.textContent = +nBad.textContent + 1; }
				sess.classList.add('has-log');
				pending = null;
			}
			/* Restart the flash and keep scanning. */
			void result.offsetWidth;
			result.classList.add('flash');
			setTimeout(function () { input.focus(); }, 0);
		}).observe(status, { attributes: true, attributeFilter: ['class'] });
	}
	$(function () { setTimeout(build, 0); });
})(jQuery);
