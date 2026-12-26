/**
 * TinyMCE 4 "Tablo" düğmesi: tablo ekleme, satır/sütun ekleme ve silme; Tab ile hücre değiştirme.
 *
 * ponytail: sütun işlemleri hücre sırasına bakar; başka yerden yapıştırılan birleştirilmiş hücreli (colspan) tabloda sütun kayabilir.
 */
( function ( tinymce ) {
	'use strict';

	tinymce.PluginManager.add( 'srtable', function ( editor ) {
		var t = editor.getParam( 'srtable_labels', {} );

		function cell() {
			return editor.dom.getParent( editor.selection.getStart(), 'td,th' );
		}

		function fresh( tag ) {
			var el = editor.dom.create( tag );
			el.innerHTML = '<br data-mce-bogus="1">';
			return el;
		}

		function focus( el ) {
			if ( el ) {
				editor.selection.setCursorLocation( el, 0 );
				editor.nodeChanged();
			}
		}

		function insert( cols ) {
			var tr = function ( tag, text ) {
				return '<tr>' + new Array( cols + 1 ).join( '<' + tag + '>' + ( text || '<br data-mce-bogus="1">' ) + '</' + tag + '>' ) + '</tr>';
			};
			editor.undoManager.transact( function () {
				editor.insertContent( '<table id="srtable-new"><thead>' + tr( 'th', t.heading ) + '</thead><tbody>' + tr( 'td' ) + tr( 'td' ) + '</tbody></table><p><br data-mce-bogus="1"></p>' );
				var table = editor.dom.get( 'srtable-new' );
				table.removeAttribute( 'id' );
				focus( table.querySelector( 'th' ) );
			} );
		}

		function addRow( after ) {
			var c = cell();
			var row = c.parentNode;
			var tr = editor.dom.create( 'tr' );
			var i;
			for ( i = 0; i < row.cells.length; i++ ) {
				tr.appendChild( fresh( 'td' ) );
			}
			if ( 'THEAD' === row.parentNode.nodeName ) { // Başlık satırının üstüne/altına eklenen satır gövdenin başına gelir.
				var body = editor.dom.getParent( row, 'table' ).tBodies[ 0 ];
				if ( ! body ) {
					body = row.parentNode.parentNode.appendChild( editor.dom.create( 'tbody' ) );
				}
				body.insertBefore( tr, body.firstChild );
			} else {
				row.parentNode.insertBefore( tr, after ? row.nextSibling : row );
			}
			focus( tr.cells[ Math.min( c.cellIndex, tr.cells.length - 1 ) ] );
		}

		function addCol( after ) {
			var c = cell();
			var at = c.cellIndex;
			tinymce.each( editor.dom.getParent( c, 'table' ).rows, function ( row ) {
				var ref = row.cells[ Math.min( at, row.cells.length - 1 ) ];
				var el = fresh( ref ? ref.nodeName.toLowerCase() : 'td' );
				row.insertBefore( el, ref && after ? ref.nextSibling : ref || null );
			} );
			focus( after ? c.nextSibling : c.previousSibling );
		}

		function remove( table ) {
			var next = table.nextSibling || table.previousSibling;
			editor.dom.remove( table );
			focus( next );
			editor.nodeChanged();
		}

		function deleteRow() {
			var row = cell().parentNode;
			var table = editor.dom.getParent( row, 'table' );
			var section = row.parentNode;
			var at = row.rowIndex;
			editor.dom.remove( row );
			if ( ! section.rows.length ) {
				editor.dom.remove( section );
			}
			if ( table.rows.length ) {
				focus( table.rows[ Math.min( at, table.rows.length - 1 ) ].cells[ 0 ] );
			} else {
				remove( table );
			}
		}

		function deleteCol() {
			var c = cell();
			var at = c.cellIndex;
			var tr = c.parentNode;
			var table = editor.dom.getParent( c, 'table' );
			if ( c.parentNode.cells.length < 2 ) {
				remove( table );
				return;
			}
			tinymce.each( table.rows, function ( row ) {
				if ( row.cells[ at ] ) {
					editor.dom.remove( row.cells[ at ] );
				}
			} );
			focus( tr.cells[ Math.min( at, tr.cells.length - 1 ) ] );
		}

		// Yalnız imleç tablodayken etkin olan menü öğesi.
		function item( text, run ) {
			return {
				text: text,
				onPostRender: function () {
					var me = this;
					var sync = function () {
						me.disabled( ! cell() );
					};
					sync();
					editor.on( 'NodeChange', sync );
				},
				onclick: function () {
					if ( cell() ) {
						editor.undoManager.transact( run );
					}
				}
			};
		}

		editor.addButton( 'srtable', {
			type: 'menubutton',
			icon: 'dashicon dashicons-editor-table',
			tooltip: t.table,
			menu: [ 2, 3, 4 ].map( function ( cols ) {
				return {
					text: String( t.insert ).replace( '%d', cols ),
					onclick: function () {
						insert( cols );
					}
				};
			} ).concat( [
				{ text: '-' },
				item( t.rowBefore, function () { addRow( false ); } ),
				item( t.rowAfter, function () { addRow( true ); } ),
				item( t.colBefore, function () { addCol( false ); } ),
				item( t.colAfter, function () { addCol( true ); } ),
				{ text: '-' },
				item( t.rowDelete, deleteRow ),
				item( t.colDelete, deleteCol ),
				item( t.delete, function () { remove( editor.dom.getParent( cell(), 'table' ) ); } )
			] )
		} );

		// Tab sonraki hücreye geçer; son hücrede yeni satır açar.
		editor.on( 'keydown', function ( e ) {
			var c = 9 === e.keyCode && ! e.altKey && ! e.ctrlKey && ! e.metaKey && cell();
			if ( ! c ) {
				return;
			}
			e.preventDefault();
			e.stopImmediatePropagation();
			var all = editor.dom.select( 'td,th', editor.dom.getParent( c, 'table' ) );
			var next = all[ all.indexOf( c ) + ( e.shiftKey ? -1 : 1 ) ];
			if ( next ) {
				focus( next );
			} else if ( ! e.shiftKey ) {
				editor.undoManager.transact( function () {
					addRow( true );
					focus( cell().parentNode.cells[ 0 ] );
				} );
			}
		}, true );
	} );
}( window.tinymce ) );
