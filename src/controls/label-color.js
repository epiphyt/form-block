import {
	InspectorControls,
	getColorClassName,
	getColorObjectByAttributeValues,
	getColorObjectByColorValue,
	__experimentalColorGradientSettingsDropdown as ColorGradientSettingsDropdown,
	__experimentalUseMultipleOriginColorsAndGradients as useMultipleOriginColorsAndGradients,
} from '@wordpress/block-editor';
import { createHigherOrderComponent } from '@wordpress/compose';
import { addFilter } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';
import clsx from 'clsx';

/**
 * Get the class name and style to apply the label color to an element.
 *
 * @param {Object} attributes Block attributes
 * @return {Object} Class name and style, both undefined without a label color
 */
export const getLabelColorProps = ( attributes ) => {
	const { customLabelColor, labelColor } = attributes;

	if ( ! labelColor && ! customLabelColor ) {
		return { className: undefined, style: undefined };
	}

	return {
		className: clsx(
			'has-text-color',
			getColorClassName( 'color', labelColor )
		),
		style: labelColor ? undefined : { color: customLabelColor },
	};
};

/**
 * Label color control within the typography panel of a block.
 *
 * @param {Object} props Block properties
 * @return {JSX.Element|null} Label color control
 */
function LabelColorControl( props ) {
	const {
		attributes: { customLabelColor, labelColor },
		clientId,
		setAttributes,
	} = props;
	const colorSettings = useMultipleOriginColorsAndGradients();

	if ( ! colorSettings.hasColorsOrGradients ) {
		return null;
	}

	const colors = colorSettings.colors.flatMap( ( origin ) => origin.colors );

	return (
		<InspectorControls group="typography">
			<ColorGradientSettingsDropdown
				__experimentalIsRenderedInSidebar
				panelId={ clientId }
				{ ...colorSettings }
				settings={ [
					{
						clearable: true,
						colorValue: getColorObjectByAttributeValues(
							colors,
							labelColor,
							customLabelColor
						).color,
						enableAlpha: true,
						label: __( 'Label color', 'form-block' ),
						onColorChange: ( newColor ) => {
							const slug = getColorObjectByColorValue(
								colors,
								newColor
							)?.slug;

							setAttributes( {
								customLabelColor: slug ? undefined : newColor,
								labelColor: slug,
							} );
						},
						resetAllFilter: () => ( {
							customLabelColor: undefined,
							labelColor: undefined,
						} ),
					},
				] }
			/>
		</InspectorControls>
	);
}

/**
 * Register the label color control for a block.
 *
 * @param {string}   blockName   Block name
 * @param {Function} isSupported Whether the control is supported, receives the block attributes
 */
export const registerLabelColorControl = (
	blockName,
	isSupported = () => true
) => {
	// a filter renders it right before the core text color, which groups them
	addFilter(
		'editor.BlockEdit',
		`${ blockName }/label-color`,
		createHigherOrderComponent(
			( BlockEdit ) => ( props ) => (
				<>
					{ props.name === blockName &&
					isSupported( props.attributes ) ? (
						<LabelColorControl { ...props } />
					) : null }
					<BlockEdit { ...props } />
				</>
			),
			'withLabelColorControl'
		)
	);
};
