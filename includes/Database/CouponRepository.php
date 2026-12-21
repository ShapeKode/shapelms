<?php
/**
 * Coupon repository.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Discount codes for native checkout.
 */
class CouponRepository extends Repository {

	/**
	 * Table.
	 *
	 * @var string
	 */
	protected $table = 'coupons';

	/**
	 * Columns.
	 *
	 * @var string[]
	 */
	protected $columns = array( 'id', 'code', 'description', 'status', 'discount_type', 'amount', 'applies_to', 'course_ids', 'category_ids', 'min_purchase', 'usage_limit', 'usage_limit_per_user', 'starts_at', 'expires_at', 'created_at' );

	/**
	 * Sortable columns of the admin list.
	 *
	 * @var string[]
	 */
	const SORTABLE = array( 'id', 'code', 'amount', 'expires_at', 'created_at' );

	/**
	 * Formats.
	 *
	 * @var array<string, string>
	 */
	protected $formats = array(
		'id'                   => '%d',
		'code'                 => '%s',
		'description'          => '%s',
		'status'               => '%s',
		'discount_type'        => '%s',
		'amount'               => '%f',
		'applies_to'           => '%s',
		'course_ids'           => '%s',
		'category_ids'         => '%s',
		'min_purchase'         => '%f',
		'usage_limit'          => '%d',
		'usage_limit_per_user' => '%d',
		'starts_at'            => '%s',
		'expires_at'           => '%s',
		'created_at'           => '%s',
	);

	/**
	 * Finds a coupon by code. Codes are matched without regard to case.
	 *
	 * @param string $code Code.
	 * @return object|null
	 */
	public function find_by_code( $code ) {
		global $wpdb;

		// The column uses the table's case-insensitive collation, so "SAVE10" finds "save10".
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE code = %s LIMIT 1', $this->table(), (string) $code ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table.
	}

	/**
	 * Admin list page.
	 *
	 * @param array<string, mixed> $args { search, status, orderby, order, page, per_page }.
	 * @return array{items: object[], total: int}
	 */
	public function paginate( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'search'   => '',
				'status'   => '',
				'orderby'  => 'id',
				'order'    => 'DESC',
				'page'     => 1,
				'per_page' => 20,
			)
		);

		$orderby  = in_array( $args['orderby'], self::SORTABLE, true ) ? (string) $args['orderby'] : 'id';
		$per_page = max( 1, (int) $args['per_page'] );
		$offset   = ( max( 1, (int) $args['page'] ) - 1 ) * $per_page;
		$search   = (string) $args['search'];
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$status   = (string) $args['status'];

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, admin list.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR code LIKE %s OR description LIKE %s )", $this->table(), $status, $status, $search, $like, $like ) );

		if ( 'ASC' === strtoupper( (string) $args['order'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, admin list.
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR code LIKE %s OR description LIKE %s ) ORDER BY %i ASC, id ASC LIMIT %d OFFSET %d", $this->table(), $status, $status, $search, $like, $like, $orderby, $per_page, $offset ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, admin list.
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE ( %s = '' OR status = %s ) AND ( %s = '' OR code LIKE %s OR description LIKE %s ) ORDER BY %i DESC, id DESC LIMIT %d OFFSET %d", $this->table(), $status, $status, $search, $like, $like, $orderby, $per_page, $offset ) );
		}

		return array(
			'items' => (array) $items,
			'total' => $total,
		);
	}
}
