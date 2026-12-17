import {
	RichText,
	useBlockProps,
	__experimentalUseBorderProps as useBorderProps,
	__experimentalGetShadowClassesAndStyles as useShadowProps,
	__experimentalUseColorProps as useColorProps,
} from '@wordpress/block-editor';
import clsx from 'clsx';
import {
	Button,
	Flex,
	FlexBlock,
	FlexItem,
	TextareaControl,
	ToggleControl,
} from '@wordpress/components';
import { useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { error } from '@wordpress/icons';

import Controls from './controls';
import { getFieldSizingClassName } from '../controls/field-sizing';
import { getLabelColorProps } from '../controls/label-color';
import { stripSpecialChars } from '../data/util';

export default function TextareaEdit( props ) {
	const { attributes, setAttributes } = props;
	const {
		autoComplete,
		cols,
		disabled,
		label,
		maxLength,
		minLength,
		name,
		placeholder,
		readOnly,
		required,
		rows,
		spellCheck,
		size,
		value,
		wrap,
	} = attributes;
	const blockProps = useBlockProps( {
		className: getFieldSizingClassName( attributes ),
	} );
	const borderProps = useBorderProps( attributes );
	const colorProps = useColorProps( attributes );
	const shadowProps = useShadowProps( attributes );
	const elementProps = {
		autoComplete,
		cols,
		disabled,
		maxLength,
		minLength,
		name,
		placeholder,
		readOnly,
		required,
		rows,
		spellCheck,
		size,
		value,
		wrap,
	};
	const filteredProps = Object.keys( elementProps ).reduce(
		( r, key ) => (
			elementProps[ key ] && ( r[ key ] = elementProps[ key ] ), r
		),
		{}
	);
	const labelColorProps = getLabelColorProps( attributes );
	const nameControlRef = useRef( null );
	const nameAttribute = name
		? stripSpecialChars( name, false )
		: stripSpecialChars( label );

	return (
		<div { ...blockProps }>
			<Controls nameControlRef={ nameControlRef } { ...props } />

			<Flex align="center">
				<FlexBlock>
					<RichText
						className={ clsx(
							'form-block__label',
							labelColorProps.className
						) }
						onChange={ ( label ) => setAttributes( { label } ) }
						placeholder={ __( 'Label', 'form-block' ) }
						style={ labelColorProps.style }
						tagName="label"
						value={ label || '' }
					/>
				</FlexBlock>
				{ nameAttribute &&
				! nameAttribute.startsWith( stripSpecialChars( label ) ) ? (
					<FlexItem className="form-block__no-line-height">
						<Button
							aria-label={ __(
								'The label does not match the name of the field.',
								'form-block'
							) }
							className="form-block__is-warning"
							icon={ error }
							onClick={ () => {
								if ( nameControlRef.current ) {
									nameControlRef.current.focus();
								}
							} }
							showTooltip={ true }
						/>
					</FlexItem>
				) : null }
				<FlexItem>
					<ToggleControl
						checked={ !! required }
						label={ __( 'Required', 'form-block' ) }
						onChange={ ( required ) =>
							setAttributes( { required } )
						}
						value={ required || false }
					/>
				</FlexItem>
			</Flex>

			<TextareaControl
				onChange={ ( value ) => setAttributes( { value } ) }
				style={ {
					...borderProps.style,
					...colorProps.style,
					...shadowProps.style,
				} }
				{ ...filteredProps }
			/>
		</div>
	);
}
