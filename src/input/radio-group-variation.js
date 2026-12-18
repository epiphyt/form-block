import { store as blockEditorStore } from '@wordpress/block-editor';
import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

import { createGroupByInput } from '../radio-group/create';

/**
 * Replace an input by a radio group if the corresponding variation is selected.
 *
 * Variations can only change attributes, but not the block itself.
 *
 * @param {Object} props Block properties
 */
export default function useRadioGroupVariation( props ) {
	const { attributes, clientId, setAttributes } = props;
	const { isRadioGroup } = attributes;
	const { canInsertBlockType, getBlockRootClientId } =
		useSelect( blockEditorStore );
	const { __unstableMarkNextChangeAsNotPersistent, replaceBlocks } =
		useDispatch( blockEditorStore );

	useEffect( () => {
		if ( ! isRadioGroup ) {
			return;
		}

		// merge it with selecting the variation into a single undo step
		__unstableMarkNextChangeAsNotPersistent();

		if (
			canInsertBlockType(
				'form-block/radio-group',
				getBlockRootClientId( clientId )
			)
		) {
			replaceBlocks( clientId, createGroupByInput( attributes ) );
		} else {
			setAttributes( { isRadioGroup: undefined } );
		}
	}, [ isRadioGroup ] );
}
