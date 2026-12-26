/* Araç çubuğu düzeni: sürükleyerek ya da tıklayarak (klavyede ← → sırayı değiştirir). */
( function ( $ ) {
	'use strict';

	var $rows = $( '[data-sre-row]' );

	function store() {
		$rows.not( '[data-sre-row="off"]' ).each( function () {
			$( this ).next( 'input' ).val( $( this ).children( '.sre-btn' ).map( function () {
				return $( this ).data( 'id' );
			} ).get().join( ',' ) );
		} );
	}

	$rows.sortable( {
		items: '> .sre-btn',
		cancel: '', // Varsayılan, düğmelerin sürüklenmesini engeller.
		connectWith: '[data-sre-row]',
		placeholder: 'sre-gap',
		distance: 6,
		update: store
	} );

	$( '.sre' ).on( 'click', '.sre-btn', function () {
		var off = $( this ).parent().is( '[data-sre-row="off"]' );
		$( this ).appendTo( $rows.filter( off ? '[data-sre-row="1"]' : '[data-sre-row="off"]' ) ).trigger( 'focus' );
		store();
	} ).on( 'keydown', '.sre-btn', function ( e ) {
		var $to = 'ArrowLeft' === e.key ? $( this ).prev( '.sre-btn' ) : ( 'ArrowRight' === e.key ? $( this ).next( '.sre-btn' ) : $() );
		if ( $to.length ) {
			e.preventDefault();
			$( this )[ 'ArrowLeft' === e.key ? 'insertBefore' : 'insertAfter' ]( $to ).trigger( 'focus' );
			store();
		}
	} );
}( jQuery ) );
