/* Tickera 2026 - Bridge for WooCommerce, order screen "Tickets" box. */
(function () {
	function run() {
		var box = document.getElementById('tc-order-details-tickets');
		var table = box && box.querySelector('table.order-details');
		if (!table || table.dataset.tc26) { return; }
		table.dataset.tc26 = '1';
		var L = window.tc26Bridge || {};
		var rows = Array.prototype.slice.call(table.querySelectorAll('tr'));
		var head = rows.shift();
		if (!head || !rows.length) { return; }
		var heads = Array.prototype.slice.call(head.children);
		var colIdx = function (cls) {
			for (var i = 0; i < rows[0].children.length; i++) { if (rows[0].children[i].classList.contains(cls)) { return i; } }
			return -1;
		};
		var hide = function (i) {
			if (i < 0) { return; }
			heads[i] && heads[i].classList.add('tc26-hidecol');
			rows.forEach(function (r) { r.children[i] && r.children[i].classList.add('tc26-hidecol'); });
		};
		/* One event for every ticket: say it once above the table instead of on each row. */
		var ev = colIdx('event_id');
		if (ev > -1) {
			var names = rows.map(function (r) { return r.children[ev] ? r.children[ev].textContent.trim() : ''; });
			var same = names.every(function (n) { return n === names[0]; });
			if (same && names[0]) {
				var cap = document.createElement('div');
				cap.className = 'tc26-oev';
				var s = document.createElement('strong'); s.textContent = names[0];
				var n = document.createElement('span'); n.className = 'n';
				n.textContent = rows.length + ' ' + (rows.length === 1 ? (L.ticket || 'ticket') : (L.tickets || 'tickets'));
				cap.appendChild(s); cap.appendChild(n);
				table.parentNode.insertBefore(cap, table);
				hide(ev);
			}
		}
		/* Columns with nothing in any row (e.g. Extras) go away. */
		for (var i = 0; i < heads.length; i++) {
			var empty = rows.every(function (r) { return !r.children[i] || !r.children[i].textContent.trim(); });
			if (empty) { hide(i); }
		}
		rows.forEach(function (r) {
			var id = r.querySelector('td.ID');
			if (id && L.editUrl) {
				var v = id.textContent.trim();
				if (/^\d+$/.test(v)) { id.innerHTML = ''; var a = document.createElement('a'); a.href = L.editUrl + v; a.textContent = '#' + v; id.appendChild(a); }
			}
			var code = r.querySelector('td.ticket_code');
			if (code && code.textContent.trim()) { var c = code.textContent.trim(); code.innerHTML = ''; var sp = document.createElement('span'); sp.textContent = c; code.appendChild(sp); }
			r.querySelectorAll('td.first_name, td.last_name, td.owner_email').forEach(function (td) {
				td.title = L.clickEdit || 'Click to edit';
				/* No class on these cells: core saves the field under the cell's class name. */
				if (td.textContent.trim() === '-') { td.setAttribute('data-tc26-empty', ''); } else { td.removeAttribute('data-tc26-empty'); }
			});
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
