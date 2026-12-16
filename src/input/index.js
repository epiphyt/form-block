/**
 * Input block.
 */
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import attributes from './attributes';
import deprecated from './deprecated';
import InputEdit from './edit';
import { isAllowedAttribute } from './html-data';
import { input } from './icon';
import InputSave from './save';
import transforms from './transforms';
import variations from './variations';
import meta from './block.json';
import { registerLabelColorControl } from '../controls/label-color';

import './editor.scss';

registerBlockType( meta, {
	attributes,
	icon: input,
	edit: InputEdit,
	save: InputSave,
	deprecated,
	transforms,
	variations,
} );

registerLabelColorControl( meta.name, ( { type } ) =>
	isAllowedAttribute( type, 'label' )
);
