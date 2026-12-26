/* Mimarlık 2: mobil menü, gizlenen header, görüşme penceresi (proje türü seçili açılır), proje dizini önizlemesi, galeri ışık kutusu, süzgeç, beliren öğeler. Framework yok. */
( () => {
	const body = document.body;
	const reduce = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// ——— Mobil menü ———
	const menu = document.querySelector( '[data-menu]' );
	const toggle = document.querySelector( '[data-menu-toggle]' );

	function lock( on ) {
		// sr-lock: sayfa kaymaz, floating yığını gizlenir (sözleşme §4).
		body.classList.toggle( 'sr-lock', on );
		body.style.overflow = on ? 'hidden' : '';
	}

	function setMenu( open ) {
		if ( ! menu || ! toggle ) {
			return;
		}
		menu.hidden = ! open;
		toggle.setAttribute( 'aria-expanded', String( open ) );
		lock( open );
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

	// ——— Header: aşağı inerken gizlenir, yukarı çıkınca görünür; fotoğrafın üstünden çıkınca dolar ———
	const header = document.querySelector( '[data-header]' );
	const toTop = document.querySelector( '[data-to-top]' );
	let lastY = window.scrollY;
	let ticking = false;

	function onScroll() {
		ticking = false;
		const y = window.scrollY;
		if ( header ) {
			const h = header.offsetHeight;
			if ( Math.abs( y - lastY ) > 6 ) {
				header.classList.toggle( 'is-gizli', y > lastY && y > h * 2 && ! header.contains( document.activeElement ) );
				lastY = y;
			}
		}
		if ( toTop ) {
			toTop.hidden = y < 900;
		}
	}
	window.addEventListener( 'scroll', () => {
		if ( ! ticking ) {
			ticking = true;
			window.requestAnimationFrame( onScroll );
		}
	}, { passive: true } );
	header?.addEventListener( 'focusin', () => header.classList.remove( 'is-gizli' ) );
	onScroll();

	toTop?.addEventListener( 'click', () => {
		window.scrollTo( { top: 0, behavior: reduce ? 'auto' : 'smooth' } );
		document.getElementById( 'icerik' )?.focus( { preventScroll: true } );
	} );

	// ——— Videolar: hareket azaltılmışsa durur ———
	if ( reduce ) {
		document.querySelectorAll( 'video[data-video]' ).forEach( ( video ) => video.pause() );
	}

	// ——— Parallax: [data-parallax] içindeki görsel kaydırmayla yavaşça kayar ———
	const parallax = [ ...document.querySelectorAll( '[data-parallax]' ) ];
	if ( parallax.length && ! reduce ) {
		let bekliyor = false;
		const kaydir = () => {
			bekliyor = false;
			const vh = window.innerHeight;
			parallax.forEach( ( el ) => {
				const r = el.getBoundingClientRect();
				if ( r.bottom < 0 || r.top > vh ) {
					return;
				}
				// -1 (altta) … 1 (üstte) arası konum, ±6% kayma.
				const konum = ( vh / 2 - ( r.top + r.height / 2 ) ) / ( vh / 2 + r.height / 2 );
				el.style.setProperty( '--py', `${ ( konum * 6 ).toFixed( 2 ) }%` );
			} );
		};
		window.addEventListener( 'scroll', () => {
			if ( ! bekliyor ) {
				bekliyor = true;
				window.requestAnimationFrame( kaydir );
			}
		}, { passive: true } );
		window.addEventListener( 'resize', kaydir );
		kaydir();
	}

	// ——— Sık sorulanlar: cevap yumuşakça açılıp kapanır (JS yoksa <details> kendisi açar) ———
	document.querySelectorAll( 'details.soru' ).forEach( ( soru ) => {
		const cevap = soru.querySelector( '.soru__cevap' );
		soru.querySelector( 'summary' )?.addEventListener( 'click', ( event ) => {
			if ( reduce || ! cevap || ! cevap.animate || soru.classList.contains( 'is-kapaniyor' ) ) {
				return;
			}
			event.preventDefault();
			const zaman = { duration: 450, easing: 'cubic-bezier(0.22, 0.61, 0.36, 1)' };
			if ( soru.open ) {
				soru.classList.add( 'is-kapaniyor' );
				cevap.animate( [ { height: `${ cevap.offsetHeight }px`, opacity: 1 }, { height: '0px', opacity: 0 } ], zaman ).onfinish = () => {
					soru.open = false;
					soru.classList.remove( 'is-kapaniyor' );
				};
			} else {
				soru.open = true;
				cevap.animate( [ { height: '0px', opacity: 0, transform: 'translateY(-6px)' }, { height: `${ cevap.offsetHeight }px`, opacity: 1, transform: 'none' } ], zaman );
			}
		} );
	} );

	// ——— Yatay kaydırılan listeler (diğer yazılar): oklar bir ekran kaydırır ———
	document.querySelectorAll( '[data-kaydir]' ).forEach( ( kutu ) => {
		const liste = kutu.querySelector( '[data-kaydir-liste]' );
		const adim = ( yon ) => liste.scrollBy( { left: yon * liste.clientWidth * 0.85, behavior: reduce ? 'auto' : 'smooth' } );
		kutu.querySelector( '[data-kaydir-onceki]' )?.addEventListener( 'click', () => adim( -1 ) );
		kutu.querySelector( '[data-kaydir-sonraki]' )?.addEventListener( 'click', () => adim( 1 ) );
	} );

	// ——— İşveren görüşleri: kişi düğmesi alıntıyı değiştirir (sekme; ok tuşlarıyla gezilir) ———
	document.querySelectorAll( '[data-gorusler]' ).forEach( ( kutu ) => {
		const sekmeler = [ ...kutu.querySelectorAll( '[role="tab"]' ) ];
		const sec = ( i, odak ) => {
			sekmeler.forEach( ( sekme, j ) => {
				const etkin = i === j;
				sekme.setAttribute( 'aria-selected', etkin );
				sekme.tabIndex = etkin ? 0 : -1;
				document.getElementById( sekme.getAttribute( 'aria-controls' ) )?.classList.toggle( 'is-etkin', etkin );
			} );
			if ( odak ) {
				sekmeler[ i ].focus();
			}
		};
		sekmeler.forEach( ( sekme, i ) => {
			sekme.addEventListener( 'click', () => sec( i ) );
			sekme.addEventListener( 'keydown', ( e ) => {
				const yon = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[ e.key ];
				if ( yon ) {
					e.preventDefault();
					sec( ( i + yon + sekmeler.length ) % sekmeler.length, true );
				}
			} );
		} );
	} );

	// ——— Proje dizini: fareyle satırın üstüne gelince imlecin yanında projenin fotoğrafı ———
	if ( window.matchMedia( '(hover: hover) and (min-width: 64rem)' ).matches ) {
		document.querySelectorAll( '[data-dizin]' ).forEach( ( dizin ) => {
			const resimler = [ ...dizin.querySelectorAll( '[data-onizleme] img' ) ];
			dizin.querySelectorAll( '[data-satir]' ).forEach( ( satir, i ) => {
				satir.addEventListener( 'pointerenter', () => {
					resimler.forEach( ( img, j ) => img.classList.toggle( 'is-etkin', i === j ) );
					dizin.classList.add( 'is-onizle' );
				} );
			} );
			dizin.addEventListener( 'pointerleave', () => dizin.classList.remove( 'is-onizle' ) );
			dizin.addEventListener( 'pointermove', ( event ) => {
				const r = dizin.getBoundingClientRect();
				dizin.style.setProperty( '--mx', `${ event.clientX - r.left }px` );
				dizin.style.setProperty( '--my', `${ event.clientY - r.top }px` );
			} );
		} );
	}

	// ——— Görüşme penceresi: data-gorusme ya da #gorusme ile biten bağlantılar açar ———
	const pencere = document.querySelector( '[data-pencere]' );
	if ( pencere && 'function' === typeof pencere.showModal ) {
		let opener = null;
		document.addEventListener( 'click', ( event ) => {
			const link = event.target.closest( '[data-gorusme], a[href$="#gorusme"]' );
			if ( ! link ) {
				return;
			}
			event.preventDefault();
			if ( menu && ! menu.hidden ) {
				setMenu( false );
			}
			opener = link;
			const tur = link.dataset.tur;
			const select = pencere.querySelector( 'select[name="proje_turu"]' );
			if ( tur && select && [ ...select.options ].some( ( o ) => o.text === tur || o.value === tur ) ) {
				select.value = [ ...select.options ].find( ( o ) => o.text === tur || o.value === tur ).value;
			}
			lock( true );
			pencere.showModal();
		} );
		pencere.querySelector( '[data-pencere-kapat]' )?.addEventListener( 'click', () => pencere.close() );
		// Perdeye tıklayınca kapanır.
		pencere.addEventListener( 'click', ( event ) => event.target === pencere && pencere.close() );
		pencere.addEventListener( 'close', () => {
			lock( false );
			opener?.focus();
		} );
		if ( '#gorusme' === window.location.hash ) {
			lock( true );
			pencere.showModal();
		}
	}

	// ——— Galeri ışık kutusu ———
	const kutu = document.querySelector( '[data-isik-kutusu]' );
	const ogeler = [ ...document.querySelectorAll( '[data-galeri-oge]' ) ];
	if ( kutu && ogeler.length && 'function' === typeof kutu.showModal ) {
		const img = kutu.querySelector( 'img' );
		const sayac = kutu.querySelector( '[data-kutu-sayac]' );
		let index = 0;
		let opener = null;

		function show( i ) {
			index = ( i + ogeler.length ) % ogeler.length;
			img.src = ogeler[ index ].dataset.buyuk;
			img.alt = ogeler[ index ].querySelector( 'img' )?.alt || '';
			if ( sayac ) {
				sayac.textContent = `${ index + 1 } / ${ ogeler.length }`;
			}
		}

		ogeler.forEach( ( oge, i ) => oge.addEventListener( 'click', () => {
			opener = oge;
			show( i );
			lock( true );
			kutu.showModal();
		} ) );
		kutu.querySelector( '[data-kutu-onceki]' )?.addEventListener( 'click', () => show( index - 1 ) );
		kutu.querySelector( '[data-kutu-sonraki]' )?.addEventListener( 'click', () => show( index + 1 ) );
		kutu.querySelector( '[data-kutu-kapat]' )?.addEventListener( 'click', () => kutu.close() );
		kutu.addEventListener( 'keydown', ( event ) => {
			if ( 'ArrowLeft' === event.key ) {
				show( index - 1 );
			} else if ( 'ArrowRight' === event.key ) {
				show( index + 1 );
			}
		} );
		kutu.addEventListener( 'close', () => {
			lock( false );
			opener?.focus();
		} );
	}

	// ——— Süzgeç: seçim değişince form gönderilir (JS yoksa "Uygula" düğmesi görünür) ———
	document.querySelectorAll( '[data-suzgec]' ).forEach( ( form ) => {
		form.querySelector( '[data-suzgec-uygula]' )?.setAttribute( 'hidden', '' );
		form.addEventListener( 'change', () => form.requestSubmit() );
	} );

	// ——— Kaydırınca beliren öğeler ———
	const ortaya = document.querySelectorAll( '[data-ortaya]' );
	if ( reduce || ! ( 'IntersectionObserver' in window ) ) {
		ortaya.forEach( ( el ) => el.classList.add( 'is-gorunur' ) );
	} else {
		const io = new IntersectionObserver( ( entries ) => entries.forEach( ( entry ) => {
			if ( entry.isIntersecting ) {
				entry.target.classList.add( 'is-gorunur' );
				io.unobserve( entry.target );
			}
		} ), { rootMargin: '0px 0px -8% 0px' } );
		ortaya.forEach( ( el ) => io.observe( el ) );
	}

	// ——— Footer alt çubuğu: görünürken ScriptRaf imzası belirir ve floating yığını yukarı kalkar (imzanın üstüne binmesin).
	// Çubuk sayfanın en dibinde; genel gözcünün −8% payı ona hiç değmediği için kendi gözcüsü var.
	const altCubuk = document.querySelector( '[data-alt-cubuk]' );
	const imza = altCubuk?.querySelector( '.imza' );
	const floating = document.querySelector( '.sr-floating' );
	if ( altCubuk && 'IntersectionObserver' in window ) {
		new IntersectionObserver( ( [ entry ] ) => {
			floating?.style.setProperty( '--sr-floating-bottom', entry.isIntersecting ? `calc(${ entry.boundingClientRect.height }px + 1.25rem)` : '' );
			if ( entry.isIntersecting ) {
				imza?.classList.add( 'is-gorunur' );
			}
		} ).observe( altCubuk );
	} else {
		imza?.classList.add( 'is-gorunur' );
	}
} )();
