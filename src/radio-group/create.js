import { createBlock } from '@wordpress/blocks';

const OPTION_TYPES = [ 'checkbox', 'radio' ];

const createGroup = ( attributes, existingOptions = [] ) => {
	const options = [ ...existingOptions ];

	// a group needs at least two options to choose from
	while ( options.length < 2 ) {
		options.push( {} );
	}

	return createBlock(
		'form-block/radio-group',
		attributes,
		options.map( ( option ) =>
			createBlock( 'form-block/input', {
				...option,
				isRadioGroup: undefined,
				name: undefined,
				required: undefined,
				type: 'radio',
			} )
		)
	);
};

export const isOption = ( { type } ) => OPTION_TYPES.includes( type );

export const createGroupByOptions = ( options, attributes = {} ) => {
	const radioButtons = options.filter( ( { type } ) => type === 'radio' );

	return createGroup(
		{
			...attributes,
			groupName: radioButtons.find( ( { name } ) => name )?.name || '',
			isRequired: radioButtons.some( ( { required } ) => required ),
		},
		options
	);
};

/**
 * Create a radio group from a single input.
 *
 * @param {Object} attributes Attributes of the input
 * @return {Object} Radio group block
 */
export const createGroupByInput = ( attributes ) => {
	if ( isOption( attributes ) ) {
		return createGroupByOptions( [ attributes ] );
	}

	return createGroup( {
		groupName: attributes.name || '',
		isRequired: !! attributes.required,
		legend: attributes.label,
	} );
};
