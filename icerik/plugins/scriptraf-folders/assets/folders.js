/* ScriptRaf Ortam Klasörleri: seçme pencerelerinde süzgeç, kütüphane sayfasında ağaç ve sürükle-bırak. */
( function ( $, media ) {
	'use strict';

	var data = window.srmfData;
	var t = data.i18n;
	var filters = []; // Ağaç değişince yenilenecek süzgeçler.
	var lastError = ''; // Ağacın altında gösterilir; tarayıcı uyarı kutusu kullanılmaz.
	var onError = function () {};

	// Klasörler düz liste → ağaç sırası (üst → alt, ada göre) ve derinlik.
	function ordered() {
		var out = [];
		( function walk( parent, depth ) {
			data.tree.folders.filter( function ( f ) { return f.parent === parent; } ).forEach( function ( f ) {
				out.push( { folder: f, depth: depth } );
				walk( f.id, depth + 1 );
			} );
		}( 0, 0 ) );
		return out;
	}

	// "Klasöre taşı" açılır listesi: seçili dosyaları sürüklemeden taşır (ızgarada Toplu seçim, listede işaretli satırlar).
	function fillMove( select ) {
		var html = '<option value="">' + _.escape( t.move ) + '</option><option value="0">' + _.escape( t.none ) + '</option>';
		ordered().forEach( function ( item ) {
			html += '<option value="' + item.folder.id + '">' + _.escape( new Array( item.depth + 1 ).join( '— ' ) + item.folder.name ) + '</option>';
		} );
		select.innerHTML = html;
		return select;
	}

	function moveSelect() {
		var select = document.createElement( 'select' );
		select.className = 'srmf-move';
		select.setAttribute( 'aria-label', t.move );
		return fillMove( select );
	}

	function request( fields ) {
		var body = new FormData();
		body.append( 'action', 'srmf' );
		body.append( '_ajax_nonce', data.nonce );
		Object.keys( fields ).forEach( function ( k ) {
			[].concat( fields[ k ] ).forEach( function ( v ) {
				body.append( Array.isArray( fields[ k ] ) ? k + '[]' : k, v );
			} );
		} );
		return fetch( data.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( ! res.success ) {
					throw new Error( ( res.data && res.data.message ) || t.failed );
				}
				lastError = '';
				data.tree = res.data;
				filters.forEach( function ( f ) { f.refresh(); } );
				document.querySelectorAll( '.srmf-move' ).forEach( fillMove );
				return res.data;
			} )
			.catch( function ( e ) {
				lastError = e.message || t.failed;
				onError();
				throw e;
			} );
	}

	// Kütüphanede arama etiketi yer kazanmak için gizli (folders.css); ne aradığı kutunun içinde yazsın.
	media.view.Search.prototype.attributes = _.extend( {}, media.view.Search.prototype.attributes, { placeholder: media.view.l10n.searchLabel || '' } );

	// --- Seçme pencereleri ve ızgara: "Klasöre göre süz" kutusu ---
	var FolderFilter = media.view.AttachmentFilters.extend( {
		id: 'srmf-filter',
		createFilters: function () {
			var list = {
				all: { text: t.allShort, props: { sr_folder: null }, priority: 1 },
				none: { text: t.none, props: { sr_folder: 'none' }, priority: 2 }
			};
			ordered().forEach( function ( item, i ) {
				list[ 'f' + item.folder.id ] = {
					text: _.escape( new Array( item.depth + 1 ).join( '— ' ) + item.folder.name ),
					props: { sr_folder: String( item.folder.id ) },
					priority: 10 + i
				};
			} );
			this.filters = list;
		},
		refresh: function () {
			this.createFilters();
			this.$el.html( _.chain( this.filters ).map( function ( f, value ) {
				return { el: $( '<option></option>' ).val( value ).html( f.text )[ 0 ], priority: f.priority };
			} ).sortBy( 'priority' ).pluck( 'el' ).value() );
			this.select();
		}
	} );

	var Browser = media.view.AttachmentsBrowser;
	media.view.AttachmentsBrowser = Browser.extend( {
		createToolbar: function () {
			Browser.prototype.createToolbar.apply( this, arguments );
			// Galeri/oynatma listesi düzenleme gibi aramasız görünümler süzgeç almaz; diğer bütün seçme pencereleri alır.
			if ( false === this.options.search ) {
				return;
			}
			var props = this.collection.props;
			var controller = this.controller;
			var filter = new FolderFilter( { controller: controller, model: props, priority: -78 } );
			filters.push( filter );
			this.toolbar.set( 'srmfLabel', new media.view.Label( { value: t.filter, attributes: { 'for': 'srmf-filter' }, priority: -78 } ).render() );
			this.toolbar.set( 'srmfFilter', filter.render() );

			if ( document.body.classList.contains( 'upload-php' ) && controller.isModeActive && controller.isModeActive( 'grid' ) ) {
				var move = new media.View( { el: moveSelect(), priority: -75 } );
				// Çekirdek seçim modunda düğme dışındaki öğeleri jQuery ile gizler/gösterir; ondan sonra çalışılır.
				var toggle = function () {
					_.defer( function () {
						move.$el.toggle( controller.isModeActive( 'select' ) );
					} );
				};
				controller.on( 'select:activate select:deactivate', toggle );
				toggle();
				this.toolbar.set( 'srmfMove', move );
			}

			// Açık klasöre yüklenen dosya o klasöre girer.
			props.on( 'change:sr_folder', function () {
				var win = controller.uploader;
				var value = props.get( 'sr_folder' );
				if ( win && win.uploader && win.uploader.param ) {
					win.uploader.param( 'sr_folder', value && 'none' !== value ? value : '' );
				}
			} );
		}
	} );

	// --- Ortam kütüphanesi sayfası: klasör ağacı ---
	if ( ! document.body.classList.contains( 'upload-php' ) ) {
		return;
	}

	// Izgara çerçevesi media-grid'in ready işleyicisinde kurulur; ondan sonra çalışmak için bir tur beklenir.
	$( function () {
		setTimeout( init );
	} );

	function init() {
		var frame = media.frame && media.frame.isModeActive && media.frame.isModeActive( 'grid' ) ? media.frame : null;
		var anchor = frame ? document.querySelector( '#wp-media-grid .media-frame' ) : document.getElementById( 'posts-filter' );
		if ( ! anchor ) {
			return;
		}
		var props = frame ? frame.state().get( 'library' ).props : null;
		var params = new URLSearchParams( location.search );
		var tree = document.createElement( 'aside' );
		tree.className = 'srmf-tree';
		tree.setAttribute( 'aria-label', t.folders );

		var layout = document.createElement( 'div' );
		layout.className = 'srmf-layout';
		anchor.parentNode.insertBefore( layout, anchor );
		layout.appendChild( tree );
		layout.appendChild( anchor );

		function current() {
			var v = frame ? props.get( 'sr_folder' ) : params.get( 'sr_folder' );
			return v ? String( v ) : '';
		}

		function node( value, name, count, depth, editable ) {
			var active = current() === value ? ' is-active' : '';
			return '<li><div class="srmf-node' + active + '" data-folder="' + value + '" style="--depth:' + depth + '">' +
				'<button type="button" class="srmf-node__open"' + ( active ? ' aria-current="true"' : '' ) + '>' +
				'<span class="dashicons dashicons-' + ( '' === value ? 'admin-media' : 'category' ) + '" aria-hidden="true"></span>' +
				'<span class="srmf-node__name">' + _.escape( name ) + '</span><span class="srmf-node__count">' + count + '</span></button>' +
				( editable ? '<button type="button" class="srmf-node__tool" data-srmf-rename title="' + _.escape( t.rename ) + '"><span class="dashicons dashicons-edit" aria-hidden="true"></span><span class="screen-reader-text">' + _.escape( t.rename ) + '</span></button>' +
					'<button type="button" class="srmf-node__tool" data-srmf-delete title="' + _.escape( t.remove ) + '"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span class="screen-reader-text">' + _.escape( t.remove ) + '</span></button>' : '' ) +
				'</div></li>';
		}

		function render() {
			var html = node( '', t.all, data.tree.all, 0, false ) + node( 'none', t.none, data.tree.none, 0, false );
			ordered().forEach( function ( item ) {
				html += node( String( item.folder.id ), item.folder.name, item.folder.count, item.depth, data.canEdit );
			} );
			tree.innerHTML = '<div class="srmf-tree__head"><h2>' + _.escape( t.folders ) + '</h2>' +
				( data.canEdit ? '<button type="button" class="button button-small" data-srmf-add>+ ' + _.escape( t.add ) + '</button>' : '' ) +
				'</div><ul class="srmf-tree__list">' + html + '</ul>' +
				( lastError ? '<p class="srmf-tree__error" role="alert">' + _.escape( lastError ) + '</p>' : '' ) +
				'<p class="srmf-tree__status" role="status">' + _.escape( status ) + '</p>' +
				'<p class="srmf-tree__hint">' + _.escape( t.drag ) + '</p>';
		}
		onError = render;
		var status = '';

		// Seçili dosyaların kimlikleri: ızgarada Toplu seçim, listede işaretli kutular.
		function selectedIds() {
			if ( frame ) {
				return frame.isModeActive( 'select' ) ? frame.state().get( 'selection' ).pluck( 'id' ) : [];
			}
			return $( '#the-list input[name="media[]"]:checked' ).map( function () { return this.value; } ).get();
		}

		function move( ids, folder ) {
			status = '';
			return request( { 'do': 'move', folder: folder, ids: ids } ).then( function () {
				status = t.moved.replace( '%d', ids.length );
				if ( frame ) {
					frame.state().get( 'selection' ).reset();
				}
				reload();
			} );
		}

		document.addEventListener( 'change', function ( e ) {
			if ( ! e.target.classList.contains( 'srmf-move' ) || '' === e.target.value ) {
				return;
			}
			var ids = selectedIds();
			var folder = e.target.value;
			e.target.value = '';
			if ( ! ids.length ) {
				lastError = t.pick;
				render();
				return;
			}
			move( ids, folder ).catch( function () {} );
		} );

		// Listede açılır liste toplu işlemlerin yanında durur.
		if ( ! frame ) {
			var bulk = document.querySelector( '#posts-filter .tablenav.top .bulkactions' );
			if ( bulk ) {
				bulk.after( moveSelect() );
			}
		}

		// Ad, ağacın içinde açılan kutuya yazılır: Enter ya da dışarı tıklamak kaydeder, Esc vazgeçer.
		function nameField( value, depth, save ) {
			var form = document.createElement( 'form' );
			form.className = 'srmf-node srmf-node--edit';
			form.style.setProperty( '--depth', depth );
			form.innerHTML = '<span class="dashicons dashicons-category" aria-hidden="true"></span>' +
				'<input type="text" class="srmf-node__input" maxlength="200" autocomplete="off" placeholder="' + _.escape( t.name ) + '" aria-label="' + _.escape( t.name ) + '">';
			var input = form.querySelector( 'input' );
			var done = false;
			input.value = value;
			function finish( keep ) {
				var name = input.value.trim();
				if ( done ) {
					return;
				}
				done = true;
				if ( keep && name && name !== value ) {
					input.disabled = true;
					save( name ).catch( function () {} ).then( render );
				} else {
					render();
				}
			}
			form.addEventListener( 'submit', function ( e ) {
				e.preventDefault();
				finish( true );
			} );
			input.addEventListener( 'keydown', function ( e ) {
				if ( 'Escape' === e.key ) {
					e.preventDefault();
					finish( false );
				}
			} );
			input.addEventListener( 'blur', function () {
				finish( true );
			} );
			return form;
		}

		function editName( li, value, depth, save ) {
			var form = nameField( value, depth, save );
			li.innerHTML = '';
			li.appendChild( form );
			form.querySelector( 'input' ).focus();
			form.querySelector( 'input' ).select();
		}

		function open( value ) {
			if ( frame ) {
				props.set( { sr_folder: value || null } );
				return;
			}
			params.delete( 'paged' );
			if ( value ) {
				params.set( 'sr_folder', value );
			} else {
				params.delete( 'sr_folder' );
			}
			location.search = params.toString();
		}

		function reload() {
			if ( frame ) {
				props.set( { ignore: Date.now() } );
				render();
			} else {
				location.reload();
			}
		}

		tree.addEventListener( 'click', function ( e ) {
			var row = e.target.closest( '[data-folder]' );
			var id = row && row.getAttribute( 'data-folder' );
			var name = row && row.querySelector( '.srmf-node__name' ).textContent;
			if ( e.target.closest( '[data-srmf-add]' ) ) {
				// Açık klasör varsa yeni klasör onun altına açılır.
				var parent = /^\d+$/.test( current() ) ? current() : 0;
				var at = parent ? tree.querySelector( '[data-folder="' + parent + '"]' ) : null;
				var li = document.createElement( 'li' );
				var list = tree.querySelector( '.srmf-tree__list' );
				if ( at ) {
					at.parentNode.after( li );
				} else {
					list.appendChild( li );
				}
				editName( li, '', at ? Number( at.style.getPropertyValue( '--depth' ) ) + 1 : 0, function ( n ) {
					return request( { 'do': 'create', name: n, folder: parent } );
				} );
			} else if ( e.target.closest( '[data-srmf-rename]' ) ) {
				editName( row.parentNode, name, Number( row.style.getPropertyValue( '--depth' ) ), function ( n ) {
					return request( { 'do': 'rename', name: n, folder: id } );
				} );
			} else if ( e.target.closest( '[data-srmf-delete]' ) ) {
				( window.srConfirm ? window.srConfirm( t.confirm.replace( '%s', name ) ) : Promise.resolve( window.confirm( t.confirm.replace( '%s', name ) ) ) ).then( function ( yes ) {
					return yes && request( { 'do': 'delete', folder: id } ).then( function () {
						if ( current() === id ) {
							open( '' );
						}
						reload();
					} );
				} );
			} else if ( row ) {
				open( id );
			}
		} );

		// Sürükle: ızgarada toplu seçimdeyse seçilenler, değilse tutulan dosya; listede işaretliler ya da satır.
		var dragging = false;
		var ghost = null;
		document.addEventListener( 'mouseover', function ( e ) {
			var item = e.target.closest( '.attachments .attachment, #the-list tr' );
			if ( item ) {
				item.draggable = true;
				// Görsel kendi başına sürüklenirse tarayıcı onu dosya olarak taşır; sürüklenen hep kart/satır olsun.
				item.querySelectorAll( 'img, a' ).forEach( function ( el ) {
					el.draggable = false;
				} );
			}
		} );
		// Çekirdeğin yükleme alanı (body) her sürüklemede "Yüklemek için bırakın" katmanını açar ve klasör ağacını örter.
		// İçeriden sürüklemede olaylar body'ye ulaşmaz; ağaç dışına bırakılan da hiçbir şey yapmaz (arama kutusuna metin düşmez).
		[ 'dragenter', 'dragover', 'dragleave', 'drop' ].forEach( function ( type ) {
			document.getElementById( 'wpwrap' ).addEventListener( type, function ( e ) {
				if ( dragging ) {
					e.stopPropagation();
					if ( 'drop' === type ) {
						e.preventDefault();
					}
				}
			} );
		} );
		document.addEventListener( 'dragstart', function ( e ) {
			var item = e.target.closest && e.target.closest( '.attachments .attachment, #the-list tr' );
			if ( ! item ) {
				return;
			}
			var ids;
			if ( frame ) {
				var id = Number( item.getAttribute( 'data-id' ) );
				var selection = frame.state().get( 'selection' );
				ids = frame.isModeActive( 'select' ) && selection.get( id ) ? selection.pluck( 'id' ) : [ id ];
			} else {
				var own = item.querySelector( 'input[name="media[]"]' );
				var checked = $( '#the-list input[name="media[]"]:checked' ).map( function () { return this.value; } ).get();
				ids = own && own.checked ? checked : [ item.id.replace( 'post-', '' ) ];
			}
			e.dataTransfer.effectAllowed = 'move';
			e.dataTransfer.setData( 'text/plain', 'srmf:' + ids.join( ',' ) );
			if ( ids.length > 1 ) {
				ghost = document.createElement( 'div' );
				ghost.className = 'srmf-ghost';
				ghost.textContent = t.files.replace( '%d', ids.length );
				document.body.appendChild( ghost );
				e.dataTransfer.setDragImage( ghost, 16, 16 );
			}
			dragging = true;
			document.body.classList.add( 'srmf-dragging' );
		} );
		document.addEventListener( 'dragend', function () {
			dragging = false;
			if ( ghost ) {
				ghost.remove();
				ghost = null;
			}
			document.body.classList.remove( 'srmf-dragging' );
		} );

		tree.addEventListener( 'dragover', function ( e ) {
			var row = e.target.closest( '[data-folder]' );
			if ( row && '' !== row.getAttribute( 'data-folder' ) ) {
				e.preventDefault();
				$( '.srmf-node.is-drop', tree ).removeClass( 'is-drop' );
				row.classList.add( 'is-drop' );
			}
		} );
		tree.addEventListener( 'dragleave', function ( e ) {
			var row = e.target.closest( '[data-folder]' );
			if ( row && ! row.contains( e.relatedTarget ) ) {
				row.classList.remove( 'is-drop' );
			}
		} );
		tree.addEventListener( 'drop', function ( e ) {
			var row = e.target.closest( '[data-folder]' );
			var payload = e.dataTransfer.getData( 'text/plain' );
			if ( ! row || 0 !== payload.indexOf( 'srmf:' ) ) {
				return;
			}
			e.preventDefault();
			row.classList.remove( 'is-drop' );
			var folder = row.getAttribute( 'data-folder' );
			move( payload.slice( 5 ).split( ',' ), 'none' === folder ? 0 : folder ).catch( function () {} );
		} );

		if ( frame ) {
			props.on( 'change:sr_folder', render );
			if ( params.get( 'sr_folder' ) ) {
				open( params.get( 'sr_folder' ) );
			}
		}
		render();
	}
}( jQuery, wp.media ) );
