import { ExternalLink } from '@wordpress/components';
import { applyFilters } from '@wordpress/hooks';
import { __, _x, sprintf } from '@wordpress/i18n';

const mdnAttributeLinkBase =
	'https://developer.mozilla.org/en-US/docs/Web/HTML/Element/input';

export const attributes = applyFilters( 'formBlock.data.attributes', {
	autoComplete: {
		controlType: 'autocomplete',
		description: __(
			'A value to tell browsers how to autofill the form field.',
			'form-block'
		),
		label: _x( 'Autocomplete', 'HTML attribute name', 'form-block' ),
	},
	checked: {
		controlType: 'toggle',
		description: __(
			'Whether the element is checked by default.',
			'form-block'
		),
		label: _x( 'Checked', 'HTML attribute name', 'form-block' ),
	},
	cols: {
		controlType: 'number',
		description: __(
			'The number of columns of the form element.',
			'form-block'
		),
		label: _x( 'Cols', 'HTML attribute name', 'form-block' ),
		linkOverride: __(
			'https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/textarea#cols',
			'form-block'
		),
	},
	customDate: {
		controlType: 'custom-date',
	},
	dataList: {
		controlType: 'textarea',
		description: __(
			'A list of values that are suggested to the user while filling out the field. Other values can still be entered. Add one value per line.',
			'form-block'
		),
		label: _x( 'Data list', 'HTML attribute name', 'form-block' ),
		linkOverride: __(
			'https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/datalist',
			'form-block'
		),
	},
	disabled: {
		controlType: 'toggle',
		description: __(
			'Whether the form element is disabled and will not be submitted by sending the form.',
			'form-block'
		),
		label: _x( 'Disabled', 'HTML attribute name', 'form-block' ),
	},
	isReplyTo: {
		controlType: 'toggle',
		description: __(
			'Whether to use the value of this field as reply-to in the email to allow automatically answer the user via email.',
			'form-block'
		),
		hideLink: true,
		label: __( 'Use as reply-to', 'form-block' ),
	},
	pattern: {
		controlType: 'text',
		description: __(
			'A pattern the value must match to be valid. Any valid regular expression can be used (without forward slashes in the beginning or the end).',
			'form-block'
		),
		examples: [ 'value', 'd+', '(.*){10,20}' ],
		label: _x( 'Pattern', 'HTML attribute name', 'form-block' ),
	},
	placeholder: {
		controlType: 'text',
		description: __(
			'A placeholder is displayed in the form element before any value is added to it.',
			'form-block'
		),
		label: _x( 'Placeholder', 'HTML attribute name', 'form-block' ),
	},
	readOnly: {
		controlType: 'toggle',
		description: __(
			'If the form element is set to readonly, it cannot be edited but you can still interact with its value (e.g. mark and copy it).',
			'form-block'
		),
		label: _x( 'Readonly', 'HTML attribute name', 'form-block' ),
	},
	rows: {
		controlType: 'number',
		description: __(
			'The number of rows of the form element.',
			'form-block'
		),
		label: _x( 'Rows', 'HTML attribute name', 'form-block' ),
		linkOverride: __(
			'https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/textarea#rows',
			'form-block'
		),
	},
	spellCheck: {
		controlType: 'toggle',
		description: __(
			'Whether the field should be spell checked by the browser.',
			'form-block'
		),
		label: _x( 'Spellcheck', 'HTML attribute name', 'form-block' ),
		linkOverride: __(
			'https://developer.mozilla.org/en-US/docs/Web/HTML/Global_attributes/spellcheck',
			'form-block'
		),
	},
	value: {
		controlType: 'text',
		description: __( 'The value of the input.', 'form-block' ),
		label: _x( 'Value', 'HTML attribute name', 'form-block' ),
	},
	wrap: {
		controlType: 'select',
		description: __(
			'Indicates how the form element should wrap the value for form submission.',
			'form-block'
		),
		label: _x( 'Wrap', 'HTML attribute name', 'form-block' ),
		linkOverride: __(
			'https://developer.mozilla.org/en-US/docs/Web/HTML/Reference/Elements/textarea#wrap',
			'form-block'
		),
		options: [
			{ label: __( 'Soft', 'form-block' ), value: '' },
			{ label: __( 'Hard', 'form-block' ), value: 'hard' },
			{ label: __( 'Off', 'form-block' ), value: 'off' },
		],
	},
} );

export const getAttributeHelp = ( attribute ) => {
	if ( ! attributes[ attribute ].description ) {
		return null;
	}

	return (
		<>
			{ attributes[ attribute ].description ? (
				<p>{ attributes[ attribute ].description }</p>
			) : null }
			{ attributes[ attribute ].examples ? (
				<>
					<h2>{ __( 'Examples', 'form-block' ) }</h2>
					<ul>
						{ attributes[ attribute ].examples.map(
							( example, index ) => (
								<li key={ index }>
									<code className="form-block__inline-code">
										{ example }
									</code>
								</li>
							)
						) }
					</ul>
				</>
			) : null }
			{ ! attributes[ attribute ].hideLink ? (
				<ExternalLink
					href={
						attributes[ attribute ].linkOverride ||
						mdnAttributeLinkBase + '#' + attribute.toLowerCase()
					}
				>
					{ sprintf(
						/* translators: attribute name */
						__(
							'More information about attribute %s',
							'form-block'
						),
						attributes[ attribute ].label
					) }
				</ExternalLink>
			) : null }
		</>
	);
};
