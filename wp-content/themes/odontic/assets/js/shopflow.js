( function () {
	var el = document.querySelector( '.odt-cart__count' );
	if ( el && window.wp && wp.data ) {
		var last = null;
		var update = function () {
			var s = wp.data.select( 'wc/store/cart' );
			if ( ! s || ! s.getCartData ) { return; }
			var n = s.getCartData().itemsCount;
			if ( typeof n !== 'number' || n === last ) { return; }
			last = n;
			el.textContent = n === 0 ? '' : n + ( n === 1 ? ' item' : ' items' ) + ' in your cart';
		};
		wp.data.subscribe( update );
		update();
	}
}() );

( function () {
	'use strict';
	var ph = { username: 'name@company.com', password: 'Password', reg_email: 'name@company.com', reg_password: 'Create a password', user_login: 'name@company.com' };
	Object.keys( ph ).forEach( function ( id ) {
		var el = document.getElementById( id );
		if ( el && ! el.placeholder ) { el.placeholder = ph[ id ]; }
	} );
}() );
