/**
 * Panelin ortak betiği.
 * - Onay penceresi: tarayıcının confirm() kutusu yerine. ScriptRaf eklentileri
 *   window.srConfirm( 'Soru? Açıklama.' ) çağırır; Promise<boolean> döner.
 * - Liste ekranlarında arama kutusu, tablonun araç satırına ("1 öge" yazısının soluna) alınır.
 */
( function () {
	var t = window.sraConfirm || { cancel: 'Vazgeç', ok: 'Sil' };

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		n.className = cls;
		n.textContent = text || '';
		return n;
	}

	// Arama kutusu kendi formundaysa (ör. Eklentiler) form bütün olarak taşınır; gönderdiği alanlar değişmez.
	document.addEventListener( 'DOMContentLoaded', function () {
		var box = document.querySelector( '.wrap p.search-box' );
		var nav = document.querySelector( '.wrap .tablenav.top' );
		if ( ! box || ! nav ) {
			return;
		}
		var item = box.closest( 'form' ) === nav.closest( 'form' ) ? box : box.closest( 'form' );
		var pages = nav.querySelector( '.tablenav-pages' );
		var button = box.querySelector( '.button' );
		var input = box.querySelector( 'input[type="search"]' );
		var label = box.querySelector( 'label' );
		var text = ( button && button.value ) || ( label && label.textContent.replace( /:\s*$/, '' ).trim() ) || t.search;
		nav.insertBefore( item, pages );
		item.classList.add( 'sra-search' );
		if ( input && ! input.placeholder ) {
			input.placeholder = text;
		}
		if ( button ) {
			button.setAttribute( 'aria-label', text );
			button.title = text;
		}
		// Taşınınca formdaki ilk düğme toplu işlemin "Uygula"sı olur; Enter aramayı göndersin.
		if ( input && button ) {
			input.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key ) {
					e.preventDefault();
					input.form.requestSubmit( button );
				}
			} );
		}
	} );

	window.srConfirm = function ( message, okLabel ) {
		return new Promise( function ( resolve ) {
			// İlk cümle başlık, kalanı açıklama olur.
			var m = String( message ).match( /^(.+?[?.!])\s+([\s\S]+)$/ ) || [ '', String( message ), '' ];
			var d = el( 'dialog', 'sra-confirm' );
			var f = el( 'form', 'sra-confirm__box' );
			var foot = el( 'div', 'sra-confirm__foot' );
			var no = el( 'button', 'button', t.cancel );
			var yes = el( 'button', 'button sra-confirm__ok', okLabel || t.ok );
			f.method = 'dialog';
			no.value = '';
			yes.value = 'ok';
			no.autofocus = true; // Yanlışlıkla Enter silmesin.
			f.appendChild( el( 'h2', 'sra-confirm__title', m[ 1 ] ) );
			if ( m[ 2 ] ) {
				f.appendChild( el( 'p', 'sra-confirm__text', m[ 2 ] ) );
			}
			foot.appendChild( no );
			foot.appendChild( yes );
			f.appendChild( foot );
			d.appendChild( f );
			d.addEventListener( 'click', function ( e ) {
				if ( e.target === d ) {
					d.close( '' );
				}
			} );
			d.addEventListener( 'close', function () {
				resolve( 'ok' === d.returnValue );
				d.remove();
			} );
			document.body.appendChild( d );
			d.showModal();
		} );
	};
}() );
