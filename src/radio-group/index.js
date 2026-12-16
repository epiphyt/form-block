/**
 * Radio group block.
 */
import { registerBlockType } from '@wordpress/blocks';

import RadioGroupEdit from './edit';
import { radioGroup } from './icon';
import RadioGroupSave from './save';
import transforms from './transforms';
import meta from './block.json';

import './editor.scss';

registerBlockType( meta, {
	icon: radioGroup,
	edit: RadioGroupEdit,
	save: RadioGroupSave,
	transforms,
} );
