(function ( $ ) {

	$(document).on( 'click', '.get-a-sample-btn', function ( e ) {
		e.preventDefault();
		var $btn      = $( this );
		var productId = $btn.data( 'product_id' );
		if ( ! productId ) return;

		$btn.addClass( 'loading' ).prop( 'disabled', true );

		$.post( diyQQ.wcAddToCartUrl, { product_id: productId, quantity: 1 } )
			.done( function ( response ) {
				$btn.removeClass( 'loading' ).prop( 'disabled', false );
				if ( ! response ) return;

				if ( response.fragments ) {
					$.each( response.fragments, function ( key, value ) {
						$( key ).replaceWith( value );
					} );
				}

				$( '.diy-qq-cart-side' ).removeClass( 'wd-opened' );
				$( '.diy-wc-cart-side' ).addClass( 'wd-opened' );
				$( '.diy-qq-overlay' ).fadeIn( 200 );
			} )
			.fail( function () {
				$btn.removeClass( 'loading' ).prop( 'disabled', false );
			} );
	} );

	function sendToQQ( productId, quantity, area, coveredArea, waste, $trigger ) {
		var originalText = $trigger.text();

		$.post( diyQQ.ajaxUrl, {
			action:             'diy_qq_add',
			nonce:              diyQQ.nonce,
			product_id:         productId,
			quantity:           quantity,
			area:               area,
			covered_area:       coveredArea,
			waste_tile_percent: waste,
		} )
		.done( function ( response ) {
			if ( ! response || ! response.success ) return;

			$trigger.text( 'Added to Quick Quote!' );
			setTimeout( function () {
				$trigger.text( originalText );
			}, 2000 );

			if ( response.data && response.data.fragments ) {
				$.each( response.data.fragments, function( selector, html ) {
					if ( typeof selector === 'string' && selector.charAt(0) === '.' ) {
						$( selector ).replaceWith( html );
					}
				} );
			}

			$( '.diy-wc-cart-side' ).removeClass( 'wd-opened' );
			$( '.diy-qq-cart-side' ).addClass( 'wd-opened' );
			$( '.diy-qq-overlay' ).fadeIn( 200 );
		} );
	}

	document.addEventListener( 'click', function ( e ) {

		var btn = e.target.closest( '.qq-button' );
		if ( ! btn ) return;

		e.preventDefault();
		e.stopImmediatePropagation();

		var productId   = btn.dataset.product_id;
		var quantity    = 1;
		var area        = '';
		var coveredArea = '';
		var waste       = '';

		var $form = $( btn ).closest( 'form.cart' );

		if ( $form.length ) {
			quantity    = $form.find( 'input[name="quantity"]' ).val() || 1;
			area        = $form.find( 'input[name="area"]' ).val() || '';
			coveredArea = $form.find( 'input[name="covered_area"]' ).val() || '';
			waste       = $form.find( 'input[name="waste_tile_percent"]:checked' ).val() || '';
		} else {
			quantity = btn.dataset.quantity || 1;
		}

		if ( ! productId ) return;

		sendToQQ( productId, quantity, area, coveredArea, waste, $( btn ) );

	}, true );

})( jQuery );
