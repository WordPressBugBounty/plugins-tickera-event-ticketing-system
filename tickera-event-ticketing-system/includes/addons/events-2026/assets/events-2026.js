/* Tickera Events 2026: copy shortcode, and keep the summary strip right under the page title. */
(function () {
	'use strict';
	var C = window.tcEvents2026 || { copied: 'Copied', copy: 'Copy' };
	var stats = document.querySelector('.tc26-stats');
	var end = document.querySelector('.wp-header-end');
	if (stats && end) { end.parentNode.insertBefore(stats, end.nextSibling); }
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.tc26-code');
		if (!b) { return; }
		e.preventDefault(); e.stopPropagation();
		var text = b.getAttribute('data-code'), done = function () {
			b.classList.add('ok'); b.setAttribute('title', C.copied);
			setTimeout(function () { b.classList.remove('ok'); b.setAttribute('title', C.copy); }, 1400);
		};
		if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done); }
		else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (x) {} t.remove(); }
	});

	/* Row actions: the two everyday ones stay visible, the rest go into a "More" menu,
	   so the actions always fit on one line under the title. Links keep their own handlers. */
	var KEEP = [ 'tc26_attendees', 'edit' ];
	var M = window.tcEvents2026 || {};
	document.querySelectorAll( '#the-list .row-actions' ).forEach( function ( ra, i ) {
		var spans = Array.prototype.slice.call( ra.children ).filter( function ( el ) { return el.tagName === 'SPAN'; } );
		var extra = spans.filter( function ( sp ) { return ! KEEP.some( function ( k ) { return sp.classList.contains( k ); } ); } );
		if ( extra.length < 2 ) { return; }
		var wrap = document.createElement( 'span' );
		wrap.className = 'tc26-more';
		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'tc26-more-btn';
		btn.setAttribute( 'aria-haspopup', 'true' );
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.setAttribute( 'aria-label', M.more || 'More actions' );
		btn.id = 'tc26-more-' + i;
		btn.innerHTML = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>';
		var menu = document.createElement( 'span' );
		menu.className = 'tc26-more-menu';
		menu.setAttribute( 'role', 'menu' );
		menu.setAttribute( 'aria-labelledby', btn.id );
		/* Destructive actions last, after a divider. */
		var risky = function ( sp ) { return sp.classList.contains( 'trash' ) || sp.classList.contains( 'delete' ); };
		extra.filter( function ( sp ) { return ! risky( sp ); } ).forEach( function ( sp ) { menu.appendChild( sp ); } );
		var danger = extra.filter( risky );
		if ( danger.length && menu.children.length ) { var hr = document.createElement( 'span' ); hr.className = 'tc26-more-sep'; hr.setAttribute( 'role', 'separator' ); menu.appendChild( hr ); }
		danger.forEach( function ( sp ) { sp.classList.add( 'tc26-danger' ); menu.appendChild( sp ); } );
		wrap.appendChild( btn );
		wrap.appendChild( menu );
		ra.appendChild( wrap );
	} );
	/* The list table clips its overflow (rounded corners), so with one or two rows a menu
	   positioned inside it got cut off. Pin the open menu to the viewport instead, and open
	   it upwards when there is no room below. */
	function place( m ) {
		var menu = m.querySelector( '.tc26-more-menu' ), r = m.querySelector( '.tc26-more-btn' ).getBoundingClientRect();
		menu.style.cssText = 'position:fixed;left:' + Math.max( 8, r.left ) + 'px;top:' + ( r.bottom + 6 ) + 'px;z-index:100000';
		var h = menu.offsetHeight;
		if ( r.bottom + 6 + h > window.innerHeight - 8 && r.top - 6 - h > 8 ) { menu.style.top = ( r.top - 6 - h ) + 'px'; }
	}
	window.addEventListener( 'scroll', function () { closeMenus(); }, true );
	window.addEventListener( 'resize', function () { closeMenus(); } );
	function closeMenus( except ) {
		document.querySelectorAll( '.tc26-more.is-open' ).forEach( function ( m ) {
			if ( m === except ) { return; }
			m.classList.remove( 'is-open' );
			var mm = m.querySelector( '.tc26-more-menu' ); if ( mm ) { mm.style.cssText = ''; }
			m.closest( 'tr' ) && m.closest( 'tr' ).classList.remove( 'tc26-menu-open' );
			m.querySelector( '.tc26-more-btn' ).setAttribute( 'aria-expanded', 'false' );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '.tc26-more-btn' );
		if ( btn ) {
			e.preventDefault();
			var m = btn.parentNode, open = ! m.classList.contains( 'is-open' );
			closeMenus( m );
			m.classList.toggle( 'is-open', open );
			m.closest( 'tr' ).classList.toggle( 'tc26-menu-open', open );
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) { place( m ); }
			if ( open ) { var first = m.querySelector( '.tc26-more-menu a, .tc26-more-menu button' ); if ( first ) { first.focus( { preventScroll: true } ); } }
			return;
		}
		if ( ! e.target.closest( '.tc26-more-menu' ) ) { closeMenus(); }
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key !== 'Escape' ) { return; }
		var open = document.querySelector( '.tc26-more.is-open' );
		if ( open ) { closeMenus(); open.querySelector( '.tc26-more-btn' ).focus(); }
	} );
})();
