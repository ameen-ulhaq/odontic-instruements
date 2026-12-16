document.addEventListener( 'click', ( e ) => {
	const btn = e.target.closest( '.odt-cattree__toggle' );
	if ( ! btn ) {
		return;
	}
	const open = btn.getAttribute( 'aria-expanded' ) !== 'true';
	btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	const panel = document.getElementById( btn.getAttribute( 'aria-controls' ) );
	if ( panel ) {
		panel.hidden = ! open;
	}
} );

// "Clear all filters" must also drop the Category and On Sale links, which WooCommerce does not know about.
document.addEventListener( 'click', ( e ) => {
	const btn = e.target.closest( '.odt-filter--clear .wp-block-button__link' );
	if ( ! btn ) {
		return;
	}
	e.preventDefault();
	e.stopImmediatePropagation();
	window.location.href = window.location.pathname.replace( /\/page\/\d+\/?$/, '/' );
}, true );
