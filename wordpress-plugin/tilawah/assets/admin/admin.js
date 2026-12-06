/**
 * Tilawah admin: dependency-free SVG charts, confirmation dialogs and small helpers.
 */
( function () {
	'use strict';

	var T = ( window.tilawahAdmin && window.tilawahAdmin.i18n ) || {};
	var COLORS = [ 'var(--tw-c1)', 'var(--tw-c2)', 'var(--tw-c3)' ];
	var NS = 'http://www.w3.org/2000/svg';

	function el( name, attrs, parent ) {
		var n = document.createElementNS( NS, name );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			n.setAttribute( k, attrs[ k ] );
		} );
		if ( parent ) {
			parent.appendChild( n );
		}
		return n;
	}
	function fmt( n ) {
		return Number( n ).toLocaleString();
	}
	function niceMax( v ) {
		if ( v <= 4 ) {
			return 4;
		}
		var p = Math.pow( 10, Math.floor( Math.log10( v ) ) ), m = v / p;
		return ( m <= 1 ? 1 : m <= 2 ? 2 : m <= 2.5 ? 2.5 : m <= 5 ? 5 : 10 ) * p;
	}
	function shortDate( s ) {
		if ( ! /^\d{4}-\d{2}-\d{2}$/.test( s ) ) {
			return s;
		}
		var d = new Date( s + 'T12:00:00' );
		return d.toLocaleDateString( undefined, { month: 'short', day: 'numeric' } );
	}

	/* ---------- charts ---------- */
	function Chart( box ) {
		this.box = box;
		try {
			this.cfg = JSON.parse( box.getAttribute( 'data-chart' ) );
		} catch ( e ) {
			this.cfg = null;
		}
		this.hidden = {};
		this.asTable = false;
		if ( this.cfg ) {
			this.render();
		}
	}

	Chart.prototype.render = function () {
		var self = this, c = this.cfg, box = this.box;
		box.innerHTML = '';
		var empty = c.series.every( function ( s ) {
			return s.data.every( function ( v ) {
				return ! v;
			} );
		} );

		// Legend + table toggle.
		var bar = document.createElement( 'div' );
		bar.className = 'tw-legend';
		c.series.forEach( function ( s, i ) {
			var b = document.createElement( 'button' );
			b.type = 'button';
			b.className = 'tw-key';
			b.setAttribute( 'aria-pressed', self.hidden[ i ] ? 'false' : 'true' );
			b.innerHTML = '<i style="background:' + COLORS[ i % 3 ] + '"></i>';
			b.appendChild( document.createTextNode( s.name ) );
			if ( c.series.length > 1 ) {
				b.addEventListener( 'click', function () {
					self.hidden[ i ] = ! self.hidden[ i ];
					self.render();
				} );
			} else {
				b.disabled = true;
			}
			bar.appendChild( b );
		} );
		var tog = document.createElement( 'button' );
		tog.type = 'button';
		tog.className = 'button-link tw-tabletoggle';
		tog.textContent = this.asTable ? T.showChart : T.showTable;
		tog.addEventListener( 'click', function () {
			self.asTable = ! self.asTable;
			self.render();
		} );
		bar.appendChild( tog );
		box.appendChild( bar );

		if ( this.asTable ) {
			return this.table();
		}
		if ( empty ) {
			var p = document.createElement( 'p' );
			p.className = 'tw-empty';
			p.textContent = T.noData;
			box.appendChild( p );
			return;
		}

		var W = Math.max( 280, box.clientWidth ), H = 220, pad = { l: 40, r: 40, t: 10, b: 26 };
		var hasRight = c.series.some( function ( s, i ) {
			return s.axis === 'right' && ! self.hidden[ i ];
		} );
		if ( ! hasRight ) {
			pad.r = 12;
		}
		var svg = el( 'svg', { viewBox: '0 0 ' + W + ' ' + H, width: '100%', height: H, 'aria-hidden': 'true', focusable: 'false' }, box );
		var n = c.labels.length, iw = W - pad.l - pad.r, ih = H - pad.t - pad.b;
		var vis = c.series.map( function ( s, i ) {
			return self.hidden[ i ] ? null : s;
		} );
		var maxL = niceMax( Math.max.apply( null, [ 0 ].concat.apply( [], vis.map( function ( s ) {
			return s && s.axis !== 'right' ? s.data : [];
		} ) ) ) );
		var maxR = niceMax( Math.max.apply( null, [ 0 ].concat.apply( [], vis.map( function ( s ) {
			return s && s.axis === 'right' ? s.data : [];
		} ) ) ) );

		// Grid and axes.
		for ( var g = 0; g <= 4; g++ ) {
			var y = pad.t + ih - ( ih * g ) / 4;
			el( 'line', { x1: pad.l, x2: W - pad.r, y1: y, y2: y, class: 'tw-grid-line' }, svg );
			el( 'text', { x: pad.l - 6, y: y + 4, 'text-anchor': 'end', class: 'tw-axis' }, svg ).textContent = fmt( Math.round( ( maxL * g ) / 4 * 10 ) / 10 );
			if ( hasRight ) {
				el( 'text', { x: W - pad.r + 6, y: y + 4, 'text-anchor': 'start', class: 'tw-axis' }, svg ).textContent = fmt( Math.round( ( maxR * g ) / 4 ) );
			}
		}
		var step = Math.max( 1, Math.ceil( n / Math.floor( iw / 64 ) ) );
		var xAt = function ( i ) {
			return c.type === 'bar' ? pad.l + ( iw / n ) * ( i + 0.5 ) : pad.l + ( n > 1 ? ( iw * i ) / ( n - 1 ) : iw / 2 );
		};
		for ( var i = 0; i < n; i += step ) {
			el( 'text', { x: xAt( i ), y: H - 8, 'text-anchor': 'middle', class: 'tw-axis' }, svg ).textContent = c.categorical ? c.labels[ i ] : shortDate( c.labels[ i ] );
		}

		// Series.
		var shown = vis.filter( Boolean ).length;
		var slot = 0;
		vis.forEach( function ( s, si ) {
			if ( ! s ) {
				return;
			}
			var max = s.axis === 'right' ? maxR : maxL, col = COLORS[ si % 3 ];
			var yAt = function ( v ) {
				return pad.t + ih - ( ih * v ) / max;
			};
			if ( c.type === 'bar' ) {
				var bw = Math.max( 2, ( iw / n ) * 0.7 / shown );
				s.data.forEach( function ( v, j ) {
					var x = xAt( j ) - ( bw * shown ) / 2 + slot * bw;
					el( 'rect', { x: x, y: yAt( v ), width: Math.max( 1, bw - 1 ), height: Math.max( 0, pad.t + ih - yAt( v ) ), rx: Math.min( 3, bw / 3 ), fill: col, class: 'tw-barrect' }, svg );
				} );
			} else {
				var d = s.data.map( function ( v, j ) {
					return ( j ? 'L' : 'M' ) + xAt( j ).toFixed( 1 ) + ' ' + yAt( v ).toFixed( 1 );
				} ).join( ' ' );
				if ( shown === 1 ) {
					el( 'path', { d: d + ' L' + xAt( n - 1 ) + ' ' + ( pad.t + ih ) + ' L' + xAt( 0 ) + ' ' + ( pad.t + ih ) + ' Z', fill: col, class: 'tw-area' }, svg );
				}
				el( 'path', { d: d, fill: 'none', stroke: col, 'stroke-width': 2.2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round', class: 'tw-line' }, svg );
			}
			slot++;
		} );

		// Hover: crosshair + tooltip.
		var cross = el( 'line', { y1: pad.t, y2: pad.t + ih, class: 'tw-cross', visibility: 'hidden' }, svg );
		var tip = document.createElement( 'div' );
		tip.className = 'tw-tip';
		tip.hidden = true;
		box.appendChild( tip );
		var hit = el( 'rect', { x: pad.l, y: pad.t, width: iw, height: ih, fill: 'transparent' }, svg );
		function show( evt ) {
			var r = svg.getBoundingClientRect(), px = ( ( evt.clientX - r.left ) / r.width ) * W;
			var idx = c.type === 'bar' ? Math.floor( ( ( px - pad.l ) / iw ) * n ) : Math.round( ( ( px - pad.l ) / iw ) * ( n - 1 ) );
			idx = Math.max( 0, Math.min( n - 1, idx ) );
			var x = xAt( idx );
			cross.setAttribute( 'x1', x );
			cross.setAttribute( 'x2', x );
			cross.setAttribute( 'visibility', 'visible' );
			tip.innerHTML = '';
			var h = document.createElement( 'b' );
			h.textContent = c.categorical ? c.labels[ idx ] : shortDate( c.labels[ idx ] );
			tip.appendChild( h );
			vis.forEach( function ( s, si ) {
				if ( ! s ) {
					return;
				}
				var row = document.createElement( 'div' );
				row.innerHTML = '<i style="background:' + COLORS[ si % 3 ] + '"></i>';
				row.appendChild( document.createTextNode( s.name + ': ' + fmt( s.data[ idx ] ) ) );
				tip.appendChild( row );
			} );
			tip.hidden = false;
			var left = ( x / W ) * r.width;
			tip.style.left = Math.min( r.width - tip.offsetWidth - 4, Math.max( 4, left - tip.offsetWidth / 2 ) ) + 'px';
		}
		hit.addEventListener( 'mousemove', show );
		hit.addEventListener( 'touchstart', function ( e ) {
			show( e.touches[ 0 ] );
		}, { passive: true } );
		hit.addEventListener( 'mouseleave', function () {
			tip.hidden = true;
			cross.setAttribute( 'visibility', 'hidden' );
		} );
	};

	Chart.prototype.table = function () {
		var c = this.cfg, wrap = document.createElement( 'div' );
		wrap.className = 'tw-scroll';
		var t = document.createElement( 'table' );
		t.className = 'widefat striped';
		var head = '<thead><tr><th scope="col"></th>';
		c.series.forEach( function ( s ) {
			head += '<th scope="col" class="num"></th>';
		} );
		t.innerHTML = head + '</tr></thead><tbody></tbody>';
		c.series.forEach( function ( s, i ) {
			t.tHead.rows[ 0 ].cells[ i + 1 ].textContent = s.name;
		} );
		c.labels.forEach( function ( l, j ) {
			var tr = t.tBodies[ 0 ].insertRow();
			var th = document.createElement( 'th' );
			th.scope = 'row';
			th.textContent = c.categorical ? l : shortDate( l );
			tr.appendChild( th );
			c.series.forEach( function ( s ) {
				var td = tr.insertCell();
				td.className = 'num';
				td.textContent = fmt( s.data[ j ] );
			} );
		} );
		wrap.appendChild( t );
		this.box.appendChild( wrap );
	};

	var charts = [];
	document.querySelectorAll( '.tw-chart[data-chart]' ).forEach( function ( b ) {
		charts.push( new Chart( b ) );
	} );
	var rt;
	window.addEventListener( 'resize', function () {
		clearTimeout( rt );
		rt = setTimeout( function () {
			charts.forEach( function ( ch ) {
				if ( ch.cfg && ! ch.asTable ) {
					ch.render();
				}
			} );
		}, 150 );
	} );

	/* ---------- confirmation dialog ---------- */
	function confirmBox( message, onYes ) {
		var d = document.createElement( 'dialog' );
		d.className = 'tw-dialog';
		d.setAttribute( 'aria-labelledby', 'tw-dlg-msg' );
		d.innerHTML = '<p id="tw-dlg-msg"></p><div class="tw-dialog-actions"><button type="button" class="button" value="no"></button> <button type="button" class="button button-primary" value="yes"></button></div>';
		d.querySelector( 'p' ).textContent = message;
		d.querySelector( '[value=no]' ).textContent = T.cancel || 'Cancel';
		d.querySelector( '[value=yes]' ).textContent = T.ok || 'Continue';
		document.body.appendChild( d );
		var done = function ( yes ) {
			d.close();
			d.remove();
			if ( yes ) {
				onYes();
			}
		};
		d.querySelector( '[value=no]' ).addEventListener( 'click', function () {
			done( false );
		} );
		d.querySelector( '[value=yes]' ).addEventListener( 'click', function () {
			done( true );
		} );
		d.addEventListener( 'cancel', function ( e ) {
			e.preventDefault();
			done( false );
		} );
		if ( d.showModal ) {
			d.showModal();
			d.querySelector( '[value=no]' ).focus();
		} else if ( window.confirm( message ) ) {
			onYes();
		}
	}

	function busy( form ) {
		form.querySelectorAll( 'button[type=submit], input[type=submit]' ).forEach( function ( b ) {
			b.setAttribute( 'aria-busy', 'true' );
		} );
	}

	document.addEventListener( 'submit', function ( e ) {
		var f = e.target;
		if ( f.dataset.confirmed ) {
			return;
		}
		var msg = f.getAttribute( 'data-confirm' );

		// Users list bulk actions.
		if ( f.id === 'tw-users-form' ) {
			var sel = ( e.submitter && e.submitter.id === 'doaction2' ) ? f.querySelector( '#bulk-action-selector-bottom' ) : f.querySelector( '#bulk-action-selector-top' );
			var act = sel ? sel.value : '-1';
			if ( act !== '-1' && ! ( e.submitter && e.submitter.name === 'filter_action' ) ) {
				if ( ! f.querySelector( 'input[name="users[]"]:checked' ) ) {
					e.preventDefault();
					window.alert( T.selectRows );
					return;
				}
				var map = { suspend: f.dataset.confirmSuspend, reset: f.dataset.confirmReset };
				msg = map[ act ] || '';
			}
		}
		if ( f.id === 'tw-notes-form' && f.querySelector( '#tw-notes-do' ).value === 'delete' ) {
			msg = f.getAttribute( 'data-confirm-delete' );
		}
		if ( msg ) {
			e.preventDefault();
			var submitter = e.submitter;
			confirmBox( msg, function () {
				f.dataset.confirmed = '1';
				if ( submitter && submitter.name ) {
					var h = document.createElement( 'input' );
					h.type = 'hidden';
					h.name = submitter.name;
					h.value = submitter.value;
					f.appendChild( h );
				}
				busy( f );
				f.submit();
			} );
			return;
		}
		busy( f );
	} );

	/* ---------- select all ---------- */
	document.querySelectorAll( '[data-check-all]' ).forEach( function ( cb ) {
		cb.addEventListener( 'change', function () {
			var form = cb.form || cb.closest( 'form' );
			form.querySelectorAll( 'input[name="' + cb.getAttribute( 'data-check-all' ) + '"]' ).forEach( function ( x ) {
				x.checked = cb.checked;
			} );
		} );
	} );


	/* ---------- live updates ---------- */
	var root = document.querySelector( '[data-live-root]' );
	var A = window.tilawahAdmin || {};
	if ( root && A.live && window.fetch ) {
		var status = root.querySelector( '[data-live-status]' ), fails = 0, timer = null;
		var pick = function ( obj, path ) {
			return path.split( '.' ).reduce( function ( o, k ) {
				return o && o[ k ] !== undefined ? o[ k ] : undefined;
			}, obj );
		};
		var setText = function ( el, v ) {
			var t = typeof v === 'number' ? fmt( v ) : String( v );
			if ( el.textContent !== t ) {
				el.textContent = t;
				el.classList.remove( 'tw-flash' );
				void el.offsetWidth;
				el.classList.add( 'tw-flash' );
			}
		};
		var li = function ( main, sub ) {
			var l = document.createElement( 'li' ), a = document.createElement( 'span' );
			a.className = 'tw-feed-what';
			a.textContent = main;
			l.appendChild( a );
			if ( sub ) {
				var b = document.createElement( 'span' );
				b.className = 'tw-sub';
				b.textContent = sub;
				l.appendChild( b );
			}
			return l;
		};
		var render = function ( d ) {
			document.querySelectorAll( '[data-live]' ).forEach( function ( el ) {
				var v = pick( d, el.getAttribute( 'data-live' ) );
				if ( v !== undefined ) {
					setText( el, v );
				}
			} );
			var secs = document.querySelector( '[data-live-list="sections"]' );
			if ( secs ) {
				secs.innerHTML = '';
				d.sections.forEach( function ( x ) {
					var l = document.createElement( 'li' ), a = document.createElement( 'span' ), b = document.createElement( 'b' );
					a.textContent = x.label;
					b.textContent = fmt( x.n );
					l.appendChild( a );
					l.appendChild( b );
					secs.appendChild( l );
				} );
			}
			var ppl = document.querySelector( '[data-live-list="people"]' );
			if ( ppl ) {
				ppl.innerHTML = '';
				if ( ! d.people.length ) {
					var e = li( T.nobody );
					e.className = 'tw-empty';
					ppl.appendChild( e );
				}
				d.people.forEach( function ( p ) {
					ppl.appendChild( li( p.who + ' · ' + p.where, [ p.place, p.dev, p.mins + ' ' + T.minIn ].filter( Boolean ).join( ' · ' ) ) );
				} );
			}
			var feed = document.querySelector( '[data-live-list="feed"]' );
			if ( feed && d.feed ) {
				feed.innerHTML = '';
				d.feed.forEach( function ( f ) {
					feed.appendChild( li( f.who, f.what + ' · ' + f.ago + ' ' + T.ago ) );
				} );
			}
			document.querySelectorAll( '.tw-count, .awaiting-mod .pending-count' ).forEach( function ( c ) {
				if ( c.closest( '.tw-notes, .tw-feed' ) ) {
					return;
				}
				c.textContent = d.unread;
			} );
		};
		var poll = function () {
			if ( document.hidden ) {
				return;
			}
			fetch( A.live, { credentials: 'same-origin', headers: { 'X-WP-Nonce': A.nonce } } ).then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.json();
			} ).then( function ( d ) {
				fails = 0;
				render( d );
				if ( status ) {
					status.textContent = T.updated + ' · ' + new Date().toLocaleTimeString( [], { hour: 'numeric', minute: '2-digit', second: '2-digit' } );
				}
			} ).catch( function () {
				fails++;
				if ( status ) {
					status.textContent = T.paused;
				}
			} );
		};
		timer = setInterval( function () {
			// Back off after repeated failures (e.g. expired login).
			if ( fails < 3 || fails % 6 === 0 ) {
				poll();
			} else {
				fails++;
			}
		}, 10000 );
		document.addEventListener( 'visibilitychange', function () {
			if ( ! document.hidden ) {
				poll();
			}
		} );
	}

	/* Remove the skeleton for charts that failed to parse. */
	document.querySelectorAll( '.tw-chart .tw-skeleton' ).forEach( function ( s ) {
		s.remove();
	} );
}() );
