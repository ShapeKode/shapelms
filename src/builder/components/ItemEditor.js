/**
 * Lesson / quiz editor (modal body).
 */
import { useEffect, useRef, useState } from '@wordpress/element';
import { Button, TextControl, TextareaControl, SelectControl, ToggleControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import { applyFilters } from '@wordpress/hooks';
import { get, patch, errorMessage } from '../../shared/api';
import { Loading } from '../../shared/components';
import { success, error as notifyError } from '../../admin/notices';
import ClassicEditor from './ClassicEditor';
import { openMedia } from './MediaPicker';
import QuestionsEditor from './QuestionsEditor';

export default function ItemEditor( { item, onSaved, onClose } ) {
	const [ data, setData ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const pending = useRef( {} );

	useEffect( () => {
		get( `curriculum/items/${ item.id }` ).then( setData ).catch( ( e ) => notifyError( errorMessage( e ) ) );
	}, [ item.id ] );

	const change = ( changes ) => {
		setData( ( d ) => ( { ...d, ...changes, meta: { ...d.meta, ...( changes.meta || {} ) } } ) );
		pending.current = { ...pending.current, ...changes, meta: { ...( pending.current.meta || {} ), ...( changes.meta || {} ) } };
	};

	const save = ( close ) => {
		setBusy( true );
		patch( `curriculum/items/${ item.id }`, pending.current )
			.then( ( saved ) => {
				pending.current = {};
				setData( saved );
				onSaved( saved );
				success( __( 'Saved.', 'shapelms' ) );
				if ( close ) {
					onClose();
				}
			} )
			.catch( ( e ) => notifyError( errorMessage( e ) ) )
			.finally( () => setBusy( false ) );
	};

	if ( ! data ) {
		return <Loading />;
	}

	const isQuiz = data.type === 'quiz';
	const isLesson = data.type === 'lesson';
	const meta = data.meta || {};

	return (
		<>
			<div className="shapelms-item-editor__layout">
				<div>
					<TextControl label={ __( 'Title', 'shapelms' ) } value={ data.title } onChange={ ( title ) => change( { title } ) } __nextHasNoMarginBottom />

					{ isLesson && (
						<>
							<SelectControl
								label={ __( 'Video', 'shapelms' ) }
								value={ meta.video_source || 'none' }
								options={ [
									{ value: 'none', label: __( 'No video', 'shapelms' ) },
									{ value: 'youtube', label: __( 'YouTube', 'shapelms' ) },
									{ value: 'vimeo', label: __( 'Vimeo', 'shapelms' ) },
									{ value: 'html5', label: __( 'Self-hosted (MP4)', 'shapelms' ) },
									{ value: 'embed', label: __( 'Embed code', 'shapelms' ) },
								] }
								onChange={ ( video_source ) => change( { meta: { video_source } } ) }
								__nextHasNoMarginBottom
							/>
							{ [ 'youtube', 'vimeo' ].includes( meta.video_source ) && (
								<TextControl label={ __( 'Video URL', 'shapelms' ) } value={ meta.video_url || '' } onChange={ ( video_url ) => change( { meta: { video_url } } ) } placeholder="https://" __nextHasNoMarginBottom />
							) }
							{ meta.video_source === 'html5' && (
								<div className="shapelms-list-editor">
									<TextControl label={ __( 'Video file URL', 'shapelms' ) } value={ meta.video_url || '' } onChange={ ( video_url ) => change( { meta: { video_url } } ) } __nextHasNoMarginBottom />
									<Button variant="secondary" size="compact" onClick={ () => openMedia( { title: __( 'Choose video', 'shapelms' ), type: 'video', onSelect: ( att ) => change( { meta: { video_url: att.url, video_duration: Math.round( att.fileLength || meta.video_duration || 0 ) } } ) } ) }>{ __( 'Choose from media library', 'shapelms' ) }</Button>
								</div>
							) }
							{ meta.video_source === 'embed' && (
								<TextareaControl label={ __( 'Embed code (iframe)', 'shapelms' ) } help={ __( 'Only iframes from known video hosts are kept.', 'shapelms' ) } value={ meta.video_embed || '' } onChange={ ( video_embed ) => change( { meta: { video_embed } } ) } rows={ 4 } __nextHasNoMarginBottom />
							) }
						</>
					) }

					<div className="shapelms-list-editor">
						<span className="shapelms-list-editor__label">{ isLesson ? __( 'Lesson content', 'shapelms' ) : __( 'Instructions', 'shapelms' ) }</span>
						<ClassicEditor value={ data.content || '' } onChange={ ( content ) => change( { content } ) } height={ isQuiz ? 160 : 320 } />
					</div>

					{ ! isQuiz && (
						<div className="shapelms-attachments-editor shapelms-list-editor">
							<span className="shapelms-list-editor__label">{ __( 'Attachments', 'shapelms' ) }</span>
							<p className="shapelms-muted">{ __( 'Saved files move to a protected folder: only people who can open this item can download them, and their old direct links stop working.', 'shapelms' ) }</p>
							<ul>
								{ ( data.attachment_files || [] ).map( ( file ) => (
									<li key={ file.id }>
										<span>{ file.title } <span className="shapelms-muted">{ file.size }</span></span>
										<Button size="small" variant="tertiary" isDestructive onClick={ () => {
											const attachments = ( meta.attachments || [] ).filter( ( id ) => id !== file.id );
											change( { meta: { attachments } } );
											setData( ( d ) => ( { ...d, attachment_files: d.attachment_files.filter( ( f ) => f.id !== file.id ) } ) );
										} }>{ __( 'Remove', 'shapelms' ) }</Button>
									</li>
								) ) }
							</ul>
							<Button variant="secondary" size="compact" onClick={ () => openMedia( { title: __( 'Add attachments', 'shapelms' ), type: '', multiple: true, onSelect: ( files ) => {
								const ids = [ ...( meta.attachments || [] ) ];
								const list = [ ...( data.attachment_files || [] ) ];
								files.forEach( ( f ) => {
									if ( ! ids.includes( f.id ) ) {
										ids.push( f.id );
										list.push( { id: f.id, title: f.title, url: f.url, size: f.filesizeHumanReadable || '' } );
									}
								} );
								change( { meta: { attachments: ids } } );
								setData( ( d ) => ( { ...d, attachment_files: list } ) );
							} } ) }>{ __( 'Add files', 'shapelms' ) }</Button>
						</div>
					) }

					{ isQuiz && <QuestionsEditor quizId={ data.id } initial={ data.questions || [] } types={ data.question_types || {} } /> }

					{
						/**
						 * Extra editor sections below the content (add-on item types put their main settings here).
						 * Args: { item, meta, change }. Return [ ...existing, element ].
						 */
						applyFilters( 'shapelms.builder.itemMain', [], { item: data, meta, change } )
					}
				</div>

				<aside className="shapelms-item-editor__side">
					<SelectControl label={ __( 'Status', 'shapelms' ) } value={ data.status } options={ [ { value: 'publish', label: __( 'Published', 'shapelms' ) }, { value: 'draft', label: __( 'Draft (hidden)', 'shapelms' ) } ] } onChange={ ( status ) => change( { status } ) } __nextHasNoMarginBottom />

					{ isLesson && (
						<>
							<TextControl type="number" label={ __( 'Duration (minutes)', 'shapelms' ) } value={ Math.round( ( meta.video_duration || 0 ) / 60 ) } min={ 0 } onChange={ ( v ) => change( { meta: { video_duration: ( Number( v ) || 0 ) * 60 } } ) } __nextHasNoMarginBottom />
							<ToggleControl label={ __( 'Free preview', 'shapelms' ) } help={ __( 'Anyone can open this lesson without enrolling.', 'shapelms' ) } checked={ !! meta.preview } onChange={ ( preview ) => change( { meta: { preview } } ) } __nextHasNoMarginBottom />
						</>
					) }

					{ isQuiz && (
						<>
							<TextControl type="number" label={ __( 'Time limit (minutes, 0 = none)', 'shapelms' ) } value={ meta.time_limit || 0 } min={ 0 } onChange={ ( v ) => change( { meta: { time_limit: Number( v ) || 0 } } ) } __nextHasNoMarginBottom />
							<TextControl type="number" label={ __( 'Attempts allowed (0 = unlimited)', 'shapelms' ) } value={ meta.attempts_allowed || 0 } min={ 0 } onChange={ ( v ) => change( { meta: { attempts_allowed: Number( v ) || 0 } } ) } __nextHasNoMarginBottom />
							<TextControl type="number" label={ __( 'Pass mark (%)', 'shapelms' ) } value={ meta.pass_mark ?? 70 } min={ 0 } max={ 100 } onChange={ ( v ) => change( { meta: { pass_mark: Number( v ) || 0 } } ) } __nextHasNoMarginBottom />
							<SelectControl
								label={ __( 'Grade method', 'shapelms' ) }
								help={ __( 'Which attempts make the quiz grade when it is taken more than once.', 'shapelms' ) }
								value={ meta.grade_method || 'highest' }
								options={ [
									{ value: 'highest', label: __( 'Highest grade', 'shapelms' ) },
									{ value: 'average', label: __( 'Average grade', 'shapelms' ) },
									{ value: 'first', label: __( 'First attempt', 'shapelms' ) },
									{ value: 'last', label: __( 'Last attempt', 'shapelms' ) },
								] }
								onChange={ ( grade_method ) => change( { meta: { grade_method } } ) }
								__nextHasNoMarginBottom
							/>
							<TextControl type="number" label={ __( 'Questions per attempt (0 = all)', 'shapelms' ) } help={ __( 'Each attempt gets this many of the quiz questions, picked at random.', 'shapelms' ) } value={ meta.question_limit || 0 } min={ 0 } onChange={ ( v ) => change( { meta: { question_limit: Math.max( 0, parseInt( v, 10 ) || 0 ) } } ) } __nextHasNoMarginBottom />
							<TextControl type="number" label={ __( 'Negative marking (% of points)', 'shapelms' ) } help={ __( 'A wrong answer takes away this share of the question\'s points. Skipped questions and partly right answers lose nothing. 0 = off.', 'shapelms' ) } value={ meta.negative_marking || 0 } min={ 0 } max={ 100 } onChange={ ( v ) => change( { meta: { negative_marking: Math.min( 100, Math.max( 0, parseInt( v, 10 ) || 0 ) ) } } ) } __nextHasNoMarginBottom />
							<TextControl type="number" label={ __( 'Questions per page (0 = all)', 'shapelms' ) } value={ meta.questions_per_page || 0 } min={ 0 } onChange={ ( v ) => change( { meta: { questions_per_page: Number( v ) || 0 } } ) } __nextHasNoMarginBottom />
							<SelectControl label={ __( 'Feedback', 'shapelms' ) } help={ __( 'After each answer: students check choice and true/false questions one by one, and a checked answer is final. Other types are graded at the end.', 'shapelms' ) } value={ meta.feedback_mode || 'end' } options={ [ { value: 'instant', label: __( 'After each answer', 'shapelms' ) }, { value: 'end', label: __( 'At the end', 'shapelms' ) }, { value: 'none', label: __( 'Score only', 'shapelms' ) } ] } onChange={ ( feedback_mode ) => change( { meta: { feedback_mode } } ) } __nextHasNoMarginBottom />
							<ToggleControl label={ __( 'Randomize question order', 'shapelms' ) } checked={ !! meta.randomize } onChange={ ( randomize ) => change( { meta: { randomize } } ) } __nextHasNoMarginBottom />
							<ToggleControl label={ __( 'Show correct answers in results', 'shapelms' ) } checked={ meta.show_answers !== false && meta.show_answers !== '' } onChange={ ( show_answers ) => change( { meta: { show_answers } } ) } __nextHasNoMarginBottom />
						</>
					) }

					{
						/**
						 * Extra panels in the lesson / quiz sidebar. Add-ons append elements: return [ ...panels, myPanel ].
						 * Args: { item, meta, change, isQuiz }. A key passed to change( { meta: { key } } ) is saved only
						 * when it is registered through the shapelms_meta_definitions PHP filter.
						 */
						applyFilters( 'shapelms.builder.itemSidebar', [], { item: data, meta, change, isQuiz } )
					}
				</aside>
			</div>

			<div className="shapelms-modal-actions">
				<Button variant="tertiary" onClick={ onClose }>{ __( 'Close', 'shapelms' ) }</Button>
				<Button variant="secondary" isBusy={ busy } onClick={ () => save( false ) }>{ __( 'Save', 'shapelms' ) }</Button>
				<Button variant="primary" isBusy={ busy } onClick={ () => save( true ) }>{ __( 'Save & close', 'shapelms' ) }</Button>
			</div>
		</>
	);
}
