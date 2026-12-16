import { InnerBlocks, RichText, useBlockProps } from '@wordpress/block-editor';

export default function RadioGroupSave( props ) {
	const {
		attributes: { isRequired, legend },
	} = props;
	const blockProps = useBlockProps.save();

	return (
		<fieldset { ...blockProps }>
			<legend className="form-block__legend">
				<RichText.Content
					className="form-block__legend-content"
					tagName="span"
					value={ legend }
				/>
				{ isRequired ? (
					<span className="is-required" aria-hidden="true">
						*
					</span>
				) : null }
			</legend>

			<InnerBlocks.Content />
		</fieldset>
	);
}
