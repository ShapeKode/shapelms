/**
 * Editable list of strings (requirements, outcomes, audience).
 *
 * Rows live in local state so an empty row stays open while the user types; only filled
 * rows are passed to onChange (the server drops empty strings anyway).
 *
 * Keyboard: Enter adds a row below, Backspace in an empty row removes it, Arrow Up/Down
 * move between rows. Pasting several lines creates one row per line. Rows can be dragged.
 */
import { Button } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { __, _n, sprintf } from '@wordpress/i18n';
import { DndContext, PointerSensor, KeyboardSensor, useSensor, useSensors, closestCenter } from '@dnd-kit/core';
import { SortableContext, verticalListSortingStrategy, useSortable, arrayMove, sortableKeyboardCoordinates } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';

let uid = 0;
const row = ( text = '' ) => ( { id: `r${ ++uid }`, text } );
const toRows = ( list ) => ( list.length ? list.map( ( text ) => row( text ) ) : [ row() ] );
const filled = ( list ) => list.map( ( r ) => r.text ).filter( ( text ) => text.trim() !== '' );
// Compare trimmed: the server trims each item, which must not reset a row mid-typing.
const same = ( a, b ) => a.length === b.length && a.every( ( item, i ) => item.trim() === String( b[ i ] ).trim() );

const MARKERS = {
	check: <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" /></svg>,
	requirement: <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="2.5" fill="currentColor" /></svg>,
	person: <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="5.5" r="2.5" fill="none" stroke="currentColor" strokeWidth="1.6" /><path d="M3.5 13c.6-2.3 2.4-3.5 4.5-3.5s3.9 1.2 4.5 3.5" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" /></svg>,
};

function SortableRow( { item, index, marker, placeholder, canDrag, inputRef, onChange, onKeyDown, onPaste, onRemove } ) {
	const { attributes, listeners, setNodeRef, setActivatorNodeRef, transform, transition, isDragging } = useSortable( { id: item.id } );
	const style = { transform: CSS.Translate.toString( transform ), transition };
	const empty = item.text.trim() === '';

	return (
		<li ref={ setNodeRef } style={ style } className={ `shapelms-list-editor__row${ isDragging ? ' is-dragging' : '' }${ empty ? ' is-empty' : '' }` }>
			<button
				type="button"
				ref={ setActivatorNodeRef }
				className="shapelms-list-editor__handle"
				disabled={ ! canDrag }
				aria-label={ __( 'Drag to reorder', 'shapelms' ) }
				{ ...attributes }
				{ ...listeners }
			>
				<svg width="10" height="16" viewBox="0 0 10 16" aria-hidden="true"><circle cx="2.5" cy="3" r="1.3" fill="currentColor" /><circle cx="7.5" cy="3" r="1.3" fill="currentColor" /><circle cx="2.5" cy="8" r="1.3" fill="currentColor" /><circle cx="7.5" cy="8" r="1.3" fill="currentColor" /><circle cx="2.5" cy="13" r="1.3" fill="currentColor" /><circle cx="7.5" cy="13" r="1.3" fill="currentColor" /></svg>
			</button>
			<span className={ `shapelms-list-editor__marker is-${ marker }` } aria-hidden="true">
				{ MARKERS[ marker ] || index + 1 }
			</span>
			<input
				ref={ inputRef }
				type="text"
				className="shapelms-list-editor__input"
				value={ item.text }
				placeholder={ placeholder }
				/* translators: %d: row number */
				aria-label={ sprintf( __( 'Item %d', 'shapelms' ), index + 1 ) }
				onChange={ ( e ) => onChange( e.target.value ) }
				onKeyDown={ onKeyDown }
				onPaste={ onPaste }
			/>
			<button type="button" className="shapelms-list-editor__remove" onClick={ onRemove } aria-label={ __( 'Remove item', 'shapelms' ) } title={ __( 'Remove', 'shapelms' ) }>
				<svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true"><path d="M4 4l8 8M12 4l-8 8" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" /></svg>
			</button>
		</li>
	);
}

/**
 * @param {Object}   props
 * @param {string}   props.label       Field label.
 * @param {string[]} props.value       Saved items.
 * @param {Function} props.onChange    Receives the filled items.
 * @param {string}   props.placeholder Placeholder for each row.
 * @param {string}   props.help        Optional help text under the label.
 * @param {string}   props.marker      'check', 'requirement', 'person' or 'number' (default).
 */
export default function ListEditor( { label, value = [], onChange, placeholder, help, marker = 'number' } ) {
	const [ rows, setRows ] = useState( () => toRows( value ) );
	const inputs = useRef( {} );
	const focusNext = useRef( null );

	// Take outside changes (load, server response) unless they only differ by empty rows.
	useEffect( () => {
		setRows( ( current ) => ( same( filled( current ), value ) ? current : toRows( value ) ) );
	}, [ value ] );

	// Focus a row after it was added or its neighbour removed.
	useEffect( () => {
		if ( ! focusNext.current ) {
			return;
		}
		const { id, atEnd } = focusNext.current;
		focusNext.current = null;
		const input = inputs.current[ id ];
		if ( input ) {
			input.focus();
			const pos = atEnd ? input.value.length : 0;
			input.setSelectionRange( pos, pos );
		}
	}, [ rows ] );

	const commit = ( next ) => {
		setRows( next.length ? next : [ row() ] );
		if ( ! same( filled( next ), value ) ) {
			onChange( filled( next ) );
		}
	};

	const setText = ( id, text ) => commit( rows.map( ( r ) => ( r.id === id ? { ...r, text } : r ) ) );

	const insertAfter = ( index, texts = [ '' ] ) => {
		const added = texts.map( ( text ) => row( text ) );
		focusNext.current = { id: added[ added.length - 1 ].id, atEnd: true };
		commit( [ ...rows.slice( 0, index + 1 ), ...added, ...rows.slice( index + 1 ) ] );
	};

	const remove = ( index ) => {
		const next = rows.filter( ( _, i ) => i !== index );
		const neighbour = next[ Math.max( 0, index - 1 ) ];
		if ( neighbour ) {
			focusNext.current = { id: neighbour.id, atEnd: true };
		}
		commit( next );
	};

	const add = () => {
		// Reuse a trailing empty row instead of stacking blanks.
		const last = rows[ rows.length - 1 ];
		if ( last && last.text.trim() === '' ) {
			inputs.current[ last.id ]?.focus();
			return;
		}
		insertAfter( rows.length - 1 );
	};

	const focusRow = ( index ) => {
		const target = rows[ index ];
		if ( target ) {
			focusNext.current = { id: target.id, atEnd: true };
			setRows( [ ...rows ] );
		}
	};

	const onKeyDown = ( index ) => ( e ) => {
		if ( e.nativeEvent.isComposing ) {
			return;
		}
		if ( e.key === 'Enter' ) {
			e.preventDefault();
			if ( rows[ index ].text.trim() !== '' ) {
				insertAfter( index );
			}
		} else if ( e.key === 'Backspace' && rows[ index ].text === '' && rows.length > 1 ) {
			e.preventDefault();
			remove( index );
		} else if ( e.key === 'ArrowUp' && index > 0 ) {
			e.preventDefault();
			focusRow( index - 1 );
		} else if ( e.key === 'ArrowDown' && index < rows.length - 1 ) {
			e.preventDefault();
			focusRow( index + 1 );
		}
	};

	// Several pasted lines become several rows.
	const onPaste = ( index ) => ( e ) => {
		const lines = ( e.clipboardData?.getData( 'text' ) || '' ).split( /\r?\n/ ).map( ( l ) => l.replace( /^\s*(?:[-*•]|\d+[.)])\s+/, '' ).trim() ).filter( Boolean );
		if ( lines.length < 2 ) {
			return;
		}
		e.preventDefault();
		const current = rows[ index ];
		if ( current.text.trim() === '' ) {
			const [ first, ...rest ] = lines;
			const base = rows.map( ( r ) => ( r.id === current.id ? { ...r, text: first } : r ) );
			const added = rest.map( ( text ) => row( text ) );
			focusNext.current = { id: added[ added.length - 1 ].id, atEnd: true };
			commit( [ ...base.slice( 0, index + 1 ), ...added, ...base.slice( index + 1 ) ] );
		} else {
			insertAfter( index, lines );
		}
	};

	const sensors = useSensors(
		useSensor( PointerSensor, { activationConstraint: { distance: 4 } } ),
		useSensor( KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates } )
	);

	const onDragEnd = ( { active, over } ) => {
		if ( ! over || active.id === over.id ) {
			return;
		}
		const from = rows.findIndex( ( r ) => r.id === active.id );
		const to = rows.findIndex( ( r ) => r.id === over.id );
		commit( arrayMove( rows, from, to ) );
	};

	const count = filled( rows ).length;

	return (
		<div className="shapelms-list-editor shapelms-list-editor--items">
			<div className="shapelms-list-editor__head">
				<span className="shapelms-list-editor__label">{ label }</span>
				{ count > 0 && (
					<span className="shapelms-list-editor__count">
						{ /* translators: %d: number of items */ sprintf( _n( '%d item', '%d items', count, 'shapelms' ), count ) }
					</span>
				) }
			</div>
			{ help && <p className="shapelms-list-editor__help">{ help }</p> }

			<div className="shapelms-list-editor__box">
				<DndContext sensors={ sensors } collisionDetection={ closestCenter } onDragEnd={ onDragEnd }>
					<SortableContext items={ rows.map( ( r ) => r.id ) } strategy={ verticalListSortingStrategy }>
						<ul className="shapelms-list-editor__list">
							{ rows.map( ( item, i ) => (
								<SortableRow
									key={ item.id }
									item={ item }
									index={ i }
									marker={ marker }
									placeholder={ placeholder }
									canDrag={ rows.length > 1 }
									inputRef={ ( el ) => {
										inputs.current[ item.id ] = el;
									} }
									onChange={ ( text ) => setText( item.id, text ) }
									onKeyDown={ onKeyDown( i ) }
									onPaste={ onPaste( i ) }
									onRemove={ () => remove( i ) }
								/>
							) ) }
						</ul>
					</SortableContext>
				</DndContext>

				<Button className="shapelms-list-editor__add" onClick={ add }>
					<svg width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 3.5v9M3.5 8h9" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" /></svg>
					<span>{ __( 'Add item', 'shapelms' ) }</span>
					<span className="shapelms-list-editor__hint" aria-hidden="true">
						{ __( 'or press', 'shapelms' ) } <kbd>Enter</kbd>
					</span>
				</Button>
			</div>
		</div>
	);
}
