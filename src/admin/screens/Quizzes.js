/**
 * Quiz attempts.
 */
import { useEffect, useState } from '@wordpress/element';
import { Button, Modal } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';
import { get, post, del, errorMessage } from '../../shared/api';
import { usePagedList, takePreloadedData } from '../../shared/hooks';

// Course filter list; must match the preload in Admin/Menu.php.
const COURSE_QUERY = { status: 'any', per_page: 100 };
import { PageHeader, Card, Toolbar, BulkActions, DataTable, Pagination, Badge, ErrorNotice, Loading, formatDate } from '../../shared/components';

// Result filter, in display order (see AttemptRepository::RESULTS).
const RESULTS = [
	[ '', __( 'All', 'shapelms' ), 'all' ],
	[ 'pass', __( 'Pass', 'shapelms' ), 'pass' ],
	[ 'fail', __( 'Fail', 'shapelms' ), 'fail' ],
	[ 'pending', __( 'Pending', 'shapelms' ), 'pending' ],
];
import { success, error as notifyError } from '../notices';

/**
 * Plain-text form of a stored answer or correct answer, with option ids
 * turned into their labels (same rules as templates/dashboard/parts/attempt-details.php).
 *
 * @param {Object} question Review item from QuizService::result().
 * @param {*}      value    Answer or correct answer.
 * @return {string} Text.
 */
function answerText( question, value ) {
	if ( value === null || value === undefined || value === '' || ( Array.isArray( value ) && ! value.length ) ) {
		return __( '(no answer)', 'shapelms' );
	}

	const labels = {};
	const data = question.data || {};
	[ ...( data.options || [] ), ...( data.prompts || [] ) ].forEach( ( option ) => {
		if ( option && option.id !== undefined ) {
			labels[ String( option.id ) ] = String( option.text || '' );
		}
	} );

	const label = ( id, index ) => {
		const key = typeof id === 'object' ? '' : String( id );
		if ( Object.prototype.hasOwnProperty.call( labels, key ) ) {
			/* translators: %d: image number */
			return labels[ key ] !== '' ? labels[ key ] : sprintf( __( 'Image %d', 'shapelms' ), index + 1 );
		}
		return key;
	};

	if ( Array.isArray( value ) ) {
		return value.map( ( item, i ) => label( item, i ) ).join( question.type === 'fill_blank' ? ' | ' : ', ' );
	}

	if ( typeof value === 'object' ) {
		// Matching: prompt id => chosen text.
		return Object.keys( value ).map( ( prompt, i ) => `${ label( prompt, i ) } → ${ typeof value[ prompt ] === 'object' ? '' : String( value[ prompt ] ) }` ).join( '; ' );
	}

	return label( value, 0 );
}

const hasCorrect = ( q ) => q.correct !== undefined && q.correct !== null && q.correct !== '' && ! ( Array.isArray( q.correct ) && ! q.correct.length );

// A written answer (essay, or any long or multi-line text): shown as its own block so line breaks survive.
// One-line short answers stay inline with the correct answer.
const isTextAnswer = ( q ) => typeof q.answer === 'string'
	&& ! ( q.data && ( q.data.options || q.data.prompts ) )
	&& ( q.is_correct === null || q.answer.includes( '\n' ) || q.answer.length > 80 );

function AttemptModal( { row, onClose } ) {
	const id = row.id;
	const [ data, setData ] = useState( null );
	useEffect( () => {
		get( `quizzes/attempts/${ id }` ).then( setData ).catch( ( e ) => notifyError( errorMessage( e ) ) );
	}, [ id ] );

	const pendingAttempt = data && data.status === 'pending_review';

	return (
		<Modal title={ __( 'Attempt review', 'shapelms' ) } onRequestClose={ onClose } size="large">
			<div className="shapelms-attempt-head">
				<div>
					<strong>{ row.user_name || __( 'Deleted user', 'shapelms' ) }</strong>
					{ row.user_email && <span className="shapelms-muted"> · { row.user_email }</span> }
				</div>
				<div className="shapelms-muted">
					{ sprintf( /* translators: 1: quiz, 2: course, 3: attempt number */ __( '%1$s · %2$s · Attempt %3$d', 'shapelms' ), row.quiz_title, row.course_title, row.attempt_number ) }
				</div>
				<div className="shapelms-muted">
					{ formatDate( row.finished_at ) }
					{ row.duration && ` · ${ sprintf( /* translators: %s: time taken */ __( 'took %s', 'shapelms' ), row.duration ) }` }
					{ data && data.settings && ` · ${ sprintf( /* translators: %d: pass mark percent */ __( 'pass mark %d%%', 'shapelms' ), data.settings.pass_mark ) }` }
				</div>
			</div>
			{ ! data && <Loading /> }
			{ data && (
				<>
					<p className="shapelms-attempt-score">
						{ pendingAttempt ? <Badge tone="info">{ __( 'Waiting for review', 'shapelms' ) }</Badge> : <Badge tone={ data.passed ? 'success' : 'danger' }>{ data.passed ? __( 'Passed', 'shapelms' ) : __( 'Failed', 'shapelms' ) }</Badge> }{ ' ' }
						<strong>{ sprintf( /* translators: %d: percent */ __( '%d%%', 'shapelms' ), data.percentage ) }</strong> · { sprintf( /* translators: 1: score, 2: maximum score */ _n( '%1$s / %2$s point', '%1$s / %2$s points', data.max_score, 'shapelms' ), data.score, data.max_score ) }
						{ pendingAttempt && <span className="shapelms-muted"> · { __( 'so far, not final until every question is graded', 'shapelms' ) }</span> }
						{ data.review_url && <Button className="shapelms-attempt-score__grade" variant="primary" size="compact" href={ data.review_url }>{ __( 'Grade this attempt', 'shapelms' ) }</Button> }
					</p>
					{ ( data.questions || [] ).map( ( q, i ) => {
						const pending = q.is_correct === null;
						const text = isTextAnswer( q );
						return (
							<div key={ q.id } className={ `shapelms-review-q is-${ pending ? 'pending' : ( q.is_correct ? 'correct' : 'incorrect' ) }` }>
								<strong>{ i + 1 }. { q.title }</strong>
								{ text && <div className="shapelms-review-q__text">{ q.answer }</div> }
								<div className="shapelms-muted">
									{ [
										! text && <span key="a">{ __( 'Answer:', 'shapelms' ) } { answerText( q, q.answer ) }</span>,
										hasCorrect( q ) && <span key="c">{ __( 'Correct:', 'shapelms' ) } { answerText( q, q.correct ) }</span>,
										<span key="p">{ pending ? `– / ${ q.max_points }` : `${ q.points } / ${ q.max_points }` }</span>,
									].filter( Boolean ).reduce( ( list, part ) => ( list.length ? [ ...list, ' · ', part ] : [ part ] ), [] ) }
									{ pending && <> <Badge tone="info">{ __( 'Waiting for review', 'shapelms' ) }</Badge></> }
								</div>
							</div>
						);
					} ) }
				</>
			) }
		</Modal>
	);
}

export default function Quizzes() {
	// Course filter list, rendered into the page by the server (Menu::preload); fetched only when missing.
	const [ courses, setCourses ] = useState( () => takePreloadedData( 'courses', COURSE_QUERY )?.items || [] );
	const [ viewing, setViewing ] = useState( null );
	const listState = usePagedList( 'quizzes/attempts', { course_id: 0, result: '' } );
	const [ selected, setSelected ] = useState( [] );
	const [ bulkBusy, setBulkBusy ] = useState( false );
	// Only rows on the current page count, so paging or filtering drops stale picks.
	const selectedIds = selected.filter( ( id ) => listState.items.some( ( row ) => row.id === id ) );

	const applyBulk = ( action ) => {
		const ids = selectedIds;
		if ( action !== 'delete' || ! ids.length ) {
			return;
		}
		if ( ! window.confirm( sprintf( /* translators: %d: number of attempts */ _n(
			'Delete %d quiz attempt permanently? Its answers are deleted too and the student gets the attempt back. This cannot be undone.',
			'Delete %d quiz attempts permanently? Their answers are deleted too and the students get the attempts back. This cannot be undone.',
			ids.length,
			'shapelms'
		), ids.length ) ) ) {
			return;
		}
		setBulkBusy( true );
		post( 'quizzes/attempts/bulk', { action, ids } )
			.then( ( res ) => {
				if ( res.done ) {
					/* translators: %d: number of attempts */
					success( sprintf( _n( '%d attempt deleted.', '%d attempts deleted.', res.done, 'shapelms' ), res.done ) );
				}
				if ( res.skipped ) {
					/* translators: %d: number of attempts */
					notifyError( sprintf( _n( '%d attempt was skipped: it no longer exists or you cannot edit its course.', '%d attempts were skipped: they no longer exist or you cannot edit their courses.', res.skipped, 'shapelms' ), res.skipped ) );
				}
				setSelected( [] );
				listState.reload();
			} )
			.catch( ( e ) => notifyError( errorMessage( e ) ) )
			.finally( () => setBulkBusy( false ) );
	};

	useEffect( () => {
		if ( courses.length ) {
			return;
		}
		get( 'courses', COURSE_QUERY ).then( ( res ) => setCourses( res.items || [] ) );
		// Only once, on mount.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	const remove = ( row ) => {
		if ( ! window.confirm( __( 'Delete this attempt? The student will get the attempt back.', 'shapelms' ) ) ) {
			return;
		}
		del( `quizzes/attempts/${ row.id }` ).then( () => {
			success( __( 'Attempt deleted.', 'shapelms' ) );
			listState.reload();
		} ).catch( ( e ) => notifyError( errorMessage( e ) ) );
	};

	const columns = [
		{ key: 'user_name', label: __( 'Student', 'shapelms' ), render: ( row ) => <><strong>{ row.user_name }</strong><div className="shapelms-muted">{ row.user_email }</div></> },
		{ key: 'quiz_title', label: __( 'Quiz', 'shapelms' ) },
		{ key: 'attempt_number', label: '#' },
		{ key: 'percentage', label: __( 'Score', 'shapelms' ), render: ( row ) => ( row.status === 'pending_review' ? '–' : `${ row.percentage }%` ) },
		{ key: 'passed', label: __( 'Result', 'shapelms' ), render: ( row ) => ( row.status === 'pending_review' ? <Badge tone="info">{ __( 'Waiting for review', 'shapelms' ) }</Badge> : <Badge tone={ row.passed ? 'success' : 'danger' }>{ row.passed ? __( 'Passed', 'shapelms' ) : __( 'Failed', 'shapelms' ) }</Badge> ) },
		{ key: 'finished_at', label: __( 'Date', 'shapelms' ), render: ( row ) => formatDate( row.finished_at ) },
		{ key: 'actions', label: '', className: 'is-actions', render: ( row ) => <><Button size="compact" variant="secondary" onClick={ () => setViewing( row ) }>{ __( 'Review', 'shapelms' ) }</Button><Button size="compact" variant="tertiary" isDestructive onClick={ () => remove( row ) }>{ __( 'Delete', 'shapelms' ) }</Button></> },
	];

	return (
		<>
			<PageHeader title={ __( 'Quiz attempts', 'shapelms' ) } />
			<ErrorNotice message={ listState.error } />
			<Card padding={ false }>
				<Toolbar
					actions={ <BulkActions options={ [ { value: 'delete', label: __( 'Delete permanently', 'shapelms' ) } ] } onApply={ applyBulk } count={ selectedIds.length } busy={ bulkBusy } /> }
					filters={ [
						{ key: 'course', value: String( listState.query.course_id ), onChange: ( v ) => listState.setQuery( { course_id: parseInt( v, 10 ) } ), options: [ { value: '0', label: __( 'All courses', 'shapelms' ) }, ...courses.map( ( c ) => ( { value: String( c.id ), label: c.title } ) ) ] },
						{
							// Result, with how many attempts each one holds in the chosen course.
							key: 'result',
							value: listState.query.result,
							onChange: ( result ) => {
								setSelected( [] );
								listState.setQuery( { result } );
							},
							options: RESULTS.map( ( [ value, label, countKey ] ) => ( {
								value,
								label: sprintf( /* translators: 1: result, 2: number of attempts */ __( '%1$s (%2$d)', 'shapelms' ), label, listState.counts?.[ countKey ] ?? 0 ),
							} ) ),
						},
					] }
				/>
				<DataTable
					columns={ columns }
					rows={ listState.items }
					loading={ listState.loading }
					emptyText={ listState.query.result ? __( 'No attempts match this filter.', 'shapelms' ) : __( 'No attempts yet.', 'shapelms' ) }
					selection={ { selected: selectedIds, onChange: setSelected } }
				/>
				<Pagination page={ listState.query.page } pages={ listState.pages } total={ listState.total } onChange={ listState.setPage } />
			</Card>
			{ viewing && <AttemptModal row={ viewing } onClose={ () => setViewing( null ) } /> }
		</>
	);
}
