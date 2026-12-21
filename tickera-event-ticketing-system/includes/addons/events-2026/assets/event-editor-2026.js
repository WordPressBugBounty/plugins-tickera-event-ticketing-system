/**
 * Tickera Events 2026 - event editor.
 * Help text written out under each box title instead of "?" hover tooltips, a preview
 * for image fields (event logo, sponsor logo), and readable on/off and choice controls.
 * Every input keeps its name and place in the form, so saving works as before.
 */
(function () {
	'use strict';
	var L = window.tcEventEditor2026 || {};
	var T = L.i18n || {};
	var t = function (k, d) { return T[k] || d; };

	function safeHtml(target, html) {
		var tpl = document.createElement('template');
		tpl.innerHTML = html;
		var ok = { STRONG: 1, B: 1, EM: 1, I: 1, BR: 1, A: 1, CODE: 1 };
		var walk = function (src, dst) {
			Array.prototype.forEach.call(src.childNodes, function (n) {
				if (n.nodeType === 3) { dst.appendChild(document.createTextNode(n.nodeValue)); return; }
				if (n.nodeType !== 1) { return; }
				if (!ok[n.tagName]) { walk(n, dst); return; }
				var c = document.createElement(n.tagName);
				if (n.tagName === 'A') {
					var href = n.getAttribute('href') || '';
					if (/^(https?:|\/|#)/i.test(href)) { c.setAttribute('href', href.replace(/&#038;/g, '&')); }
					c.setAttribute('target', '_blank');
					c.setAttribute('rel', 'noopener');
				}
				walk(n, c);
				dst.appendChild(c);
			});
		};
		walk(tpl.content, target);
	}

	function helpText(box) {
		var tip = box.querySelector('.postbox-header .tc_tooltip[title], .hndle .tc_tooltip[title]');
		var inside = box.querySelector('.inside');
		if (!tip || !inside || inside.querySelector(':scope > .tc26-ed-help')) { return; }
		var html = tip.getAttribute('title');
		tip.remove();
		var p = document.createElement('p');
		p.className = 'tc26-ed-help';
		if (!box.closest('.metabox-location-side, .is-side, #side-sortables')) {
			safeHtml(p, html);
			inside.insertBefore(p, inside.firstChild);
			return;
		}
		/* Sidebar: one short line, the full help in a bubble behind an info button. */
		var full = document.createElement('div');
		safeHtml(full, html);
		var plain = full.textContent.replace(/\s+/g, ' ').trim();
		var short = (L.short && L.short[box.id]) || (plain.match(/^.*?[.!?](\s|$)/) || [plain])[0].trim();
		p.classList.add('tc26-ed-short');
		var span = document.createElement('span');
		span.textContent = short;
		p.appendChild(span);
		if (plain.length > short.length + 2) {
			var id = 'tc26-help-' + box.id;
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'tc26-ed-info';
			btn.setAttribute('aria-expanded', 'false');
			btn.setAttribute('aria-controls', id);
			btn.setAttribute('aria-label', t('moreInfo', 'More info'));
			btn.textContent = 'i';
			p.appendChild(btn);
			var bubble = document.createElement('div');
			bubble.className = 'tc26-ed-bubble';
			bubble.id = id;
			bubble.hidden = true;
			bubble.setAttribute('role', 'note');
			while (full.firstChild) { bubble.appendChild(full.firstChild); }
			inside.insertBefore(bubble, inside.firstChild);
			btn.addEventListener('click', function (e) {
				e.preventDefault();
				setBubble(btn, bubble, bubble.hidden);
			});
		}
		inside.insertBefore(p, inside.firstChild);
	}

	function setBubble(btn, bubble, open) {
		if (open) {
			document.querySelectorAll('.tc26-ed-bubble:not([hidden])').forEach(function (b) {
				if (b !== bubble) { b.hidden = true; var o = document.querySelector('[aria-controls="' + b.id + '"]'); if (o) { o.setAttribute('aria-expanded', 'false'); } }
			});
		}
		if (open) {
			/* Just under the short line, which may wrap. */
			var line = btn.parentNode;
			bubble.style.top = (line.offsetTop + line.offsetHeight + 4) + 'px';
		}
		bubble.hidden = !open;
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	}

	document.addEventListener('mousedown', function (e) {
		if (e.target.closest && e.target.closest('.tc26-ed-bubble, .tc26-ed-info')) { return; }
		document.querySelectorAll('.tc26-ed-bubble:not([hidden])').forEach(function (b) {
			var o = document.querySelector('[aria-controls="' + b.id + '"]');
			if (o) { setBubble(o, b, false); } else { b.hidden = true; }
		});
	});
	document.addEventListener('keydown', function (e) {
		if (e.key !== 'Escape') { return; }
		document.querySelectorAll('.tc26-ed-bubble:not([hidden])').forEach(function (b) {
			var o = document.querySelector('[aria-controls="' + b.id + '"]');
			if (o) { setBubble(o, b, false); o.focus(); } else { b.hidden = true; }
		});
	});

	function imageField(holder) {
		var input = holder.querySelector('input.file_url');
		var btn = holder.querySelector('.file_url_button');
		if (!input || holder.dataset.tc26) { return; }
		holder.dataset.tc26 = '1';
		holder.classList.add('tc26-img');
		var prev = document.createElement('div');
		prev.className = 'tc26-img-prev';
		var img = document.createElement('img');
		img.alt = '';
		prev.appendChild(img);
		var clear = document.createElement('button');
		clear.type = 'button';
		clear.className = 'tc26-img-clear';
		clear.setAttribute('aria-label', t('remove', 'Remove image'));
		clear.innerHTML = '<span aria-hidden="true">&times;</span>';
		prev.appendChild(clear);
		holder.insertBefore(prev, holder.firstChild);
		input.placeholder = t('urlPlaceholder', 'Image URL, or choose one');
		if (btn) { btn.value = t('choose', 'Choose image'); }
		var last = null;
		var sync = function () {
			var v = (input.value || '').trim();
			if (v === last) { return; }
			last = v;
			var isImg = /\.(png|jpe?g|gif|webp|svg|avif)(\?.*)?$/i.test(v) || /^data:image\//i.test(v);
			holder.classList.toggle('has-img', !!v && isImg);
			if (v && isImg) { img.src = v; } else { img.removeAttribute('src'); }
		};
		img.addEventListener('error', function () { holder.classList.remove('has-img'); });
		clear.addEventListener('click', function () { input.value = ''; input.dispatchEvent(new Event('change', { bubbles: true })); sync(); input.focus(); });
		input.addEventListener('input', sync);
		input.addEventListener('change', sync);
		/* The media picker fills the field without an event. */
		setInterval(sync, 700);
		sync();
	}

	/*
	 * Sidebar boxes from add-ons (Speakers and others) print "<input type=radio>Text"
	 * with no label: pair each one with its text in a label, so the text is clickable
	 * and spaced like the rest of the sidebar.
	 */
	function labelBareChoices() {
		document.querySelectorAll('.metabox-location-side .postbox input[type="radio"], .metabox-location-side .postbox input[type="checkbox"], #side-sortables .postbox input[type="radio"], #side-sortables .postbox input[type="checkbox"]').forEach(function (input) {
			if (input.closest('label') || (input.id && document.querySelector('label[for="' + input.id + '"]'))) { return; }
			var text = input.nextSibling;
			if (!text || text.nodeType !== 3 || !text.textContent.trim()) { return; }
			var label = document.createElement('label');
			label.className = 'tc26-ed-opt';
			input.parentNode.insertBefore(label, input);
			label.appendChild(input);
			var span = document.createElement('span');
			span.textContent = text.textContent.trim();
			label.appendChild(span);
			text.parentNode.removeChild(text);
		});
	}

	function run() {
		labelBareChoices();
		var boxes = document.querySelectorAll('.postbox[id$="-tc-metabox-wrapper"]');
		if (!boxes.length) { return false; }
		boxes.forEach(function (box) {
			helpText(box);
			box.querySelectorAll('.file_url_holder').forEach(imageField);
		});
		var misc = document.getElementById('event_misc-tc-metabox-wrapper');
		if (misc) { misc.classList.add('tc26-ed-switches'); }
		var lim = document.getElementById('limit_level-tc-metabox-wrapper');
		if (lim) { lim.classList.add('tc26-ed-choice'); }
		return true;
	}
	/*
	 * The date pickers (simple-dtpicker) only close on an outside click after the
	 * mouse has been over the calendar. Close them on any press outside.
	 */
	document.addEventListener('mousedown', function (e) {
		var $ = window.jQuery;
		if (!$ || !$.fn.handleDtpicker || (e.target.closest && e.target.closest('.tc_datepicker, #event_date_time, #event_end_date_time'))) { return; }
		$('#event_date_time, #event_end_date_time').each(function () {
			if ($(this).data('pickerId') === undefined) { return; }
			try { $(this).handleDtpicker('hide'); } catch (err) { /* picker not ready */ }
		});
	}, true);

	/* Meta boxes arrive after the block editor mounts. */
	var tries = 0;
	var tick = function () { if (!run() && tries++ < 40) { setTimeout(tick, 250); } };
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', tick); } else { tick(); }
})();
