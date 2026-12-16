import { __, sprintf } from '@wordpress/i18n';

import { input } from './icon';
import { types } from './html-data';
import { radioGroup } from '../radio-group/icon';

const variations = Object.keys( types ).map( ( type ) => {
	const attributes = { type };
	let description = types[ type ]?.description;
	// replaced by the radio group, the variation is for existing radio buttons
	const scope = type === 'radio' ? [] : [ 'inserter', 'transform' ];

	if ( type === 'text' ) {
		scope.push( 'block' );
	} else if ( type === 'reset' ) {
		attributes.value = __( 'Reset', 'form-block' );
	} else if ( type === 'submit' ) {
		attributes.value = __( 'Submit', 'form-block' );
	}

	if ( ! description ) {
		description = sprintf(
			__( 'A single %s field for a form.', 'form-block' ),
			types[ type ].label
		);
	}

	return {
		attributes,
		description,
		icon: input,
		isActive: ( blockAttributes ) => blockAttributes.type === type,
		isDefault: type === 'text',
		name: 'input-' + type,
		scope,
		title: types[ type ].label,
	};
} );

// replaces the input by a radio group block
variations.splice(
	variations.findIndex( ( { name } ) => name === 'input-radio' ) + 1,
	0,
	{
		attributes: { isRadioGroup: true },
		description: __(
			'A set of options, of which only one can be selected.',
			'form-block'
		),
		icon: radioGroup,
		isActive: () => false,
		name: 'input-radio-group',
		scope: [ 'transform' ],
		title: __( 'Radio group', 'form-block' ),
	}
);

export default variations;
