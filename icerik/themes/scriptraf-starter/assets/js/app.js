/* ScriptRaf Starter: mobil menü ve yukarı çık düğmesi. Framework yok. */
( () => {
	const body = document.body;
	const menu = document.querySelector( '[data-menu]' );
	const toggle = document.querySelector( '[data-menu-toggle]' );

	function setMenu( open ) {
		if ( ! menu || ! toggle ) {
			return;
		}
		menu.hidden = ! open;
		toggle.setAttribute( 'aria-expanded', String( open ) );
		// sr-lock: sayfa kaymaz, floating yığını gizlenir (sözleşme §4).
		body.classList.toggle( 'sr-lock', open );
		body.style.overflow = open ? 'hidden' : '';
		( open ? menu.querySelector( '[data-menu-close]' ) : toggle ).focus();
	}

	toggle?.addEventListener( 'click', () => setMenu( true ) );
	menu?.querySelector( '[data-menu-close]' )?.addEventListener( 'click', () => setMenu( false ) );
	document.addEventListener( 'keydown', ( event ) => {
		if ( 'Escape' === event.key && menu && ! menu.hidden ) {
			setMenu( false );
		}
	} );
	window.matchMedia( '(min-width: 64rem)' ).addEventListener( 'change', ( event ) => event.matches && menu && ! menu.hidden && setMenu( false ) );

	const toTop = document.querySelector( '[data-to-top]' );
	if ( toTop ) {
		const update = () => {
			toTop.hidden = window.scrollY < 600;
		};
		window.addEventListener( 'scroll', update, { passive: true } );
		update();
		toTop.addEventListener( 'click', () => {
			const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
			window.scrollTo( { top: 0, behavior: reduce ? 'auto' : 'smooth' } );
			document.getElementById( 'icerik' )?.focus( { preventScroll: true } );
		} );
	}
} )();
