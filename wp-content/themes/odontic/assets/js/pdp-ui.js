/* Product page widgets: gallery, instrument listbox, tabs/accordion, quote dialog, sticky bar. */
( function () {
	var root = document.querySelector( '[data-pdp]' ), api = window.odtPdp;
	if ( ! root || ! api ) { return; }
	var cfg = api.cfg, $ = function ( s, c ) { return ( c || root ).querySelector( s ); };

	/* ---------- Gallery ---------- */
	var gal = $( '[data-gallery]' ), thumbs = $( '[data-thumbs]' ), main = $( '[data-main]' ), list = [], idx = 0;
	function show( i, focus ) {
		if ( ! list.length || ! main.querySelector( 'img' ) ) { return; }
		idx = ( i + list.length ) % list.length;
		var im = list[ idx ], img = main.querySelector( 'img' );
		img.src = im.src; img.srcset = im.srcset; img.width = im.w; img.height = im.h; img.alt = im.alt || img.alt;
		[].slice.call( thumbs.children ).forEach( function ( b, n ) {
			b.classList.toggle( 'is-on', n === idx ); b.setAttribute( 'aria-selected', n === idx ? 'true' : 'false' ); b.tabIndex = n === idx ? 0 : -1;
			if ( n === idx && focus ) { b.focus(); b.scrollIntoView( { block: 'nearest', inline: 'nearest' } ); }
		} );
	}
	function build( key ) {
		list = cfg.gal[ key ] && cfg.gal[ key ].length ? cfg.gal[ key ] : cfg.gal[ '0' ];
		thumbs.innerHTML = '';
		gal.classList.toggle( 'is-single', list.length < 2 );
		thumbs.hidden = list.length < 2;
		if ( list.length > 1 ) {
			list.forEach( function ( im, n ) {
				var b = document.createElement( 'button' );
				b.type = 'button'; b.className = 'pdp-thumb'; b.setAttribute( 'role', 'tab' ); b.setAttribute( 'aria-label', 'Show image ' + ( n + 1 ) );
				b.innerHTML = '<img alt="" width="72" height="72" loading="lazy" decoding="async">'; b.firstChild.src = im.thumb;
				thumbs.appendChild( b );
			} );
		}
		show( 0 );
	}
	api.gallery = build;
	var defKey = String( cfg.default || 0 );
	build( cfg.gal[ defKey ] ? defKey : '0' );
	thumbs.addEventListener( 'click', function ( e ) { var b = e.target.closest( '.pdp-thumb' ); if ( b ) { show( [].indexOf.call( thumbs.children, b ) ); } } );
	thumbs.addEventListener( 'focusin', function ( e ) { var b = e.target.closest( '.pdp-thumb' ); if ( b ) { var n = [].indexOf.call( thumbs.children, b ); if ( n !== idx ) { show( n ); } } } );
	thumbs.addEventListener( 'keydown', function ( e ) {
		var d = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[ e.key ];
		if ( e.key === 'Home' ) { d = -idx; } if ( e.key === 'End' ) { d = list.length - 1 - idx; }
		if ( d === undefined ) { return; }
		e.preventDefault(); show( idx + d, true );
	} );
	var tx = null;
	main.addEventListener( 'touchstart', function ( e ) { tx = e.touches[ 0 ].clientX; }, { passive: true } );
	main.addEventListener( 'touchend', function ( e ) {
		if ( tx === null || list.length < 2 ) { return; }
		var dx = e.changedTouches[ 0 ].clientX - tx; tx = null;
		if ( Math.abs( dx ) > 40 ) { show( idx + ( dx < 0 ? 1 : -1 ), false ); }
	}, { passive: true } );

	/* ---------- Instrument listbox over the native select ---------- */
	var wrap = $( '[data-lb]' );
	if ( wrap && cfg.attrs ) {
		var field = wrap.closest( '.pdp-field' ), native = $( '[data-native]', field ), btn = $( '.pdp-lb__btn', wrap ), box = $( '[role=listbox]', wrap ), val = $( '[data-lbval]', wrap );
		var a0 = cfg.attrs[ 0 ], opts = [], active = -1, typed = '', tt;
		wrap.hidden = false; field.classList.add( 'has-lb' );
		a0.options.forEach( function ( o, i ) {
			var vs = cfg.vars.filter( function ( v ) { return ! v.attrs[ a0.key ] || v.attrs[ a0.key ] === o[ 0 ]; } );
			var ins = vs.filter( function ( v ) { return v.stock !== 'outofstock'; } ), pv = ( ins[ 0 ] || vs[ 0 ] );
			var g = pv && cfg.gal[ String( pv.id ) ] && cfg.gal[ String( pv.id ) ][ 0 ];
			var el = document.createElement( 'div' );
			el.setAttribute( 'role', 'option' ); el.id = 'pdp-opt-' + i; el.dataset.value = o[ 0 ]; el.className = 'pdp-opt';
			var oos = ! ins.length; if ( oos ) { el.setAttribute( 'aria-disabled', 'true' ); el.classList.add( 'is-oos' ); }
			el.innerHTML = '<span class="pdp-opt__img">' + ( g ? '<img alt="" width="48" height="48" loading="lazy" src="' + g.thumb + '">' : '' ) + '</span><span class="pdp-opt__n"></span><span class="pdp-opt__p"></span>';
			$( '.pdp-opt__n', el ).textContent = o[ 1 ];
			$( '.pdp-opt__p', el ).textContent = oos ? 'Out of stock' : ( pv ? api.money( pv.price ) : '' );
			box.appendChild( el ); opts.push( el );
		} );
		var open = function () { box.hidden = false; btn.setAttribute( 'aria-expanded', 'true' ); setActive( Math.max( 0, opts.findIndex( function ( o ) { return o.dataset.value === native.value; } ) ) ); box.focus(); };
		var close = function ( back ) { box.hidden = true; btn.setAttribute( 'aria-expanded', 'false' ); if ( back ) { btn.focus(); } };
		var setActive = function ( i ) {
			active = i; opts.forEach( function ( o, n ) { o.classList.toggle( 'is-active', n === i ); } );
			box.setAttribute( 'aria-activedescendant', opts[ i ].id ); opts[ i ].scrollIntoView( { block: 'nearest' } );
		};
		var choose = function ( i ) {
			if ( opts[ i ].getAttribute( 'aria-disabled' ) ) { return; }
			api.select( native.name, opts[ i ].dataset.value ); close( true );
		};
		var sync = function () {
			var cur = native.value; val.textContent = 'Select';
			opts.forEach( function ( o ) { var on = o.dataset.value === cur; o.setAttribute( 'aria-selected', on ? 'true' : 'false' ); if ( on ) { val.textContent = $( '.pdp-opt__n', o ).textContent; } } );
		};
		api.listeners.push( sync ); sync();
		btn.addEventListener( 'click', function () { box.hidden ? open() : close( true ); } );
		btn.addEventListener( 'keydown', function ( e ) { if ( [ 'ArrowDown', 'ArrowUp' ].indexOf( e.key ) > -1 ) { e.preventDefault(); open(); } } );
		box.addEventListener( 'click', function ( e ) { var o = e.target.closest( '[role=option]' ); if ( o ) { choose( opts.indexOf( o ) ); } } );
		box.addEventListener( 'keydown', function ( e ) {
			var k = e.key;
			if ( k === 'ArrowDown' ) { setActive( Math.min( opts.length - 1, active + 1 ) ); }
			else if ( k === 'ArrowUp' ) { setActive( Math.max( 0, active - 1 ) ); }
			else if ( k === 'Home' ) { setActive( 0 ); } else if ( k === 'End' ) { setActive( opts.length - 1 ); }
			else if ( k === 'Enter' || ( k === ' ' && ! typed ) ) { choose( active ); }
			else if ( k === 'Escape' ) { close( true ); } else if ( k === 'Tab' ) { close( false ); return; }
			else if ( k.length === 1 ) {
				typed += k.toLowerCase(); clearTimeout( tt ); tt = setTimeout( function () { typed = ''; }, 600 );
				var hit = opts.findIndex( function ( o ) { return $( '.pdp-opt__n', o ).textContent.toLowerCase().indexOf( typed ) === 0; } ); if ( hit > -1 ) { setActive( hit ); }
			} else { return; }
			e.preventDefault();
		} );
		document.addEventListener( 'click', function ( e ) { if ( ! box.hidden && ! wrap.contains( e.target ) ) { close( false ); } } );
	}

	/* ---------- Tabs (desktop) and accordion (mobile) ---------- */
	var tabs = $( '[data-tabs]' );
	if ( tabs ) {
		var tl = [].slice.call( tabs.querySelectorAll( '[role=tab]' ) ), mq = window.matchMedia( '(max-width: 767px)' );
		var panel = function ( id ) { return document.getElementById( 'panel-' + id ); };
		var tab = function ( t, focus ) {
			tl.forEach( function ( x ) { var on = x === t; x.setAttribute( 'aria-selected', on ? 'true' : 'false' ); x.tabIndex = on ? 0 : -1; panel( x.id.slice( 4 ) ).classList.toggle( 'is-on', on ); } );
			if ( focus ) { t.focus(); }
		};
		tl.forEach( function ( t ) { t.addEventListener( 'click', function () { tab( t ); history.replaceState( null, '', '#' + t.id ); } ); } );
		$( '.pdp-tablist', tabs ).addEventListener( 'keydown', function ( e ) {
			var d = { ArrowRight: 1, ArrowLeft: -1 }[ e.key ], i = tl.indexOf( document.activeElement );
			if ( e.key === 'Home' ) { d = -i; } if ( e.key === 'End' ) { d = tl.length - 1 - i; }
			if ( d === undefined || i < 0 ) { return; }
			e.preventDefault(); var t = tl[ ( i + d + tl.length ) % tl.length ]; tab( t, true ); history.replaceState( null, '', '#' + t.id );
		} );
		var accs = [].slice.call( tabs.querySelectorAll( '.pdp-acc' ) );
		var openAcc = function ( a, on ) { a.setAttribute( 'aria-expanded', on ? 'true' : 'false' ); panel( a.dataset.acc ).classList.toggle( 'is-open', on ); };
		accs.forEach( function ( a ) { a.addEventListener( 'click', function () { openAcc( a, a.getAttribute( 'aria-expanded' ) !== 'true' ); } ); } );
		if ( accs[ 0 ] ) { openAcc( accs[ 0 ], true ); }
		var deep = function () {
			var m = /^#tab-(description|specifications|shipping)$/.exec( location.hash ); if ( ! m ) { return; }
			var t = document.getElementById( 'tab-' + m[ 1 ] ); if ( ! t ) { return; }
			tab( t ); accs.forEach( function ( a ) { openAcc( a, a.dataset.acc === m[ 1 ] ); } );
			tabs.scrollIntoView( { block: 'start' } );
		};
		deep(); window.addEventListener( 'hashchange', deep );
	}

	/* ---------- Quote dialog ---------- */
	var qb = $( '[data-quote]' ), dlg = $( '[data-dialog]' );
	if ( qb && dlg ) {
		var set = function ( n, v ) { var i = dlg.querySelector( '[name="' + n + '"]' ); if ( i ) { i.value = v; } };
		qb.addEventListener( 'click', function () {
			var v = api.state.v, nat = root.querySelector( '[data-native]' ), inst = '';
			if ( nat && nat.value ) { inst = nat.options[ nat.selectedIndex ].text; }
			set( 'product_title', $( '.pdp-title' ).textContent ); set( 'product_url', location.href.split( '#' )[ 0 ] );
			set( 'product_sku', ( v && v.sku ) || cfg.sku ); set( 'product_instrument', inst );
			dlg.showModal();
		} );
		dlg.addEventListener( 'keydown', function ( e ) {
			if ( e.key !== 'Tab' ) { return; }
			var f = [].slice.call( dlg.querySelectorAll( 'a[href],button:not([disabled]),input:not([type=hidden]):not([disabled]),textarea,select' ) ).filter( function ( x ) { return x.offsetParent !== null; } );
			if ( ! f.length ) { return; }
			var first = f[ 0 ], last = f[ f.length - 1 ];
			if ( e.shiftKey && document.activeElement === first ) { e.preventDefault(); last.focus(); }
			else if ( ! e.shiftKey && document.activeElement === last ) { e.preventDefault(); first.focus(); }
		} );
		dlg.addEventListener( 'click', function ( e ) { if ( e.target === dlg || e.target.closest( '[data-close]' ) ) { dlg.close(); } } );
	}

	/* ---------- Review form + sticky bar ---------- */
	if ( location.hash === '#review_form' || /#comment-/.test( location.hash ) ) { var w = $( '#write-review' ); if ( w && location.hash === '#review_form' ) { w.open = true; } }
	var bar = $( '[data-sticky]' ), mqs = window.matchMedia( '(max-width: 767px)' );
	if ( bar && 'IntersectionObserver' in window ) {
		var add = $( '[data-add]' ), end = $( '.pdp-related' ) || $( '.pdp-reviews' ), vis = true, nearEnd = false;
		var upd = function () { bar.hidden = ! ( mqs.matches && ! vis && ! nearEnd ); };
		new IntersectionObserver( function ( en ) { vis = en[ 0 ].isIntersecting; upd(); } ).observe( add );
		if ( end ) { new IntersectionObserver( function ( en ) { nearEnd = en[ 0 ].isIntersecting && en[ 0 ].boundingClientRect.top < 200; upd(); } ).observe( end ); }
		mqs.addEventListener( 'change', upd );
	}
}() );
