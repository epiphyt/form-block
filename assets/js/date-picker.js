/* global $A, formBlockDatePicker */
document.addEventListener( 'DOMContentLoaded', () => {
	const toggles = document.querySelectorAll(
		'.form-block__date-picker-toggle'
	);

	for ( const toggle of toggles ) {
		initDatePicker( toggle );
	}
} );

/**
 * Initialize a date picker for a custom date field.
 *
 * @param {HTMLButtonElement} toggle Button to open the date picker
 */
function initDatePicker( toggle ) {
	const group = toggle.closest( '.form-block__input-group' );
	const container = group.querySelector(
		'.form-block__date-picker--container'
	);
	const input = group.querySelector( '.form-block__date-picker-value' );
	const fields = {
		day: group.querySelector( 'input[data-type="day"]' ),
		month: group.querySelector( 'input[data-type="month"]' ),
		year: group.querySelector( 'input[data-type="year"]' ),
	};

	if (
		! container ||
		! input ||
		! fields.day ||
		! fields.month ||
		! fields.year
	) {
		return;
	}

	// the date picker reads its initial date from a single input
	const syncValue = () => {
		input.value = getDateString( fields );
	};

	group.addEventListener( 'input', syncValue );
	group.closest( 'form' )?.addEventListener( 'reset', () => {
		input.value = '';
	} );
	syncValue();

	$A.setDatepicker( {
		...formBlockDatePicker.settings,
		afterRemove: () => {
			container.hidden = true;
		},
		append: true,
		// unhide before rendering, since focus moves into the calendar
		beforeRender: () => {
			container.hidden = false;
		},
		id: toggle.id + '-calendar',
		inputDateFormat: 'YYYY-MM-DD',
		input,
		onActivate: ( event, dc ) => {
			setFields( fields, dc.range.current );
			dc.remove();
			toggle.focus();
			dc.triggerClicked = false;
		},
		returnFocusTo: toggle,
		root: container,
		toggle,
	} );

	// the value input is no visible content to describe or control
	toggle.removeAttribute( 'aria-controls' );
	toggle.removeAttribute( 'aria-describedby' );
}

/**
 * Get a date string in the format YYYY-MM-DD from separate fields.
 *
 * @param {Object} fields Day, month and year input fields
 * @return {string} Date string or an empty string if incomplete
 */
function getDateString( fields ) {
	const day = parseInt( fields.day.value, 10 );
	const month = parseInt( fields.month.value, 10 );
	const year = parseInt( fields.year.value, 10 );

	if ( ! day || ! month || isNaN( year ) ) {
		return '';
	}

	return [
		String( year ).padStart( 4, '0' ),
		String( month ).padStart( 2, '0' ),
		String( day ).padStart( 2, '0' ),
	].join( '-' );
}

/**
 * Set the selected date into separate fields.
 *
 * @param {Object} fields  Day, month and year input fields
 * @param {Object} current Currently selected date of the date picker
 */
function setFields( fields, current ) {
	const values = {
		day: String( current.mDay ).padStart( 2, '0' ),
		month: String( current.month + 1 ).padStart( 2, '0' ),
		year: String( current.year ).padStart( 4, '0' ),
	};

	for ( const [ type, field ] of Object.entries( fields ) ) {
		field.value = values[ type ];
		field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
	}
}
