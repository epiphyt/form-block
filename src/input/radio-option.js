import { store as blockEditorStore } from '@wordpress/block-editor';
import { useDispatch, useSelect } from '@wordpress/data';
import { useEffect } from '@wordpress/element';

/**
 * Keep an input in sync with its surrounding radio group.
 *
 * @param {Object} props Block properties
 * @return {boolean} Whether the input is an option of a radio group
 */
export default function useRadioOption( props ) {
	const {
		attributes: { name, required, type },
		clientId,
		context,
		setAttributes,
	} = props;
	const groupName = context[ 'form-block/radio-group-name' ];
	const isGroupRequired = context[ 'form-block/radio-group-required' ];
	const isInGroup = groupName !== undefined;
	const { getBlockIndex, getBlockRootClientId } =
		useSelect( blockEditorStore );
	const { __unstableMarkNextChangeAsNotPersistent, moveBlockToPosition } =
		useDispatch( blockEditorStore );

	useEffect( () => {
		if ( ! isInGroup ) {
			return;
		}

		// other fields don't belong to the group, so place them after it
		if ( type !== 'radio' ) {
			const groupClientId = getBlockRootClientId( clientId );

			if ( name === groupName ) {
				__unstableMarkNextChangeAsNotPersistent();
				setAttributes( { name: undefined, required: undefined } );
			}

			__unstableMarkNextChangeAsNotPersistent();
			moveBlockToPosition(
				clientId,
				groupClientId,
				getBlockRootClientId( groupClientId ),
				getBlockIndex( groupClientId ) + 1
			);

			return;
		}

		if (
			groupName &&
			( name !== groupName || !! required !== !! isGroupRequired )
		) {
			__unstableMarkNextChangeAsNotPersistent();
			setAttributes( {
				name: groupName,
				required: isGroupRequired || undefined,
			} );
		}
	}, [ groupName, isGroupRequired, isInGroup, name, required, type ] );

	return isInGroup;
}
