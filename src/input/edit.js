import { RichText, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	Flex,
	FlexBlock,
	FlexItem,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useRef } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { error } from '@wordpress/icons';
import clsx from 'clsx';

import Controls from './controls';
import { isAllowedAttribute } from './html-data';
import { CustomDate, isCustomDate } from './modules/custom-date';
import useRadioGroupVariation from './radio-group-variation';
import useRadioOption from './radio-option';
import FormBlockTextControl from '../components/text-control';
import { getFieldSizingClassName } from '../controls/field-sizing';
import { getLabelColorProps } from '../controls/label-color';
import { stripHtml, stripSpecialChars } from '../data/util';

export default function InputEdit( props ) {
	const { attributes, setAttributes } = props;
	const {
		accept,
		alt,
		autoComplete,
		capture,
		checked,
		dirname,
		disabled,
		height,
		label,
		max,
		maxLength,
		min,
		minLength,
		multiple,
		name,
		pattern,
		placeholder,
		readOnly,
		required,
		size,
		spellCheck,
		src,
		step,
		type,
		value,
		width,
	} = attributes;
	const blockProps = useBlockProps();
	const elementProps = {
		accept,
		alt,
		autoComplete,
		capture,
		checked,
		dirname,
		disabled,
		height,
		max,
		maxLength,
		min,
		minLength,
		multiple,
		name,
		pattern,
		placeholder,
		readOnly,
		required,
		size,
		spellCheck,
		src,
		step,
		type,
		value,
		width,
	};
	const isButton = type === 'reset' || type === 'submit';
	const isRadioOption = useRadioOption( props );
	const labelColorProps = getLabelColorProps( attributes );
	const nameControlRef = useRef( null );

	useRadioGroupVariation( props );

	blockProps.className = clsx(
		blockProps.className,
		'is-type-' + type,
		isAllowedAttribute( type, 'fieldSizing' ) &&
			getFieldSizingClassName( attributes ),
		{
			'wp-block-button': isButton,
		}
	);

	if ( type === 'hidden' ) {
		elementProps.help = __(
			'This input is hidden in the frontend.',
			'form-block'
		);
		elementProps.type = 'text';
	}

	const nameAttribute = name
		? stripSpecialChars( name, false )
		: stripSpecialChars( label );

	return (
		<div { ...blockProps }>
			<Controls
				isRadioOption={ isRadioOption }
				nameControlRef={ nameControlRef }
				{ ...props }
			/>

			{ type === 'checkbox' || type === 'radio' ? (
				<Flex>
					<FlexItem>
						<TextControl
							onChange={ ( value ) => setAttributes( { value } ) }
							// let the label receive the focus on insertion
							tabIndex={ isRadioOption ? -1 : undefined }
							{ ...elementProps }
						/>
					</FlexItem>

					{ isAllowedAttribute( type, 'label' ) ? (
						<FlexBlock>
							<RichText
								className={ clsx(
									'form-block__label',
									labelColorProps.className
								) }
								onChange={ ( newLabel ) => {
									const oldLabel = label || '';

									setAttributes( { label: newLabel } );

									if (
										! value ||
										value === oldLabel ||
										value === stripHtml( oldLabel )
									) {
										setAttributes( {
											value: stripHtml( newLabel ),
										} );
									}
								} }
								placeholder={ __( 'Label', 'form-block' ) }
								style={ labelColorProps.style }
								tagName="label"
								value={ label || '' }
							/>
						</FlexBlock>
					) : null }

					{ ! isRadioOption &&
					isAllowedAttribute( type, 'required' ) ? (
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
					) : null }
				</Flex>
			) : (
				<>
					{ isAllowedAttribute( type, 'label' ) ||
					isAllowedAttribute( type, 'required' ) ? (
						<Flex align="center">
							{ isAllowedAttribute( type, 'label' ) ? (
								<FlexBlock>
									<RichText
										className={ clsx(
											'form-block__label',
											labelColorProps.className
										) }
										onChange={ ( label ) =>
											setAttributes( { label } )
										}
										placeholder={ __(
											'Label',
											'form-block'
										) }
										style={ labelColorProps.style }
										tagName="label"
										value={ label || '' }
									/>
								</FlexBlock>
							) : null }
							{ nameAttribute &&
							! nameAttribute.startsWith(
								stripSpecialChars( label )
							) ? (
								<FlexItem className="form-block__no-line-height">
									<Button
										aria-label={ __(
											'The label does not match the name of the field.',
											'form-block'
										) }
										className="form-block__is-warning"
										icon={ error }
										label={ __(
											'The label does not match the name of the field.',
											'form-block'
										) }
										onClick={ () => {
											if ( nameControlRef.current ) {
												nameControlRef.current.focus();
											}
										} }
										showTooltip={ true }
									/>
								</FlexItem>
							) : null }
							{ isAllowedAttribute( type, 'required' ) ? (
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
							) : null }
						</Flex>
					) : null }

					{ isCustomDate( type ) ? (
						<CustomDate
							elementProps={ elementProps }
							{ ...props }
						/>
					) : (
						<FormBlockTextControl
							elementProps={ elementProps }
							{ ...props }
						/>
					) }
				</>
			) }
		</div>
	);
}
