( function () {
	document.querySelectorAll( '.odt-mega' ).forEach( function ( root ) {
		var tabs = root.querySelectorAll( '.odt-mega__tab' );
		var panels = root.querySelectorAll( '.odt-mega__panel' );
		var header = root.closest( '.odt-header' ) || root;
		function show( id ) {
			tabs.forEach( function ( t ) {
				t.setAttribute( 'aria-expanded', String( t.dataset.panel === id ) );
			} );
			panels.forEach( function ( p ) {
				p.hidden = p.id !== id;
			} );
		}
		function hide() {
			show( null );
		}
		tabs.forEach( function ( t ) {
			t.addEventListener( 'mouseenter', function () { show( t.dataset.panel ); } );
			t.addEventListener( 'focus', function () { show( t.dataset.panel ); } );
		} );
		header.addEventListener( 'mouseleave', hide );
		document.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Escape' ) { hide(); }
		} );
		root.addEventListener( 'focusout', function ( e ) {
			if ( ! root.contains( e.relatedTarget ) ) { hide(); }
		} );
	} );
} )();
