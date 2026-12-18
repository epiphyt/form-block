import { ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { datePickerTypes } from './index';

export default function CustomDateControls( {
	attribute,
	props,
	updateValue,
} ) {
	const updateSettings = ( field, newValue ) => {
		let updatedValue = structuredClone( props.attributes[ attribute ] );

		if ( typeof updatedValue === 'undefined' ) {
			updatedValue = {};
		}

		updatedValue[ field ] = newValue;

		updateValue( updatedValue, attribute );
	};

	return (
		<>
			<ToggleControl
				checked={ !! props?.attributes[ attribute ]?.showPlaceholder }
				className="form-block__block-control"
				label={ __( 'Show placeholders', 'form-block' ) }
				onChange={ ( newValue ) =>
					updateSettings( 'showPlaceholder', newValue )
				}
			/>
			<ToggleControl
				checked={ !! props?.attributes[ attribute ]?.showLabel }
				className="form-block__block-control"
				label={ __( 'Show labels', 'form-block' ) }
				onChange={ ( newValue ) =>
					updateSettings( 'showLabel', newValue )
				}
			/>
			{ datePickerTypes.includes( props?.attributes?.type ) ? (
				<ToggleControl
					checked={
						!! props?.attributes[ attribute ]?.showDatePicker
					}
					className="form-block__block-control"
					label={ __( 'Show date picker', 'form-block' ) }
					onChange={ ( newValue ) =>
						updateSettings( 'showDatePicker', newValue )
					}
				/>
			) : null }
		</>
	);
}
