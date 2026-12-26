/* ScriptRaf Formlar: sayfa yenilenmeden gönderim, düğmede durum (data-srf-state: sending → sent), alan hataları.
 * Tema düğmeyi bu duruma göre biçimlendirir (dönen halka, tik); tema yoksa form.css'teki yedek görünür. */
( () => {
	const config = window.srfConfig || {};

	document.querySelectorAll( 'form[data-srf]' ).forEach( ( form ) => {
		form.addEventListener( 'submit', async ( event ) => {
			event.preventDefault();
			const button = form.querySelector( '[type="submit"]' );
			const box = form.querySelector( '[data-srf-message]' );
			if ( button && ( 'true' === button.getAttribute( 'aria-busy' ) || button.dataset.srfState ) ) {
				return;
			}

			clearErrors( form );
			busy( button, true );
			let ok = false;
			try {
				const response = await fetch( config.url, { method: 'POST', body: new FormData( form ), credentials: 'same-origin' } );
				const json = await response.json();
				const data = json.data || {};
				show( box, data.message || config.error, json.success );
				ok = !! json.success;
				if ( json.success ) {
					form.reset();
				} else {
					Object.entries( data.fields || {} ).forEach( ( [ name, message ] ) => fieldError( form, name, message ) );
					const first = form.querySelector( '[aria-invalid="true"]' );
					if ( first ) {
						first.focus();
					}
				}
			} catch ( e ) {
				show( box, config.error, false );
			} finally {
				busy( button, false, ok );
			}
		} );
	} );

	// Gönderilirken "sending"; başarıda birkaç saniye "sent" (tik), sonra düğme eski hâline döner.
	function busy( button, on, ok = false ) {
		if ( ! button ) {
			return;
		}
		button.setAttribute( 'aria-busy', on ? 'true' : 'false' );
		button.disabled = on;
		if ( on ) {
			button.dataset.srfState = 'sending';
			return;
		}
		delete button.dataset.srfState;
		if ( ok ) {
			button.dataset.srfState = 'sent';
			window.setTimeout( () => delete button.dataset.srfState, 3200 );
		}
	}

	function show( box, text, ok ) {
		if ( ! box ) {
			return;
		}
		box.textContent = text;
		box.classList.toggle( 'sr-notice--success', !! ok );
		box.classList.toggle( 'sr-notice--error', ! ok );
	}

	function fieldError( form, name, message ) {
		const field = form.querySelector( `[name="${ CSS.escape( name ) }"], [name="${ CSS.escape( name ) }[]"]` );
		if ( ! field ) {
			return;
		}
		const error = document.createElement( 'p' );
		error.className = 'sr-error';
		error.id = `srf-error-${ form.dataset.srf }-${ name }`;
		error.dataset.srfError = '';
		error.textContent = message;
		field.setAttribute( 'aria-invalid', 'true' );
		field.setAttribute( 'aria-describedby', error.id );
		( field.closest( 'label' ) || field ).after( error );
		field.addEventListener( 'input', () => {
			field.removeAttribute( 'aria-invalid' );
			error.remove();
		}, { once: true } );
	}

	function clearErrors( form ) {
		form.querySelectorAll( '[data-srf-error]' ).forEach( ( el ) => el.remove() );
		form.querySelectorAll( '[aria-invalid]' ).forEach( ( el ) => el.removeAttribute( 'aria-invalid' ) );
	}
} )();
