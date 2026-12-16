( function () {
	var links = document.querySelectorAll( '.odt-toc > .odt-toc__list a' );
	if ( ! links.length || ! ( 'IntersectionObserver' in window ) ) { return; }
	var map = {};
	links.forEach( function ( a ) {
		var el = document.getElementById( a.getAttribute( 'href' ).slice( 1 ) );
		if ( el ) { map[ el.id ] = a; }
	} );
	function set( id ) {
		links.forEach( function ( a ) { a.classList.remove( 'is-active' ); } );
		if ( map[ id ] ) { map[ id ].classList.add( 'is-active' ); }
	}
	var heads = Object.keys( map ).map( function ( id ) { return document.getElementById( id ); } );
	function onScroll() {
		var cur = heads[ 0 ];
		heads.forEach( function ( h ) { if ( h.getBoundingClientRect().top < 160 ) { cur = h; } } );
		set( cur.id );
	}
	window.addEventListener( 'scroll', onScroll, { passive: true } );
	onScroll();
}() );
