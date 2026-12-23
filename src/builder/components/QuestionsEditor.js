/**
 * Questions editor inside the quiz editor.
 */
import { useEffect, useState } from '@wordpress/element';
import { Button, TextControl, TextareaControl, ToggleControl } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';
import { post, patch, del, errorMessage } from '../../shared/api';
import { success, error as notifyError } from '../../admin/notices';
import { openMedia } from './MediaPicker';
import Select from '../../shared/Select';

const newId = () => Math.random().toString( 36 ).slice( 2, 8 );

// Question types edited here that older ShapeLMS Pro versions also bring editors for; Pro skips these.
window.shapelmsCoreQuestionEditors = [ 'image_choice', 'image_matching' ];

/**
 * Preview URL of an attachment id (medium size when there is one).
 *
 * @param {number} id Attachment id.
 * @return {Array} [ url, setUrl ].
 */
function useImageUrl( id ) {
	const [ url, setUrl ] = useState( '' );
	useEffect( () => {
		if ( ! id || ! window.wp?.media ) {
			setUrl( '' );
			return;
		}
		const att = window.wp.media.attachment( id );
		att.fetch().then( () => {
			const sizes = att.get( 'sizes' );
			setUrl( sizes?.medium?.url || att.get( 'url' ) || '' );
		} );
	}, [ id ] );
	return [ url, setUrl ];
}

function ImageThumb( { image, onChange } ) {
	const [ url, setUrl ] = useImageUrl( image );
	return (
		<button type="button" className="shapelms-option-thumb" onClick={ () => openMedia( { title: __( 'Choose an image', 'shapelms' ), onSelect: ( att ) => {
			setUrl( att.sizes?.medium?.url || att.url );
			onChange( att.id );
		} } ) }>
			{ url ? <img src={ url } alt="" /> : __( 'Choose image', 'shapelms' ) }
		</button>
	);
}

function ImageChoiceEditor( { question, onChange } ) {
	const options = question.options || [];
	const correct = question.correct || [];
	const settings = question.settings && ! Array.isArray( question.settings ) ? question.settings : {};
	const multi = !! settings.multiple;

	const update = ( index, patchData ) => onChange( { options: options.map( ( o, i ) => ( i === index ? { ...o, ...patchData } : o ) ) } );
	const toggle = ( id ) => {
		if ( multi ) {
			onChange( { correct: correct.includes( id ) ? correct.filter( ( c ) => c !== id ) : [ ...correct, id ] } );
		} else {
			onChange( { correct: [ id ] } );
		}
	};

	return (
		<div className="shapelms-list-editor">
			<span className="shapelms-list-editor__label">{ __( 'Images (tick the correct ones)', 'shapelms' ) }</span>
			{ options.map( ( option, i ) => (
				<div className="shapelms-option-row" key={ option.id || i }>
					<input type={ multi ? 'checkbox' : 'radio' } checked={ correct.includes( option.id ) } onChange={ () => toggle( option.id ) } aria-label={ __( 'Correct', 'shapelms' ) } />
					<ImageThumb image={ option.image } onChange={ ( image ) => update( i, { image } ) } />
					<TextControl value={ option.text || '' } onChange={ ( text ) => update( i, { text } ) } placeholder={ __( 'Caption (optional)', 'shapelms' ) } __nextHasNoMarginBottom />
					<Button icon="no-alt" label={ __( 'Remove', 'shapelms' ) } onClick={ () => onChange( { options: options.filter( ( _, j ) => j !== i ), correct: correct.filter( ( c ) => c !== option.id ) } ) } />
				</div>
			) ) }
			<Button variant="secondary" size="compact" onClick={ () => onChange( { options: [ ...options, { id: newId(), text: '', image: 0 } ] } ) }>{ __( 'Add image', 'shapelms' ) }</Button>
			<ToggleControl label={ __( 'More than one correct image', 'shapelms' ) } checked={ multi } onChange={ ( multiple ) => onChange( { settings: { ...settings, multiple }, correct: multiple ? correct : correct.slice( 0, 1 ) } ) } __nextHasNoMarginBottom />
			{ multi && <ToggleControl label={ __( 'Give partial credit', 'shapelms' ) } checked={ !! settings.partial_credit } onChange={ ( partial_credit ) => onChange( { settings: { ...settings, partial_credit } } ) } __nextHasNoMarginBottom /> }
		</div>
	);
}

function ImageMatchingEditor( { question, onChange } ) {
	const options = question.options || [];
	const correct = question.correct || [];
	const settings = question.settings && ! Array.isArray( question.settings ) ? question.settings : {};

	const update = ( index, patchData ) => onChange( { options: options.map( ( o, i ) => ( i === index ? { ...o, ...patchData } : o ) ) } );
	const setMatch = ( index, value ) => onChange( { correct: options.map( ( o, i ) => ( i === index ? value : correct[ i ] || '' ) ) } );

	return (
		<div className="shapelms-list-editor">
			<span className="shapelms-list-editor__label">{ __( 'Image pairs', 'shapelms' ) }</span>
			<p className="shapelms-muted">{ __( 'Students match each picture to its label. Labels are shown in a shuffled list.', 'shapelms' ) }</p>
			{ options.map( ( option, i ) => (
				<div className="shapelms-option-row" key={ option.id || i }>
					<ImageThumb image={ option.image } onChange={ ( image ) => update( i, { image } ) } />
					<TextControl value={ option.text || '' } onChange={ ( text ) => update( i, { text } ) } placeholder={ __( 'Alt text (describe the image)', 'shapelms' ) } __nextHasNoMarginBottom />
					<span aria-hidden="true">→</span>
					<TextControl value={ correct[ i ] || '' } onChange={ ( v ) => setMatch( i, v ) } placeholder={ __( 'Its label', 'shapelms' ) } __nextHasNoMarginBottom />
					<Button icon="no-alt" label={ __( 'Remove pair', 'shapelms' ) } onClick={ () => onChange( { options: options.filter( ( _, j ) => j !== i ), correct: correct.filter( ( _, j ) => j !== i ) } ) } />
				</div>
			) ) }
			<Button variant="secondary" size="compact" onClick={ () => onChange( { options: [ ...options, { id: newId(), text: '', image: 0 } ], correct: [ ...options.map( ( o, j ) => correct[ j ] || '' ), '' ] } ) }>{ __( 'Add image pair', 'shapelms' ) }</Button>
			<TextareaControl label={ __( 'Extra wrong labels (optional, one per line)', 'shapelms' ) } value={ ( settings.distractors || [] ).join( '\n' ) } rows={ 2 } onChange={ ( v ) => onChange( { settings: { ...settings, distractors: v.split( '\n' ).map( ( x ) => x.trim() ).filter( Boolean ) } } ) } __nextHasNoMarginBottom />
		</div>
	);
}

function OptionsEditor( { question, onChange } ) {
	const multi = question.type === 'multiple_choice';
	const options = question.options || [];
	const correct = question.correct || [];

	const setOption = ( index, text ) => {
		const next = options.map( ( o, i ) => ( i === index ? { ...o, text } : o ) );
		onChange( { options: next } );
	};
	const toggleCorrect = ( id ) => {
		if ( multi ) {
			onChange( { correct: correct.includes( id ) ? correct.filter( ( c ) => c !== id ) : [ ...correct, id ] } );
		} else {
			onChange( { correct: [ id ] } );
		}
	};
	const remove = ( index ) => {
		const id = options[ index ].id;
		onChange( { options: options.filter( ( _, i ) => i !== index ), correct: correct.filter( ( c ) => c !== id ) } );
	};

	return (
		<div className="shapelms-list-editor">
			<span className="shapelms-list-editor__label">{ __( 'Answer options (tick the correct ones)', 'shapelms' ) }</span>
			{ options.map( ( option, i ) => (
				<div className="shapelms-option-row" key={ option.id }>
					<input type={ multi ? 'checkbox' : 'radio' } checked={ correct.includes( option.id ) } onChange={ () => toggleCorrect( option.id ) } aria-label={ __( 'Correct', 'shapelms' ) } />
					<TextControl value={ option.text } onChange={ ( v ) => setOption( i, v ) } placeholder={ /* translators: %d: option number */ sprintf( __( 'Option %d', 'shapelms' ), i + 1 ) } __nextHasNoMarginBottom />
					<Button icon="no-alt" label={ __( 'Remove', 'shapelms' ) } onClick={ () => remove( i ) } />
				</div>
			) ) }
			<Button variant="secondary" size="compact" onClick={ () => onChange( { options: [ ...options, { id: newId(), text: '', image: 0 } ] } ) }>{ __( 'Add option', 'shapelms' ) }</Button>
			{ multi && <ToggleControl label={ __( 'Give partial credit', 'shapelms' ) } checked={ !! question.settings?.partial_credit } onChange={ ( partial_credit ) => onChange( { settings: { ...question.settings, partial_credit } } ) } __nextHasNoMarginBottom /> }
		</div>
	);
}

export function QuestionForm( { question, types, onChange, onSave, onCancel, busy } ) {
	return (
		<div className="shapelms-questions__editor">
			<div className="shapelms-builder__row">
				<Select label={ __( 'Question type', 'shapelms' ) } value={ question.type } options={ Object.entries( types ).map( ( [ value, label ] ) => ( { value, label } ) ) } onChange={ ( type ) => onChange( { type, correct: type === 'true_false' ? [ 'true' ] : [] } ) } __nextHasNoMarginBottom />
				<TextControl type="number" label={ __( 'Points', 'shapelms' ) } value={ question.points } min={ 0 } step={ 0.5 } onChange={ ( v ) => onChange( { points: Number( v ) || 0 } ) } __nextHasNoMarginBottom />
			</div>

			<TextControl label={ __( 'Question', 'shapelms' ) } value={ question.title } onChange={ ( title ) => onChange( { title } ) } __nextHasNoMarginBottom />

			{ question.type === 'fill_blank' ? (
				<TextareaControl label={ __( 'Text with blanks', 'shapelms' ) } help={ __( 'Write {blank} where a gap should appear. Then list one accepted answer per blank below; separate alternatives with |.', 'shapelms' ) } value={ question.description || '' } onChange={ ( description ) => onChange( { description } ) } rows={ 3 } __nextHasNoMarginBottom />
			) : (
				<TextareaControl
					{ ...applyFilters(
						'shapelms.builder.questionDescription',
						{ label: __( 'Extra details (optional)', 'shapelms' ), help: '', rows: 2 },
						{ question }
					) }
					value={ question.description || '' }
					onChange={ ( description ) => onChange( { description } ) }
					__nextHasNoMarginBottom
				/>
			) }

			{ [ 'single_choice', 'multiple_choice' ].includes( question.type ) && <OptionsEditor question={ question } onChange={ onChange } /> }

			{ question.type === 'image_choice' && <ImageChoiceEditor question={ question } onChange={ onChange } /> }

			{ question.type === 'image_matching' && <ImageMatchingEditor question={ question } onChange={ onChange } /> }

			{ question.type === 'true_false' && (
				<Select label={ __( 'Correct answer', 'shapelms' ) } value={ question.correct?.[ 0 ] || 'true' } options={ [ { value: 'true', label: __( 'True', 'shapelms' ) }, { value: 'false', label: __( 'False', 'shapelms' ) } ] } onChange={ ( v ) => onChange( { correct: [ v ] } ) } __nextHasNoMarginBottom />
			) }

			{ question.type === 'short_answer' && (
				<>
					<TextareaControl label={ __( 'Accepted answers (one per line)', 'shapelms' ) } value={ ( question.correct || [] ).join( '\n' ) } onChange={ ( v ) => onChange( { correct: v.split( '\n' ).map( ( s ) => s.trim() ).filter( Boolean ) } ) } rows={ 3 } __nextHasNoMarginBottom />
					<ToggleControl label={ __( 'Case sensitive', 'shapelms' ) } checked={ !! question.settings?.case_sensitive } onChange={ ( case_sensitive ) => onChange( { settings: { ...question.settings, case_sensitive } } ) } __nextHasNoMarginBottom />
				</>
			) }

			{ question.type === 'fill_blank' && (
				<>
					<TextareaControl label={ __( 'Answers, one line per blank (alternatives separated by |)', 'shapelms' ) } value={ ( question.correct || [] ).join( '\n' ) } onChange={ ( v ) => onChange( { correct: v.split( '\n' ).map( ( s ) => s.trim() ) } ) } rows={ 3 } __nextHasNoMarginBottom />
					<ToggleControl label={ __( 'Case sensitive', 'shapelms' ) } checked={ !! question.settings?.case_sensitive } onChange={ ( case_sensitive ) => onChange( { settings: { ...question.settings, case_sensitive } } ) } __nextHasNoMarginBottom />
				</>
			) }

			{
				/**
				 * Editors for question types added by add-ons. Return [ ...editors, myEditor ] for your type.
				 * Args: { question, onChange }. Store data in options [ { id, text, image } ], correct [ strings ]
				 * and settings { key: scalar | string[] }; those are the fields the server keeps.
				 */
				applyFilters( 'shapelms.builder.questionEditor', [], { question, onChange } )
			}

			<TextareaControl label={ __( 'Explanation (shown after answering)', 'shapelms' ) } value={ question.explanation || '' } onChange={ ( explanation ) => onChange( { explanation } ) } rows={ 2 } __nextHasNoMarginBottom />

			<div className="shapelms-modal-actions">
				<Button variant="tertiary" onClick={ onCancel }>{ __( 'Cancel', 'shapelms' ) }</Button>
				<Button variant="primary" isBusy={ busy } onClick={ onSave }>{ __( 'Save question', 'shapelms' ) }</Button>
			</div>
		</div>
	);
}

export default function QuestionsEditor( { quizId, initial, types } ) {
	const [ questions, setQuestions ] = useState( initial );
	const [ editing, setEditing ] = useState( null );
	const [ busy, setBusy ] = useState( false );

	const add = () => {
		post( 'questions', { quiz_id: quizId, title: __( 'New question', 'shapelms' ), type: 'single_choice' } )
			.then( ( q ) => {
				const withOptions = { ...q, options: [ { id: newId(), text: '', image: 0 }, { id: newId(), text: '', image: 0 } ] };
				setQuestions( [ ...questions, withOptions ] );
				setEditing( withOptions );
			} )
			.catch( ( e ) => notifyError( errorMessage( e ) ) );
	};

	const save = () => {
		setBusy( true );
		const { id, ...fields } = editing;
		patch( `questions/${ id }`, fields )
			.then( ( saved ) => {
				setQuestions( questions.map( ( q ) => ( q.id === saved.id ? saved : q ) ) );
				setEditing( null );
				success( __( 'Question saved.', 'shapelms' ) );
			} )
			.catch( ( e ) => notifyError( errorMessage( e ) ) )
			.finally( () => setBusy( false ) );
	};

	const remove = ( q ) => {
		if ( ! window.confirm( __( 'Delete this question?', 'shapelms' ) ) ) {
			return;
		}
		del( `questions/${ q.id }` ).then( () => setQuestions( questions.filter( ( x ) => x.id !== q.id ) ) ).catch( ( e ) => notifyError( errorMessage( e ) ) );
	};

	const move = ( index, dir ) => {
		const next = [ ...questions ];
		const target = index + dir;
		if ( target < 0 || target >= next.length ) {
			return;
		}
		[ next[ index ], next[ target ] ] = [ next[ target ], next[ index ] ];
		setQuestions( next );
		post( 'questions/reorder', { quiz_id: quizId, ids: next.map( ( q ) => q.id ) } ).catch( ( e ) => notifyError( errorMessage( e ) ) );
	};

	return (
		<div className="shapelms-questions shapelms-list-editor">
			<span className="shapelms-list-editor__label">{ /* translators: %d: number of questions */ sprintf( __( 'Questions (%d)', 'shapelms' ), questions.length ) }</span>
			{ questions.map( ( q, i ) => (
				<div key={ q.id } className={ `shapelms-questions__item ${ editing?.id === q.id ? 'is-active' : '' }` }>
					<span className="shapelms-muted">{ i + 1 }.</span>
					<button type="button" className="shapelms-curriculum-builder__item-title" onClick={ () => setEditing( q ) }>{ q.title || __( '(untitled)', 'shapelms' ) }</button>
					<span className="shapelms-badge is-neutral">{ types[ q.type ] || q.type }</span>
					<span className="shapelms-muted">{ sprintf( /* translators: %s: points */ _n( '%s pt', '%s pts', q.points, 'shapelms' ), q.points ) }</span>
					<Button size="small" variant="tertiary" icon="arrow-up-alt2" label={ __( 'Move up', 'shapelms' ) } onClick={ () => move( i, -1 ) } disabled={ i === 0 } />
					<Button size="small" variant="tertiary" icon="arrow-down-alt2" label={ __( 'Move down', 'shapelms' ) } onClick={ () => move( i, 1 ) } disabled={ i === questions.length - 1 } />
					<Button size="small" variant="tertiary" isDestructive icon="trash" label={ __( 'Delete', 'shapelms' ) } onClick={ () => remove( q ) } />
				</div>
			) ) }
			<Button variant="secondary" size="compact" onClick={ add }>{ __( 'Add question', 'shapelms' ) }</Button>

			{ editing && <QuestionForm question={ editing } types={ types } onChange={ ( changes ) => setEditing( { ...editing, ...changes } ) } onSave={ save } onCancel={ () => setEditing( null ) } busy={ busy } /> }
		</div>
	);
}
