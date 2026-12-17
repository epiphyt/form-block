import {
	ToggleControl,
	__experimentalToolsPanelItem as ToolsPanelItem,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Get the class name to size a field by its content.
 *
 * @param {Object} attributes Block attributes
 * @return {string|undefined} Class name, undefined if the field has a default size
 */
export const getFieldSizingClassName = ( { fieldSizing } ) =>
	fieldSizing ? 'has-field-sizing-content' : undefined;

/**
 * Field sizing control, must be rendered within the dimensions panel.
 *
 * @param {Object} props Block properties
 * @return {JSX.Element} Field sizing control
 */
export default function FieldSizingControl( {
	attributes: { fieldSizing },
	clientId,
	setAttributes,
} ) {
	const label = __( 'Fit size to content', 'form-block' );

	return (
		<ToolsPanelItem
			hasValue={ () => !! fieldSizing }
			isShownByDefault
			label={ label }
			onDeselect={ () => setAttributes( { fieldSizing: undefined } ) }
			panelId={ clientId }
			resetAllFilter={ () => ( { fieldSizing: undefined } ) }
		>
			<ToggleControl
				checked={ !! fieldSizing }
				label={ label }
				onChange={ ( newValue ) =>
					setAttributes( { fieldSizing: newValue || undefined } )
				}
			/>
		</ToolsPanelItem>
	);
}
