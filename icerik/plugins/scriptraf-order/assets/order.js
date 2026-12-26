/* ScriptRaf Sıralama: liste tablosunda satırları sürükleyip bırakınca sırayı kaydeder. */
jQuery( function ( $ ) {
	const list = $( '#the-list' );
	if ( ! list.length || list.find( 'tr.no-items' ).length ) {
		return;
	}

	const perPage = parseInt( $( '#edit_post_per_page' ).val() || $( 'input[name$="_per_page"]' ).val() || 20, 10 );
	const paged = parseInt( new URLSearchParams( location.search ).get( 'paged' ) || 1, 10 );

	list.addClass( 'sro-sortable' ).sortable( {
		items: '> tr',
		axis: 'y',
		cursor: 'move',
		placeholder: 'sro-placeholder',
		helper( event, row ) {
			// Sürüklenen satır sütun genişliklerini korusun.
			row.children().each( function () {
				$( this ).width( $( this ).width() );
			} );
			return row;
		},
		update() {
			const ids = list.children( 'tr' ).map( function () {
				return this.id.replace( 'post-', '' );
			} ).get();
			const body = new URLSearchParams( { action: 'sro_order', _ajax_nonce: sroOrder.nonce, offset: ( paged - 1 ) * perPage } );
			ids.forEach( ( id ) => body.append( 'ids[]', id ) );

			fetch( sroOrder.url, { method: 'POST', body, credentials: 'same-origin' } )
				.then( ( r ) => r.json() )
				.then( ( r ) => notice( r.success ? sroOrder.saved : sroOrder.error, r.success ) )
				.catch( () => notice( sroOrder.error, false ) );
		},
	} );

	function notice( text, ok ) {
		$( '.sro-notice' ).remove();
		$( '<div class="notice is-dismissible sro-notice"><p></p></div>' )
			.addClass( ok ? 'notice-success' : 'notice-error' )
			.find( 'p' ).text( text ).end()
			.insertAfter( '.wp-header-end' );
	}
} );
