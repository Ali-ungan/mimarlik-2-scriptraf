/**
 * ScriptRaf Çerez İzni: karar sr_consent çerezinde ("analitik:1|pazarlama:0"), 180 gün.
 * Bantta yeni bir kategori görünürse ziyaretçiye yeniden sorulur. İzin geri alınırsa sayfa yenilenir
 * (çalışmış kod durdurulamaz) ve izleme çerezleri silinir.
 */
( function () {
	var box = document.querySelector( '[data-srcs]' );
	if ( ! box ) {
		return;
	}
	var cats = box.getAttribute( 'data-srcs-cats' ).split( ',' );
	var prefs = box.querySelector( '[data-srcs-prefs]' );
	var root = document.documentElement;
	var floating = getComputedStyle( root ).getPropertyValue( '--sr-floating-bottom' );

	function read() {
		var m = document.cookie.match( /(?:^|; )sr_consent=([^;]*)/ );
		var out = {};
		( m ? decodeURIComponent( m[ 1 ] ) : '' ).split( '|' ).forEach( function ( pair ) {
			var p = pair.split( ':' );
			if ( p[ 0 ] ) {
				out[ p[ 0 ] ] = '1' === p[ 1 ];
			}
		} );
		return out;
	}

	function run( cat ) {
		var tpl = document.querySelector( 'template[data-srcs-code="' + cat + '"]' );
		if ( ! tpl || tpl.srcsDone ) {
			return;
		}
		tpl.srcsDone = true;
		// <template> içindeki <script> kendiliğinden çalışmaz: yeniden oluşturulur.
		Array.prototype.forEach.call( tpl.content.childNodes, function ( node ) {
			if ( 'SCRIPT' === node.nodeName ) {
				var s = document.createElement( 'script' );
				Array.prototype.forEach.call( node.attributes, function ( a ) {
					s.setAttribute( a.name, a.value );
				} );
				s.text = node.text;
				// ponytail: dış dosyalar sırayla yüklenir, satır içi kod hemen çalışır; servislerin kuyruklu kodları (dataLayer, fbq) buna uygundur.
				s.async = node.hasAttribute( 'async' );
				document.head.appendChild( s );
			} else {
				document.body.appendChild( node.cloneNode( true ) );
			}
		} );
	}

	function clearTrackers() {
		var host = location.hostname.replace( /^www\./, '' );
		document.cookie.split( '; ' ).forEach( function ( c ) {
			var name = c.split( '=' )[ 0 ];
			if ( ! name || 'sr_consent' === name || /^(wordpress|wp-|wp_|PHPSESSID)/.test( name ) ) {
				return;
			}
			[ '', '; domain=' + host, '; domain=.' + host ].forEach( function ( d ) {
				document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/' + d;
			} );
		} );
	}

	function show( open ) {
		box.hidden = ! open;
		// Sağ alttaki floating yığın bandın üstünde kalsın (sözleşme: --sr-floating-bottom).
		root.style.setProperty( '--sr-floating-bottom', open ? 'calc(' + ( floating || '1.25rem' ) + ' + ' + box.offsetHeight + 'px)' : '' );
	}

	function togglePrefs( open ) {
		prefs.hidden = ! open;
		box.querySelector( '[data-srcs-do="prefs"]' ).setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		box.querySelector( '[data-srcs-do="prefs"]' ).hidden = open;
		box.querySelector( '[data-srcs-do="save"]' ).hidden = ! open;
		show( true );
	}

	function save( granted ) {
		var before = read();
		var value = cats.map( function ( c ) {
			return c + ':' + ( granted[ c ] ? '1' : '0' );
		} ).join( '|' );
		document.cookie = 'sr_consent=' + encodeURIComponent( value ) + '; max-age=' + ( 180 * 86400 ) + '; path=/; SameSite=Lax' + ( 'https:' === location.protocol ? '; Secure' : '' );
		var revoked = cats.some( function ( c ) {
			return before[ c ] && ! granted[ c ];
		} );
		if ( revoked ) {
			clearTrackers();
			sessionStorage.setItem( 'srcs-clear', '1' ); // Kapanırken yeniden yazan servisler için yenilemeden sonra bir kez daha.
			location.reload();
			return;
		}
		cats.forEach( function ( c ) {
			if ( granted[ c ] ) {
				run( c );
			}
		} );
		show( false );
	}

	function all( value ) {
		var out = {};
		cats.forEach( function ( c ) {
			out[ c ] = value;
		} );
		return out;
	}

	box.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( '[data-srcs-do]' );
		if ( ! btn ) {
			return;
		}
		var action = btn.getAttribute( 'data-srcs-do' );
		if ( 'prefs' === action ) {
			togglePrefs( true );
			prefs.querySelector( '[data-srcs-cat]' ).focus();
		} else if ( 'save' === action ) {
			var granted = {};
			prefs.querySelectorAll( '[data-srcs-cat]' ).forEach( function ( input ) {
				granted[ input.value ] = input.checked;
			} );
			save( granted );
		} else {
			save( all( 'accept' === action ) );
		}
	} );

	document.addEventListener( 'click', function ( e ) {
		var link = e.target.closest( '[data-srcs-open], a[href="#cerez-tercihleri"]' );
		if ( ! link ) {
			return;
		}
		e.preventDefault();
		var current = read();
		prefs.querySelectorAll( '[data-srcs-cat]' ).forEach( function ( input ) {
			input.checked = !! current[ input.value ];
		} );
		togglePrefs( true );
		box.querySelector( '.srcs__title' ).focus();
	} );

	if ( sessionStorage.getItem( 'srcs-clear' ) ) {
		sessionStorage.removeItem( 'srcs-clear' );
		clearTrackers();
	}
	var stored = read();
	var decided = cats.every( function ( c ) {
		return c in stored;
	} );
	cats.forEach( function ( c ) {
		if ( stored[ c ] ) {
			run( c );
		}
	} );
	if ( ! decided ) {
		show( true );
	}
	window.addEventListener( 'resize', function () {
		if ( ! box.hidden ) {
			show( true );
		}
	} );
} )();
