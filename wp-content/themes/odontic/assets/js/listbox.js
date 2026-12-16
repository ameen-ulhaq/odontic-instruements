/**
 * Custom listbox for the sort select and the wholesale "Product interest" select.
 * The native <select> stays in the DOM (hidden) and receives value + change events,
 * so WooCommerce sorting and Fluent Forms keep working. The list always opens below the field.
 */
( function () {
	var SELECTORS = '.odt-shopgrid .woocommerce-ordering select, .odt-wholesale select';
	var uid = 0;

	function enhance( select ) {
		if ( select.dataset.odtListbox ) { return; }
		select.dataset.odtListbox = '1';
		var id = 'odt-lb-' + ( ++uid );
		var wrap = document.createElement( 'div' );
		wrap.className = 'odt-lb';
		select.parentNode.insertBefore( wrap, select );
		wrap.appendChild( select );
		select.classList.add( 'odt-lb__native' );
		select.tabIndex = -1;
		select.setAttribute( 'aria-hidden', 'true' );

		var btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'odt-lb__btn';
		btn.setAttribute( 'aria-haspopup', 'listbox' );
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.setAttribute( 'aria-controls', id );
		var labelled = select.id && document.querySelector( 'label[for="' + select.id + '"]' );
		if ( labelled ) { btn.setAttribute( 'aria-labelledby', labelled.id || ( labelled.id = id + '-label' ) ); }
		var list = document.createElement( 'ul' );
		list.className = 'odt-lb__list';
		list.id = id;
		list.setAttribute( 'role', 'listbox' );
		list.tabIndex = -1;
		list.hidden = true;
		wrap.appendChild( btn );
		wrap.appendChild( list );

		var items = [], active = -1;
		Array.prototype.forEach.call( select.options, function ( o, i ) {
			var li = document.createElement( 'li' );
			li.setAttribute( 'role', 'option' );
			li.id = id + '-' + i;
			li.textContent = o.textContent;
			li.dataset.value = o.value;
			if ( o.disabled ) { li.setAttribute( 'aria-disabled', 'true' ); }
			list.appendChild( li );
			items.push( li );
		} );

		function sync() {
			var i = select.selectedIndex;
			btn.textContent = i >= 0 ? select.options[ i ].textContent : '';
			btn.classList.toggle( 'is-placeholder', i <= 0 && ! select.value );
			items.forEach( function ( li, n ) { li.setAttribute( 'aria-selected', n === i ? 'true' : 'false' ); } );
		}
		function setActive( n ) {
			if ( n < 0 || n >= items.length ) { return; }
			active = n;
			items.forEach( function ( li, k ) { li.classList.toggle( 'is-active', k === n ); } );
			list.setAttribute( 'aria-activedescendant', items[ n ].id );
			items[ n ].scrollIntoView( { block: 'nearest' } );
		}
		function open() {
			list.hidden = false;
			btn.setAttribute( 'aria-expanded', 'true' );
			wrap.classList.add( 'is-open' );
			setActive( Math.max( select.selectedIndex, 0 ) );
		}
		function close( focus ) {
			list.hidden = true;
			btn.setAttribute( 'aria-expanded', 'false' );
			wrap.classList.remove( 'is-open' );
			if ( focus ) { btn.focus(); }
		}
		function choose( n ) {
			if ( items[ n ].getAttribute( 'aria-disabled' ) ) { return; }
			var changed = select.selectedIndex !== n;
			select.selectedIndex = n;
			sync();
			close( true );
			if ( changed ) { select.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }
		}

		btn.addEventListener( 'click', function () { list.hidden ? open() : close(); } );
		btn.addEventListener( 'keydown', function ( e ) {
			if ( [ 'ArrowDown', 'ArrowUp', 'Enter', ' ' ].indexOf( e.key ) > -1 ) {
				e.preventDefault();
				if ( list.hidden ) { open(); } else if ( e.key === 'Enter' || e.key === ' ' ) { choose( active ); } else { setActive( active + ( e.key === 'ArrowDown' ? 1 : -1 ) ); }
			} else if ( e.key === 'Escape' && ! list.hidden ) { e.preventDefault(); close(); }
			else if ( ! list.hidden && e.key === 'Home' ) { e.preventDefault(); setActive( 0 ); }
			else if ( ! list.hidden && e.key === 'End' ) { e.preventDefault(); setActive( items.length - 1 ); }
			else if ( e.key === 'Tab' ) { close(); }
			else if ( e.key.length === 1 ) {
				var k = e.key.toLowerCase();
				for ( var j = 1; j <= items.length; j++ ) {
					var n = ( ( list.hidden ? select.selectedIndex : active ) + j ) % items.length;
					if ( items[ n ].textContent.trim().toLowerCase().indexOf( k ) === 0 ) { list.hidden ? choose( n ) : setActive( n ); break; }
				}
			}
		} );
		list.addEventListener( 'mousedown', function ( e ) { e.preventDefault(); } );
		list.addEventListener( 'click', function ( e ) {
			var li = e.target.closest( 'li' );
			if ( li ) { choose( items.indexOf( li ) ); }
		} );
		list.addEventListener( 'mousemove', function ( e ) {
			var li = e.target.closest( 'li' );
			if ( li ) { setActive( items.indexOf( li ) ); }
		} );
		document.addEventListener( 'click', function ( e ) { if ( ! wrap.contains( e.target ) ) { close(); } } );
		select.addEventListener( 'change', sync );
		if ( select.form ) { select.form.addEventListener( 'reset', function () { setTimeout( sync ); } ); }
		sync();
	}

	function run() { document.querySelectorAll( SELECTORS ).forEach( enhance ); }
	if ( document.readyState === 'loading' ) { document.addEventListener( 'DOMContentLoaded', run ); } else { run(); }
	new MutationObserver( run ).observe( document.body, { childList: true, subtree: true } );
}() );
