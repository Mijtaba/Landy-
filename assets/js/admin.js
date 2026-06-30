/**
 * Admin scripts for Laundry Service Plugin.
 */
( function( $ ) {
	'use strict';

	function toNumber( value ) {
		var number = parseFloat( value );

		return isNaN( number ) ? 0 : number;
	}

	function formatMoney( amount ) {
		var symbol = window.LaundryAdminPricing ? window.LaundryAdminPricing.currencySymbol : 'EUR ';

		return symbol + amount.toFixed( 2 );
	}

	function updateIndexes() {
		$( '#laundry-pricing-rows .laundry-pricing-row' ).each( function( index ) {
			$( this ).find( 'input' ).each( function() {
				var name = $( this ).attr( 'name' );

				if ( name ) {
					$( this ).attr( 'name', name.replace( /laundry_items\[\d+\]/, 'laundry_items[' + index + ']' ) );
				}
			} );
		} );
	}

	function updateTotals() {
		var finalAmount = 0;
		var deposit = window.LaundryAdminPricing ? toNumber( window.LaundryAdminPricing.depositAmount ) : 49;

		$( '#laundry-pricing-rows .laundry-pricing-row' ).each( function() {
			var $row = $( this );
			var quantity = toNumber( $row.find( '.laundry-item-quantity' ).val() );
			var unitPrice = toNumber( $row.find( '.laundry-item-unit-price' ).val() );
			var lineTotal = quantity * unitPrice;

			$row.find( '.laundry-item-line-total' ).val( lineTotal.toFixed( 2 ) );
			finalAmount += lineTotal;
		} );

		$( '#laundry-final-amount' ).val( finalAmount.toFixed( 2 ) );
		$( '#laundry-remaining-amount' ).val( Math.max( 0, finalAmount - deposit ).toFixed( 2 ) );
		$( '#laundry-final-amount-display' ).text( formatMoney( finalAmount ) );
		$( '#laundry-remaining-amount-display' ).text( formatMoney( Math.max( 0, finalAmount - deposit ) ) );
	}

	function getNewRow() {
		var index = $( '#laundry-pricing-rows .laundry-pricing-row' ).length;
		var removeText = window.LaundryAdminPricing ? window.LaundryAdminPricing.removeText : 'Remove';

		return '' +
			'<tr class="laundry-pricing-row">' +
				'<td><input type="text" name="laundry_items[' + index + '][name]" value="" class="widefat laundry-item-name" /></td>' +
				'<td><input type="number" name="laundry_items[' + index + '][quantity]" value="" min="0" step="1" class="widefat laundry-item-quantity" /></td>' +
				'<td><input type="number" name="laundry_items[' + index + '][unit_price]" value="" min="0" step="0.01" class="widefat laundry-item-unit-price" /></td>' +
				'<td><input type="number" name="laundry_items[' + index + '][line_total]" value="" min="0" step="0.01" class="widefat laundry-item-line-total" readonly /></td>' +
				'<td><button type="button" class="button laundry-remove-pricing-row">' + removeText + '</button></td>' +
			'</tr>';
	}

	$( function() {
		$( document ).on( 'input', '.laundry-item-quantity, .laundry-item-unit-price', updateTotals );

		$( document ).on( 'click', '#laundry-add-pricing-row', function( event ) {
			event.preventDefault();
			$( '#laundry-pricing-rows' ).append( getNewRow() );
			updateTotals();
		} );

		$( document ).on( 'click', '.laundry-remove-pricing-row', function( event ) {
			event.preventDefault();

			if ( $( '#laundry-pricing-rows .laundry-pricing-row' ).length > 1 ) {
				$( this ).closest( '.laundry-pricing-row' ).remove();
			} else {
				$( this ).closest( '.laundry-pricing-row' ).find( 'input' ).val( '' );
			}

			updateIndexes();
			updateTotals();
		} );

		updateTotals();
	} );
}( jQuery ) );
