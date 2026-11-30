import {
	__experimentalHeading as Heading,
	__experimentalText as Text,
} from '@wordpress/components';

const EditorSection = ( { title, description, children } ) => (
	<section className="prta-editor-section">
		<div className="prta-editor-section-heading">
			<Heading level={ 3 }>{ title }</Heading>
			{ description && <Text variant="muted">{ description }</Text> }
		</div>
		<div className="prta-editor-fields">{ children }</div>
	</section>
);

export default EditorSection;
