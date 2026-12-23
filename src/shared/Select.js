/**
 * Custom dropdown: a drop-in replacement for SelectControl with a styled option list.
 *
 * Same props as SelectControl (label, hideLabelFromVision, help, value, options, onChange,
 * className, disabled), plus `size` ('default' | 'compact').
 *
 * Focus stays on the trigger button the whole time (the list uses aria-activedescendant),
 * so the list can render in a portal without tripping a Modal's focus-outside close.
 * Long lists get type-to-filter: typed letters filter the options and show in a search row.
 */
import { createPortal, useCallback, useEffect, useLayoutEffect, useMemo, useRef, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

let instances = 0;
const FILTER_FROM = 9;
const MAX_HEIGHT = 300;
const GAP = 6;

const norm = ( text ) => String( text ).toLowerCase().normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' );

export default function Select( {
	label,
	hideLabelFromVision = false,
	help,
	value,
	options = [],
	onChange,
	className = '',
	disabled = false,
	size = 'default',
	id,
	'aria-label': ariaLabel,
} ) {
	const uid = useMemo( () => id || `shapelms-select-${ ++instances }`, [ id ] );
	const trigger = useRef( null );
	const list = useRef( null );
	const typeahead = useRef( { text: '', timer: null } );
	const [ open, setOpen ] = useState( false );
	const [ active, setActive ] = useState( -1 );
	const [ query, setQuery ] = useState( '' );
	const [ place, setPlace ] = useState( null );

	const filterable = options.length >= FILTER_FROM;
	const shown = useMemo( () => {
		if ( ! filterable || ! query ) {
			return options;
		}
		const q = norm( query );
		return options.filter( ( o ) => norm( o.label ).includes( q ) );
	}, [ options, query, filterable ] );

	const matchIndex = options.findIndex( ( o ) => String( o.value ) === String( value ) );
	// Like a native select: an unknown value shows the first option.
	const selectedIndex = matchIndex >= 0 ? matchIndex : ( options.length ? 0 : -1 );
	const selected = options[ selectedIndex ];

	const firstEnabled = ( from, step, items = shown ) => {
		for ( let i = from; i >= 0 && i < items.length; i += step ) {
			if ( ! items[ i ].disabled ) {
				return i;
			}
		}
		return -1;
	};

	const position = useCallback( () => {
		const el = trigger.current;
		if ( ! el ) {
			return;
		}
		const r = el.getBoundingClientRect();
		const below = window.innerHeight - r.bottom - GAP - 8;
		const above = r.top - GAP - 8;
		const up = below < Math.min( MAX_HEIGHT, 180 ) && above > below;
		setPlace( {
			left: r.left,
			width: Math.max( r.width, 180 ),
			top: up ? undefined : r.bottom + GAP,
			bottom: up ? window.innerHeight - r.top + GAP : undefined,
			maxHeight: Math.min( MAX_HEIGHT, Math.max( 120, up ? above : below ) ),
			up,
		} );
	}, [] );

	const openList = ( at ) => {
		if ( disabled ) {
			return;
		}
		position();
		setQuery( '' );
		setActive( at ?? ( selectedIndex >= 0 ? selectedIndex : firstEnabled( 0, 1, options ) ) );
		setOpen( true );
	};

	const close = () => {
		setOpen( false );
		setQuery( '' );
	};

	const choose = ( option ) => {
		if ( ! option || option.disabled ) {
			return;
		}
		close();
		trigger.current?.focus();
		if ( String( option.value ) !== String( value ) ) {
			onChange?.( String( option.value ) );
		}
	};

	// Keep the list attached to the trigger while the page or a modal scrolls.
	useLayoutEffect( () => {
		if ( ! open ) {
			return;
		}
		position();
		window.addEventListener( 'resize', position );
		window.addEventListener( 'scroll', position, true );
		return () => {
			window.removeEventListener( 'resize', position );
			window.removeEventListener( 'scroll', position, true );
		};
	}, [ open, position ] );

	// Close on a click outside.
	useEffect( () => {
		if ( ! open ) {
			return;
		}
		const onDown = ( e ) => {
			if ( ! trigger.current?.contains( e.target ) && ! list.current?.contains( e.target ) ) {
				close();
			}
		};
		document.addEventListener( 'mousedown', onDown );
		return () => document.removeEventListener( 'mousedown', onDown );
	}, [ open ] );

	// Keep the active option visible.
	useEffect( () => {
		if ( open && active >= 0 ) {
			list.current?.querySelector( `[data-index="${ active }"]` )?.scrollIntoView( { block: 'nearest' } );
		}
	}, [ open, active ] );

	// The filter changed: move to the first match.
	useEffect( () => {
		if ( open && filterable ) {
			setActive( firstEnabled( 0, 1 ) );
		}
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [ query ] );

	const jumpTo = ( char ) => {
		const t = typeahead.current;
		clearTimeout( t.timer );
		t.text += norm( char );
		t.timer = setTimeout( () => ( t.text = '' ), 600 );
		const from = open ? active : selectedIndex;
		const items = open ? shown : options;
		const order = [ ...items.slice( from + 1 ), ...items.slice( 0, from + 1 ) ];
		const hit = order.find( ( o ) => ! o.disabled && norm( o.label ).startsWith( t.text ) );
		if ( ! hit ) {
			return;
		}
		const index = items.indexOf( hit );
		if ( open ) {
			setActive( index );
		} else if ( String( hit.value ) !== String( value ) ) {
			onChange?.( String( hit.value ) );
		}
	};

	const onKeyDown = ( e ) => {
		if ( disabled ) {
			return;
		}
		const printable = e.key.length === 1 && ! e.ctrlKey && ! e.metaKey && ! e.altKey;

		if ( ! open ) {
			if ( [ 'ArrowDown', 'ArrowUp', 'Enter', ' ' ].includes( e.key ) ) {
				e.preventDefault();
				openList( e.key === 'ArrowUp' && selectedIndex < 0 ? firstEnabled( options.length - 1, -1, options ) : undefined );
			} else if ( printable ) {
				if ( filterable ) {
					e.preventDefault();
					openList();
					setQuery( e.key );
				} else {
					jumpTo( e.key );
				}
			}
			return;
		}

		switch ( e.key ) {
			case 'ArrowDown': {
				e.preventDefault();
				const next = firstEnabled( active + 1, 1 );
				if ( next >= 0 ) {
					setActive( next );
				}
				break;
			}
			case 'ArrowUp': {
				e.preventDefault();
				const prev = firstEnabled( active - 1, -1 );
				if ( prev >= 0 ) {
					setActive( prev );
				}
				break;
			}
			case 'Home':
				e.preventDefault();
				setActive( firstEnabled( 0, 1 ) );
				break;
			case 'End':
				e.preventDefault();
				setActive( firstEnabled( shown.length - 1, -1 ) );
				break;
			case 'Enter':
				e.preventDefault();
				choose( shown[ active ] );
				break;
			case ' ':
				e.preventDefault();
				if ( filterable && query ) {
					setQuery( query + ' ' );
				} else {
					choose( shown[ active ] );
				}
				break;
			case 'Escape':
				// Do not let a surrounding Modal close too.
				e.preventDefault();
				e.stopPropagation();
				if ( filterable && query ) {
					setQuery( '' );
				} else {
					close();
				}
				break;
			case 'Tab':
				close();
				break;
			case 'Backspace':
				if ( filterable ) {
					e.preventDefault();
					setQuery( query.slice( 0, -1 ) );
				}
				break;
			default:
				if ( printable ) {
					e.preventDefault();
					if ( filterable ) {
						setQuery( query + e.key );
					} else {
						jumpTo( e.key );
					}
				}
		}
	};

	const labelId = `${ uid }-label`;
	const listId = `${ uid }-list`;
	const helpId = help ? `${ uid }-help` : undefined;
	const activeId = open && active >= 0 && shown[ active ] ? `${ uid }-opt-${ active }` : undefined;

	const popup = open && place && createPortal(
		<div
			ref={ list }
			className={ `shapelms-select__popover${ place.up ? ' is-up' : '' }` }
			style={ { left: place.left, width: place.width, top: place.top, bottom: place.bottom } }
			// Keep focus on the trigger.
			onMouseDown={ ( e ) => e.preventDefault() }
		>
			{ filterable && (
				<div className="shapelms-select__search" aria-hidden="true">
					<svg width="14" height="14" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5" fill="none" stroke="currentColor" strokeWidth="1.6" /><path d="M10.5 10.5l3 3" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" /></svg>
					{ query ? <span className="shapelms-select__query">{ query }</span> : <span className="shapelms-select__placeholder">{ __( 'Type to search…', 'shapelms' ) }</span> }
				</div>
			) }
			<ul
				id={ listId }
				role="listbox"
				className="shapelms-select__list"
				aria-labelledby={ label ? labelId : undefined }
				aria-label={ label ? undefined : ariaLabel }
				style={ { maxHeight: place.maxHeight - ( filterable ? 40 : 0 ) } }
			>
				{ shown.map( ( option, i ) => {
					const isSelected = options.indexOf( option ) === selectedIndex;
					return (
						<li
							key={ `${ option.value }-${ i }` }
							id={ `${ uid }-opt-${ i }` }
							data-index={ i }
							role="option"
							aria-selected={ isSelected }
							aria-disabled={ option.disabled || undefined }
							className={ `shapelms-select__option${ i === active ? ' is-active' : '' }${ isSelected ? ' is-selected' : '' }${ option.disabled ? ' is-disabled' : '' }` }
							onMouseMove={ () => ! option.disabled && active !== i && setActive( i ) }
							onClick={ () => choose( option ) }
						>
							<span className="shapelms-select__option-label">{ option.label }</span>
							{ isSelected && (
								<svg className="shapelms-select__check" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M3.5 8.5l3 3 6-7" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" /></svg>
							) }
						</li>
					);
				} ) }
				{ ! shown.length && (
					<li className="shapelms-select__empty" role="presentation">
						{ /* translators: %s: typed search text */ sprintf( __( 'No match for “%s”', 'shapelms' ), query ) }
					</li>
				) }
			</ul>
		</div>,
		document.body
	);

	return (
		<div className={ `components-base-control shapelms-select is-${ size }${ open ? ' is-open' : '' }${ disabled ? ' is-disabled' : '' } ${ className }`.trim() }>
			{ label && (
				<span id={ labelId } className={ hideLabelFromVision ? 'screen-reader-text' : 'components-base-control__label shapelms-select__label' }>
					{ label }
				</span>
			) }
			<button
				ref={ trigger }
				id={ uid }
				type="button"
				className="shapelms-select__trigger"
				role="combobox"
				aria-haspopup="listbox"
				aria-expanded={ open }
				aria-controls={ open ? listId : undefined }
				aria-activedescendant={ activeId }
				aria-labelledby={ label ? `${ labelId } ${ uid }` : undefined }
				aria-label={ label ? undefined : ariaLabel }
				aria-describedby={ helpId }
				disabled={ disabled }
				onClick={ () => ( open ? close() : openList() ) }
				onKeyDown={ onKeyDown }
				onBlur={ close }
			>
				<span className={ `shapelms-select__value${ selected ? '' : ' is-placeholder' }` }>{ selected ? selected.label : '\u00a0' }</span>
				<svg className="shapelms-select__chevron" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true"><path d="M4.5 6.5L8 10l3.5-3.5" fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" /></svg>
			</button>
			{ help && <p id={ helpId } className="components-base-control__help">{ help }</p> }
			{ popup }
		</div>
	);
}
