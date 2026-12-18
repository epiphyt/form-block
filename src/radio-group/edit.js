import {
	InnerBlocks,
	InspectorControls,
	RichText,
	store as blockEditorStore,
	useBlockProps,
} from '@wordpress/block-editor';
import { createBlock } from '@wordpress/blocks';
import {
	Button,
	Flex,
	FlexBlock,
	FlexItem,
	PanelBody,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';
import { __, _x } from '@wordpress/i18n';

import { stripSpecialChars } from '../data/util';
import useDisabledInputVariations from './input-variations';
import { getGeneratedName, getUniqueName, isGeneratedName } from './name';

const OPTION = {
	name: 'form-block/input',
	attributes: { type: 'radio' },
};
const TEMPLATE = [
	[ OPTION.name, OPTION.attributes ],
	[ OPTION.name, OPTION.attributes ],
];

export default function RadioGroupEdit( props ) {
	const {
		attributes: { groupName, isRequired, legend },
		clientId,
		isSelected,
		setAttributes,
	} = props;
	const { getBlockCount, getBlocks } = useSelect( blockEditorStore );
	const hasSelectedOption = useSelect(
		( select ) =>
			select( blockEditorStore ).hasSelectedInnerBlock( clientId ),
		[ clientId ]
	);
	const { __unstableMarkNextChangeAsNotPersistent, insertBlock } =
		useDispatch( blockEditorStore );
	const blockProps = useBlockProps();

	useDisabledInputVariations( hasSelectedOption );

	// set the initial name and resolve conflicts, e.g. after duplicating
	useEffect( () => {
		const newName = groupName
			? getUniqueName( groupName, clientId, getBlocks() )
			: getGeneratedName( legend, clientId, getBlocks() );

		if ( newName !== groupName ) {
			__unstableMarkNextChangeAsNotPersistent();
			setAttributes( { groupName: newName } );
		}
	}, [] );

	const onChangeLegend = ( newLegend ) => {
		const newAttributes = { legend: newLegend };

		if ( isGeneratedName( groupName, legend ) ) {
			newAttributes.groupName = getGeneratedName(
				newLegend,
				clientId,
				getBlocks()
			);
		}

		setAttributes( newAttributes );
	};

	return (
		<fieldset { ...blockProps }>
			<InspectorControls>
				<PanelBody>
					<TextControl
						help={
							isGeneratedName( groupName, legend )
								? __(
										'The name is auto-generated from the legend and shared by all options.',
										'form-block'
								  )
								: __(
										'The name has been set manually and is shared by all options.',
										'form-block'
								  )
						}
						label={ _x(
							'Name',
							'HTML attribute name',
							'form-block'
						) }
						onBlur={ () => {
							const newName = getUniqueName(
								groupName,
								clientId,
								getBlocks()
							);

							if ( newName !== groupName ) {
								setAttributes( { groupName: newName } );
							}
						} }
						onChange={ ( newName ) =>
							setAttributes( {
								groupName:
									stripSpecialChars( newName, false ) ||
									getGeneratedName(
										legend,
										clientId,
										getBlocks()
									),
							} )
						}
						value={ groupName }
					/>
				</PanelBody>
			</InspectorControls>

			<Flex align="center">
				<FlexBlock>
					<RichText
						className="form-block__legend"
						onChange={ onChangeLegend }
						placeholder={ __( 'Legend', 'form-block' ) }
						tagName="div"
						value={ legend || '' }
					/>
				</FlexBlock>
				<FlexItem>
					<ToggleControl
						checked={ !! isRequired }
						label={ __( 'Required', 'form-block' ) }
						onChange={ ( newRequired ) =>
							setAttributes( { isRequired: newRequired } )
						}
					/>
				</FlexItem>
			</Flex>

			<InnerBlocks
				defaultBlock={ OPTION }
				directInsert
				renderAppender={ false }
				template={ TEMPLATE }
			/>

			{ isSelected || hasSelectedOption ? (
				<Button
					onClick={ () =>
						insertBlock(
							createBlock( OPTION.name, OPTION.attributes ),
							getBlockCount( clientId ),
							clientId
						)
					}
					text={ __( 'Add option', 'form-block' ) }
					variant="secondary"
				/>
			) : null }
		</fieldset>
	);
}
