/**
 * Builder: basics.
 */
import { useEffect, useState } from '@wordpress/element';
import { TextareaControl, FormTokenField, CheckboxControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { get } from '../../shared/api';
import ClassicEditor from '../components/ClassicEditor';
import CourseMedia from '../components/CourseMedia';
import ListEditor from '../components/ListEditor';
import Select from '../../shared/Select';

export default function BasicsTab( { course, update } ) {
	const [ taxonomies, setTaxonomies ] = useState( { categories: [], tags: [] } );

	useEffect( () => {
		get( 'courses/taxonomies' ).then( setTaxonomies );
	}, [] );

	return (
		<>
			<h2>{ __( 'Course basics', 'shapelms' ) }</h2>

			<TextareaControl label={ __( 'Short description', 'shapelms' ) } help={ __( 'Shown on course cards and under the title.', 'shapelms' ) } value={ course.excerpt || '' } onChange={ ( excerpt ) => update( { excerpt } ) } rows={ 3 } __nextHasNoMarginBottom />

			<div className="shapelms-list-editor">
				<span className="shapelms-list-editor__label">{ __( 'Description', 'shapelms' ) }</span>
				<ClassicEditor value={ course.content || '' } onChange={ ( content ) => update( { content } ) } />
			</div>

			<CourseMedia course={ course } update={ update } />

			<div className="shapelms-builder__row">
				<div className="shapelms-list-editor">
					<span className="shapelms-list-editor__label">{ __( 'Categories', 'shapelms' ) }</span>
					{ taxonomies.categories.map( ( term ) => (
						<CheckboxControl
							key={ term.id }
							label={ term.name }
							checked={ ( course.category_ids || [] ).includes( term.id ) }
							onChange={ ( checked ) => {
								const current = course.category_ids || [];
								update( { categories: checked ? [ ...current, term.id ] : current.filter( ( id ) => id !== term.id ) } );
							} }
							__nextHasNoMarginBottom
						/>
					) ) }
					{ ! taxonomies.categories.length && <p className="shapelms-muted">{ __( 'No categories yet. Add some under ShapeLMS → Categories.', 'shapelms' ) }</p> }
				</div>
				<FormTokenField label={ __( 'Tags', 'shapelms' ) } value={ course.tag_names || [] } suggestions={ taxonomies.tags.map( ( t ) => t.name ) } onChange={ ( tags ) => update( { tags } ) } __nextHasNoMarginBottom />
			</div>

			<Select
				label={ __( 'Level', 'shapelms' ) }
				value={ course.meta.level || 'all' }
				options={ [
					{ value: 'all', label: __( 'All levels', 'shapelms' ) },
					{ value: 'beginner', label: __( 'Beginner', 'shapelms' ) },
					{ value: 'intermediate', label: __( 'Intermediate', 'shapelms' ) },
					{ value: 'advanced', label: __( 'Advanced', 'shapelms' ) },
				] }
				onChange={ ( level ) => update( { meta: { level } } ) }
				__nextHasNoMarginBottom
			/>

			<ListEditor label={ __( "What students will learn", 'shapelms' ) } value={ course.meta.outcomes || [] } onChange={ ( outcomes ) => update( { meta: { outcomes } } ) } placeholder={ __( 'e.g. Build a responsive layout with CSS Grid', 'shapelms' ) } help={ __( 'Clear, specific outcomes. Shown as a checklist on the course page.', 'shapelms' ) } marker="check" />
			<ListEditor label={ __( 'Requirements', 'shapelms' ) } value={ course.meta.requirements || [] } onChange={ ( requirements ) => update( { meta: { requirements } } ) } placeholder={ __( 'e.g. Basic HTML knowledge', 'shapelms' ) } help={ __( 'Tools, skills or knowledge students need before they start.', 'shapelms' ) } marker="requirement" />
			<ListEditor label={ __( 'Who this course is for', 'shapelms' ) } value={ course.meta.audience || [] } onChange={ ( audience ) => update( { meta: { audience } } ) } placeholder={ __( 'e.g. Designers moving into front-end', 'shapelms' ) } help={ __( 'Describe the students this course is made for.', 'shapelms' ) } marker="person" />
		</>
	);
}
