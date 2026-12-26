/* ScriptRaf Formlar — panel etkileşimleri. */
( function () {
	'use strict';

	var cfg = window.srfAdmin || {};
	var $ = function ( s, root ) { return ( root || document ).querySelector( s ); };
	var $$ = function ( s, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( s ) ); };

	// Kopyala: düğmenin metni kısa süre "Kopyalandı" olur.
	function copy( el, text ) {
		navigator.clipboard.writeText( text ).then( function () {
			var old = el.textContent;
			el.classList.add( 'is-copied' );
			el.textContent = cfg.copied;
			setTimeout( function () {
				el.textContent = old;
				el.classList.remove( 'is-copied' );
			}, 1200 );
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target.closest( '[data-srf-copy-text], .srf-tokens code' );
		if ( t ) {
			copy( t, t.textContent.trim() );
			return;
		}
		var c = e.target.closest( '[data-srf-copy]' );
		if ( c ) {
			c.disabled = true;
			fetch( c.getAttribute( 'data-srf-copy' ), { credentials: 'same-origin' } )
				.then( function ( r ) { return r.text(); } )
				.then( function ( text ) { copy( c, text ); } )
				.finally( function () { c.disabled = false; } );
		}
	} );

	$$( 'form[data-srf-confirm]' ).forEach( function ( f ) {
		f.addEventListener( 'submit', function ( e ) {
			var msg = f.getAttribute( 'data-srf-confirm' );
			if ( f.srfOk ) {
				return;
			}
			if ( ! window.srConfirm ) {
				if ( ! window.confirm( msg ) ) {
					e.preventDefault();
				}
				return;
			}
			e.preventDefault();
			window.srConfirm( msg ).then( function ( yes ) {
				if ( yes ) {
					f.srfOk = true;
					f.requestSubmit( e.submitter );
				}
			} );
		} );
	} );

	// --- Gönderim ayrıntısı ---
	var dialog = $( '#srf-entry' );
	if ( dialog ) {
		var open = function ( btn ) {
			var entry = JSON.parse( btn.getAttribute( 'data-srf-entry' ) );
			var table = $( '[data-srf-rows]', dialog );
			table.textContent = '';
			entry.rows.forEach( function ( row ) {
				var tr = table.insertRow();
				var th = document.createElement( 'th' );
				th.scope = 'row';
				th.textContent = row.label;
				tr.appendChild( th );
				var td = tr.insertCell();
				td.textContent = row.value !== '' ? row.value : '—';
			} );
			$( '[data-srf-date]', dialog ).textContent = entry.date;
			$( '[data-srf-entry-id]', dialog ).value = entry.id;
			dialog.showModal();
		};
		$$( '[data-srf-entry]' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () { open( btn ); } );
		} );
		$$( '[data-srf-close]', dialog ).forEach( function ( b ) {
			b.addEventListener( 'click', function () { dialog.close(); } );
		} );
		// Arka plana tıklayınca kapanır.
		dialog.addEventListener( 'click', function ( e ) {
			if ( e.target === dialog ) {
				dialog.close();
			}
		} );
		var deep = new URLSearchParams( location.search ).get( 'entry' );
		var hit = deep && $$( '[data-srf-entry]' ).filter( function ( b ) {
			return JSON.parse( b.getAttribute( 'data-srf-entry' ) ).id === Number( deep );
		} )[ 0 ];
		if ( hit ) {
			open( hit );
		}
	}

	// --- Form düzenleme: sekmeler ---
	var tabs = $$( '.srf-tab' );
	var editors = [];
	tabs.forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			tabs.forEach( function ( t ) {
				var on = t === tab;
				t.classList.toggle( 'is-active', on );
				t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
				var panel = document.getElementById( t.getAttribute( 'aria-controls' ) );
				panel.hidden = ! on;
				panel.classList.toggle( 'is-active', on );
			} );
			// Gizliyken kurulan kod düzenleyici görününce yeniden ölçülür.
			editors.forEach( function ( cm ) { cm.refresh(); } );
		} );
	} );

	// --- Mail önizlemesi ---
	var htmlInput = $( '#srf-html' );
	var titleInput = $( '#srf-title' );

	function labels() {
		var box = document.createElement( 'div' );
		box.innerHTML = htmlInput ? htmlInput.value : '';
		var seen = {};
		var out = [];
		$$( 'input[name], select[name], textarea[name]', box ).forEach( function ( el ) {
			var type = ( el.getAttribute( 'type' ) || '' ).toLowerCase();
			var key = el.name.replace( /\[\]$/, '' );
			if ( seen[ key ] || [ 'submit', 'button', 'hidden', 'reset', 'file', 'image' ].indexOf( type ) !== -1 ) {
				return;
			}
			seen[ key ] = true;
			var label = el.getAttribute( 'data-label' ) || '';
			var forLabel = el.id && box.querySelector( 'label[for="' + CSS.escape( el.id ) + '"]' );
			if ( ! label && forLabel ) {
				label = forLabel.textContent;
			}
			out.push( ( label || el.getAttribute( 'placeholder' ) || key ).replace( /\*/g, '' ).trim() );
		} );
		return out.length ? out : [ 'Ad soyad', 'E-posta', 'Mesaj' ];
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s;
		return d.innerHTML;
	}

	function preview( ta ) {
		var frame = document.getElementById( ta.getAttribute( 'data-srf-preview' ) );
		var rows = labels().map( function ( l ) {
			return '<tr><td class="label">' + esc( l ) + '</td><td class="value">Örnek değer</td></tr>';
		} ).join( '' );
		var now = new Date();
		frame.srcdoc = ta.value
			.replace( /\{\{\s*logo\s*\}\}/g, cfg.logo ? '<img class="logo" src="' + esc( cfg.logo ) + '" alt="">' : '' )
			.replace( /\{\{\s*form_name\s*\}\}/g, esc( ( titleInput && titleInput.value ) || 'Örnek form' ) )
			.replace( /\{\{\s*site_name\s*\}\}/g, esc( cfg.site || '' ) )
			.replace( /\{\{\s*date\s*\}\}/g, now.toLocaleString( 'tr-TR', { dateStyle: 'short', timeStyle: 'short' } ) )
			.replace( /\{\{\s*year\s*\}\}/g, now.getFullYear() )
			.replace( /\{\{\s*fields\s*\}\}/g, rows )
			.replace( /\{\{\s*[\w.\-]+\s*\}\}/g, 'Örnek değer' );
	}

	var previews = $$( '[data-srf-preview]' );
	function previewAll() {
		previews.forEach( preview );
	}

	var timer;
	function later( fn ) {
		clearTimeout( timer );
		timer = setTimeout( fn, 200 );
	}

	$$( '[data-srf-code]' ).forEach( function ( ta ) {
		var onChange = ta.hasAttribute( 'data-srf-preview' ) ? function () { preview( ta ); } : previewAll;
		ta.addEventListener( 'input', function () { later( onChange ); } );
		if ( cfg.codeEditor && window.wp && wp.codeEditor ) {
			var cm = wp.codeEditor.initialize( ta, cfg.codeEditor ).codemirror;
			editors.push( cm );
			cm.on( 'change', function () {
				cm.save();
				later( onChange );
			} );
		}
	} );
	if ( titleInput ) {
		titleInput.addEventListener( 'input', function () { later( previewAll ); } );
	}
	previewAll();

	// --- Ayarlar: logo seçici ---
	var media = $( '[data-srf-media]' );
	if ( media && window.wp && wp.media ) {
		var frame;
		var input = $( 'input', media );
		var img = $( 'img', media );
		var clear = $( '[data-srf-media-clear]', media );
		$( '[data-srf-media-pick]', media ).addEventListener( 'click', function () {
			frame = frame || wp.media( { library: { type: 'image' }, multiple: false } );
			frame.off( 'select' ).on( 'select', function () {
				var a = frame.state().get( 'selection' ).first().toJSON();
				input.value = a.id;
				img.src = ( a.sizes && a.sizes.medium ? a.sizes.medium : a ).url;
				img.hidden = clear.hidden = false;
			} );
			frame.open();
		} );
		clear.addEventListener( 'click', function () {
			input.value = 0;
			img.hidden = clear.hidden = true;
		} );
	}
}() );
