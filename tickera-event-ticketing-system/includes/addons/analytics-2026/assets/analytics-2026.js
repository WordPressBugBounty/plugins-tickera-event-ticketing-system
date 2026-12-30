/**
 * Tickera > Analytics: charts (SVG, no libraries), tooltips, table views, sortable tables,
 * CSV, PDF (print), filters and the live door view.
 */
( function () {
	'use strict';

	var dataEl = document.getElementById( 'tca-data' );
	if ( ! dataEl ) {
		return;
	}
	var DATA = JSON.parse( dataEl.textContent || '{}' );
	var T = DATA.i18n || {};
	var NS = 'http://www.w3.org/2000/svg';
	var locale = DATA.locale || undefined;
	var MF = DATA.money || { pre: '', post: '', th: ',', dec: '.', dInt: 0, dFrac: 2 };

	function num( n, d ) {
		return Number( n ).toLocaleString( locale, { minimumFractionDigits: d || 0, maximumFractionDigits: d || 0 } );
	}

	/* Money exactly as the shop shows it (WooCommerce or Tickera settings). */
	function money( v ) {
		v = Number( v ) || 0;
		var neg = v < 0;
		v = Math.abs( v );
		var d = Math.round( v ) === v ? MF.dInt : MF.dFrac;
		var parts = v.toFixed( d ).split( '.' );
		var int = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, MF.th );
		return ( neg ? '-' : '' ) + MF.pre + int + ( parts[ 1 ] ? MF.dec + parts[ 1 ] : '' ) + MF.post;
	}

	/* Short money for axes: 1.2k etc. stay in the shop's symbol and position. */
	function moneyShort( v ) {
		if ( Math.abs( v ) >= 10000 ) {
			var k = v >= 1e6 ? ( v / 1e6 ) : ( v / 1e3 );
			var unit = v >= 1e6 ? 'M' : 'k';
			var s = ( Math.round( k * 10 ) / 10 ).toString().replace( '.', MF.dec || '.' );
			return MF.pre + s + unit + MF.post;
		}
		return money( Math.round( v ) );
	}

	/* ------------------------------------------------------------------ */
	/* First fill of the analytics data                                   */
	/* ------------------------------------------------------------------ */

	var fill = document.getElementById( 'tca-fill' );
	if ( fill && window.fetch ) {
		var step = function () {
			var body = new FormData();
			body.append( 'action', 'tc_analytics_fill' );
			body.append( 'nonce', fill.getAttribute( 'data-nonce' ) );
			fetch( fill.getAttribute( 'data-ajax' ), { method: 'POST', body: body, credentials: 'same-origin' } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( r ) {
					if ( ! r || ! r.success ) { return; }
					var p = r.data;
					fill.querySelector( '.tca-fill-pct' ).textContent = p.percent + '%';
					fill.querySelector( '.tca-fill-bar i' ).style.width = p.percent + '%';
					fill.querySelector( '.tca-fill-bar' ).setAttribute( 'aria-valuenow', p.percent );
					var text = fill.querySelector( '.tca-fill-text' );
					var tpl = fill.querySelector( '.tca-fill-tpl' );
					if ( p.done ) {
						fill.classList.add( 'is-done' );
						if ( text ) { text.textContent = text.getAttribute( 'data-done' ); }
						window.setTimeout( function () { fill.hidden = true; }, 2500 );
					} else {
						if ( text && tpl ) { text.textContent = tpl.content.textContent.replace( '%1$s', num( p.indexed ) ).replace( '%2$s', num( p.total ) ); }
						window.setTimeout( step, 300 );
					}
				} )
				.catch( function () { /* WP-Cron keeps going. */ } );
		};
		step();
	}

	/* ------------------------------------------------------------------ */
	/* Filters                                                            */
	/* ------------------------------------------------------------------ */

	document.querySelectorAll( '.tca [data-autosubmit]' ).forEach( function ( el ) {
		el.addEventListener( 'change', function () {
			var form = el.form;
			if ( el.hasAttribute( 'data-range' ) ) {
				var custom = form.querySelector( '.tca-custom' );
				if ( 'custom' === el.value ) {
					if ( custom ) { custom.hidden = false; }
					return;
				}
				// Preset periods ignore the custom dates.
				[ 'from', 'to' ].forEach( function ( n ) {
					if ( form.elements[ n ] ) { form.elements[ n ].disabled = true; }
				} );
			}
			if ( 'event_id' === el.name && form.elements.occurrence ) {
				form.elements.occurrence.value = '';
			}
			if ( 'event_id' === el.name && form.elements.range ) {
				// A new event shows its whole sale, all events the last 30 days.
				form.elements.range.disabled = true;
				[ 'from', 'to', 'compare' ].forEach( function ( n ) {
					if ( form.elements[ n ] ) { form.elements[ n ].disabled = true; }
				} );
			}
			form.submit();
		} );
	} );
	var rangeSel = document.querySelector( '.tca [data-range]' );
	if ( rangeSel && 'custom' !== rangeSel.value ) {
		[ 'from', 'to' ].forEach( function ( n ) {
			if ( rangeSel.form.elements[ n ] ) { rangeSel.form.elements[ n ].disabled = true; }
		} );
		rangeSel.addEventListener( 'change', function () {
			if ( 'custom' === rangeSel.value ) {
				[ 'from', 'to' ].forEach( function ( n ) {
					if ( rangeSel.form.elements[ n ] ) { rangeSel.form.elements[ n ].disabled = false; }
				} );
			}
		} );
	}

	/* PDF: the browser's print dialog ("Save as PDF"). */
	document.querySelectorAll( '.tca [data-print]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			document.querySelectorAll( '.tca details' ).forEach( function ( d ) { d.setAttribute( 'data-was', d.open ? '1' : '0' ); d.open = true; } );
			window.print();
			document.querySelectorAll( '.tca details' ).forEach( function ( d ) { d.open = '1' === d.getAttribute( 'data-was' ); } );
		} );
	} );

	/* ------------------------------------------------------------------ */
	/* Drawing helpers                                                    */
	/* ------------------------------------------------------------------ */

	function svg( tag, attrs ) {
		var e = document.createElementNS( NS, tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			e.setAttribute( k, attrs[ k ] );
		} );
		return e;
	}

	function fmtDay( d, opts ) {
		var p = d.split( '-' );
		var dt = new Date( +p[ 0 ], +p[ 1 ] - 1, +p[ 2 ] );
		try {
			return dt.toLocaleDateString( locale, opts || { month: 'short', day: 'numeric' } );
		} catch ( e ) {
			return d;
		}
	}

	/* Axis: a round top and a round step, at most 5 steps; whole steps for counts. */
	function scale( max, whole ) {
		max = Math.max( max, whole ? 1 : 0.0001 );
		var raw = max / 4;
		var pow = Math.pow( 10, Math.floor( Math.log10( raw ) ) );
		var steps = whole ? [ 1, 2, 5, 10 ] : [ 1, 2, 2.5, 5, 10 ];
		var step = pow * 10;
		for ( var i = 0; i < steps.length; i++ ) {
			if ( steps[ i ] * pow >= raw ) { step = steps[ i ] * pow; break; }
		}
		if ( whole ) { step = Math.max( 1, Math.round( step ) ); }
		return { max: Math.ceil( max / step ) * step, step: step };
	}
	function niceMax( max ) {
		return scale( max, true ).max;
	}

	/* Rounded top corners, flat on the baseline. */
	function barPath( x, y, w, h, r ) {
		r = Math.min( r, w / 2, h );
		return 'M' + x + ',' + ( y + h ) + 'V' + ( y + r ) + 'Q' + x + ',' + y + ' ' + ( x + r ) + ',' + y +
			'H' + ( x + w - r ) + 'Q' + ( x + w ) + ',' + y + ' ' + ( x + w ) + ',' + ( y + r ) + 'V' + ( y + h ) + 'Z';
	}

	function tipBox( box ) {
		var tip = document.createElement( 'div' );
		tip.className = 'tca-tip';
		tip.hidden = true;
		box.appendChild( tip );
		return tip;
	}

	function fillTip( tip, title, lines ) {
		tip.innerHTML = '';
		var b = document.createElement( 'b' );
		b.textContent = title;
		tip.appendChild( b );
		lines.forEach( function ( l ) {
			var s = document.createElement( 'div' );
			if ( l.cls ) {
				var sw = document.createElement( 'i' );
				sw.className = 'tca-sw ' + l.cls;
				s.appendChild( sw );
			}
			s.appendChild( document.createTextNode( l.text ) );
			tip.appendChild( s );
		} );
		tip.hidden = false;
	}

	/**
	 * Bars of one series (legacy basic view and arrivals).
	 */
	function bars( box, rows, o ) {
		box.innerHTML = '';
		if ( ! rows.length ) {
			return;
		}
		var W = box.clientWidth || 600;
		var H = box.clientHeight || 220;
		var padL = 38, padB = 26, padT = 10, padR = 6;
		var sc = scale( Math.max.apply( null, rows.map( function ( r ) { return r.v; } ) ), true );
		var max = sc.max;
		var plotW = W - padL - padR;
		var plotH = H - padB - padT;
		var slot = plotW / rows.length;
		var bw = Math.max( 2, Math.min( 28, slot - 2 ) );
		var root = svg( 'svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img' } );
		for ( var i = 0; i <= Math.round( max / sc.step ); i++ ) {
			var val = sc.step * i;
			var gy = padT + plotH - plotH * val / max;
			root.appendChild( svg( 'line', { x1: padL, x2: W - padR, y1: gy, y2: gy, class: 'grid' } ) );
			if ( val === Math.round( val ) ) {
				var t = svg( 'text', { x: padL - 8, y: gy + 4, 'text-anchor': 'end', class: 'axis' } );
				t.textContent = ( o && o.fmt ? o.fmt( val ) : num( val ) );
				root.appendChild( t );
			}
		}
		var every = o && o.every ? o.every : Math.max( 1, Math.ceil( rows.length / Math.max( 2, Math.floor( plotW / 64 ) ) ) );
		box.appendChild( root );
		var tip = tipBox( box );
		rows.forEach( function ( r, idx ) {
			var x = padL + slot * idx + ( slot - bw ) / 2;
			var h = max ? plotH * r.v / max : 0;
			var y = padT + plotH - h;
			var hit = svg( 'rect', { x: padL + slot * idx, y: padT, width: slot, height: plotH, class: 'hit' } );
			var bar = r.v > 0 ? svg( 'path', { d: barPath( x, y, bw, h, Math.min( 4, bw / 2 ) ), class: 'bar' } ) : svg( 'rect', { x: x, y: padT + plotH - 1, width: bw, height: 1, class: 'bar', opacity: '.25' } );
			root.appendChild( hit );
			root.appendChild( bar );
			function show() {
				bar.classList.add( 'is-on' );
				fillTip( tip, r.tip[ 0 ], r.tip.slice( 1 ).filter( Boolean ).map( function ( l ) { return { text: l }; } ) );
				tip.style.left = Math.min( W - 70, Math.max( 70, x + bw / 2 ) ) + 'px';
				tip.style.top = Math.max( 24, y ) + 'px';
			}
			function hide() {
				bar.classList.remove( 'is-on' );
				tip.hidden = true;
			}
			hit.addEventListener( 'mouseenter', show );
			hit.addEventListener( 'mouseleave', hide );
			hit.addEventListener( 'touchstart', show, { passive: true } );
			if ( idx % every === 0 ) {
				var lab = svg( 'text', { x: padL + slot * idx + slot / 2, y: H - 8, 'text-anchor': 'middle', class: 'axis' } );
				lab.textContent = r.label;
				root.appendChild( lab );
			}
		} );
		box.setAttribute( 'aria-label', rows.map( function ( r ) { return r.tip.filter( Boolean ).join( ', ' ); } ).join( '; ' ) );
	}

	/**
	 * Lines: main (solid), reference (dashed, amber), forecast (dotted, main color).
	 * One y axis only. Crosshair tooltip over the whole plot. Optional capacity line and "today".
	 */
	function lines( box, c, metric ) {
		box.innerHTML = '';
		var isMoney = 'r' === metric;
		var series = c.series.filter( function ( s ) { return s[ metric ]; } );
		var n = c.labels.length;
		if ( ! n || ! series.length ) {
			return;
		}
		var W = box.clientWidth || 600;
		var H = box.clientHeight || 240;
		var padL = isMoney ? 64 : 42, padB = 26, padT = 14, padR = 14;
		var vals = [];
		series.forEach( function ( s ) {
			s[ metric ].forEach( function ( v ) { if ( null !== v && undefined !== v ) { vals.push( +v ); } } );
		} );
		if ( c.cap && 'n' === metric ) {
			vals.push( c.cap );
		}
		var sc = scale( Math.max.apply( null, vals.concat( [ 0 ] ) ), ! isMoney && c.whole !== false );
		var max = sc.max;
		var plotW = W - padL - padR;
		var plotH = H - padB - padT;
		var slotW = plotW / n;
		var X = c.mainBars
			? function ( i ) { return padL + slotW * ( i + 0.5 ); }
			: function ( i ) { return padL + ( n > 1 ? plotW * i / ( n - 1 ) : plotW / 2 ); };
		var Y = function ( v ) { return padT + plotH - plotH * v / max; };
		var root = svg( 'svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img' } );

		for ( var g = 0; g <= Math.round( max / sc.step ); g++ ) {
			var gv = sc.step * g;
			var gy = Y( gv );
			root.appendChild( svg( 'line', { x1: padL, x2: W - padR, y1: gy, y2: gy, class: 'grid' } ) );
			var t = svg( 'text', { x: padL - 8, y: gy + 4, 'text-anchor': 'end', class: 'axis' } );
			t.textContent = isMoney ? moneyShort( gv ) : ( gv === Math.round( gv ) ? num( gv ) : num( gv, 1 ) );
			root.appendChild( t );
		}
		var every = Math.max( 1, Math.ceil( n / Math.max( 2, Math.floor( plotW / 70 ) ) ) );
		for ( var li = 0; li < n; li += every ) {
			var lt = svg( 'text', { x: X( li ), y: H - 8, 'text-anchor': ( 0 === li && ! c.mainBars ) ? 'start' : 'middle', class: 'axis' } );
			lt.textContent = c.labels[ li ];
			root.appendChild( lt );
		}
		if ( c.cap && 'n' === metric ) {
			root.appendChild( svg( 'line', { x1: padL, x2: W - padR, y1: Y( c.cap ), y2: Y( c.cap ), class: 'cap' } ) );
			var ct = svg( 'text', { x: W - padR, y: Y( c.cap ) - 6, 'text-anchor': 'end', class: 'axis cap-label' } );
			ct.textContent = ( c.capLabel || '' ) + ' ' + num( c.cap );
			root.appendChild( ct );
		}
		if ( null !== c.today && undefined !== c.today && c.today !== false ) {
			var tx = X( c.today );
			root.appendChild( svg( 'line', { x1: tx, x2: tx, y1: padT, y2: padT + plotH, class: 'today' } ) );
			var tt = svg( 'text', { x: tx + 4, y: padT + 10, class: 'axis today-label' } );
			tt.textContent = c.todayLabel || '';
			root.appendChild( tt );
		}
		var ends = [];
		var barEls = [];
		series.forEach( function ( s ) {
			if ( c.mainBars && 'main' === s.style ) {
				// Counts per day/week/month read best as bars; the comparison stays a line on top.
				var bw = Math.max( 2, Math.min( 28, slotW - 2 ) );
				s[ metric ].forEach( function ( v, i ) {
					v = +v || 0;
					var h = plotH * v / max;
					var el = v > 0 ? svg( 'path', { d: barPath( X( i ) - bw / 2, Y( v ), bw, h, Math.min( 4, bw / 2 ) ), class: 'bar' } ) : svg( 'rect', { x: X( i ) - bw / 2, y: padT + plotH - 1, width: bw, height: 1, class: 'bar', opacity: '.25' } );
					root.appendChild( el );
					barEls[ i ] = el;
				} );
				return;
			}
			var d = '';
			var pen = false;
			var last = null;
			s[ metric ].forEach( function ( v, i ) {
				if ( null === v || undefined === v ) {
					pen = false;
					return;
				}
				d += ( pen ? 'L' : 'M' ) + X( i ).toFixed( 1 ) + ',' + Y( v ).toFixed( 1 );
				pen = true;
				last = [ i, v ];
			} );
			if ( d ) {
				root.appendChild( svg( 'path', { d: d, class: 'line is-' + s.style } ) );
				if ( last && 'main' === s.style && 1 === n ) {
					root.appendChild( svg( 'circle', { cx: X( last[ 0 ] ), cy: Y( last[ 1 ] ), r: 4, class: 'dot is-main' } ) );
				}
				if ( last ) {
					ends.push( { s: s, x: X( last[ 0 ] ), y: Y( last[ 1 ] ) } );
				}
			}
		} );
		// Direct labels at line ends when they sit well apart.
		if ( series.length > 1 && ends.length > 1 ) {
			var apart = true;
			for ( var a = 0; a < ends.length; a++ ) {
				for ( var b = a + 1; b < ends.length; b++ ) {
					if ( Math.abs( ends[ a ].y - ends[ b ].y ) < 14 ) { apart = false; }
				}
			}
			if ( apart ) {
				ends.forEach( function ( e ) {
					if ( e.x > W - padR - 4 ) { return; }
					var el = svg( 'text', { x: e.x + 6, y: e.y + 4, class: 'end-label' } );
					el.textContent = e.s.name;
					root.appendChild( el );
				} );
			}
		}
		var cross = svg( 'line', { x1: 0, x2: 0, y1: padT, y2: padT + plotH, class: 'cross', visibility: 'hidden' } );
		root.appendChild( cross );
		var dots = series.map( function ( s ) {
			var dot = svg( 'circle', { r: 4.5, class: 'dot is-' + s.style, visibility: 'hidden' } );
			root.appendChild( dot );
			return dot;
		} );
		var hit = svg( 'rect', { x: padL, y: padT, width: plotW, height: plotH, class: 'hit' } );
		root.appendChild( hit );
		box.appendChild( root );
		var tip = tipBox( box );
		function at( evt ) {
			var rect = root.getBoundingClientRect();
			var px = ( ( evt.touches ? evt.touches[ 0 ].clientX : evt.clientX ) - rect.left ) * ( W / rect.width );
			var i = c.mainBars ? Math.floor( ( px - padL ) / slotW ) : Math.round( ( px - padL ) / ( plotW / Math.max( 1, n - 1 ) ) );
			i = Math.max( 0, Math.min( n - 1, i ) );
			var x = X( i );
			cross.setAttribute( 'x1', x );
			cross.setAttribute( 'x2', x );
			cross.setAttribute( 'visibility', c.mainBars ? 'hidden' : 'visible' );
			barEls.forEach( function ( b, j ) { if ( b ) { b.classList.toggle( 'is-on', j === i ); } } );
			var linesOut = [];
			var topY = padT + plotH;
			series.forEach( function ( s, k ) {
				var v = s[ metric ][ i ];
				if ( null === v || undefined === v ) {
					dots[ k ].setAttribute( 'visibility', 'hidden' );
					return;
				}
				dots[ k ].setAttribute( 'cx', x );
				dots[ k ].setAttribute( 'cy', Y( v ) );
				dots[ k ].setAttribute( 'visibility', c.mainBars && 'main' === s.style ? 'hidden' : 'visible' );
				topY = Math.min( topY, Y( v ) );
				var shown = isMoney ? ( s.rf && s.rf[ i ] ? s.rf[ i ] : money( v ) ) : num( v, v === Math.round( v ) ? 0 : 1 );
				linesOut.push( { cls: 'is-' + s.style, text: s.name + ': ' + shown } );
			} );
			fillTip( tip, ( c.tips && c.tips[ i ] ) || c.labels[ i ], linesOut );
			tip.style.left = Math.min( W - 90, Math.max( 90, x ) ) + 'px';
			tip.style.top = Math.max( 24, topY ) + 'px';
		}
		function out() {
			barEls.forEach( function ( b ) { if ( b ) { b.classList.remove( 'is-on' ); } } );
			cross.setAttribute( 'visibility', 'hidden' );
			dots.forEach( function ( d ) { d.setAttribute( 'visibility', 'hidden' ); } );
			tip.hidden = true;
		}
		hit.addEventListener( 'mousemove', at );
		hit.addEventListener( 'touchstart', at, { passive: true } );
		hit.addEventListener( 'touchmove', at, { passive: true } );
		hit.addEventListener( 'mouseleave', out );
		box.setAttribute( 'aria-label', series.map( function ( s ) { return s.name; } ).join( ', ' ) );
	}

	function legend( box, c, metric ) {
		var series = c.series.filter( function ( s ) { return s[ metric ]; } );
		var old = box.parentNode.querySelector( '.tca-legend[data-for="' + box.getAttribute( 'data-chart-id' ) + '"]' );
		if ( old ) {
			old.remove();
		}
		if ( series.length < 2 && ! c.cap ) {
			return;
		}
		var lg = document.createElement( 'div' );
		lg.className = 'tca-legend';
		lg.setAttribute( 'data-for', box.getAttribute( 'data-chart-id' ) );
		series.forEach( function ( s ) {
			var it = document.createElement( 'span' );
			var sw = document.createElement( 'i' );
			sw.className = 'tca-sw is-' + s.style;
			it.appendChild( sw );
			it.appendChild( document.createTextNode( s.name ) );
			lg.appendChild( it );
		} );
		box.parentNode.insertBefore( lg, box );
	}

	function tableOf( head, rows ) {
		var t = document.createElement( 'table' );
		t.className = 'tca-table';
		var tr = document.createElement( 'tr' );
		head.forEach( function ( h, i ) {
			var th = document.createElement( 'th' );
			th.textContent = h;
			if ( i ) { th.className = 'num'; }
			tr.appendChild( th );
		} );
		var thead = document.createElement( 'thead' );
		thead.appendChild( tr );
		t.appendChild( thead );
		var tb = document.createElement( 'tbody' );
		rows.forEach( function ( r ) {
			var row = document.createElement( 'tr' );
			r.forEach( function ( cell, i ) {
				var td = document.createElement( i ? 'td' : 'th' );
				td.textContent = cell;
				if ( i ) { td.className = 'num'; }
				row.appendChild( td );
			} );
			tb.appendChild( row );
		} );
		t.appendChild( tb );
		return t;
	}

	/* ------------------------------------------------------------------ */
	/* Charts of the tabs                                                 */
	/* ------------------------------------------------------------------ */

	var drawers = [];
	var charts = DATA.charts || {};
	document.querySelectorAll( '.tca-plot[data-chart-id]' ).forEach( function ( box ) {
		var id = box.getAttribute( 'data-chart-id' );
		var c = charts[ id ];
		if ( ! c ) {
			return;
		}
		var metric = c.metric || 'n';
		var card = box.closest( '.tca-card' );
		function draw() {
			if ( 'bars' === c.type ) {
				var s = c.series[ 0 ];
				bars( box, c.labels.map( function ( l, i ) {
					return { label: l, v: s.n[ i ], tip: [ ( c.tips && c.tips[ i ] ) || l, num( s.n[ i ] ) + ' ' + ( 1 === s.n[ i ] ? T.checkin : T.checkins ) ] };
				} ) );
				return;
			}
			legend( box, c, metric );
			lines( box, c, metric );
			var view = card.querySelector( '.tca-table-view[data-for="' + id + '"]' );
			if ( view && ! view.hidden ) {
				renderTable( view );
			}
		}
		function renderTable( view ) {
			var series = c.series.filter( function ( s ) { return s[ metric ]; } );
			var head = ( c.head || [ '' ] ).concat( series.map( function ( s ) { return s.name; } ) );
			var rows = c.labels.map( function ( l, i ) {
				return [ ( c.tips && c.tips[ i ] ) || l ].concat( series.map( function ( s ) {
					var v = s[ metric ][ i ];
					if ( null === v || undefined === v ) { return '-'; }
					return 'r' === metric ? ( s.rf ? s.rf[ i ] : money( v ) ) : num( v, v === Math.round( v ) ? 0 : 1 );
				} ) );
			} );
			view.innerHTML = '';
			view.appendChild( tableOf( head, rows ) );
		}
		var btn = card.querySelector( '.tca-as-table[data-for="' + id + '"]' );
		var view = card.querySelector( '.tca-table-view[data-for="' + id + '"]' );
		if ( btn && view ) {
			btn.addEventListener( 'click', function () {
				var show = view.hidden;
				if ( show ) { renderTable( view ); }
				view.hidden = ! show;
				box.hidden = show;
				var lg = card.querySelector( '.tca-legend[data-for="' + id + '"]' );
				if ( lg ) { lg.hidden = show; }
				btn.textContent = show ? ( T.chart || 'Show as chart' ) : ( T.table || 'Show as table' );
			} );
		}
		card.querySelectorAll( '.tca-seg button[data-metric]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				metric = b.getAttribute( 'data-metric' );
				card.querySelectorAll( '.tca-seg button[data-metric]' ).forEach( function ( x ) {
					x.setAttribute( 'aria-selected', x === b ? 'true' : 'false' );
				} );
				draw();
			} );
		} );
		draw();
		drawers.push( draw );
	} );

	/* ------------------------------------------------------------------ */
	/* Basic view (until the analytics data is ready)                     */
	/* ------------------------------------------------------------------ */

	function wireTableToggle( card, head, rowsFn ) {
		var btn = card.querySelector( '.tca-as-table' );
		var view = card.querySelector( '.tca-table-view' );
		var plot = card.querySelector( '.tca-plot' );
		if ( ! btn || ! view ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			var showTable = view.hidden;
			if ( showTable ) {
				view.innerHTML = '';
				view.appendChild( tableOf( head, rowsFn() ) );
			}
			view.hidden = ! showTable;
			plot.hidden = showTable;
			btn.textContent = showTable ? ( T.chart || 'Show as chart' ) : ( T.table || 'Show as table' );
		} );
	}

	var salesCard = document.querySelector( '.tca-card[data-chart="sales"]' );
	var salesDays = 30;
	function salesRows() {
		var all = DATA.sales || [];
		var part = all.slice( -salesDays );
		if ( salesDays > 90 ) {
			var weeks = [];
			for ( var i = 0; i < part.length; i += 7 ) {
				var chunk = part.slice( i, i + 7 );
				weeks.push( { d: chunk[ 0 ].d, n: chunk.reduce( function ( s, x ) { return s + x.n; }, 0 ) } );
			}
			return weeks.map( function ( w ) {
				return {
					label: fmtDay( w.d, { month: 'short' } ),
					v: w.n,
					tip: [ ( T.week || 'Week of %s' ).replace( '%s', fmtDay( w.d ) ), num( w.n ) + ' ' + ( 1 === w.n ? T.ticket : T.tickets ) ],
					row: [ ( T.week || 'Week of %s' ).replace( '%s', fmtDay( w.d ) ), num( w.n ) ],
				};
			} );
		}
		return part.map( function ( x ) {
			return {
				label: fmtDay( x.d, 7 === salesDays ? { weekday: 'short' } : { month: 'short', day: 'numeric' } ),
				v: x.n,
				tip: [ fmtDay( x.d, { weekday: 'short', month: 'short', day: 'numeric' } ), num( x.n ) + ' ' + ( 1 === x.n ? T.ticket : T.tickets ), x.m ],
				row: [ fmtDay( x.d, { year: 'numeric', month: 'short', day: 'numeric' } ), num( x.n ), x.m ],
			};
		} );
	}
	function drawSales() {
		var rows = salesRows();
		var total = rows.reduce( function ( s, r ) { return s + r.v; }, 0 );
		var plot = salesCard.querySelector( '.tca-plot' );
		salesCard.querySelector( '.tca-period-total' ).textContent = num( total ) + ' ' + ( 1 === total ? T.ticket : T.tickets );
		var empty = salesCard.querySelector( '.tca-empty' );
		if ( ! total ) {
			plot.innerHTML = '';
			if ( ! empty ) {
				empty = document.createElement( 'p' );
				empty.className = 'tca-empty';
				plot.parentNode.insertBefore( empty, plot.nextSibling );
			}
			empty.textContent = T.noSales || '';
			plot.style.display = 'none';
			return;
		}
		if ( empty ) {
			empty.remove();
		}
		plot.style.display = '';
		bars( plot, rows, { every: 7 === salesDays ? 1 : 30 === salesDays ? 5 : 90 === salesDays ? 15 : 8 } );
		var view = salesCard.querySelector( '.tca-table-view' );
		if ( view && ! view.hidden ) {
			view.innerHTML = '';
			view.appendChild( tableOf( [ T.date, T.sold, T.revenue ], rows.map( function ( r ) { return r.row; } ) ) );
		}
	}
	if ( salesCard && DATA.sales ) {
		salesCard.querySelectorAll( '.tca-seg button' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				salesDays = +b.getAttribute( 'data-days' );
				salesCard.querySelectorAll( '.tca-seg button' ).forEach( function ( x ) {
					x.setAttribute( 'aria-selected', x === b ? 'true' : 'false' );
				} );
				drawSales();
			} );
		} );
		wireTableToggle( salesCard, [ T.date, T.sold, T.revenue ], function () {
			return salesRows().map( function ( r ) { return r.row; } );
		} );
		drawSales();
		drawers.push( drawSales );
	}

	var ciCard = document.querySelector( '.tca-card[data-chart="checkins"]' );
	function ciRows() {
		var c = DATA.checkins || { rows: [] };
		return ( c.rows || [] ).map( function ( r ) {
			var label = 'hour' === c.unit ? r[ 0 ] : fmtDay( r[ 0 ] );
			return { label: label, v: r[ 1 ], tip: [ label, num( r[ 1 ] ) + ' ' + ( 1 === r[ 1 ] ? T.checkin : T.checkins ) ], row: [ label, num( r[ 1 ] ) ] };
		} );
	}
	function drawCheckins() {
		var rows = ciRows();
		var plot = ciCard.querySelector( '.tca-plot' );
		if ( ! rows.length ) {
			plot.style.display = 'none';
			return;
		}
		bars( plot, rows );
	}
	if ( ciCard && DATA.checkins ) {
		wireTableToggle( ciCard, [ 'hour' === ( DATA.checkins || {} ).unit ? T.time : T.date, T.checkedIn ], function () {
			return ciRows().map( function ( r ) { return r.row; } );
		} );
		drawCheckins();
		drawers.push( drawCheckins );
	}

	/* Redraw on resize. */
	var rt;
	window.addEventListener( 'resize', function () {
		clearTimeout( rt );
		rt = setTimeout( function () { drawers.forEach( function ( d ) { d(); } ); }, 150 );
	} );
	window.addEventListener( 'beforeprint', function () { drawers.forEach( function ( d ) { d(); } ); } );

	/* ------------------------------------------------------------------ */
	/* Sortable tables                                                    */
	/* ------------------------------------------------------------------ */

	document.querySelectorAll( '.tca-table.is-sortable' ).forEach( function ( table ) {
		var ths = table.querySelectorAll( 'thead th' );
		ths.forEach( function ( th, col ) {
			th.setAttribute( 'tabindex', '0' );
			th.setAttribute( 'role', 'button' );
			th.classList.add( 'is-sort' );
			function sort() {
				var dir = 'descending' === th.getAttribute( 'aria-sort' ) ? 'ascending' : 'descending';
				ths.forEach( function ( x ) { x.removeAttribute( 'aria-sort' ); } );
				th.setAttribute( 'aria-sort', dir );
				var tb = table.tBodies[ 0 ];
				var rows = Array.prototype.slice.call( tb.rows );
				var key = function ( r ) {
					var cell = r.cells[ col ];
					if ( ! cell ) { return ''; }
					var v = cell.getAttribute( 'data-sort' );
					if ( null === v ) {
						v = cell.textContent.trim();
						var n = parseFloat( v.replace( /[^\d.,-]/g, '' ).replace( /,/g, '' ) );
						return isNaN( n ) || ! /\d/.test( v ) ? v.toLowerCase() : n;
					}
					var f = parseFloat( v );
					return isNaN( f ) ? v.toLowerCase() : f;
				};
				rows.sort( function ( a, b ) {
					var x = key( a ), y = key( b );
					var r = typeof x === 'number' && typeof y === 'number' ? x - y : String( x ).localeCompare( String( y ), locale );
					return 'ascending' === dir ? r : -r;
				} );
				rows.forEach( function ( r ) { tb.appendChild( r ); } );
			}
			th.addEventListener( 'click', sort );
			th.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) { e.preventDefault(); sort(); }
			} );
		} );
	} );

	/* ------------------------------------------------------------------ */
	/* CSV of a table                                                     */
	/* ------------------------------------------------------------------ */

	document.querySelectorAll( '.tca [data-csv]' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var table = document.getElementById( btn.getAttribute( 'data-csv' ) );
			if ( ! table ) {
				return;
			}
			var out = [];
			table.querySelectorAll( 'tr' ).forEach( function ( tr ) {
				var cells = [];
				tr.querySelectorAll( 'th,td' ).forEach( function ( c ) {
					cells.push( '"' + c.textContent.replace( /\s+/g, ' ' ).trim().replace( /"/g, '""' ) + '"' );
				} );
				out.push( cells.join( ',' ) );
			} );
			var blob = new Blob( [ '﻿' + out.join( '\r\n' ) ], { type: 'text/csv;charset=utf-8' } );
			var a = document.createElement( 'a' );
			a.href = URL.createObjectURL( blob );
			a.download = btn.getAttribute( 'data-name' ) || 'analytics.csv';
			document.body.appendChild( a );
			a.click();
			setTimeout( function () {
				URL.revokeObjectURL( a.href );
				a.remove();
			}, 500 );
		} );
	} );

	/* ------------------------------------------------------------------ */
	/* Live door view                                                     */
	/* ------------------------------------------------------------------ */

	var live = document.getElementById( 'tca-live' );
	if ( live && window.fetch ) {
		var body = live.querySelector( '.tca-live-body' );
		var toggle = live.querySelector( '[data-live-toggle]' );
		var timer = null;
		var args = JSON.parse( live.getAttribute( 'data-args' ) || '{}' );
		var el = function ( tag, cls, text ) {
			var e = document.createElement( tag );
			if ( cls ) { e.className = cls; }
			if ( undefined !== text ) { e.textContent = text; }
			return e;
		};
		var paint = function ( d ) {
			body.innerHTML = '';
			var figs = el( 'div', 'tca-live-figs' );
			[ [ T.liveToday, d.today ], [ T.live15, d.last15 ], [ T.liveIn, null === d.inside ? '-' : d.inside ], [ T.liveFail, d.fails ] ].forEach( function ( f ) {
				var b = el( 'div' );
				b.appendChild( el( 'span', '', f[ 0 ] ) );
				b.appendChild( el( 'b', '', 'string' === typeof f[ 1 ] ? f[ 1 ] : num( f[ 1 ] ) ) );
				figs.appendChild( b );
			} );
			body.appendChild( figs );
			if ( ! d.today && ! d.fails ) {
				body.appendChild( el( 'p', 'tca-empty', T.liveNone ) );
			} else {
				body.appendChild( el( 'p', 'tca-sub', T.per5 ) );
				var plot = el( 'div', 'tca-plot' );
				plot.style.height = '160px';
				body.appendChild( plot );
				bars( plot, d.per5.map( function ( p ) { return { label: p[ 0 ], v: p[ 1 ], tip: [ p[ 0 ], num( p[ 1 ] ) + ' ' + ( 1 === p[ 1 ] ? T.checkin : T.checkins ) ] }; } ), { every: 2 } );
				var grid = el( 'div', 'tca-grid' );
				var g1 = el( 'div' );
				g1.appendChild( tableOf( [ T.liveGate, T.liveIns, T.liveRef, T.live15s, T.liveLast ], d.gates.map( function ( g ) { return [ g[ 0 ], num( g[ 1 ] ), num( g[ 2 ] ), num( g[ 3 ] ), g[ 4 ] ]; } ) ) );
				grid.appendChild( g1 );
				var g2 = el( 'div' );
				g2.appendChild( el( 'h4', '', T.liveRecent ) );
				var ul = el( 'ul', 'tca-live-recent' );
				d.recent.forEach( function ( r ) {
					var li = el( 'li', 'is-' + r[ 2 ] );
					li.appendChild( el( 'time', '', r[ 0 ] ) );
					li.appendChild( el( 'b', '', 'in' === r[ 2 ] ? T.liveOk : ( 'out' === r[ 2 ] ? T.liveOut : T.liveBad ) ) );
					li.appendChild( el( 'span', '', [ r[ 3 ], r[ 4 ], r[ 1 ] ].filter( Boolean ).join( ' · ' ) ) );
					ul.appendChild( li );
				} );
				g2.appendChild( ul );
				grid.appendChild( g2 );
				body.appendChild( grid );
			}
			body.appendChild( el( 'p', 'tca-note', ( T.liveAt || '%s' ).replace( '%s', d.time ) ) );
		};
		var pull = function () {
			var f = new FormData();
			f.append( 'action', 'tc_analytics_live' );
			f.append( 'nonce', live.getAttribute( 'data-nonce' ) );
			f.append( 'event_id', args.event_id || 0 );
			f.append( 'occurrence', args.occurrence || '' );
			fetch( live.getAttribute( 'data-ajax' ), { method: 'POST', body: f, credentials: 'same-origin' } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( r ) { if ( r && r.success ) { paint( r.data ); } } )
				.catch( function () {} );
		};
		var stop = function () {
			clearInterval( timer );
			timer = null;
			live.classList.remove( 'is-on' );
			toggle.setAttribute( 'aria-pressed', 'false' );
			toggle.textContent = T.liveStart;
		};
		toggle.addEventListener( 'click', function () {
			if ( timer ) {
				stop();
				return;
			}
			live.classList.add( 'is-on' );
			toggle.setAttribute( 'aria-pressed', 'true' );
			toggle.textContent = T.liveStop;
			pull();
			timer = setInterval( function () {
				if ( ! document.hidden ) { pull(); }
			}, 15000 );
		} );
		// One look right away, so the card is not empty.
		pull();
	}
}() );
