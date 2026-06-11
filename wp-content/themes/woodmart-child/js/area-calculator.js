(function ( $ ) {
	'use strict';

	$( function () {

		recalculate();

		$( '#area-minus' ).on( 'click', function () {
			var current = parseFloat( $( '#area' ).val() ) || 0;
			var next    = Math.max( 0.01, parseFloat( ( current - 1 ).toFixed( 2 ) ) );
			$( '#area' ).val( next );
			recalculate();
		} );

		$( '#area-plus' ).on( 'click', function () {
			var current = parseFloat( $( '#area' ).val() ) || 0;
			var next    = parseFloat( ( current + 1 ).toFixed( 2 ) );
			$( '#area' ).val( next );
			recalculate();
		} );

		$( '#area' ).on( 'input', function () {
			var raw     = $( this ).val();
			var cleaned = raw.replace( /[^0-9.]/g, '' );
			var parts   = cleaned.split( '.' );
			if ( parts.length > 2 ) {
				cleaned = parts[0] + '.' + parts.slice( 1 ).join( '' );
			}
			if ( cleaned !== raw ) {
				$( this ).val( cleaned );
			}
			recalculate();
		} ).on( 'change', function () {
			recalculate();
		} );

		$( '.waste_tile_percent' ).on( 'change', function () {
			recalculate();
		} );

		function recalculate() {
			var area       = parseFloat( $( '#area' ).val() ) || 0;
			var perPackBox = parseFloat( $( '.per-pack-box' ).val() ) || 0;
			var wasteVal   = parseFloat( $( 'input[name="waste_tile_percent"]:checked' ).val() ) || 0;

			if ( area <= 0 || perPackBox <= 0 ) {
				$( '.boxes-detail' ).hide();
				return;
			}

			$( '.boxes-detail' ).show();

			var waste        = ( wasteVal / 100 ) * area;
			var totalBoxes   = Math.ceil( ( area + waste ) / perPackBox );
			var coveredArea  = ( perPackBox * totalBoxes ).toFixed( 3 );

			$( '.boxes-of-product' ).text( totalBoxes );
			$( '.cover-area' ).html( area + 'm<sup>2</sup>' );
			$( '.notes-area' ).html( coveredArea + 'm<sup>2</sup>' );

			if ( wasteVal ) {
				$( '.wastage-message' ).text( ' including ' + wasteVal + '% wastage.' );
			} else {
				$( '.wastage-message' ).text( '' );
			}

			$( 'input[name="quantity"]' ).val( totalBoxes );

			$( '#covered-area' ).val( coveredArea );
			$( '.no-of-boxes' ).val( totalBoxes );
		}

	} );
} )( jQuery );
