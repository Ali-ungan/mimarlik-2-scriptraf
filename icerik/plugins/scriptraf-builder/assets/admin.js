/**
 * ScriptRaf Builder düzenleyicisi: modül ekleme/sıralama/gizleme, tekrarlayıcı, medya, show_if,
 * gönderimde değerleri JSON'a toplama.
 */
( function ( $ ) {
	'use strict';

	var i18n = window.srbI18n || {};
	var uid = 0;

	function fmt( s, v ) {
		return String( s ).replace( /%[sd]/, v );
	}

	// Bir alan kümesinin kendi alanları (iç içe tekrarlayıcıların alanları hariç).
	function ownFields( fieldsEl ) {
		return $( fieldsEl ).find( '[data-name]' ).filter( function () {
			return $( this ).closest( '[data-srb-fields]' )[ 0 ] === fieldsEl;
		} );
	}

	function fieldValue( $f ) {
		var type = $f.data( 'type' );
		var $in = $f.find( '[data-srb-input]' ).first();

		switch ( type ) {
			case 'toggle':
				return $in.is( ':checked' );
			case 'choice':
				return $in.is( 'select' ) ? $in.val() : ( $in.find( 'input:checked' ).val() || '' );
			case 'number':
				return '' === $in.val() ? null : Number( $in.val() );
			case 'wysiwyg':
				var ed = window.tinymce && window.tinymce.get( $in.attr( 'id' ) );
				if ( ed && ! ed.isHidden() ) {
					ed.save();
				}
				return $in.val();
			case 'image':
			case 'file':
				return Number( $in.find( '.srb-media__item' ).first().data( 'id' ) ) || 0;
			case 'gallery':
				return $in.find( '.srb-media__item' ).map( function () {
					return Number( $( this ).data( 'id' ) );
				} ).get();
			case 'url':
				if ( $in.is( '.srb-lookup' ) ) {
					var $chip = $in.find( '.srb-lookup__item' ).first();
					return $chip.length ? String( $chip.attr( 'data-value' ) ) : $.trim( $in.find( '.srb-lookup__search' ).val() );
				}
				break;
			case 'post':
			case 'term':
				var ids = $in.find( '.srb-lookup__item' ).map( function () {
					return Number( $( this ).attr( 'data-value' ) );
				} ).get();
				return $in.is( '[data-multiple]' ) ? ids : ids[ 0 ] || 0;
			case 'repeater':
				return $in.children( '[data-srb-rows]' ).children( '[data-srb-row]' ).filter( function () {
					return ! isBlankLine( this );
				} ).map( function () {
					return [ collect( $( this ).children( '[data-srb-fields]' )[ 0 ] ) ];
				} ).get();
		}
		return $in.val() || '';
	}

	// Tek çizgilik listede boş bırakılan satır kaydedilmez (sunucu da atar: srb_is_blank_line).
	function isBlankLine( row ) {
		return $( row ).hasClass( 'srb-line' ) && ! ownFields( $( row ).children( '[data-srb-fields]' )[ 0 ] ).filter( function () {
			return 'choice' !== $( this ).data( 'type' ) && ! isEmpty( fieldValue( $( this ) ) );
		} ).length;
	}

	// Üst sınıra gelince ekleme düğmesi kapanır, nedeni yanında yazar.
	function updateLimits( scope ) {
		$( scope ).find( '.srb-repeater' ).addBack( '.srb-repeater' ).each( function () {
			var max = Number( $( this ).data( 'max' ) ) || 0;
			var full = max > 0 && $( this ).children( '[data-srb-rows]' ).children( '[data-srb-row]' ).length >= max;
			var $foot = $( this ).children( '.srb-repeater__foot' );
			$foot.children( '[data-srb-add-row]' ).prop( 'disabled', full );
			$foot.children( '[data-srb-limit]' ).prop( 'hidden', ! full );
		} );
	}

	function collect( fieldsEl ) {
		var out = {};
		ownFields( fieldsEl ).each( function () {
			var $f = $( this );
			out[ $f.data( 'name' ) ] = fieldValue( $f );
		} );
		return out;
	}

	function isEmpty( v ) {
		return null === v || '' === v || 0 === v || false === v || ( Array.isArray( v ) && ! v.length );
	}

	// show_if: aynı kümedeki alanın değerine göre göster/gizle.
	function applyConditions( fieldsEl ) {
		var values = collect( fieldsEl );
		ownFields( fieldsEl ).filter( '[data-show-if]' ).each( function () {
			var cond = $( this ).data( 'show-if' );
			var want = [].concat( cond.value );
			var have = values[ cond.field ];
			var show = want.some( function ( w ) {
				return String( w ) === String( have ) || ( true === w && true === have ) || ( false === w && false === have );
			} );
			$( this ).toggle( show ).toggleClass( 'is-conditional-hidden', ! show );
		} );
	}

	function summary( fieldsEl, preferred ) {
		var $fields = ownFields( fieldsEl );
		// Özet: belirtilen alan, yoksa dolu ilk metin alanı.
		var $f = preferred ? $fields.filter( '[data-name="' + preferred + '"]' ) : $fields.filter( '[data-type="text"]' ).filter( function () {
			return '' !== $( this ).find( '[data-srb-input]' ).val();
		} ).first();
		if ( ! $f.length ) {
			return '';
		}
		var $in = $f.find( '[data-srb-input]' ).first();
		var text = $in.is( 'select' ) ? $in.find( 'option:selected' ).text() : ( $in.find( 'input:checked' ).next().text() || $in.val() || '' );
		return String( text ).replace( /[{}]/g, '' ).slice( 0, 80 );
	}

	function refreshSummaries( scope ) {
		$( scope ).find( '[data-srb-module]' ).addBack( '[data-srb-module]' ).each( function () {
			var fields = $( this ).children( '.srb-module__body' ).children( '[data-srb-fields]' )[ 0 ];
			if ( fields ) {
				$( this ).find( '> .srb-module__bar [data-srb-summary]' ).text( summary( fields ) );
			}
		} );
		$( scope ).find( '[data-srb-row]' ).addBack( '[data-srb-row]' ).each( function () {
			var pref = $( this ).closest( '[data-collapsed]' ).data( 'collapsed' );
			$( this ).find( '> .srb-row__bar [data-srb-summary]' ).text( summary( $( this ).children( '[data-srb-fields]' )[ 0 ], pref ) || i18n.emptyRow );
		} );
	}

	// <template>'ten gelen kopyaya benzersiz kimlik/ad verir.
	function stamp( $el ) {
		$el.find( 'input, select, textarea' ).each( function () {
			if ( ! this.id ) {
				this.id = 'srb-n' + ( ++uid );
			}
		} );
		$el.find( '.srb-field' ).each( function () {
			var $label = $( this ).children( 'label.srb-label' );
			var $in = $( this ).find( '[data-srb-input]' ).first();
			if ( $label.length && $in.is( 'input, select, textarea' ) && ! $label.attr( 'for' ) ) {
				$label.attr( 'for', $in.attr( 'id' ) );
			}
		} );
		$el.find( '.srb-segment' ).each( function () {
			var name = 'srb-r' + ( ++uid );
			$( this ).find( 'input[type=radio]' ).attr( 'name', name );
		} );
		return $el;
	}

	// TinyMCE iframe'i DOM'da taşınınca bozulur: taşımadan önce kaldırılır, sonra yeniden kurulur.
	function initEditors( scope ) {
		if ( ! window.wp || ! wp.editor || ! wp.editor.initialize ) {
			return;
		}
		$( scope ).find( 'textarea[data-srb-wysiwyg]' ).each( function () {
			// Kapalı modül ya da satırdaki editör, açılınca kurulur.
			if ( $( this ).closest( '[data-srb-module]:not(.is-open), .srb-row.is-collapsed' ).length ) {
				return;
			}
			if ( $( this ).closest( 'template' ).length || $( this ).prop( 'disabled' ) || window.tinymce && window.tinymce.get( this.id ) ) {
				return;
			}
			if ( ! this.id ) {
				this.id = 'srb-n' + ( ++uid );
			}
			var css = [ wp.editor.getDefaultSettings().tinymce.content_css, i18n.editorCss ].filter( Boolean ).join( ',' );
			var basic = 'basic' === $( this ).data( 'srb-wysiwyg' );
			wp.editor.initialize( this.id, {
				tinymce: $.extend(
					{ wpautop: true, height: basic ? 140 : 220, toolbar1: 'bold,italic,bullist,numlist,link,unlink', content_css: css },
					basic ? {} : window.srbEditor
				),
				quicktags: true // Görsel / Kod sekmeleri.
			} );
		} );
	}

	function removeEditors( scope ) {
		if ( ! window.wp || ! wp.editor || ! wp.editor.remove ) {
			return;
		}
		$( scope ).find( 'textarea[data-srb-wysiwyg]' ).each( function () {
			var ed = window.tinymce && window.tinymce.get( this.id );
			if ( ed ) {
				if ( ! ed.isHidden() ) { // Kod sekmesindeyken güncel metin textarea'dadır.
					ed.save();
				}
				wp.editor.remove( this.id );
			}
		} );
	}

	function moveWithEditors( $el, move ) {
		removeEditors( $el );
		move();
		initEditors( $el );
	}

	function updateEmpty( $builder ) {
		var any = $builder.find( '[data-srb-modules] > [data-srb-module]' ).length > 0;
		$builder.find( '[data-srb-empty]' ).prop( 'hidden', any );
		// Modül varken düz içerik sitede görünmez; editör de görünmez.
		var ed = window.tinymce && window.tinymce.get( 'content' );
		var text = ed && ! ed.isHidden() ? ed.getContent() : $( '#content' ).val();
		showEditor( ! any && !! $.trim( text || '' ) );
	}

	function showEditor( show ) {
		$( document.body ).toggleClass( 'srb-no-editor', ! show );
		if ( show ) {
			$( window ).trigger( 'resize' ); // Gizliyken kurulan editör ölçüsünü yenilesin.
		}
	}

	function setupSortable( scope ) {
		var opts = function ( items, handle ) {
			return {
				items: items,
				handle: handle,
				axis: 'y',
				tolerance: 'pointer',
				placeholder: 'srb-placeholder',
				forcePlaceholderSize: true,
				start: function ( e, ui ) {
					removeEditors( ui.item );
				},
				stop: function ( e, ui ) {
					initEditors( ui.item );
				}
			};
		};
		$( scope ).find( '[data-srb-modules]' ).addBack( '[data-srb-modules]' ).each( function () {
			if ( ! $( this ).closest( '.is-locked' ).length && ! $( this ).sortable( 'instance' ) ) {
				$( this ).sortable( opts( '> [data-srb-module]', '> .srb-module__bar .srb-handle' ) );
			}
		} );
		$( scope ).find( '[data-srb-rows]' ).each( function () {
			if ( ! $( this ).closest( 'template' ).length && ! $( this ).closest( '.is-locked' ).length && ! $( this ).sortable( 'instance' ) ) {
				$( this ).sortable( opts( '> [data-srb-row]', '> .srb-handle, > .srb-row__bar .srb-handle' ) );
			}
		} );
		$( scope ).find( '.srb-lookup[data-multiple]:not([data-locked]) > .srb-lookup__chosen' ).each( function () {
			if ( ! $( this ).closest( 'template' ).length && ! $( this ).sortable( 'instance' ) ) {
				$( this ).sortable( {
					items: '> li',
					axis: 'y',
					tolerance: 'pointer',
					cancel: 'a, button',
					placeholder: 'srb-lookup__item srb-placeholder',
					forcePlaceholderSize: true,
					stop: function () {
						$( this ).closest( '.srb-lookup' ).find( '.srb-lookup__search' ).trigger( 'change' );
					}
				} );
			}
		} );
	}

	function setupScope( scope ) {
		$( scope ).find( '[data-srb-fields]' ).each( function () {
			applyConditions( this );
		} );
		refreshSummaries( scope );
		updateLimits( scope );
		setupSortable( scope );
		initEditors( scope );
	}

	function newModuleId() {
		return 'm_' + Math.random().toString( 36 ).slice( 2, 8 );
	}

	// Modül pencerede düzenlenir. Kart yerinde kalır (yalnız CSS ile öne çıkar): TinyMCE iframe'i taşınmaz,
	// yazılanlar formda durur ve sayfanın Güncelle düğmesiyle kaydedilir; ayrıca istek gerekmez.
	function openModule( $m ) {
		closeModule();
		$m.addClass( 'is-open' ).find( '> .srb-module__bar [data-srb-toggle]' ).attr( 'aria-expanded', 'true' );
		$( 'body' ).addClass( 'srb-modal-open' );
		initEditors( $m );
		$m.children( '.srb-module__body' ).scrollTop( 0 ).find( '[data-srb-input]' ).filter( 'input:not([type=hidden]), textarea' ).first().trigger( 'focus' );
	}

	function closeModule() {
		var $m = $( '.srb-module.is-open' );
		if ( ! $m.length ) {
			return;
		}
		$m.removeClass( 'is-open' );
		$( 'body' ).removeClass( 'srb-modal-open' );
		refreshSummaries( $m );
		$m.find( '> .srb-module__bar [data-srb-toggle]' ).attr( 'aria-expanded', 'false' ).trigger( 'focus' );
	}

	$( document ).on( 'click', '[data-srb-toggle]', function () {
		var $m = $( this ).closest( '[data-srb-module]' );
		if ( $m.hasClass( 'is-open' ) ) {
			closeModule();
		} else {
			openModule( $m );
		}
	} );
	$( document ).on( 'click', '[data-srb-close]', closeModule );
	// Karartılmış alana basınca kapanır (mousedown: metin seçerken dışarı taşmak kapatmasın).
	$( document ).on( 'mousedown', '.srb-module.is-open', function ( e ) {
		if ( e.target === this ) {
			closeModule();
		}
	} );
	$( document ).on( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && ! $( e.target ).closest( 'dialog, .srb-menu[open], #wp-link-wrap, .media-modal, .mce-container' ).length ) {
			closeModule();
		}
	} );

	// "Düz metin yaz": modülsüz sayfada editörü açar.
	$( document ).on( 'click', '[data-srb-plain]', function () {
		showEditor( true );
		$( '#postdivrich' )[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
		var ed = window.tinymce && window.tinymce.get( 'content' );
		if ( ed && ! ed.isHidden() ) {
			ed.focus();
		} else {
			$( '#content' ).trigger( 'focus' );
		}
	} );

	// İşlem menüsü: seçimden sonra, dışarı tıklayınca ve Esc ile kapanır.
	$( document ).on( 'click keydown', function ( e ) {
		if ( 'keydown' === e.type && 'Escape' !== e.key ) {
			return;
		}
		var inside = 'click' === e.type && ! $( e.target ).closest( '.srb-menu__list' ).length ? $( e.target ).closest( '.srb-menu' )[ 0 ] : null;
		$( '.srb-menu[open]' ).each( function () {
			if ( this !== inside ) {
				this.open = false;
			}
		} );
	} );

	// Modül araçları.
	$( document ).on( 'click', '[data-srb-up], [data-srb-down]', function () {
		var $m = $( this ).closest( '[data-srb-module]' );
		var up = this.hasAttribute( 'data-srb-up' );
		var $to = up ? $m.prev( '[data-srb-module]' ) : $m.next( '[data-srb-module]' );
		if ( $to.length ) {
			moveWithEditors( $m, function () {
				$m[ up ? 'insertBefore' : 'insertAfter' ]( $to );
			} );
			$m.find( '> .srb-module__bar summary' ).trigger( 'focus' );
			$m[ 0 ].scrollIntoView( { block: 'nearest' } );
		}
	} );

	$( document ).on( 'click', '[data-srb-hide]', function () {
		var $m = $( this ).closest( '[data-srb-module]' );
		var hidden = ! $m.attr( 'data-hidden' );
		$m.toggleClass( 'is-hidden', hidden );
		if ( hidden ) {
			$m.attr( 'data-hidden', '1' );
		} else {
			$m.removeAttr( 'data-hidden' );
		}
	} );

	// Panel onay penceresi (scriptraf-admin); yoksa tarayıcının kutusu.
	function ask( message ) {
		return window.srConfirm ? window.srConfirm( message ) : Promise.resolve( window.confirm( message ) );
	}

	$( document ).on( 'click', '[data-srb-remove]', function () {
		var $m = $( this ).closest( '[data-srb-module]' );
		var $builder = $m.closest( '[data-srb-builder]' );
		$m.find( '.srb-menu[open]' ).prop( 'open', false );
		ask( i18n.confirmRemove ).then( function ( yes ) {
			if ( ! yes ) {
				return;
			}
			if ( $m.hasClass( 'is-open' ) ) {
				closeModule();
			}
			removeEditors( $m );
			$m.remove();
			updateEmpty( $builder );
		} );
	} );

	$( document ).on( 'click', '[data-srb-duplicate]', function () {
		var $m = $( this ).closest( '[data-srb-module]' );
		removeEditors( $m );
		var $copy = $m.clone().removeClass( 'is-open' );
		// clone() seçili/yazılan değerleri değil, öznitelikleri kopyalar: değerler elle taşınır.
		var $src = $m.find( 'input, select, textarea' );
		$copy.find( 'input, select, textarea' ).each( function ( i ) {
			var src = $src[ i ];
			if ( 'checkbox' === src.type || 'radio' === src.type ) {
				this.checked = src.checked;
			} else if ( 'SELECT' === src.tagName ) {
				$( this ).val( $( src ).val() );
			} else {
				this.value = src.value;
			}
		} );
		$copy.find( '[id]' ).removeAttr( 'id' );
		$copy.find( 'label[for]' ).removeAttr( 'for' );
		$copy.find( '.ui-sortable' ).removeClass( 'ui-sortable' ).removeData();
		// TinyMCE sarmalayıcısı kopyada kalmasın: yalnız textarea kalsın.
		$copy.find( '.wp-editor-wrap' ).each( function () {
			var $ta = $( this ).find( 'textarea[data-srb-wysiwyg]' ).show();
			$( this ).replaceWith( $ta );
		} );
		$copy.attr( 'data-id', newModuleId() );
		stamp( $copy ).insertAfter( $m );
		setupScope( $copy );
		initEditors( $m );
	} );

	// Modül seçim penceresi.
	$( document ).on( 'click', '[data-srb-open-picker]', function () {
		var dialog = $( this ).closest( '[data-srb-builder]' ).find( '[data-srb-picker]' )[ 0 ];
		var cat = $( dialog ).data( 'srb-default-cat' ) || '';
		dialog.showModal();
		$( dialog ).find( '[data-srb-cat]' ).filter( function () {
			return ( $( this ).data( 'srb-cat' ) || '' ) === cat;
		} ).addClass( 'is-active' ).siblings().removeClass( 'is-active' );
		$( dialog ).find( '[data-srb-picker-search]' ).val( '' ).trigger( 'input' ).trigger( 'focus' );
	} );

	$( document ).on( 'click', '[data-srb-close-picker]', function () {
		$( this ).closest( 'dialog' )[ 0 ].close();
	} );

	$( document ).on( 'click', 'dialog[data-srb-picker]', function ( e ) {
		if ( e.target === this ) {
			this.close();
		}
	} );

	function filterPicker( dialog ) {
		var q = $( dialog ).find( '[data-srb-picker-search]' ).val().toLocaleLowerCase( 'tr' );
		var cat = $( dialog ).find( '[data-srb-cat].is-active' ).data( 'srb-cat' ) || '';
		$( dialog ).find( '[data-srb-pick]' ).each( function () {
			var ok = ( ! cat || $( this ).data( 'cat' ) === cat ) && ( ! q || String( $( this ).data( 'search' ) ).indexOf( q ) > -1 );
			$( this ).prop( 'hidden', ! ok );
		} );
	}

	$( document ).on( 'input', '[data-srb-picker-search]', function () {
		filterPicker( $( this ).closest( 'dialog' )[ 0 ] );
	} );

	$( document ).on( 'click', '[data-srb-cat]', function () {
		$( this ).addClass( 'is-active' ).siblings().removeClass( 'is-active' );
		filterPicker( $( this ).closest( 'dialog' )[ 0 ] );
	} );

	$( document ).on( 'click', '[data-srb-pick]', function () {
		var $builder = $( this ).closest( '[data-srb-builder]' );
		var tpl = $builder.find( 'template[data-srb-module-template="' + $( this ).data( 'srb-pick' ) + '"]' )[ 0 ];
		var $m = stamp( $( document.importNode( tpl.content, true ) ).children().first() );
		$m.attr( 'data-id', newModuleId() );
		$builder.find( '[data-srb-modules]' ).append( $m );
		$( this ).closest( 'dialog' )[ 0 ].close();
		updateEmpty( $builder );
		setupScope( $m );
		$m[ 0 ].scrollIntoView( { block: 'nearest' } );
		openModule( $m );
	} );

	// Tekrarlayıcı.
	$( document ).on( 'click', '[data-srb-add-row]', function () {
		var $rep = $( this ).closest( '.srb-repeater' );
		var $rows = $rep.children( '[data-srb-rows]' );
		var tpl = $rep.children( 'template[data-srb-row-template]' )[ 0 ];
		var $row = stamp( $( document.importNode( tpl.content, true ) ).children().first() );
		$rows.append( $row );
		setupScope( $row );
		updateLimits( $rep );
		$row.find( '[data-srb-input]' ).filter( 'input, textarea' ).first().trigger( 'focus' );
	} );

	$( document ).on( 'click', '[data-srb-row-remove]', function () {
		var $row = $( this ).closest( '[data-srb-row]' );
		var $rep = $row.closest( '.srb-repeater' );
		( $row.hasClass( 'srb-line' ) ? Promise.resolve( true ) : ask( i18n.confirmRow ) ).then( function ( yes ) {
			if ( yes ) {
				removeEditors( $row );
				$row.remove();
				updateLimits( $rep );
				$rep.find( '> .srb-repeater__foot > [data-srb-add-row]' ).trigger( 'focus' );
			}
		} );
	} );

	// Enter sayfayı kaydetmez; listede bir sonraki satırı açar.
	$( document ).on( 'keydown', '[data-srb-fields] input.srb-input', function ( e ) {
		if ( 'Enter' !== e.key || e.originalEvent.isComposing ) {
			return;
		}
		e.preventDefault();
		if ( $( this ).closest( '.srb-lookup.is-open' ).length ) {
			return; // Açık öneri listesinde Enter seçim yapar (lookup).
		}
		var $line = $( this ).closest( '.srb-line' );
		if ( $line.length && ! isBlankLine( $line[ 0 ] ) ) {
			var $next = $line.next( '.srb-line' );
			if ( $next.length ) {
				$next.find( 'input.srb-input' ).first().trigger( 'focus' );
			} else {
				$line.closest( '.srb-repeater' ).find( '> .srb-repeater__foot > [data-srb-add-row]' ).trigger( 'click' );
			}
		}
	} );

	$( document ).on( 'click', '[data-srb-row-toggle]', function () {
		var $row = $( this ).closest( '[data-srb-row]' ).toggleClass( 'is-collapsed' );
		$( this ).attr( 'aria-expanded', $row.hasClass( 'is-collapsed' ) ? 'false' : 'true' );
		if ( ! $row.hasClass( 'is-collapsed' ) ) {
			initEditors( $row );
		}
	} );

	// Sekmeler (tab alanı).
	$( document ).on( 'click', '[data-srb-tab]', function () {
		var $fields = $( this ).closest( '[data-srb-fields]' );
		var i = $( this ).data( 'srb-tab' );
		$( this ).siblings().removeClass( 'is-active' ).attr( 'aria-selected', 'false' );
		$( this ).addClass( 'is-active' ).attr( 'aria-selected', 'true' );
		$fields.children( '[data-srb-panel]' ).each( function () {
			$( this ).prop( 'hidden', Number( $( this ).data( 'srb-panel' ) ) !== i );
		} );
		initEditors( $fields.children( '[data-srb-panel="' + i + '"]' ) );
		// Ayar sayfasında açık sekme hatırlanır: kaydedince aynı sekmeye dönülür.
		if ( $fields.parent( '.srb-card' ).length ) {
			sessionStorage.setItem( 'srb-tab:' + location.pathname + new URLSearchParams( location.search ).get( 'page' ), i );
		}
	} );
	$( function () {
		var i = sessionStorage.getItem( 'srb-tab:' + location.pathname + new URLSearchParams( location.search ).get( 'page' ) );
		if ( null !== i ) {
			$( '.srb-card > [data-srb-fields] > .srb-tabs [data-srb-tab="' + i + '"]' ).trigger( 'click' );
		}
	} );

	// Medya.
	$( document ).on( 'click', '[data-srb-media-pick]', function () {
		var $media = $( this ).closest( '[data-srb-media]' );
		var kind = $media.data( 'srb-media' );
		var mimes = String( $media.data( 'mimes' ) || '' ).split( ',' ).filter( Boolean );
		var frame = wp.media( {
			title: $media.closest( '.srb-field' ).children( '.srb-label' ).text(),
			button: { text: i18n.pick },
			multiple: 'gallery' === kind ? 'add' : false,
			library: mimes.length ? { type: mimes } : {}
		} );
		frame.on( 'select', function () {
			var $list = $media.children( '.srb-media__list' );
			var wrong = false;
			dirty = true;
			if ( 'gallery' !== kind ) {
				$list.empty();
			}
			frame.state().get( 'selection' ).each( function ( att ) {
				var a = att.toJSON();
				if ( mimes.length && mimes.indexOf( a.mime ) < 0 ) {
					wrong = true;
					return;
				}
				if ( $list.children( '[data-id="' + a.id + '"]' ).length ) {
					return;
				}
				var thumb = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : ( 'image' === a.type ? a.url : '' );
				var $li = $( '<li class="srb-media__item">' ).attr( 'data-id', a.id );
				if ( thumb ) {
					$li.append( $( '<img alt="">' ).attr( 'src', thumb ) );
				} else {
					$li.append( '<span class="srb-media__file dashicons dashicons-media-default" aria-hidden="true"></span>' );
				}
				if ( 'image' !== kind || ! thumb ) {
					$li.append( $( '<span class="srb-media__name">' ).text( a.title || a.filename ) );
				}
				$li.append( $( '<button type="button" class="srb-media__remove" data-srb-media-remove>×</button>' ).attr( 'aria-label', i18n.remove ) );
				$list.append( $li );
			} );
			// Uyarı alanın altında çıkar (tarayıcı kutusu yok); doğru dosya seçilince kalkar.
			showError( $media.closest( '.srb-field' ), wrong ? fmt( i18n.invalidType, $media.data( 'exts' ) ) : '' );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '[data-srb-media-remove]', function () {
		$( this ).closest( '.srb-media__item' ).remove();
	} );

	// Değer değişince koşullar ve özetler.
	$( document ).on( 'input change', '[data-srb-fields] [data-srb-input], [data-srb-fields] [data-srb-input] input', function () {
		var fields = $( this ).closest( '[data-srb-fields]' )[ 0 ];
		applyConditions( fields );
		refreshSummaries( $( fields ).closest( '[data-srb-module], [data-srb-row]' ).first() );
	} );

	// Adresi tamamlar: site.com → https://site.com, ad@site.com → mailto:, 0212… → tel:. Anlaşılmıyorsa olduğu gibi kalır.
	function fixUrl( v ) {
		v = $.trim( v );
		if ( '' === v || /^(https?:\/\/|\/|#|\?|mailto:|tel:|sms:|whatsapp:)/i.test( v ) ) {
			return v;
		}
		if ( /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( v ) ) {
			return 'mailto:' + v;
		}
		if ( /^\+?[\d\s()-]{7,}$/.test( v ) ) {
			return 'tel:' + v.replace( /[^\d+]/g, '' );
		}
		return /^[^\s\/]+\.[^\s\/.]{2,}([\/?#]\S*)?$/.test( v ) ? 'https://' + v : v;
	}

	// Alanın hata metni; sorun yoksa ''.
	function fieldError( $f, draft ) {
		var type = $f.data( 'type' );
		var value = fieldValue( $f );
		if ( ! draft && $f[ 0 ].hasAttribute( 'data-required' ) && isEmpty( value ) ) {
			return i18n.required;
		}
		if ( 'url' === type && value && ( /\s/.test( value ) || ! /^(https?:\/\/[^\/]|\/|#|\?|mailto:|tel:|sms:|whatsapp:|post:\d|term:\d|archive:)/i.test( value ) ) ) {
			return i18n.badUrl;
		}
		if ( 'email' === type && value && ! $f.find( '[data-srb-input]' )[ 0 ].checkValidity() ) {
			return i18n.badEmail;
		}
		return '';
	}

	function showError( $f, message ) {
		$f.toggleClass( 'is-invalid', !! message ).children( '.srb-error' ).remove();
		if ( message ) {
			$( '<p class="srb-error" role="alert">' ).text( message ).appendTo( $f );
		}
	}

	$( document ).on( 'change', '.srb-field--url input, .srb-field--email input', function () {
		if ( $( this ).closest( '.srb-field--url' ).length ) {
			this.value = fixUrl( this.value );
		}
		showError( $( this ).closest( '.srb-field' ), fieldError( $( this ).closest( '.srb-field' ), true ) );
	} );

	$( document ).on( 'input change', '.srb-field.is-invalid', function () {
		if ( ! fieldError( $( this ), false ) ) {
			showError( $( this ), '' );
		}
	} );

	// Hatalı alanlar: gizli modüller, koşulla gizlenen alanlar ve boş liste satırları sayılmaz.
	function findInvalid( $scope, draft ) {
		return $scope.find( '.srb-field[data-required], .srb-field--url, .srb-field--email' ).filter( function () {
			var $f = $( this );
			var line = $f.closest( '.srb-line' )[ 0 ];
			if ( $f.closest( 'template, .is-hidden, .is-conditional-hidden' ).length || ( line && isBlankLine( line ) ) ) {
				return false;
			}
			var message = fieldError( $f, draft );
			showError( $f, message );
			return !! message;
		} );
	}

	// Alanı içeren kapalı modül, satır ve sekmeyi açıp alana götürür.
	function reveal( $f ) {
		var $m = $f.closest( '[data-srb-module]' ).not( '.is-open' );
		$m.find( '> .srb-module__bar [data-srb-toggle]' ).trigger( 'click' );
		$f.parents( '.srb-row.is-collapsed' ).each( function () {
			$( this ).find( '> .srb-row__bar [data-srb-row-toggle]' ).trigger( 'click' );
		} );
		$f.parents( '[data-srb-panel][hidden]' ).each( function () {
			$( this ).siblings( '.srb-tabs' ).find( '[data-srb-tab="' + $( this ).data( 'srb-panel' ) + '"]' ).trigger( 'click' );
		} );
		$f[ 0 ].scrollIntoView( { behavior: 'smooth', block: 'center' } );
		$f.find( 'input, textarea, select, button' ).first().trigger( 'focus' );
	}

	// Kaydedilmemiş değişiklik uyarısı: çekirdek yalnız başlık ve editörü izler.
	var dirty = false;
	$( document ).on( 'input change', '[data-srb-fields]', function () {
		dirty = true;
	} );
	$( document ).on( 'click sortstop', '[data-srb-pick], [data-srb-remove], [data-srb-duplicate], [data-srb-hide], [data-srb-up], [data-srb-down], [data-srb-row-remove], [data-srb-media-remove], [data-srb-modules], [data-srb-rows]', function ( e ) {
		if ( 'sortstop' === e.type || ! $( this ).is( '[data-srb-modules], [data-srb-rows]' ) ) {
			dirty = true;
		}
	} );
	$( window ).on( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			return '';
		}
	} );

	// Gönderim: her düzenleyici kendi gizli alanına JSON yazar.
	$( document ).on( 'submit', 'form', function ( e ) {
		var $form = $( this );
		var $builders = $form.find( '[data-srb-builder]' ).not( '.is-locked' );
		var $groups = $form.find( '[data-srb-group]' ).addBack( '[data-srb-group]' );
		if ( ! $builders.length && ! $groups.length ) {
			return;
		}
		$form.find( '.srb-field--url input' ).each( function () {
			this.value = fixUrl( this.value );
		} );
		// Taslak kaydı zorunlu alan beklemez.
		var $invalid = findInvalid( $form, $( document.activeElement ).is( '#save-post' ) );
		if ( $invalid.length ) {
			e.preventDefault();
			e.stopImmediatePropagation();
			reveal( $invalid.first() );
			// Yayın düğmesindeki dönen göstergeyi geri al.
			$( '#publishing-action .spinner, #save-action .spinner' ).removeClass( 'is-active' );
			$( '#publish, #save-post' ).removeClass( 'disabled' );
			return false;
		}

		// Önizleme de formu gönderir ama kaydetmez.
		dirty = dirty && 0 === String( this.target ).indexOf( 'wp-preview' );
		serialize( $form );
	} );

	function serialize( $form ) {
		$form.find( '[data-srb-builder]' ).not( '.is-locked' ).each( function () {
			var list = $( this ).find( '[data-srb-modules] > [data-srb-module]' ).map( function () {
				var $m = $( this );
				var fields = $m.children( '.srb-module__body' ).children( '[data-srb-fields]' )[ 0 ];
				return {
					id: $m.attr( 'data-id' ),
					module: $m.data( 'srb-module' ),
					hidden: !! $m.attr( 'data-hidden' ),
					data: fields ? collect( fields ) : ( $m.data( 'raw' ) || {} )
				};
			} ).get();
			$( this ).closest( '.postbox, form' ).find( '[data-srb-modules-input]' ).val( JSON.stringify( list ) );
		} );
		$form.find( '[data-srb-group]' ).addBack( '[data-srb-group]' ).each( function () {
			var fields = $( this ).find( '[data-srb-fields]' ).first()[ 0 ];
			$( this ).find( '[data-srb-group-input]' ).first().val( JSON.stringify( fields ? collect( fields ) : {} ) );
		} );
	}

	// Terim ekleme formu submit olayı olmadan AJAX ile gönderilir (tags.js, tıklamada): değerler önceden yazılır.
	$( document ).on( 'mousedown keydown', '#addtag #submit', function () {
		serialize( $( '#addtag' ) );
	} );

	// Terim ekleme formu AJAX ile gönderilir: başarıdan sonra alanlar sıfırlanmaz, sayfa yenilenir.
	$( document ).ajaxSuccess( function ( e, xhr, settings ) {
		if ( settings.data && String( settings.data ).indexOf( 'action=add-tag' ) > -1 && $( '#addtag [data-srb-group]' ).length && xhr.responseText.indexOf( 'wp_error' ) < 0 ) {
			dirty = false;
			window.location.reload();
		}
	} );

	/*
	 * Aramalı seçici (fields.php: srb_render_lookup). Bağlantı alanı sayfa, proje, yazı, kategori… seçer ya da elle
	 * yazılan adresi tutar; yazı/terim alanı kimlik tutar. Öneriler yazdıkça srb_lookup isteğiyle gelir.
	 */
	var lookupCache = {};
	var lookupTimer = 0;

	function isAddress( q ) {
		return /^(https?:\/\/|\/|#|\?|mailto:|tel:|sms:|whatsapp:)/i.test( q ) || fixUrl( q ) !== q;
	}

	// Seçilmiş öğe kartı: srb_lookup_chip ile aynı yapı.
	function lookupChip( item ) {
		var $li = $( '<li class="srb-lookup__item">' ).attr( 'data-value', item.value );
		$( '<span class="srb-lookup__title">' ).text( item.title ).appendTo( $li );
		$( '<span class="srb-lookup__kind">' ).text( item.kind ).appendTo( $li );
		if ( item.url ) {
			$( '<a class="srb-lookup__url" target="_blank" rel="noopener">' ).attr( 'href', item.url ).text( item.url ).appendTo( $li );
		}
		$( '<button type="button" class="srb-lookup__remove" data-srb-lookup-remove><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>' )
			.attr( 'aria-label', fmt( i18n.removeItem, item.title ) ).appendTo( $li );
		return $li;
	}

	function lookupClose( $box ) {
		$box.removeClass( 'is-open' ).children( '.srb-lookup__menu' ).remove();
		$box.find( '.srb-lookup__search' ).attr( 'aria-expanded', 'false' ).removeAttr( 'aria-activedescendant' );
	}

	function lookupActive( $box, $opt ) {
		$box.find( '.srb-lookup__option.is-active' ).removeClass( 'is-active' );
		if ( $opt.length ) {
			$opt.addClass( 'is-active' )[ 0 ].scrollIntoView( { block: 'nearest' } );
			$box.find( '.srb-lookup__search' ).attr( 'aria-activedescendant', $opt.attr( 'id' ) );
		}
	}

	function lookupShow( $box, groups, q ) {
		var $menu = $box.children( '.srb-lookup__menu' ).empty();
		var chosen = $box.find( '.srb-lookup__item' ).map( function () {
			return String( $( this ).attr( 'data-value' ) );
		} ).get();
		var n = 0;
		var add = function ( item ) {
			var $o = $( '<div role="option" class="srb-lookup__option">' ).attr( 'id', $menu.attr( 'id' ) + '-' + ( n++ ) ).data( 'item', item );
			$( '<span class="srb-lookup__title">' ).text( item.title ).appendTo( $o );
			if ( item.url ) {
				$( '<span class="srb-lookup__url">' ).text( item.url.replace( /^https?:\/\/[^\/]+/, '' ) || '/' ).appendTo( $o );
			}
			$o.attr( 'aria-selected', chosen.indexOf( String( item.value ) ) > -1 ? 'true' : 'false' ).appendTo( $menu );
		};
		if ( 'url' === $box.data( 'srb-lookup' ) && q && isAddress( q ) ) {
			$( '<div class="srb-lookup__group" role="presentation">' ).text( i18n.typedAddress ).appendTo( $menu );
			add( { typed: fixUrl( q ), title: fixUrl( q ), value: '' } );
		}
		groups.forEach( function ( g ) {
			$( '<div class="srb-lookup__group" role="presentation">' ).text( g.label ).appendTo( $menu );
			g.items.forEach( add );
		} );
		if ( ! n ) {
			$( '<div class="srb-lookup__empty">' ).text( q ? i18n.noMatch : i18n.noItems ).appendTo( $menu );
		}
		if ( q ) {
			lookupActive( $box, $menu.children( '.srb-lookup__option' ).first() );
		}
	}

	function lookupLoad( $box ) {
		var q = $.trim( $box.find( '.srb-lookup__search' ).val() );
		var query = JSON.stringify( $box.data( 'query' ) || {} );
		var key = $box.data( 'srb-lookup' ) + '|' + query + '|' + q;
		clearTimeout( lookupTimer );
		if ( lookupCache[ key ] ) {
			return lookupShow( $box, lookupCache[ key ], q );
		}
		lookupTimer = setTimeout( function () {
			$.get( window.ajaxurl, { action: 'srb_lookup', _ajax_nonce: i18n.lookupNonce, mode: $box.data( 'srb-lookup' ), query: query, q: q } ).done( function ( r ) {
				if ( r && r.success ) {
					lookupCache[ key ] = r.data;
					if ( $box.hasClass( 'is-open' ) && q === $.trim( $box.find( '.srb-lookup__search' ).val() ) ) {
						lookupShow( $box, r.data, q );
					}
				}
			} );
		}, q ? 200 : 0 );
	}

	function lookupOpen( $box ) {
		if ( $box.is( '[data-locked]' ) ) {
			return;
		}
		if ( ! $box.hasClass( 'is-open' ) ) {
			var id = 'srb-l' + ( ++uid );
			$box.addClass( 'is-open' ).append( $( '<div class="srb-lookup__menu" role="listbox">' ).attr( 'id', id ).append( $( '<div class="srb-lookup__empty">' ).text( i18n.loading ) ) );
			$box.find( '.srb-lookup__search' ).attr( { 'aria-expanded': 'true', 'aria-controls': id } );
		}
		lookupLoad( $box );
	}

	function lookupPick( $box, item ) {
		var $input = $box.find( '.srb-lookup__search' );
		var $list = $box.children( '.srb-lookup__chosen' );
		var multiple = $box.is( '[data-multiple]' );
		if ( undefined !== item.typed ) {
			$input.val( item.typed );
		} else {
			var has = $list.children().filter( function () {
				return String( $( this ).attr( 'data-value' ) ) === String( item.value );
			} ).length;
			if ( ! multiple ) {
				$list.empty();
			}
			if ( ! multiple || ! has ) {
				$list.append( lookupChip( item ) );
			}
			$input.val( '' );
		}
		lookupClose( $box );
		$input.trigger( 'change' );
		( multiple || undefined !== item.typed ? $input : $list.find( '[data-srb-lookup-remove]' ).last() ).trigger( 'focus' );
	}

	$( document ).on( 'click', '.srb-lookup__search', function () {
		if ( ! $( this ).closest( '.srb-lookup' ).hasClass( 'is-open' ) ) {
			lookupOpen( $( this ).closest( '.srb-lookup' ) );
		}
	} );

	$( document ).on( 'input', '.srb-lookup__search', function () {
		lookupOpen( $( this ).closest( '.srb-lookup' ) );
	} );

	$( document ).on( 'keydown', '.srb-lookup__search', function ( e ) {
		var $box = $( this ).closest( '.srb-lookup' );
		var $opts = $box.find( '.srb-lookup__option' );
		var $cur = $opts.filter( '.is-active' );
		var open = $box.hasClass( 'is-open' );
		if ( 'ArrowDown' === e.key || 'ArrowUp' === e.key ) {
			e.preventDefault();
			if ( ! open ) {
				return lookupOpen( $box );
			}
			var i = $opts.index( $cur ) + ( 'ArrowDown' === e.key ? 1 : -1 );
			lookupActive( $box, $opts.eq( Math.max( 0, Math.min( $opts.length - 1, i ) ) ) );
		} else if ( 'Enter' === e.key && open ) {
			e.preventDefault();
			return $cur.length ? lookupPick( $box, $cur.data( 'item' ) ) : lookupClose( $box );
		} else if ( 'Escape' === e.key && open ) {
			e.preventDefault();
			e.stopImmediatePropagation(); // Modül penceresi kapanmasın, yalnız liste kapansın.
			lookupClose( $box );
		}
	} );

	// Listeye tıklamak arama kutusundan odağı almaz (kaydırma çubuğu dahil).
	$( document ).on( 'mousedown', '.srb-lookup__menu', function ( e ) {
		e.preventDefault();
		var $opt = $( e.target ).closest( '.srb-lookup__option' );
		if ( $opt.length ) {
			lookupPick( $( this ).closest( '.srb-lookup' ), $opt.data( 'item' ) );
		}
	} );

	$( document ).on( 'focusout', '.srb-lookup', function ( e ) {
		if ( ! e.relatedTarget || ! $.contains( this, e.relatedTarget ) ) {
			lookupClose( $( this ) );
		}
	} );

	$( document ).on( 'click', '[data-srb-lookup-remove]', function () {
		var $box = $( this ).closest( '.srb-lookup' );
		$( this ).closest( '.srb-lookup__item' ).remove();
		$box.find( '.srb-lookup__search' ).trigger( 'change' ).trigger( 'focus' );
	} );

	$( function () {
		// type="url" tarayıcı denetimi /iletisim gibi site içi yolları reddeder; denetimi burası yapar.
		$( '[data-srb-builder], [data-srb-group]' ).closest( 'form' ).attr( 'novalidate', 'novalidate' );
		setupScope( document.body );
	} );
}( jQuery ) );
