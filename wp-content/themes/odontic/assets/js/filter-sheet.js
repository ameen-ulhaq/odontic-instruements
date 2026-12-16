/**
 * Mobile filter sheet: nothing is applied until "Show N results" is tapped.
 * WooCommerce's Product Filters block navigates on every change; inside the
 * open sheet we hold those events back, keep our own selection, and navigate once.
 */
( function () {
	var mq = window.matchMedia( '(max-width: 781px)' );
	var timer, seq = 0, sel = {};
	var isOn = function ( c ) { return c.id in sel ? sel[ c.id ] : c.checked; };
	var root = function ( el ) { return el && el.closest ? el.closest( '.wc-block-product-filters__overlay' ) : null; };
	var active = function ( el ) { return mq.matches && root( el ); };

	// Hold back WooCommerce's own navigation (capture phase runs before its handlers).
	[ 'change', 'mouseup', 'keyup', 'touchend' ].forEach( function ( type ) {
		document.addEventListener( type, function ( e ) {
			var t = e.target;
			if ( ! active( t ) || ! t.matches ) { return; }
			if ( t.matches( '.wc-block-product-filter-checkbox-list__input, input[type="range"], .wc-block-product-filter-price-slider__content input[type="text"]' ) ) {
				e.stopPropagation();
				if ( type === 'change' && t.type === 'checkbox' ) { sel[ t.id ] = t.checked; }
				if ( type === 'change' || type === 'keyup' || type === 'mouseup' || type === 'touchend' ) { schedule( t ); }
			}
		}, true );
	} );

	// Toggle and "All products" are links; in the sheet they only change the selection.
	document.addEventListener( 'click', function ( e ) {
		var a = e.target.closest && e.target.closest( '.odt-onsale__link, .odt-cat-all, .odt-cattree__check, .odt-cattree__all a' );
		if ( ! a || ! active( a ) ) { return; }
		e.preventDefault();
		if ( a.classList.contains( 'odt-onsale__link' ) ) {
			var on = a.parentNode.classList.toggle( 'is-on' );
			a.setAttribute( 'aria-checked', on ? 'true' : 'false' );
		} else if ( a.classList.contains( 'odt-cattree__check' ) ) {
			var chk = a.classList.toggle( 'is-checked' );
			a.setAttribute( 'aria-checked', chk ? 'true' : 'false' );
		} else if ( a.closest( '.odt-cattree__all' ) ) {
			root( a ).querySelectorAll( '.odt-cattree__check.is-checked' ).forEach( function ( c ) { c.classList.remove( 'is-checked' ); c.setAttribute( 'aria-checked', 'false' ); } );
		} else {
			var sheet = root( a );
			sheet.querySelectorAll( '.odt-filter--cat input[type="checkbox"]' ).forEach( function ( c ) { c.checked = false; sel[ c.id ] = false; } );
		}
		schedule( a );
	}, true );

	function paramFor( input ) {
		var item = input.closest( '[data-wp-context]' );
		var ctx = {};
		try { ctx = JSON.parse( item.getAttribute( 'data-wp-context' ) ).item || {}; } catch ( err ) {}
		var type = ( ctx.type || '' ).replace( 'taxonomy/', '' );
		if ( ! type ) { return null; }
		return { name: type === 'product_cat' ? 'categories' : 'filter_' + type, value: input.value };
	}

	function build( sheet ) {
		var url = new URL( window.location.href );
		url.pathname = url.pathname.replace( /\/page\/\d+\/?/, '/' );
		[ 'categories', 'odt_cat', 'min_price', 'max_price', 'on_sale', 'paged' ].forEach( function ( k ) { url.searchParams.delete( k ); } );
		Array.from( url.searchParams.keys() ).forEach( function ( k ) { if ( k.indexOf( 'filter_' ) === 0 ) { url.searchParams.delete( k ); } } );
		var groups = {};
		sheet.querySelectorAll( '.wc-block-product-filter-checkbox-list__input' ).forEach( function ( c ) {
			if ( ! isOn( c ) ) { return; }
			var p = paramFor( c );
			if ( p ) { ( groups[ p.name ] = groups[ p.name ] || [] ).push( p.value ); }
		} );
		Object.keys( groups ).forEach( function ( k ) { url.searchParams.set( k, groups[ k ].join( ',' ) ); } );
		var min = sheet.querySelector( 'input.min[type="range"]' ), max = sheet.querySelector( 'input.max[type="range"]' );
		if ( min && +min.value > +min.min ) { url.searchParams.set( 'min_price', min.value ); }
		if ( max && +max.value < +max.max ) { url.searchParams.set( 'max_price', max.value ); }
		var slugs = Array.from( sheet.querySelectorAll( '.odt-cattree__check.is-checked' ) ).map( function ( c ) { return c.getAttribute( 'data-slug' ); } );
		if ( slugs.length ) { url.searchParams.set( 'odt_cat', slugs.join( ',' ) ); }
		if ( sheet.querySelector( '.odt-onsale.is-on' ) ) { url.searchParams.set( 'on_sale', '1' ); }
		return url.toString();
	}

	function label( sheet, n ) {
		var b = sheet.querySelector( '.wc-block-product-filters__apply span' );
		if ( b ) { b.textContent = 'Show ' + n + ' result' + ( n === 1 ? '' : 's' ); }
	}

	function schedule( el ) {
		var sheet = root( el );
		clearTimeout( timer );
		setTimeout( function () { sheet.querySelectorAll( '.wc-block-product-filter-checkbox-list__input' ).forEach( function ( c ) { if ( c.id in sel ) { c.checked = sel[ c.id ]; } } ); }, 50 );
		timer = setTimeout( function () {
			var my = ++seq;
			fetch( build( sheet ), { credentials: 'same-origin' } ).then( function ( r ) { return r.text(); } ).then( function ( html ) {
				if ( my !== seq ) { return; }
				var m = html.match( /woocommerce-result-count[^>]*>[\s\S]*?of\s*(?:<strong>)?(\d+)/ );
				var n = m ? +m[ 1 ] : ( /woocommerce-info|no-products|No products/i.test( html ) ? 0 : null );
				if ( n !== null ) { label( sheet, n ); }
			} ).catch( function () {} );
		}, 250 );
	}

	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest && e.target.closest( '.wc-block-product-filters__apply' );
		if ( ! btn || ! mq.matches ) { return; }
		var sheet = root( btn );
		window.location.assign( build( sheet ) );
	}, true );
}() );
