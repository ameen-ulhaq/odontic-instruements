/* Product page: variation state, price, stock, multi-buy, add to cart. UI widgets live in pdp-ui.js. */
( function () {
	var root = document.querySelector( '[data-pdp]' );
	if ( ! root ) { return; }
	var cfg = JSON.parse( root.getAttribute( 'data-cfg' ) );
	root.classList.add( 'is-js' );
	var $ = function ( s, c ) { return ( c || root ).querySelector( s ); };
	var form = $( '[data-form]' ), qtyEl = $( '[data-qty]' ), addBtn = $( '[data-add]' ), natives = [].slice.call( root.querySelectorAll( '[data-native]' ) );
	var F = Math.pow( 10, cfg.dec );
	var state = { v: null, qty: 1 };
	var api = window.odtPdp = { cfg: cfg, state: state, listeners: [] };

	function num( n ) {
		var s = Math.abs( n ).toFixed( cfg.dec ).split( '.' );
		s[ 0 ] = s[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, cfg.tsep );
		return s.join( cfg.dsep );
	}
	api.money = function ( n ) { return cfg.fmt.replace( '%1$s', cfg.sym ).replace( '%2$s', num( n ) ); };
	// Same rounding as PHP odontic_round_unit(): integer minor units.
	api.unit = function ( price, pct ) { return Math.round( Math.round( price * F ) * ( 1000 - Math.round( pct * 10 ) ) / 1000 + 1e-9 ) / F; };
	api.pct = function ( qty ) {
		var p = 0;
		cfg.tiers.forEach( function ( t ) { if ( qty >= t[ 0 ] ) { p = t[ 1 ]; } } );
		return p;
	};
	function mbOn() { return cfg.tiers.length && ! ( state.v && state.v.stock === 'outofstock' ) && ! ( state.v && state.v.sale && ! cfg.applySale ); }
	function pctFor( q ) { return mbOn() ? api.pct( q ) : 0; }

	function match() {
		var vals = {};
		natives.forEach( function ( n ) { vals[ n.name ] = n.value; } );
		var found = null, complete = natives.every( function ( n ) { return n.value; } );
		if ( ! cfg.variable ) { return cfg.vars[ 0 ]; }
		if ( ! complete ) { return null; }
		cfg.vars.forEach( function ( v ) {
			if ( found ) { return; }
			if ( Object.keys( vals ).every( function ( k ) { return ! v.attrs[ k ] || v.attrs[ k ] === vals[ k ]; } ) ) { found = v; }
		} );
		return found;
	}

	function maxQty() {
		var v = state.v;
		if ( v && v.qty !== null && ! v.back ) { return Math.max( 0, v.qty ); }
		return 99;
	}

	function stockInfo( v ) {
		if ( ! v ) { return null; }
		if ( v.stock === 'outofstock' ) { return [ 'out', 'Out of stock' ]; }
		if ( v.stock === 'onbackorder' || ( v.back && v.qty !== null && v.qty <= 0 ) ) { return [ 'back', 'Available on backorder' ]; }
		if ( v.qty !== null && v.qty <= cfg.low ) { return [ 'low', 'Only ' + v.qty + ' left' ]; }
		return [ 'in', 'In stock \u00b7 ships in 1 to 2 business days' ];
	}
	api.stockInfo = stockInfo;

	function render() {
		var v = state.v, q = state.qty;
		// Price
		var pl = $( '[data-priceline]' );
		if ( v ) {
			pl.innerHTML = ( v.sale && v.reg > v.price ? '<del class="pdp-was">' + api.money( v.reg ) + '</del>' : '' ) + '<span class="pdp-price" data-price>' + api.money( v.price ) + '</span><span class="pdp-per">per piece</span>';
		} else {
			pl.innerHTML = '<span class="pdp-price" data-price>' + api.money( cfg.range[ 0 ] ) + ( cfg.range[ 1 ] > cfg.range[ 0 ] ? ' to ' + api.money( cfg.range[ 1 ] ) : '' ) + '</span>';
		}
		// Stock + SKU
		var si = stockInfo( v ), st = $( '[data-stock]' );
		st.className = 'pdp-stock' + ( si ? ' is-' + si[ 0 ] : '' );
		st.innerHTML = si ? '<i></i>' + si[ 1 ] : '';
		var sku = ( v && v.sku ) || cfg.sku, sw = $( '[data-skuwrap]' );
		sw.hidden = ! sku; $( '[data-sku]' ).textContent = sku || '';
		// Quantity limits
		var mx = maxQty();
		qtyEl.max = mx || 1;
		if ( q > mx && mx > 0 ) { q = state.qty = mx; qtyEl.value = q; }
		// Button state
		var can = ! cfg.variable || v, label = 'Add to cart', dis = false;
		if ( cfg.variable && ! v ) { label = 'Select ' + ( /^[aeiou]/i.test( cfg.attrs[ 0 ].label ) ? 'an ' : 'a ' ) + cfg.attrs[ 0 ].label.toLowerCase(); dis = true; }
		else if ( v && ( v.stock === 'outofstock' || mx === 0 ) ) { label = 'Out of stock'; dis = true; }
		var unitP = v ? api.unit( v.price, pctFor( q ) ) : 0;
		var total = unitP * q, base = v ? v.price * q : 0;
		if ( ! dis ) { label = 'Add to cart \u00b7 ' + api.money( total ); }
		$( '[data-addlabel]' ).textContent = label;
		addBtn.disabled = dis;
		// Multi-buy rows
		var mb = $( '[data-mb]' );
		var box = mb && mb.closest( '.pdp-field' );
		if ( mb ) {
			box.hidden = ! mbOn();
			var rows = [ [ 1, 0, 'Buy 1' ] ].concat( cfg.tiers.map( function ( t ) { return [ t[ 0 ], t[ 1 ], t[ 0 ] >= cfg.tiers[ cfg.tiers.length - 1 ][ 0 ] ? 'Buy ' + t[ 0 ] + ' or more' : 'Buy ' + t[ 0 ] ]; } ) );
			var cur = pctFor( q ), last = rows[ rows.length - 1 ][ 0 ];
			var activeN = rows.reduce( function ( a, r ) { return ( r[ 0 ] === last ? q >= last : q === r[ 0 ] ) ? r[ 0 ] : a; }, 0 );
			mb.innerHTML = '';
			rows.forEach( function ( r, i ) {
				var on = r[ 0 ] === activeN, b = document.createElement( 'button' );
				b.type = 'button'; b.setAttribute( 'role', 'radio' ); b.setAttribute( 'aria-checked', on ? 'true' : 'false' ); b.tabIndex = on || ( ! activeN && i === 0 ) ? 0 : -1;
				b.dataset.n = r[ 0 ]; b.className = 'pdp-mb__row' + ( on ? ' is-on' : '' );
				var each = v ? api.unit( v.price, r[ 1 ] ? ( mbOn() ? r[ 1 ] : 0 ) : 0 ) : 0;
				b.innerHTML = '<i></i><span>' + r[ 2 ] + '</span><span>' + ( v ? api.money( each ) + ' each' + ( r[ 1 ] ? ' \u00b7 save ' + r[ 1 ] + '%' : '' ) : ( r[ 1 ] ? 'Save ' + r[ 1 ] + '%' : '' ) ) + '</span>';
				mb.appendChild( b );
			} );
		}
		// Save line + nudge
		var sv = $( '[data-save]' ), h = '';
		if ( v && ! dis ) {
			var pc = pctFor( q );
			if ( pc ) { h += '<span class="pdp-save__y">You save ' + api.money( base - total ) + ' (' + pc + '%)</span>'; }
			if ( mbOn() ) {
				var nx = cfg.tiers.filter( function ( t ) { return q < t[ 0 ]; } )[ 0 ];
				h += '<span class="pdp-save__n">' + ( nx ? 'Add ' + ( nx[ 0 ] - q ) + ' more to save ' + nx[ 1 ] + '%' : 'Best multi-buy price applied' ) + '</span>';
			}
		}
		if ( ! sv.dataset.keep ) { sv.innerHTML = h; }
		// Sticky + specs
		var stt = $( '[data-stickytotal]' ), sl = $( '[data-stickylabel]' );
		if ( stt ) { stt.textContent = v && ! dis ? api.money( total ) : '\u2014'; sl.textContent = dis ? ( cfg.variable && ! v ? 'Select' : 'Unavailable' ) : 'Add to cart'; $( '[data-stickyadd]' ).disabled = dis; }
		[ [ 'len', cfg.lenUnit ], [ 'wt', cfg.wtUnit ] ].forEach( function ( k ) {
			var el = $( '[data-spec="' + k[ 0 ] + '"]' ); if ( ! el ) { return; }
			var vals = cfg.vars.map( function ( x ) { return parseFloat( x[ k[ 0 ] ] ); } ).filter( function ( n ) { return ! isNaN( n ); } );
			var f = function ( n ) { return ( k[ 0 ] === 'len' ? n.toFixed( 1 ) : String( n ) ).replace( '.', cfg.dsep ); };
			el.textContent = v && v[ k[ 0 ] ] !== '' ? f( parseFloat( v[ k[ 0 ] ] ) ) + ' ' + k[ 1 ] : ( vals.length ? ( Math.min.apply( 0, vals ) === Math.max.apply( 0, vals ) ? f( vals[ 0 ] ) : f( Math.min.apply( 0, vals ) ) + ' to ' + f( Math.max.apply( 0, vals ) ) ) + ' ' + k[ 1 ] : '' );
		} );
		var vid = $( '[data-vid]' ); if ( vid ) { vid.value = v ? v.id : ''; }
		api.listeners.forEach( function ( f ) { f( state ); } );
	}
	api.render = render;

	function pick() {
		var prev = state.v ? state.v.id : 0;
		state.v = match();
		if ( ( state.v ? state.v.id : 0 ) !== prev ) { var s = $( '[data-save]' ); delete s.dataset.keep; }
		render();
		if ( ( state.v ? state.v.id : 0 ) !== prev && api.gallery ) { api.gallery( state.v ? String( state.v.id ) : '0' ); }
	}
	api.select = function ( name, value ) {
		natives.forEach( function ( n ) { if ( n.name === name ) { n.value = value; } } );
		pick();
	};
	natives.forEach( function ( n ) { n.addEventListener( 'change', pick ); } );

	function setQty( n ) {
		n = Math.max( 1, Math.min( maxQty() || 1, n || 1, 99 ) );
		state.qty = n; qtyEl.value = n; render();
	}
	$( '[data-dec]' ).addEventListener( 'click', function () { setQty( state.qty - 1 ); } );
	$( '[data-inc]' ).addEventListener( 'click', function () { setQty( state.qty + 1 ); } );
	qtyEl.addEventListener( 'input', function () { if ( qtyEl.value !== '' ) { setQty( parseInt( qtyEl.value, 10 ) ); } } );
	qtyEl.addEventListener( 'blur', function () { qtyEl.value = state.qty; } );
	var mbEl = $( '[data-mb]' );
	if ( mbEl ) {
		mbEl.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '[role=radio]' ); if ( ! b ) { return; }
			var n = parseInt( b.dataset.n, 10 ), last = cfg.tiers[ cfg.tiers.length - 1 ][ 0 ];
			setQty( n >= last ? Math.max( state.qty, last ) : n );
			var again = mbEl.querySelector( '.is-on' ); if ( again ) { again.focus(); }
		} );
		mbEl.addEventListener( 'keydown', function ( e ) {
			var k = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[ e.key ]; if ( ! k ) { return; }
			e.preventDefault();
			var rows = [].slice.call( mbEl.children ), i = rows.indexOf( document.activeElement );
			var t = rows[ ( i + k + rows.length ) % rows.length ]; t.click();
		} );
	}

	/* Add to cart: Store API (header mini cart refreshes), native form POST as the fallback. */
	function err( msg ) { var e = $( '[data-err]' ); e.textContent = msg || ''; e.hidden = ! msg; }
	function validate() {
		err( '' );
		if ( cfg.variable && ! state.v ) { err( 'Please choose ' + ( /^[aeiou]/i.test( cfg.attrs[ 0 ].label ) ? 'an ' : 'a ' ) + cfg.attrs[ 0 ].label.toLowerCase() + ' before adding to cart.' ); return false; }
		var q = parseInt( qtyEl.value, 10 );
		if ( ! q || q < 1 ) { err( 'Enter a quantity of 1 or more.' ); return false; }
		if ( q > maxQty() ) { err( 'Only ' + maxQty() + ' available in stock.' ); return false; }
		return true;
	}
	function submit( e ) {
		if ( e ) { e.preventDefault(); }
		if ( ! validate() ) { return; }
		var btn = addBtn, lab = $( '[data-addlabel]' ), old = lab.textContent;
		btn.disabled = true; lab.textContent = 'Adding\u2026';
		var v = state.v, base = '/wp-json/wc/store/v1/cart';
		fetch( base, { credentials: 'same-origin' } ).then( function ( r ) {
			var nonce = r.headers.get( 'Nonce' ) || r.headers.get( 'X-WC-Store-API-Nonce' );
			var body = { id: v.id, quantity: state.qty, variation: cfg.variable ? natives.map( function ( n ) { return { attribute: n.name.replace( /^attribute_/, '' ), value: n.value }; } ) : [] };
			return fetch( base + '/add-item', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Nonce: nonce }, body: JSON.stringify( body ) } );
		} ).then( function ( r ) { return r.json().then( function ( j ) { return { ok: r.ok, j: j }; } ); } ).then( function ( res ) {
			btn.disabled = false; lab.textContent = old;
			if ( ! res.ok ) { err( ( res.j && res.j.message ? res.j.message.replace( /<[^>]+>/g, '' ) : 'Could not add to cart.' ) ); render(); return; }
			var sv = $( '[data-save]' ); sv.dataset.keep = '1';
			sv.innerHTML = '<span class="pdp-save__y">Added to cart. <a href="' + ( window.odtCartUrl || '/cart/' ) + '">View cart</a></span>';
			document.body.dispatchEvent( new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true, cancelable: true } ) );
			setTimeout( function () { delete sv.dataset.keep; render(); }, 6000 );
			render();
		} ).catch( function () { form.removeEventListener( 'submit', submit ); form.submit(); } );
	}
	form.addEventListener( 'submit', submit );
	var sb = $( '[data-stickyadd]' ); if ( sb ) { sb.addEventListener( 'click', submit ); }

	state.v = match();
	state.qty = 1;
	render();
}() );
