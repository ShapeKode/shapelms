<?php
/**
 * Enrollment repository.
 *
 * @package ShapeLMS
 */

namespace ShapeLMS\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data access for the enrollments table.
 */
class EnrollmentRepository extends Repository {

	/**
	 * Table.
	 *
	 * @var string
	 */
	protected $table = 'enrollments';

	/**
	 * Columns.
	 *
	 * @var string[]
	 */
	protected $columns = array( 'id', 'user_id', 'course_id', 'status', 'source', 'order_id', 'progress', 'started_at', 'completed_at', 'expires_at', 'last_activity_at' );

	/**
	 * Formats.
	 *
	 * @var array<string, string>
	 */
	protected $formats = array(
		'id'               => '%d',
		'user_id'          => '%d',
		'course_id'        => '%d',
		'status'           => '%s',
		'source'           => '%s',
		'order_id'         => '%d',
		'progress'         => '%d',
		'started_at'       => '%s',
		'completed_at'     => '%s',
		'expires_at'       => '%s',
		'last_activity_at' => '%s',
	);

	/**
	 * Returns the enrollment of a user in a course.
	 *
	 * @param int $user_id   User id.
	 * @param int $course_id Course id.
	 * @return object|null
	 */
	public function get( $user_id, $course_id ) {
		return $this->find_by(
			array(
				'user_id'   => (int) $user_id,
				'course_id' => (int) $course_id,
			)
		);
	}

	/**
	 * Returns the course ids a user is enrolled in.
	 *
	 * @param int      $user_id  User id.
	 * @param string[] $statuses Statuses to include.
	 * @return int[]
	 */
	public function course_ids_for_user( $user_id, array $statuses = array( 'active', 'completed' ) ) {
		$rows = $this->where(
			array(
				'user_id' => (int) $user_id,
				'status'  => $statuses,
			),
			array(
				'orderby' => 'started_at',
				'order'   => 'DESC',
			)
		);

		return array_map( 'intval', wp_list_pluck( $rows, 'course_id' ) );
	}

	/**
	 * Counts active + completed enrollments per course for a list of course ids.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, int> course_id => count.
	 */
	public function counts_for_courses( array $course_ids ) {
		global $wpdb;

		$course_ids = array_map( 'intval', array_filter( $course_ids ) );

		if ( empty( $course_ids ) ) {
			return array();
		}

		$course_ids = array_values( $course_ids );

		// An enrollment whose access ran out no longer counts as a student or takes a seat.
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT course_id, COUNT(*) AS total FROM %i WHERE status IN ('active','completed') AND ( expires_at IS NULL OR expires_at >= %s ) AND course_id IN (" . implode( ', ', array_fill( 0, count( $course_ids ), '%d' ) ) . ') GROUP BY course_id',
				array_merge( array( $this->table(), shapelms_now() ), $course_ids )
			)
		);

		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ (int) $row->course_id ] = (int) $row->total;
		}

		return $counts;
	}

	/**
	 * Completed enrollments per course, in one query.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, int> course_id => completed.
	 */
	public function completed_for_courses( array $course_ids ) {
		global $wpdb;

		$course_ids = array_values( array_map( 'intval', array_filter( $course_ids ) ) );

		if ( empty( $course_ids ) ) {
			return array();
		}

		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT course_id, COUNT(*) AS total FROM %i WHERE status = 'completed' AND ( expires_at IS NULL OR expires_at >= %s ) AND course_id IN (" . implode( ', ', array_fill( 0, count( $course_ids ), '%d' ) ) . ') GROUP BY course_id',
				array_merge( array( $this->table(), shapelms_now() ), $course_ids )
			)
		);

		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ (int) $row->course_id ] = (int) $row->total;
		}

		return $counts;
	}

	/**
	 * Paginated list for the admin Students screen and an instructor's own students.
	 *
	 * @param array<string, mixed> $args { search, course_id, course_ids, status, page, per_page, orderby, order }.
	 *                                   course_ids limits the list to several courses (an instructor's).
	 * @return array{items: object[], total: int}
	 */
	public function paginate( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'search'     => '',
				'course_id'  => 0,
				'course_ids' => array(),
				'status'     => '',
				'page'       => 1,
				'per_page'   => 20,
				'orderby'    => 'started_at',
				'order'      => 'DESC',
			)
		);

		// Bare column names: none of them exists in the users table, so they are unambiguous.
		$orderby_map = array(
			'started_at' => 'started_at',
			'progress'   => 'progress',
			'name'       => 'display_name',
			'status'     => 'status',
		);
		$orderby     = isset( $orderby_map[ $args['orderby'] ] ) ? $orderby_map[ $args['orderby'] ] : 'started_at';
		$per_page    = max( 1, min( 100, (int) $args['per_page'] ) );
		$offset      = max( 0, ( (int) $args['page'] - 1 ) * $per_page );
		$course_ids  = array_values( array_filter( array_map( 'intval', (array) $args['course_ids'] ) ) );
		$status      = (string) $args['status'];
		$search      = (string) $args['search'];
		$like        = '%' . $wpdb->esc_like( $search ) . '%';

		if ( (int) $args['course_id'] ) {
			$course_ids = array( (int) $args['course_id'] );
		}

		// 0 / '' turns a filter off ( 0 = 0 and '' = '' are always true ).
		$filter = count( $course_ids );
		$ids    = $course_ids ? $course_ids : array( 0 );
		$values = array_merge( array( $this->table(), $filter ), $ids, array( $status, $status, $search, $like, $like, $like ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id
				WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ") ) AND ( %s = '' OR e.status = %s )
				AND ( %s = '' OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s )",
				$values
			)
		);

		$values = array_merge( $values, array( $orderby, $per_page, $offset ) );

		if ( 'ASC' === strtoupper( (string) $args['order'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
			$items = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.*, u.display_name, u.user_email FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id
					WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ") ) AND ( %s = '' OR e.status = %s )
					AND ( %s = '' OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s )
					ORDER BY %i ASC, e.id ASC LIMIT %d OFFSET %d",
					$values
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
			$items = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT e.*, u.display_name, u.user_email FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id
					WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ") ) AND ( %s = '' OR e.status = %s )
					AND ( %s = '' OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s )
					ORDER BY %i DESC, e.id DESC LIMIT %d OFFSET %d",
					$values
				)
			);
		}

		return array(
			'items' => (array) $items,
			'total' => $total,
		);
	}
}
