import { store as blocksStore } from '@wordpress/blocks';
import { useRegistry } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

const BLOCK_NAME = 'form-block/input';
const originalScopes = new Map();
let usageCount = 0;

const setScopes = ( registry, getScope ) => {
	const { addBlockVariations, removeBlockVariations } =
		registry.dispatch( blocksStore );
	const variations = registry
		.select( blocksStore )
		.getBlockVariations( BLOCK_NAME );

	registry.batch( () => {
		removeBlockVariations(
			BLOCK_NAME,
			variations.map( ( { name } ) => name )
		);
		addBlockVariations(
			BLOCK_NAME,
			variations.map( ( variation ) => ( {
				...variation,
				scope: getScope( variation ),
			} ) )
		);
	} );
};

/**
 * Disable transforming inputs to another variation.
 *
 * Variations can't be restricted by parent block, but only the selected block
 * can be transformed. Thus, disable them as long as an option is selected.
 *
 * @param {boolean} isDisabled Whether the transformation is disabled
 */
export default function useDisabledInputVariations( isDisabled ) {
	const registry = useRegistry();

	useEffect( () => {
		if ( ! isDisabled ) {
			return;
		}

		// the selection may switch to another group before this one is updated
		if ( usageCount++ === 0 ) {
			setScopes( registry, ( { name, scope } ) => {
				originalScopes.set( name, scope );

				return scope?.filter( ( item ) => item !== 'transform' );
			} );
		}

		return () => {
			if ( --usageCount === 0 ) {
				setScopes( registry, ( { name, scope } ) =>
					originalScopes.has( name )
						? originalScopes.get( name )
						: scope
				);
				originalScopes.clear();
			}
		};
	}, [ isDisabled, registry ] );
}
