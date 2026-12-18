import { createBlock } from '@wordpress/blocks';

import { stripHtml } from '../data/util';
import selectMeta from '../select/block.json';
import { createGroupByOptions, isOption } from './create';

const hasOptions = ( attributes, block ) => block.innerBlocks.length > 0;

const transforms = {
	from: [
		{
			type: 'block',
			blocks: [ 'form-block/input' ],
			isMultiBlock: true,
			// single inputs are transformed via variation
			isMatch: ( attributes ) =>
				attributes.length > 1 && attributes.every( isOption ),
			transform: ( attributes ) => createGroupByOptions( attributes ),
		},
		{
			type: 'block',
			blocks: [ 'form-block/fieldset' ],
			isMatch: ( attributes, block ) =>
				hasOptions( attributes, block ) &&
				block.innerBlocks.every(
					( { attributes: option, name } ) =>
						name === 'form-block/input' && option.type === 'radio'
				),
			transform: ( { legend }, innerBlocks ) =>
				createGroupByOptions(
					innerBlocks.map( ( { attributes } ) => attributes ),
					{ legend }
				),
		},
	],
	to: [
		{
			type: 'block',
			blocks: [ 'form-block/input' ],
			isMatch: hasOptions,
			transform: ( attributes, innerBlocks ) =>
				innerBlocks.map( ( option ) =>
					createBlock( option.name, option.attributes )
				),
		},
		{
			type: 'block',
			blocks: [ 'form-block/fieldset' ],
			transform: ( { legend }, innerBlocks ) =>
				createBlock(
					'form-block/fieldset',
					{ legend },
					innerBlocks.map( ( option ) =>
						createBlock( option.name, option.attributes )
					)
				),
		},
		{
			type: 'block',
			blocks: [ 'form-block/select' ],
			isMatch: hasOptions,
			transform: ( { groupName, isRequired, legend }, innerBlocks ) =>
				createBlock( 'form-block/select', {
					label: legend,
					name: groupName,
					options: [
						...selectMeta.attributes.options.default,
						...innerBlocks.map( ( { attributes } ) => {
							const label = stripHtml( attributes.label || '' );

							return {
								label,
								value: attributes.value || label,
							};
						} ),
					],
					required: isRequired,
				} ),
		},
	],
};

export default transforms;
