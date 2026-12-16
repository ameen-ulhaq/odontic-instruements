( function () {
	document.querySelectorAll( '.odt-mm' ).forEach( function ( root ) {
		var openBtn = root.querySelector( '.odt-mm__open' );
		var drawer = root.querySelector( '.odt-mm__drawer' );
		var track = root.querySelector( '.odt-mm__track' );
		var rootPanel = root.querySelector( '.odt-mm__panel--root' );
		var current = rootPanel;
		var lastFocus = null;

		function focusables( panel ) {
			return Array.prototype.slice
				.call( panel.querySelectorAll( 'a[href], button, input' ) )
				.filter( function ( el ) {
					return ! el.disabled && el.offsetParent !== null;
				} );
		}
		function setPanel( panel, back ) {
			var from = current;
			from.setAttribute( 'aria-hidden', 'true' );
			from.inert = true;
			panel.removeAttribute( 'aria-hidden' );
			panel.inert = false;
			current = panel;
			track.classList.toggle( 'is-sub', panel !== rootPanel );
			if ( panel !== rootPanel ) {
				track.style.setProperty( '--odt-mm-shift', '-100%' );
				panel.style.order = '2';
			}
			window.setTimeout( function () {
				var target = back && from.__opener ? from.__opener : focusables( panel )[ 0 ];
				if ( back && panel.__lastOpener ) {
					target = panel.__lastOpener;
				}
				if ( target ) {
					target.focus();
				}
			}, 280 );
		}
		function goBack() {
			var op = current.__opener;
			if ( op ) {
				op.setAttribute( 'aria-expanded', 'false' );
				rootPanel.__lastOpener = op;
			}
			setPanel( rootPanel, true );
		}
		function open() {
			lastFocus = document.activeElement;
			drawer.hidden = false;
			document.documentElement.classList.add( 'odt-mm-lock' );
			openBtn.setAttribute( 'aria-expanded', 'true' );
			window.requestAnimationFrame( function () {
				drawer.classList.add( 'is-open' );
				var f = focusables( current );
				if ( f.length ) {
					f[ 0 ].focus();
				}
			} );
		}
		function close() {
			drawer.classList.remove( 'is-open' );
			openBtn.setAttribute( 'aria-expanded', 'false' );
			document.documentElement.classList.remove( 'odt-mm-lock' );
			window.setTimeout( function () {
				drawer.hidden = true;
				if ( current !== rootPanel ) {
					goBack();
				}
			}, 250 );
			if ( lastFocus ) {
				lastFocus.focus();
			}
		}

		openBtn.addEventListener( 'click', open );
		root.querySelectorAll( '.odt-mm__close' ).forEach( function ( b ) {
			b.addEventListener( 'click', close );
		} );
		root.querySelectorAll( '[data-target]' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var panel = document.getElementById( b.getAttribute( 'data-target' ) );
				panel.__opener = b;
				b.setAttribute( 'aria-expanded', 'true' );
				setPanel( panel, false );
			} );
		} );
		root.querySelectorAll( '.odt-mm__back' ).forEach( function ( b ) {
			b.addEventListener( 'click', goBack );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( drawer.hidden ) {
				return;
			}
			if ( e.key === 'Escape' ) {
				if ( current !== rootPanel ) {
					goBack();
				} else {
					close();
				}
			} else if ( e.key === 'Tab' ) {
				var f = focusables( current );
				if ( ! f.length ) {
					return;
				}
				var first = f[ 0 ];
				var last = f[ f.length - 1 ];
				if ( e.shiftKey && document.activeElement === first ) {
					e.preventDefault();
					last.focus();
				} else if ( ! e.shiftKey && document.activeElement === last ) {
					e.preventDefault();
					first.focus();
				}
			}
		} );
		window.matchMedia( '(min-width: 782px)' ).addEventListener( 'change', function ( m ) {
			if ( m.matches && ! drawer.hidden ) {
				close();
			}
		} );
	} );
}() );
