/**
 * Tilawah visitor analytics (WordPress plugin only).
 * Records which sections people open and for how long, and the actions they
 * take, in small batches sent to /wp-json/tilawah/v1/track. Guests get a random
 * ID kept in this browser; no cookies are set.
 */
( function () {
	'use strict';
	var W = window.TILAWAH_WP;
	if ( ! W || ! W.track || ! window.fetch ) {
		return;
	}

	var GAP = 30 * 60 * 1000, queue = [], cur = null, overlay = null, visible = ! document.hidden;
	function rnd() {
		var a = new Uint8Array( 16 );
		( window.crypto || window.msCrypto ).getRandomValues( a );
		return Array.prototype.map.call( a, function ( b ) {
			return ( '0' + b.toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}
	function ls( k, v ) {
		try {
			if ( v === undefined ) {
				return localStorage.getItem( k );
			}
			localStorage.setItem( k, v );
		} catch ( e ) {}
		return null;
	}
	var vid = ls( 'tw_vid' );
	if ( ! /^[a-f0-9]{32}$/.test( vid || '' ) ) {
		vid = rnd();
		ls( 'tw_vid', vid );
	}
	function sid() {
		var s = ls( 'tw_sid' ), at = +ls( 'tw_sid_at' ) || 0;
		if ( ! /^[a-f0-9]{32}$/.test( s || '' ) || Date.now() - at > GAP ) {
			s = rnd();
			ls( 'tw_sid', s );
		}
		ls( 'tw_sid_at', String( Date.now() ) );
		return s;
	}

	function ctx() {
		var q = location.search, top = null;
		try {
			top = window.top !== window ? window.top.location : null;
		} catch ( e ) {}
		var params = new URLSearchParams( ( top ? top.search : '' ) || q ), c = {
			ref: ( function () {
				try {
					return window.top !== window ? window.top.document.referrer : document.referrer;
				} catch ( e ) {
					return document.referrer;
				}
			}() ),
			land: ( function () {
				var l = top || location, sp = new URLSearchParams( l.search );
				[ 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'fbclid', 'gclid' ].forEach( function ( k ) {
					sp.delete( k );
				} );
				var qs = sp.toString();
				return l.pathname + ( qs ? '?' + qs : '' ) + location.hash;
			}() ),
			lang: navigator.language || '',
			tz: ( Intl.DateTimeFormat().resolvedOptions().timeZone ) || '',
			scr: screen.width + 'x' + screen.height,
		};
		[ 'utm_source', 'utm_medium', 'utm_campaign' ].forEach( function ( k ) {
			if ( params.get( k ) ) {
				c[ k ] = params.get( k );
			}
		} );
		return c;
	}

	function url() {
		var u = W.track;
		if ( W.nonce ) {
			u += ( u.indexOf( '?' ) > -1 ? '&' : '?' ) + '_wpnonce=' + encodeURIComponent( W.nonce );
		}
		return u;
	}
	function flush( leaving, beat ) {
		if ( ! queue.length && ! beat ) {
			return;
		}
		// "n" says where the visitor is right now; empty when they leave or hide the app.
		var here = ! leaving && cur && visible ? { n: cur.n, d: cur.d } : {};
		var body = JSON.stringify( { v: vid, s: sid(), c: ctx(), n: here, e: queue.splice( 0, 60 ) } );
		if ( leaving && navigator.sendBeacon ) {
			navigator.sendBeacon( url(), new Blob( [ body ], { type: 'application/json' } ) );
		} else {
			fetch( url(), { method: 'POST', credentials: 'same-origin', keepalive: true, headers: { 'Content-Type': 'application/json' }, body: body } ).catch( function () {} );
		}
		if ( queue.length ) {
			flush( leaving );
		}
	}
	function push( k, n, d, t ) {
		queue.push( { k: k, n: n, d: d === undefined || d === null ? '' : String( d ).slice( 0, 64 ), t: t || 0, at: Date.now() } );
		if ( queue.length >= 25 ) {
			flush();
		}
	}

	/* ---------- sections and time spent ---------- */
	var SECTIONS = { home: 1, surahs: 1, surah: 1, reciters: 1, reciter: 1, collections: 1, collection: 1, search: 1, tools: 1, islamic: 1, insights: 1, features: 1 };
	function fromHash() {
		var h = ( location.hash || '#home' ).slice( 1 ), m = h.match( /^([a-z]+)(?:-(.+))?$/ );
		if ( ! m || ! SECTIONS[ m[ 1 ] ] ) {
			return null; // In-page anchors (e.g. on the Features page) aren't sections.
		}
		var d = m[ 2 ] || ( m[ 1 ] === 'islamic' ? 'tasbih' : '' );
		return { n: m[ 1 ], d: d };
	}
	function start( v ) {
		cur = v ? { n: v.n, d: v.d, t0: Date.now() } : null;
	}
	function stop() {
		if ( ! cur ) {
			return;
		}
		var secs = Math.round( ( visible ? Date.now() - cur.t0 : 0 ) / 1000 );
		push( 'v', cur.n, cur.d, secs );
		cur = null;
	}
	function route() {
		var v = fromHash();
		if ( overlay ) {
			return;
		}
		if ( v && cur && v.n === cur.n && v.d === cur.d ) {
			return;
		}
		if ( ! v ) {
			return;
		}
		stop();
		start( v );
	}
	function openOverlay( name ) {
		if ( overlay === name ) {
			return;
		}
		stop();
		overlay = name;
		start( { n: name, d: '' } );
	}
	function closeOverlay() {
		if ( ! overlay ) {
			return;
		}
		stop();
		overlay = null;
		start( fromHash() );
	}
	window.addEventListener( 'hashchange', route );

	/* ---------- actions ---------- */
	var MAP = { toggle: 'play', ctxShare: 'share', google: 'signin', copyBank: 'copy_bank', closeBanner: 'banner', saveGoal: 'goal', bgs: 'bg_sound', tTarget: 'tasbih', tReset: 'tasbih', playColl: 'play', shufflePlay: 'play', shuffleColl: 'play', playRec: 'play', 'continue': 'play', readListen: 'play' };
	document.addEventListener( 'click', function ( e ) {
		var el = e.target.closest && e.target.closest( '[data-act],[data-alarm],[data-city],[data-bg],[data-dhikr],[data-zakat],[data-open],[data-rec]' );
		if ( ! el ) {
			return;
		}
		var ds = el.dataset;
		if ( ds.act ) {
			if ( ds.act === 'openFull' ) {
				return openOverlay( 'player' );
			}
			if ( ds.act === 'mushaf' ) {
				return openOverlay( 'mushaf' );
			}
			if ( ds.act === 'closeFull' ) {
				return closeOverlay();
			}
			var n = MAP[ ds.act ] || ds.act.replace( /([A-Z])/g, '_$1' ).toLowerCase();
			if ( /^[a-z][a-z0-9_]{0,31}$/.test( n ) && [ 'back', 'picker', 'vol', 'vol2', 'exp', 'bio' ].indexOf( ds.act ) < 0 ) {
				push( 'a', n, ds.act !== n ? ds.act : '' );
			}
		} else if ( ds.alarm ) {
			push( 'a', 'alarm', ds.alarm );
		} else if ( ds.city ) {
			push( 'a', 'city', ( el.textContent || '' ).trim() );
		} else if ( ds.bg ) {
			push( 'a', 'bg_sound', ds.bg );
		} else if ( ds.dhikr !== undefined ) {
			push( 'a', 'tasbih' );
		} else if ( ds.zakat !== undefined ) {
			push( 'a', 'zakat' );
		} else if ( ds.open === 'donate' ) {
			push( 'a', 'donate' );
		} else if ( ds.rec ) {
			push( 'a', 'reciter_set', ds.rec );
		}
	}, true );
	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.id === 'lang' ) {
			push( 'a', 'lang', t.value );
		} else if ( t.type === 'search' || /q$/.test( t.id || '' ) ) {
			var q = ( t.value || '' ).trim();
			if ( q.length > 1 ) {
				push( 'a', 'search', q.slice( 0, 40 ) );
			}
		}
	}, true );
	window.addEventListener( 'appinstalled', function () {
		push( 'a', 'install' );
	} );

	/* ---------- visibility and sending ---------- */
	var paused = null;
	document.addEventListener( 'visibilitychange', function () {
		if ( document.hidden ) {
			// Close the current view with the time spent so far, and send.
			paused = cur ? { n: cur.n, d: cur.d } : null;
			stop();
			visible = false;
			flush( true );
		} else {
			visible = true;
			if ( paused && ! cur ) {
				start( paused );
			}
			paused = null;
		}
	} );
	window.addEventListener( 'pagehide', function () {
		stop();
		flush( true );
	} );
	// Send queued events every 15 s, and a heartbeat every 30 s while the app is open,
	// so the dashboard's "live now" view knows who is here and where.
	var tick = 0;
	setInterval( function () {
		tick++;
		flush( false, visible && tick % 2 === 0 );
	}, 15000 );

	start( fromHash() );
	setTimeout( function () {
		flush( false, true );
	}, 1500 );
}() );
