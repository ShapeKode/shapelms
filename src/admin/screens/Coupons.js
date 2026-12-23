/**
 * Coupons: discount codes for Native Checkout, with an add/edit form and bulk
 * activate, deactivate, duplicate and delete.
 */
import { useEffect, useState } from '@wordpress/element';
import { Button, Modal, TextControl, CheckboxControl, ToggleControl } from '@wordpress/components';
import { __, _n, sprintf } from '@wordpress/i18n';
import { get, post, del, errorMessage } from '../../shared/api';
import { usePagedList, useDebounce, takePreloadedData } from '../../shared/hooks';
import { PageHeader, Card, Toolbar, BulkActions, DataTable, Pagination, Badge, ErrorNotice, formatDate } from '../../shared/components';
import { success, error as notifyError } from '../notices';
import Select from '../../shared/Select';

const STATE_LABEL = {
	active: __( 'Active', 'shapelms' ),
	scheduled: __( 'Scheduled', 'shapelms' ),
	expired: __( 'Expired', 'shapelms' ),
	inactive: __( 'Inactive', 'shapelms' ),
};
const STATE_TONE = { active: 'success', scheduled: 'info', expired: 'neutral', inactive: 'warning' };

const EMPTY = {
	code: '',
	description: '',
	status: 'active',
	discount_type: 'percent',
	amount: '',
	applies_to: 'all',
	course_ids: [],
	category_ids: [],
	min_purchase: '',
	usage_limit: '',
	usage_limit_per_user: '',
	starts_at: '',
	expires_at: '',
};

// A checkbox list with a filter box, for picking courses or categories.
function Picker( { label, options, value, onChange } ) {
	const [ filter, setFilter ] = useState( '' );
	const shown = options.filter( ( o ) => o.title.toLowerCase().includes( filter.trim().toLowerCase() ) );
	const toggle = ( id, on ) => onChange( on ? [ ...value, id ] : value.filter( ( v ) => v !== id ) );

	return (
		<div className="shapelms-picker">
			<TextControl label={ label } value={ filter } onChange={ setFilter } placeholder={ __( 'Filter…', 'shapelms' ) } __nextHasNoMarginBottom />
			<div className="shapelms-picker__list">
				{ shown.length ? shown.map( ( o ) => (
					<CheckboxControl key={ o.id } label={ o.title } checked={ value.includes( o.id ) } onChange={ ( on ) => toggle( o.id, on ) } __nextHasNoMarginBottom />
				) ) : <p className="shapelms-muted">{ __( 'Nothing found.', 'shapelms' ) }</p> }
			</div>
			<p className="shapelms-muted">{ sprintf( /* translators: %d: number of selected items */ __( '%d selected', 'shapelms' ), value.length ) }</p>
		</div>
	);
}

function EditModal( { item, options, onClose, onSaved } ) {
	const isNew = ! item.id;
	const [ form, setForm ] = useState( () => ( {
		...EMPTY,
		...item,
		amount: item.amount ?? '',
		min_purchase: item.min_purchase || '',
		usage_limit: item.usage_limit || '',
		usage_limit_per_user: item.usage_limit_per_user || '',
	} ) );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( '' );
	const set = ( key ) => ( value ) => setForm( ( f ) => ( { ...f, [ key ]: value } ) );

	const save = () => {
		setBusy( true );
		setError( '' );
		const request = isNew ? post( 'coupons', { coupon: form } ) : post( `coupons/${ item.id }`, { coupon: form } );
		request
			.then( () => {
				success( isNew ? __( 'Coupon created.', 'shapelms' ) : __( 'Coupon updated.', 'shapelms' ) );
				onSaved();
			} )
			.catch( ( e ) => {
				setError( errorMessage( e ) );
				setBusy( false );
			} );
	};

	return (
		<Modal title={ isNew ? __( 'New coupon', 'shapelms' ) : __( 'Edit coupon', 'shapelms' ) } onRequestClose={ onClose } size="medium" className="shapelms-coupon-modal">
			<ErrorNotice message={ error } />
			<div className="shapelms-form-stack">
				<TextControl
					label={ __( 'Coupon code', 'shapelms' ) }
					value={ form.code }
					onChange={ ( v ) => set( 'code' )( v.toUpperCase().replace( /[^A-Z0-9_-]/g, '' ) ) }
					maxLength={ 50 }
					help={ __( 'What students type at checkout. Letters, numbers, dashes and underscores.', 'shapelms' ) }
					__nextHasNoMarginBottom
				/>
				<TextControl label={ __( 'Description', 'shapelms' ) } value={ form.description } onChange={ set( 'description' ) } help={ __( 'Only you see this.', 'shapelms' ) } __nextHasNoMarginBottom />
				<div className="shapelms-form-row">
					<Select
						label={ __( 'Discount type', 'shapelms' ) }
						value={ form.discount_type }
						onChange={ set( 'discount_type' ) }
						options={ [ { value: 'percent', label: __( 'Percentage', 'shapelms' ) }, { value: 'fixed', label: __( 'Fixed amount', 'shapelms' ) } ] }
						__nextHasNoMarginBottom
					/>
					<TextControl
						type="number"
						min={ 0 }
						max={ form.discount_type === 'percent' ? 100 : undefined }
						step="0.01"
						label={ form.discount_type === 'percent' ? __( 'Discount (%)', 'shapelms' ) : __( 'Discount amount', 'shapelms' ) }
						value={ form.amount }
						onChange={ set( 'amount' ) }
						help={ form.discount_type === 'fixed' ? __( 'Taken off the order once, shared across the courses it covers.', 'shapelms' ) : undefined }
						__nextHasNoMarginBottom
					/>
				</div>
				<Select
					label={ __( 'Applies to', 'shapelms' ) }
					value={ form.applies_to }
					onChange={ set( 'applies_to' ) }
					options={ [
						{ value: 'all', label: __( 'All courses', 'shapelms' ) },
						{ value: 'courses', label: __( 'Specific courses', 'shapelms' ) },
						{ value: 'categories', label: __( 'Courses in specific categories', 'shapelms' ) },
					] }
					__nextHasNoMarginBottom
				/>
				{ form.applies_to === 'courses' && <Picker label={ __( 'Courses', 'shapelms' ) } options={ options.courses } value={ form.course_ids } onChange={ set( 'course_ids' ) } /> }
				{ form.applies_to === 'categories' && <Picker label={ __( 'Categories', 'shapelms' ) } options={ options.categories } value={ form.category_ids } onChange={ set( 'category_ids' ) } /> }
				<TextControl type="number" min={ 0 } step="0.01" label={ __( 'Minimum order amount', 'shapelms' ) } value={ form.min_purchase } onChange={ set( 'min_purchase' ) } help={ __( 'Leave empty for no minimum.', 'shapelms' ) } __nextHasNoMarginBottom />
				<div className="shapelms-form-row">
					<TextControl type="number" min={ 0 } label={ __( 'Total usage limit', 'shapelms' ) } value={ form.usage_limit } onChange={ set( 'usage_limit' ) } help={ __( 'Empty = unlimited.', 'shapelms' ) } __nextHasNoMarginBottom />
					<TextControl type="number" min={ 0 } label={ __( 'Limit per student', 'shapelms' ) } value={ form.usage_limit_per_user } onChange={ set( 'usage_limit_per_user' ) } help={ __( 'Empty = unlimited.', 'shapelms' ) } __nextHasNoMarginBottom />
				</div>
				<div className="shapelms-form-row">
					<TextControl type="datetime-local" label={ __( 'Starts', 'shapelms' ) } value={ form.starts_at } onChange={ set( 'starts_at' ) } help={ __( 'Empty = right away.', 'shapelms' ) } __nextHasNoMarginBottom />
					<TextControl type="datetime-local" label={ __( 'Ends', 'shapelms' ) } value={ form.expires_at } onChange={ set( 'expires_at' ) } help={ __( 'Empty = never.', 'shapelms' ) } __nextHasNoMarginBottom />
				</div>
				<ToggleControl label={ __( 'Active', 'shapelms' ) } checked={ form.status === 'active' } onChange={ ( on ) => set( 'status' )( on ? 'active' : 'inactive' ) } __nextHasNoMarginBottom />
			</div>
			<div className="shapelms-modal-actions">
				<Button variant="tertiary" onClick={ onClose }>{ __( 'Cancel', 'shapelms' ) }</Button>
				<Button variant="primary" isBusy={ busy } disabled={ busy || ! form.code || ! form.amount } onClick={ save }>{ isNew ? __( 'Create coupon', 'shapelms' ) : __( 'Save changes', 'shapelms' ) }</Button>
			</div>
		</Modal>
	);
}

export default function Coupons() {
	const [ search, setSearch ] = useState( '' );
	const debounced = useDebounce( search );
	const [ editing, setEditing ] = useState( null );
	// Rendered into the page by the server (Menu::preload); fetched only when missing.
	const [ options, setOptions ] = useState( () => takePreloadedData( 'coupons/options' ) );
	const [ selected, setSelected ] = useState( [] );
	const [ busy, setBusy ] = useState( false );
	// Query must match the preload in Admin/Menu.php.
	const listState = usePagedList( 'coupons', { status: '', search: debounced } );

	if ( listState.query.search !== debounced ) {
		listState.setQuery( { search: debounced } );
	}

	useEffect( () => {
		if ( options ) {
			return;
		}
		get( 'coupons/options' ).then( setOptions ).catch( () => setOptions( { courses: [], categories: [] } ) );
		// Only on mount.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	// Only rows on the current page count, so paging or filtering drops stale picks.
	const selectedIds = selected.filter( ( id ) => listState.items.some( ( row ) => row.id === id ) );

	const remove = ( row ) => {
		if ( ! window.confirm( sprintf( /* translators: %s: coupon code */ __( 'Delete coupon %s? Orders that used it keep their discount. This cannot be undone.', 'shapelms' ), row.code ) ) ) {
			return;
		}
		setBusy( true );
		del( `coupons/${ row.id }` )
			.then( () => {
				success( __( 'Coupon deleted.', 'shapelms' ) );
				setSelected( ( ids ) => ids.filter( ( id ) => id !== row.id ) );
				listState.reload();
			} )
			.catch( ( e ) => notifyError( errorMessage( e ) ) )
			.finally( () => setBusy( false ) );
	};

	const bulkMessage = ( action, n ) => {
		if ( action === 'activate' ) {
			/* translators: %d: number of coupons */
			return sprintf( _n( '%d coupon activated.', '%d coupons activated.', n, 'shapelms' ), n );
		}
		if ( action === 'deactivate' ) {
			/* translators: %d: number of coupons */
			return sprintf( _n( '%d coupon deactivated.', '%d coupons deactivated.', n, 'shapelms' ), n );
		}
		if ( action === 'duplicate' ) {
			/* translators: %d: number of coupons */
			return sprintf( _n( '%d coupon duplicated. The copy is inactive until you turn it on.', '%d coupons duplicated. The copies are inactive until you turn them on.', n, 'shapelms' ), n );
		}
		/* translators: %d: number of coupons */
		return sprintf( _n( '%d coupon deleted.', '%d coupons deleted.', n, 'shapelms' ), n );
	};

	const runBulk = ( action, ids ) => {
		if ( action === 'delete' ) {
			const codes = listState.items.filter( ( row ) => ids.includes( row.id ) ).map( ( row ) => row.code );
			const confirmText = sprintf(
				/* translators: 1: number of coupons, 2: comma-separated coupon codes */
				_n( 'Delete %1$d coupon (%2$s)? Orders that used it keep their discount. This cannot be undone.', 'Delete %1$d coupons (%2$s)? Orders that used them keep their discount. This cannot be undone.', ids.length, 'shapelms' ),
				ids.length,
				codes.join( ', ' )
			);
			if ( ! window.confirm( confirmText ) ) {
				return;
			}
		}
		setBusy( true );
		post( 'coupons/bulk', { action, ids } )
			.then( ( res ) => {
				if ( res.done ) {
					success( bulkMessage( action, res.done ) );
				}
				if ( res.skipped ) {
					/* translators: %d: number of coupons */
					notifyError( sprintf( _n( '%d coupon was skipped. It may have been deleted already.', '%d coupons were skipped. They may have been deleted already.', res.skipped, 'shapelms' ), res.skipped ) );
				}
				setSelected( [] );
				listState.reload();
			} )
			.catch( ( e ) => notifyError( errorMessage( e ) ) )
			.finally( () => setBusy( false ) );
	};

	const bulkOptions = [
		{ value: 'activate', label: __( 'Activate', 'shapelms' ) },
		{ value: 'deactivate', label: __( 'Deactivate', 'shapelms' ) },
		{ value: 'duplicate', label: __( 'Duplicate', 'shapelms' ) },
		{ value: 'delete', label: __( 'Delete permanently', 'shapelms' ) },
	];

	const appliesLabel = ( row ) => {
		if ( row.applies_to === 'courses' ) {
			/* translators: %d: number of courses */
			return sprintf( __( '%d courses', 'shapelms' ), row.course_ids.length );
		}
		if ( row.applies_to === 'categories' ) {
			/* translators: %d: number of categories */
			return sprintf( __( '%d categories', 'shapelms' ), row.category_ids.length );
		}
		return __( 'All courses', 'shapelms' );
	};

	const columns = [
		{
			key: 'code',
			label: __( 'Code', 'shapelms' ),
			sortable: true,
			render: ( row ) => (
				<>
					<button type="button" className="shapelms-link-button" onClick={ () => setEditing( row ) }><strong>{ row.code }</strong></button>
					{ row.description && <div className="shapelms-muted">{ row.description }</div> }
				</>
			),
		},
		{ key: 'amount', label: __( 'Discount', 'shapelms' ), sortable: true, render: ( row ) => row.amount_html },
		{ key: 'applies_to', label: __( 'Applies to', 'shapelms' ), render: appliesLabel },
		{
			key: 'uses',
			label: __( 'Used', 'shapelms' ),
			render: ( row ) => ( row.usage_limit ? sprintf( /* translators: 1: times used, 2: usage limit */ __( '%1$d / %2$d', 'shapelms' ), row.uses, row.usage_limit ) : row.uses ),
		},
		{ key: 'expires_at', label: __( 'Ends', 'shapelms' ), sortable: true, render: ( row ) => ( row.expires_at ? formatDate( row.expires_at ) : '—' ) },
		{ key: 'state', label: __( 'Status', 'shapelms' ), render: ( row ) => <Badge tone={ STATE_TONE[ row.state ] }>{ STATE_LABEL[ row.state ] }</Badge> },
		{
			key: 'actions',
			label: '',
			className: 'is-actions',
			render: ( row ) => (
				<>
					<Button size="compact" variant="secondary" onClick={ () => setEditing( row ) }>{ __( 'Edit', 'shapelms' ) }</Button>
					<Button size="compact" variant="tertiary" isDestructive disabled={ busy } onClick={ () => remove( row ) }>{ __( 'Delete', 'shapelms' ) }</Button>
				</>
			),
		},
	];

	const addButton = <Button variant="primary" disabled={ ! options } onClick={ () => setEditing( {} ) }>{ __( 'Add coupon', 'shapelms' ) }</Button>;

	return (
		<>
			<PageHeader title={ __( 'Coupons', 'shapelms' ) } description={ __( 'Discount codes students can enter at Native Checkout.', 'shapelms' ) } actions={ addButton } />
			<ErrorNotice message={ listState.error } />
			<Card padding={ false }>
				<Toolbar
					actions={ <BulkActions options={ bulkOptions } onApply={ ( action ) => runBulk( action, selectedIds ) } count={ selectedIds.length } busy={ busy } /> }
					search={ search }
					onSearch={ setSearch }
					filters={ [ {
						key: 'status',
						value: listState.query.status,
						onChange: ( status ) => {
							setSelected( [] );
							listState.setQuery( { status } );
						},
						options: [
							{ value: '', label: __( 'All statuses', 'shapelms' ) },
							{ value: 'active', label: __( 'Active', 'shapelms' ) },
							{ value: 'inactive', label: __( 'Inactive', 'shapelms' ) },
						],
					} ] }
				/>
				<DataTable
					columns={ columns }
					rows={ listState.items }
					loading={ listState.loading }
					selection={ { selected: selectedIds, onChange: setSelected } }
					emptyText={ listState.query.search || listState.query.status ? __( 'No coupons match these filters.', 'shapelms' ) : __( 'No coupons yet.', 'shapelms' ) }
					sort={ {
						orderby: listState.query.orderby || 'id',
						order: listState.query.order || 'DESC',
						onChange: ( orderby, order ) => listState.setQuery( { orderby, order } ),
					} }
				/>
				<Pagination
					page={ listState.query.page }
					pages={ listState.pages }
					total={ listState.total }
					onChange={ listState.setPage }
					perPage={ listState.query.per_page }
					onPerPageChange={ ( perPage ) => listState.setQuery( { per_page: perPage } ) }
				/>
			</Card>
			{ editing && options && (
				<EditModal
					item={ editing }
					options={ options }
					onClose={ () => setEditing( null ) }
					onSaved={ () => {
						setEditing( null );
						listState.reload();
					} }
				/>
			) }
		</>
	);
}
