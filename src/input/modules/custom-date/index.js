import { Flex, FlexBlock, FlexItem, TextControl } from '@wordpress/components';
import { Fragment } from '@wordpress/element';
import { addFilter, applyFilters } from '@wordpress/hooks';
import { __, _x } from '@wordpress/i18n';
import { calendar, Icon } from '@wordpress/icons';

import FormBlockTextControl from '../../../components/text-control';
import { getLabelColorProps } from '../../../controls/label-color';

import './editor.scss';

const getAllowedInputTypes = () => {
	let types = [
		'date-custom',
		'datetime-local-custom',
		'month-custom',
		'time-custom',
		'week-custom',
	];

	types = applyFilters(
		'formBlock.module.datePicker.allowedInputTypes',
		types
	);

	return types;
};

const addControlTypes = ( controlTypes, props ) => {
	const {
		attributes: { type },
	} = props;

	if ( ! isCustomDate( type ) ) {
		return controlTypes;
	}

	controlTypes.push( {
		attributeName: 'customDate',
		attributes: {},
	} );

	return controlTypes;
};

addFilter(
	'formBlock.input.controlTypes',
	'form-block/custom-date/add-control-types',
	addControlTypes
);

export const isCustomDate = ( type ) => getAllowedInputTypes().includes( type );

export const datePickerTypes = [ 'date-custom', 'datetime-local-custom' ];

export function CustomDate( { elementProps, ...props } ) {
	const {
		attributes: { customDate, label, type },
		setAttributes,
	} = props;
	const labelColorProps = getLabelColorProps( props.attributes );
	const showLabel =
		typeof customDate?.showLabel !== undefined
			? customDate?.showLabel
			: false;
	const showPlaceholder =
		typeof customDate?.showPlaceholder !== undefined
			? customDate?.showPlaceholder
			: true;
	const showDatePicker =
		!! customDate?.showDatePicker && datePickerTypes.includes( type );
	const value = customDate?.value || {};
	let fields;

	const onFieldUpdate = ( field, fieldValue ) => {
		let newValue = structuredClone( customDate );
		newValue.value[ field ] = fieldValue;

		setAttributes( { customDate: newValue } );
	};

	switch ( type ) {
		case 'date-custom':
			fields = _x(
				'month, day, year',
				'date order in lowercase',
				'form-block'
			).split( ', ' );
			break;
		case 'datetime-local-custom':
			fields = _x(
				'month, day, year, hour, minute',
				'date order in lowercase',
				'form-block'
			).split( ', ' );
			break;
		case 'month-custom':
			fields = _x(
				'month, year',
				'date order in lowercase',
				'form-block'
			).split( ', ' );
			break;
		case 'time-custom':
			fields = _x(
				'hour, minute',
				'date order in lowercase',
				'form-block'
			).split( ', ' );
			break;
		case 'week-custom':
			fields = _x(
				'week, year',
				'date order in lowercase',
				'form-block'
			).split( ', ' );
			break;
	}

	const lastDateFieldIndex = fields.findLastIndex( ( field ) =>
		[ 'day', 'month', 'year' ].includes( field )
	);

	return (
		<fieldset className="form-block__date-custom">
			<legend className="screen-reader-text">{ label }</legend>

			<Flex align="flex-end">
				{ fields.map( ( field, index ) => (
					<Fragment key={ index }>
						{ formBlockInputCustomDate[ field ].separator.before ? (
							<FlexItem
								aria-hidden="true"
								className="form-block__date-custom--separator is-before"
							>
								{
									formBlockInputCustomDate[ field ].separator
										.before
								}
							</FlexItem>
						) : null }

						<FlexBlock className={ 'is-type-' + field }>
							<FormBlockTextControl
								elementProps={ elementProps }
								hideLabelFromVision={ ! showLabel }
								label={
									<span { ...labelColorProps }>
										{
											formBlockInputCustomDate[ field ]
												.label
										}
									</span>
								}
								onFieldUpdate={ {
									field,
									onUpdate: onFieldUpdate,
								} }
								type="number"
								placeholder={
									showPlaceholder
										? formBlockInputCustomDate[ field ]
												.placeholder
										: ''
								}
								value={ value ? value[ field ] || '' : '' }
								{ ...props }
							/>
						</FlexBlock>

						{ formBlockInputCustomDate[ field ].separator.after ? (
							<FlexItem
								aria-hidden="true"
								className="form-block__date-custom--separator is-after"
							>
								{
									formBlockInputCustomDate[ field ].separator
										.after
								}
							</FlexItem>
						) : null }

						{ showDatePicker && index === lastDateFieldIndex ? (
							<FlexItem className="form-block__date-picker">
								{ /* same markup as the button block to inherit its styles */ }
								<div className="wp-block-button">
									{ /* preview only, the date picker works in the frontend */ }
									<button
										aria-disabled="true"
										aria-label={ __(
											'Choose date',
											'form-block'
										) }
										className="wp-block-button__link wp-element-button form-block__date-picker-toggle"
										type="button"
									>
										<Icon
											fill="currentColor"
											icon={ calendar }
										/>
									</button>
								</div>
							</FlexItem>
						) : null }
					</Fragment>
				) ) }
			</Flex>
		</fieldset>
	);
}
