import { stripSpecialChars } from '../data/util';

const FALLBACK_NAME = 'radio-group';
const FIELD_BLOCKS = [
	'form-block/input',
	'form-block/select',
	'form-block/textarea',
];

const getNameByLegend = ( legend ) =>
	stripSpecialChars( legend || '' ) || FALLBACK_NAME;

/**
 * Get the names of all fields, except those of the given radio group.
 *
 * @param {Object[]} blocks   List of blocks
 * @param {string}   clientId Client ID of the radio group to ignore
 * @return {string[]} List of names
 */
const getUsedNames = ( blocks, clientId ) =>
	blocks.flatMap( ( block ) => {
		if ( block.clientId === clientId ) {
			return [];
		}

		if ( block.name === 'form-block/radio-group' ) {
			return [ block.attributes.groupName ];
		}

		if ( FIELD_BLOCKS.includes( block.name ) ) {
			return [
				block.attributes.name ||
					stripSpecialChars( block.attributes.label || '' ),
			];
		}

		return getUsedNames( block.innerBlocks, clientId );
	} );

/**
 * Make sure the name of a radio group isn't used by any other field.
 *
 * @param {string}   name     Name to check
 * @param {string}   clientId Client ID of the radio group
 * @param {Object[]} blocks   All blocks of the editor
 * @return {string} Unique name
 */
export const getUniqueName = ( name, clientId, blocks ) => {
	const usedNames = getUsedNames( blocks, clientId );
	let index = 2;
	let uniqueName = name;

	// no hyphen, since the validation ignores a trailing hyphen with number
	while ( usedNames.includes( uniqueName ) ) {
		uniqueName = `${ name }_${ index++ }`;
	}

	return uniqueName;
};

export const getGeneratedName = ( legend, clientId, blocks ) =>
	getUniqueName( getNameByLegend( legend ), clientId, blocks );

export const isGeneratedName = ( name, legend ) => {
	const generatedName = getNameByLegend( legend );

	return (
		! name ||
		( name.startsWith( generatedName ) &&
			/^(_\d+)?$/.test( name.slice( generatedName.length ) ) )
	);
};
