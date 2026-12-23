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
	 * Transient prefix of a course's enrollment numbers.
	 */
	const STATS_KEY = 'shapelms_course_stats_';

	/**
	 * Version of the cached numbers; raise it when their shape changes.
	 */
	const STATS_VERSION = 1;

	/**
	 * Counts active + completed enrollments per course for a list of course ids.
	 *
	 * Read from the per-course cache (see stats_for_courses()), so it suits display. A seat
	 * check must use live_counts_for_courses().
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, int> course_id => count.
	 */
	public function counts_for_courses( array $course_ids ) {
		return array_filter( wp_list_pluck( $this->stats_for_courses( $course_ids ), 'students' ) );
	}

	/**
	 * Completed enrollments per course (cached, see stats_for_courses()).
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, int> course_id => completed.
	 */
	public function completed_for_courses( array $course_ids ) {
		return array_filter( wp_list_pluck( $this->stats_for_courses( $course_ids ), 'completed' ) );
	}

	/**
	 * Live active + completed counts per course, straight from the table (seat checks).
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, int> course_id => count.
	 */
	public function live_counts_for_courses( array $course_ids ) {
		return array_filter( wp_list_pluck( $this->query_stats( $course_ids ), 'students' ) );
	}

	/**
	 * Enrollment numbers of several courses: students (active + completed, access not run out)
	 * and completed.
	 *
	 * Each course's numbers are cached until one of its enrollments changes (insert, update of
	 * status / expiry / course, delete) or the next counted enrollment runs out, so a grid of
	 * course cards reads them without counting rows. Missing courses are counted in one query.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, array{students: int, completed: int}> course_id => numbers.
	 */
	public function stats_for_courses( array $course_ids ) {
		$course_ids = array_values( array_unique( array_filter( array_map( 'intval', $course_ids ) ) ) );
		$stats      = array();
		$missing    = array();

		foreach ( $course_ids as $course_id ) {
			$cached = get_transient( self::STATS_KEY . $course_id );

			if ( is_array( $cached ) && isset( $cached['v'] ) && self::STATS_VERSION === (int) $cached['v'] ) {
				$stats[ $course_id ] = array(
					'students'  => (int) $cached['students'],
					'completed' => (int) $cached['completed'],
				);
			} else {
				$missing[] = $course_id;
			}
		}

		if ( $missing ) {
			$now = time();

			foreach ( $this->query_stats( $missing ) as $course_id => $row ) {
				$stats[ $course_id ] = array(
					'students'  => $row['students'],
					'completed' => $row['completed'],
				);

				// Kept for half a day at most, and never past the moment the next counted enrollment runs out.
				$ttl = 12 * HOUR_IN_SECONDS;
				if ( $row['next_expiry'] ) {
					$ttl = max( 60, min( $ttl, (int) strtotime( $row['next_expiry'] . ' UTC' ) - $now + 1 ) );
				}

				set_transient(
					self::STATS_KEY . $course_id,
					array(
						'v'         => self::STATS_VERSION,
						'students'  => $row['students'],
						'completed' => $row['completed'],
					),
					$ttl
				);
			}
		}

		return $stats;
	}

	/**
	 * Forgets the cached enrollment numbers of some courses.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return void
	 */
	public function flush_stats( array $course_ids ) {
		foreach ( array_unique( array_filter( array_map( 'intval', $course_ids ) ) ) as $course_id ) {
			delete_transient( self::STATS_KEY . $course_id );
		}

		/**
		 * Fires after the enrollments of some courses changed.
		 *
		 * @param int[] $course_ids Course ids.
		 */
		do_action( 'shapelms_enrollment_stats_changed', array_values( array_map( 'intval', $course_ids ) ) );
	}

	/**
	 * Counts enrollments per course in one query.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array<int, array{students: int, completed: int, next_expiry: string|null}> Every course id, zeros included.
	 */
	private function query_stats( array $course_ids ) {
		global $wpdb;

		$course_ids = array_values( array_unique( array_filter( array_map( 'intval', $course_ids ) ) ) );
		$stats      = array();

		foreach ( $course_ids as $course_id ) {
			$stats[ $course_id ] = array(
				'students'    => 0,
				'completed'   => 0,
				'next_expiry' => null,
			);
		}

		if ( ! $course_ids ) {
			return $stats;
		}

		// An enrollment whose access ran out no longer counts as a student or takes a seat.
		// Covered by the (course_id, status, expires_at) index: no table rows are read.
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table; callers cache the result.
			$wpdb->prepare(
				"SELECT course_id, COUNT(*) AS total, SUM( status = 'completed' ) AS completed, MIN( expires_at ) AS next_expiry FROM %i WHERE status IN ('active','completed') AND ( expires_at IS NULL OR expires_at >= %s ) AND course_id IN (" . implode( ', ', array_fill( 0, count( $course_ids ), '%d' ) ) . ') GROUP BY course_id',
				array_merge( array( $this->table(), shapelms_now() ), $course_ids )
			)
		);

		foreach ( (array) $rows as $row ) {
			$stats[ (int) $row->course_id ] = array(
				'students'    => (int) $row->total,
				'completed'   => (int) $row->completed,
				'next_expiry' => $row->next_expiry ? (string) $row->next_expiry : null,
			);
		}

		return $stats;
	}

	/**
	 * Inserts an enrollment and forgets its course's cached numbers.
	 *
	 * @param array<string, mixed> $data Column => value.
	 * @return int Inserted id, 0 on failure.
	 */
	public function insert( array $data ) {
		$id = parent::insert( $data );

		if ( $id && ! empty( $data['course_id'] ) ) {
			$this->flush_stats( array( (int) $data['course_id'] ) );
		}

		return $id;
	}

	/**
	 * Updates an enrollment; a change of status, expiry or course forgets the cached numbers.
	 *
	 * Progress and activity updates (every lesson) leave the cache alone.
	 *
	 * @param int                  $id   Row id.
	 * @param array<string, mixed> $data Column => value.
	 * @return bool
	 */
	public function update( $id, array $data ) {
		$counted = array_intersect_key( $data, array_flip( array( 'status', 'expires_at', 'course_id' ) ) );
		$before  = $counted ? $this->find( $id ) : null;
		$result  = parent::update( $id, $data );

		if ( $result && $counted ) {
			$this->flush_stats( array( $before ? (int) $before->course_id : 0, isset( $data['course_id'] ) ? (int) $data['course_id'] : 0 ) );
		}

		return $result;
	}

	/**
	 * Deletes an enrollment and forgets its course's cached numbers.
	 *
	 * @param int $id Row id.
	 * @return bool
	 */
	public function delete( $id ) {
		$before = $this->find( $id );
		$result = parent::delete( $id );

		if ( $result && $before ) {
			$this->flush_stats( array( (int) $before->course_id ) );
		}

		return $result;
	}

	/**
	 * Deletes enrollments matching the conditions and forgets the cached numbers of their courses.
	 *
	 * @param array<string, mixed> $where Column => value (see where()).
	 * @return int Rows deleted.
	 */
	public function delete_where( array $where ) {
		$course_ids = isset( $where['course_id'] )
			? (array) $where['course_id']
			: array_unique( wp_list_pluck( $this->where( $where ), 'course_id' ) );
		$deleted    = parent::delete_where( $where );

		if ( $deleted ) {
			$this->flush_stats( array_map( 'intval', $course_ids ) );
		}

		return $deleted;
	}

	/**
	 * Paginated list for the admin Students screen and an instructor's own students.
	 *
	 * @param array<string, mixed> $args { search, course_id, course_ids, status, from, to, page, per_page, orderby, order }.
	 *                                   course_ids limits the list to several courses (an instructor's).
	 *                                   status may list several statuses, comma separated.
	 *                                   from / to (site-time Y-m-d) limit the enrollment date.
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
				'from'       => '',
				'to'         => '',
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
			'activity'   => 'last_activity_at',
		);
		$orderby     = isset( $orderby_map[ $args['orderby'] ] ) ? $orderby_map[ $args['orderby'] ] : 'started_at';
		$per_page    = max( 1, min( 100, (int) $args['per_page'] ) );
		$offset      = max( 0, ( (int) $args['page'] - 1 ) * $per_page );
		$course_ids  = array_values( array_filter( array_map( 'intval', (array) $args['course_ids'] ) ) );
		$status      = (string) $args['status'];
		$search      = (string) $args['search'];
		$from        = (string) $args['from'];
		$to          = (string) $args['to'];

		if ( (int) $args['course_id'] ) {
			$course_ids = array( (int) $args['course_id'] );
		}

		$filter = $this->list_where( $course_ids, $status, $search, $from, $to );

		// The users join drops enrollments of deleted users; it stays in the count so the total matches the list.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $filter['courses'] ), '%d' ) ) . ') ) AND ( %d = 0 OR e.status IN (' . implode( ', ', array_fill( 0, count( $filter['statuses'] ), '%s' ) ) . ') ) AND ( %d = 0 OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s ) AND ( %d = 0 OR e.started_at BETWEEN %s AND %s )', array_merge( array( $this->table() ), $filter['values'] ) ) );

		if ( ! $total ) {
			return array(
				'items' => array(),
				'total' => 0,
			);
		}

		$values = array_merge( array( $this->table() ), $filter['values'], array( $orderby, $per_page, $offset ) );

		if ( 'ASC' === strtoupper( (string) $args['order'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT e.*, u.display_name, u.user_email FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $filter['courses'] ), '%d' ) ) . ') ) AND ( %d = 0 OR e.status IN (' . implode( ', ', array_fill( 0, count( $filter['statuses'] ), '%s' ) ) . ') ) AND ( %d = 0 OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s ) AND ( %d = 0 OR e.started_at BETWEEN %s AND %s ) ORDER BY %i ASC, e.id ASC LIMIT %d OFFSET %d', $values ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live list.
			$items = $wpdb->get_results( $wpdb->prepare( "SELECT e.*, u.display_name, u.user_email FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $filter['courses'] ), '%d' ) ) . ') ) AND ( %d = 0 OR e.status IN (' . implode( ', ', array_fill( 0, count( $filter['statuses'] ), '%s' ) ) . ') ) AND ( %d = 0 OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s ) AND ( %d = 0 OR e.started_at BETWEEN %s AND %s ) ORDER BY %i DESC, e.id DESC LIMIT %d OFFSET %d', $values ) );
		}

		return array(
			'items' => (array) $items,
			'total' => $total,
		);
	}

	/**
	 * Number of enrollments per status for the filters of a Students list, in one query.
	 *
	 * @param array<string, mixed> $args { search, course_id, course_ids, from, to } (as in paginate()).
	 * @return array<string, int> status => count.
	 */
	public function status_counts( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'search'     => '',
				'course_id'  => 0,
				'course_ids' => array(),
				'from'       => '',
				'to'         => '',
			)
		);

		$course_ids = (int) $args['course_id'] ? array( (int) $args['course_id'] ) : array_values( array_filter( array_map( 'intval', (array) $args['course_ids'] ) ) );
		$filter     = $this->list_where( $course_ids, '', (string) $args['search'], (string) $args['from'], (string) $args['to'] );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live counts.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT e.status, COUNT(*) AS total FROM %i e INNER JOIN {$wpdb->users} u ON u.ID = e.user_id WHERE ( %d = 0 OR e.course_id IN (" . implode( ', ', array_fill( 0, count( $filter['courses'] ), '%d' ) ) . ') ) AND ( %d = 0 OR e.status IN (' . implode( ', ', array_fill( 0, count( $filter['statuses'] ), '%s' ) ) . ') ) AND ( %d = 0 OR u.display_name LIKE %s OR u.user_email LIKE %s OR u.user_login LIKE %s ) AND ( %d = 0 OR e.started_at BETWEEN %s AND %s ) GROUP BY e.status', array_merge( array( $this->table() ), $filter['values'] ) ) );

		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ (string) $row->status ] = (int) $row->total;
		}

		return $counts;
	}

	/**
	 * Filter values of the Students list, in the order of the literal WHERE clause the list
	 * queries share. Each filter has a 0/1 flag, so an unused filter is `0 = 0` and MySQL
	 * drops it before choosing an index.
	 *
	 * @param int[]  $course_ids Courses (empty = all).
	 * @param string $status     Statuses, comma separated ('' = all).
	 * @param string $search     Name, email or login ('' = all).
	 * @param string $from       Site-time Y-m-d or ''.
	 * @param string $to         Site-time Y-m-d or ''.
	 * @return array{courses: int[], statuses: string[], values: array<int, int|string>}
	 *         courses / statuses size the IN lists; values fill the WHERE placeholders.
	 */
	private function list_where( array $course_ids, $status, $search, $from, $to ) {
		global $wpdb;

		$statuses = array_values( array_filter( array_map( 'sanitize_key', explode( ',', (string) $status ) ) ) );
		$courses  = $course_ids ? array_values( $course_ids ) : array( 0 );
		$states   = $statuses ? $statuses : array( '' );
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$dated    = '' !== $from || '' !== $to;

		$values = array_merge(
			array( $course_ids ? 1 : 0 ),
			$courses,
			array( $statuses ? 1 : 0 ),
			$states,
			array( '' !== $search ? 1 : 0, $like, $like, $like ),
			array(
				$dated ? 1 : 0,
				// Real dates for an open end: strict MySQL rejects '' as a DATETIME.
				get_gmt_from_date( ( '' !== $from ? $from : '1970-01-02' ) . ' 00:00:00' ),
				get_gmt_from_date( ( '' !== $to ? $to : '9999-12-30' ) . ' 23:59:59' ),
			)
		);

		return array(
			'courses'  => $courses,
			'statuses' => $states,
			'values'   => $values,
		);
	}

	/**
	 * Totals of the active and completed enrollments of some courses, for a dashboard summary.
	 *
	 * @param int[] $course_ids Course ids.
	 * @return array{enrollments: int, students: int, completed: int, average: float|null}
	 */
	public function summary( array $course_ids ) {
		global $wpdb;

		$course_ids = array_values( array_filter( array_map( 'intval', $course_ids ) ) );

		if ( ! $course_ids ) {
			return array(
				'enrollments' => 0,
				'students'    => 0,
				'completed'   => 0,
				'average'     => null,
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- custom table, live totals.
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS enrollments, COUNT( DISTINCT user_id ) AS students,
					SUM( status = 'completed' ) AS completed,
					AVG( CASE WHEN status = 'completed' THEN 100 ELSE progress END ) AS average
				FROM %i WHERE status IN ('active','completed') AND course_id IN (" . implode( ', ', array_fill( 0, count( $course_ids ), '%d' ) ) . ')',
				array_merge( array( $this->table() ), $course_ids )
			)
		);

		return array(
			'enrollments' => $row ? (int) $row->enrollments : 0,
			'students'    => $row ? (int) $row->students : 0,
			'completed'   => $row ? (int) $row->completed : 0,
			'average'     => $row && null !== $row->average ? (float) $row->average : null,
		);
	}
}
